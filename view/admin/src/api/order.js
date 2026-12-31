
import request from './request'

/**
 * @description 订单 -- 列表
 */
export function orderListApi(data) {
  return request.get('order/lst', data)
}

export function cancelOrderApi(id, data) {
  return request.post(`order/cancel/${id}`, data)
}

/**
 * @description 订单 -- 退款单
 */
 export function refundOrder(id, data) {
  return request.post(`order/refund/status/${id}`, data)
}

/**
 * @description 订单 -- 表头
 */
export function chartApi() {
  return request.get('order/chart')
}

/**
 * @description 订单 -- 卡片
 */
export function cardListApi(data) {
    return request.get('order/title?lang=chinese', data)
}
/**
 * @description 订单 -- 编辑
 */
export function orderUpdateApi(id) {
  return request.get(`store/order/update/${id}/form`)
}
/**
 * @description 订单 -- 上传质检报告
 */
export function qualityUpload(id,data) {
  return request.post(`order/addQualityInfo/${id}`,data)
}
/**
 * @description 订单 -- 上传质检报告
 */
export function qualityUpdate(id,data) {
  return request.post(`order/updateQualityInfo/${id}`,data)
}
/**
 * @description 订单 -- 查看物流信息
 */
export function logisticsUpdate(id) {
  return request.get(`order/updatePostageForm/${id}/form`)
}
/**
 * @description 订单 -- 审核线下打款
 */
export function offlineUpdate(id,type) {
  return request.get(`order/offline/update/table/${id}/${type}`)
}

/**
 * @description 订单 -- 上传清关信息
 */
export function CustomsUpload(id) {
  return request.get(`order/clearanceForm/${id}/form`)
}

/**
 * @description 订单 -- 发货
 */
export function orderDeliveryApi(id) {
  return request.get(`store/order/delivery/${id}/form`)
}

/**
 * @description 订单 -- 详情
 */
export function orderDetailApi(id) {
  return request.get(`order/detail/${id}`)
}

/**
 * @description 退款订单 -- 列表
 */
export function refundorderListApi(data) {
  return request.get('order/refund/lst', data)
}

/**
 * @description 获取物流信息
 */
export function getExpress(id) {
  return request.get(`order/express/${id}`)
}
/**
 * @description 导出订单
 */
export function exportOrderApi(data) {
  return request.get(`order/excel`,  data )
}
/**
 * @description 导出文件列表
 */
export function exportFileLstApi(data) {
  return request.get(`excel/lst`, data)
}
/**
 * @description 下载
 */
export function downloadFileApi(id) {
  return request.get(`excel/download/${id}`)
}
/**
 * @description 核销订单 -- 表头
 */
export function takeChartApi() {
  return request.get('order/takechart')
}
/**
 * @description 核销订单 -- 列表
 */
export function takeOrderListApi(data) {
  return request.get('order/takelst', data)
}
/**
 * @description 核销订单 -- 卡片
 */
 export function takeCardListApi(data) {
    return request.get('order/take_title', data)
}
/**
 * @description 导出列表 -- 文件类型
 */
 export function excelFileType() {
    return request.get('excel/type')
}
/**
 * @description 批量发货导入
 */
 export function importDeliverApi(data) {
  return request.post(`order/deliver`, data)
}
