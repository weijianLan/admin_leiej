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


use app\common\middleware\AllowOriginMiddleware;
use app\common\middleware\CheckSiteOpenMiddleware;
use app\common\middleware\InstallMiddleware;
use app\common\middleware\UserTokenMiddleware;
use app\common\middleware\VisitProductMiddleware;
use think\facade\Route;

Route::group('api/', function () {
    Route::any('test', 'api.Auth/test');
    //强制登录
    Route::group(function () {

        Route::group('v2', function () {
            //新的下单接口,支持分账
            Route::group('order', function () {
                Route::post('check', '/v2CheckOrder');
                Route::post('create', '/v2CreateOrder');
                Route::post('cancel/:id', '/cancelOrder');
            })->prefix('api.store.order.StoreOrder');
        });

        //退出登录
        Route::post('logout', 'api.Auth/logout');
        //用户信息
        Route::get('user', 'api.Auth/userInfo');
        //绑定推荐人
        Route::post('user/spread', 'api.Auth/spread');

        //优惠券
        Route::group('coupon', function () {
            Route::post('receive/:id', 'api.store.product.StoreCoupon/receiveCoupon');
            Route::get('list', 'api.store.product.StoreCoupon/lst');
        });

        //客服聊天
        Route::group('service', function () {
            Route::get('history/:id', 'api.store.service.Service/chatHistory');
            Route::get('list', 'api.store.service.Service/getList');
            Route::get('mer_history/:merId/:id', 'api.store.service.Service/serviceHistory');
            Route::get('user_list/:merId', 'api.store.service.Service/serviceUserList');
        });

        //订单
        Route::group('order', function () {
            Route::post('check', '/checkOrder');
            Route::post('create', '/createOrder');
            Route::get('group_order_list', '/groupOrderList');
            Route::get('group_order_detail/:id', '/groupOrderDetail');
            Route::post('cancel/:id', '/cancelGroupOrder');
            Route::get('list', '/lst');
            Route::get('detail/:id', '/detail');
            Route::get('number', '/number');
            Route::post('pay/:id', '/groupOrderPay');
            Route::post('offline_pay/:id', '/orderOfflinePay');
            Route::post('take/:id', '/take');
            Route::post('express/:id', '/express');
            Route::post('del/:id', '/del');
            Route::get('status/:id', '/groupOrderStatus');
            Route::get('verify_code/:id', '/verifyCode');
            Route::get('address', '/address');
            Route::get('cancelLst', '/cancelLst');
        })->prefix('api.store.order.StoreOrder');

        // 预售
        Route::group('presell', function () {
            Route::post('pay/:id', '/pay');
        })->prefix('api.store.order.PresellOrder');

        //退款单
        Route::group('refund', function () {
            Route::get('batch_product/:id', '/batchProduct');
            Route::get('express/:id', '/express');
            Route::get('product/:id', '/product');
            Route::post('apply/:id', '/refund');
            Route::get('list', '/lst');
            Route::get('detail/:id', '/detail');
            Route::post('del/:id', '/del');
            Route::post('back_goods/:id', '/back_goods');
        })->prefix('api.store.order.StoreRefundOrder');

        //评价
        Route::group('reply', function () {
            Route::get('product/:id', '/product');
            Route::post(':id', '/reply');
        })->prefix('api.store.product.StoreReply');

        //核销
        Route::group('verifier/:merId', function () {
            Route::get('order/:id', '/detail');
            Route::post(':id', '/verify');
        })->prefix('api.store.order.StoreOrderVerify');

        //用户
        Route::group('user', function () {
            Route::post('edit', 'User/edit');
            Route::post('bindEmail', 'User/bindEmail');
            Route::post('editAccount', 'User/editAccount');
            //切换账号
            Route::get('account', 'User/account');
            Route::post('switch', 'User/switchUser');

            //收藏
            Route::get('/relation/product/lst', 'UserRelation/productList');
            Route::get('/relation/merchant/lst', 'UserRelation/merchantList');
            Route::post('/relation/create', 'UserRelation/create');
            Route::post('/relation/batch/create', 'UserRelation/batchCreate');
            Route::post('/relation/delete', 'UserRelation/delete');
            Route::post('/relation/lst/delete', 'UserRelation/lstDelete');

            //反馈
            Route::post('/feedback', 'Feedback/feedback');
            Route::get('/feedback/list', 'Feedback/feedbackList');
            Route::get('/feedback/detail/:id', 'Feedback/detail');
            //充值
            Route::post('/recharge', 'UserRecharge/recharge');
            Route::post('/recharge/brokerage', 'UserRecharge/brokerage');
            //地址
            Route::get('/address/lst', 'UserAddress/lst');
            Route::post('/address/create', 'UserAddress/create');
            Route::get('/address/detail/:id', 'UserAddress/detail');
            Route::post('/address/update/:id', 'UserAddress/editDefault');
            Route::post('/address/delete/:id', 'UserAddress/delete');


            //分销海报
            Route::get('/spread_image', 'User/spread_image');
            Route::get('/v2/spread_image', 'User/spread_image_v2');
            //推广人列表
            Route::get('/spread_list', 'User/spread_list');

            //提现
            Route::get('/extract/lst', 'UserExtract/lst');
            Route::get('/extract/banklst', 'UserExtract/bankLst');
            Route::post('/extract/create', 'UserExtract/create');

            //绑定手机号
            Route::post('binding', 'User/binding');
            //小程序获取手机号
            Route::post('mp/binding', 'User/mpPhone');

            //余额记录
            Route::get('bill', 'User/bill');
            //佣金记录
            Route::get('brokerage_list', 'User/brokerage_list');
            //推广人订单
            Route::get('spread_order', 'User/spread_order');
            //推广人排行榜
            Route::get('spread_top', 'User/spread_top');
            //佣金排行榜
            Route::get('brokerage_top', 'User/brokerage_top');
            Route::get('spread_info', 'User/spread_info');
            Route::get('spread_level', 'User/spread_info');

            Route::get('brokerage/info', 'User/brokerage_info');
            Route::get('brokerage/all', 'User/brokerage_all');
            Route::get('brokerage/notice', 'User/notice');

            //浏览记录
            Route::get('history', 'UserHistory/lst');
            Route::post('history/delete/:id', 'UserHistory/deleteHistory');
            Route::post('history/batch/delete', 'UserHistory/deleteHistoryBatch');

            //发票
            Route::post('receipt/create', 'UserReceipt/create');
            Route::get('receipt/lst', 'UserReceipt/lst');
            Route::get('receipt/order', 'UserReceipt/order');
            Route::get('receipt/order/:id', 'UserReceipt/orderDetail');
            Route::post('receipt/delete/:id', 'UserReceipt/delete');
            Route::post('receipt/update/:id', 'UserReceipt/update');
            Route::post('receipt/is_default/:id', 'UserReceipt/isDefault');
            Route::get('receipt/detail/:id', 'UserReceipt/detail');

            //签到
            Route::get('sign/lst', 'UserSign/lst');
            Route::get('sign/info', 'UserSign/info');
            Route::post('sign/create', 'UserSign/create');
            Route::get('sign/month', 'UserSign/month');

            //积分
            Route::get('integral/info', 'User/integralInfo');
            Route::get('integral/lst', 'User/integralList');

            //客户列表
            Route::get('services', 'User/services');

            Route::get('member/info', 'User/memberInfo');
            Route::get('member/log', 'Member/getMemberValue');

        })->prefix('api.user.');

        //购物车
        Route::group('user/cart', function () {
            Route::get('/lst', 'StoreCart/lst');
            Route::post('/create', 'StoreCart/create');
            Route::post('/again', 'StoreCart/again');
            Route::post('/change/:id', 'StoreCart/change');
            Route::post('/change_sku', 'StoreCart/changeSku');
            Route::post('/StoreCart/changeSku', 'StoreCart/changeSku');
            Route::post('/delete', 'StoreCart/batchDelete');
            Route::get('/count', 'StoreCart/cartCount');
        })->prefix('api.store.order.');

        Route::group('store/product', function () {
            Route::post('/assist/create/:id', 'StoreProductAssistSet/create');
            Route::get('/assist/detail/:id', 'StoreProductAssistSet/detail');
            Route::post('/assist/set/:id', 'StoreProductAssistSet/set');
            Route::get('/assist/user/:id', 'StoreProductAssistSet/userList');
            Route::get('/assist/share/:id', 'StoreProductAssistSet/shareNum');
            Route::get('/assist/set/lst', 'StoreProductAssistSet/lst');
            Route::post('/assist/set/delete/:id', 'StoreProductAssistSet/delete');
            Route::post('/increase_take','StoreProduct/setIncreaseTake');
        })->prefix('api.store.product.');

        //申请商户
        Route::get('intention/lst', 'api.store.merchant.MerchantIntention/lst');
        Route::get('intention/detail/:id', 'api.store.merchant.MerchantIntention/detail');
        Route::post('intention/update/:id', 'api.store.merchant.MerchantIntention/update');
        Route::post('store/product/group/cancel', 'api.store.product.StoreProductGroup/cancel');

        //客服商品管理
        Route::group('server/:merId', function () {
            //商品
            Route::post('product/create', 'StoreProduct/create');
            Route::post('product/update/:id', 'StoreProduct/update');
            Route::get('product/detail/:id', 'StoreProduct/detail');
            Route::post('product/delete/:id', 'StoreProduct/delete');
            Route::post('product/status/:id', 'StoreProduct/switchStatus');
            Route::get('product/lst', 'StoreProduct/lst');
            Route::get('product/title', 'StoreProduct/title');
            Route::post('product/restore/:id', 'StoreProduct/restore');
            Route::post('product/destory/:id', 'StoreProduct/destory');
            Route::post('product/good/:id', 'StoreProduct/updateGood');
            Route::get('product/config', 'StoreProduct/config');

            //商品分类
            Route::get('category/lst', 'StoreCategory/lst');
            Route::post('category/create', 'StoreCategory/create');
            Route::post('category/update/:id', 'StoreCategory/update');
            Route::get('category/detail/:id', 'StoreCategory/detail');
            Route::post('category/status/:id', 'StoreCategory/switchStatus');
            Route::post('category/delete/:id', 'StoreCategory/delete');
            Route::get('category/list', 'StoreCategory/getList');
            Route::get('category/select', 'StoreCategory/getTreeList');
            Route::get('category/brandlist', 'StoreCategory/BrandList');

            //运费模板
            Route::get('template/lst', 'ShippingTemplate/lst');
            Route::post('template/create', 'ShippingTemplate/create');
            Route::post('template/update/:id', 'ShippingTemplate/update');
            Route::get('template/select', 'ShippingTemplate/getList');
            Route::get('template/detail/:id', 'ShippingTemplate/detail');
            Route::post('template/delete', 'ShippingTemplate/batchDelete');

            //品牌管理
            Route::get('attr/lst', 'StoreProductAttrTemplate/lst');
            Route::post('attr/create', 'StoreProductAttrTemplate/create');
            Route::post('attr/update/:id', 'StoreProductAttrTemplate/update');
            Route::get('attr/detail/:id', 'StoreProductAttrTemplate/detail');
            Route::post('attr/delete', 'StoreProductAttrTemplate/batchDelete');
            Route::get('attr/detail/:id', 'StoreProductAttrTemplate/detail');
            Route::get('attr/list', 'StoreProductAttrTemplate/getlist');
        })->prefix('api.server.')->middleware(\app\common\middleware\MerchantServerMiddleware::class);


        //社区
        Route::group('community', function () {

            Route::post('/create', 'Community/create');
            Route::post('/update/:id', 'Community/update');
            Route::post('/delete/:id', 'Community/delete');
            Route::get('pay_product/lst', 'Community/payList');
            Route::get('rela_product/lst', 'Community/relationList');
            Route::get('hist_product/lst', 'Community/historyList');

            Route::post('fans/:id', 'Community/setFocus');
            Route::get('fans/lst', 'Community/getUserFans');
            Route::get('focus/lst', 'Community/getUserFocus');

            Route::post('start/:id', 'Community/startCommunity');
            Route::get('start/lst', 'Community/getUserStartCommunity');


            Route::post('reply/create/:id', 'CommunityReply/create');
            Route::post('reply/start/:id', 'CommunityReply/start');

        })->prefix('api.community.');

        //询盘
        Route::group('user/inquiry',function (){
            Route::post('create','/create')->name('userInquiryCreate');
            Route::get('lst','/lst')->name('userInquiryLst');
            //询盘回复列表
            Route::get('reply/:id','/reply')->name('userInquiryReply');
            //询盘删除
            Route::delete('del/:id','/del')->name('userInquiryDel');
        })->prefix('api.user.UserInquiry');

    })->middleware(UserTokenMiddleware::class, true);


    //非强制登录
    Route::group(function () {
        //社区
        Route::group('community', function () {
            //社区文章列表
            Route::get('/lst', 'Community/lst');
            //详情
            Route::get('/show/:id', 'Community/show');
            //用户页
            Route::get('/user/info/:id', 'Community/userInfo');
            //用户的文章
            Route::get('/user/community/:id', 'Community/userCommunitylst');
            //分类&话题
            Route::get('category/lst', 'CommunityCategory/lst');
            Route::get('/:id/reply', 'CommunityReply/lst');

            Route::get('/focuslst', 'Community/focuslst');
        })->prefix('api.community.');


        //上传图片
        Route::post('upload/image/:field', 'api.Common/uploadImage');
        //公共配置
        Route::get('config', 'api.Common/config');
        //上传文件资料
        Route::post('upload/certificate', 'api.Common/uploadCertificate');

        //专题
        Route::group('activity', function () {
            Route::get('lst/:id', 'api.Common/activityLst');
            Route::get('info/:id', 'api.Common/activityInfo');
        });

        //商品
        Route::group('store/product', function () {
            Route::get('seckill/select', 'StoreProductSeckill/select');
            Route::get('seckill/lst', 'StoreProductSeckill/lst');
            Route::get('seckill/detail/:id', 'StoreProductSeckill/detail')->middleware(VisitProductMiddleware::class, 1);
            Route::get('recommend/lst', 'StoreProduct/recommendList');
            Route::get('lst', 'StoreProduct/lst');
            Route::get('hot/:type', 'StoreProduct/hot');
            Route::post('shareProduct/:id', 'StoreProduct/shareProduct');
            Route::get('category/lst', 'StoreCategory/lst');
            Route::get('category/list', 'StoreCategory/list');
            Route::get('category', 'StoreCategory/children');
            Route::get('category/level', 'StoreCategory/getLevel2');
            Route::get('brand/lst', 'StoreBrand/lst');
            Route::get('detail/:id', 'StoreProduct/detail')->middleware(VisitProductMiddleware::class, 0);
            Route::get('/qrcode/:id', 'StoreProduct/qrcode');
            Route::get('/recommend/:id', 'StoreProduct/productRecommend');
            Route::get('bag', 'StoreProduct/getBagList');
            Route::get('bag/recommend', 'StoreProduct/getBagRecomm');
            Route::get('bag/explain', 'StoreProduct/getBagExplain');
            Route::get('/reply/lst/:id', 'StoreReply/lst');
            //预售
            Route::get('/presell/lst', 'StoreProductPresell/lst');
            Route::get('/presell/detail/:id', 'StoreProductPresell/detail')->middleware(VisitProductMiddleware::class, 2);
            //预售协议
            Route::get('presell/agree', 'StoreProductPresell/getAgree');
            //助力
            Route::get('/assist/lst', 'StoreProductAssist/lst');
            //拼团
            Route::get('group/lst', 'StoreProductGroup/lst');
            Route::get('group/detail/:id', 'StoreProductGroup/detail')->middleware(VisitProductMiddleware::class, 4);
            Route::get('group/count', 'StoreProductGroup/userCount');
            Route::get('group/category', 'StoreProductGroup/category');
            Route::get('group/get/:id', 'StoreProductGroup/groupBuying');

            Route::get('/guarantee/:id', 'StoreProduct/guaranteeTemplate');
            Route::get('/preview', 'StoreProduct/preview');

        })->prefix('api.store.product.');

        //各种商品列表
        Route::group('product/spu', function () {
            //礼包 product/spu/bag
            Route::get('/bag', 'StoreSpu/bag');
            //商品 product/spu/lst
            Route::get('/lst', 'StoreSpu/lst');
            //热门 product/spu/hot/:type
            Route::get('/hot/:type', 'StoreSpu/hot');
            //推荐 product/spu/recommend
            Route::get('/recommend', 'StoreSpu/recommend');
            Route::get('/cartrecommend', 'StoreSpu/cartRecommend');
            //商户商品  product/spu/merchant/:id
            Route::get('/merchant/:id', 'StoreSpu/merProductLst');
            //礼包推荐  product/spu/bag/recommend
            Route::get('/bag/recommend', 'StoreSpu/bagRecommend');
            //活动分类  product/spu/active/category/:type
            Route::get('/active/category/:type', 'StoreSpu/activeCategory');
            //标签获取数据
            Route::get('/labels', 'StoreSpu/labelsLst');
            //本地生活商品
            Route::get('/local/:id', 'StoreSpu/local');
            //复制口令
            Route::get('/copy', 'StoreSpu/copy');
        })->prefix('api.store.product.');

        //直播
        Route::group('broadcast', function () {
            Route::get('/lst', 'BroadcastRoom/lst');
            Route::get('/hot', 'BroadcastRoom/hot');
        })->prefix('api.store.broadcast.');

        //优惠券
        Route::group('coupon', function () {
            Route::get('product', 'api.store.product.StoreCoupon/coupon');
            Route::get('store/:id', 'api.store.product.StoreCoupon/merCoupon');
        });

        //商户
        Route::group('store/merchant/', function () {
            Route::get('/lst', 'Merchant/lst');
            Route::get('/product/lst/:id', 'Merchant/productList');
            Route::get('/category/lst/:id', 'Merchant/categoryList');
            Route::get('/detail/:id', 'Merchant/detail');
            Route::get('/qrcode/:id', 'Merchant/qrcode');
            Route::get('/local', 'Merchant/localLst');
        })->prefix('api.store.merchant.');
        Route::post('store/certificate/:merId', 'api.Auth/getMerCertificate');

        //文章
        Route::group('article', function () {
            Route::get('/lst/:cid', 'Article/lst');
            Route::get('/list', 'Article/list');
            Route::get('detail/:id', 'Article/detail');
            Route::get('/category/lst', 'ArticleCategory/lst');
        })->prefix('api.article.');


        //管理员
        Route::group('admin/:merId', function () {
            Route::get('/statistics', '/orderStatistics');
            Route::get('/order_price', '/orderDetail');
            Route::get('/order_list', '/orderList');
            Route::get('/order/:id', '/order');
            Route::post('/mark/:id', '/mark');
            Route::post('/price/:id', '/price');
            Route::post('/delivery/:id', '/delivery');
            Route::get('/pay_price', '/payPrice');
            Route::get('/pay_number', '/payNumber');
            Route::get('/mer_form','/getFormData');
            Route::get('/dump_temp','/getFormData');
        })->prefix('api.user.Admin')->middleware(\app\common\middleware\MerchantServerMiddleware::class);



        Route::post('upload/video', 'merchant.Common/uploadVideo');
        Route::get('excel/download/:id', 'merchant.store.order.Order/download');
        //申请商户
        Route::post('intention/create', 'api.store.merchant.MerchantIntention/create');
        Route::get('intention/cate', 'api.store.merchant.MerchantIntention/cateLst');
        Route::get('intention/type', 'api.store.merchant.MerchantIntention/typeLst');
        //浏览量
        Route::post('common/visit', 'api.Common/visit');
        Route::get('common/siteconfig', 'api.Common/siteConfig');
        Route::get('store/product/assist/count', 'api.store.product.StoreProductAssist/userCount');
        Route::get('store/expr/temps', 'admin.system.serve.Export/getExportTemp');

        //复制口令
        Route::get('command/copy', 'api.Common/getCommand');
        //test
        Route::any('store/test', 'api.Test/test');
        Route::any('common/userVisit', 'api.Common/userVisit');

    })->middleware(UserTokenMiddleware::class, false);

    //达人强制登录
    Route::group(function () {
        Route::group('influencer', function () {
            Route::get('info', 'api.user.Influencer/getInfo');
            Route::post('edit', 'api.user.Influencer/edit');
            Route::get('profile', 'api.user.Influencer/profile');
            Route::post('profile', 'api.user.Influencer/saveProfile');
            Route::get('profile/agreement', 'api.user.Influencer/agreement');
            Route::get('profile/payout', 'api.user.Influencer/payoutProfile');
            Route::post('profile/payout', 'api.user.Influencer/savePayoutProfile');
            Route::get('profile/sample-address', 'api.user.Influencer/sampleAddress');
            Route::post('profile/sample-address', 'api.user.Influencer/saveSampleAddress');
            Route::get('profile/social', 'api.user.Influencer/socialAccounts');
            Route::post('profile/social', 'api.user.Influencer/addSocialAccount');
            Route::post('profile/social/:id', 'api.user.Influencer/updateSocialAccount');
            Route::delete('profile/social/:id', 'api.user.Influencer/deleteSocialAccount');
            Route::get('link/lst', 'api.user.Influencer/linkList');
            Route::get('link/perf', 'api.user.Influencer/linkPerf');
            Route::post('link/add', 'api.user.Influencer/addLink');
            Route::post('link/edit/:id', 'api.user.Influencer/editLink');
            Route::delete('link/delete/:id', 'api.user.Influencer/deleteLink');
            Route::post('loginOut', 'api.user.Influencer/influencerLogout');
            Route::get('order/lst', 'api.user.Influencer/orderList');
            Route::get('order/detail/:id', 'api.user.Influencer/orderDetail');
            Route::get('bill/lst', 'api.user.Influencer/billList');
            Route::get('financial/lst', 'api.user.Influencer/financialList');
            Route::post('financial/add', 'api.user.Influencer/addFinancial');
            Route::get('link/kpi', 'api.user.Influencer/linkKpi');
            Route::get('sample/products', 'api.user.Influencer/sampleProducts');
            Route::post('sample/apply', 'api.user.Influencer/applySample');
            Route::get('sample/list', 'api.user.Influencer/sampleList');
            Route::get('sample/detail/:applicationId', 'api.user.Influencer/sampleDetail');
            Route::post('sample/cancel/:applicationId', 'api.user.Influencer/cancelSample');
            Route::get('sample/tracking/:applicationId', 'api.user.Influencer/sampleTracking');
        });
    })->middleware(\app\common\middleware\InfluencerTokenMiddleware::class, true);

    //微信支付回调
    Route::any('notice/wechat_pay', 'api.Common/wechatNotify')->name('wechatNotify');
    //微信支付回调
    Route::any('notice/wechat_combine_pay/:type', 'api.Common/wechatCombinePayNotify')->name('wechatCombinePayNotify');
    Route::any('notice/routine_combine_pay/:type', 'api.Common/routineCombinePayNotify')->name('routineCombinePayNotify');
    //小程序支付回调
    Route::any('notice/routine_pay', 'api.Common/routineNotify')->name('routineNotify');
    //支付宝支付回调
    Route::any('notice/alipay_pay/:type', 'api.Common/alipayNotify')->name('alipayNotify');
    Route::any('getVersion', 'api.Common/getVersion')->name('getVersion');
    //Paypal支付回调
    Route::any('notice/paypal_pay', 'api.Common/paypalNotify')->name('paypalNotify');
    Route::any('notice/mercado_pay', 'api.Common/mercadoNotify')->name('mercadoNotify');
    Route::any('notice/stripe', 'api.Common/stripeNotify')->name('stripeNotify');
    Route::any('notice/stripecreate', 'api.Common/stripeCreate')->name('stripeCreate');
    Route::any('notice/stripepay', 'api.Common/stripePay')->name('stripePay');
    Route::any('notice/oxxo', 'api.Common/oxxoNotify')->name('oxxoNotify');
    Route::any('notice/google', 'api.Common/googleNotify')->name('googleNotify');
    Route::any('notice/apple', 'api.Common/appleNotify')->name('appleNotify');
    //城市列表
    Route::get('system/city/lst', 'merchant.store.shipping.City/getlist');
    Route::get('v2/system/city/lst/:pid', 'merchant.store.shipping.City/lstV2');
    Route::get('v2/system/city', 'merchant.store.shipping.City/cityList');
    //汇率
    Route::any('exchange/exchangeRate', 'api.Common/exchangeRate')->name('exchangeRate');

    //热门搜索
    Route::get('common/hot_keyword', 'api.Common/hotKeyword')->append(['type'  => 0]);
    //社区热门搜索
    Route::get('common/commuunity/hot_keyword', 'api.Common/hotKeyword')->append(['type'  => 1]);
    //推荐页 banner
    Route::get('common/hot_banner/:type', 'api.Common/hotBanner');
    //退款原因
    Route::get('common/refund_message', 'api.Common/refundMessage');
    //充值赠送
    Route::get('common/recharge_quota', 'api.Common/userRechargeQuota');
    //快递公司
    Route::get('common/express', 'api.Common/express');
    //图片转 base64
    Route::post('common/base64', 'api.Common/get_image_base64');
    //个人中心菜单
    Route::get('common/menus', 'api.Common/menus');
    //首页数据
    Route::get('common/home', 'api.Common/home');
    //推广专辑
    Route::get('promotion/albums', 'api.PromotionAlbum/lst');
    //经纬度转位置信息
    Route::get('lbs/geocoder', 'api.Common/lbs_geocoder');
    //获取支付宝支付链接
    Route::get('common/pay_key/:key', 'api.Common/pay_key');
    //用户反馈类型
    Route::get('common/feedback_type', 'api.user.FeedBackCategory/lst');
    //单位
    Route::get('common/units','api.Common/units');
    //银行卡信息
    Route::get('common/bank','api.Common/bank');
    //登录
    Route::post('auth/login', 'api.Auth/login');
    //绑定手机
    Route::post('auth/bindphone', 'api.Auth/bindphone');
    //绑定手机
    Route::post('auth/insertarea', 'api.Auth/insertarea');
    //
    Route::any('auth/accounts', 'api.Auth/accounts');
    Route::any('auth/switch', 'api.Auth/switchUser');

    //邮箱修改密码
    Route::any('auth/change_pwd', 'api.Auth/changePwd');
    //邮箱验证码
    Route::post('auth/emailverify', 'api.Auth/emailverify');
    //邮箱登录
    Route::post('auth/emaillogin', 'api.Auth/emaillogin');
    //谷歌登录
    Route::post('auth/googlelogin', 'api.Auth/googlelogin');
    //Facebook登录
    Route::any('auth/facebooklogin', 'api.Auth/facebooklogin');
    Route::any('auth/facebookidlogin', 'api.Auth/facebooklogin');
    //Facebook登录回调
    Route::any('auth/facebookredirect', 'api.Auth/facebookredirect');
    //短信登录
    Route::post('auth/smslogin', 'api.Auth/smsLogin');
    //注册
    Route::post('auth/register', 'api.Auth/register');
    //IP注册
    Route::any('auth/registerlogin', 'api.Auth/registerLogin');
    //微信授权
    Route::get('auth/wechat', 'api.Auth/auth');
    //小程序授权
    Route::post('auth/mp', 'api.Auth/mpAuth');
    //app授权
    Route::post('auth/app', 'api.Auth/appAuth');
    //apple授权
    Route::post('auth/apple', 'api.Auth/appleAuth');
    //修改密码
    Route::post('user/change_pwd', 'api.Auth/changePassword');
    //验证码
    Route::post('auth/verify', 'api.Auth/verify');

    //微信配置
    Route::get('wechat/config', 'api.Wechat/jsConfig');
    //图片验证码
    Route::get('captcha', 'api.Auth/getCaptcha');
    //
    Route::get('cache/:key', 'admin.system.Cache/getAgree');

    Route::get('script', 'api.Common/script');

    Route::get('logistics/track/:code', 'api.Common/logisticsInfo');
    Route::get('logistics/calculateFreight', 'api.Common/calculateFreight');
    Route::get('v2/express/lst', 'api.Common/expressLst');
    Route::any('v2/facebooklogin', 'api.Common/facebook_login');
    Route::any('v2/facelogin', 'api.Common/face_login');
    Route::any('v2/getpurchase', 'api.Common/getpurchase');
    Route::any('logistics/auth', 'api.Common/imileAuth');
    Route::any('logistics/create', 'api.Common/createImile');
    Route::any('logistics/delimile', 'api.Common/delImile');
    Route::any('logistics/imileinfo', 'api.Common/imileInfo');
    Route::any('home/titlekey', 'api.Common/homeTitleKey');
    Route::any('home/getgroupdata', 'api.Common/getGroupData');
    Route::any('pay/createtoken/:id', 'api.Common/payGetToken');
    Route::any('pay/oxxopay/:id', 'api.Common/oxxoPay');
    Route::any('pay/googlepay/:id', 'api.Common/googlePay');
    Route::any('pay/applepay/:id', 'api.Common/applePay');
    Route::any('face/fbauth', 'api.Common/fbauth');
    Route::any('footer/address', 'api.Common/getFooterAddress');
    Route::any('send/code', 'api.Common/sendcode');
    Route::any('send/redis', 'api.Common/timeSendCode');
    Route::any('send/five', 'api.Common/fiveSendCode');
    Route::any('send/cancelorder', 'api.Common/cancelOrderSend');
    Route::any('logistics/delivery', 'api.Common/deliveryOrder');
    Route::get('imile/postage', 'admin.Common/imileInfo');
    Route::get('check/mercado', 'api.Common/checkMercado');
    Route::any('common/apiTestCode', 'api.Common/apiTestCode');
    Route::any('site/map', 'api.Sitemap/index');
    Route::any('site/generate', 'api.Sitemap/generate');
    Route::any('site/generateProduct', 'api.Sitemap/generateMerchantFeed');
    Route::any('site/merchantFeed', 'api.Sitemap/merchantFeed');
    Route::post('common/whatsappSend', 'api.Common/whatsappSend');
    Route::post('common/recordVisit', 'api.Common/recordVisit');
    Route::any('common/findOrder', 'api.Common/findOrder');
    Route::any('common/whatsapp', 'api.Common/whatsapp');

    Route::any('influencer/emailCode', 'api.Auth/emailCode');
    Route::post('influencer/emailLogin', 'api.Auth/emailLoginInfluencer');
    Route::post('influencer/pswLogin', 'api.Auth/pswLoginInfluencer');
    Route::get('influencer/agreement', 'api.Auth/influencerAgreement');
    Route::post('influencer/apply', 'api.Auth/influencerApply');

})->middleware(AllowOriginMiddleware::class)->middleware(InstallMiddleware::class)
    ->middleware(CheckSiteOpenMiddleware::class);

Route::any('/', 'View/h5')->middleware(InstallMiddleware::class)
    ->middleware(CheckSiteOpenMiddleware::class);

Route::group('/pages', function () {
    Route::miss('View/h5');
})->middleware(InstallMiddleware::class)
    ->middleware(CheckSiteOpenMiddleware::class);

Route::group('/open-location', function () {
    Route::miss('View/h5');
})->middleware(InstallMiddleware::class)
    ->middleware(CheckSiteOpenMiddleware::class);
