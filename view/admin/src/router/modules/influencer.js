// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2021 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------
import Layout from '@/layout'
import { roterPre } from '@/settings'
const influencerRouter =
  {
    path: `${roterPre}/influencer`,
    name: 'influencer',
    meta: {
      title: '达人管理'
    },
    alwaysShow: true,
    component: Layout,
    children: [
      {
        path: 'dashboard',
        name: 'InfluencerDashboard',
        meta: {
          title: '达人数据看板',
          noCache: true
        },
        component: () => import('@/views/influencer/dashboard/index.vue')
      },
      {
        path: 'influencer',
        name: 'InfluencerInfluencer',
        meta: {
          title: '达人',
          noCache: true
        },
        component: () => import('@/views/influencer/influencer/index')
      },
      {
        path: 'agreement',
        name: 'InfluencerAgreement',
        meta: {
          title: '入驻协议',
          noCache: true
        },
        component: () => import('@/views/influencer/agreement/index')
      },
      {
        path: 'link',
        name: 'influencerLink',
        meta: {
          title: '推广链接',
          noCache: true
        },
        component: () => import('@/views/influencer/link/index')
      },
      {
        path: 'commission',
        name: 'influencerCommission',
        meta: {
          title: '达人绩效',
          noCache: true
        },
        component: () => import('@/views/influencer/commission/index')
      },
      {
        path: 'transfer',
        name: 'influencerTransfer',
        meta: {
          title: '达人提现',
          noCache: true
        },
        component: () => import('@/views/influencer/transfer/index')
      },
      {
        path: 'sample',
        name: 'InfluencerSample',
        meta: {
          title: '寄样管理',
          noCache: true
        },
        component: () => import('@/views/influencer/sample/index.vue')
      }
    ]
  }

export default influencerRouter
