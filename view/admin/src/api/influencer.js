// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2021 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------
import request from './request'

/**
 * @description 达人 -- 列表
 */
export function influencerListApi(data) {
  return request.get('influencer/lst', data)
}
/**
 * @description 达人合作协议 -- 获取
 */
export function influencerAgreementApi() {
  return request.get('influencer/agreement')
}
/**
 * @description 达人合作协议 -- 保存
 */
export function influencerAgreementSaveApi(data) {
  return request.post('influencer/agreement', data)
}
/**
 * @description 达人 -- 新增表单
 */
export function influencerCreateApi() {
  return request.get('influencer/create/form')
}
/**
 * @description 达人 -- 编辑表单
 */
export function influencerUpdateApi(id) {
  return request.get(`influencer/update/form/${id}`)
}
/**
 * @description 达人 -- 审核表单
 */
export function influencerApplyApi(id) {
  return request.get(`influencer/audit/form/${id}`)
}
/**
 * @description 达人渠道推广数据
 */
export function influencerChannelPerformanceApi(id) {
  return request.get(`influencer/${id}/channel/performance`)
}
/**
 * @description 达人数据看板
 */
export function influencerDashboardApi(data) {
  return request.get('influencer/dashboard', data)
}
/**
 * @description 达人商品佣金 -- 列表
 */
export function influencerProductCommissionListApi(id) {
  return request.get(`influencer/${id}/product/commission`)
}
/**
 * @description 达人商品佣金 -- 保存
 */
export function influencerProductCommissionSaveApi(id, data) {
  return request.post(`influencer/${id}/product/commission`, data)
}
/**
 * @description 达人商品佣金 -- 删除
 */
export function influencerProductCommissionDeleteApi(id, productId) {
  return request.delete(`influencer/${id}/product/commission/${productId}`)
}
export function influencerSampleSkusApi(productId) {
  return request.get(`influencer/sample/products/${productId}/skus`)
}
export function influencerSampleRequestsApi(data) {
  return request.get('influencer/sample/requests', data)
}
export function influencerSampleReviewApi(applicationId, data) {
  return request.post(`influencer/sample/requests/${applicationId}/review`, data)
}
export function influencerSampleShipApi(applicationId, data) {
  return request.post(`influencer/sample/requests/${applicationId}/ship`, data)
}
export function influencerSampleCancelApi(applicationId) {
  return request.post(`influencer/sample/requests/${applicationId}/cancel`)
}
export function influencerSampleTrackingApi(applicationId) {
  return request.get(`influencer/sample/requests/${applicationId}/tracking`)
}
/**
 * @description 达人 -- 删除
 */
export function influencerDeleteApi(id) {
  return request.delete(`influencer/delete/${id}`)
}
/**
 * @description 达人 -- 修改开启状态
 */
export function influencerStatuseApi(id, status) {
  return request.post(`influencer/status/${id}`, { status })
}
/**
 * @description 达人列表
 */
 export function influencerLstApi(id) {
  return request.get(`influencer/options`)
}
  /**
 * @description 推广链接 -- 列表
 */
export function influencerLinkListApi(data) {
  return request.get('influencer/link/lst', data)
}
/**
 * @description 推广链接 -- 新增表单
 */
export function influencerLinkCreateApi() {
  return request.get('influencer/link/create/form')
}
/**
 * @description 推广链接 -- 编辑表单
 */
export function influencerLinkUpdateApi(id) {
  return request.get(`influencer/link/update/form/${id}`)
}
/**
 * @description 推广链接 -- 删除
 */
export function influencerLinkDeleteApi(id) {
  return request.delete(`influencer/link/delete/${id}`)
}

  /**
 * @description 达人佣金记录 -- 列表
 */
   export function commissionListApi(data) {
    return request.get('influencer/commission/lst', data)
  }

  /**
  * @description 达人绩效 -- 列表
  */
    export function commissionApi(data) {
     return request.get('influencer/commission', data)
   }

  /**
  * @description 达人提现 -- 列表
  */
    export function financialLstApi(data) {
     return request.get('influencer/financial/lst', data)
   }

  /**
  * @description 达人提现 -- 修改
  */
    export function financialUpdApi(id,data) {
     return request.post(`influencer/financial/update/${id}`, data)
   }

  /**
  * @description 达人提现 -- 详情
  */
    export function financialDetailApi(id) {
     return request.get(`influencer/financial/detail/${id}`)
   }

/**
 * @description 达人提现 -- 审核
 */
export function financialAuditApi(id, data) {
    return request.post(`influencer/financial/audit/${id}`, data)
}
