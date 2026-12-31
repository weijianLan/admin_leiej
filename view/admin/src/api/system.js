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
 * @description 邮件模版 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateConfigEmailTemplateTable(id) {
  return request.get('config/emailTemplate/update/table/' + id)
}
/**
 * @description 邮件模版 -- 添加表单
 */
export function createConfigEmailTemplateTable() {
  return request.get('config/emailTemplate/create/table')
}
/**
 * @description 邮件模版 -- 提交
 */
export function createTmailTemplate(data) {
  return request.post(`config/emailTemplate/create`, data)
}
/**
 * @description 邮件模版 -- 修改
 */
export function updateTmailTemplate(id,data) {
  return request.post(`config/emailTemplate/update/${id}`, data)
}
/**
 * @description 邮件模版 -- 列表
 */
export function configEmailTemplateLst(page, limit) {
  return request.get('config/emailTemplate/lst', { page, limit })
}
/**
 * @description 邮件模版 -- 删除
 */
export function emailTemplateDelApi(id) {
  return request.delete(`config/emailTemplate/delete/${id}`)
}
/**
 * @description 邮件模版 -- 详情
 */
export function emailTemplateDetail(id) {
  return request.get(`config/emailTemplate/detail/${id}`)
}
/**
 * @description 邮件通知 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateConfigEmailNoticeTable(id) {
  return request.get('config/emailNotice/update/table/' + id)
}
/**
 * @description 邮件通知 -- 添加表单
 */
export function createConfigEmailNoticeTable() {
  return request.get('config/emailNotice/create/table')
}
/**
 * @description 邮件通知 -- 列表
 */
export function configEmailNoticeLst(page, limit) {
  return request.get('config/emailNotice/lst', { page, limit })
}
/**
 * @description 邮件通知 -- 删除
 */
export function emailNoticeDelApi(id) {
  return request.delete(`config/emailNotice/delete/${id}`)
}

/**
 * @description 推广模版 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateConfigProductExtendTable(id) {
  return request.get('config/productExtend/update/table/' + id)
}
/**
 * @description 推广模版 -- 添加表单
 */
export function createConfigProductExtendTable() {
  return request.get('config/productExtend/create/table')
}
/**
 * @description 推广模版 -- 提交
 */
export function createProductExtend(data) {
  return request.post(`config/productExtend/create`, data)
}
/**
 * @description 推广模版 -- 修改
 */
export function updateProductExtend(id,data) {
  return request.post(`config/productExtend/update/${id}`, data)
}
/**
 * @description 推广模版 -- 列表
 */
export function configProductExtendLst(page, limit) {
  return request.get('config/productExtend/lst', { page, limit })
}
/**
 * @description 推广模版 -- 删除
 */
export function productExtendDelApi(id) {
  return request.delete(`config/productExtend/delete/${id}`)
}
/**
 * @description 推广模版 -- 详情
 */
export function productExtendDetail(id) {
  return request.get(`config/productExtend/detail/${id}`)
}

/**
 * @description 配置单位 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateConfigUnitsTable(id) {
  return request.get('config/units/update/table/' + id)
}
/**
 * @description 配置单位 -- 添加表单
 */
export function createConfigUnitsTable() {
  return request.get('config/units/create/table')
}
/**
 * @description 配置单位 -- 列表
 */
export function configUnitsLst(page, limit) {
  return request.get('config/units/lst', { page, limit })
}
/**
 * @description 配置单位 -- 删除
 */
export function unitsDelApi(id) {
  return request.delete(`config/units/delete/${id}`)
}



/**
 * @description 配置分类 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateConfigClassifyTable(id) {
  return request.get('config/classify/update/table/' + id)
}
/**
 * @description 配置分类 -- 添加表单
 */
export function createConfigClassifyTable() {
  return request.get('config/classify/create/table')
}
/**
 * @description 配置分类 -- 列表
 */
export function configClassifyLst(page, limit) {
  return request.get('config/classify/lst', { page, limit })
}
/**
 * @description 配置分类 -- 修改状态
 */
export function changeConfigClassifyStatus(id, status) {
  return request.post('config/classify/status/' + id, { status })
}

/**
 * @description 配置分类 -- 删除
 */
export function classifyDelApi(id) {
  return request.delete(`config/classify/delete/${id}`)
}

/**
 * @description 配置 -- 删除
 */
export function settingDelApi(id) {
  return request.delete(`config/setting/delete/${id}`)
}
export function updateConfigSettingTable(id) {
  return request.get('config/setting/update/table/' + id)
}

export function createConfigSettingTable() {
  return request.get('config/setting/create/table')
}

export function configSettingLst(data) {
  return request.get('config/setting/lst', data)
}

export function changeConfigSettingStatus(id, status) {
  return request.post('config/setting/status/' + id, { status })
}

export function groupLst(page, limit) {
  return request.get('group/lst', { page, limit })
}

export function createGroupTable() {
  return request.get('group/create/table')
}

export function updateGroupTable(id) {
  return request.get('group/update/table/' + id)
}
/**
 * @description 数据列表 -- 表格表头
 * @param {Object} param params {Object} 传值参数
 */
export function groupDetail(id) {
  return request.get('group/detail/' + id)
}
/**
 * @description 数据列表 -- 列表
 * @param {Object} param params {Object} 传值参数
 */
export function groupDataLst(groupId, page, limit) {
  return request.get('group/data/lst/' + groupId, { page, limit })
}
/**
 * @description 数据列表 -- 新增表单
 * @param {Object} param params {Object} 传值参数
 */
export function createGroupData(groupId) {
  return request.get('group/data/create/table/' + groupId)
}
/**
 * @description 数据列表 -- 编辑表单
 * @param {Object} param params {Object} 传值参数
 */
export function updateGroupData(groupId, id) {
  return request.get(`group/data/update/table/${groupId}/${id}`)
}
/**
 * @description 数据列表 -- 修改状态
 */
export function statusGroupData(id, data) {
  return request.post(`group/data/status/${id}`, data)
}
/**
 * @description 数据列表 -- 删除
 * @param {Object} param params {Object} 传值参数
 */
export function deleteGroupData(id) {
  return request.delete('group/data/delete/' + id)
}
/**
 * @description 菜单管理 -- 列表
 */
export function menuListApi(data) {
  return request.get('system/menu/lst', data)
}
/**
 * @description 菜单管理 -- 新增表单
 */
export function menuCreateApi() {
  return request.get('system/menu/create/form')
}
/**
 * @description 菜单管理 -- 编辑表单
 */
export function menuUpdateApi(id) {
  return request.get(`system/menu/update/form/${id}`)
}
/**
 * @description 菜单管理 -- 删除
 */
export function menuDeleteApi(id) {
  return request.delete(`system/menu/delete/${id}`)
}
/**
 * @description 附件分类 -- 所有分类
 */
export function formatLstApi() {
  return request.get(`system/attachment/category/formatLst`)
}
/**
 * @description 附件分类 -- 添加分类
 */
export function attachmentCreateApi() {
  return request.get(`system/attachment/category/create/form`)
}
/**
 * @description 附件分类 -- 编辑分类
 */
export function attachmentUpdateApi(id) {
  return request.get(`system/attachment/category/update/form/${id}`)
}
/**
 * @description 附件分类 -- 编辑名称
 */
export function picNameUpdateApi(id) {
  return request.get(`system/attachment/update/${id}/form`)
}
/**
 * @description 附件分类 -- 编辑名称升级
 */
export function picNameEditApi(id, data) {
  return request.post(`system/attachment/update/${id}.html`, data)
}
/**
 * @description 附件分类 -- 删除分类
 */
export function attachmentDeleteApi(id) {
  return request.delete(`system/attachment/category/delete/${id}`)
}
/**
 * @description 图片列表
 */
export function attachmentListApi(data) {
  return request.get(`system/attachment/lst`, data)
}
/**
 * @description 图片列表 -- 删除
 */
export function picDeleteApi(id) {
  return request.delete(`system/attachment/delete`, id)
}
/**
 * @description 图片列表 -- 修改附件分类
 */
export function categoryApi(ids, attachment_category_id) {
  return request.post(`system/attachment/category`, { ids, attachment_category_id })
}
/**
 * @description 公告列表 -- 创建
 */
export function createNotice(data) {
  return request.post(`notice/create`, data)
}
/**
 * @description 公告列表 -- 列表
 */
export function stationNewsList(data) {
  return request.get(`notice/lst`, data)
}
