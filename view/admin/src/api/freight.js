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
 * @description 物流公司 -- 列表
 */
export function expressListApi(data) {
  return request.get('store/express/lst', data)
}
/**
 * @description 物流公司 -- 新增表单
 */
export function expressCreateApi() {
  return request.get('store/express/create/form')
}
/**
 * @description 物流公司 -- 编辑表单
 */
export function expressUpdateApi(id) {
  return request.get(`store/express/update/form/${id}`)
}
/**
 * @description 物流公司 -- 删除
 */
export function expressDeleteApi(id) {
  return request.delete(`store/express/delete/${id}`)
}
/**
 * @description 物流公司 -- 修改开启状态
 */
export function expressStatuseApi(id, is_show) {
  return request.post(`store/express/status/${id}`, { is_show })
}
/**
 * @description 物流公司 -- 同步物流公司
 */
 export function syncExpressApi() {
    return request.get('store/express/sync')
  }

  /**
 * @description 物流金额 -- 列表
 */
export function moneyListApi(data) {
  return request.get('store/expressMoney/lst', data)
}
/**
 * @description 物流金额 -- 新增表单
 */
export function moneyCreateApi() {
  return request.get('store/expressMoney/create/form')
}
/**
 * @description 物流金额 -- 编辑表单
 */
export function moneyUpdateApi(id) {
  return request.get(`store/expressMoney/update/form/${id}`)
}
/**
 * @description 物流金额 -- 删除
 */
export function moneyMoneyDeleteApi(id) {
  return request.delete(`store/expressMoney/delete/${id}`)
}
/**
 * @description 物流公司列表
 */
 export function expressLstApi(id) {
  return request.get(`store/express/options`)
}
/**
 * @description 物流地区列表
 */
 export function mexicoLstApi(id) {
  return request.get(`store/express/mexicoLst`)
}
/**
 * @description 物流地区列表
 */
 export function importExpressApi(data) {
  return request.post(`store/expressMoney/importExpress`, data)
}

  /**
 * @description 仓库地址 -- 列表
 */
   export function warehouseListApi(data) {
    return request.get('store/warehouse/lst', data)
  }
  /**
   * @description 仓库地址 -- 新增表单
   */
  export function warehouseCreateApi() {
    return request.get('store/warehouse/create/form')
  }
  /**
   * @description 仓库地址 -- 编辑表单
   */
  export function warehouseUpdateApi(id) {
    return request.get(`store/warehouse/update/form/${id}`)
  }
  /**
   * @description 仓库地址 -- 删除
   */
  export function warehouseDeleteApi(id) {
    return request.delete(`store/warehouse/delete/${id}`)
  }