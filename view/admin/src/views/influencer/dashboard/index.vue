<template>
  <div class="divBox influencer-dashboard">
    <el-card class="filter-card">
      <el-form :inline="true" size="small" @submit.native.prevent>
        <el-form-item label="时间范围">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            value-format="yyyy-MM-dd"
            format="yyyy-MM-dd"
            :picker-options="datePickerOptions"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            :clearable="false"
          />
        </el-form-item>
        <el-form-item label="时间依据">
          <el-select v-model="filters.date_basis" class="filter-select">
            <el-option label="下单时间" value="order" />
            <el-option label="支付时间" value="payment" />
          </el-select>
        </el-form-item>
        <el-form-item label="渠道">
          <el-select v-model="filters.channel" clearable filterable placeholder="全部渠道" class="filter-select">
            <el-option v-for="channel in data.options.channels" :key="channel" :label="channel" :value="channel" />
          </el-select>
        </el-form-item>
        <el-form-item label="达人">
          <el-select v-model="filters.influencer_id" clearable filterable placeholder="全部达人" class="filter-select">
            <el-option
              v-for="influencer in data.options.influencers"
              :key="influencer.influencer_id"
              :label="`${influencer.name} (IN${influencer.influencer_id})`"
              :value="influencer.influencer_id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="链接ID">
          <el-input-number v-model="filters.link_id" :min="1" :controls="false" placeholder="链接ID" />
        </el-form-item>
        <el-form-item label="商品ID">
          <el-input-number v-model="filters.product_id" :min="1" :controls="false" placeholder="商品ID" />
        </el-form-item>
        <el-form-item label="类目ID">
          <el-input-number v-model="filters.category_id" :min="1" :controls="false" placeholder="类目ID" />
        </el-form-item>
        <el-form-item label="订单状态">
          <el-select v-model="filters.order_status" clearable placeholder="全部" class="filter-select narrow">
            <el-option label="待发货" :value="0" />
            <el-option label="待收货" :value="1" />
            <el-option label="待评价" :value="2" />
            <el-option label="已完成" :value="3" />
            <el-option label="已退款" :value="-1" />
          </el-select>
        </el-form-item>
        <el-form-item label="佣金状态">
          <el-select v-model="filters.settle_status" clearable placeholder="全部" class="filter-select narrow">
            <el-option label="未支付" :value="0" />
            <el-option label="待结算" :value="2" />
            <el-option label="待提现" :value="1" />
            <el-option label="退款抵扣" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="销售额">
          <div class="range-input">
            <el-input-number v-model="filters.sales_min" :min="0" :controls="false" placeholder="最低" />
            <span>-</span>
            <el-input-number v-model="filters.sales_max" :min="0" :controls="false" placeholder="最高" />
          </div>
        </el-form-item>
        <el-form-item label="佣金">
          <div class="range-input">
            <el-input-number v-model="filters.commission_min" :min="0" :controls="false" placeholder="最低" />
            <span>-</span>
            <el-input-number v-model="filters.commission_max" :min="0" :controls="false" placeholder="最高" />
          </div>
        </el-form-item>
        <el-form-item label="排序">
          <el-select v-model="filters.sort_by" class="filter-select">
            <el-option label="GMV" value="gmv" />
            <el-option label="佣金" value="commission" />
            <el-option label="支付订单数" value="paid_order_count" />
          </el-select>
          <el-button-group class="sort-buttons">
            <el-button :type="filters.sort_order === 'desc' ? 'primary' : ''" icon="el-icon-sort-down" @click="filters.sort_order = 'desc'" />
            <el-button :type="filters.sort_order === 'asc' ? 'primary' : ''" icon="el-icon-sort-up" @click="filters.sort_order = 'asc'" />
          </el-button-group>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" icon="el-icon-search" :loading="loading" @click="applyFilters">查询</el-button>
          <el-button icon="el-icon-refresh" @click="resetFilters">重置</el-button>
          <el-dropdown @command="exportData">
            <el-button icon="el-icon-download">导出当前数据<i class="el-icon-arrow-down el-icon--right" /></el-button>
            <el-dropdown-menu slot="dropdown">
              <el-dropdown-item command="ranking">达人业绩</el-dropdown-item>
              <el-dropdown-item command="links">链接效果</el-dropdown-item>
              <el-dropdown-item command="products">商品分析</el-dropdown-item>
              <el-dropdown-item command="categories">类目分析</el-dropdown-item>
              <el-dropdown-item command="orders">归因订单</el-dropdown-item>
              <el-dropdown-item command="commission_bills">佣金结算明细</el-dropdown-item>
              <el-dropdown-item command="withdrawal_rows">提现明细</el-dropdown-item>
            </el-dropdown-menu>
          </el-dropdown>
        </el-form-item>
      </el-form>
    </el-card>

    <div v-loading="loading" class="dashboard-content">
      <el-row :gutter="12" class="metric-row">
        <el-col v-for="metric in metrics" :key="metric.key" :xs="12" :sm="8" :md="6" :lg="4">
          <el-card shadow="hover" class="metric-card">
            <div class="metric-label">{{ metric.label }}</div>
            <div class="metric-value" :class="metric.className">{{ metric.format ? metric.format(summary[metric.key]) : number(summary[metric.key]) }}<small v-if="metric.unit">{{ metric.unit }}</small></div>
            <div class="metric-note">{{ metric.note }}</div>
          </el-card>
        </el-col>
      </el-row>

      <el-row :gutter="12" class="section-row">
        <el-col :xs="24" :lg="12">
          <el-card class="chart-card">
            <div slot="header" class="card-title">流量趋势（PV / UV）</div>
            <admin-echarts :styles="chartStyle" :option-data="clickChart" />
          </el-card>
        </el-col>
        <el-col :xs="24" :lg="12">
          <el-card class="chart-card">
            <div slot="header" class="card-title">支付订单与 GMV 趋势</div>
            <admin-echarts :styles="chartStyle" :option-data="salesChart" />
          </el-card>
        </el-col>
        <el-col :xs="24" :lg="12">
          <el-card class="chart-card">
            <div slot="header" class="card-title">佣金与退款趋势</div>
            <admin-echarts :styles="chartStyle" :option-data="commissionChart" />
          </el-card>
        </el-col>
        <el-col :xs="24" :lg="12">
          <el-card class="chart-card">
            <div slot="header" class="card-title">转化率趋势</div>
            <admin-echarts :styles="chartStyle" :option-data="conversionChart" />
          </el-card>
        </el-col>
      </el-row>

      <el-card class="table-card">
        <div slot="header" class="card-title">渠道表现</div>
        <el-table :data="data.channels" size="small" stripe>
          <el-table-column prop="channel" label="渠道" min-width="130" />
          <el-table-column prop="click_pv" label="点击 PV" min-width="95" />
          <el-table-column prop="click_uv" label="点击 UV" min-width="95" />
          <el-table-column prop="paid_order_count" label="支付订单" min-width="100" />
          <el-table-column label="支付 GMV" min-width="115"><template slot-scope="s">{{ money(s.row.gmv) }}</template></el-table-column>
          <el-table-column label="佣金" min-width="110"><template slot-scope="s">{{ money(s.row.commission) }}</template></el-table-column>
          <el-table-column label="转化率" min-width="90"><template slot-scope="s">{{ s.row.conversion_rate }}%</template></el-table-column>
          <el-table-column label="GMV占比" min-width="95"><template slot-scope="s">{{ s.row.gmv_share }}%</template></el-table-column>
          <el-table-column label="佣金占比" min-width="95"><template slot-scope="s">{{ s.row.commission_share }}%</template></el-table-column>
          <el-table-column label="退款率" min-width="90"><template slot-scope="s">{{ s.row.refund_rate }}%</template></el-table-column>
        </el-table>
      </el-card>

      <el-row :gutter="12" class="section-row">
        <el-col :xs="24" :lg="12">
          <el-card class="table-card">
            <div slot="header" class="card-title">达人业绩排行</div>
            <el-table :data="data.ranking.list" size="small" stripe>
              <el-table-column prop="influencer_id" label="达人ID" width="90"><template slot-scope="s">IN{{ s.row.influencer_id }}</template></el-table-column>
              <el-table-column prop="name" label="达人" min-width="130" />
              <el-table-column prop="channel" label="渠道" min-width="110" />
              <el-table-column prop="click_uv" label="点击 UV" width="90" />
              <el-table-column prop="paid_order_count" label="支付订单" width="95" />
              <el-table-column label="支付 GMV" width="110"><template slot-scope="s">{{ money(s.row.gmv) }}</template></el-table-column>
              <el-table-column label="佣金" width="100"><template slot-scope="s">{{ money(s.row.commission) }}</template></el-table-column>
              <el-table-column label="转化率" width="90"><template slot-scope="s">{{ s.row.conversion_rate }}%</template></el-table-column>
              <el-table-column label="退款率" width="90"><template slot-scope="s">{{ s.row.refund_rate }}%</template></el-table-column>
              <el-table-column label="待结算" width="100"><template slot-scope="s">{{ money(s.row.pending_commission) }}</template></el-table-column>
            </el-table>
            <div class="pagination-container">
              <el-pagination
                :current-page="rankingPage"
                :page-size="10"
                :total="data.ranking.count || 0"
                layout="total, prev, pager, next"
                @current-change="changeRankingPage"
              />
            </div>
          </el-card>
        </el-col>
        <el-col :xs="24" :lg="12">
          <el-card class="table-card">
            <div slot="header" class="card-title">推广链接效果</div>
            <el-table :data="data.links.list" size="small" stripe>
              <el-table-column prop="name" label="达人" min-width="110" />
              <el-table-column prop="influencer_link_id" label="链接ID" width="85" />
              <el-table-column prop="link_code" label="推广码" width="110" />
              <el-table-column prop="channel" label="渠道" width="100" />
              <el-table-column prop="ref_url" label="落地页" min-width="170" show-overflow-tooltip />
              <el-table-column prop="click_pv" label="PV" width="70" />
              <el-table-column prop="click_uv" label="UV" width="70" />
              <el-table-column prop="paid_order_count" label="支付订单" width="90" />
              <el-table-column label="GMV" width="100"><template slot-scope="s">{{ money(s.row.gmv) }}</template></el-table-column>
              <el-table-column label="转化率" width="85"><template slot-scope="s">{{ s.row.conversion_rate }}%</template></el-table-column>
              <el-table-column label="佣金" width="95"><template slot-scope="s">{{ money(s.row.commission) }}</template></el-table-column>
            </el-table>
            <div class="pagination-container">
              <el-pagination
                :current-page="linkPage"
                :page-size="10"
                :total="data.links.count || 0"
                layout="total, prev, pager, next"
                @current-change="changeLinkPage"
              />
            </div>
          </el-card>
        </el-col>
      </el-row>

      <el-row :gutter="12" class="section-row">
        <el-col :xs="24" :lg="14">
          <el-card class="table-card">
            <div slot="header" class="card-header-flex">
              <span class="card-title">商品 / 类目分析</span>
              <el-radio-group v-model="analysisTab" size="mini">
                <el-radio-button label="products">商品</el-radio-button>
                <el-radio-button label="categories">类目</el-radio-button>
              </el-radio-group>
            </div>
            <el-table v-if="analysisTab === 'products'" :data="data.products.slice(0, 5)" size="small" stripe>
              <el-table-column prop="product_id" label="商品ID" width="90" />
              <el-table-column prop="product_name" label="推广商品" min-width="180" show-overflow-tooltip />
              <el-table-column prop="category_id" label="类目ID" width="90" />
              <el-table-column prop="paid_order_count" label="支付订单" width="100" />
              <el-table-column label="支付 GMV" width="120"><template slot-scope="s">{{ money(s.row.gmv) }}</template></el-table-column>
              <el-table-column label="佣金" width="110"><template slot-scope="s">{{ money(s.row.commission) }}</template></el-table-column>
              <el-table-column label="退款率" width="90"><template slot-scope="s">{{ s.row.refund_rate }}%</template></el-table-column>
            </el-table>
            <el-table v-else :data="data.categories.slice(0, 5)" size="small" stripe>
              <el-table-column prop="category_id" label="类目ID" width="90" />
              <el-table-column prop="category_name" label="类目" min-width="180" />
              <el-table-column prop="paid_order_count" label="支付订单" width="100" />
              <el-table-column label="支付 GMV" width="120"><template slot-scope="s">{{ money(s.row.gmv) }}</template></el-table-column>
              <el-table-column label="佣金" width="110"><template slot-scope="s">{{ money(s.row.commission) }}</template></el-table-column>
              <el-table-column label="退款率" width="90"><template slot-scope="s">{{ s.row.refund_rate }}%</template></el-table-column>
            </el-table>
          </el-card>
        </el-col>
        <el-col :xs="24" :lg="10">
          <el-card class="funnel-card">
            <div slot="header" class="card-title">转化漏斗</div>
            <div v-for="(step, index) in funnelSteps" :key="step.label" class="funnel-step">
              <div class="funnel-label"><span>{{ index + 1 }}. {{ step.label }}</span><strong>{{ number(step.value) }}</strong></div>
              <el-progress :percentage="funnelPercent(step.value)" :show-text="false" :color="step.color" />
            </div>
          </el-card>
        </el-col>
      </el-row>

      <el-card class="table-card">
        <div slot="header" class="card-header-flex">
          <span class="card-title">归因订单明细</span>
          <span class="table-total">共 {{ data.orders.count || 0 }} 条</span>
        </div>
        <el-table :data="data.orders.list" size="small" stripe>
          <el-table-column prop="order_sn" label="商城订单号" min-width="150" />
          <el-table-column prop="create_time" label="下单时间" min-width="150" />
          <el-table-column prop="pay_time" label="支付时间" min-width="150" />
          <el-table-column prop="name" label="达人" min-width="115" />
          <el-table-column prop="influencer_id" label="达人ID" width="85"><template slot-scope="s">IN{{ s.row.influencer_id }}</template></el-table-column>
          <el-table-column prop="link_code" label="推广链接/码" min-width="120">
            <template slot-scope="s">{{ s.row.attribution_type == 2 ? `优惠码 ${s.row.ref_code || ''}` : (s.row.link_code || '-') }}</template>
          </el-table-column>
          <el-table-column prop="product_name" label="商品" min-width="145" show-overflow-tooltip />
          <el-table-column label="订单实付" width="105"><template slot-scope="s">{{ money(s.row.pay_price) }}</template></el-table-column>
          <el-table-column label="佣金比例" width="95"><template slot-scope="s">{{ s.row.commission_rate }}%</template></el-table-column>
          <el-table-column label="佣金金额" width="105"><template slot-scope="s">{{ money(s.row.commission_money) }}</template></el-table-column>
          <el-table-column label="佣金状态" width="105"><template slot-scope="s">{{ commissionStatus(s.row.settle_status) }}</template></el-table-column>
          <el-table-column label="订单状态" width="95"><template slot-scope="s">{{ orderStatus(s.row.order_status) }}</template></el-table-column>
          <el-table-column label="退款金额" width="105"><template slot-scope="s">{{ money(s.row.refund_amount) }}</template></el-table-column>
        </el-table>
        <div class="pagination-container">
          <el-pagination
            :current-page="page"
            :page-size="limit"
            :page-sizes="[10, 20, 50, 100]"
            :total="data.orders.count || 0"
            layout="total, sizes, prev, pager, next, jumper"
            @current-change="changePage"
            @size-change="changeLimit"
          />
        </div>
      </el-card>

      <el-row :gutter="12" class="section-row settlement-row">
        <el-col :xs="24" :md="12">
          <el-card class="settlement-card">
            <div slot="header" class="card-title">佣金结算概况</div>
            <div class="settlement-line"><span>未支付</span><strong>{{ money(data.settlements.unpaid_commission) }}</strong></div>
            <div class="settlement-line"><span>待结算</span><strong>{{ money(data.settlements.pending_settlement_commission) }}</strong></div>
            <div class="settlement-line"><span>待提现</span><strong>{{ money(data.settlements.pending_withdrawal_commission) }}</strong></div>
            <div class="settlement-line"><span>退款抵扣</span><strong>{{ money(data.settlements.refunded_commission) }}</strong></div>
            <div class="settlement-line"><span>待支付</span><strong>{{ money(data.settlements.pending_payment_amount) }}</strong></div>
            <div class="settlement-line"><span>已支付</span><strong>{{ money(data.settlements.paid_amount) }}</strong></div>
          </el-card>
        </el-col>
        <el-col :xs="24" :md="12">
          <el-card class="settlement-card">
            <div slot="header" class="card-title">提现概况</div>
            <div class="settlement-line"><span>待审核</span><strong>{{ data.withdrawals.pending_count || 0 }} 笔 / {{ money(data.withdrawals.pending_amount) }}</strong></div>
            <div class="settlement-line"><span>已打款</span><strong>{{ data.withdrawals.paid_count || 0 }} 笔 / {{ money(data.withdrawals.paid_amount) }}</strong></div>
            <div class="settlement-line"><span>提现拒绝</span><strong>{{ data.withdrawals.rejected_count || 0 }} 笔</strong></div>
          </el-card>
        </el-col>
      </el-row>
    </div>
  </div>
</template>

<script>
import AdminEcharts from '@/components/echarts'
import { influencerDashboardApi } from '@/api/influencer'

const emptyData = () => ({
  summary: {},
  trends: [],
  channels: [],
  ranking: { list: [], count: 0 },
  links: { list: [], count: 0 },
  products: [],
  categories: [],
  commission_bills: [],
  withdrawal_rows: [],
  funnel: {},
  orders: { list: [], count: 0 },
  settlements: {},
  withdrawals: {},
  options: { influencers: [], channels: [] }
})

export default {
  name: 'InfluencerDashboard',
  components: { AdminEcharts },
  data() {
    const end = new Date()
    const start = new Date()
    start.setDate(start.getDate() - 29)
    return {
      loading: false,
      dateRange: [this.dateString(start), this.dateString(end)],
      page: 1,
      limit: 20,
      rankingPage: 1,
      linkPage: 1,
      analysisTab: 'products',
      filters: {
        date_basis: 'order',
        channel: '',
        influencer_id: '',
        link_id: undefined,
        product_id: undefined,
        category_id: undefined,
        order_status: '',
        settle_status: '',
        sales_min: undefined,
        sales_max: undefined,
        commission_min: undefined,
        commission_max: undefined,
        sort_by: 'gmv',
        sort_order: 'desc'
      },
      data: emptyData(),
      chartStyle: { width: '100%', height: '300px' }
    }
  },
  computed: {
    datePickerOptions() {
      const currentRange = (startOffset, endOffset) => {
        const end = new Date()
        end.setHours(0, 0, 0, 0)
        end.setDate(end.getDate() - endOffset)
        const start = new Date(end)
        start.setDate(start.getDate() - startOffset)
        return [start, end]
      }
      return {
        shortcuts: [
          {
            text: '今天',
            onClick: picker => picker.$emit('pick', currentRange(0, 0))
          },
          {
            text: '昨天',
            onClick: picker => picker.$emit('pick', currentRange(0, 1))
          },
          {
            text: '近7天',
            onClick: picker => picker.$emit('pick', currentRange(6, 0))
          },
          {
            text: '近30天',
            onClick: picker => picker.$emit('pick', currentRange(29, 0))
          },
          {
            text: '本月',
            onClick: picker => {
              const end = new Date()
              end.setHours(0, 0, 0, 0)
              const start = new Date(end.getFullYear(), end.getMonth(), 1)
              picker.$emit('pick', [start, end])
            }
          },
          {
            text: '本年',
            onClick: picker => {
              const end = new Date()
              end.setHours(0, 0, 0, 0)
              const start = new Date(end.getFullYear(), 0, 1)
              picker.$emit('pick', [start, end])
            }
          }
        ]
      }
    },
    summary() {
      return this.data.summary || {}
    },
    metrics() {
      return [
        { key: 'click_pv', label: '点击 PV', className: 'blue' },
        { key: 'click_uv', label: '点击 UV', className: 'blue' },
        { key: 'paid_order_count', label: '支付订单数', className: 'green' },
        { key: 'gmv', label: '支付 GMV', format: this.money, className: 'green' },
        { key: 'commission_total', label: '佣金总额', format: this.money, className: 'purple' },
        { key: 'settled_commission', label: '已结算佣金', format: this.money, className: 'green' },
        { key: 'pending_commission', label: '待结算佣金', format: this.money, className: 'orange' },
        { key: 'refund_order_count', label: '退款订单数', className: 'red' },
        { key: 'refund_amount', label: '退款金额', format: this.money, className: 'red' },
        { key: 'conversion_rate', label: '转化率', unit: '%', className: 'blue' },
        { key: 'order_total_count', label: '归因订单总数', className: '' },
        { key: 'order_amount', label: '订单总额', format: this.money, className: '' }
      ]
    },
    funnelSteps() {
      return [
        { label: '点击 UV', value: this.data.funnel.click_uv, color: '#409eff' },
        { label: '归因订单', value: this.data.funnel.orders, color: '#67c23a' },
        { label: '支付订单', value: this.data.funnel.paid_orders, color: '#e6a23c' }
      ]
    },
    clickChart() {
      return this.lineOption(['点击 PV', '点击 UV'], ['click_pv', 'click_uv'], ['#409eff', '#67c23a'])
    },
    salesChart() {
      return this.lineOption(['支付订单数', '支付 GMV'], ['paid_order_count', 'gmv'], ['#409eff', '#e6a23c'])
    },
    commissionChart() {
      return this.lineOption(['佣金', '退款金额'], ['commission', 'refund_amount'], ['#8e6cef', '#f56c6c'])
    },
    conversionChart() {
      return this.lineOption(['转化率'], ['conversion_rate'], ['#13c2c2'], '%')
    }
  },
  mounted() {
    this.loadDashboard()
  },
  methods: {
    dateString(date) {
      const pad = value => String(value).padStart(2, '0')
      return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
    },
    requestParams() {
      return {
        ...this.filters,
        date_start: this.dateRange && this.dateRange[0],
        date_end: this.dateRange && this.dateRange[1],
        page: this.page,
        limit: this.limit,
        ranking_page: this.rankingPage,
        link_page: this.linkPage
      }
    },
    applyFilters() {
      this.page = 1
      this.rankingPage = 1
      this.linkPage = 1
      this.loadDashboard()
    },
    loadDashboard() {
      this.loading = true
      influencerDashboardApi(this.requestParams()).then(res => {
        this.data = Object.assign(emptyData(), res.data || {})
        this.loading = false
      }).catch(({ message }) => {
        this.loading = false
        this.$message.error(message || '看板数据加载失败')
      })
    },
    resetFilters() {
      const end = new Date()
      const start = new Date()
      start.setDate(start.getDate() - 29)
      this.dateRange = [this.dateString(start), this.dateString(end)]
      this.filters = {
        date_basis: 'order',
        channel: '',
        influencer_id: '',
        link_id: undefined,
        product_id: undefined,
        category_id: undefined,
        order_status: '',
        settle_status: '',
        sales_min: undefined,
        sales_max: undefined,
        commission_min: undefined,
        commission_max: undefined,
        sort_by: 'gmv',
        sort_order: 'desc'
      }
      this.page = 1
      this.rankingPage = 1
      this.linkPage = 1
      this.loadDashboard()
    },
    changeRankingPage(page) {
      this.rankingPage = page
      this.loadDashboard()
    },
    changeLinkPage(page) {
      this.linkPage = page
      this.loadDashboard()
    },
    changePage(page) {
      this.page = page
      this.loadDashboard()
    },
    changeLimit(limit) {
      this.limit = limit
      this.page = 1
      this.loadDashboard()
    },
    lineOption(names, keys, colors, unit) {
      const rows = this.data.trends || []
      return {
        color: colors,
        tooltip: { trigger: 'axis' },
        legend: { data: names, bottom: 0 },
        grid: { left: 48, right: 24, top: 24, bottom: 55 },
        xAxis: { type: 'category', boundaryGap: false, data: rows.map(row => row.date) },
        yAxis: { type: 'value', axisLabel: unit ? { formatter: `{value}${unit}` } : {} },
        series: keys.map((key, index) => ({
          name: names[index],
          type: 'line',
          smooth: true,
          data: rows.map(row => row[key] || 0)
        }))
      }
    },
    number(value) {
      return Number(value || 0).toLocaleString('en-US')
    },
    money(value) {
      return `$${Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
    },
    funnelPercent(value) {
      const top = Number(this.data.funnel.click_uv || 0)
      return top > 0 ? Math.min(100, Math.round(Number(value || 0) / top * 100)) : 0
    },
    commissionStatus(status) {
      return ({ 0: '待入账', 1: '已入账', 2: '结算中', 3: '已退款' })[status] || '-'
    },
    orderStatus(status) {
      return ({ '-1': '已退款', 0: '待发货', 1: '待收货', 2: '待评价', 3: '已完成' })[status] || '-'
    },
    exportData(type) {
      this.loading = true
      influencerDashboardApi({
        ...this.requestParams(),
        page: 1,
        limit: 5000,
        report_limit: 5000
      }).then(res => {
        const report = res.data || {}
        const rows = type === 'orders'
          ? report.orders.list
          : ((report[type] && report[type].list) || report[type] || [])
        if (!rows.length) {
          this.$message.warning('当前筛选条件下没有可导出的数据')
          return
        }
        const columnLabels = {
          influencer_id: '达人ID',
          name: '达人名称',
          channel: '渠道',
          gmv: '支付GMV',
          paid_order_count: '支付订单数',
          commission: '佣金金额',
          pending_commission: '待结算佣金',
          refund_order_count: '退款订单数',
          order_count: '订单数',
          click_pv: '点击PV',
          click_uv: '点击UV',
          conversion_rate: '转化率(%)',
          refund_rate: '退款率(%)',
          influencer_link_id: '推广链接ID',
          link_code: '推广码',
          ref_url: '落地页链接',
          product_id: '商品ID',
          product_name: '商品名称',
          category_id: '类目ID',
          category_name: '类目名称',
          order_id: '商城订单ID',
          order_sn: '商城订单号',
          create_time: '下单时间',
          pay_time: '支付时间',
          ref_code: '达人优惠码',
          attribution_type: '归因类型',
          product_id_list: '商品ID列表',
          pay_price: '订单实付金额',
          commission_rate: '佣金比例(%)',
          commission_money: '佣金金额',
          settle_status: '佣金状态',
          order_status: '订单状态',
          refund_amount: '退款金额',
          influencer_bill_id: '佣金流水ID',
          type: '流水类型',
          amount: '流水金额',
          balance: '账户余额',
          link_id: '关联订单ID',
          influencer_financial_id: '提现申请ID',
          money: '提现金额',
          status: '审核状态',
          financial_status: '转账状态',
          audit_time: '审核时间'
        }
        const columns = Object.keys(rows[0])
        const escape = value => `"${String(value === null || value === undefined ? '' : value).replace(/"/g, '""')}"`
        const csv = [
          columns.map(key => escape(columnLabels[key] || key)).join(','),
          ...rows.map(row => columns.map(key => escape(row[key])).join(','))
        ].join('\r\n')
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = `influencer-${type}-${this.dateRange.join('_')}.csv`
        link.click()
        URL.revokeObjectURL(url)
        if (type === 'orders' && Number(report.orders.count) > rows.length) {
          this.$message.warning('导出最多包含 5000 条订单，请缩小时间范围后再导出剩余数据')
        }
      }).catch(({ message }) => {
        this.$message.error(message || '导出失败')
      }).finally(() => {
        this.loading = false
      })
    }
  }
}
</script>

<style scoped>
.influencer-dashboard { padding-bottom: 24px; }
.filter-card { margin-bottom: 14px; }
.filter-card ::v-deep .el-form-item { margin-bottom: 10px; }
.filter-select { width: 150px; }
.filter-select.narrow { width: 120px; }
.range-input { display: flex; align-items: center; gap: 6px; }
.range-input ::v-deep .el-input-number { width: 105px; }
.sort-buttons { margin-left: 6px; }
.filter-hint { color: #909399; font-size: 12px; line-height: 18px; }
.metric-row { margin-bottom: 2px; }
.metric-card { margin-bottom: 12px; min-height: 112px; }
.metric-label { color: #606266; font-size: 13px; }
.metric-value { margin-top: 12px; color: #303133; font-size: 24px; font-weight: 600; white-space: nowrap; }
.metric-value small { margin-left: 3px; font-size: 13px; font-weight: 400; }
.metric-note { margin-top: 5px; color: #a0a5ad; font-size: 11px; }
.blue { color: #409eff; }
.green { color: #67c23a; }
.purple { color: #8e6cef; }
.orange { color: #e6a23c; }
.red { color: #f56c6c; }
.section-row { margin-bottom: 12px; }
.chart-card, .table-card, .funnel-card, .settlement-card { margin-bottom: 12px; }
.card-title { color: #303133; font-size: 15px; font-weight: 600; }
.chart-card ::v-deep .el-card__body { padding-top: 4px; }
.card-header-flex { display: flex; align-items: center; justify-content: space-between; }
.table-total { color: #909399; font-size: 13px; }
.pagination-container { display: flex; justify-content: flex-end; margin-top: 18px; }
.funnel-step { margin: 22px 4px; }
.funnel-label { display: flex; justify-content: space-between; margin-bottom: 9px; color: #606266; }
.funnel-label strong { color: #303133; }
.funnel-footnote { margin-top: 28px; color: #909399; font-size: 12px; line-height: 18px; }
.settlement-line { display: flex; justify-content: space-between; padding: 14px 0; border-bottom: 1px solid #f0f2f5; color: #606266; }
.settlement-line:last-child { border-bottom: 0; }
.settlement-line strong { color: #303133; }
@media (max-width: 768px) {
  .metric-value { font-size: 18px; }
  .filter-select { width: 130px; }
}
</style>
