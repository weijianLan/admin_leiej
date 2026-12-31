<?php

namespace app\common\repositories\store\shipping;

use DomainException;
use think\facade\Db;

class InfluencerSampleRepository
{
    public function sampleableProducts(string $keyword, int $page, int $limit)
    {
        $query = $this->sampleableProductQuery($keyword);
        $count = $query->count();
        $list = $this->sampleableProductQuery($keyword)
            ->field('p.product_id,p.store_name,p.image,p.price,p.stock')
            ->order('p.product_id desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return compact('count', 'list');
    }

    public function requestList(array $filters, int $page, int $limit)
    {
        $query = $this->requestQuery($filters);
        $count = $query->count();
        $list = $this->requestQuery($filters)
            ->field('r.*,i.name as influencer_name,p.store_name,p.image')
            ->order('r.application_id desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['address_snapshot'] = json_decode($item['address_snapshot'], true) ?: [];
            $item['sku_snapshot'] = $item['sku_snapshot'] ? json_decode($item['sku_snapshot'], true) : [];
        }
        unset($item);

        return compact('count', 'list');
    }

    public function skuList(int $productId)
    {
        return Db::name('store_product_attr_value')
            ->where('product_id', $productId)
            ->field('unique,sku,detail,stock')
            ->order('unique asc')
            ->select()
            ->toArray();
    }

    public function apply(int $influencerId, int $productId, int $addressId, int $quantity, string $remark)
    {
        if ($quantity < 1) {
            throw new DomainException('申请数量必须大于0');
        }

        $influencer = Db::name('influencer')->where('influencer_id', $influencerId)->field('influencer_id,user_id')->find();
        if (!$influencer) {
            throw new DomainException('达人信息不存在');
        }

        $product = $this->sampleableProductQuery('')
            ->where('p.product_id', $productId)
            ->field('p.product_id,p.stock')
            ->find();
        if (!$product) {
            throw new DomainException('商品不存在或当前不可申请寄样');
        }

        $profileAddress = Db::name('influencer_profile')
            ->where('influencer_id', $influencerId)
            ->field('sample_recipient_name,sample_phone,sample_street,sample_neighborhood,sample_city,sample_state,sample_postal_code,sample_country')
            ->find();
        $address = null;
        if ($addressId > 0 && (int)$influencer['user_id'] > 0) {
            $address = Db::name('user_address')
                ->where('address_id', $addressId)
                ->where('uid', $influencer['user_id'])
                ->find();
            if (!$address) {
                throw new DomainException('收货地址不存在或不属于当前账号');
            }
        } elseif ($profileAddress && !empty($profileAddress['sample_recipient_name']) && !empty($profileAddress['sample_street'])) {
            $address = [
                'real_name' => $profileAddress['sample_recipient_name'],
                'phone' => $profileAddress['sample_phone'],
                'detail' => $profileAddress['sample_street'],
                'province' => $profileAddress['sample_state'],
                'city' => $profileAddress['sample_city'],
                'district' => $profileAddress['sample_neighborhood'],
                'post_code' => $profileAddress['sample_postal_code'],
                'country' => $profileAddress['sample_country'],
                'street' => $profileAddress['sample_street'],
                'external_number' => ''
            ];
            $addressId = 0;
        }
        if (!$address) {
            throw new DomainException('请先完善寄样收货地址');
        }

        if ((int)$product['stock'] < $quantity) {
            throw new DomainException('商品库存不足');
        }

        $now = date('Y-m-d H:i:s');
        return Db::name('influencer_sample_request')->insertGetId([
            'influencer_id' => $influencerId,
            'user_id' => (int)($influencer['user_id'] ?? 0),
            'product_id' => $productId,
            'quantity' => $quantity,
            'address_id' => $addressId,
            'address_snapshot' => json_encode($address, JSON_UNESCAPED_UNICODE),
            'remark' => $remark,
            'status' => 0,
            'create_time' => $now,
            'update_time' => $now
        ]);
    }

    public function review(int $applicationId, int $adminId, string $action, string $skuUnique, string $rejectReason)
    {
        if (!in_array($action, ['approve', 'reject'], true)) {
            throw new DomainException('审核操作无效');
        }

        Db::transaction(function () use ($applicationId, $adminId, $action, $skuUnique, $rejectReason) {
            $application = Db::name('influencer_sample_request')
                ->where('application_id', $applicationId)
                ->lock(true)
                ->find();
            if (!$application || (int)$application['status'] !== 0) {
                throw new DomainException('申请不存在或已处理');
            }

            $now = date('Y-m-d H:i:s');
            if ($action === 'reject') {
                if ($rejectReason === '') {
                    throw new DomainException('请填写拒绝原因');
                }
                Db::name('influencer_sample_request')->where('application_id', $applicationId)->update([
                    'status' => 3,
                    'reject_reason' => $rejectReason,
                    'reviewed_by' => $adminId,
                    'reviewed_at' => $now,
                    'update_time' => $now
                ]);
                return;
            }

            $quantity = (int)$application['quantity'];
            $product = Db::name('store_product')->where('product_id', $application['product_id'])->lock(true)->find();
            $sku = Db::name('store_product_attr_value')
                ->where('product_id', $application['product_id'])
                ->where('unique', $skuUnique)
                ->lock(true)
                ->find();
            if (!$sku) {
                throw new DomainException('所选商品规格不存在');
            }
            if (!$product || (int)$product['stock'] < $quantity || (int)$sku['stock'] < $quantity) {
                throw new DomainException('所选规格库存不足');
            }

            $skuUpdated = Db::name('store_product_attr_value')
                ->where('product_id', $application['product_id'])
                ->where('unique', $skuUnique)
                ->dec('stock', $quantity)
                ->update();
            $productUpdated = Db::name('store_product')
                ->where('product_id', $application['product_id'])
                ->dec('stock', $quantity)
                ->update();
            if (!$skuUpdated || !$productUpdated) {
                throw new DomainException('库存更新失败，请重试');
            }

            Db::name('influencer_sample_request')->where('application_id', $applicationId)->update([
                'status' => 1,
                'sku_unique' => $skuUnique,
                'sku_snapshot' => json_encode([
                    'sku' => $sku['sku'],
                    'detail' => $sku['detail']
                ], JSON_UNESCAPED_UNICODE),
                'reviewed_by' => $adminId,
                'reviewed_at' => $now,
                'update_time' => $now
            ]);
        });
    }

    public function ship(int $applicationId, string $mode, string $trackingNumber = '')
    {
        if (!in_array($mode, ['manual', 'auto'], true)) {
            throw new DomainException('发货方式无效');
        }
        if ($mode === 'manual' && $trackingNumber === '') {
            throw new DomainException('请输入物流单号');
        }

        Db::transaction(function () use ($applicationId, $mode, $trackingNumber) {
            $application = Db::name('influencer_sample_request')
                ->where('application_id', $applicationId)
                ->lock(true)
                ->find();
            if (!$application || (int)$application['status'] !== 1) {
                throw new DomainException('申请不存在、未审核通过或已发货');
            }

            if ($mode === 'auto') {
                $trackingNumber = $this->createSampleWaybill($application);
            }

            Db::name('influencer_sample_request')
                ->where('application_id', $applicationId)
                ->where('status', 1)
                ->update([
                'status' => 2,
                'tracking_number' => $trackingNumber,
                'shipped_at' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s')
            ]);
        });
    }

    private function createSampleWaybill(array $application): string
    {
        $sku = Db::name('store_product_attr_value')
            ->where('product_id', $application['product_id'])
            ->where('unique', $application['sku_unique'])
            ->find();
        if (!$sku) {
            throw new DomainException('申请商品规格不存在，无法自动生成运单');
        }

        $warehouse = Db::name('warehouse')->where('sort', 1)->find();
        if (!$warehouse) {
            throw new DomainException('未设置默认发货仓库');
        }
        $address = json_decode($application['address_snapshot'], true) ?: [];
        if (empty($address['real_name']) || empty($address['phone']) || empty($address['detail'])) {
            throw new DomainException('申请收货地址信息不完整，无法自动生成运单');
        }

        $quantity = (int)$application['quantity'];
        $length = (float)($sku['box_long'] ?? 0);
        $width = (float)($sku['box_wide'] ?? 0);
        $height = (float)($sku['box_high'] ?? 0);
        $volume = $length * $width * $height * $quantity;
        $volume = $volume > 0 ? $volume : 1;
        $weight = max((float)($sku['weight'] ?? 0), $volume / 5000);
        $price = (float)($sku['price'] ?? 0);
        $barcode = trim((string)($sku['bar_code'] ?? ''));
        if ($barcode === '') {
            throw new DomainException('商品规格缺少条形码，无法自动生成运单');
        }

        $warehouseName = (string)($warehouse['name'] ?? '');
        $parameter = [
            'orderNo' => 'IS' . $application['application_id'],
            'orderType' => '100',
            'originalWaybillNo' => '',
            'senderInfo' => [
                'addressType' => 'warehouse',
                'contactCompany' => $warehouseName,
                'contacts' => $warehouseName,
                'phone' => (string)($warehouse['phone'] ?? ''),
                'backupPhone' => (string)($warehouse['mobile'] ?? ''),
                'country' => 'MEX',
                'province' => (string)($warehouse['prov'] ?? ''),
                'city' => (string)($warehouse['city'] ?? ''),
                'area' => (string)($warehouse['area'] ?? ''),
                'address' => (string)($warehouse['address'] ?? ''),
                'longitude' => '',
                'latitude' => '',
                'email' => '',
                'suburb' => '',
                'zipCode' => (string)($warehouse['post_code'] ?? ''),
                'street' => '',
                'externalNo' => '',
                'internalNo' => ''
            ],
            'consigneeInfo' => [
                'addressType' => 'customer',
                'contactCompany' => 'LEIEJ',
                'contacts' => (string)$address['real_name'],
                'phone' => (string)$address['phone'],
                'backupPhone' => '',
                'email' => (string)($address['email'] ?? ''),
                'country' => 'MEX',
                'province' => (string)($address['province'] ?? ''),
                'city' => (string)($address['city'] ?? ''),
                'area' => (string)($address['district'] ?? ''),
                'address' => (string)$address['detail'],
                'longitude' => '',
                'latitude' => '',
                'suburb' => '',
                'zipCode' => (string)($address['post_code'] ?? ''),
                'street' => (string)($address['street'] ?? ''),
                'externalNo' => '',
                'internalNo' => (string)($address['external_number'] ?? ''),
                'idNo' => '',
                'idCardFrontImg' => '',
                'idCardBackImg' => ''
            ],
            'serviceInfo' => [
                'logisticsProductCode' => env('IMILE.logistics_code', 'LP210016'),
                'pickupService' => '1',
                'expectedPickupDate' => '',
                'deliveryService' => 'Delivery',
                'deliveryRequirements' => '派送要求'
            ],
            'packageInfo' => [
                'goodsType' => 'Normal',
                'paymentMethod' => 'PPD',
                'collectingMoney' => '0',
                'clientDeclaredValue' => round($price * $quantity, 2),
                'clientDeclaredCurrency' => 'Local',
                'productValue' => round($price * $quantity, 2),
                'productValueCurrency' => 'Local',
                'length' => $length,
                'width' => $width,
                'high' => $height,
                'totalVolume' => round($volume, 2),
                'grossWeight' => round($weight * $quantity, 3)
            ],
            'skuInfos' => [[
                'skuNo' => (string)$sku['unique'],
                'skuName' => $barcode . '*' . (string)$sku['sku'],
                'skuDesc' => '',
                'skuQty' => $quantity,
                'skuDeclaredValue' => $price,
                'skuWeight' => round($weight, 3),
                'skuVolume' => round($volume, 2),
                'skuHsCode' => '',
                'skuUrl' => ''
            ]]
        ];

        $common = app()->make(\app\controller\admin\Common::class);
        $token = $common->getImileToken();
        if (!$token) {
            throw new DomainException('获取 iMile 授权失败，无法生成运单');
        }
        $response = $common->http_post(
            env('IMILE.create_url', 'https://openapi.imile.com/client/order/v2/createOrder'),
            $common->messageInfo($parameter, $token)
        );
        if (!is_array($response) || (string)($response['code'] ?? '') !== '200') {
            throw new DomainException($response['message'] ?? 'iMile 自动生成运单失败');
        }
        $trackingNumber = trim((string)($response['data']['expressNo'] ?? ''));
        if ($trackingNumber === '') {
            throw new DomainException('iMile 未返回运单号');
        }
        return $trackingNumber;
    }

    public function cancel(int $applicationId, ?int $influencerId = null)
    {
        Db::transaction(function () use ($applicationId, $influencerId) {
            $query = Db::name('influencer_sample_request')->where('application_id', $applicationId);
            if ($influencerId !== null) {
                $query->where('influencer_id', $influencerId);
            }
            $application = $query->lock(true)->find();
            if (!$application || !in_array((int)$application['status'], [0, 1], true)) {
                throw new DomainException('申请不存在或当前状态不可取消');
            }

            if ((int)$application['status'] === 1) {
                $quantity = (int)$application['quantity'];
                $product = Db::name('store_product')
                    ->where('product_id', $application['product_id'])
                    ->lock(true)
                    ->find();
                $sku = Db::name('store_product_attr_value')
                    ->where('product_id', $application['product_id'])
                    ->where('unique', $application['sku_unique'])
                    ->lock(true)
                    ->find();
                if (!$product || !$sku) {
                    throw new DomainException('商品或SKU不存在，无法恢复库存');
                }
                Db::name('store_product_attr_value')
                    ->where('product_id', $application['product_id'])
                    ->where('unique', $application['sku_unique'])
                    ->inc('stock', $quantity)
                    ->update();
                Db::name('store_product')
                    ->where('product_id', $application['product_id'])
                    ->inc('stock', $quantity)
                    ->update();
            }

            Db::name('influencer_sample_request')->where('application_id', $applicationId)->update([
                'status' => 4,
                'update_time' => date('Y-m-d H:i:s')
            ]);
        });
    }

    public function getApplication(int $applicationId, ?int $influencerId = null)
    {
        $query = Db::name('influencer_sample_request')->alias('r')
            ->leftJoin('store_product p', 'p.product_id = r.product_id')
            ->field('r.*,p.store_name,p.image')
            ->where('r.application_id', $applicationId);
        if ($influencerId !== null) {
            $query->where('r.influencer_id', $influencerId);
        }
        $application = $query->find();
        if (!$application) {
            return null;
        }

        $application['address_snapshot'] = json_decode($application['address_snapshot'], true) ?: [];
        $application['sku_snapshot'] = $application['sku_snapshot'] ? json_decode($application['sku_snapshot'], true) : [];
        return $application;
    }

    public function trackingInfo(string $trackingNumber)
    {
        $common = app()->make(\app\controller\admin\Common::class);
        $tokenResponse = $common->http_post(
            env('IMILE.token_url', 'https://openapi.imile.com/auth/accessToken/grant'),
            $common->messageInfo(['grantType' => 'clientCredential'])
        );
        $token = $tokenResponse['data']['accessToken'] ?? '';
        if (!$token) {
            throw new DomainException('获取物流查询授权失败');
        }
        $payload = $common->messageInfo([
            'orderType' => 1,
            'language' => 3,
            'orderNo' => [$trackingNumber]
        ], $token);
        $response = $common->http_post(env('IMILE.order_info_url', 'https://openapi.imile.com/client/track/list'), $payload);
        if (!is_array($response) || (string)($response['code'] ?? '') !== '200') {
            throw new DomainException($response['message'] ?? '物流查询失败');
        }

        return $response['data'][0] ?? [];
    }

    private function sampleableProductQuery(string $keyword)
    {
        return Db::name('store_product')->alias('p')
            ->where('p.is_del', 0)
            ->where('p.is_show', 1)
            ->where('p.is_used', 1)
            ->where('p.status', 1)
            ->where('p.is_gift_bag', 0)
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('p.store_name', '%' . $keyword . '%');
                    if (ctype_digit($keyword)) {
                        $query->whereOr('p.product_id', (int)$keyword);
                    }
                });
            });
    }

    private function requestQuery(array $filters)
    {
        $query = Db::name('influencer_sample_request')->alias('r')
            ->leftJoin('influencer i', 'i.influencer_id = r.influencer_id')
            ->leftJoin('store_product p', 'p.product_id = r.product_id');
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('r.status', (int)$filters['status']);
        }
        if (isset($filters['influencer_id'])) {
            $query->where('r.influencer_id', (int)$filters['influencer_id']);
        }
        if (!empty($filters['keyword'])) {
            $keyword = trim($filters['keyword']);
            $query->where(function ($query) use ($keyword) {
                $query->whereLike('i.name', '%' . $keyword . '%')
                    ->whereOr('p.store_name', 'like', '%' . $keyword . '%')
                    ->whereOr('r.tracking_number', 'like', '%' . $keyword . '%');
                if (ctype_digit($keyword)) {
                    $query->whereOr('r.application_id', (int)$keyword)
                        ->whereOr('r.influencer_id', (int)$keyword)
                        ->whereOr('r.product_id', (int)$keyword);
                }
            });
        }
        return $query;
    }
}
