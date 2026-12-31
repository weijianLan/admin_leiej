<template>
  <div>
    <div ref="chart" :style="styles" />
  </div>
</template>

<script>
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2021 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------
import echarts from 'echarts'
export default {
  name: 'Index',
  props: {
    styles: {
      type: Object,
      default: null
    },
    optionData: {
      type: Object,
      default: null
    }
  },
  data() {
    return {
      myChart: null,
      resizeHandler: null
    }
  },
  watch: {
    optionData: {
      handler() {
        this.handleSetVisitChart()
      },
      deep: true // 对象内部属性的监听，关键。
    }
  },
  mounted: function() {
    this.resizeHandler = this.wsFunc.bind(this)
    window.addEventListener('resize', this.resizeHandler)
    this.handleSetVisitChart()
  },
  beforeDestroy() {
    if (this.resizeHandler) {
      window.removeEventListener('resize', this.resizeHandler)
    }
    if (!this.myChart) {
      return
    }
    this.myChart.dispose()
    this.myChart = null
  },
  methods: {
    wsFunc() {
      if (this.myChart) {
        this.myChart.resize()
      }
    },
    handleSetVisitChart() {
      this.$nextTick(() => {
        const chartElement = this.$refs.chart
        if (!chartElement) {
          return
        }
        if (!this.myChart) {
          this.myChart = echarts.init(chartElement)
        }
        this.myChart.setOption(this.optionData || {}, true)
      })
    }
  }
}
</script>

<style scoped>

</style>
