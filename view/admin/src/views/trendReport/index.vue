<template>
  <div class="trend-report">
    <!-- 筛选栏 -->
    <el-card class="filter-card" shadow="never">
      <el-row :gutter="20">
        <el-col :span="4">
          <el-select v-model="timeType" placeholder="时间类型" size="small" @change="handleTimeTypeChange">
            <el-option label="今天" value="today" />
            <el-option label="昨天" value="yesterday" />
            <el-option label="近7天" value="last7days" />
            <el-option label="上周" value="lastWeek" />
            <el-option label="近30天" value="last30days" />
            <el-option label="上月" value="lastMonth" />
            <el-option label="年" value="year" />
            <el-option label="自定义" value="custom" />
          </el-select>
        </el-col>

        <el-col :span="10">
          <el-date-picker
            v-if="datePickerType === 'date'"
            v-model="singleDate"
            type="date"
            placeholder="选择日期"
            format="yyyy年MM月dd日"
            value-format="yyyy-MM-dd"
            size="small"
            @change="handleDateChange"
          />
          <el-date-picker
            v-else-if="datePickerType === 'month'"
            v-model="singleMonth"
            type="month"
            placeholder="选择月份"
            format="yyyy年MM"
            value-format="yyyy-MM"
            size="small"
            @change="handleMonthChange"
          />
          <el-date-picker
            v-else-if="datePickerType === 'year'"
            v-model="singleYear"
            type="year"
            placeholder="选择年份"
            format="yyyy年"
            value-format="yyyy"
            size="small"
            @change="handleYearChange"
          />
          <el-date-picker
            v-else
            v-model="dateRange"
            type="daterange"
            :picker-options="pickerOptions"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            align="right"
            format="yyyy年MM月dd日"
            value-format="yyyy-MM-dd"
            size="small"
            :clearable="false"
            @change="handleDateRangeChange"
          />
        </el-col>

        <el-col :span="4" style="display: flex; align-items: center;">
          <span style="margin-right: 8px;">分组依据</span>
          <el-select v-model="groupBy" placeholder="请选择" size="small" clearable @change="fetchTrendData" style="flex: 1;" :disabled="groupByDisabled">
            <el-option label="小时" value="hour" :disabled="!groupByOptions.includes('hour')" />
            <el-option label="天" value="day" :disabled="!groupByOptions.includes('day')" />
            <el-option label="周" value="week" :disabled="!groupByOptions.includes('week')" />
            <el-option label="月" value="month" :disabled="!groupByOptions.includes('month')" />
            <el-option label="年" value="year" :disabled="!groupByOptions.includes('year')" />
          </el-select>
        </el-col>

        <el-col :span="2">
          <el-button type="primary" size="small" @click="fetchTrendData">查询</el-button>
        </el-col>

        <el-col :span="2">
          <el-button size="small" icon="el-icon-menu" @click="showMetricsDrawer = true">指标筛选</el-button>
        </el-col>
      </el-row>
    </el-card>

    <!-- 关键指标卡    无意义代码-->
    <el-card class="metrics-card" shadow="never" v-loading="trendLoading">
      <el-row :gutter="20">
        <el-col :span="6" v-for="item in metricCards" :key="item.key">
          <div class="metric-item">
            <div class="metric-title">{{ item.title }}</div>
            <div class="metric-value">{{ item.value }}</div>
          </div>
        </el-col>
      </el-row>
    </el-card>

    <!-- 趋势对比表格 -->
    <el-card class="table-card" shadow="never" v-loading="trendLoading">
      <div class="table-header">
        <span class="title">趋势对比报表</span>
        <el-tag type="info" size="small">当前周期：{{ currentPeriodLabel }}</el-tag>
        <el-tag v-if="comparePeriodLabel && groupBy" type="warning" size="small">对比周期：{{ comparePeriodLabel }}</el-tag>
      </div>
      <el-table :data="mergedTableData" border stripe style="width: 100%">
        <el-table-column label="日期" width="260" fixed="left">
          <template slot-scope="scope">
            <div class="date-compare">
              <div>{{ scope.row.currentDate }}</div>
              <div class="compare-date" v-if="scope.row.compareDate && groupBy">{{ scope.row.compareDate }}</div>
            </div>
          </template>
        </el-table-column>
        <el-table-column v-for="col in visibleColumns" :key="col.prop" :label="col.label" align="center" min-width="120">
          <template slot-scope="scope">
            <div class="cell-compare">
              <div class="current-value">{{ scope.row.current[col.prop] }}</div>
              <div class="compare-value" v-if="groupBy">{{ scope.row.compare[col.prop] }}</div>
            </div>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 指标筛选抽屉 -->
    <el-drawer title="选择要显示的指标" :visible.sync="showMetricsDrawer" direction="rtl" size="300px">
      <div class="metrics-selector">
        <el-checkbox-group v-model="selectedMetrics">
          <div v-for="item in allMetrics" :key="item.key" class="checkbox-item">
            <el-checkbox :label="item.key">{{ item.label }}</el-checkbox>
          </div>
        </el-checkbox-group>
        <div style="margin-top: 20px;">
          <el-button type="primary" @click="applyMetricsSelection">应用</el-button>
          <el-button @click="resetMetricsSelection">重置</el-button>
        </div>
      </div>
    </el-drawer>
  </div>
</template>

<script>
import { getTrendData } from '@/api/statistics'

export default {
  name: 'TrendReport',
  data() {
    return {
      timeType: 'last7days',
      dateRange: [],
      singleDate: '',
      singleMonth: '',
      singleYear: '',
      datePickerType: 'daterange',
      groupBy: '',
      groupByDisabled: false,
      groupByOptions: ['hour', 'day', 'week', 'month', 'year'],
      pickerOptions: {
        shortcuts: [
          { text: '过去7天', onClick(picker) { const end = new Date(); const start = new Date(end); start.setDate(end.getDate() - 6); picker.$emit('pick', [start, end]) } },
          { text: '过去30天', onClick(picker) { const end = new Date(); const start = new Date(end); start.setDate(end.getDate() - 29); picker.$emit('pick', [start, end]) } },
          { text: '本月', onClick(picker) { const end = new Date(); const start = new Date(); start.setDate(1); picker.$emit('pick', [start, end]) } }
        ]
      },
      trendLoading: false,
      metricCards: [
        { key: 'unique_visitor', title: '独立访客', value: 0 },
        { key: 'avg_stay_formatted', title: '平均访问时长', value: '00:00:00' },
        { key: 'add_cart_conversion', title: '加购转换率(%)', value: 0 },
        { key: 'checkout_loss_rate', title: '结账流失率(%)', value: 0 },
        { key: 'visitor_conversion', title: '访客转化率(%)', value: 0 },
        { key: 'total_paid_orders', title: '支付订单数', value: 0 }
      ],
      currentPeriodLabel: '',
      comparePeriodLabel: '',
      mergedTableData: [],
      rawCurrentData: [],
      rawCompareData: [],
      currentSummary: {},
      compareSummary: {},
      fetchingTrend: false,
      trendAbortController: null,
      showMetricsDrawer: false,
      allMetrics: [
        { key: 'visitors', label: '新注册用户' },
        { key: 'unpaid_orders', label: '订单(未支付)' },
        { key: 'paid_orders', label: '订单(已支付)' },
        { key: 'page_per_visit', label: '访问页面数' },
        { key: 'add_cart_people', label: '加购(人)' },
        { key: 'add_carts', label: '加购(次数)' },
        { key: 'add_cart_rate', label: '加购率' },
        { key: 'checkout_page_people', label: '到达结账页(人)' },
        { key: 'checkout_page_visits', label: '到达结账页(次数)' },
        { key: 'checkout_page_rate', label: '到达结账页面率' },
        { key: 'completed_checkout_people', label: '完成结账(人)' },
        { key: 'completed_checkout_count', label: '完成结账(次数)' },
        { key: 'completed_checkout_rate', label: '完成结账率' },
        { key: 'avg_stay_duration', label: '平均访问持续时间' },
        { key: 'unique_visitors', label: '独立访客' },
        { key: 'page_views', label: '访问次数' }
      ],
      selectedMetrics: [],
      visibleColumns: []
    }
  },
  watch: {
    timeType() { this.updateDatePickerAndFetch() },
    groupBy() { this.fetchTrendData() }
  },
  mounted() {
    this.initTimeType()
    this.loadMetricsSelection()
    this.updateDatePickerAndFetch()
  },
  beforeDestroy() {
    if (this.trendAbortController) this.trendAbortController.abort()
  },
  methods: {
    initTimeType() {
      this.timeType = 'last7days'
    },
    formatDate(date) {
      const y = date.getFullYear()
      const m = String(date.getMonth() + 1).padStart(2, '0')
      const d = String(date.getDate()).padStart(2, '0')
      return `${y}-${m}-${d}`
    },
    formatYearMonth(date) {
      return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
    },
    formatDuration(seconds) {
      if (!seconds && seconds !== 0) return '00:00:00'
      const hours = Math.floor(seconds / 3600)
      const minutes = Math.floor((seconds % 3600) / 60)
      const secs = seconds % 60
      return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
    },
    mxToChinaDate(mxDate, isStart) {
      const d = new Date(mxDate)
      if (isStart) {
        d.setHours(14, 0, 0, 0)
      } else {
        d.setDate(d.getDate() + 1)
        d.setHours(13, 59, 59, 999)
      }
      const y = d.getFullYear()
      const m = String(d.getMonth() + 1).padStart(2, '0')
      const day = String(d.getDate()).padStart(2, '0')
      const h = String(d.getHours()).padStart(2, '0')
      const min = String(d.getMinutes()).padStart(2, '0')
      const sec = String(d.getSeconds()).padStart(2, '0')
      return `${y}-${m}-${day} ${h}:${min}:${sec}`
    },
    getCurrentMxRange() {
      if (this.datePickerType === 'date') {
        return { start: this.singleDate, end: this.singleDate }
      } else if (this.datePickerType === 'month') {
        const [year, month] = this.singleMonth.split('-')
        const start = `${year}-${month}-01`
        const lastDay = new Date(parseInt(year), parseInt(month), 0).getDate()
        const end = `${year}-${month}-${lastDay}`
        return { start, end }
      } else if (this.datePickerType === 'year') {
        const year = this.singleYear
        return { start: `${year}-01-01`, end: `${year}-12-31` }
      } else {
        const [start, end] = this.dateRange
        return { start, end }
      }
    },
    isFullMonth(startDate, endDate) {
      const start = new Date(startDate)
      const end = new Date(endDate)
      return start.getDate() === 1 && end.getDate() === new Date(end.getFullYear(), end.getMonth() + 1, 0).getDate()
    },
    getCompareMxRange(mxStart, mxEnd) {
      const isFullYear = (mxStart.endsWith('-01-01') && mxEnd.endsWith('-12-31'))
      if (isFullYear) {
        const year = parseInt(mxStart.slice(0, 4))
        const prevYear = year - 1
        return {
          start: `${prevYear}-01-01`,
          end: `${prevYear}-12-31`
        }
      }
      const isMonthContext = (this.timeType === 'month' || this.timeType === 'lastMonth' || this.datePickerType === 'month')
      if (this.isFullMonth(mxStart, mxEnd) && isMonthContext) {
        const start = new Date(mxStart)
        const prevStart = new Date(start.getFullYear(), start.getMonth() - 1, 1)
        const prevEnd = new Date(start.getFullYear(), start.getMonth(), 0)
        return {
          start: this.formatDate(prevStart),
          end: this.formatDate(prevEnd)
        }
      }
      const days = Math.ceil((new Date(mxEnd) - new Date(mxStart)) / (1000 * 3600 * 24)) + 1
      const compareStart = new Date(new Date(mxStart).getTime() - days * 24 * 3600 * 1000)
      const compareEnd = new Date(new Date(mxEnd).getTime() - days * 24 * 3600 * 1000)
      return {
        start: this.formatDate(compareStart),
        end: this.formatDate(compareEnd)
      }
    },
    generateDateRange(startDate, endDate) {
      const result = []
      let current = new Date(startDate)
      const end = new Date(endDate)
      while (current <= end) {
        result.push(this.formatDate(current))
        current.setDate(current.getDate() + 1)
      }
      return result
    },
    generateHourRange(startMxDate, endMxDate) {
      const result = []
      let current = new Date(startMxDate)
      const end = new Date(endMxDate)
      while (current <= end) {
        for (let i = 0; i < 24; i++) {
          result.push(`${this.formatDate(current)} ${String(i).padStart(2, '0')}:00:00`)
        }
        current.setDate(current.getDate() + 1)
      }
      return result
    },
    generateFullMonthList(year) {
      const months = []
      for (let i = 1; i <= 12; i++) {
        months.push(`${year}-${String(i).padStart(2, '0')}`)
      }
      return months
    },
    generateFullWeekList(year) {
      const weeks = []
      let weekNum = 1
      while (true) {
        const date = this.getDateOfISOWeek(year, weekNum)
        if (date.getFullYear() > year) break
        weeks.push(`${year}-${String(weekNum).padStart(2, '0')}`)
        weekNum++
        if (weekNum > 53) break
      }
      return weeks
    },
    getISOWeekNumber(date) {
      const d = new Date(date)
      const dayNum = d.getDay() || 7
      d.setDate(d.getDate() + 4 - dayNum)
      const yearStart = new Date(d.getFullYear(), 0, 1)
      return Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
    },
    getDateOfISOWeek(year, week) {
      const simple = new Date(year, 0, 1)
      const dayOfWeek = simple.getDay() || 7
      const daysToFirstMonday = (dayOfWeek === 1 ? 0 : 8 - dayOfWeek)
      const firstMonday = new Date(year, 0, 1 + daysToFirstMonday)
      const targetMonday = new Date(firstMonday)
      targetMonday.setDate(firstMonday.getDate() + (week - 1) * 7)
      return targetMonday
    },
    getWeekRange(yearWeek) {
      if (!yearWeek) return ''
      const parts = yearWeek.split('-')
      if (parts.length !== 2) return yearWeek
      const year = parseInt(parts[0])
      const week = parseInt(parts[1])
      const targetMonday = this.getDateOfISOWeek(year, week)
      const targetSunday = new Date(targetMonday)
      targetSunday.setDate(targetMonday.getDate() + 6)
      const formatYMD = (date) => {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
      }
      return `${formatYMD(targetMonday)} 至 ${formatYMD(targetSunday)}`
    },
    updateDatePickerAndFetch() {
      const now = new Date()
      const today = this.formatDate(now)
      const yesterday = this.formatDate(new Date(now.getTime() - 24 * 3600 * 1000))
      switch (this.timeType) {
        case 'today':
          this.datePickerType = 'date'
          this.singleDate = today
          break
        case 'yesterday':
          this.datePickerType = 'date'
          this.singleDate = yesterday
          break
        case 'last7days':
          this.datePickerType = 'daterange'
          const end7 = new Date()
          const start7 = new Date(end7)
          start7.setDate(end7.getDate() - 6)
          this.dateRange = [this.formatDate(start7), this.formatDate(end7)]
          break
        case 'lastWeek':
          this.datePickerType = 'daterange'
          const nowWeek = new Date()
          const dayOfWeek = nowWeek.getDay()
          const diffToLastMonday = (dayOfWeek === 0 ? 6 : dayOfWeek - 1) + 7
          const lastMonday = new Date(nowWeek)
          lastMonday.setDate(nowWeek.getDate() - diffToLastMonday)
          const lastSunday = new Date(lastMonday)
          lastSunday.setDate(lastMonday.getDate() + 6)
          this.dateRange = [this.formatDate(lastMonday), this.formatDate(lastSunday)]
          break
        case 'last30days':
          this.datePickerType = 'daterange'
          const end30 = new Date()
          const start30 = new Date(end30)
          start30.setDate(end30.getDate() - 29)
          this.dateRange = [this.formatDate(start30), this.formatDate(end30)]
          break
        case 'lastMonth':
          this.datePickerType = 'month'
          const lastMonthDate = new Date(now.getFullYear(), now.getMonth() - 1, 1)
          this.singleMonth = this.formatYearMonth(lastMonthDate)
          break
        case 'year':
          this.datePickerType = 'year'
          this.singleYear = now.getFullYear().toString()
          break
        case 'custom':
          this.datePickerType = 'daterange'
          if (!this.dateRange.length) {
            const end = new Date()
            const start = new Date(end)
            start.setDate(end.getDate() - 6)
            this.dateRange = [this.formatDate(start), this.formatDate(end)]
          }
          break
      }
      this.updateGroupByOptions()
      this.fetchTrendData()
    },
    updateGroupByOptions() {
      if (this.timeType === 'today' || this.timeType === 'yesterday') {
        this.groupByOptions = ['hour', 'day']
        if (this.groupBy && !this.groupByOptions.includes(this.groupBy)) this.groupBy = ''
      } else if (this.timeType === 'year') {
        this.groupByOptions = ['day', 'week', 'month', 'year']
        if (this.groupBy && !this.groupByOptions.includes(this.groupBy)) this.groupBy = ''
      } else {
        this.groupByOptions = ['day', 'week', 'month']
        if (this.groupBy === 'hour' || this.groupBy === 'year') this.groupBy = ''
      }
    },
    handleTimeTypeChange() {
      this.updateDatePickerAndFetch()
    },
    handleDateChange() {
      this.fetchTrendData()
    },
    handleMonthChange() {
      this.fetchTrendData()
    },
    handleYearChange() {
      this.fetchTrendData()
    },
    handleDateRangeChange() {
      if (this.timeType === 'custom') {
        this.fetchTrendData()
      }
    },
    fetchTrendData() {
      if (this.fetchingTrend) return
      this.fetchingTrend = true
      this.trendLoading = true
      if (this.trendAbortController) this.trendAbortController.abort()
      this.trendAbortController = new AbortController()
      const signal = this.trendAbortController.signal

      const mxCurrent = this.getCurrentMxRange()
      const currentMxStart = mxCurrent.start
      const currentMxEnd = mxCurrent.end

      const chinaStart = this.mxToChinaDate(currentMxStart, true)
      const chinaEnd = this.mxToChinaDate(currentMxEnd, false)

      const mxCompare = this.getCompareMxRange(currentMxStart, currentMxEnd)
      const compareMxStart = mxCompare.start
      const compareMxEnd = mxCompare.end
      const chinaCompareStart = this.mxToChinaDate(compareMxStart, true)
      const chinaCompareEnd = this.mxToChinaDate(compareMxEnd, false)

      this.comparePeriodStart = compareMxStart
      this.comparePeriodEnd = compareMxEnd
      this.currentPeriodLabel = `${currentMxStart} 至 ${currentMxEnd}`
      this.comparePeriodLabel = `${compareMxStart} 至 ${compareMxEnd}`

      const params = {
        time_type: 'custom',
        start_date: chinaStart,
        end_date: chinaEnd,
        group_by: this.groupBy || '',
        compare_start: chinaCompareStart,
        compare_end: chinaCompareEnd
      }

      getTrendData(params, { signal })
        .then(res => {
          if (res.status === 200) {
            const current = res.data.current_period || { data: [], summary: {} }
            const compare = res.data.compare_period || { data: [], summary: {} }
            this.currentPeriodLabel = current.label
            this.comparePeriodLabel = compare ? compare.label : ''
            this.rawCurrentData = current.data || []
            this.rawCompareData = compare ? (compare.data || []) : []
            this.currentSummary = current.summary || {}
            this.compareSummary = compare ? (compare.summary || {}) : {}

            this.mergePeriodData()
            this.updateMetricsFromSummary(this.currentSummary)
          } else {
            this.$message.error(res.message || '获取趋势数据失败')
          }
        })
        .catch(err => {
          if (err.name !== 'AbortError') {
            console.error('获取趋势数据失败', err)
            this.$message.error('获取趋势数据失败')
          }
        })
        .finally(() => {
          this.fetchingTrend = false
          this.trendLoading = false
          this.trendAbortController = null
        })
    },
    mergePeriodData() {
      const { start: startDate, end: endDate } = this.getCurrentMxRange()
      const currentRangeLabel = `${startDate} 至 ${endDate}`
      const compareRangeLabel = this.comparePeriodStart && this.comparePeriodEnd ? `${this.comparePeriodStart} 至 ${this.comparePeriodEnd}` : this.comparePeriodLabel

      const summaryRow = {
        currentDate: currentRangeLabel,
        compareDate: this.groupBy ? compareRangeLabel : '',
        current: this.formatRowDataForSummary(this.currentSummary),
        compare: this.formatRowDataForSummary(this.compareSummary)
      }

      const currentMap = new Map()
      this.rawCurrentData.forEach(item => { currentMap.set(item.date, item) })
      const compareMap = new Map()
      this.rawCompareData.forEach(item => { compareMap.set(item.date, item) })

      let currentFullList = []
      let compareFullList = []
      const isYear = this.timeType === 'year'
      const isMonth = this.timeType === 'month' || this.datePickerType === 'month' || this.timeType === 'lastMonth'

      if (this.groupBy === 'hour') {
        currentFullList = this.generateHourRange(startDate, endDate)
        if (this.comparePeriodStart && this.comparePeriodEnd) {
          compareFullList = this.generateHourRange(this.comparePeriodStart, this.comparePeriodEnd)
        }
      } else if (this.groupBy === 'day' || this.groupBy === '') {
        if (isYear) {
          const year = parseInt(startDate)
          currentFullList = this.generateDateRange(`${year}-01-01`, `${year}-12-31`)
          if (this.comparePeriodStart) {
            const compareYear = parseInt(this.comparePeriodStart)
            compareFullList = this.generateDateRange(`${compareYear}-01-01`, `${compareYear}-12-31`)
          }
        } else if (isMonth) {
          currentFullList = this.generateDateRange(startDate, endDate)
          if (this.comparePeriodStart && this.comparePeriodEnd) {
            compareFullList = this.generateDateRange(this.comparePeriodStart, this.comparePeriodEnd)
          }
        } else {
          currentFullList = this.generateDateRange(startDate, endDate)
          if (this.comparePeriodStart && this.comparePeriodEnd) {
            compareFullList = this.generateDateRange(this.comparePeriodStart, this.comparePeriodEnd)
          }
        }
      } else if (this.groupBy === 'week') {
        if (isYear) {
          const year = parseInt(startDate)
          currentFullList = this.generateFullWeekList(year)
          if (this.comparePeriodStart) {
            const compareYear = parseInt(this.comparePeriodStart)
            compareFullList = this.generateFullWeekList(compareYear)
          }
        } else {
          currentFullList = this.rawCurrentData.map(item => item.date)
          compareFullList = this.rawCompareData.map(item => item.date)
        }
      } else if (this.groupBy === 'month') {
        if (isYear) {
          const year = parseInt(startDate)
          currentFullList = this.generateFullMonthList(year)
          if (this.comparePeriodStart) {
            const compareYear = parseInt(this.comparePeriodStart)
            compareFullList = this.generateFullMonthList(compareYear)
          }
        } else {
          currentFullList = this.rawCurrentData.map(item => item.date)
          compareFullList = this.rawCompareData.map(item => item.date)
        }
      } else {
        currentFullList = this.rawCurrentData.map(item => item.date)
        compareFullList = this.rawCompareData.map(item => item.date)
      }

      const dailyRows = []
      const maxLen = Math.max(currentFullList.length, compareFullList.length)
      for (let i = 0; i < maxLen; i++) {
        const curLabel = currentFullList[i] || ''
        const comLabel = compareFullList[i] || ''
        const curData = currentMap.get(curLabel) || null
        const comData = compareMap.get(comLabel) || null
        let currentDisplay = curLabel
        let compareDisplay = comLabel
        if (this.groupBy === 'hour') {
          currentDisplay = curLabel.split(' ')[1] ? curLabel.split(' ')[1].substring(0, 5) : ''
          compareDisplay = comLabel.split(' ')[1] ? comLabel.split(' ')[1].substring(0, 5) : ''
        } else if (this.groupBy === 'week') {
          currentDisplay = curLabel ? this.getWeekRange(curLabel) : ''
          compareDisplay = comLabel ? this.getWeekRange(comLabel) : ''
        } else if (this.groupBy === 'month') {
          currentDisplay = curLabel ? curLabel.replace('-', '年') + '月' : ''
          compareDisplay = comLabel ? comLabel.replace('-', '年') + '月' : ''
        } else if (this.groupBy === 'year') {
          currentDisplay = curLabel ? curLabel + '年' : ''
          compareDisplay = comLabel ? comLabel + '年' : ''
        }
        dailyRows.push({
          currentDate: currentDisplay,
          compareDate: this.groupBy ? compareDisplay : '',
          current: curData ? this.formatRowData(curData) : this.emptyRowData(),
          compare: this.groupBy ? (comData ? this.formatRowData(comData) : this.emptyRowData()) : this.emptyRowData()
        })
      }

      this.mergedTableData = [summaryRow, ...dailyRows]
      this.applyMetricsSelection()
    },
    updateMetricsFromSummary(summary) {
      const uniqueVisitors = summary.unique_visitors || 0
      const paidUsers = summary.paid_users || 0          // 完成结账人数
      const paidOrders = summary.paid_orders || 0
      const addCarts = summary.total_add_carts || 0
      const checkoutPageVisits = summary.checkout_page_visits || 0

      let addCartConversion = 0
      if (addCarts > 0) addCartConversion = (paidOrders / addCarts) * 100
      let completedRate = 0
      if (checkoutPageVisits > 0) completedRate = (paidOrders / checkoutPageVisits) * 100
      const checkoutLossRate = 100 - completedRate
      // 访客转化率 = 完成结账人数 / 独立访客 * 100
      let visitorConversion = 0
      if (uniqueVisitors > 0) visitorConversion = (paidUsers / uniqueVisitors) * 100

      this.metricCards = [
        { key: 'unique_visitor', title: '独立访客', value: uniqueVisitors },
        { key: 'avg_stay_formatted', title: '平均访问时长', value: this.formatDuration(summary.avg_stay_seconds || 0) },
        { key: 'add_cart_conversion', title: '加购转换率(%)', value: addCartConversion.toFixed(2) },
        { key: 'checkout_loss_rate', title: '结账流失率(%)', value: checkoutLossRate.toFixed(2) },
        { key: 'visitor_conversion', title: '访客转化率(%)', value: visitorConversion.toFixed(2) },
        { key: 'total_paid_orders', title: '支付订单数', value: paidOrders }
      ]
    },
    formatRowDataForSummary(summary) {
      console.log(summary);
      return {
        visitors: summary.new_customers || 0,
        unpaid_orders: summary.unpaid_orders || 0,
        paid_orders: summary.paid_orders || 0,
        page_per_visit: summary.totalPageViews || 0,
        add_cart_people: summary.add_cart_users || 0,
        add_carts: summary.total_add_carts || 0,
        add_cart_rate: (summary.unique_visitors && summary.add_cart_users) ? ((summary.add_cart_users / summary.unique_visitors) * 100).toFixed(2) + '%' : '0%',
        checkout_page_people: summary.checkout_page_users || 0,
        checkout_page_visits: summary.checkout_page_visits || 0,
        checkout_page_rate: (summary.unique_visitors && summary.checkout_page_users) ? ((summary.checkout_page_users / summary.unique_visitors) * 100).toFixed(2) + '%' : '0%',
        completed_checkout_people: summary.paid_users || 0,
        completed_checkout_count: summary.paid_orders || 0,
        completed_checkout_rate: (summary.checkout_page_users && summary.paid_orders) ? ((summary.paid_orders / summary.checkout_page_users) * 100).toFixed(2) + '%' : '0%',
        avg_stay_duration: this.formatDuration(summary.avg_stay_seconds || 0),
        unique_visitors: summary.unique_visitors || 0,
        page_views: summary.page_views || 0
      }
    },
    formatRowData(item) {
      return {
        visitors: item.visitors || 0,
        unpaid_orders: item.unpaid_orders || 0,
        paid_orders: item.paid_orders || 0,
        page_per_visit: item.page_per_visit || 0,
        add_cart_people: item.add_cart_people || 0,
        add_carts: item.add_carts || 0,
        add_cart_rate: (item.add_cart_rate || 0) + '%',
        checkout_page_people: item.checkout_page_people || 0,
        checkout_page_visits: item.checkout_page_visits || 0,
        checkout_page_rate: (item.checkout_page_rate || 0) + '%',
        completed_checkout_people: item.completed_checkout_people || 0,
        completed_checkout_count: item.completed_checkout_count || 0,
        completed_checkout_rate: (item.completed_checkout_rate || 0) + '%',
        avg_stay_duration: item.avg_stay_duration ? this.formatDuration(item.avg_stay_duration) : '00:00:00',
        unique_visitors: item.unique_visitors || 0,
        page_views: item.page_views || 0
      }
    },
    emptyRowData() {
      return {
        visitors: 0,
        unpaid_orders: 0,
        paid_orders: 0,
        page_per_visit: 0,
        add_cart_people: 0,
        add_carts: 0,
        add_cart_rate: '0%',
        checkout_page_people: 0,
        checkout_page_visits: 0,
        checkout_page_rate: '0%',
        completed_checkout_people: 0,
        completed_checkout_count: 0,
        completed_checkout_rate: '0%',
        avg_stay_duration: '00:00:00',
        unique_visitors: 0,
        page_views: 0
      }
    },
    loadMetricsSelection() {
      const saved = localStorage.getItem('trend_metrics_selection')
      const validKeys = [
        'visitors', 'unpaid_orders', 'paid_orders', 'page_per_visit',
        'add_cart_people', 'add_carts', 'add_cart_rate',
        'checkout_page_people', 'checkout_page_visits', 'checkout_page_rate',
        'completed_checkout_people', 'completed_checkout_count', 'completed_checkout_rate',
        'avg_stay_duration', 'unique_visitors', 'page_views'
      ]
      if (saved) {
        let savedMetrics = JSON.parse(saved)
        this.selectedMetrics = savedMetrics.filter(key => validKeys.includes(key))
        if (this.selectedMetrics.length === 0) {
          this.selectedMetrics = ['visitors', 'paid_orders', 'page_per_visit', 'add_carts', 'add_cart_rate']
        }
      } else {
        this.selectedMetrics = ['visitors', 'paid_orders', 'page_per_visit', 'add_carts', 'add_cart_rate']
      }
      this.applyMetricsSelection()
    },
    saveMetricsSelection() {
      localStorage.setItem('trend_metrics_selection', JSON.stringify(this.selectedMetrics))
    },
    applyMetricsSelection() {
      const metricMap = {
        visitors: { label: '新注册用户', prop: 'visitors' },
        unpaid_orders: { label: '订单(未支付)', prop: 'unpaid_orders' },
        paid_orders: { label: '订单(已支付)', prop: 'paid_orders' },
        page_per_visit: { label: '访问页面数', prop: 'page_per_visit' },
        add_cart_people: { label: '加购(人)', prop: 'add_cart_people' },
        add_carts: { label: '加购(次数)', prop: 'add_carts' },
        add_cart_rate: { label: '加购率', prop: 'add_cart_rate' },
        checkout_page_people: { label: '到达结账页(人)', prop: 'checkout_page_people' },
        checkout_page_visits: { label: '到达结账页(次数)', prop: 'checkout_page_visits' },
        checkout_page_rate: { label: '到达结账页面率', prop: 'checkout_page_rate' },
        completed_checkout_people: { label: '完成结账(人)', prop: 'completed_checkout_people' },
        completed_checkout_count: { label: '完成结账(次数)', prop: 'completed_checkout_count' },
        completed_checkout_rate: { label: '完成结账率', prop: 'completed_checkout_rate' },
        avg_stay_duration: { label: '平均访问持续时间', prop: 'avg_stay_duration' },
        unique_visitors: { label: '独立访客', prop: 'unique_visitors' },
        page_views: { label: '访问次数', prop: 'page_views' }
      }
      this.visibleColumns = this.selectedMetrics.map(key => ({
        prop: metricMap[key].prop,
        label: metricMap[key].label
      }))
      this.saveMetricsSelection()
      this.showMetricsDrawer = false
    },
    resetMetricsSelection() {
      this.selectedMetrics = ['visitors', 'paid_orders', 'page_per_visit', 'add_carts', 'add_cart_rate']
      this.applyMetricsSelection()
    }
  }
}
</script>

<style lang="scss" scoped>
.trend-report {
  background: #F0F2F5;
  padding: 20px;
}
.filter-card, .metrics-card, .table-card {
  margin-bottom: 20px;
  border-radius: 8px;
}
.metrics-card {
  .metric-item {
    text-align: center;
    border-right: 1px solid #EBEEF5;
    &:last-child { border-right: none; }
    .metric-title { font-size: 14px; color: #909399; margin-bottom: 8px; }
    .metric-value { font-size: 28px; font-weight: bold; color: #303133; margin-bottom: 8px; }
  }
}
.table-header {
  margin-bottom: 15px;
  .title {
    font-size: 16px;
    font-weight: bold;
    margin-right: 15px;
  }
  .el-tag {
    margin-right: 10px;
  }
}
.metrics-selector {
  padding: 20px;
  .checkbox-item {
    margin-bottom: 12px;
  }
}
.cell-compare {
  .current-value {
    font-weight: normal;
  }
  .compare-value {
    color: #909399;
    font-size: 12px;
    margin-top: 4px;
  }
}
.date-compare {
  white-space: nowrap;
  .compare-date {
    white-space: nowrap;
    color: #909399;
    font-size: 12px;
    margin-top: 4px;
  }
}
.el-table th, .el-table td {
  white-space: nowrap;
}
.el-table .cell {
  white-space: nowrap;
}
</style>
