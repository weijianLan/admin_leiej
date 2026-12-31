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

namespace app\controller\api\community;

use app\common\repositories\community\CommunityRepository;
use app\common\repositories\system\RelevanceRepository;
use crmeb\basic\BaseController;
use think\App;
use app\common\repositories\community\CommunityReplyRepository as repository;
use think\exception\ValidateException;

class CommunityReply extends BaseController
{
    /**
     * @var CommunityReplyRepository
     */
    protected $repository;

    /**
     * User constructor.
     * @param App $app
     * @param  $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        if (!systemConfig('community_status') ) throw  new ValidateException(lang('The_community_function_is_disabled'));
    }

    /**
     * @return mixed
     * @author Qinii
     */
    public function lst($id)
    {
        if (!systemConfig('community_reply_status'))
            return app('json')->success([
                'count' => 0,
                'all' => 0,
                'start'=>0,
                'list' => []
            ]);
        $where['community_id'] = $id;
        [$page, $limit] = $this->getPage();
        $userInfo = $this->request->isLogin() ? $this->request->userInfo() : null;
        return app('json')->success($this->repository->getApiList($where, $page, $limit, $userInfo));
    }

    /**
     * TODO 发评论
     * @param $id
     * @return \think\response\Json
     * @author Qinii
     * @day 10/29/21
     */
    public function create($id)
    {
        if (!systemConfig('community_reply_status'))
            return app('json')->fail('评论功能未开启');
        if (systemConfig('community_reply_auth') && !$this->request->userInfo()->phone)
            return app('json')->fail('请先绑定手机号');

        $replyId = $this->request->param('reply_id', 0);

        $data = $this->request->params(['content']);
        if (empty($data['content'])) return app('json')->fail(lang('Please_enter_comments'));

        $data['uid'] = $this->request->userInfo()->uid;
        $data['community_id'] = $id;

        $ret = $this->repository->create($replyId,$data);
        return app('json')->success(lang('Comment_on_success'), $ret);
    }

    public function delete($id)
    {
        if (!$this->repository->uidExists($id, $this->request->userInfo()->uid))
            return app('json')->fail(lang('Comments_don_t_exist'));
        $this->repository->delete($id);
        return app('json')->success(lang('Comments_to_delete'));
    }

    /**
     * TODO 评论点赞
     * @param $id
     * @return \think\response\Json
     * @author Qinii
     * @day 10/29/21
     */
    public function start($id)
    {
        if (!systemConfig('community_reply_status'))
            return app('json')->success(lang('Comments_don_t_exist'));
        $status = $this->request->param('status') == 1 ? 1 :0;
        if (!$this->repository->exists($id))
            return app('json')->fail(lang('Comments_don_t_exist'));

        $uid = $this->request->userInfo()->uid;
        $this->repository->setStart($id,$uid, $status);
        if ($status) {
            return app('json')->success(lang('Thumb_up_success'));
        } else {
            return app('json')->success(lang('Cancel_the_thumb_up'));
        }
    }

}
