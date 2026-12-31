<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="filter-container">
          <div class="demo-input-suffix acea-row">
          <el-button size="small" type="primary" @click="onAdd">添加达人</el-button>
            <span class="seachTiele">&nbsp;&nbsp;&nbsp;&nbsp; </span>
            <el-input v-model="tableFrom.influencer_id" @keyup.enter.native="getList" placeholder="达人ID" class="selWidth" size="small" />
            <el-input v-model="tableFrom.keyword" @keyup.enter.native="getList" placeholder="达人ID/名称/编码/联系方式/邮箱" class="selWidth" size="small">
              <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
            </el-input>
            <el-select v-model="tableFrom.status" clearable placeholder="达人状态" class="selWidth" size="small" @change="onStatusChange">
              <el-option label="待审核" value="0" />
              <el-option label="正常" value="1" />
              <el-option label="暂停合作" value="2" />
              <el-option label="终止合作" value="3" />
              <el-option label="不通过" value="-1" />
            </el-select>
          </div>
        </div>
      </div>
      <el-table
        ref="influencerTable"
        v-loading="listLoading"
        row-key="influencer_id"
        :expand-row-keys="expandedInfluencerIds"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        highlight-current-row
        @sort-change="sortChange"
        @expand-change="handleChannelExpand"
      >
        <el-table-column
          prop="influencer_id"
          label="ID"
          min-width="50"
        >
          <template slot-scope="scope">
            <span style="display: block;" v-text="'IN' + scope.row.influencer_id " />
          </template>
        </el-table-column>
        <el-table-column
          prop="name"
          label="达人名称"
          min-width="100"
        />
        <el-table-column type="expand" width="38">
          <template slot-scope="scope">
            <div class="channel-performance-scroll">
              <el-table
                v-loading="scope.row.channelLoading"
                :data="scope.row.channelPerformance || []"
                size="mini"
                border
                class="channel-performance-table"
                empty-text="暂无渠道推广数据"
              >
                <el-table-column prop="channel" label="推广渠道" min-width="110" />
                <el-table-column prop="visit_count" label="访问次数" min-width="90" />
                <el-table-column prop="order_count" label="订单总数" min-width="90" />
                <el-table-column prop="paid_order_count" label="已支付订单" min-width="100" />
                <el-table-column prop="unpaid_order_count" label="未支付订单" min-width="100" />
                <el-table-column prop="order_total" label="订单总金额" min-width="110" />
                <el-table-column prop="paid_amount" label="已支付金额" min-width="110" />
                <el-table-column prop="unpaid_amount" label="未支付金额" min-width="110" />
                <el-table-column label="转化率" min-width="90">
                  <template slot-scope="channelScope">
                    {{ channelScope.row.conversion_rate }}%
                  </template>
                </el-table-column>
                <el-table-column prop="refund_order_count" label="退款订单" min-width="90" />
                <el-table-column prop="refund_amount" label="退款金额" min-width="100" />
                <el-table-column prop="commission_money" label="佣金金额" min-width="100" />
                <el-table-column label="佣金比例" min-width="90">
                  <template slot-scope="channelScope">
                    {{ channelScope.row.commission_rate }}%
                  </template>
                </el-table-column>
              </el-table>
            </div>
          </template>
        </el-table-column>
        <el-table-column
          prop="ref_code"
          label="达人编码"
          min-width="100"
        />
        <el-table-column
          prop="phone"
          label="联系方式"
          min-width="120"
        />
        <el-table-column
          prop="email"
          label="邮箱"
          min-width="100"
        />
        <el-table-column
          prop="commission_rate"
          label="佣金比例"
          min-width="100"
        >
          <template slot-scope="scope">
            <span style="display: block;" v-text="scope.row.commission_rate + '%'" />
          </template>
        </el-table-column>
        <el-table-column
          prop="total_promotion_money"
          label="推广订单总额"
          min-width="140"
          sortable="custom"
        />
        <el-table-column
          prop="total_freight"
          label="运费总额"
          min-width="100"
          sortable="custom"
        >
          <template slot-scope="scope">
            <span style="display: block;" v-text="'- ' + scope.row.total_freight" />
          </template>
        </el-table-column>
        <el-table-column
          prop="cumulative_refund"
          label="退款订单金额"
          min-width="140"
          sortable="custom"
        >
          <template slot-scope="scope">
            <span style="display: block;" v-text="'- ' + scope.row.cumulative_refund" />
          </template>
        </el-table-column>
        <el-table-column
          prop="total_commission_amount"
          label="计佣基数"
          min-width="100"
          sortable="custom"
        />
        <el-table-column
          prop="total_commission"
          label="累计佣金"
          min-width="100"
        />
        <el-table-column
          prop="cumulative_refund_commission"
          label="退款佣金"
          min-width="100"
        >
          <template slot-scope="scope">
            <span style="display: block;" v-text="'- ' + scope.row.cumulative_refund_commission" />
          </template>
        </el-table-column>
        <el-table-column
          prop="withdrawn"
          label="已提现佣金"
          min-width="100"
        />
        <el-table-column
          prop="frozen_balance"
          label="待结算佣金"
          min-width="100"
        />
        <el-table-column
          prop="balance"
          label="可提现佣金"
          min-width="100"
        />
        <el-table-column
          prop="discount"
          label="优惠码折扣"
          min-width="100"
        />

        <el-table-column
          label="状态"
          min-width="120"
        >
          <template slot-scope="scope">
            <span v-if="Number(scope.row.status) == 0" style="display: block">待审核</span>
            <span v-if="Number(scope.row.status) == 1" style="display: block">正常</span>
            <span v-if="Number(scope.row.status) == 2" style="display: block">暂停合作</span>
            <span v-if="Number(scope.row.status) == -1" style="display: block">不通过</span>
            <span v-if="Number(scope.row.status) == 3" style="display: block">终止合作</span>
          </template>

        </el-table-column>

        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="120"
        >
            <template slot-scope="scope">
              {{ (scope.row.create_time || '').substring(0, 10) }}
            </template>
        </el-table-column>
        <el-table-column
          prop="remark"
          label="备注"
          min-width="120"
        />
        <el-table-column label="操作" width="180" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button v-if="Number(scope.row.status) == 0" type="text" size="small" @click="applyInfluencer(scope.row.influencer_id)">审核</el-button>
            <el-button type="text" size="small" @click="openProductCommissionSettings(scope.row)">商品佣金</el-button>
            <el-button type="text" size="small" @click="onEdit(scope.row.influencer_id)">编辑</el-button>
            <el-button type="text" size="small" @click="handleDelete(scope.row.influencer_id, scope.$index)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <div class="block">
        <el-pagination
          :page-sizes="[20, 40, 60, 80]"
          :page-size="tableFrom.limit"
          :current-page="tableFrom.page"
          layout="total, sizes, prev, pager, next, jumper"
          :total="tableData.total"
          @size-change="handleSizeChange"
          @current-change="pageChange"
        />
      </div>
    </el-card>

    <el-dialog
      title="审核"
      :visible.sync="dialogVisible"
      width="450px"
      :before-close="handleClose"
    >
      <el-form
        ref="ruleForm"
        :model="ruleForm"
        :rules="rules"
        label-width="100px"
        class="demo-ruleForm"
      >
        <el-form-item label="审核" prop="status">
          <el-radio-group v-model="ruleForm.status">
            <el-radio label="1">通过</el-radio>
            <el-radio label="-1">不通过</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="ruleForm.status != '1'" label="不通过原因" prop="cause">
          <el-input
            type="textarea"
            v-model="ruleForm.cause"
          >
          </el-input>
        </el-form-item>

        <el-form-item>
          <el-button type="primary" :loading="loading" @click="submitForm('ruleForm')">提交</el-button>
        </el-form-item>
      </el-form>
    </el-dialog>

    <el-dialog
      :title="'商品佣金设置 - ' + commissionInfluencer.name"
      :visible.sync="commissionDialogVisible"
      width="900px"
      :close-on-click-modal="false"
    >
      <div class="commission-search">
        <el-input
          v-model="commissionQuery.keyword"
          clearable
          placeholder="请输入产品名称或产品ID"
          @keyup.enter.native="searchCommissionProducts"
          @clear="searchCommissionProducts"
        >
          <el-button slot="append" icon="el-icon-search" @click="searchCommissionProducts" />
        </el-input>
      </div>
      <el-table
        v-loading="commissionLoading"
        :data="commissionProducts.data"
        size="mini"
        style="width: 100%"
      >
        <el-table-column prop="product_id" label="产品ID" width="90" />
        <el-table-column prop="store_name" label="产品名称" min-width="220" />
        <el-table-column prop="price" label="售价" width="100" />
        <el-table-column label="商品折扣（佣金比例）" width="220">
          <template slot-scope="scope">
            <el-input v-model="scope.row.commission_rate" type="number" min="1" max="100" step="0.01" placeholder="1-100">
              <template slot="append">%</template>
            </el-input>
          </template>
        </el-table-column>
        <el-table-column label="当前状态" width="145">
          <template slot-scope="scope">
            <span>{{ scope.row.has_product_commission ? '已设置商品佣金' : '未单独设置' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="125" fixed="right">
          <template slot-scope="scope">
            <el-button type="text" :loading="commissionSavingProductId === scope.row.product_id" @click="saveProductCommission(scope.row)">保存</el-button>
            <el-button v-if="scope.row.has_product_commission" type="text" @click="resetProductCommission(scope.row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <div class="block">
        <el-pagination
          :page-sizes="[10, 20, 40]"
          :page-size="commissionQuery.limit"
          :current-page="commissionQuery.page"
          layout="total, sizes, prev, pager, next, jumper"
          :total="commissionProducts.total"
          @size-change="handleCommissionSizeChange"
          @current-change="handleCommissionPageChange"
        />
      </div>
      
    </el-dialog>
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
import { influencerListApi, influencerCreateApi, influencerUpdateApi, influencerDeleteApi, influencerStatuseApi, influencerApplyApi, influencerChannelPerformanceApi, influencerProductCommissionListApi, influencerProductCommissionSaveApi, influencerProductCommissionDeleteApi } from '@/api/influencer'
import { productLstApi } from '@/api/product'
import { roterPre } from '@/settings'
export default {
  name: 'InfluencerInfluencer',
  data() {
    return {
      roterPre: roterPre,
      listLoading: true,
      dialogVisible: false,
      commissionDialogVisible: false,
      commissionLoading: false,
      commissionSavingProductId: null,
      commissionInfluencer: {
        influencer_id: null,
        name: ''
      },
      productCommissions: {},
      commissionQuery: {
        page: 1,
        limit: 10,
        keyword: ''
      },
      commissionProducts: {
        data: [],
        total: 0
      },
      expandedInfluencerIds: [],
      tableData: {
        data: [],
        total: 0
      },
      tableFrom: {
        page: 1,
        limit: 20,
        influencer_id: '',
        keyword: '',
        status: '',
        sort_field: '',
        sort_order: ''
      },
      ruleForm: {
        id: 0,
        status: '1',
        cause: ''
      },
      rules: {
        status: [
          { required: true, message: "请选择审核状态", trigger: "change" },
        ],
      },
      imgList: []
    }
  },
  mounted() {
    this.getList()
  },
  methods: {
    // 列表
    getList() {
      this.listLoading = true
      this.expandedInfluencerIds = []
      influencerListApi(this.tableFrom).then(res => {
        this.tableData.data = res.data.list
        this.tableData.total = res.data.count
        this.tableData.data.map((item) => {
          this.imgList.push(item.image)
        })
        this.listLoading = false
      }).catch(res => {
        this.listLoading = false
        this.$message.error(res.message)
      })
    },
    onStatusChange() {
      this.tableFrom.page = 1
      this.getList()
    },
    sortChange({ prop, order }) {
      this.tableFrom.page = 1
      this.tableFrom.sort_field = order ? prop : ''
      this.tableFrom.sort_order = order || ''
      this.getList()
    },
    pageChange(page) {
      this.tableFrom.page = page
      this.getList()
    },
    handleSizeChange(val) {
      this.tableFrom.limit = val
      this.getList()
    },
    // 添加
    onAdd() {
      this.$modalForm(influencerCreateApi()).then(() => this.getList())
    },
    // 编辑
    onEdit(id) {
      this.$modalForm(influencerUpdateApi(id)).then(() => this.getList())
    },
    // 审核
    applyInfluencer(id) {
      this.$modalForm(influencerApplyApi(id)).then(() => this.getList())
    },
    handleChannelExpand(row, expandedRows) {
      this.expandedInfluencerIds = expandedRows.map(item => item.influencer_id)
      if (!expandedRows.includes(row) || row.channelPerformanceLoaded || row.channelLoading) {
        return
      }
      this.$set(row, 'channelLoading', true)
      influencerChannelPerformanceApi(row.influencer_id).then(res => {
        this.$set(row, 'channelPerformance', (res.data && res.data.list) || [])
        this.$set(row, 'channelPerformanceLoaded', true)
        this.$set(row, 'channelLoading', false)
        this.$nextTick(() => this.$refs.influencerTable.doLayout())
      }).catch(({ message }) => {
        this.$set(row, 'channelLoading', false)
        this.$message.error(message)
      })
    },
    openProductCommissionSettings(influencer) {
      this.commissionInfluencer = {
        influencer_id: influencer.influencer_id,
        name: influencer.name
      }
      this.commissionQuery = {
        page: 1,
        limit: 10,
        keyword: ''
      }
      this.productCommissions = {}
      this.commissionDialogVisible = true
      this.loadProductCommissions()
    },
    loadProductCommissions() {
      this.commissionLoading = true
      influencerProductCommissionListApi(this.commissionInfluencer.influencer_id).then(res => {
        const list = (res.data && res.data.list) || []
        list.forEach(item => {
          this.$set(this.productCommissions, item.product_id, item.commission_rate)
        })
        this.getCommissionProducts()
      }).catch(({ message }) => {
        this.commissionLoading = false
        this.$message.error(message)
      })
    },
    getCommissionProducts() {
      this.commissionLoading = true
      productLstApi({
        page: this.commissionQuery.page,
        limit: this.commissionQuery.limit,
        keyword: this.commissionQuery.keyword,
        type: 1
      }).then(res => {
        const list = (res.data && res.data.list) || []
        this.commissionProducts.data = list.map(item => {
          const hasProductCommission = Object.prototype.hasOwnProperty.call(this.productCommissions, item.product_id)
          return {
            ...item,
            commission_rate: hasProductCommission ? this.productCommissions[item.product_id] : '',
            has_product_commission: hasProductCommission
          }
        })
        this.commissionProducts.total = res.data.count
        this.commissionLoading = false
      }).catch(({ message }) => {
        this.commissionLoading = false
        this.$message.error(message)
      })
    },
    searchCommissionProducts() {
      this.commissionQuery.page = 1
      this.getCommissionProducts()
    },
    handleCommissionPageChange(page) {
      this.commissionQuery.page = page
      this.getCommissionProducts()
    },
    handleCommissionSizeChange(limit) {
      this.commissionQuery.limit = limit
      this.commissionQuery.page = 1
      this.getCommissionProducts()
    },
    saveProductCommission(row) {
      if (row.commission_rate === '' || row.commission_rate === null || row.commission_rate === undefined) {
        this.$message.warning('请输入商品佣金比例')
        return
      }
      const commissionRate = Number(row.commission_rate)
      if (!Number.isFinite(commissionRate) || commissionRate < 1 || commissionRate > 100) {
        this.$message.warning('商品佣金比例须为1到100之间的数字')
        return
      }
      this.commissionSavingProductId = row.product_id
      influencerProductCommissionSaveApi(this.commissionInfluencer.influencer_id, {
        product_id: row.product_id,
        commission_rate: commissionRate
      }).then(({ message }) => {
        this.$set(this.productCommissions, row.product_id, commissionRate)
        row.has_product_commission = true
        this.$message.success(message)
        this.commissionSavingProductId = null
      }).catch(({ message }) => {
        this.commissionSavingProductId = null
        this.$message.error(message)
      })
    },
    resetProductCommission(row) {
      this.$modalSureDelete().then(() => {
        influencerProductCommissionDeleteApi(this.commissionInfluencer.influencer_id, row.product_id).then(({ message }) => {
          this.$delete(this.productCommissions, row.product_id)
          row.commission_rate = ''
          row.has_product_commission = false
          this.$message.success(message)
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    },
    // 删除
    handleDelete(id, idx) {
      this.$modalSureDelete().then(() => {
        influencerDeleteApi(id).then(({ message }) => {
          this.$message.success(message)
          this.tableData.data.splice(idx, 1)
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    },
    onchangeIsShow(row) {
      influencerStatuseApi(row.influencer_id, row.status).then(({ message }) => {
        this.$message.success(message)
      }).catch(({ message }) => {
        this.$message.error(message)
      })
    },

  },
}
</script>

<style scoped lang="scss">
  .selWidth{
    width: 350px;
  }
  .seachTiele{
    line-height: 35px;
  }
  .commission-search{
    width: 360px;
    margin-bottom: 15px;
  }
  .commission-tip{
    margin-top: 12px;
    color: #909399;
    font-size: 12px;
  }
  .channel-performance-scroll{
    width: calc(100% - 180px);
    overflow-x: auto;
  }
  .channel-performance-table{
    min-width: 1320px;
  }
</style>
