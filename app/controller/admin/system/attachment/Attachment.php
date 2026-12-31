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


namespace app\controller\admin\system\attachment;


use crmeb\basic\BaseController;
use app\common\repositories\system\attachment\AttachmentCategoryRepository;
use app\common\repositories\system\attachment\AttachmentRepository;
use crmeb\services\upload\storage\Cloudflare;
use crmeb\services\UploadService;
use Exception;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\response\Json;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver; // 或使用 Imagick

/**
 * Class Attachment
 * @package app\controller\admin\system\attachment
 * @author xaboy
 * @day 2020-04-16
 */
class Attachment extends BaseController
{
    /**
     * @var AttachmentRepository
     */
    protected $repository;

    /**
     * @var int
     */
    protected $merId;

    /**
     * Attachment constructor.
     * @param App $app
     * @param AttachmentRepository $repository
     */
    public function __construct(App $app, AttachmentRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        $this->merId = $this->request->merId();
    }

    /**
     * @param int $id
     * @param string $field
     * @param AttachmentCategoryRepository $repository
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-04-15
     */
    public function image($id,$field, AttachmentCategoryRepository $repository)
    {
        $param = $this->request->param(['type']);
        $file = $this->request->file($field);
        if (!$file)
            return app('json')->fail('请上传图片');
        $file = is_array($file) ? $file[0] : $file;
        if ($id) {
            if (!$category = $repository->get($id, $this->merId))
                return app('json')->fail('目录不存在');
            $info = [
                'enname' => $category->attachment_category_enname,
                'id' => $category->attachment_category_id
            ];
        } else {
            $info = [
                'enname' => 'def',
                'id' => 0
            ];
        }

        validate(["$field|图片" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => 'jpg,jpeg,png,bmp,gif',
            'fileMime' => 'image/jpeg,image/png,image/gif',
        ]])->check([$field => $file]);

        $type = systemConfig('upload_type');
        if($type == 5){
            $upload = UploadService::create(1);
            $data = $upload->to($info['enname'])->move($field);
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);

            $path = app()->getRootPath().'public'.str_replace('https://admin.leiej.com','',$res['dir']);

            $data = systemConfig(['r2_account_id', 'r2_bucket_name', 'r2_access_key_id', 'r2_secret_access_key','r2_domain']);
            $config = [
                'accountId' => $data['r2_account_id'],
                'accessKeyId' => $data['r2_access_key_id'],
                'secretAccessKey' => $data['r2_secret_access_key'],
                'bucketName' => $data['r2_bucket_name'],
                'domain' => $data['r2_domain']
            ];
            $upload = new Cloudflare($config);
            $_name = '.'.$file->getOriginalExtension();
            //$file_name = uniqid() . '_' . str_replace($_name,'',$file->getOriginalName()) . $_name;
            $file_name = uniqid() . '_' . time() . $_name;
            $objectKey = $data['r2_bucket_name'].'/' . $file_name;
            $result = $upload->uploadWithPresignedUrl($objectKey, $path);
            unlink($path);
            if ($result['success']) {
                $data = [
                    'attachment_category_id' => $info['id'],
                    //'attachment_name' => str_replace($_name,'',$file->getOriginalName()),
                    'attachment_name' => $file_name,
                    'attachment_src' => $result['url']
                ];
                $attachment = $this->saveImageAttachment($data, $param);
                if (!$attachment) {
                    return app('json')->fail('图片已上传，但附件记录保存失败，请重试');
                }
            } else {
                return app('json')->fail([
                    'success' => false,
                    'message' => '文件上传失败',
                    'http_code' => $result['http_code'],
                    'result' => $result
                ]);
            }
        }else{
            $upload = UploadService::create();
            $data = $upload->to($info['enname'])->move($field);
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);
            $_name = '.'.$file->getOriginalExtension();
            $data = [
                'attachment_category_id' => $info['id'],
                'attachment_name' => str_replace($_name,'',$file->getOriginalName()),
                'attachment_src' => $res['dir']
            ];
            $attachment = $this->saveImageAttachment($data, $param);
            if (!$attachment) {
                return app('json')->fail('图片已上传，但附件记录保存失败，请重试');
            }
        }

        return app('json')->success([
            'src' => $data['attachment_src'],
            'attachment_id' => $attachment->attachment_id
        ]);
    }

    private function saveImageAttachment(array $data, array $param)
    {
        $userId = isset($param['type']) && (int)$param['type'] === 1
            ? 0
            : (int)$this->request->adminId();
        $attachment = $this->repository->create(1, $this->merId, $userId, $data);

        return $attachment && (int)$attachment->attachment_id > 0 ? $attachment : null;
    }

    /**
     * @param int $id
     * @param string $field
     * @param AttachmentCategoryRepository $repository
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-04-15
     */
    public function file($id,$field, AttachmentCategoryRepository $repository)
    {
        $type = $this->request->param(['type']);
        $type = empty($type) ? 1 : $type;
        $file = $this->request->file($field);
        if (!$file)
            return app('json')->fail('请上传文件');
        $file = is_array($file) ? $file[0] : $file;
        if ($id) {
            if (!$category = $repository->get($id, $this->merId))
                return app('json')->fail('目录不存在');
            $info = [
                'enname' => $category->attachment_category_enname,
                'id' => $category->attachment_category_id
            ];
        } else {
            $info = [
                'enname' => 'def',
                'id' => 0
            ];
        }
        if ($type == 1){
            $fileExt = 'docx,xls,xlsx,mp4,m4v,mov,qt,avi,flv,wmv,asf,mpeg,mpg';
        }else{
            $fileExt = 'xlsx';
        }
        validate(["$field|文件" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => $fileExt,
 //           'fileMime' => 'docx/xls/xlsx/mp4/m4v/mov/qt/avi/flv/wmv/asf/mpeg/mpg',
        ]])->check([$field => $file]);

        if($type == 5){
            $upload = UploadService::create(1);
            $data = $upload->to($info['enname'])->move($field);
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            //$res = $upload->getUploadInfo();
            //$res['dir'] = tidy_url($res['dir']);
            $_name = '.'.$file->getOriginalExtension();
            $res['dir'] = tidy_url($data->filePath);

            $path = app()->getRootPath().'public'.str_replace('https://admin.leiej.com','',$res['dir']);

            $data = systemConfig(['r2_account_id', 'r2_bucket_name', 'r2_access_key_id', 'r2_secret_access_key','r2_domain']);
            $config = [
                'accountId' => $data['r2_account_id'],
                'accessKeyId' => $data['r2_access_key_id'],
                'secretAccessKey' => $data['r2_secret_access_key'],
                'bucketName' => $data['r2_bucket_name'],
                'domain' => $data['r2_domain']
            ];
            $upload = new Cloudflare($config);
            $_name = '.'.$file->getOriginalExtension();
            $file_name = uniqid() . '_' . str_replace($_name,'',$file->getOriginalName()) . $_name;
            $objectKey = $data['r2_bucket_name'].'/' . $file_name;
            $result = $upload->uploadWithPresignedUrl($objectKey, $path);
            unlink($path);
            if ($result['success']) {
                $data = [
                    'attachment_category_id' => $info['id'],
                    'attachment_name' => str_replace($_name,'',$file->getOriginalName()),
                    'attachment_src' => $result['url']
                ];
                $this->repository->create(1, $this->merId, 0, $data);
            } else {
                return app('json')->fail([
                    'success' => false,
                    'message' => '文件上传失败',
                    'http_code' => $result['http_code']
                ]);
            }
        }else{
            $upload = UploadService::create();
            $data = $upload->to($info['enname'])->move($field);
            if ($data === false) {
                return app('json')->fail($upload->getError());
            }
            //$res = $upload->getUploadInfo();
            //$res['dir'] = tidy_url($res['dir']);
            $_name = '.'.$file->getOriginalExtension();
            $data = [
                'attachment_category_id' => $info['id'],
                'attachment_name' => str_replace($_name,'',$file->getOriginalName()),
                //'attachment_src' => $res['dir']
                'attachment_src' => $data->filePath
            ];
            $this->repository->create(1, $this->merId, 0, $data);
        }

        return app('json')->success(['src' => $data['attachment_src']]);
    }

    /**
     * 获取列表
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author 张先生
     * @date 2020-03-27
     */
    public function getList()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params([['attachment_category_id', 0],'order','attachment_name']);
        $where['user_type'] = $this->merId;
        return app('json')->success($this->repository->getList($where, $page, $limit));
    }

    /**
     * @param AttachmentCategoryRepository $attachmentCategoryRepository
     * @return mixed
     * @throws DbException
     * @author xaboy
     * @day 2020-04-16
     */
    public function batchChangeCategory(AttachmentCategoryRepository $attachmentCategoryRepository)
    {
        [$ids, $attachment_category_id] = $this->request->params([['ids', []], 'attachment_category_id'], true);
        if ($attachment_category_id && !$attachmentCategoryRepository->merExists($this->merId, $attachment_category_id))
            return app('json')->fail('分类不存在');
        if (!is_array($ids) || !count($ids))
            return app('json')->fail('请选择要修改分类的附件');
        $this->repository->batchChangeCategory(array_map('intval', $ids), intval($attachment_category_id), $this->merId);
        return app('json')->success('图片移动成功');
    }

    /**
     * 批量删除
     *
     * @return Json
     * @throws Exception
     * @author 张先生
     * @date 2020-03-30
     */
    public function delete()
    {
        $ids = (array)$this->request->param('ids', []);
        if (!count($ids))
            return app('json')->fail('数据不存在');
        $this->repository->batchDelete($ids, $this->merId);
        return app('json')->success('删除成功');
    }

    public function updateForm($id)
    {
        if(!$this->repository->getWhereCount(['attachment_id' => $id,'user_type' => $this->request->merId()]))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->form($id,$this->request->merId())));
    }

    public function update($id)
    {
        $data= $this->request->params(['attachment_name']);
        if(!$this->repository->getWhereCount(['attachment_id' => $id,'user_type' => $this->request->merId()]))
            return app('json')->fail('数据不存在');
        $this->repository->update($id,$data);
        return app('json')->success('修改成功');
    }

}
