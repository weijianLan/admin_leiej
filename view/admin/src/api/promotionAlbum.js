import request from './request'

export function promotionAlbumListApi(params) {
  return request.get('store/promotion_album/lst', params)
}

export function promotionAlbumCreateApi(data) {
  return request.post('store/promotion_album/create', data)
}

export function promotionAlbumUpdateApi(id, data) {
  return request.post(`store/promotion_album/update/${id}`, data)
}

export function promotionAlbumDeleteApi(id) {
  return request.delete(`store/promotion_album/delete/${id}`)
}

export function promotionAlbumProductsApi(id) {
  return request.get(`store/promotion_album/${id}/products`)
}

export function promotionAlbumSaveProductsApi(id, data) {
  return request.post(`store/promotion_album/${id}/products`, data)
}

export function promotionAlbumProductSearchApi(params) {
  return request.get('store/promotion_album/product_search', params)
}
