import request from './request'

export function getKeyMetrics(params) {
  return request.get('statistics/key_metrics', params)
}

export function getTrendData(params, config = {}) {
  return request.get('statistics/trend_data', params)
}
