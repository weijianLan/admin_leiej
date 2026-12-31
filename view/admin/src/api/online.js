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
 * @description 网红 -- 列表
 */
export function onlineListApi(data) {
  return request.get('online/lst', data)
}
/**
 * @description 网红 -- 新增表单
 */
export function onlineCreateApi() {
  return request.get('online/create/form')
}
/**
 * @description 网红 -- 编辑表单
 */
export function onlineUpdateApi(id) {
  return request.get(`online/update/form/${id}`)
}
/**
 * @description 网红 -- 删除
 */
export function onlineDeleteApi(id) {
  return request.delete(`online/delete/${id}`)
}
/**
 * @description 网红 -- 修改开启状态
 */
export function onlineStatuseApi(id, status) {
  return request.post(`online/status/${id}`, { status })
}
/**
 * @description 网红列表
 */
 export function onlineLstApi(id) {
  return request.get(`online/options`)
}
  /**
 * @description 推广链接 -- 列表
 */
export function onlineLinkListApi(data) {
  return request.get('online/link/lst', data)
}
/**
 * @description 推广链接 -- 新增表单
 */
export function onlineLinkCreateApi() {
  return request.get('online/link/create/form')
}
/**
 * @description 推广链接 -- 编辑表单
 */
export function onlineLinkUpdateApi(id) {
  return request.get(`online/link/update/form/${id}`)
}
/**
 * @description 推广链接 -- 删除
 */
export function onlineLinkDeleteApi(id) {
  return request.delete(`online/link/delete/${id}`)
}

  /**
 * @description 网红佣金记录 -- 列表
 */
   export function commissionListApi(data) {
    return request.get('online/commission/lst', data)
  }

  /**
  * @description 合作方绩效 -- 列表
  */
    export function commissionApi(data) {
     return request.get('online/commission', data)
   }
