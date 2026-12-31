<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline>
            <el-form-item label="时间选择：" class="width100">
              <el-radio-group
                v-model="tableFrom.date"
                type="button"
                class="mr20"
                size="small"
                @change="selectChange(tableFrom.date)"
              >
                <el-radio-button
                  v-for="(item,i) in fromList.fromTxt"
                  :key="i"
                  :label="item.val"
                >{{ item.text }}</el-radio-button>
              </el-radio-group>
              <el-date-picker
                v-model="timeVal"
                value-format="yyyy/MM/dd"
                format="yyyy/MM/dd"
                size="small"
                type="daterange"
                placement="bottom-end"
                placeholder="自定义时间"
                style="width: 250px;"
                @change="onchangeTime"
              />
            </el-form-item>
          </el-form>

        </div>
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        highlight-current-row
      >
        <el-table-column
          prop="order_id"
          label="订单ID"
          min-width="60"
        />
        <el-table-column
          prop="order_sn"
          label="订单编号"
          min-width="120"
        />
        <el-table-column
          prop="attribution_type"
          label="归因类型"
          min-width="90"
        >
          <template slot-scope="scope">
            {{ Number(scope.row.attribution_type) === 2 ? '优惠码' : '推广链接' }}
          </template>
        </el-table-column>

        <el-table-column
            prop="pay_price"
            label="订单金额"
            min-width="80"
          />
        <el-table-column
          prop="commission_rate"
          label="佣金比例"
          min-width="80"
        >
        <template slot-scope="scope">
          <span style="display: block;" v-text="scope.row.commission_rate + '%'" />
        </template>
        </el-table-column>
        <el-table-column
            prop="commission_money"
            label="佣金金额"
            min-width="80"
          />
          <el-table-column
            prop="settle_status"
            label="入账状态"
            min-width="80"
          >
          <template slot-scope="scope">
            <span v-if="(scope.row.settle_status == 1)" style="display: block;" >已入账</span>
            <span v-else-if="(scope.row.settle_status == 2)" style="display: block;" >结算中</span>
            <span v-else-if="(scope.row.settle_status == 3)" style="display: block;" >已退款</span>
            <span v-else style="display: block;" >待支付</span>
          </template>
          </el-table-column>
        <el-table-column
          prop="product_id"
          label="产品ID"
          min-width="80"
        />
        <el-table-column
          prop="channel"
          label="来源"
          min-width="80"
        >
          <template slot-scope="scope">
            <span v-if="(scope.row.settle_status == 1)" style="display: block;" >已入账</span>
            <span v-else-if="(scope.row.settle_status == 2)" style="display: block;" >结算中</span>
            <span v-else-if="(scope.row.settle_status == 3)" style="display: block;" >已退款</span>
            <span v-else style="display: block;" >待支付</span>
          </template>
          </el-table-column>
        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="140"
        />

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
import { commissionListApi } from '@/api/influencer'
import { fromList } from "@/libs/constants.js";

export default {
  name: 'commissionDetail',
  props: {
    influencer_link_id: {
      type: Number,
      default: null
    },
    influencer_id: {
      type: Number,
      default: null
    }
  },
  data() {
    return {
      dialog: false,
      merSelect: [],
      listLoading: true,
      tableData: {
        data: [],
        total: 0
      },
      tableFrom: {
        page: 1,
        limit: 20,
        influencer_link_id: '',
        influencer_id: '',
        attribution_type: '',
        date: ""
      },
      imgList: [],
      fileList: [],
      fromList: fromList,
      timeVal: []
    }
  },
  mounted() {
    if (this.influencer_link_id) {
      this.tableFrom.influencer_link_id = this.influencer_link_id;
    } else if (this.influencer_id) {
      this.tableFrom.influencer_id = this.influencer_id;
      this.tableFrom.attribution_type = 2;
    }
    this.getList()
    //
    commissionListApi().then(res =>{
      this.merSelect = res.data
    })
  },
  methods: {
    handleRemove(file, fileList) {
      this.fileList = fileList;
    },
    handleChange(file, fileList) {
      let num = fileList.length;
      if (num > 1) {
        this.fileList = [fileList[num - 1]];
      } else {
        this.fileList = fileList;
      }
    },
    cannel() {
      this.dialog = false;
      this.fileList = [];
      this.getList();
    },
    // 列表
    getList() {
      this.listLoading = true
      commissionListApi(this.tableFrom).then(res => {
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
    // 选择时间
    selectChange(tab) {
      this.tableFrom.date = tab;
      this.tableFrom.page = 1;
      this.timeVal = [];
      this.getList();
    },
    // 具体日期
    onchangeTime(e) {
      this.timeVal = e;
      this.tableFrom.date = e ? this.timeVal.join("-") : "";
      this.tableFrom.page = 1;
      this.getList();
    },
    pageChange(page) {
      this.tableFrom.page = page
      this.getList()
    },
    handleSizeChange(val) {
      this.tableFrom.limit = val
      this.getList()
    },
    onImport(){
      this.dialog = true
    }
  }
}
</script>

<style scoped lang="scss">
  .selWidth{
    width: 350px;
  }
  .seachTiele{
    line-height: 35px;
  }
</style>
