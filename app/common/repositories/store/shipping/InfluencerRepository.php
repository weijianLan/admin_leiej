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

use app\common\model\store\shipping\Influencer;
use app\common\model\user\User;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\InfluencerDao as dao;
use crmeb\exceptions\AuthException;
use crmeb\services\JwtTokenService;
use FormBuilder\Factory\Elm;
use think\db\exception\DbException as DbExceptionAlias;
use think\facade\Cache;
use think\facade\Config;
use think\facade\Db;
use think\facade\Route;

/**
 * Class InfluencerRepository
 * @package app\common\repositories\store\shipping
 * @day 2026/7/23
 * @mixin dao
 */
class InfluencerRepository extends BaseRepository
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
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)->field('*')
            ->hidden(['password'])->select();
        return compact('count', 'list');
    }


    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2026/7/29
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemInfluencerCreate')->build() : Route::buildUrl('systemInfluencerUpdate', ['id' => $id])->build());
        if (!is_null($id)) {
            unset($formData['password']);
        }
        $passwordInput = Elm::input('password', '登录密码')->value('');
        if (is_null($id)) {
            // 添加模式：必填
            $passwordInput->required();
        } else {
            // 编辑模式：非必填，并加提示
            $passwordInput->placeholder('不修改请留空');
        }
        $rules = [];
        if (!is_null($id)) {
            $rules[] = Elm::select('status', '合作状态', 1)->options([
                ['value' => 1, 'label' => '正常'],
                ['value' => 2, 'label' => '暂停合作'],
                ['value' => 3, 'label' => '终止合作'],
            ]);
        }
        $rules = array_merge($rules, [
            Elm::input('name', '达人名称')->required(),
            Elm::input('email', '邮箱')->required(),
            Elm::input('phone', '联系方式')
                ->required('请输入联系方式')
                ->maxlength(10)
                ->validate([
                    ['pattern' => '^\\d{10}$', 'message' => '手机号必须是10位数字'],
                ]),
            $passwordInput,
            //Elm::input('password', '登录密码')->value('')->required(),
            Elm::input('country', '国家'),
            Elm::select('channel', '来源渠道', 'TikTok')->options([
                ['value' => 'TikTok', 'label' => 'TikTok'],
                ['value' => 'Facebook', 'label' => 'Facebook'],
                ['value' => 'Kol', 'label' => 'Kol'],
                ['value' => 'Affiliate', 'label' => 'Affiliate'],
                ['value' => 'Youtube', 'label' => 'Youtube'],
                ['value' => 'Instagram', 'label' => 'Instagram']
            ]),
            Elm::number('discount', '优惠码成交价比例（%）', 0)->min(0)->max(100)->step(1)->required(),
            Elm::number('commission_rate', '佣金比例（%）', 0)->step(0.01)->precision(2)->required(),
            Elm::number('promotion_amount', '一级推广金额', 0),
            Elm::number('commission_rate2', '二级佣金', 0)->step(0.01)->precision(2),
            Elm::number('promotion_amount2', '二级推广金额', 0),
            Elm::number('commission_rate3', '三级佣金', 0)->step(0.01)->precision(2),
            Elm::number('promotion_amount3', '三级推广金额', 0),
            Elm::input('social_media_link', '达人主页链接'),

            Elm::input('remark', '备注'),
        ]);
        $form->setRule($rules);

        return $form->setTitle(is_null($id) ? '添加达人' : '编辑达人')->formData($formData);
    }

    public function updateForm(?int$merId,$id)
    {
        return $this->form($merId, $id, $this->dao->get($id)->toArray());
    }

    public function auditForm(int $merId, ?int $id = null, array $formData = [])
    {
        $form = Elm::createForm(Route::buildUrl('systemInfluencerAuditSave', ['id' => $id])->build());
        $form->setRule([
            Elm::radio('status', '审核状态', 1)->options([['value' => -1, 'label' => '拒绝'], ['value' => 1, 'label' => '通过']])->control([
                ['value' => -1, 'rule' => [
                    Elm::textarea('cause', '拒绝原因', '')->required()
                ]],
                ['value' => 1, 'rule' => [
                    Elm::number('commission_rate', '佣金比例（%）', 0)->step(0.01)->precision(2)->required(),
                    Elm::number('promotion_amount', '一级推广金额', 0),
                    Elm::number('commission_rate2', '二级佣金', 0)->step(0.01)->precision(2),
                    Elm::number('promotion_amount2', '二级推广金额', 0),
                    Elm::number('commission_rate3', '三级佣金', 0)->step(0.01)->precision(2),
                    Elm::number('promotion_amount3', '三级推广金额', 0)
                ]]
            ]),
            Elm::input('remark', '备注'),
        ]);

        return $form->setTitle('审核达人')->formData($formData);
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

    public function options()
    {
        return $this->dao->selectWhere(['status'=>1], 'influencer_id,name,email,phone,ref_code,create_time,status')->toArray();
    }

    public function allOptions()
    {
        $data = Influencer::getDB()->where('status',1)->order('influencer_id ASC')->column('name', 'influencer_id');
        $options = [];
        foreach ($data as $value => $label) {
            $options[] = compact('value', 'label');
        }
        return $options;
    }

    public function getOptions()
    {
        return $this->dao->selectWhere(['status' => 1], '*');
    }


    public function getVal($id)
    {
        return Influencer::getDB()->where('influencer_id',$id)->value('ref_code');
    }

    public function productCommissionRates(int $influencerId, array $productIds): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (!$productIds) {
            return [];
        }

        return Db::name('influencer_product')
            ->where('influencer_id', $influencerId)
            ->whereIn('product_id', $productIds)
            ->column('commission_rate', 'product_id');
    }

    public function emailFind($email)
    {
        return Influencer::getDB()->where('email',$email)->find();
    }

    public function createToken(Influencer $influencer)
    {
        $service = new JwtTokenService();
        $exp = intval(Config::get('admin.influencer_token_valid_exp', 15));
        $token = $service->createToken($influencer->influencer_id, 'influencer', strtotime("+ {$exp}day"));
        $this->cacheToken($token['token'], $token['out']);
        return $token;
    }

    public function cacheToken(string $token, int $exp)
    {
        Cache::store('file')->set('influencer_' . $token, time() + $exp, $exp);
    }

    public function checkToken(string $token)
    {
        $cache = Cache::store('file');
        $has = $cache->has('influencer_' . $token);
        if (!$has)
            throw new AuthException('无效的token');
        $lastTime = $cache->get('influencer_' . $token);
        if (($lastTime + (intval($cache->get('admin.influencer_token_valid_exp', 15))) * 24 * 60 * 60) < time())
            throw new AuthException('token 已过期');
    }

    public function updateToken(string $token)
    {
        Cache::store('file')->set('influencer_' . $token, time(), intval(Config::get('admin.influencer_token_valid_exp', 15)) * 24 * 60 * 60);
    }

    public function returnToken($influencer, $tokenInfo)
    {
        $influencer = $influencer->hidden(['password', 'create_time', 'mark', 'status'])->toArray();
        return [
            'token' => $tokenInfo['token'],
            'exp' => $tokenInfo['out'],
            'influencer' => $influencer
        ];
    }

    public function clearToken(string $token)
    {
        Cache::delete('influencer_' . $token);
    }

    public function encodePassword($password)
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public function idGet($id)
    {
        return Influencer::getDB()->where('influencer_id',$id)->hidden(['password'])->find();
    }

    /**
     * @param $id  //达人ID
     * @param $money  //佣金金额
     * @param $price  //订单金额
     * @param $order_id  //订单ID
     * @return int
     * @throws DbExceptionAlias
     */
    public function balanceInc($id,$money,$price,$order_id)
    {
        Db::transaction(function () use ($id,$money,$price,$order_id) {
            $info = Influencer::getDB()->where('influencer_id',$id)->lock(true)->find();
            if (empty($info)) {
                throw new \Exception('达人不存在');
            }
            if ((float) $info['frozen_balance'] < (float) $money) {
                throw new \Exception('冻结余额不足');
            }
            $total = (float)$info['balance'] + (float)$money;
            $frozen_balance = (float)$info['frozen_balance'] - (float)$money;
            $bill = app()->make(InfluencerBillRepository::class);
            $insert = [
                'influencer_id' => $id,
                'type'  => 1,
                'amount' => $money,
                'balance' => round($total,2),
                'link_id'   => $order_id
            ];
            $bill->create($insert);
            return $this->dao->update($id, [
                'balance'               => round($total, 2),
                'frozen_balance'        => round($frozen_balance, 2),
            ]);
        });
    }

    /**
     * @param $id  //达人ID
     * @param $money  //佣金金额
     * @param $price  //订单金额
     * @param $order_id  //订单ID
     * @return int
     * @throws DbExceptionAlias
     */
    public function balanceDec($id,$money,$price,$order_id)
    {
        Db::transaction(function () use ($id,$money,$price,$order_id) {
            $info = Influencer::getDB()->where('influencer_id',$id)->lock(true)->find();
            if (empty($info)) {
                throw new \Exception('达人不存在');
            }

            $total = (float)$info['balance'] - (float)$money;
            $bill = app()->make(InfluencerBillRepository::class);
            $insert = [
                'influencer_id' => $id,
                'type'  => 3,
                'amount' => $money,
                'balance' => round($total,2),
                'link_id'   => $order_id
            ];
            $bill->create($insert);
            $update = [
                'balance' => $total,
                'cumulative_refund' => (float)$info['cumulative_refund'] + (float)$price,
                'cumulative_refund_commission' => (float)$info['cumulative_refund_commission'] + (float)$money,
            ];
            return $this->dao->update($id,$update);
        });
    }

    /**
     * @param $id //达人ID
     * @param $money //佣金金额
     * @param int $total_commission_amount
     * @param int $total_freight
     * @param int $pay_price
     * @return int
     * @throws DbExceptionAlias
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function frozenInc($id,$money,$total_commission_amount=0,$total_freight=0,$pay_price=0)
    {
        $info = Influencer::getDB()->where('influencer_id',$id)->find();
        $frozen_balance = (float)$info['frozen_balance'] + (float)$money;
        $update = [
            'frozen_balance' => $frozen_balance,
            'total_promotion_money' => $info['total_promotion_money'] + $pay_price,
            'total_commission_amount' => (float)$total_commission_amount + (float)$info['total_commission_amount'],
            'total_freight' => (float)$total_freight + (float)$info['total_freight'],
            'total_commission' => (float)$money + (float)$info['total_commission'],
        ];
        return $this->dao->update($id,$update);
    }

    /**
     * @param $id //达人ID
     * @param $money //佣金金额
     * @param $pay_price
     * @return int
     * @throws DbExceptionAlias
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function frozenDec($id,$money,$pay_price)
    {
        $info = Influencer::getDB()->where('influencer_id',$id)->find();
        $frozen_balance = (float)$info['frozen_balance'] - (float)$money;
        $update = [
            'frozen_balance'=>$frozen_balance,
            'cumulative_refund' => (float)$info['cumulative_refund']+(float)$pay_price,
            'cumulative_refund_commission' => (float)$info['cumulative_refund'] + $money
        ];
        return $this->dao->update($id,$update);
    }
}
