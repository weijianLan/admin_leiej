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
namespace app\common\repositories\system\financial;


use app\common\dao\system\financial\FinancialDao;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\service\StoreBankRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\user\UserBillRepository;
use FormBuilder\Factory\Elm;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Route;

class FinancialRepository extends BaseRepository
{
    public function __construct(FinancialDao $dao)
    {
        $this->dao = $dao;
    }

    public function financialAccountForm($id)
    {
        $merchant = app()->make(MerchantRepository::class)->search(['mer_id' => $id])->find();

        $form = Elm::createForm(Route::buildUrl('merchantFinancialAccountSave',['id' => $id])->build());
        $form->setRule([
            Elm::radio('financial_type', lang('ransfer_type'), $merchant->financial_type)
                ->setOptions([
                    ['value' => 1, 'label' => lang('bank_card')],
//                    ['value' => 2, 'label' => '微信'],
//                    ['value' => 3, 'label' => '支付宝'],
                ])->control([
                    [
                        'value' => 1,
                        'rule'=> [
                            Elm::input('name', lang('name'))->value($merchant->financial_bank->name??'')->required(),
                            Elm::input('bank', lang('bank_of_account'))->value($merchant->financial_bank->bank??'')->required(),
                            Elm::input('bank_code', lang('bank_card_number'))->value($merchant->financial_bank->bank_code??'')->required(),
                        ]
                    ],
                    [
                        'value' => 2,
                        'rule'=> [
                            Elm::input('name', lang('name'))->value($merchant->financial_wechat->name??'')->required(),
                            Elm::input('wechat', lang('WeChat_ID'))->value($merchant->financial_wechat->wechat??'')->required(),
                            Elm::frameImage('wechat_code', lang('payment_QR_code'), '/' . config('admin.merchant_prefix') . '/setting/uploadPicture?field=wechat_code&type=1')->value($merchant->financial_wechat->wechat_code??'')->modal(['modal' => false])->width('896px')->height('480px'),
                        ]
                    ],
                    [
                        'value' => 3,
                        'rule'=> [
                            Elm::input('name', lang('name'))->value($merchant->financial_alipay->name??'')->required(),
                            Elm::input('alipay', lang('Alipay_account'))->value($merchant->financial_alipay->alipay??'')->required(),
                            Elm::frameImage('alipay_code', lang('payment_QR_code'), '/' . config('admin.merchant_prefix') . '/setting/uploadPicture?field=alipay_code&type=1')->value($merchant->financial_alipay->alipay_code??'')->modal(['modal' => false])->width('896px')->height('480px'),
                        ]
                    ],

                ]),
        ]);
        return $form->setTitle(lang('transfer_information'));
    }

    /**
     * TODO 保存转账信息
     * @param int $merId
     * @param array $data
     * @author Qinii
     * @day 3/18/21
     */
    public function saveAccount(int $merId,array $data)
    {
        switch ($data['financial_type'])
        {
            case 1:
                $key = 'financial_bank' ;
                $update = [
                    'name' => $data['name'],
                    'bank' => $data['bank'],
                    'bank_code' => $data['bank_code'],
                ];
                break;
            case 2:
                $key = 'financial_wechat' ;
                $update = [
                    'name' => $data['name'],
                    //'idcard' => $data['idcard'],
                    'wechat' => $data['wechat'],
                    'wechat_code' => $data['wechat_code'],
                ];
                break;
            case 3:
                $key = 'financial_alipay' ;
                $update = [
                    'name' => $data['name'],
                    //'idcard' => $data['idcard'],
                    'alipay' => $data['alipay'],
                    'alipay_code' => $data['alipay_code'],
                ];
                break;
        }
        return app()->make(MerchantRepository::class)->update($merId,[$key => json_encode($update),'financial_type' => $data['financial_type']]);
    }

    public function applyForm(int $merId)
    {
        $merchant = app()->make(MerchantRepository::class)->search(['mer_id' => $merId])->find();
        $extract_minimum_line = systemConfig('extract_minimum_line') ?: 0;
        $extract_minimum_num = systemConfig('extract_minimum_num');
        $_line = bcsub($merchant->mer_money,$extract_minimum_line,2);
        $_extract = ($_line < 0) ? 0 : $_line;
        //$_extract = ($money > 0) ? $money : 0;
        $bank = app()->make(StoreBankRepository::class);
        $bankList = $bank->getAllList(['mer_id'=>$merId]);
        $options = [];
        $control = [];
        $default = 1;
        foreach ($bankList as $k=>$v){
            $name = $v['bank_name'] ? ' - '.$v['bank_name'] : '';
            $options[] = [
                'value' => $v['bank_id'],
                'label' => $v['account_type'] . $name
            ];
            $control[] = [
                'value' => $v['bank_id'],
                'rule'  => [
                    [
                        'type' => 'span',
                        'title' => lang('account_name'),
                        'native' => false,
                        'children' => [$v['account_name']]
                    ],
                    [
                        'type' => 'span',
                        'title' => lang('account_number'),
                        'native' => false,
                        'children' => [$v['account_number']]
                    ],
                    [
                        'type' => 'span',
                        'title' => lang('bank_name'),
                        'native' => false,
                        'children' => [$v['bank_name'] ?? lang('not_specified')]
                    ],
                ]
            ];
            if($k == 0){
                $default = $v['bank_id'];
            }
        }
        $depositMoney = (float)$merchant->mer_money - (float)$merchant->freeze_money;
        $deposit = $depositMoney > 0 ? $depositMoney : 0;
        $form = Elm::createForm(Route::buildUrl('merchantFinancialCreateSave')->build());
        $form->setRule([
            [
                'type' => 'span',
                'title' => lang('Merchant_name'),
                'children' => [$merchant->mer_name]
            ],
            [
                'type' => 'span',
                'title' => lang('Merchant_ID'),
                'children' => ["$merId"]
            ],

            [
                'type' => 'span',
                'title' => lang('hint'),
                'children' => [lang('minimum_withdrawal_amount').$extract_minimum_line.';'.lang('service_charge').$merchant->commission_rate.'%']
            ],
            [
                'type' => 'span',
                'title' => lang('merchant_balance'),
                'children' => [$merchant->mer_money]
            ],
            [
                'type' => 'span',
                'title' => lang('merchant_withdrawable_amount'),
                'children' => [(string)$deposit] //$_extract
            ],

            Elm::select('financial_type', lang('ransfer_type'),$default)
                ->setOptions($options)->control($control),
            Elm::number('extract_money', lang('application_amount'))->value($extract_minimum_num)->required(),
        ]);
        return $form->setTitle(lang('request_a_transfer'));
    }

    /**
     * TODO 保存申请
     * @param int $merId
     * @param array $data
     * @author Qinii
     * @day 3/19/21
     */
    public function saveApply(int $merId,array $data)
    {
        $make = app()->make(MerchantRepository::class);
        $merchant = $make->search(['mer_id' => $merId])->field('*')->find();
        $merchantBankId = $data['financial_type'];
        $bank = app()->make(StoreBankRepository::class);
        $bankInfo = $bank->get($merchantBankId);
        $depositMoney = (float)$merchant->mer_money - (float)$merchant->freeze_money;
        if($depositMoney <= 0) throw new ValidateException('余额不足');

        if (empty($bankInfo)) throw new ValidateException('未填写银行转账信息');
//        if($data['financial_type'] == 1){
//            $financial_account = $merchant->financial_bank;
//        }elseif ($data['financial_type'] == 2){
//            $financial_account = $merchant->financial_wechat;
//        }elseif ($data['financial_type'] == 3){
//            $financial_account = $merchant->financial_alipay;
//        }
//        if(empty($financial_account)) throw new ValidateException('未填写银行转账信息');
        $financial_account = [
            'name' => $bankInfo['account_name'],
            'bank' => $bankInfo['bank_name'],
            'bank_code' => $bankInfo['account_number']
        ];
        $extract_maxmum_num = systemConfig('extract_maxmum_num');
        if($extract_maxmum_num !== 0 && $data['extract_money'] > $extract_maxmum_num) throw new ValidateException('单次申请金额不得大于'.$extract_maxmum_num.'元');
        //最低提现额度
        $extract_minimum_line = systemConfig('extract_minimum_line') ? systemConfig('extract_minimum_line') : 0;
        $_line = bcsub($merchant->mer_money,$extract_minimum_line,2);
        if($_line < $extract_minimum_line) throw new ValidateException('余额大于'.$extract_minimum_line.'才可提现');
        if($data['extract_money'] > $_line) throw new ValidateException('提现金额大于可提现金额');

        //最低提现金额
        $extract_minimum_num = systemConfig('extract_minimum_num');
        if($data['extract_money'] < $extract_minimum_num) throw new ValidateException('最低提现金额'.$extract_minimum_num);

        //可提现金额
        $_line = bcsub($merchant->mer_money,$extract_minimum_line,2);
        if($_line < 0) throw new ValidateException('余额大于'.$extract_minimum_line.'才可提现');

        //最低提现金额
        if($data['extract_money'] < $extract_minimum_num) throw new ValidateException('最低提现金额'.$extract_minimum_num);

        //不足提现最低金额
        if($_line < $extract_minimum_num) throw new ValidateException('提现金额不足');

        $_money = bcsub($merchant['mer_money'],$data['extract_money'],2);

        $sn = date('YmdHis'.$merId);
        $service_charge = (float)$data['extract_money'] * ((float)$merchant['commission_rate'] / 100);
        $ret = [
            'status' => 0,
            'mer_id' => $merId,
            'mer_money' => $_money,
            'financial_sn' => $sn,
            'extract_money' => $data['extract_money'],
            'financial_type' => $data['financial_type'],
            'financial_account' => json_encode($financial_account),
            'financial_status' => 0,
            'mer_admin_id' => $data['mer_admin_id'],
            'mark'  => $datap['mark']??'',
            'service_charge'  => $service_charge,
            'arrival_amount'  => (float)$data['extract_money'] - $service_charge,
            'account_type'  => $bankInfo['account_type'],
        ];
        Db::transaction(function()use($merId,$ret,$data,$make){
            $this->dao->create($ret);
            $make->subMoney($merId,(float)$data['extract_money']);
        });
    }


    /**
     * TODO 商户列表
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 3/19/21
     */
    public function getAdminList(array $where,int $page,int $limit)
    {
        $where['is_del'] = 0;
        $query = $this->dao->search($where)->with([
            'merchant' => function($query){
                $query->field('mer_id,mer_name,is_trader,mer_avatar,mer_phone,mer_address');
            }
        ]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();

        return compact('count','list');
    }


    /**
     * TODO 取消/拒绝 变更状态返还余额
     * @param $merId
     * @param $id
     * @param $data
     * @author Qinii
     * @day 3/19/21
     */
    public function cancel(?int $merId,int $id,array $data)
    {
        $where = [
            'financial_id' => $id,
            'is_del' => 0,
            'status' => 0
        ];
        if($merId) $where['mer_id'] = $merId;
        $res = $this->dao->getWhere($where);
        if(!$res) throw new ValidateException('数据不存在');
        if($res['financial_status'] == 1) throw new ValidateException('当前状态无法完成此操作');
        $merId = $merId?? $res['mer_id'];
        Db::transaction(function()use($merId,$res,$id,$data) {
            $this->dao->update($id,$data);
            app()->make(MerchantRepository::class)->addMoney($merId, (float)$res['extract_money']);
        });
    }

    /**
     * TODO
     * @param $id
     * @return \FormBuilder\Form
     * @author Qinii
     * @day 4/21/21
     */
    public function markForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('merchantFinancialMark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('mark', '备注', $data['mark'])->required(),
        ]);
        return $form->setTitle('修改备注');
    }

    /**
     * TODO
     * @param $id
     * @return \FormBuilder\Form
     * @author Qinii
     * @day 4/21/21
     */
    public function adminMarkForm($id)
    {
        $data = $this->dao->get($id);
        $form = Elm::createForm(Route::buildUrl('systemFinancialMark', ['id' => $id])->build());
        $form->setRule([
            Elm::text('admin_mark', '备注', $data['admin_mark'])->required(),
        ]);
        return $form->setTitle('修改备注');
    }

    /**
     * TODO 详情
     * @param $id
     * @return array|\think\Model|null
     * @author Qinii
     * @day 4/22/21
     */
    public function detail($id,$merId=0)
    {
        $where[$this->dao->getPk()] = $id;
        if($merId) $where['mer_id'] = $merId;
        $data = $this->dao->getSearch($where)->with(['merchant' => function($query){
            $query->field('mer_id,mer_name,mer_avatar');
        }])->find();
        if(!$data) throw new ValidateException('数据不存在');
        return $data;
    }

    /**
     * TODO 头部统计
     * @return array
     * @author Qinii
     * @day 4/22/21
     */
    public function getTitle()
    {
        $make = app()->make(MerchantRepository::class);
        //应付商户金额 = 所有商户的余额之和
        $all = $make->search(['is_del' => 0])->sum('mer_money');
        //商户可提现金额 = （每个商户的余额 - 平台设置的最低提现额度） 之和
        $extract_minimum_line = systemConfig('extract_minimum_line') ?: 0;
        //old
//        $ret = $make->search(['is_del' => 0])->where('mer_money','>',$extract_minimum_line)
//            ->field("sum(mer_money - $extract_minimum_line) as  money")
//            ->find();
        $ret = $make->search(['is_del' => 0])->where('mer_money','>',$extract_minimum_line)
            ->field("sum(mer_money - freeze_money) as  money")
            ->find();
        $money = $ret->money;
        //申请转账的商户数 = 申请提现且未转账的商户数量
        $where = [
            "financial_status" => 0
        ];
        $query = $this->dao->getSearch($where)->where('status','>',-1);
        $count = $query->group('mer_id')->count();
        //申请转账的总金额 = 申请提现已通过审核，且未转账的申请金额 之和
        $where['status'] = 1;
        //$all_ = $this->dao->getSearch($where)->sum('extract_money');
        $all_ing = $this->dao->getSearch($where)->sum('arrival_amount');
        $all_arrival = $this->dao->getSearch($where)->sum('extract_money');
        $all_service = $this->dao->getSearch(['status'=>1,'financial_status'=>1])->sum('service_charge');
        $all_transfer = $this->dao->getSearch(['financial_status'=>1])->sum('arrival_amount');
        $all_apply = $this->dao->getSearch(['financial_status'=>1])->sum('extract_money');
        $where['status'] = 0;
        $all_0 = $this->dao->getSearch($where)->sum('extract_money');
//        $merLockMoney = app()->make(UserBillRepository::class)->merchantLickMoney();
        $merLockMoney = $make->search(['is_del' => 0])->sum('freeze_money');
        $stat = [
            [
                'className' => 'el-icon-s-goods',
                'count' => $all,
                'field' => '比索',
                'name' => '商户余额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $money,
                'field' => '比索',
                'name' => '商户可提现金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $merLockMoney,
                'field' => '比索',
                'name' => '商户冻结金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_apply,
                'field' => '比索',
                'name' => '已申请总金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_transfer,
                'field' => '比索',
                'name' => '已转账总金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_service,
                'field' => '比索',
                'name' => '已收取手续费'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_arrival,
                'field' => '比索',
                'name' => '申请中金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_ing,
                'field' => '比索',
                'name' => '待转账金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_0,
                'field' => '比索',
                'name' => '待审核金额'
            ],
        ];

        return $stat;
    }

    public function getFadeQi()
    {
        $make = app()->make(MerchantRepository::class);
        //应付商户金额 = 所有商户的余额之和
        $all = $make->search(['is_del' => 0])->sum('mer_money');
        //商户可提现金额 = （每个商户的余额 - 平台设置的最低提现额度） 之和
        $extract_minimum_line = systemConfig('extract_minimum_line') ?: 0;
        $ret = $make->search(['is_del' => 0])->where('mer_money','>',$extract_minimum_line)
            ->field("sum(mer_money - $extract_minimum_line) as  money")
            ->find();
        $money = $ret->money;
        //申请转账的商户数 = 申请提现且未转账的商户数量
        $where = [
            "financial_status" => 0
        ];
        $query = $this->dao->getSearch($where)->where('status','>',-1);
        $count = $query->group('mer_id')->count();
        //申请转账的总金额 = 申请提现已通过审核，且未转账的申请金额 之和
        $where['status'] = 1;
        $all_ = $this->dao->getSearch($where)->sum('extract_money');
        $where['status'] = 0;
        $all_0 = $this->dao->getSearch($where)->sum('extract_money');
        $merLockMoney = app()->make(UserBillRepository::class)->merchantLickMoney();
        $stat = [
            [
                'className' => 'el-icon-s-goods',
                'count' => $all,
                'field' => '元',
                'name' => '应付商户金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $money,
                'field' => '元',
                'name' => '商户可提现金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $count,
                'field' => '个',
                'name' => '申请转账的商户数'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_,
                'field' => '元',
                'name' => '申请转账的总金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $all_0,
                'field' => '元',
                'name' => '待审核的总金额'
            ],
            [
                'className' => 'el-icon-s-goods',
                'count' => $merLockMoney,
                'field' => '元',
                'name' => '商户冻结金额'
            ],
        ];

        return $stat;
    }
}
