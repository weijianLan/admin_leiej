<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline label-width="100px">
              <el-form-item label="时间选择：" class="width100" style="display: block;">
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
            <!-- <el-form-item label="审核状态：">
              <el-radio-group v-model="tableFrom.status" type="button" @change="getList(1)">
                <el-radio-button label="">全部 </el-radio-button>
                <el-radio-button label="0">待审核</el-radio-button>
                <el-radio-button label="1">通过</el-radio-button>
                <el-radio-button label="-1">不通过</el-radio-button>
              </el-radio-group>
            </el-form-item> -->

          </el-form>
        </div>
      </div>
      <el-table
        v-loading="listLoading"
        tooltip-effect="dark"
        :data="tableData.data"
        style="width: 100%"
        class="table"
      >
        <el-table-column prop="influencer_financial_id" label="ID" min-width="60"/>
        <el-table-column prop="name" label="达人名称" min-width="100"/>
        <el-table-column prop="financial_sn" label="流水单号" min-width="150"/>
        <el-table-column prop="money" label="提现金额（比索）" min-width="120"/>
        <el-table-column label="审核状态" min-width="120">
          <template slot-scope="scope">
            <span>{{ scope.row.status == 0 ? '待审核' : scope.row.status == 1 ? '通过' : '未通过' }}</span>
            <span v-if="scope.row.status === -1" style="font-size: 12px;">
              <br />
              原因：{{ scope.row.refusal }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="audit_time" label="审核时间" min-width="150" />
        <el-table-column label="转账状态" min-width="120">
          <template slot-scope="scope">
            <span>{{ scope.row.financial_status == 0 ? '未转账' : '已转账' }}</span>

          </template>
        </el-table-column>
        <el-table-column prop="payment_method" label="收款方式" min-width="100" />
        <el-table-column prop="create_time" label="创建时间" min-width="150"/>
        <el-table-column label="操作" min-width="180" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button v-if="scope.row.status == 0" type="text" size="small" @click="transferDetail(scope.row.influencer_financial_id)">审核</el-button>
            <el-button v-if="scope.row.status == 1 && scope.row.financial_status != 1" type="text" size="small" @click="transferDetail(scope.row.influencer_financial_id,1)">转账</el-button>
            <el-button v-if="scope.row.status == 1 && scope.row.financial_status == 1" type="text" size="small" @click="transferDetail(scope.row.influencer_financial_id,0)">转账信息</el-button>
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
    <!--转账信息-->
    <el-dialog :title="transferData.status == 0 ? '审核' :  '转账信息'" :visible.sync="dialogVisible" width="700px" v-if="dialogVisible">
        <div class="box-container">
            <div class="acea-row">
                <div class="list sp100"><label class="name">达人名称：</label>{{ transferData.name }}</div>
                <div class="list sp100"><label class="name">收款方式：</label>{{ transferData.payment_method }}</div>
                <div class="list sp100"><label class="name">开户银行：</label>{{ transferData.financial_account.bank }}</div>
                <div class="list sp100"><label class="name">银行账号：</label>{{ transferData.financial_account.bank_code }}</div>
                <div class="list sp100"><label class="name">开户户名：</label>{{ transferData.financial_account.name }}</div>
                <div class="list sp100"><label class="name">本次申请转账金额：</label><span class="font-red">{{ transferData.money }}</span></div>
                <div class="list sp100" v-if="transferData.status != 0"><label class="name">审核状态：</label>{{ transferData.status == 0 ? '待审核' : transferData.status == 1 ? '通过' : '未通过' }}</div>
                <div class="list sp100" v-if="transferData.status == 1"><label class="name">审核时间：</label>{{ transferData.audit_time }}</div>
                <div class="list sp100" v-if="transferData.status == -1"><label class="name">审核未通过原因：</label>{{ transferData.refusal }}</div>
                <el-form ref="ruleForm" class="demo-ruleForm" label-width="90px">
                    <el-form-item label="审核状态：" required v-if="transferData.status == 0">
                        <el-radio-group v-model="formValidate.status">
                            <el-radio :label="1" class="radio">通过</el-radio>
                            <el-radio :label="0">拒绝</el-radio>
                        </el-radio-group>
                    </el-form-item>
                    <el-form-item label="原因：" required v-if="formValidate.status == 0">
                        <el-input type="textarea" v-model="formValidate.refusal"></el-input>
                    </el-form-item>
                    <el-form-item label="转账凭证：" v-if="transferData.status == 1">
                        <div class="acea-row">
                            <div v-if="image.length > 0" v-for="(item,index) in image" :key="index" class="pictrue">
                                <img :src="item" @click="getPicture(item)"/>
                                <i class="el-icon-error btndel" @click="handleRemove(index)" />
                            </div>
                            <div v-if="transferData.financial_status != 1" class="upLoadPicBox" @click="modalPicTap('2')">
                                <div class="upLoad">
                                    <i class="el-icon-upload2" />
                                </div>
                            </div>
                        </div>
                    </el-form-item>
                    <el-form-item>
                        <el-button v-if="transferData.status == 0 && transferData.financial_status != 1" type="primary" @click="financialAudit(transferData.influencer_financial_id)">提交</el-button>
                        <el-button v-if="transferData.status == 1 && transferData.financial_status != 1" type="primary" @click="onSubmit(transferData.influencer_financial_id)">提交</el-button>
                    </el-form-item>
                </el-form>
            </div>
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

import { financialLstApi, financialDetailApi, financialUpdApi, financialAuditApi  } from '@/api/influencer'

export default {
  name: 'influencerTransfer',
  data() {
    return {
      type: '',
      tableData: {
        data: [],
        total: 0
      },
      arrivalStatusList: [
        { label: "已到账", value: 1 },
        { label: "未到账", value: 0 }
      ],
      listLoading: true,
      cardLists: [],
      image: [],
      formValidate: {
        status: 1,
        refusal: ''
      },
      approvalStatus: 0,
      tableFrom: {
        date: '',
        page: 1,
        limit: 20,
        keyword: '',
        status: ''
      },
      orderChartType: {},
      timeVal: [],
      fromList: {
        title: '选择时间',
        custom: true,
        fromTxt: [
          { text: '全部', val: '' },
          { text: '今天', val: 'today' },
          { text: '昨天', val: 'yesterday' },
          { text: '最近7天', val: 'lately7' },
          { text: '最近30天', val: 'lately30' },
          { text: '本月', val: 'month' },
          { text: '本年', val: 'year' }
        ]
      },
      tableFromLog: {
        page: 1,
        limit: 20
      },
      tableDataLog: {
        data: [],
        total: 0
      },
      loading: false,
      dialogVisible: false,
      pictureVisible: false,
      pictureUrl: '',
      transferData: {
        financial_account: {}
      },
    }
  },
  mounted() {
    this.getList(1);
  },

  methods: {

    // 转账信息
    transferDetail(id,num){
        if(num) this.image = []
        financialDetailApi(id).then(res => {
          this.listLoading = false;
          this.dialogVisible = true;
          this.transferData = res.data
          this.formValidate.status = res.data.status
          if(num){
            this.image = []
          }else{
             this.image = res.data.image
          }
        })
        .catch(res => {
          this.listLoading = false;
          this.$message.error(res.message)
        })

    },
    //获取支付二维码
    getPicture(url){
        this.pictureVisible = true;
        this.pictureUrl = url;
    },

    // 转账提交
    onSubmit(id){
        if(this.image == 0){
            return this.$message.error('请上传转账凭证！')
        }else{
            financialUpdApi(id,{image: this.image}).then(res => {
                this.$message.success(res.message)
                this.dialogVisible = false;
                this.getList(1);
            }).catch(res => {
                this.$message.error(res.message)
            })
        }

    },
    // 审核
    financialAudit(id){
        let parmas = {
            status: this.formValidate.status == 0 ? -1 : 1,
            refusal: this.formValidate.refusal
        }
        financialAuditApi(id,parmas).then(res => {
         this.listLoading = false;
         this.$message.success(res.message);
         this.dialogVisible = false;
         this.getList(1);
        }).catch(res => {
          this.listLoading = false;
          this.$message.error(res.message)
        })

    },
     // 点击商品图
    modalPicTap(tit, num, i) {
        const _this = this;
        const attr = [];
        this.$modalUpload(function (img) {
            if (tit === "2" && !num) {
                img.map((item) => {
                    attr.push(item.attachment_src);
                     _this.image.push(item);
                    if(_this.image.length > 6){
                        _this.image.length = 6
                    }
                });
            }
        }, tit);
    },
    handleRemove(i) {
        this.image.splice(i, 1);
    },

    // 选择时间
    selectChange(tab) {
      this.tableFrom.date = tab
      this.timeVal = []
      this.getList(1)
    },
    // 具体日期
    onchangeTime(e) {
      this.timeVal = e
      this.tableFrom.date = e ? this.timeVal.join('-') : ''
      this.getList(1)
    },

    // 列表
    getList(num) {
      this.listLoading = true
      this.tableFrom.page = num ? num : this.tableFrom.page;
      financialLstApi(this.tableFrom)
        .then(res => {
          this.tableData.data = res.data.list
          this.tableData.total = res.data.count
          this.listLoading = false
        })
        .catch(res => {
          this.$message.error(res.message)
          this.listLoading = false
        })
    },
    pageChange(page) {
      this.tableFrom.page = page
      this.getList()
    },
    handleSizeChange(val) {
      this.tableFrom.limit = val
      this.getList()
    },

    handleClose() {
      this.dialogLogistics = false
    },
  }
}
</script>

<style lang="scss" scoped>
::v-deep .el-dialog__title{
  font-weight: bold;
}
.selWidth {
  width: 300px;
}
.el-dropdown-link {
  cursor: pointer;
  color: #409eff;
  font-size: 12px;
}
.el-icon-arrow-down {
  font-size: 12px;
}

.tabBox_tit {
  width: 60%;
  font-size: 12px !important;
  margin: 0 2px 0 10px;
  letter-spacing: 1px;
  padding: 5px 0;
  box-sizing: border-box;
}
.pictrue {
    width: 60px;
    height: 60px;
    border: 1px dotted rgba(0, 0, 0, 0.1);
    margin-right: 10px;
    position: relative;
    cursor: pointer;
    img {
        width: 100%;
        height: 100%;
    }
}
.btndel {
    position: absolute;
    z-index: 1;
    width: 20px !important;
    height: 20px !important;
    left: 46px;
    top: -4px;
}
.box-container {
  overflow: hidden;
  padding: 0 10px;
}
.box-container .title{
  margin: 15px 0 10px;
  color: #333;
  font-weight: bold;
  border-bottom: 1px solid #dfe6ec;
}

.box-container .list {
  float: left;
  line-height: 40px;
}
.box-container .list .info{
  display: block;
  .el-textarea{
   margin-top: 10px;
  }
}
.box-container .list.image {
  margin: 20px 0;
  position: relative;
}
.box-container .list.image img {
  position: absolute;
  top: -20px;
}
.box-container .sp {
  width: 50%;
}
.box-container .sp3 {
  width: 33.3333%;
}
.box-container .sp100 {
  width: 100%;
}
.box-container .list .name {
  align-items: center;
  display: inline-block;
//   width: 130px;
  color: #606266;
  text-align: right;
}
.acea-row{
  margin-bottom: 25px;
}
.pictures{
    width: 100%;
    max-width: 100%;
}
</style>
