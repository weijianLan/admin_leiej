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
console.log(roterPre);
const inquiryRouter =
{
  path: `${roterPre}/inquiry`,
  name: 'inquiry',
  meta: {
    icon: 'dashboard',
    title: '询盘专区'
  },
  alwaysShow: true,
  component: Layout,
  children: [
    {
      path: 'list',
      name: 'inquiryArea',
      meta: {
        title: '询盘专区',
        noCache: true
      },
      component: () => import('@/views/inquiry/inquiryArea')
    },
    {
      path: 'inquiryReplay',
      name: 'inquiryReplay',
      meta: {
        title: '我的询盘',
        noCache: true
      },
      component: () => import('@/views/inquiry/inquiryArea/inquiryReplay')
    }
    
  ]
}

export default inquiryRouter
