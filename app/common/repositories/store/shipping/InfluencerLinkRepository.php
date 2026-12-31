<?php

// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2020 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\common\repositories\store\shipping;

use app\common\model\store\shipping\InfluencerLink;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\InfluencerLinkDao as dao;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException as DbExceptionAlias;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use think\facade\Route;

/**
 * Class InfluencerRepository
 * @package app\common\repositories\store\shipping
 * @day 2026/7/23
 * @mixin dao
 */
class InfluencerLinkRepository extends BaseRepository
{

    /**
     * InfluencerRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     * @day  2026/7/23
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where)
            ->alias('l')
            ->leftJoin(
                'influencer i',
                'i.influencer_id = l.influencer_id'
            );

        $count = $query->count();
        $list = $query
            ->field('l.*, i.name')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $linkIds = array_map('intval', array_column($list, 'influencer_link_id'));
        if ($linkIds) {
            $visitQuery = Db::name('user_visit')
                ->whereIn('influencer_link_id', $linkIds)
                ->where('type', 'page')
                ->field('influencer_link_id, COUNT(*) AS click_count')
                ->when(!empty($where['date']), function ($query) use ($where) {
                    getModelTime($query, $where['date'], 'create_time');
                })
                ->group('influencer_link_id')
                ->select()
                ->toArray();
            $visitCounts = array_column($visitQuery, 'click_count', 'influencer_link_id');

            $orderQuery = Db::name('influencer_order')
                ->whereIn('influencer_link_id', $linkIds)
                ->field("
                    influencer_link_id,
                    SUM(CASE WHEN settle_status IN (1, 2) THEN 1 ELSE 0 END) AS order_count,
                    SUM(CASE WHEN settle_status IN (1, 2) THEN pay_price ELSE 0 END) AS order_total
                ")
                ->when(!empty($where['date']), function ($query) use ($where) {
                    getModelTime($query, $where['date'], 'create_time');
                })
                ->group('influencer_link_id')
                ->select()
                ->toArray();
            $ordersByLink = [];
            foreach ($orderQuery as $row) {
                $ordersByLink[(int)$row['influencer_link_id']] = $row;
            }

            foreach ($list as &$link) {
                $linkId = (int)$link['influencer_link_id'];
                $link['click_count'] = (int)($visitCounts[$linkId] ?? 0);
                $link['order_count'] = (int)($ordersByLink[$linkId]['order_count'] ?? 0);
                $link['order_total'] = (float)($ordersByLink[$linkId]['order_total'] ?? 0);
            }
            unset($link);
        } else {
            $list = [];
        }

        return compact('count', 'list');
    }

    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return Form
     * @throws FormBuilderException
     * @author Blue
     * @day  2026/7/29
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        $influencer = app()->make(InfluencerRepository::class);
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemInfluencerLinkCreate')->build() : Route::buildUrl('systemInfluencerLinkUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::select('influencer_id', '达人名称')->options(function () use ($influencer) {
                return $influencer->allOptions();
            })->requiredNum()->col(12),
            Elm::number('commission_rate', '佣金比例（%）', 0),
            Elm::select('utm_source', '推广渠道', 'TikTok')->options([
                ['value' => 'TikTok', 'label' => 'TikTok'],
                ['value' => 'Facebook', 'label' => 'Facebook'],
                ['value' => 'Kol', 'label' => 'Kol'],
                ['value' => 'Affiliate', 'label' => 'Affiliate'],
                ['value' => 'Youtube', 'label' => 'Youtube'],
                ['value' => 'Instagram', 'label' => 'Instagram']
            ]),
            Elm::select('link_type', '链接类型', 3)->options([
                ['value' => 1, 'label' => '首页'],
                ['value' => 2, 'label' => '分类页'],
                ['value' => 3, 'label' => '产品']
            ]),
            Elm::number('type_id', '推广内容ID', 0),
        ]);

        return $form->setTitle(is_null($id) ? '添加推广链接' : '编辑推广链接')->formData($formData);
    }

    /**
     * @param int|null $merId
     * @param $id
     * @return Form
     * @throws FormBuilderException
     * @throws DataNotFoundException
     * @throws DbExceptionAlias
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2026/7/29
     */
    public function updateForm(?int$merId,$id)
    {
        return $this->form($merId, $id, $this->dao->get($id)->toArray());
    }

    /**
     * @param $id
     * @param $data
     * @return int
     * @throws DbExceptionAlias
     * @author Blue
     * @day  2026/7/23
     */
    public function switchStatus($id,$data)
    {
        return $this->dao->update($id,$data);
    }


    public function fidGetLink($fid)
    {
        return InfluencerLink::getDB()->where('influencer_id',$fid)->where('status',1)->select();
    }

    public function v2Search(array $where, int $page, int $limit)
    {
        /**
         * 访问统计
         */
        $visitQuery = Db::name('user_visit')
            ->alias('uv')
            ->join(
                'influencer_link ilv',
                "uv.content LIKE CONCAT('%', ilv.link_code, '%')"
            )
            ->field([
                'ilv.influencer_link_id',
                'COUNT(*) AS visit_count'
//                "COUNT(
//                DISTINCT CONCAT_WS('_', uv.ip, uv.user_agent)
//            ) AS visitor_count",
            ])
            ->when(
                !empty($where['date']),
                function ($query) use ($where) {
                    getModelTime(
                        $query,
                        $where['date'],
                        'uv.create_time'
                    );
                }
            )
            ->group('ilv.influencer_link_id');


        /**
         * 加购统计
         */
        $cartQuery = Db::name('store_cart')
            ->alias('sc')
            ->field([
                'sc.influencer',
                'COUNT(*) AS cart_count',
                'SUM(sc.cart_num) AS cart_num',
            ])
            ->where('sc.influencer', '<>', '')
            ->where('sc.is_del', 0)
            ->when(
                !empty($where['date']),
                function ($query) use ($where) {
                    getModelTime(
                        $query,
                        $where['date'],
                        'sc.create_time'
                    );
                }
            )
            ->group('sc.influencer');


        /**
         * 订单统计
         */
        $orderQuery = Db::name('influencer_order')
            ->alias('io')
            ->field([
                'io.influencer_link_id',

                'COUNT(*) AS order_count',

                // 已支付：1、2
                'SUM(
                CASE
                    WHEN io.settle_status IN (1, 2)
                    THEN 1
                    ELSE 0
                END
            ) AS pay_order_count',

                // 未支付：0
                'SUM(
                CASE
                    WHEN io.settle_status = 0
                    THEN 1
                    ELSE 0
                END
            ) AS unpay_order_count',

                // 全部订单金额
                'SUM(io.pay_price) AS pay_price',

                // 已支付金额
                'SUM(
                CASE
                    WHEN io.settle_status IN (1, 2)
                    THEN io.pay_price
                    ELSE 0
                END
            ) AS pay_amount',

                // 未支付金额
                'SUM(
                CASE
                    WHEN io.settle_status = 0
                    THEN io.pay_price
                    ELSE 0
                END
            ) AS unpay_amount',

                // 退款订单
                'SUM(
                CASE
                    WHEN io.settle_status = 3
                    THEN 1
                    ELSE 0
                END
            ) AS refund_order_count',

                // 退款金额
                'SUM(
                CASE
                    WHEN io.settle_status = 3
                    THEN io.pay_price
                    ELSE 0
                END
            ) AS refund_amount',

                // 佣金
                'SUM(io.commission_money) AS commission_money',
            ])
            ->when(
                !empty($where['date']),
                function ($query) use ($where) {
                    getModelTime(
                        $query,
                        $where['date'],
                        'io.create_time'
                    );
                }
            )
            ->group('io.influencer_link_id');


        /**
         * 主查询
         */
        $query = $this->dao->search($where)
            ->alias('l')
            ->field([
                'l.influencer_link_id,l.influencer_id,l.original_url,l.ref_url,l.utm_source,l.status,l.create_time,l.link_type,l.type_id,l.commission_rate,l.link_code',
                'i.name',

                // 访问
                'IFNULL(v.visit_count, 0)' => 'visit_count',
                //'IFNULL(v.visitor_count, 0)' => 'visitor_count',

                // 加购
                'IFNULL(c.cart_count, 0)' => 'cart_count',
                'IFNULL(c.cart_num, 0)' => 'cart_num',

                // 订单
                'IFNULL(o.order_count, 0)' => 'order_count',
                'IFNULL(o.pay_order_count, 0)' => 'pay_order_count',
                'IFNULL(o.unpay_order_count, 0)' => 'unpay_order_count',

                // 金额
                'IFNULL(o.pay_price, 0)' => 'pay_price',
                'IFNULL(o.pay_amount, 0)' => 'pay_amount',
                'IFNULL(o.unpay_amount, 0)' => 'unpay_amount',

                // 转化率
                'COALESCE(
                    ROUND(
                    IFNULL(o.pay_order_count, 0)
                    /
                    NULLIF(IFNULL(v.visit_count, 0), 0)
                    * 100,
                    2),
                0
                )' => 'conversion_rate',

                // 退款
                'IFNULL(o.refund_order_count, 0)' => 'refund_order_count',
                'IFNULL(o.refund_amount, 0)' => 'refund_amount',

                // 佣金
                'IFNULL(o.commission_money, 0)' => 'commission_money',
            ])

            ->leftJoin(
                'influencer i',
                'i.influencer_id = l.influencer_id'
            )

            ->leftJoin(
                '(' . $visitQuery->buildSql() . ') v',
                'v.influencer_link_id = l.influencer_link_id'
            )

            ->leftJoin(
                '(' . $cartQuery->buildSql() . ') c',
                'c.influencer = l.link_code'
            )

            ->leftJoin(
                '(' . $orderQuery->buildSql() . ') o',
                'o.influencer_link_id = l.influencer_link_id'
            );


        $count = $query->count();

        $list = $query
            ->page($page, $limit)
            ->select();

        return compact('count', 'list');
    }

    public function v3Search(array $where, int $page, int $limit,int $influencer_id)
    {
        $query = $this->dao->search($where)
            ->alias('l')
            ->where('l.influencer_id',$influencer_id)
            ->leftJoin(
                'influencer i',
                'i.influencer_id = l.influencer_id'
            );

        $count = $query->count();
        $list = $query
            ->field('l.*, i.name')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $linkIds = array_map('intval', array_column($list, 'influencer_link_id'));
        if (!$linkIds) {
            return compact('count', 'list');
        }
        $linkCodes = array_column($list, 'link_code');

        $visitQuery = Db::name('user_visit')
            ->whereIn('influencer_link_id', $linkIds)
            ->where('type', 'page')
            ->field("
                influencer_link_id,
                COUNT(*) AS visit_count,
                COUNT(DISTINCT CONCAT_WS('_', ip, user_agent)) AS visitor_count
            ")
            ->when(!empty($where['date']), function ($query) use ($where) {
                getModelTime($query, $where['date'], 'create_time');
            })
            ->group('influencer_link_id')
            ->select()
            ->toArray();
        $visitsByLink = [];
        foreach ($visitQuery as $row) {
            $visitsByLink[(int)$row['influencer_link_id']] = $row;
        }

        $cartQuery = Db::name('store_cart')
            ->whereIn('influencer', $linkCodes)
            ->where('is_del', 0)
            ->field('influencer, COUNT(*) AS cart_count, SUM(cart_num) AS cart_num')
            ->when(!empty($where['date']), function ($query) use ($where) {
                getModelTime($query, $where['date'], 'create_time');
            })
            ->group('influencer')
            ->select()
            ->toArray();
        $cartsByCode = [];
        foreach ($cartQuery as $row) {
            $cartsByCode[$row['influencer']] = $row;
        }

        $orderQuery = Db::name('influencer_order')
            ->whereIn('influencer_link_id', $linkIds)
            ->field("
                influencer_link_id,
                SUM(CASE WHEN settle_status IN (1, 2) THEN 1 ELSE 0 END) AS order_count,
                SUM(CASE WHEN settle_status IN (1, 2) THEN 1 ELSE 0 END) AS pay_order_count,
                SUM(CASE WHEN settle_status IN (1, 2) THEN IFNULL(commission_base, pay_price) ELSE 0 END) AS pay_amount,
                SUM(CASE WHEN settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count,
                SUM(CASE WHEN settle_status = 3 THEN pay_price ELSE 0 END) AS refund_amount,
                SUM(CASE WHEN settle_status IN (1, 2, 3) THEN commission_money ELSE 0 END) AS commission_money
            ")
            ->when(!empty($where['date']), function ($query) use ($where) {
                getModelTime($query, $where['date'], 'create_time');
            })
            ->group('influencer_link_id')
            ->select()
            ->toArray();
        $ordersByLink = [];
        foreach ($orderQuery as $row) {
            $ordersByLink[(int)$row['influencer_link_id']] = $row;
        }

        foreach ($list as &$link) {
            $linkId = (int)$link['influencer_link_id'];
            $visit = $visitsByLink[$linkId] ?? [];
            $cart = $cartsByCode[$link['link_code']] ?? [];
            $order = $ordersByLink[$linkId] ?? [];
            $link['visit_count'] = (int)($visit['visit_count'] ?? 0);
            $link['visitor_count'] = (int)($visit['visitor_count'] ?? 0);
            $link['cart_count'] = (int)($cart['cart_count'] ?? 0);
            $link['cart_num'] = (int)($cart['cart_num'] ?? 0);
            $link['order_count'] = (int)($order['order_count'] ?? 0);
            $link['pay_order_count'] = (int)($order['pay_order_count'] ?? 0);
            $link['pay_amount'] = (float)($order['pay_amount'] ?? 0);
            $link['refund_order_count'] = (int)($order['refund_order_count'] ?? 0);
            $link['refund_amount'] = (float)($order['refund_amount'] ?? 0);
            $link['commission_money'] = (float)($order['commission_money'] ?? 0);
            $link['conversion_rate'] = $link['visitor_count'] > 0
                ? round($link['pay_order_count'] / $link['visitor_count'] * 100, 2)
                : 0;
        }
        unset($link);

        return compact('count', 'list');
    }

    public function channelPerformance(int $influencerId): array
    {
        $normalizeChannel = function ($channel) {
            $channel = trim((string)$channel);
            return $channel === '' ? '未设置渠道' : $channel;
        };
        $channels = [];
        $initializeChannel = function ($channel) use (&$channels, $normalizeChannel) {
            $channel = $normalizeChannel($channel);
            if (!isset($channels[$channel])) {
                $channels[$channel] = [
                    'channel' => $channel,
                    'order_count' => 0,
                    'paid_order_count' => 0,
                    'unpaid_order_count' => 0,
                    'order_total' => 0,
                    'paid_amount' => 0,
                    'unpaid_amount' => 0,
                    'refund_order_count' => 0,
                    'refund_amount' => 0,
                    'commission_money' => 0,
                    'commission_base' => 0,
                    'visit_count' => 0
                ];
            }
            return $channel;
        };
        $mergeOrders = function ($channel, array $row) use (&$channels, $initializeChannel) {
            $channel = $initializeChannel($channel);
            foreach ([
                'order_count',
                'paid_order_count',
                'unpaid_order_count',
                'order_total',
                'paid_amount',
                'unpaid_amount',
                'refund_order_count',
                'refund_amount',
                'commission_money',
                'commission_base'
            ] as $field) {
                $channels[$channel][$field] += (float)($row[$field] ?? 0);
            }
        };

        $linkChannels = Db::name('influencer_link')
            ->where('influencer_id', $influencerId)
            ->distinct(true)
            ->column('utm_source');
        foreach ($linkChannels as $channel) {
            $initializeChannel($channel);
        }

        $visitChannel = "COALESCE(NULLIF(ilv.utm_source, ''), '未设置渠道')";
        $visitQuery = Db::name('user_visit')
            ->alias('uv')
            ->join('influencer_link ilv', 'ilv.influencer_link_id = uv.influencer_link_id')
            ->where('uv.type', 'page')
            ->where('ilv.influencer_id', $influencerId)
            ->field("$visitChannel AS channel, COUNT(*) AS visit_count")
            ->group($visitChannel)
            ->select()
            ->toArray();
        foreach ($visitQuery as $row) {
            $channel = $initializeChannel($row['channel']);
            $channels[$channel]['visit_count'] += (int)$row['visit_count'];
        }

        $linkOrderChannel = "COALESCE(NULLIF(l.utm_source, ''), '未设置渠道')";
        $linkOrders = Db::name('influencer_order')
            ->alias('io')
            ->join('influencer_link l', 'l.influencer_link_id = io.influencer_link_id')
            ->where('io.influencer_id', $influencerId)
            ->where('io.attribution_type', 1)
            ->where('l.influencer_id', $influencerId)
            ->field("
                $linkOrderChannel AS channel,
                COUNT(*) AS order_count,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN io.settle_status = 0 THEN 1 ELSE 0 END) AS unpaid_order_count,
                SUM(io.pay_price) AS order_total,
                SUM(CASE WHEN io.settle_status IN (1, 2) THEN io.pay_price ELSE 0 END) AS paid_amount,
                SUM(CASE WHEN io.settle_status = 0 THEN io.pay_price ELSE 0 END) AS unpaid_amount,
                SUM(CASE WHEN io.settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count,
                SUM(CASE WHEN io.settle_status = 3 THEN io.pay_price ELSE 0 END) AS refund_amount,
                SUM(io.commission_money) AS commission_money,
                SUM(IFNULL(io.commission_base, io.pay_price)) AS commission_base
            ")
            ->group($linkOrderChannel)
            ->select()
            ->toArray();
        foreach ($linkOrders as $row) {
            $mergeOrders($row['channel'], $row);
        }

        $couponOrders = Db::name('influencer_order')
            ->where('influencer_id', $influencerId)
            ->where('attribution_type', 2)
            ->field("
                COUNT(*) AS order_count,
                SUM(CASE WHEN settle_status IN (1, 2) THEN 1 ELSE 0 END) AS paid_order_count,
                SUM(CASE WHEN settle_status = 0 THEN 1 ELSE 0 END) AS unpaid_order_count,
                SUM(pay_price) AS order_total,
                SUM(CASE WHEN settle_status IN (1, 2) THEN pay_price ELSE 0 END) AS paid_amount,
                SUM(CASE WHEN settle_status = 0 THEN pay_price ELSE 0 END) AS unpaid_amount,
                SUM(CASE WHEN settle_status = 3 THEN 1 ELSE 0 END) AS refund_order_count,
                SUM(CASE WHEN settle_status = 3 THEN pay_price ELSE 0 END) AS refund_amount,
                SUM(commission_money) AS commission_money,
                SUM(IFNULL(commission_base, pay_price)) AS commission_base
            ")
            ->find();
        $influencerChannel = Db::name('influencer')
            ->where('influencer_id', $influencerId)
            ->value('channel');
        if ($couponOrders && (int)$couponOrders['order_count'] > 0) {
            $mergeOrders($influencerChannel, $couponOrders);
        }

        $rows = array_values($channels);

        foreach ($rows as &$channel) {
            $channel['conversion_rate'] = (int)$channel['visit_count'] > 0
                ? round((int)$channel['paid_order_count'] / (int)$channel['visit_count'] * 100, 2)
                : 0;
            $channel['commission_rate'] = (float)$channel['commission_base'] > 0
                ? round((float)$channel['commission_money'] / (float)$channel['commission_base'] * 100, 2)
                : 0;
            unset($channel['commission_base']);
        }
        unset($channel);

        return $rows;
    }

    public function idGet($id)
    {
        return InfluencerLink::getDB()->where('influencer_link_id',$id)->find();
    }

    public function getLinks($fid)
    {
        return InfluencerLink::getDB()->where('influencer_id',$fid)->field('influencer_link_id,influencer_id')->select();
    }

    public function codeGet($code)
    {
        return $this->dao->getWhere(['link_code'=>$code]);
    }

    public function delete($id)
    {
        return $this->dao->update($id,['status'=>-1]);
    }

    public function linkInc($id,$money,$total_commission_amount=0,$total_freight=0,$pay_price=0)
    {
        $info = $this->dao->get($id);
        $update = [
            'order_total' => (float)$info['order_total'] + $pay_price,
            'total_commission_amount' => (float)$total_commission_amount + (float)$info['total_commission_amount'],
            'total_freight' => (float)$total_freight + (float)$info['total_freight'],
            'total_commission' => (float)$money + (float)$info['total_commission'],
        ];
        return $this->dao->update($id,$update);
    }

    public function linkDec($id,$pay_price)
    {
        $info = $this->dao->get($id);
        return $this->dao->update($id,['cumulative_refund'=>(float)$info['cumulative_refund']+(float)$pay_price]);
    }
}
