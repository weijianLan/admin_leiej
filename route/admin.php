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


use app\common\middleware\AdminAuthMiddleware;
use app\common\middleware\AdminTokenMiddleware;
use app\common\middleware\AllowOriginMiddleware;
use app\common\middleware\InstallMiddleware;
use app\common\middleware\LogMiddleware;
use think\facade\Route;
Route::group(config('admin.admin_prefix'), function () {
    Route::miss(function () {
        $DB = DIRECTORY_SEPARATOR;
        return view(app()->getRootPath() . 'public' . $DB . 'system.html');
    });
})->middleware(InstallMiddleware::class);

Route::group(config('admin.api_admin_prefix') . '/', function () { //sys


    Route::group(function () {
        //短信
        Route::group('sms', function () {
            //保存配置 登录
            Route::post('config', '.Sms/save_basics')->name('smsLogin');
            //短信发送记录
            Route::get('record', '.Sms/record')->name('smsRecord');
            //短信账号数据
            Route::get('data', '.Sms/data')->name('smsData');
            //查看是否登录
            Route::get('is_login', '.Sms/is_login');
            //退出登录
            Route::get('logout', '.Sms/logout')->name('smsLogout');
            //发送短信验证码
            Route::post('captcha', '.Sms/captcha')->name('smsCaptcha');
            //修改/注册短信平台账号
            Route::post('register', '.Sms/save')->name('smsSave');
            //短信模板列表
            Route::get('temp', '.SmsTemplate/template')->name('smsTemplate');
            //短信模板申请表单
            Route::get('temp/form', '.SmsTemplate/form')->name('smsCreateForm');
            //短信模板申请
            Route::post('temp', '.SmsTemplate/apply')->name('smsCreate');
            //公共短信模板列表
            Route::get('public', '.SmsTemplate/public')->name('smsPublicTemplate');
            //剩余条数
            Route::get('number', '.SmsPay/number')->name('smsNumber');
            //获取支付套餐
            Route::get('price', '.SmsPay/price')->name('smsPrice');
            //获取支付码
            Route::post('pay_code', '.SmsPay/pay')->name('smsPay');
            //修改密码
            Route::post('change_password', '.Sms/changePassword')->name('smsChangePassword');
            //修改簽名
            Route::post('change_sign', '.Sms/changeSign')->name('smsChangeSign');
        })->prefix('admin.system.sms');


        //配置分类
        Route::group('config/classify', function () {
            Route::get('create/table', '/createTable')->name('configClassifyCreateForm');
            Route::post('create', '/create')->name('configClassifyCreate');
            Route::delete('delete/:id', '/delete')->name('configClassifyDelete');
            Route::post('update/:id', '/update')->name('configClassifyUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configClassifyUpdateForm');
            Route::post('status/:id', '/switchStatus')->name('configClassifySwitchStatus');
            Route::get('lst', '/lst')->name('configClassifyLst');
        })->prefix('admin.system.config.ConfigClassify');

        //银行卡配置
        Route::group('config/bank',function (){
            Route::get('lst','/lst')->name('configBankLst');
            Route::get('create/table', '/createTable')->name('configBankCreateForm');
            Route::post('create', '/create')->name('configBankCreate');
            Route::post('update/:id', '/update')->name('configBankUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configBankUpdateForm');
            Route::delete('delete/:id', '/delete')->name('configBankDelete');
            Route::post('update/status/:id', '/switchStatus')->name('configBankUpdateStatus');
        })->prefix('admin.system.config.Bank');

        //计量单位
        Route::group('config/units',function (){
            Route::get('lst','/lst')->name('configUnitsLst');
            Route::get('create/table', '/createTable')->name('configUnitsCreateForm');
            Route::post('create', '/create')->name('configUnitsCreate');
            Route::post('update/:id', '/update')->name('configUnitsUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configUnitsUpdateForm');
            Route::delete('delete/:id', '/delete')->name('configUnitsDelete');
        })->prefix('admin.system.config.Units');

        //邮件模板
        Route::group('config/emailTemplate',function (){
            Route::get('lst','/lst')->name('configEmailTemplateLst');
            Route::get('create/table', '/createTable')->name('configEmailTemplateCreateForm');
            Route::post('create', '/create')->name('configEmailTemplateCreate');
            Route::post('update/:id', '/update')->name('configEmailTemplateUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configEmailTemplateUpdateForm');
            Route::get('detail/:id', '/detail')->name('configEmailTemplateDetail');
            Route::delete('delete/:id', '/delete')->name('configEmailTemplateDelete');
        })->prefix('admin.system.config.EmailTemplate');

        //邮件模板
        Route::group('config/emailNotice',function (){
            Route::get('lst','/lst')->name('configEmailNoticeLst');
            Route::get('create/table', '/createTable')->name('configEmailNoticeCreateForm');
            Route::post('create', '/create')->name('configEmailNoticeCreate');
            Route::post('update/:id', '/update')->name('configEmailNoticeUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configEmailNoticeUpdateForm');
            Route::delete('delete/:id', '/delete')->name('configEmailNoticeDelete');
        })->prefix('admin.system.config.EmailNotice');

        //邮件模板
        Route::group('config/productExtend',function (){
            Route::get('lst','/lst')->name('configProductExtendLst');
            Route::get('create/table', '/createTable')->name('configProductExtendCreateForm');
            Route::post('create', '/create')->name('configProductExtendCreate');
            Route::post('update/:id', '/update')->name('configProductExtendUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configProductExtendUpdateForm');
            Route::get('detail/:id', '/detail')->name('configProductExtendDetail');
            Route::delete('delete/:id', '/delete')->name('configProductExtendDelete');
        })->prefix('admin.system.config.ProductExtend');

        Route::get('menus', 'admin.system.auth.Menu/menus');
        //配置
        Route::group('config/setting', function () {
            Route::get('create/table', '/createTable')->name('configSettingCreateForm');
            Route::post('create', '/create')->name('configSettingCreate');
            Route::post('update/:id', '/update')->name('configSettingUpdate');
            Route::get('update/table/:id', '/updateTable')->name('configSettingUpdateForm');
            Route::post('status/:id', '/switchStatus')->name('configSettingSwitchStatus');
            Route::get('lst', '/lst')->name('configSettingLst');
            Route::delete('delete/:id', '/delete')->name('configSettingDelete');
            Route::post('upload_file/:field', '/upload')->name('configUpload');
            Route::post('update_name/:field', '/uploadAsName')->name('configUploadName');

            Route::get('wechat/file/form', '/uploadWechatForm')->name('configWechatUploadForm');
            Route::post('wechat_set', '/uploadWechatSet')->name('configWechatUploadSet');

            Route::get('routine/config', '/getRoutineConfig')->name('configRoutineConfig');
            Route::get('routine/downloadTemp', '/downloadTemp')->name('configRoutineDownload');
        })->prefix('admin.system.config.Config');

        Route::group('config/others', function () {
            Route::get('lst', 'ConfigOthers/lst')->name('configOthersSettingLst');
            Route::post('update', 'ConfigOthers/update')->name('configOthersSettingUpdate');
            Route::get('group_buying', 'ConfigOthers/getGroupBuying')->name('configOthersGroupBuyingDetail');
            Route::post('group_buying', 'ConfigOthers/setGroupBuying')->name('configOthersGroupBuyingUpdate');
        })->prefix('admin.system.config.');

        Route::get('config/:key', 'admin.system.config.Config/form')->name('configForm');
        Route::post('config/save/:key', 'admin.system.config.ConfigValue/save')->name('configSave');

        //组合数据
        Route::group('group', function () { // sys/group/
            Route::get('lst', '/lst')->name('groupLst');
            Route::post('create', '/create')->name('groupCreate');
            Route::post('update/:id', '/update')->name('groupUpdate');
            Route::get('create/table', '/createTable')->name('groupCreateForm');
            Route::get('update/table/:id', '/updateTable')->name('groupUpdateForm');
            Route::get('detail/:id', '/get')->name('groupDetail');
            Route::get('data/lst/:groupId', 'Data/lst')->name('groupDataLst');
            Route::get('data/create/table/:groupId', 'Data/createTable')->name('groupDataCreateForm');
            Route::post('data/create/:groupId', 'Data/create')->name('groupDataCreate');
            Route::get('data/update/table/:groupId/:id', 'Data/updateTable')->name('groupDataUpdateForm');
            Route::post('data/update/:groupId/:id', 'Data/update')->name('groupDataUpdate');
            Route::delete('data/delete/:id', 'Data/delete')->name('groupDataDelete');
            Route::post('data/status/:id', 'Data/changeStatus')->name('groupDataChangeStatus');
        })->prefix('admin.system.groupData.Group');

        //附件管理
        Route::group('system/attachment', function () {
            Route::get('lst', '/getList')->name('systemAttachmentLst');
            Route::delete('delete', '/delete')->name('systemAttachmentDelete');
            Route::post('category', '/batchChangeCategory')->name('systemAttachmentBatchChangeCategory');
            Route::get('update/:id/form', '/updateForm')->name('systemAttachmentUpdateForm');
            Route::post('update/:id', '/update')->name('systemAttachmentUpdate');
        })->prefix('admin.system.attachment.Attachment');

        //上传图片
        Route::post('upload/image/:id/:field', 'admin.system.attachment.Attachment/image')->name('uploadImage');

        //上传文件
        Route::post('upload/file/:id/:field', 'admin.system.attachment.Attachment/file')->name('uploadFile');

        //附件分类管理
        Route::group('system/attachment/category', function () {
            Route::get('formatLst', '/getFormatList')->name('systemAttachmentCategoryGetFormatList');
            Route::get('create/form', '/createForm')->name('systemAttachmentCategoryCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemAttachmentCategoryUpdateForm');
            Route::post('create', '/create')->name('systemAttachmentCategoryCreate');
            Route::post('update/:id', '/update')->name('systemAttachmentCategoryUpdate');
            Route::delete('delete/:id', '/delete')->name('systemAttachmentCategoryDelete');
        })->prefix('admin.system.attachment.AttachmentCategory');

        //权限管理
        Route::group('system/menu', function () {
            Route::get('lst', '/getList')->name('systemMenuGetLst');
            Route::get('create/form', '/createForm')->name('systemMenuCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemMenuUpdateForm');
            Route::post('create', '/create')->name('systemMenuCreate');
            Route::post('update/:id', '/update')->name('systemMenuUpdate');
            Route::delete('delete/:id', '/delete')->name('systemMenuDelete');
        })->prefix('admin.system.auth.Menu');

        //商户权限管理
        Route::group('merchant/menu', function () {
            Route::get('lst', '/getList')->name('systemMerchantMenuGetLst')->append(['merchant' => 1]);
            Route::get('create/form', '/createForm')->name('systemMerchantMenuCreateForm')->append(['merchant' => 1]);
            Route::get('update/form/:id', '/updateForm')->name('systemMerchantMenuUpdateForm')->append(['merchant' => 1]);
            Route::post('create', '/create')->name('systemMerchantMenuCreate')->append(['merchant' => 1]);
            Route::post('update/:id', '/update')->name('systemMerchantMenuUpdate')->append(['merchant' => 1]);
            Route::delete('delete/:id', '/delete')->name('systemMerchantMenuDelete')->append(['merchant' => 1]);
        })->prefix('admin.system.auth.Menu');

        //申请列表
        Route::group('merchant/intention', function () {
            Route::get('lst', '/lst')->name('systemMerchantIntentionLst');
            Route::post('status/:id', '/switchStatus')->name('systemMerchantIntentionStatus');
            Route::delete('delete/:id', '/delete')->name('systemMerchantIntentionDelete');
            Route::get('mark/:id/form', '/form')->name('systemMerchantIntentionMarkForm');
            Route::get('status/:id/form', '/statusForm')->name('systemMerchantIntentionStatusForm');
            Route::post('mark/:id', '/mark')->name('systemMerchantIntentionMark');
            Route::post('agree', '/saveAgree')->name('systemMerchantIntentionSaveAgree');
            Route::get('agree', '/getAgree')->name('systemMerchantIntentionGetAgree');
            Route::get('merchantSet', '/getMerchantSet')->name('systemMerchantIntentionGetMerchantSet');
            Route::post('merchantSet', '/saveMerchantSet')->name('systemMerchantIntentionSaveMerchantSet');
            Route::get('excel', '/excel')->name('systemMerchantIntentionExcel');
        })->prefix('admin.system.merchant.MerchantIntention');

        //身份规则
        Route::group('system/role', function () {
            Route::get('lst', '/getList')->name('systemRoleGetList');
            Route::post('create', '/create')->name('systemRoleCreate');
            Route::get('create/form', '/createForm')->name('systemRoleCreateForm');
            Route::post('update/:id', '/update')->name('systemRoleUpdate');
            Route::get('update/form/:id', '/updateForm')->name('systemRoleUpdateForm');
            Route::post('status/:id', '/switchStatus')->name('systemRoleStatus');
            Route::delete('delete/:id', '/delete')->name('systemRoleDelete');
        })->prefix('admin.system.auth.Role');

        //Admin管理
        Route::group('system/admin', function () {
            Route::get('lst', '.Admin/getList')->name('systemAdminLst');
            Route::post('status/:id', '.Admin/switchStatus')->name('systemAdminStatus');
            Route::post('create', '.Admin/create')->name('systemAdminCreate');
            Route::get('create/form', '.Admin/createForm')->name('systemAdminCreateForm');
            Route::post('update/:id', '.Admin/update')->name('systemAdminUpdate');
            Route::get('update/form/:id', '.Admin/updateForm')->name('systemAdminUpdateForm');
            Route::post('password/:id', '.Admin/password')->name('systemAdminPassword');
            Route::get('password/form/:id', '.Admin/passwordForm')->name('systemAdminPasswordForm');
            Route::delete('delete/:id', '.Admin/delete')->name('systemAdminDelete');
            Route::get('edit/form', '.Admin/editForm')->name('systemAdminEditForm');
            Route::post('edit', '.Admin/edit')->name('systemAdminEdit');
            Route::get('edit/password/form', '.Admin/editPasswordForm')->name('systemAdminEditPasswordForm');
            Route::post('edit/password', '.Admin/editPassword')->name('systemAdminEditPassword');
            Route::get('log', '.AdminLog/lst')->name('systemAdminLog');

        })->prefix('admin.system.admin');

        //商户管理
        Route::group('system/merchant', function () {
            Route::get('create/form', '.Merchant/createForm')->name('systemMerchantCreateForm');
            Route::get('count', '.Merchant/count');
            Route::get('lst', '.Merchant/lst')->name('systemMerchantLst');
            Route::post('create', '.Merchant/create')->name('systemMerchantCreate');
            Route::get('update/form/:id', '.Merchant/updateForm')->name('systemMerchantUpdateForm');
            Route::post('update/:id', '.Merchant/update')->name('systemMerchantUpdate');
            Route::post('status/:id', '.Merchant/switchStatus')->name('systemMerchantStatus');
            Route::post('close/:id', '.Merchant/switchClose')->name('systemMerchantClose');
            Route::delete('delete/:id', '.Merchant/delete')->name('systemMerchantDelete');
            Route::post('password/:id', '.MerchantAdmin/password')->name('systemMerchantAdminPassword');
            Route::get('password/form/:id', '.MerchantAdmin/passwordForm')->name('systemMerchantAdminPasswordForm');
            Route::post('login/:id', '.Merchant/login')->name('systemMerchantLogin');
            Route::get('changecopy/:id/form', '.Merchant/changeCopyNumForm')->name('systemMerchantChangeCopyForm');
            Route::post('changecopy/:id', '.Merchant/changeCopyNum')->name('systemMerchantChangeCopy');
        })->prefix('admin.system.merchant');

        //商户分类
        Route::group('system/merchant', function () {
            Route::get('category/lst', '/lst')->name('systemMerchantCategoryLst');
            Route::get('category_lst', '/lst');
            Route::post('category', '/create')->name('systemMerchantCategoryCreate');
            Route::get('category/form', '/createForm')->name('systemMerchantCategoryCreateForm');
            Route::delete('category/:id', '/delete')->name('systemMerchantCategoryDelete');
            Route::post('category/:id', '/update')->name('systemMerchantCategoryUpdate');
            Route::get('category/form/:id', '/updateForm')->name('systemMerchantCategoryUpdateForm');
            Route::get('category/options', '/getOptions');
        })->prefix('admin.system.merchant.MerchantCategory');

        //分账商户
        Route::group('system/applyments', function () {
            Route::get('lst', '/lst')->name('systemMerchantApplymentsLst');
            Route::get('detail/:id', '/detail')->name('systemMerchantApplymentsDetail');;
            Route::post('status/:id', '/switchWithStatus')->name('systemMerchantApplymentsStatus');
            Route::get('merchant/:id', '/getMerchant')->name('systemMerchantApplymentsGet');
            Route::get('mark/:id/form', '/markForm')->name('systemMerchantApplymentsMarrk');
            Route::post('mark/:id', '/mark')->name('systemMerchantApplymentsMarrkSave');
        })->prefix('admin.system.merchant.MerchantApplyments');

        //询盘
        Route::group('merchant/inquiry',function (){
            Route::get('lst','/lst')->name('systemMerchantInquiryLst');
            Route::delete('del/:id','/del')->name('userInquiryDel');
            Route::get('reply/:id','/reply')->name('userInquiryReply');
        })->prefix('admin.system.merchant.MerchantInquiry');

        //用户标签
        Route::group('user/label', function () {
            Route::get('lst', '/lst')->name('systemUserLabelLst');
            Route::post('user/label', '/create')->name('systemUserLabelCreate');
            Route::get('form', '/createForm')->name('systemUserLabelCreateForm');
            Route::delete(':id', '/delete')->name('systemUserLabelDelete');
            Route::post(':id', '/update')->name('systemUserLabelUpdate');
            Route::get('form/:id', '/updateForm')->name('systemUserLabelUpdateForm');
        })->prefix('admin.user.UserLabel');


        //用户积分
        Route::group('user/integral', function () {
            Route::get('title', '.UserIntegral/getTitle')->name('systemUserIntegralTitle');
            Route::get('lst', '.UserIntegral/getList')->name('systemUserIntegralLst');
            Route::get('excel', '.UserIntegral/excel')->name('systemUserIntegralExcel');
            Route::get('config', '.UserIntegral/getConfig')->name('systemUserIntegralConfig');
            Route::post('config', '.UserIntegral/saveConfig')->name('systemUserIntegralConfigSave');
        })->prefix('admin.user');

        //用户分销等级
        Route::group('user/brokerage', function () {
            Route::get('lst', '.UserBrokerage/getLst')->name('systemUserBrokerageLst');
            Route::get('detail/:id', '.UserBrokerage/detail');
            Route::get('options', '.UserBrokerage/options');
            Route::post('create', '.UserBrokerage/create')->name('systemUserBrokerageCreate');
            Route::post('update/:id', '.UserBrokerage/update')->name('systemUserBrokerageUpdate');
            Route::delete('delete/:id', '.UserBrokerage/delete')->name('systemUserBrokerageDelete');
        })->prefix('admin.user')->append(['type' => 0]);

        //普通会员等级
        Route::group('user/member', function () {
            Route::get('lst', '.UserBrokerage/getLst')->name('systemUserMemberLst');
            Route::get('detail/:id', '.UserBrokerage/detail');
            Route::get('options', '.UserBrokerage/options');
            Route::get('create/form', '.UserBrokerage/createForm')->name('systemUserMemberCreateForm');
            Route::post('create', '.UserBrokerage/create')->name('systemUserMemberCreate');
            Route::get('update/:id/form', '.UserBrokerage/updateForm')->name('systemUserMemberUpdateForm');
            Route::post('update/:id', '.UserBrokerage/update')->name('systemUserMemberUpdate');
            Route::delete('delete/:id', '.UserBrokerage/delete')->name('systemUserMemberDelete');
        })->prefix('admin.user')->append(['type' => 1]);

        //普通会员权益
        Route::group('member/interests', function () {
            Route::get('lst', '.MemberInterests/getLst')->name('systemUserMemberInterestsLst');
            Route::get('detail/:id', '.MemberInterests/detail');
            Route::get('options', '.MemberInterests/options');
            Route::get('create/form', '.MemberInterests/createForm')->name('systemUserMemberInterestsCreateForm');
            Route::post('create', '.MemberInterests/create')->name('systemUserMemberInterestsCreate');
            Route::get('update/:id/form', '.MemberInterests/updateForm')->name('systemUserMemberInterestsUpdateForm');
            Route::post('update/:id', '.MemberInterests/update')->name('systemUserMemberInterestsUpdate');
            Route::delete('delete/:id', '.MemberInterests/delete')->name('systemUserMemberInterestsDelete');
        })->prefix('admin.user')->append(['type' => 1]);

        //用户分组
        Route::group('user/group', function () {
            Route::get('lst', '/lst')->name('systemUserGroupLst');
            Route::post('user/group', '/create')->name('systemUserGroupCreate');
            Route::get('form', '/createForm')->name('systemUserGroupCreateForm');
            Route::delete(':id', '/delete')->name('systemUserGroupDelete');
            Route::post(':id', '/update')->name('systemUserGroupUpdate');
            Route::get('form/:id', '/updateForm')->name('systemUserGroupUpdateForm');
        })->prefix('admin.user.UserGroup');

        //推广人
        Route::group('user/spread', function () {
            Route::get('lst/:uid', '/spreadList')->name('systemUserSpreadLst');
            Route::get('order/:uid', '/spreadOrder')->name('systemUserSpreadOrder');
            Route::post('clear/:uid', '/clearSpread')->name('systemUserSpreadClear');
        })->prefix('admin.user.User');

        //协议
        Route::group('agree', function () {
            Route::get('user/:key', '/getAgree')->name('systemAgreeUserDetail');
            Route::post('user/:key', '/saveAgree')->name('systemAgreeUserCreate');
            Route::get('extension/:key', '/getAgree')->name('systemAgreeExtensionDetail');
            Route::post('extension/:key', '/saveAgree')->name('systemAgreeExtensionCreate');
            Route::get('receipt/:key', '/getAgree')->name('systemAgreeReceiptDetail');
            Route::post('receipt/:key', '/saveAgree')->name('systemAgreeReceiptCreate');
            Route::get('merchant/:key', '/getAgree')->name('systemAgreeMerchantDetail');
            Route::post('merchant/:key', '/saveAgree')->name('systemAgreeMerchantCreate');
            Route::get('brokerage/:key', '/getAgree')->name('systemAgreeBrokerageDetail');
            Route::post('brokerage/:key', '/saveAgree')->name('systemAgreeBrokerageCreate');
            Route::get('member/:key', '/getAgree')->name('systemAgreeMemberDetail');
            Route::post('member/:key', '/saveAgree')->name('systemAgreeMemberCreate');
        })->prefix('admin.system.Cache');

        //用户
        Route::group('user', function () {
            //用户列表
            Route::get('lst', '/lst')->name('systemUserLst');
            Route::get('exportList', '/exportList')->name('systemUserExportList');
            Route::get('auditLst', '/auditLst')->name('systemUserAuditLst');
            Route::get('promoter/lst', '/promoterList')->name('systemPromoterUserLst');
            Route::get('promoter/count', '/promoterCount')->name('systemPromoterUserCount');
            Route::get('update/form/:id', '/updateForm')->name('systemUserUpdateForm');
            Route::post('update/:id', '/update')->name('systemUserUpdate');
            Route::post('audit/:id', '/audit')->name('systemUserAudit');
            Route::get('lst', '/lst')->name('systemUserLst');
            //修改用户分组
            Route::get('change_group/form/:id', '/changeGroupForm')->name('systemUserChangeGroupForm');
            Route::get('batch_change_group/form', '/batchChangeGroupForm')->name('systemUserBatchChangeGroupForm');
            Route::post('change_group/:id', '/changeGroup')->name('systemUserChangeGroup');
            Route::post('batch_change_group', '/batchChangeGroup')->name('systemUserBatchChangeGroup');
            //修改用户标签
            Route::get('change_label/form/:id', '/changeLabelForm')->name('systemUserChangeLabelForm');
            Route::get('batch_change_label/form', '/batchChangeLabelForm')->name('systemUserBatchChangeLabelForm');
            Route::post('change_label/:id', '/changeLabel')->name('systemUserChangeLabel');
            Route::post('batch_change_label', '/batchChangeLabel')->name('systemUserBatchChangeLabel');
            //修改用户余额
            Route::get('change_now_money/form/:id', '/changeNowMoneyForm')->name('systemUserChangeNowMoneyForm');
            Route::post('change_now_money/:id', '/changeNowMoney')->name('systemUserChangeNowMoney');
            //修改用户积分
            Route::get('change_integral/form/:id', '/changeIntegralForm')->name('systemUserChangeIntegralForm');
            Route::post('change_integral/:id', '/changeIntegral')->name('systemUserChangeIntegral');
            //微信图文群发
            Route::post('news/push', '/sendNews')->name('systemWechatUserSendNews');

            Route::get('detail/:id', '/detail')->name('systemUserDetail');
            Route::get('order/:id', '/order')->name('systemUserOrder');
            Route::get('userVisit/:id', '/visit')->name('systemUserVisit');
            Route::get('coupon/:id', '/coupon')->name('systemUserCoupon');
            Route::get('bill/:id', '/bill')->name('systemUserBill');

            Route::get('spread_log/:id', '/spreadLog')->name('systemUserSpreadLog');
            Route::get('change_spread_form/:id', '/spreadForm')->name('systemUserSpreadChangeForm');
            Route::post('change_spread/:id', '/spread')->name('systemUserSpreadChange');

            //搜索记录
            Route::get('search_log', '/searchLog')->name('systemUserSearchLog');
            Route::get('search_log/export', '/exportSearchLog')->name('systemUserExportSearchLog');

            Route::get('/member/:id/form', '/memberForm')->name('systemUserMemberForm');
            Route::post('/member/:id/save', '/memberSave')->name('systemUserMemberSave');

            Route::get('/spread/:id/form', '/spreadLevelForm')->name('systemUserSpreadForm');
            Route::post('/spread/:id/save', '/spreadLevelSave')->name('systemUserSpreadSave');

        })->prefix('admin.user.User');

        //内容管理
        Route::group('system/article/category', function () {
            Route::get('create/form', '/createForm')->name('systemArticleCategoryCreateForm');
            Route::get('lst', '/lst')->name('systemArticleCategoryLst');
            Route::post('create', '/create')->name('systemArticleCategoryCreate');
            Route::get('update/form/:id', '/updateForm')->name('systemArticleCategoryUpdateForm');
            Route::post('update/:id', '/update')->name('systemArticleCategoryUpdate');
            Route::post('status/:id', '/switchStatus')->name('systemArticleCategoryStatus');
            Route::delete('delete/:id', '/delete')->name('systemArticleCategoryDelete');
            Route::get('detail/:id', '/detail')->name('systemArticleCategoryDetail');
            Route::get('select', '/select');
        })->prefix('admin.article.ArticleCategory');

        //文章
        Route::group('system/article/article', function () {
            Route::get('lst', '/getList')->name('systemArticlArticleLst');
            Route::post('create', '/create')->name('systemArticleArticleCreate');
            Route::post('update/:id', '/update')->name('systemArticArticleleUpdate');
            Route::delete('delete/:id', '/delete')->name('systemArticArticleleDelete');
            Route::get('detail/:id', '/detail')->name('systemArticArticleleDetail');
            Route::get('lst', '/getList')->name('systemArticlArticleLst');
            Route::post('status/:id', '/switchStatus')->name('systemArticlArticlStatus');
        })->prefix('admin.article.Article');

        //微信菜单
        Route::group('wechat', function () {
            Route::get('menu', '/info')->name('wechatMenu');
            Route::post('menu', '/save')->name('saveWechatMenu');
        })->prefix('admin.wechat.WechatMenu');

        //自动回复
        Route::group('wechat/reply', function () {
            Route::get('detail/:id', '/info')->name('wechatReplyInfo');
            Route::post('save/:key', '/save')->name('saveWechatReply');
            Route::post('create', '/create')->name('createWechatReply');
            Route::post('update/:id', '/update')->name('updateWechatReply');
            Route::get('lst', '/lst')->name('wechatReplyLst');
            Route::delete(':id', '/delete')->name('wechatReplyDelete');
            Route::post('status/:id', '/changeStatus')->name('wechatReplyStatus');
            Route::post('upload/image', '/uploadImage')->name('wechatUploadImage');
            Route::post('upload/voice', '/uploadVoice')->name('wechatUploadVoice');
        })->prefix('admin.wechat.WechatReply');


        /*//微信用户标签
        Route::group('wechat/user/tag',function(){
            Route::get('/lst', '/lst')->name('wechatUserTagLst');
            Route::get('/create/form', '/createForm')->name('createWechatUserTagForm');
            Route::post('/create', '/create')->name('createWechatUserTag');
            Route::get('/update/form/:id', '/updateForm')->name('updateWechatUserTagForm');
            Route::post('/update/:id', '/update')->name('updateWechatUserTag');
            Route::delete('/delete/:id', '/delete')->name('deleteWechatUserTag');
        })->prefix('admin.wechat.WechatTag');


        //微信用户分组
        Route::group('wechat/user/group',function(){
            Route::get('lst', '/lst')->name('wechatUserGroupLst');
            Route::get('create/form', '/createForm')->name('createWechatUserGroupForm');
            Route::post('create', '/create')->name('createWechatUserGroup');
            Route::get('update/form/:id', '/updateForm')->name('updateWechatUserGroupForm');
            Route::post('update/:id', '/update')->name('updateWechatUserGroupTag');
            Route::delete('delete/:id', '/delete')->name('deleteWechatUserGroup');
        })->prefix('admin.wechat.WechatGroup');


        //微信用户管理
        Route::group('wechat',function(){
            Route::get('user/lst', '/lst')->name('wechatUserLst');
            Route::get('user/sync_tag/:id', '/syncTag')->name('wechatUserSyncTag');
            Route::get('user/tag_group', '/tagGroup')->name('wechatUserTagGroup');
            Route::get('user_tag/form/:id', '/tagForm')->name('wechatUserTagForm');
            Route::post('user_tag/:id', '/tag')->name('wechatUserTag');
            Route::get('user_group/form/:id', '/groupForm')->name('wechatUserGroupForm');
            Route::post('user_group/:id', '/group')->name('wechatUserGroup');
        })->prefix('admin.wechat.WechatUser');*/


        //图文管理
        Route::group('wechat/news', function () {
            Route::post('create', '/create')->name('systemWechatNewsCreate');
            Route::post('update/:id', '/update')->name('systemWechatNewsUpdate');
            Route::delete('delete/:id', '/delete')->name('systemWechatNewsDelete');
            Route::get('lst', '/lst')->name('systemWechatNewsLst');
            Route::post('create', '/create')->name('systemWechatNewsCreate');
            Route::post('update/:id', '/update')->name('systemWechatNewsUpdate');
            Route::delete('delete/:id', '/delete')->name('systemWechatNewsDelete');
            Route::get('detail/:id', '/detail')->name('systemWechatNewsDetail');
        })->prefix('admin.wechat.WechatNews');

        //商品分类
        Route::group('store/category', function () {
            Route::get('create/form', '/createForm')->name('systemStoreCategoryCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemStoreCategoryUpdateForm');
            Route::post('update/:id', '/update')->name('systemStoreCategoryUpdate');
            Route::get('lst', '/lst')->name('systemStoreCategoryLst');
            Route::get('detail/:id', '/detail')->name('systemStoreCategoryDtailt');
            Route::post('create', '/create')->name('systemStoreCategoryCreate');
            Route::delete('delete/:id', '/delete')->name('systemStoreCategoryDelete');
            Route::post('status/:id', '/switchStatus')->name('systemStoreCategorySwitchStatus');
            Route::get('list', '/getList');
            Route::get('foo', '/foo');
        })->prefix('admin.store.StoreCategory');



        //品牌分类
        Route::group('store/brand/category', function () {
            Route::get('create/form', '/createForm')->name('systemStoreBrandCategoryCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemStoreBrandCategoryUpdateForm');
            Route::post('update/:id', '/update')->name('systemStoreBrandCategoryUpdate');
            Route::get('lst', '/lst')->name('systemStoreBrandCategoryLst');
            Route::get('detail/:id', '/detail')->name('systemStoreBrandCategoryDtailt');
            Route::post('create', '/create')->name('systemStoreBrandCategoryCreate');
            Route::delete('delete/:id', '/delete')->name('systemStoreBrandCategoryDelete');
            Route::post('status/:id', '/switchStatus')->name('systemStoreBrandCategorySwitchStatus');
        })->prefix('admin.store.StoreBrandCategory');


        //品牌
        Route::group('store/brand', function () {
            Route::get('create/form', '/createForm')->name('systemStoreBrandCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemStoreBrandUpdateForm');
            Route::get('lst', '/lst')->name('systemStoreBrandLst');
            Route::post('status/:id', '/switchStatus')->name('systemStoreBrandSwithStatus');
            Route::post('create', '/create')->name('systemStoreBrandCreate');
            Route::post('update/:id', '/update')->name('systemStoreBrandUpdate');
            Route::delete('delete/:id', '/delete')->name('systemStoreBrandDelete');
        })->prefix('admin.store.StoreBrand');

        Route::group('store/promotion_album', function () {
            Route::get('lst', '/lst')->name('systemPromotionAlbumLst');
            Route::post('create', '/create')->name('systemPromotionAlbumCreate');
            Route::post('update/:id', '/update')->name('systemPromotionAlbumUpdate');
            Route::delete('delete/:id', '/delete')->name('systemPromotionAlbumDelete');
            Route::get(':id/products', '/products')->name('systemPromotionAlbumProducts');
            Route::post(':id/products', '/saveProducts')->name('systemPromotionAlbumSaveProducts');
            Route::get('product_search', '/searchProducts')->name('systemPromotionAlbumProductSearch');
        })->prefix('admin.store.PromotionAlbum');

        //商品
        Route::group('store/product', function () {
            Route::get('mer_select', '/lists');
            Route::get('pay_select', '/payLists');
            Route::get('lst_filter', '/getStatusFilter')->name('systemStoreProductLstFilter');
            Route::get('lst', '/lst')->name('systemStoreProductLst');
            Route::get('list', '/lst');
            Route::get('detail/:id', '/detail')->name('systemStoreProductDetail');
            Route::post('update/:id', '/update')->name('systemStoreProductUpdate');
            Route::post('status', '/switchStatus')->name('systemStoreProductSwitchStatus');
            Route::post('check', '/checkProduct')->name('systemStoreProductCheck');
            Route::post('change/:id', '/changeUsed')->name('systemStoreProductChangeUsed');
            Route::post('rank/:id', '/changeRank')->name('systemStoreProductChangeRank');
            Route::get('ficti/form/:id', '/addFictiForm')->name('systemStoreProductAddFictiForm');
            Route::post('ficti/:id', '/addFicti')->name('systemStoreProductAddFicti');
            Route::post('labels/:id', '/setLabels')->name('systemStoreProductLabels');
        })->prefix('admin.store.StoreProduct');

        //预售商品
        Route::group('store/product/presell', function () {
            Route::get('lst', 'StoreProductPresell/lst')->name('systemStoreProductPresellLst');
            Route::post('is_show/:id', 'StoreProductPresell/switchStatus')->name('systemStoreProductPresellShow');
            Route::get('detail/:id', 'StoreProductPresell/detail')->name('systemStoreProductPresellDetail');
            Route::get('get/:id', 'StoreProductPresell/get')->name('systemStoreProductPresellGet');
            Route::post('update/:id', 'StoreProductPresell/update')->name('systemStoreProductPresellUpdate');
            Route::post('status', 'StoreProductPresell/productStatus')->name('systemStoreProductPresellSwitchStatus');
            Route::post('agree', 'StoreProductPresell/saveAgree')->name('systemStoreProductPresellSaveAgree');
            Route::get('agree', 'StoreProductPresell/getAgree')->name('systemStoreProductPresellGetAgree');
            Route::post('labels/:id', 'StoreProductPresell/setLabels')->name('systemStoreProductPresellLabels');
        })->prefix('admin.store.');

        //助力商品
        Route::group('store/product/assist', function () {
            Route::get('lst', 'StoreProductAssist/lst')->name('systemStoreProductAssistLst');
            Route::post('is_show/:id', 'StoreProductAssist/switchStatus')->name('systemStoreProductAssistShow');
            Route::get('detail/:id', 'StoreProductAssist/detail')->name('systemStoreProductAssistDetail');
            Route::post('update/:id', 'StoreProductAssist/update')->name('systemStoreProductAssistProductUpdate');
            Route::post('status', 'StoreProductAssist/productStatus')->name('systemStoreProductAssistStatus');
            Route::get('set/lst', 'StoreProductAssistSet/lst')->name('systemStoreProductAssistSetLst');
            Route::get('set/detail/:id', 'StoreProductAssistSet/detail')->name('systemStoreProductAssistSetDetail');
            Route::get('get/:id', 'StoreProductAssist/get')->name('systemStoreProductAssistGet');
            Route::post('labels/:id', 'StoreProductAssist/setLabels')->name('systemStoreProductAssistLabels');
        })->prefix('admin.store.');

        //拼团商品
        Route::group('store/product/group', function () {
            Route::get('lst', 'StoreProductGroup/lst')->name('systemStoreProductGroupLst');
            Route::post('is_show/:id', 'StoreProductGroup/switchStatus')->name('systemStoreProductGroupShow');
            Route::get('detail/:id', 'StoreProductGroup/detail')->name('systemStoreProductGroupDetail');
            Route::post('update/:id', 'StoreProductGroup/update')->name('systemStoreProductGroupProductUpdate');
            Route::post('status', 'StoreProductGroup/productStatus')->name('systemStoreProductGroupStatus');
            Route::get('get/:id', 'StoreProductGroup/get')->name('systemStoreProductGroupGet');
            Route::post('sort/:id', 'StoreProductGroup/updateSort')->name('systemStoreProductGroupSort');
            Route::get('buying/lst', 'StoreProductGroupBuying/lst')->name('systemStoreProductGroupBuyingLst');
            Route::get('buying/detail/:id', 'StoreProductGroupBuying/detail')->name('systemStoreProductGroupBuyingDetail');
            Route::post('labels/:id', 'StoreProductGroup/setLabels')->name('systemStoreProductGroupLabels');
        })->prefix('admin.store.');

        //直播间
        Route::group('broadcast/room', function () {
            Route::get('lst', '/lst')->name('systemBroadcastRoomLst');
            Route::get('detail/:id', '/detail')->name('systemBroadcastRoomDetail');
            Route::get('apply/form/:id', '/applyForm')->name('systemBroadcastRoomApplyForm');
            Route::post('apply/:id', '/apply')->name('systemBroadcastRoomApply');
            Route::post('status/:id', '/changeStatus')->name('systemBroadcastRoomChangeStatus');
            Route::post('sort/:id', '/sort')->name('systemBroadcastRoomSort');
            Route::post('live_status/:id', '/changeLiveStatus')->name('systemBroadcastRoomChangeLiveStatus');
            Route::delete('delete/:id', '/delete')->name('systemBroadcastRoomDelete');
            Route::get('goods/:id', '/goodsList')->name('systemBroadcastRoomGoods');
            Route::post('closeKf/:id', '/closeKf')->name('systemBroadcastRoomCloseKf');
            Route::post('comment/:id', '/banComment')->name('systemBroadcastRoomCloseComment');
            Route::post('feedsPublic/:id', '/isFeedsPublic')->name('systemBroadcastRoomClosesFeeds');
        })->prefix('admin.store.BroadcastRoom');

        //直播间商品
        Route::group('broadcast/goods', function () {
            Route::get('lst', '/lst')->name('systemBroadcastGoodsLst');
            Route::get('detail/:id', '/detail')->name('systemBroadcastGoodsDetail');
            Route::get('apply/form/:id', '/applyForm')->name('systemBroadcastGoodsApplyForm');
            Route::post('apply/:id', '/apply')->name('systemBroadcastGoodsApply');
            Route::post('status/:id', '/changeStatus')->name('systemBroadcastGoodsChangeStatus');
            Route::post('sort/:id', '/sort')->name('systemBroadcastGoodsSort');
            Route::delete('delete/:id', '/delete')->name('systemBroadcastGoodsDelete');
        })->prefix('admin.store.BroadcastGoods');

        //礼包
        Route::group('store/bag', function () {
            Route::get('mer_select', '/lists');
            Route::get('list', '/lst');
            Route::get('lst_filter', '/getBagStatusFilter')->name('systemStoreBagLstFilter');
            Route::get('lst', '/bagList')->name('systemStoreBagLst');
            Route::get('detail/:id', '/detail')->name('systemStoreBagDetail');
            Route::post('update/:id', '/update')->name('systemStoreBagUpdate');
            Route::post('status', '/switchStatus')->name('systemStoreBagSwitchStatus');
            Route::post('change/:id', '/changeUsed')->name('systemStoreBagChangeUsed');
        })->prefix('admin.store.StoreProduct');

        //优惠券
        Route::group('store/coupon', function () {
            Route::get('lst', '/lst')->name('systemStoreCouponLst');
            Route::get('issue', '/issue')->name('systemCouponIssue');
            Route::get('detail/:id', '/detail')->name('systemCouponDetail');
            Route::get('product/:id', '/product')->name('systemCouponProduct');
            Route::post('agree', '/setAgree')->name('systemCouponSetAgree');
            Route::get('agree/:key', '/getAgree')->name('systemCouponGetAgree');
        })->prefix('admin.store.Coupon');

        //地址快读公司
        Route::group('store/express', function () {
            Route::get('lst', '/lst')->name('systemExpressLst');
            Route::get('create/form', '/createForm')->name('systemExpressCreateForm');
            Route::post('create', '/create')->name('systemExpressCreate');
            Route::post('status/:id', '/switchStatus')->name('systemExpressSwitchStatus');
            Route::get('detail/:id', '/detail')->name('systemExpressDetail');
            Route::get('update/form/:id', '/updateForm')->name('systemExpressUpdateForm');
            Route::post('update/:id', '/update')->name('systemExpressUpdate');
            Route::delete('delete/:id', '/delete')->name('systemExpressDelete');
            Route::get('sync', '/syncAll')->name('systemExpressSync');
            Route::get('options', '/options')->name('systemExpressOptions');
            Route::get('mexicoLst', '/mexicoAreaLst')->name('systemMexicoAreaLstOptions');
        })->prefix('admin.store.Express');

        //快读公司价格
        Route::group('store/expressMoney', function () {
            Route::get('lst', '/lst')->name('systemExpressMoneyLst');
            Route::get('create/form', '/createForm')->name('systemExpressMoneyCreateForm');
            Route::post('create', '/create')->name('systemExpressMoneyCreate');
            Route::post('importExpress', '/importExpress')->name('systemExpressMoneyImportExpress');
            Route::post('status/:id', '/switchStatus')->name('systemExpressMoneySwitchStatus');
            Route::get('detail/:id', '/detail')->name('systemExpressMoneyDetail');
            Route::get('update/form/:id', '/updateForm')->name('systemExpressMoneyUpdateForm');
            Route::post('update/:id', '/update')->name('systemExpressMoneyUpdate');
            Route::delete('delete/:id', '/delete')->name('systemExpressMoneyDelete');
            Route::get('sync', '/syncAll')->name('systemExpressMoneySync');
        })->prefix('admin.store.ExpressMoney');

        //仓库地址
        Route::group('store/warehouse', function () {
            Route::get('lst', '/lst')->name('systemWarehouseLst');
            Route::get('create/form', '/createForm')->name('systemWarehouseCreateForm');
            Route::post('create', '/create')->name('systemWarehouseCreate');
            Route::post('status/:id', '/switchStatus')->name('systemWarehouseSwitchStatus');
            Route::get('detail/:id', '/detail')->name('systemWarehouseDetail');
            Route::get('options', '/options')->name('systemWarehouseOptions');
            Route::get('update/form/:id', '/updateForm')->name('systemWarehouseUpdateForm');
            Route::post('update/:id', '/update')->name('systemWarehouseUpdate');
            Route::delete('delete/:id', '/delete')->name('systemWarehouseDelete');
        })->prefix('admin.store.Warehouse');

        //网红
        Route::group('online', function () {
            Route::get('lst', '/lst')->name('systemOnlineLst');
            Route::get('create/form', '/createForm')->name('systemOnlineCreateForm');
            Route::post('create', '/create')->name('systemOnlineCreate');
            Route::post('status/:id', '/switchStatus')->name('systemOnlineSwitchStatus');
            Route::get('detail/:id', '/detail')->name('systemOnlineDetail');
            Route::get('update/form/:id', '/updateForm')->name('systemOnlineUpdateForm');
            Route::post('update/:id', '/update')->name('systemOnlineUpdate');
            Route::delete('delete/:id', '/delete')->name('systemOnlineDelete');
            Route::get('options', '/options')->name('systemOnlineOptions');
        })->prefix('admin.store.Online');

        //网红推广链接
        Route::group('online/link', function () {
            Route::get('lst', '/lst')->name('systemOnlineLinkLst');
            Route::get('create/form', '/createForm')->name('systemOnlineLinkCreateForm');
            Route::post('create', '/create')->name('systemOnlineLinkCreate');
            Route::get('update/form/:id', '/updateForm')->name('systemOnlineLinkUpdateForm');
            Route::post('update/:id', '/update')->name('systemOnlineLinkUpdate');
            Route::delete('delete/:id', '/delete')->name('systemOnlineLinkDelete');
        })->prefix('admin.store.OnlineLink');
        Route::get('online/commission', 'admin.store.OnlineLink/commission')->name('systemCommissionLst');

        //网红佣金记录
        Route::group('online/commission', function () {
            Route::get('lst', '/lst')->name('systemOnlineCommissionLst');
            Route::get('detail/:id', '/detail')->name('systemOnlineCommissionDetail');
        })->prefix('admin.store.OnlineCommission');

        //达人
        Route::group('influencer', function () {
            Route::get('agreement', '/agreement')->name('systemInfluencerAgreement');
            Route::post('agreement', '/saveAgreement')->name('systemInfluencerAgreementSave');
            Route::get('dashboard', '/dashboard')->name('systemInfluencerDashboard');
            Route::get('lst', '/lst')->name('systemInfluencerLst');
            Route::post('create', '/create')->name('systemInfluencerCreate');
            Route::post('status/:id', '/switchStatus')->name('systemInfluencerSwitchStatus');
            Route::get('detail/:id', '/detail')->name('systemInfluencerDetail');
            Route::post('update/:id', '/update')->name('systemInfluencerUpdate');
            Route::get('create/form', '/createForm')->name('systemInfluencerCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemInfluencerUpdateForm');
            Route::delete('delete/:id', '/delete')->name('systemInfluencerDelete');
            Route::get('options', '/options')->name('systemInfluencerOptions');
            Route::post('auditSave/:id', '/auditSave')->name('systemInfluencerAuditSave');
            Route::get('audit/form/:id', '/auditForm')->name('systemInfluencerAuditForm');
            Route::get(':id/channel/performance', '/channelPerformance')->name('systemInfluencerChannelPerformance');
            Route::get(':id/product/commission', '/productCommissionList')->name('systemInfluencerProductCommissionList');
            Route::post(':id/product/commission', '/saveProductCommission')->name('systemInfluencerProductCommissionSave');
            Route::delete(':id/product/commission/:productId', '/deleteProductCommission')->name('systemInfluencerProductCommissionDelete');
            Route::get('sample/products/:productId/skus', '/sampleSkus')->name('systemInfluencerSampleSkus');
            Route::get('sample/requests', '/sampleRequests')->name('systemInfluencerSampleRequests');
            Route::post('sample/requests/:applicationId/review', '/sampleReview')->name('systemInfluencerSampleReview');
            Route::post('sample/requests/:applicationId/ship', '/sampleShip')->name('systemInfluencerSampleShip');
            Route::post('sample/requests/:applicationId/cancel', '/sampleCancel')->name('systemInfluencerSampleCancel');
            Route::get('sample/requests/:applicationId/tracking', '/sampleTracking')->name('systemInfluencerSampleTracking');
        })->prefix('admin.store.Influencer');

        //达人推广链接
        Route::group('influencer/link', function () {
            Route::get('lst', '/lst')->name('systemInfluencerLinkLst');
            Route::post('create', '/create')->name('systemInfluencerLinkCreate');
            Route::post('update/:id', '/update')->name('systemInfluencerLinkUpdate');
            Route::get('create/form', '/createForm')->name('systemInfluencerLinkCreateForm');
            Route::get('update/form/:id', '/updateForm')->name('systemInfluencerLinkUpdateForm');
            Route::post('status/:id', '/switchStatus')->name('systemInfluencerLinkSwitchStatus');
            Route::delete('delete/:id', '/delete')->name('systemInfluencerLinkDelete');
        })->prefix('admin.store.influencerLink');
        Route::get('influencer/commission', 'admin.store.influencerLink/linkKpi')->name('systemLinkKpiLst');

        Route::group('influencer/commission', function () {
            Route::get('lst', '/lst')->name('systemInfluencerCommissionLst');
            Route::get('detail/:id', '/detail')->name('systemInfluencerCommissionDetail');
        })->prefix('admin.store.InfluencerOrder');

        Route::group('influencer/financial', function () {
            Route::get('lst', '/lst')->name('systemInfluencerFinancialLst');
            Route::get('detail/:id', '/detail')->name('systemInfluencerFinancialDetail');
            Route::post('update/:id', '/update')->name('systemInfluencerFinancialUpdate');
            Route::post('audit/:id', '/switchStatus')->name('systemInfluencerFinancialAudit');
        })->prefix('admin.store.InfluencerFinancial');

        //秒杀配置管理
        Route::group('seckill/config', function () {
            Route::get('lst', '/lst')->name('systemSeckillConfigLst');
            Route::get('create/form', '/createForm')->name('systemSeckillConfigCreateForm');
            Route::post('create', '/create')->name('systemSeckillConfigCreate');
            Route::get('update/:id/form', '/updateForm')->name('systemSeckillConfigUpdateForm');
            Route::post('update/:id', '/update')->name('systemSeckillConfigUpdate');
            Route::post('status/:id', '/switchStatus')->name('systemSeckillConfigStatus');
            Route::delete('delete/:id', '/delete')->name('systemSeckillConfigDelete');
        })->prefix('admin.store.StoreSeckill');

        //秒杀商品管理
        Route::group('seckill/product', function () {
            Route::get('mer_select', '/lists');
            Route::get('lst_filter', '/getStatusFilter')->name('systemStoreSeckillProductLstFilter');
            Route::get('lst', '/lst')->name('systemStoreSeckillProductLst');
            Route::get('list', '/lst');
            Route::get('detail/:id', '/detail')->name('systemStoreSeckillProductDetail');
            Route::post('update/:id', '/update')->name('systemStoreSeckillProductUpdate');
            Route::post('status', '/switchStatus')->name('systemStoreSeckillProductSwitchStatus');
            Route::post('change/:id', '/changeUsed')->name('systemStoreSeckillProductChangeUsed');
            Route::post('labels/:id', '/setLabels')->name('systemStoreSeckillProductLabels');
        })->prefix('admin.store.StoreProductSeckill');

        //商品评价管理
        Route::group('store/reply', function () {
            Route::get('lst', '/lst')->name('systemProductReplyLst');
            Route::get('create/form/:id?', '/virtualForm')->name('systemProductReplyCreateForm');
            Route::post('create', '/virtualReply')->name('systemProductReplyCreate');
            Route::post('sort/:id', '/sort')->name('systemProductReplySort');
            Route::delete('delete/:id', '/delete')->name('systemProductReplyDelete');
            Route::post('audit/:id?', '/auditReply')->name('systemProductReplyAudit');
            Route::get('audit/form/:id?', '/auditForm')->name('systemProductReplyAuditForm');
        })->prefix('admin.store.StoreProductReply');

        //安全维护
        Route::group('safety/database', function () {
            Route::get('lst', '/lst')->name('systemSafetyDatabaseLst');
            Route::get('fileList', '/fileList')->name('systemSafetyDatabaseFileList');
            Route::get('detail/:name', '/detail')->name('systemSafetyDatabaseDetail');
            Route::post('backups', '/backups')->name('systemSafetyDatabaseBackups');
            Route::post('optimize', '/optimize')->name('systemSafetyDatabaseOptimize');
            Route::post('repair', '/repair')->name('systemSafetyDatabaseRepair');
            Route::get('download/:feilname', '/downloadFile')->name('systemSafetyDatabaseDownloadFile');
            Route::delete('delete', '/deleteFile')->name('systemSafetyDatabaseDeleteFile');
        })->prefix('admin.system.safety.Database');

        //用户反馈
        Route::group('user/feedback', function () {
            Route::get('category/lst', 'FeedBackCategory/lst')->name('systemUserFeedBackCategoryLst');
            Route::get('category/create/form', 'FeedBackCategory/createForm')->name('systemUserFeedBackCategoryCreateForm');
            Route::post('category/create', 'FeedBackCategory/create')->name('systemUserFeedBackCategoryCreate');
            Route::get('category/update/:id/form', 'FeedBackCategory/updateForm')->name('systemUserFeedBackCategoryUpdateForm');
            Route::post('category/update/:id', 'FeedBackCategory/update')->name('systemUserFeedBackCategoryUpdate');
            Route::post('category/status/:id', 'FeedBackCategory/switchStatus')->name('systemUserFeedBackCategorySwitchStatus');
            Route::delete('category/delete/:id', 'FeedBackCategory/delete')->name('systemUserFeedBackCategoryDelete');

            Route::get('lst', 'FeedBack/lst')->name('systemUserFeedBackLst');
            Route::get('detail/:id', 'FeedBack/detail')->name('systemUserFeedBackDetail');
            Route::post('status/:id', 'FeedBack/switchStatus')->name('systemUserFeedBackStatus');
            //Route::post('reply/:id','FeedBack/reply')->name('systemUserFeedBackReply');
            Route::delete('delete/:id', 'FeedBack/delete')->name('systemUserFeedBackDelete');

        })->prefix('admin.user.');

        //商户订单
        Route::group('merchant/order', function () {
            Route::get('lst/:id', 'Order/lst')->name('systemMerchantOrderLst');
            Route::get('mark/:id/form', 'Order/markForm')->name('systemMerchantOrderMarkForm');
            Route::post('mark/:id', 'Order/mark')->name('systemMerchantOrderMark');

            Route::get('refund/lst/:id', 'RefundOrder/lst')->name('systemMerchantRefundOrderLst');
            Route::get('refund/mark/:id/form', 'RefundOrder/markForm')->name('systemMerchantRefundOrderMarkForm');
            Route::post('refund/mark/:id', 'RefundOrder/mark')->name('systemMerchantRefundOrderMark');

            Route::get('reconciliation/lst', 'Reconciliation/lst')->name('systemMerchantReconciliationLst');
            Route::post('reconciliation/create/:id', 'Reconciliation/create')->name('systemMerchantReconciliationCreate');
            Route::post('reconciliation/status/:id', 'Reconciliation/switchStatus')->name('systemMerchantReconciliationSwitchStatus');
            Route::get('reconciliation/:id/order', 'Order/reList')->name('systemMerchantOrderReList');
            Route::get('reconciliation/:id/refund', 'RefundOrder/reList')->name('systemMerchantRefundOrderReList');
            Route::get('reconciliation/mark/:id/form', 'Reconciliation/markForm')->name('systemMerchantReconciliationMarkForm');
            Route::post('reconciliation/mark/:id', 'Reconciliation/mark')->name('systemMerchantReconciliationMark');

        })->prefix('admin.order.');

        //分账单
        Route::group('profitsharing', function () {
            Route::get('lst', '/getList')->name('systemOrderProfitsharingLst');
            Route::post('again/:id', '/again')->name('systemOrderProfitsharingAgain');
            Route::get('export', '/export')->name('systemOrderProfitsharingExport');
        })->prefix('admin.order.OrderProfitsharing');
        Route::get('profitsharing/config', 'admin.system.config.ConfigOthers/getProfitsharing')->name('systemOrderProfitsharingGetConfig');
        Route::post('profitsharing/config', 'admin.system.config.ConfigOthers/setProfitsharing')->name('systemOrderProfitsharingSetConfig');

        //提现
        Route::group('user/extract', function () {
            Route::get('lst', 'UserExtract/lst')->name('systemUserExtractLst');
            Route::post('status/:id', 'UserExtract/switchStatus')->name('systemUserExtractSwitchStatus');
            Route::get('export', 'UserExtract/export')->name('systemUserExtractExport');
        })->prefix('admin.user.');

        //微信消息模板
        Route::group('wechat/template', function () {
            Route::get('sync', 'TemplateMessage/sync')->name('systemTemplateMessageSync')->append(['type' => 1]);
            Route::get('lst', 'TemplateMessage/lst')->name('systemTemplateMessageLst');
            Route::get('create/form', 'TemplateMessage/createform')->name('systemTemplateMessageCreateForm');
            Route::post('create', 'TemplateMessage/create')->name('systemTemplateMessageCreate');
            Route::get('update/:id/form', 'TemplateMessage/updateForm')->name('systemTemplateMessageUpdateForm');
            Route::post('update/:id', 'TemplateMessage/update')->name('systemTemplateMessageUpdate');
            Route::delete('delete/:id', 'TemplateMessage/delete')->name('systemTemplateMessageDelete');
            Route::post('status/:id', 'TemplateMessage/switchStatus')->name('systemTemplateMessageSwitchStatus');
        })->prefix('admin.wechat.');

        //小程序订阅消息
        Route::group('wechat/template/min', function () {
            Route::get('sync', 'TemplateMessage/sync')->name('systemTemplateMessageMinSync')->append(['type' => 0]);
            Route::get('lst', 'TemplateMessage/minList')->name('systemTemplateMessageMinList');
            Route::get('create/form', 'TemplateMessage/createMinform')->name('systemTemplateMessageMinCreateForm');
            Route::post('create', 'TemplateMessage/create')->name('systemTemplateMessageMinCreate');
            Route::get('update/:id/form', 'TemplateMessage/updateForm')->name('systemTemplateMessageMinUpdateForm');
            Route::post('update/:id', 'TemplateMessage/update')->name('systemTemplateMessageMinUpdate');
            Route::delete('delete/:id', 'TemplateMessage/delete')->name('systemTemplateMessageMinDelete');
            Route::post('status/:id', 'TemplateMessage/switchStatus')->name('systemTemplateMessageMinSwitchStatus');
        })->prefix('admin.wechat.');

        Route::group('receipt', function () {
            Route::get('lst', '/getList')->name('systemOrderReceiptList');
            Route::get('detail/:id', '/detail')->name('systemOrderReceiptDetail');
        })->prefix('merchant.store.order.OrderReceipt');


        //充值
        Route::group('user/recharge', function () {
            Route::get('list', 'UserRecharge/getList')->name('systemUserRechargeList');
            Route::get('total', 'UserRecharge/total')->name('systemUserRechargeTotal');
        })->prefix('admin.user.');

        //余额变动记录
        Route::group('bill', function () {
            Route::get('list', 'UserBill/getList')->name('systemUserBillList');
            Route::get('type', 'UserBill/type');
            Route::get('export', 'UserBill/export')->name('systemUserBillExport');
        })->prefix('admin.user.');

        //系统公告
        Route::group('notice', function () {
            Route::get('lst', '/lst')->name('systemNoticeList');
            Route::post('create', '/create')->name('systemNoticeCreate');
        })->prefix('admin.system.notice.SystemNotice');

        Route::group('notice/config', function () {
            Route::get('lst', '/lst')->name('systemNoticeConfigLst');
            Route::get('create/form', '/createForm')->name('systemNoticeConfigCreateForm');
            Route::post('create', '/create')->name('systemNoticeConfigCreate');
            Route::get('update/:id/form', '/updateForm')->name('systemNoticeConfigUpdateForm');
            Route::post('update/:id', '/update')->name('systemNoticeConfigUpdate');
            Route::get('detail/:id', '/detail')->name('systemNoticeConfigDetail');
            Route::delete('delete/:id', '/delete')->name('systemNoticeConfigDelete');
            Route::post('status/:id', '/switchStatus')->name('systemNoticeConfigStatus');
            Route::get('option', '/getOptions');
        })->prefix('admin.system.notice.SystemNoticeConfig');

        //资金明细
        Route::group('financial_record', function () {
            Route::get('list', '/lst')->name('systemFinancialRecordList');
            Route::get('export', '/export')->name('systemFinancialRecordExport');
            Route::get('lst', '/getList')->name('systemFinancialRecordLst');
            Route::get('title', '/getTitle')->name('systemFinancialRecordTitle');
            Route::get('count', '/title')->name('systemFinancialCount');
            Route::get('detail/:type', '/detail')->name('systemFinancialRecordDetail');
            Route::get('detail_export/:type', '/exportDetail')->name('systemFinancialRecordDetailExport');
        })->prefix('admin.system.merchant.FinancialRecord');

        //财务
        Route::group('financial', function () {
            //申请转账
            Route::get('lst', 'Financial/lst')->name('systemFinancialList');
            Route::get('detail/:id', 'Financial/detail')->name('systemFinancialDetail');
            Route::post('update/:id', 'Financial/update')->name('systemFinancialUpdate');
            Route::post('status/:id', 'Financial/switchStatus')->name('systemFinancialSwitchStatus');
            Route::get('mark/:id/form', 'Financial/markForm')->name('systemFinancialMarkForm');
            Route::post('mark/:id', 'Financial/mark')->name('systemFinancialMark');
            Route::get('title', 'Financial/title')->name('systemFinancialTitle');
            Route::get('export', 'Financial/export')->name('systemFinancialExport');
        })->prefix('admin.system.financial.');

        //客服
//        Route::group('service',function(){
//            Route::get('lst/:id','/lst')->name('systemServiceLst');
//            Route::get('mer/:id/user','/merchantUserList')->name('systemServiceMerchantUserLst');
//            Route::get('/:id/:uid/log','/getUserMsnByMerchant')->name('systemServiceMerchantUserLogLst');
//        })->prefix('admin.store.StoreService');

        Route::group('statistics', function () {
            Route::get('main', '/main')->name('systemStatisticsMain');
            Route::get('order', '/order')->name('systemStatisticsOrder');
            Route::get('order_num', '/orderNum')->name('systemStatisticsOrderNum');
            Route::get('order_user', '/orderUser')->name('systemStatisticsOrderUser');
            Route::get('merchant_stock', '/merchantStock')->name('systemStatisticsMerchantStock');
            Route::get('merchant_rate', '/merchantRate')->name('systemStatisticsMerchantRate');
            Route::get('merchant_visit', '/merchantVisit')->name('systemStatisticsMerchantVisit');
            Route::get('user_data', '/userData')->name('systemStatisticsUserData');
            Route::get('exchange_rate', '/exchangeRate')->name('systemStatisticsExchangeRate');
            Route::get('key_metrics', '/getKeyMetrics')->name('systemStatisticsGetKeyMetrics');
            Route::get('trend_data', '/trendData')->name('systemStatisticsTrendData');
        })->prefix('admin.Common');

        Route::get('statistics/user', 'merchant.Common/user')->name('systemStatisticsUser');
        Route::get('statistics/user_rate', 'merchant.Common/userRate')->name('systemStatisticsUserRate');

        //所有订单
        Route::group('order', function () {
            Route::get('filtter', 'Order/orderType')->name('systemStoreOrderFiltter');
            Route::get('lst', 'Order/getAllList')->name('systemOrderLst');
            Route::post('cancel/:id', 'Order/cancel')->name('systemOrderCancel');
            Route::post('addQualityInfo/:id', 'Order/addQualityInfo')->name('systemOrderAddQualityInfo');
            Route::post('updateQualityInfo/:order_id', 'Order/updateQualityInfo')->name('systemOrderUpdateQualityInfo');

            //清关信息
            Route::get('clearanceForm/:id/form', 'Order/clearanceForm')->name('systemOrderClearanceForm');
            Route::post('addClearance/:id', 'Order/addClearance')->name('systemOrderAddClearance');

            //物流信息
            Route::get('updatePostageForm/:id/form', 'Order/updatePostageForm')->name('systemOrderUpdatePostageForm');
            Route::post('updatePostage/:id', 'Order/updatePostage')->name('systemStoreOrderUpdatePostage');
            Route::get('title', 'Order/title')->name('systemOrderStat');
            Route::get('take_title', 'Order/takeTitle')->name('systemOrderTakeStat');
            Route::get('takelst', 'Order/getTakeList')->name('systemTakeOrderLst');
            Route::get('express/:id', 'Order/express')->name('systemOrderExpress');
            Route::get('chart', 'Order/chart')->name('systemOrderTitle');
            Route::get('takechart', 'Order/takeChart')->name('systemTakeOrderTitle');
            Route::get('detail/:id', 'Order/detail')->name('systemOrderDetail');
            Route::get('refund/lst', 'RefundOrder/getAllList')->name('systemRefundOrderLst');
            Route::post('refund/status/:id', 'RefundOrder/switchStatus')->name('systemRefundSwitchStatus');
            Route::get('excel', 'Order/Excel')->name('systemOrderExcel');
            Route::any('deliver', 'Order/deliver')->name('systemOrderDeliver');

            //线下转款
            Route::post('offline/update/:id', 'Order/offlineCheck')->name('orderOfflineCheckUpdate');
            Route::get('offline/update/table/:id/:type', 'Order/offlineForm')->name('orderOfflineCheckForm');
        })->prefix('admin.order.');

        Route::group('merchant/type', function () {
            Route::get('lst', '/lst')->name('systemMerchantTypeLst');
            Route::post('create', '/create')->name('systemMerchantTypeCreate');
            Route::post('update/:id', '/update')->name('systemMerchantTypeUpdate');
            Route::delete('delete/:id', '/delete')->name('systemMerchantTypeDelete');
            Route::get('options', '/options');
        })->prefix('admin.system.merchant.MerchantType');

        Route::get('system/city/lst', 'merchant.store.shipping.City/lst');
        //退出登陆
        Route::get('logout', 'admin.system.admin.Login/logout');
        //获取版本号
        Route::get('version', 'admin.Common/version');
        //授权
        Route::post('auth_apply', 'admin.Common/auth_apply');
        Route::get('check_auth', 'admin.Common/check_auth');
        Route::get('auth', 'admin.Common/auth');
        Route::get('upload/config', 'admin.Common/uploadConfig')->name('systemUploadConfig');
        Route::post('upload/config', 'admin.Common/saveUploadConfig')->name('systemSaveUploadConfig');
        //导出文件
        Route::group('excel',function(){
            Route::get('lst', '/lst')->name('systemStoreExcelLst');
            Route::get('download/:id', '/download')->name('systemStoreExcelDownload');
            Route::get('type', '/type')->name('systemStoreExcelType');
        })->prefix('merchant.store.Excel');

        //保障服务
        Route::group('guarantee',function(){
            Route::get('lst','/lst')->name('systemGuaranteeLst');
            Route::get('create/form','/createForm')->name('systemGuaranteeCreateForm');
            Route::post('create','/create')->name('systemGuaranteeCreate');
            Route::get('update/:id/form','/updateForm')->name('systemGuaranteeUpdateForm');
            Route::post('update/:id','/update')->name('systemGuaranteeUpdate');
            Route::get('detail/:id','/detail')->name('systemGuaranteeDetail');
            Route::delete('delete/:id','/delete')->name('systemGuaranteeDelete');
            Route::post('sort/:id','/sort')->name('systemGuaranteeSort');
            Route::post('status/:id','/switchStatus')->name('systemGuaranteeStatus');
        })->prefix('admin.store.Guarantee');

        //一号通
        Route::group('serve',function (){

            Route::get('captcha/:phone','Login/captcha')->name('systemServeCaptcha');
            Route::post('captcha','Login/checkCode')->name('systemServeCaptchaCheck');
            Route::post('register','Login/register')->name('systemServeRegister');
            Route::post('login','Login/login')->name('systemServeLogin');

            Route::post('change_password','Serve/changePassword')->name('systemServeChangePassword');
            Route::post('change_phone','Serve/updatePhone')->name('systemServeChangePhone');
            Route::get('user/is_login','Serve/is_login')->name('systemServeIsLogin');
            Route::get('user/info','Serve/getUserInfo')->name('systemServeUserInfo');
            Route::get('record','Serve/getRecord')->name('systemServeRecordLst');
            Route::get('mealList/:type','Serve/mealList')->name('systemServeMealLst');
            Route::get('paymeal','Serve/payMeal')->name('systemServePayMeal');
            Route::post('open','Serve/openServe')->name('systemServeOpenServe');
            Route::get('config','Serve/getConfig')->name('systemServeGetConfig');
            Route::post('config','Serve/setConfig')->name('systemServeSetConfig');
            Route::get('paylst','Serve/paylst')->name('systemServePayLst');
            Route::get('mer/paylst','Serve/merPaylst')->name('systemServeMerPayLst');
            Route::get('mer/lst','Serve/merlst')->name('systemServeMerLst');

            Route::post('change_sign','Sms/changeSign')->name('systemServeChangeSign');
            Route::get('sms/temps','Sms/temps')->name('systemServeSmsTemps');
            Route::post('sms/apply','Sms/apply')->name('systemServeSmsApply');
            Route::get('sms/apply_record','Sms/applyRecord')->name('systemServeSmsApplyRecord');

            Route::get('expr/lst','Export/getExportAll')->name('systemServeExportLst');
            Route::get('expr/temps','Export/getExportTemp')->name('systemServeExportTemps');
            Route::get('expr/dump_lst','Export/dumpLst')->name('systemServeExportDumpLst');

            Route::get('meal/lst','Config/lst')->name('systemServeMerMealLst');
            Route::get('meal/detail/:id','Config/detail')->name('systemServeMealDetail');
            Route::get('meal/create/form','Config/createForm')->name('systemServeMealCreateForm');
            Route::post('meal/create','Config/create')->name('systemServeMealCreate');
            Route::get('meal/update/:id/form','Config/updateForm')->name('systemServeMealUpdateForm');
            Route::post('meal/update/:id','Config/update')->name('systemServeMealUpdate');
            Route::delete('meal/detele/:id','Config/detele')->name('systemServeMealDelete');
            Route::post('meal/status/:id','Config/switchStatus')->name('systemServeMealStatus');
        })->prefix('admin.system.serve.');

        //复制商品
        Route::group('serve', function () {
            Route::get('us_lst', '/lst')->name('systemStoreProductCopyLst');
        })->prefix('merchant.store.product.ProductCopy');

        //商品标签
        Route::group('product/label', function () {
            Route::get('lst', '/lst')->name('systemStoreProductLabelLst');
            Route::get('create/form', '/createForm')->name('systemStoreProductLabelCreateForm');
            Route::post('create', '/create')->name('systemStoreProductLabelCreate');
            Route::get('update/:id/form', '/updateForm')->name('systemStoreProductLabelUpdateForm');
            Route::post('update/:id', '/update')->name('systemStoreProductLabelUpdate');
            Route::get('detail/:id', '/detail')->name('systemStoreProductLabelDetail');
            Route::delete('delete/:id', '/delete')->name('systemStoreProductLabelDelete');
            Route::post('status/:id', '/switchWithStatus')->name('systemStoreProductLabelStatus');
            Route::get('option', '/getOptions');
        })->prefix('admin.store.ProductLabel');

        //社区文章
        Route::group('community', function () {
            Route::get('lst', '/lst')->name('systemCommunityLst');
            Route::get('detail/:id', '/detail')->name('systemCommunityDetail');
            Route::get('update/:id/form', '/updateForm')->name('systemCommunityUpdateForm');
            Route::post('update/:id', '/update')->name('systemCommunityUpdate');
            Route::delete('delete/:id', '/delete')->name('systemCommunityDelete');
            Route::get('status/:id/form', '/showForm')->name('systemCommunityStatusForm');
            Route::post('status/:id', '/switchStatus')->name('systemCommunityStatus');
            Route::post('show/:id', '/switchShow')->name('systemCommunityShow');

        })->prefix('admin.community.Community');

        //社区分类
        Route::group('community/category', function () {
            Route::get('lst', '/lst')->name('systemCommunityCategoryLst');
            Route::get('create/form', '/createForm')->name('systemCommunityCategoryCreateForm');
            Route::post('create', '/create')->name('systemCommunityCategoryCreate');
            Route::get('update/:id/form', '/updateForm')->name('systemCommunityCategoryUpdateForm');
            Route::post('update/:id', '/update')->name('systemCommunityCategoryUpdate');
            Route::get('detail/:id', '/detail')->name('systemCommunityCategoryDetail');
            Route::delete('delete/:id', '/delete')->name('systemCommunityCategoryDelete');
            Route::post('status/:id', '/switchStatus')->name('systemCommunityCategoryStatus');
            Route::get('option', '/getOptions');
        })->prefix('admin.community.CommunityCategory');

        //社区话题
        Route::group('community/topic', function () {
            Route::get('lst', '/lst')->name('systemCommunityTopicLst');
            Route::get('create/form', '/createForm')->name('systemCommunityTopicCreateForm');
            Route::post('create', '/create')->name('systemCommunityTopicCreate');
            Route::get('update/:id/form', '/updateForm')->name('systemCommunityTopicUpdateForm');
            Route::post('update/:id', '/update')->name('systemCommunityTopicUpdate');
            Route::get('detail/:id', '/detail')->name('systemCommunityTopicDetail');
            Route::delete('delete/:id', '/delete')->name('systemCommunityTopicDelete');
            Route::post('status/:id', '/switchStatus')->name('systemCommunityTopicStatus');
            Route::post('hot/:id', '/switchHot')->name('systemCommunityTopicHot');
            Route::get('option', '/getOptions');
        })->prefix('admin.community.CommunityTopic');



        //社区评论
        Route::group('community/reply', function () {
            Route::get('lst', '/lst')->name('systemCommunityReplyLst');
            Route::delete('delete/:id', '/delete')->name('systemCommunityReplyDelete');
        })->prefix('admin.community.CommunityReply');

    })->middleware(AllowOriginMiddleware::class)
        ->middleware(AdminTokenMiddleware::class, true)
        ->middleware(AdminAuthMiddleware::class)
        ->middleware(LogMiddleware::class);


    //不带token认证
    Route::group(function () {

        //短信支付成功回调
        Route::any('sms/notice', 'admin.system.sms.SmsPay/notice');

        //验证码
        Route::get('captcha', 'admin.system.admin.Login/getCaptcha');
        //登录
        Route::post('login', 'admin.system.admin.Login/login');

        Route::get('login_config', 'admin.Common/loginConfig');

        Route::get('statistics/cart_list', 'admin.Common/cartList');

        Route::group(function () {


        })->middleware(AdminTokenMiddleware::class, false);

    })->middleware(AllowOriginMiddleware::class);


    Route::miss(function () {
        return app('json')->fail('接口不存在');
    })->middleware(AllowOriginMiddleware::class);



})->middleware(InstallMiddleware::class);

Route::post('/upload/file/:id/:field', 'admin.system.attachment.Attachment/file')->middleware(AllowOriginMiddleware::class);
Route::post('/upload/image/:id/:field', 'admin.system.attachment.Attachment/image')->middleware(AllowOriginMiddleware::class);
