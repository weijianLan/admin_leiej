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
 * @description 询盘专区 -- 询盘列表
 */
export function inquiryLstApi(data) {
  return request.get(`merchant/inquiry/lst`,data)
}
/**
 * @description 询盘专区 -- 删除询盘
 */
export function inquiryDeleteApi(id) {
  return request.delete(`merchant/inquiry/del/${id}`)
}
/**
 * @description 询盘专区 -- 回复询盘
 */
export function inquiryReplayApi(id) {
  return request.get(`merchant/inquiry/update/${id}/form`)
}
/**
 * @description 询盘专区 -- 回复询盘列表
 */
export function inquiryReplayLstApi(id, data) {
  return request.get(`merchant/inquiry/reply/${id}`, data)
}
