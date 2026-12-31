<template>
  <div class="divBox">
    <el-card>
      <div class="filter-container sample-toolbar">
        <el-input
          v-model="requestQuery.keyword"
          clearable
          placeholder="申请ID/达人/商品/物流单号"
          class="sample-search"
          size="small"
          @keyup.enter.native="getRequests"
          @clear="getRequests"
        >
          <el-button slot="append" icon="el-icon-search" @click="getRequests" />
        </el-input>
        <el-select v-model="requestQuery.status" clearable placeholder="申请状态" size="small" @change="searchRequests">
          <el-option label="待审核" value="0" />
          <el-option label="待发货" value="1" />
          <el-option label="已发货" value="2" />
          <el-option label="已拒绝" value="3" />
          <el-option label="已取消" value="4" />
        </el-select>
      </div>
      <el-table v-loading="requestLoading" :data="requests.list" size="mini" style="width: 100%">
        <el-table-column prop="application_id" label="申请ID" width="85" />
        <el-table-column label="达人" min-width="150">
          <template slot-scope="scope">
            {{ scope.row.influencer_name }} ({{ scope.row.influencer_id }})
          </template>
        </el-table-column>
        <el-table-column label="商品" min-width="220">
          <template slot-scope="scope">
            {{ scope.row.store_name }} ({{ scope.row.product_id }})
          </template>
        </el-table-column>
        <el-table-column prop="quantity" label="数量" width="70" />
        <el-table-column label="收货地址" min-width="260">
          <template slot-scope="scope">
            {{ addressLabel(scope.row.address_snapshot) }}
          </template>
        </el-table-column>
        <el-table-column prop="remark" label="申请备注" min-width="130" show-overflow-tooltip />
        <el-table-column label="SKU" min-width="130">
          <template slot-scope="scope">
            {{ scope.row.sku_snapshot ? skuLabel(scope.row.sku_snapshot) : '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="tracking_number" label="物流单号" min-width="150" />
        <el-table-column label="状态" width="90">
          <template slot-scope="scope">{{ statusLabel(scope.row.status) }}</template>
        </el-table-column>
        <el-table-column prop="create_time" label="申请时间" min-width="150" />
        <el-table-column label="操作" width="205" fixed="right">
          <template slot-scope="scope">
            <el-button v-if="Number(scope.row.status) === 0" type="text" @click="openReview(scope.row)">审核</el-button>
            <el-button v-if="Number(scope.row.status) === 1" type="text" @click="shipRequest(scope.row)">发货</el-button>
            <el-button v-if="[0, 1].includes(Number(scope.row.status))" type="text" @click="cancelRequest(scope.row)">取消申请</el-button>
            <el-button v-if="Number(scope.row.status) === 2" type="text" @click="showTracking(scope.row)">物流轨迹</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        :current-page="requestQuery.page"
        :page-size="requestQuery.limit"
        :page-sizes="[10, 20, 40]"
        :total="requests.count"
        layout="total, sizes, prev, pager, next, jumper"
        @size-change="handleRequestSizeChange"
        @current-change="handleRequestPageChange"
      />
    </el-card>

    <el-dialog title="审核寄样申请" :visible.sync="reviewDialogVisible" width="500px">
      <el-form label-width="100px">
        <el-form-item label="商品规格">
          <el-select v-model="reviewForm.sku_unique" placeholder="请选择审核发放的SKU" style="width: 100%">
            <el-option
              v-for="sku in skuOptions"
              :key="sku.unique"
              :label="skuLabel(sku) + '（库存 ' + sku.stock + '）'"
              :value="sku.unique"
              :disabled="Number(sku.stock) < Number(reviewForm.quantity)"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="申请数量">{{ reviewForm.quantity }}</el-form-item>
      </el-form>
      <span slot="footer">
        <el-button @click="reviewDialogVisible = false">取消</el-button>
        <el-button type="danger" @click="rejectRequest">拒绝申请</el-button>
        <el-button type="primary" :loading="reviewLoading" @click="approveRequest">通过</el-button>
      </span>
    </el-dialog>

    <el-dialog title="寄样发货" :visible.sync="shipDialogVisible" width="500px">
      <el-form label-width="100px">
        <el-form-item label="发货方式">
          <el-radio-group v-model="shipForm.mode">
            <el-radio label="manual">手动填写单号</el-radio>
            <el-radio label="auto">自动生成运单</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item v-if="shipForm.mode === 'manual'" label="物流单号">
          <el-input v-model.trim="shipForm.tracking_number" placeholder="请输入 iMile 物流单号" />
        </el-form-item>
        <el-form-item v-else label="自动生成">
          系统将通过 iMile 创建运单并自动保存物流单号。
        </el-form-item>
      </el-form>
      <span slot="footer">
        <el-button @click="shipDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="shipLoading" @click="submitShip">确认发货</el-button>
      </span>
    </el-dialog>

    <el-dialog title="物流轨迹" :visible.sync="trackingDialogVisible" width="650px">
      <pre class="tracking-content">{{ trackingContent }}</pre>
    </el-dialog>
  </div>
</template>

<script>
import {
  influencerSampleSkusApi,
  influencerSampleRequestsApi,
  influencerSampleReviewApi,
  influencerSampleShipApi,
  influencerSampleCancelApi,
  influencerSampleTrackingApi
} from '@/api/influencer'

export default {
  name: 'InfluencerSample',
  data() {
    return {
      requestLoading: false,
      reviewLoading: false,
      shipLoading: false,
      reviewDialogVisible: false,
      shipDialogVisible: false,
      trackingDialogVisible: false,
      trackingContent: '',
      requests: { list: [], count: 0 },
      skuOptions: [],
      currentApplicationId: null,
      requestQuery: { page: 1, limit: 10, keyword: '', status: '' },
      reviewForm: { product_id: null, quantity: 1, sku_unique: '' },
      shipForm: { mode: 'manual', tracking_number: '' }
    }
  },
  mounted() {
    this.getRequests()
  },
  methods: {
    getRequests() {
      this.requestLoading = true
      influencerSampleRequestsApi(this.requestQuery).then(({ data }) => {
        this.requests = this.normalizePageResult(data)
        this.requestLoading = false
      }).catch(({ message }) => {
        this.requestLoading = false
        this.$message.error(message)
      })
    },
    normalizePageResult(result) {
      let payload = result
      while (payload && !Array.isArray(payload.list) && payload.data && typeof payload.data === 'object') {
        payload = payload.data
      }
      const normalizeList = value => {
        if (Array.isArray(value)) return value
        if (value && typeof value === 'object') {
          const keys = Object.keys(value)
          if (keys.every(key => /^\d+$/.test(key))) {
            return keys.sort((a, b) => Number(a) - Number(b)).map(key => value[key])
          }
        }
        return null
      }
      const list = payload ? (normalizeList(payload.list) || normalizeList(payload.data)) : null
      if (!list) throw new Error('寄样列表接口返回的数据格式不正确')
      return {
        list,
        count: Number(payload.count || 0)
      }
    },
    searchRequests() {
      this.requestQuery.page = 1
      this.getRequests()
    },
    openReview(row) {
      this.currentApplicationId = row.application_id
      this.reviewForm = {
        product_id: row.product_id,
        quantity: row.quantity,
        sku_unique: ''
      }
      this.skuOptions = []
      this.reviewDialogVisible = true
      influencerSampleSkusApi(row.product_id).then(({ data }) => {
        this.skuOptions = data.list || []
      }).catch(({ message }) => this.$message.error(message))
    },
    approveRequest() {
      if (!this.reviewForm.sku_unique) {
        this.$message.warning('请选择审核发放的SKU')
        return
      }
      this.reviewLoading = true
      influencerSampleReviewApi(this.currentApplicationId, {
        action: 'approve',
        sku_unique: this.reviewForm.sku_unique
      }).then(({ message }) => {
        this.$message.success(message)
        this.reviewDialogVisible = false
        this.getRequests()
      }).catch(({ message }) => this.$message.error(message)).finally(() => {
        this.reviewLoading = false
      })
    },
    rejectRequest() {
      this.$prompt('请填写拒绝原因', '拒绝寄样申请', {
        confirmButtonText: '确认拒绝',
        cancelButtonText: '取消',
        inputType: 'textarea',
        inputValidator: value => !!(value && value.trim()),
        inputErrorMessage: '拒绝原因不能为空'
      }).then(({ value }) => {
        return influencerSampleReviewApi(this.currentApplicationId, {
          action: 'reject',
          reject_reason: value.trim()
        })
      }).then(({ message }) => {
        this.$message.success(message)
        this.reviewDialogVisible = false
        this.getRequests()
      }).catch(error => {
        if (error !== 'cancel') this.$message.error(error.message)
      })
    },
    shipRequest(row) {
      this.currentApplicationId = row.application_id
      this.shipForm = { mode: 'manual', tracking_number: '' }
      this.shipDialogVisible = true
    },
    submitShip() {
      if (this.shipForm.mode === 'manual' && !this.shipForm.tracking_number) {
        this.$message.warning('请输入物流单号')
        return
      }
      this.shipLoading = true
      influencerSampleShipApi(this.currentApplicationId, this.shipForm).then(({ message }) => {
        this.$message.success(message)
        this.shipDialogVisible = false
        this.getRequests()
      }).catch(({ message }) => {
        this.$message.error(message)
      }).finally(() => {
        this.shipLoading = false
      })
    },
    cancelRequest(row) {
      this.$confirm('确认取消该申请？若已审核通过，系统会恢复商品和SKU库存。', '取消寄样申请', { type: 'warning' }).then(() => {
        return influencerSampleCancelApi(row.application_id)
      }).then(({ message }) => {
        this.$message.success(message)
        this.getRequests()
      }).catch(error => {
        if (error !== 'cancel') this.$message.error(error.message)
      })
    },
    showTracking(row) {
      influencerSampleTrackingApi(row.application_id).then(({ data }) => {
        this.trackingContent = JSON.stringify(data, null, 2)
        this.trackingDialogVisible = true
      }).catch(({ message }) => this.$message.error(message))
    },
    statusLabel(status) {
      return ['待审核', '待发货', '已发货', '已拒绝', '已取消'][Number(status)] || '未知'
    },
    addressLabel(address) {
      if (!address) return '-'
      return [address.real_name, address.phone, address.province, address.city, address.district, address.detail]
        .filter(Boolean)
        .join(' ')
    },
    skuLabel(sku) {
      if (!sku) return '-'
      if (sku.detail) {
        try {
          const detail = typeof sku.detail === 'string' ? JSON.parse(sku.detail) : sku.detail
          const values = Array.isArray(detail) ? detail : Object.keys(detail).map(key => detail[key])
          if (values.length) return values.join(' / ')
        } catch (e) {
          return sku.sku || String(sku.detail)
        }
      }
      return sku.sku || '-'
    },
    handleRequestPageChange(page) {
      this.requestQuery.page = page
      this.getRequests()
    },
    handleRequestSizeChange(limit) {
      this.requestQuery.page = 1
      this.requestQuery.limit = limit
      this.getRequests()
    }
  }
}
</script>

<style scoped lang="scss">
.sample-toolbar {
  display: flex;
  align-items: center;
  margin-bottom: 15px;
}
.sample-search {
  width: 360px;
  margin-right: 12px;
}
.tracking-content {
  max-height: 60vh;
  overflow: auto;
  white-space: pre-wrap;
  word-break: break-all;
}
</style>
