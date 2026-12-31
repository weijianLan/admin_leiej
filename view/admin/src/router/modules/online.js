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
const onlineRouter =
  {
    path: `${roterPre}/online`,
    name: 'online',
    meta: {
      title: '合作方管理'
    },
    alwaysShow: true,
    component: Layout,
    children: [
      {
        path: 'online',
        name: 'OnlineOnline',
        meta: {
          title: '合作方',
          noCache: true
        },
        component: () => import('@/views/online/online/index')
      },
      {
        path: 'link',
        name: 'OnlineLink',
        meta: {
          title: '推广链接',
          noCache: true
        },
        component: () => import('@/views/online/link/index')
      },
      {
        path: 'commission',
        name: 'OnlineCommission',
        meta: {
          title: '合作方绩效',
          noCache: true
        },
        component: () => import('@/views/online/commission/index')
      }
    ]
  }

export default onlineRouter
