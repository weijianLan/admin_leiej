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
          prop="commission_id"
          label="ID"
          min-width="50"
        />
        <el-table-column
          prop="partner"
          label="合作方名称"
          min-width="100"
        />

        <el-table-column
            prop="order_amount"
            label="订单金额"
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
            prop="commission_amount"
            label="佣金金额"
            min-width="100"
          />
          <el-table-column
            prop="order_pay_status"
            label="订单状态"
            min-width="50"
          >
          <template slot-scope="scope">
            <span v-if="(scope.row.order_pay_status == 1)" style="display: block;" >已支付</span>
            <span v-else-if="(scope.row.refund_status == 2)" style="display: block;" >已退款</span>
            <span v-else style="display: block;" >未支付</span>
          </template>
          </el-table-column>
        <el-table-column
          prop="product_id"
          label="产品ID"
          min-width="80"
        />
        <el-table-column
          prop="order_id"
          label="订单ID"
          min-width="80"
        />
        <el-table-column
          prop="order_sn"
          label="订单编号"
          min-width="80"
        />
        <el-table-column
          prop="real_name"
          label="收货人"
          min-width="80"
        />
        <el-table-column
          prop="source"
          label="来源"
          min-width="100"
        />

        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="120"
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
import { commissionListApi } from '@/api/online'
import { fromList } from "@/libs/constants.js";

export default {
  name: 'OnlineDetail',
  props: {
    link_id: {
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
        link_id: '',
        date: ""
      },
      imgList: [],
      fileList: [],
      fromList: fromList,
      timeVal: []
    }
  },
  mounted() {
    if (this.link_id) {
      this.tableFrom.link_id = this.link_id;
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
