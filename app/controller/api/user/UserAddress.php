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


namespace app\controller\api\user;

use app\common\repositories\store\CityAreaRepository;
use app\common\repositories\store\MexicoAreaRepository;
use app\common\repositories\user\UserRepository;
use think\App;
use crmeb\basic\BaseController;
use app\validate\api\UserAddressValidate as validate;
use app\common\repositories\user\UserAddressRepository as repository;
use think\exception\ValidateException;

class UserAddress extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * UserAddress constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    public function lst()
    {
        return app('json')->success($this->repository->getList($this->request->uid()));
    }

    public function detail($id)
    {
        $uid = $this->request->uid();
        if (!$this->repository->existsWhere(['address_id' => $id, 'uid' => $uid])) {
            return app('json')->fail(lang('Address_does_not_exist'));
        }
        return app('json')->success($this->repository->get($id, $uid));
    }

    /**
     * @param validate $validate
     * @return mixed
     * @author Qinii
     */
    public function create(validate $validate)
    {
        $data = $this->checkParams($validate);
        if ($data['is_default']) {
            $this->repository->changeDefault($this->request->uid());
        } else {
            if (!$this->repository->defaultExists($this->request->uid())) $data['is_default'] = 1;
        }
        $data['uid'] = $this->request->uid();
        if(isset($data['email']) && $data['email']){
            $user = app()->make(\app\common\model\user\User::class);

            $userInfo = $user->where('uid',$data['uid'])->find();
            if($userInfo['email'] == ''){
                $user = app()->make(UserRepository::class)->bindEmail($data['uid'],$data['email']);
            }
        }
        if ($data['address_id']) {
            if (!$this->repository->fieldExists($data['address_id'], $this->request->uid()))
                return app('json')->fail(lang('Information_doesn_t_exist'));
            $this->repository->update($data['address_id'], $data);
            return app('json')->success(lang('Edit_success'));
        };
        $address = $this->repository->create($data);
        return app('json')->success(lang('successfully_added'), $address->toArray());
    }

    /**
     * @param $id
     * @param validate $validate
     * @return mixed
     * @author Qinii
     */
    public function update($id, validate $validate)
    {
        if (!$this->repository->fieldExists($id, $this->request->uid()))
            return app('json')->fail(lang('Information_doesn_t_exist'));
        $data = $this->checkParams($validate);
        if ($data['is_default']) $this->repository->changeDefault($this->request->uid());
        $this->repository->update($id, $data);
        return app('json')->success(lang('Edit_success'));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     */
    public function delete($id)
    {
        if (!$this->repository->fieldExists($id, $this->request->uid()))
            return app('json')->fail(lang('Information_doesn_t_exist'));
        if ($this->repository->checkDefault($id))
            return app('json')->fail(lang('The_default_address_cannot_be_deleted'));
        $this->repository->delete($id);
        return app('json')->success(lang('successfully_delete'));
    }

    public function editDefault($id)
    {
        if (!$this->repository->fieldExists($id, $this->request->uid()))
            return app('json')->fail(lang('Information_doesn_t_exist'));
        $this->repository->changeDefault($this->request->uid());
        $this->repository->update($id, ['is_default' => 1]);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * @param validate $validate
     * @return array
     * @author Mr_blue
     */
    public function checkParams(validate $validate)
    {
        $data = $this->request->params(['address_id','province','city','city_id','district','street','state','state_id','real_name','last_name', 'phone', 'detail', 'post_code', 'external_number','is_default','area_code','email']);
        $validate->check($data);
        //[$province, $city, $district, $street] = ((array)$data['area']) + [null, null, null, null];
        //$last = $street ?? $district ?? $city ?? $province;

//        [$province, $city, $district] = ((array)$data['area']) + [null, null, null];
//        $last = $district ?? $city ?? $province;
//        if (!$last) {
//            throw new ValidateException(lang('Please_select_the_correct_shipping_address'));
//        }

        //$make = app()->make(CityAreaRepository::class);
//        $make = app()->make(MexicoAreaRepository::class);
//        if (!$make->existsWhere(['id' => $last['id']])) {
//            throw new ValidateException(lang('Please_improve_your_area'));
//        }

//        if ($make->search([])->where('id', 'in', array_column($data['area'], 'id'))->count() !== count($data['area'])) {
//            throw new ValidateException(lang('Please_select_the_correct_shipping_address'));
//        }


//        if (isset($street)) {
//            $data['street'] = $street['name'];
//            $data['street_id'] = $street['id'];
//        }
        return $data;
    }
}
