<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline>
            <el-form-item label="达人：">
              <el-select
                v-model="tableFrom.influencer_id"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList"
              >
                <el-option
                  v-for="item in merSelect"
                  :key="item.influencer_id"
                  :label="item.name"
                  :value="item.influencer_id"
                />
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button size="small" :disabled="!tableFrom.influencer_id" @click="onInfluencerDetails(tableFrom.influencer_id)">优惠码绩效</el-button>
            </el-form-item>

            <el-form-item label="关键词：">
              <el-input v-model="tableFrom.keyword" @keyup.enter.native="getList" placeholder="请输入关键字" class="selWidth">
                <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
              </el-input>
            </el-form-item>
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
          prop="influencer_link_id"
          label="推广ID"
          min-width="100"
        />
        <el-table-column
          prop="link_code"
          label="推广码"
          min-width="100"
        />
        <el-table-column
          prop="name"
          label="达人名称"
          min-width="100"
        />

        <el-table-column
          prop="utm_source"
          label="推广平台"
          min-width="120"
        />

        <el-table-column
          prop="visit_count"
          label="访问次数"
          min-width="100"
            sortable
        />
        <el-table-column
          prop="cart_count"
          label="加购次数"
          min-width="100"
            sortable
        />
        <el-table-column
          prop="cart_num"
          label="加购数量"
          min-width="100"
            sortable
        />
        <el-table-column
          prop="pay_price"
          label="订单金额"
          min-width="100"
            sortable
        />
        <el-table-column
          prop="order_count"
          label="订单数"
          min-width="100"
            sortable
        />
        <el-table-column
          prop="pay_order_count"
          label="已支付数量"
          min-width="120"
            sortable
        />
        <el-table-column
          prop="unpay_order_count"
          label="未支付数量"
          min-width="120"
            sortable
        />
        <el-table-column
            prop="pay_amount"
            label="已支付金额"
            min-width="120"
            sortable
        />
        <el-table-column
            prop="unpay_amount"
            label="未支付金额"
            min-width="120"
            sortable
        />
        <el-table-column
          prop="conversion_rate"
          label="转化率"
          min-width="120"
        >
        <template slot-scope="scope">
          <span style="display: block;" v-text="scope.row.conversion_rate + '%'" />
        </template>
        </el-table-column>
        <el-table-column
            prop="refund_order_count"
            label="退款订单数"
            min-width="120"
        />
        <el-table-column
            prop="refund_amount"
            label="退款金额"
            min-width="120"
        />
        <el-table-column
          prop="commission_rate"
          label="佣金比例"
          min-width="120"
        >
        <template slot-scope="scope">
          <span style="display: block;" v-text="scope.row.commission_rate + '%'" />
        </template>
        </el-table-column>
        <el-table-column
            prop="commission_money"
            label="佣金金额"
            min-width="120"
        />

        <el-table-column label="操作" min-width="100" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onDetails(scope.row.influencer_link_id)">绩效详情</el-button>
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
    <el-dialog v-if="influencer_link_id || influencer_id" title="绩效详情" :visible.sync="visibleDetail" width="1000px" :before-close="Close">
        <commission-detail v-if="visibleDetail" ref="commissionDetail" :influencer_link_id="influencer_link_id" :influencer_id="influencer_id" />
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
import { commissionApi,influencerLstApi,commissionLstApi } from '@/api/influencer'
import { fromList } from "@/libs/constants.js";
import commissionDetail from './commissionDetail';

export default {
  name: 'influencerOrderList',
  components: {
      commissionDetail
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
        influencer_id: '',
        keyword: '',
        date: ""
      },
      imgList: [],
      fileList: [],
      fromList: fromList,
      timeVal: [],
      visibleDetail: false,
      influencer_link_id: '',
      influencer_id: ''
    }
  },
  mounted() {
    this.getList()
    //
    influencerLstApi().then(res =>{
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
      commissionApi(this.tableFrom).then(res => {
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
    },
    onDetails(id) {
      this.influencer_link_id = id
      this.influencer_id = ''
      this.visibleDetail = true
    },
    onInfluencerDetails(id) {
      this.influencer_link_id = ''
      this.influencer_id = id
      this.visibleDetail = true
    },
    Close() {
      this.visibleDetail = false
      this.influencer_link_id = ''
      this.influencer_id = ''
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
