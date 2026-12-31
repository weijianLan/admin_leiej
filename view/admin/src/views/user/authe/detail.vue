<template>
  <div>
    <el-dialog
      title="用户认证"
      :visible.sync="dialogVisible"
      width="700px"
      v-if="dialogVisible"
    >
      <div v-loading="loading">
        <div class="description">
          <div class="title">用户认证信息</div>
          <div class="acea-row">
            <div class="description-term">认证类型：{{orderDatalist.account_type == 1 ? '个人':'公司'}}</div>
            <div class="description-term">{{ orderDatalist.account_type == 1 ? '名称' : '公司名称' }}：{{orderDatalist.account_name}}</div>
            <div v-if="orderDatalist.account_type == 1" class="description-term">个人身份证号：{{orderDatalist.id_card}}</div>
            <div class="description-term">税号：{{ orderDatalist.TFN }}</div>
            <div v-if="orderDatalist.account_type == 1" class="description-term">个人CURP：{{ orderDatalist.CURP }}</div>
            <div v-if="orderDatalist.account_type == 2" class="description-term">公司地址：{{ orderDatalist.company_address }}</div>
            <div class="description-term">联系人：{{ orderDatalist.contacts }}</div>
            <div class="description-term">联系人电话：（{{ orderDatalist.contacts_area }}）{{ orderDatalist.contacts_phone }}</div>
            <div class="description-term">联系人邮箱：{{ orderDatalist.contacts_email }}</div>
            <el-link :underline="false" v-if="orderDatalist.account_type == 2" type="primary" :href="orderDatalist.file_url">下载附件</el-link>
          </div>
          <el-divider />
          <el-form ref="ruleForm" :model="ruleForm" :rules="rules" label-width="80px" class="demo-ruleForm">
            <el-form-item label="审核状态" prop="status">
              <el-radio-group v-model="ruleForm.status">
                <el-radio :label="2">通过</el-radio>
                <el-radio :label="0">拒绝</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-form-item v-if="ruleForm.status===0" label="原因" prop="refusal">
              <el-input v-model="ruleForm.refusal" type="textarea" placeholder="请输入原因" />
            </el-form-item>
            <el-form-item>
              <el-button type="primary" @click="onSubmit">提交</el-button>
            </el-form-item>
          </el-form>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script>
import { userAudit } from '@/api/user'
export default {
  name: 'detail',
  data() {
    return {
      dialogVisible: false,
      loading: false,
      orderDatalist: {},
      rules: {
        status: [
          { required: true, message: '请选择审核状态', trigger: 'change' }
        ],
        refusal: [
          { required: true, message: '请填写拒绝原因', trigger: 'blur' }
        ]
      },
      ruleForm: {
        refusal: '',
        status: 1,
      },
    }
  },
  mounted() {
  },
  methods: {
    onSubmit() {
      this.$refs['ruleForm'].validate((valid) => {
        if (valid) {
          userAudit(this.orderDatalist.uid, {
            audit_status: this.ruleForm.status,
            audit_cause: this.ruleForm.refusal
          }).then(res => {
            this.$message.success(res.message)
            this.dialogVisible = false
            this.$parent.getList()
          }).catch(res => {
            this.$message.error(res.message)
          })
        } else {
          return false;
        }
      });
      
    },
  }
}
</script>

<style scoped lang="scss">
.title{
  margin-bottom: 16px;
  color: #17233d;
  font-weight: 500;
  font-size: 14px;
}
.description{
  &-term {
    display: table-cell;
    padding-bottom: 10px;
    line-height: 20px;
    width: 50%;
    font-size: 12px;
  }
}
.logistics{
  align-items: center;
  padding: 10px 0px;
  .logistics_img{
    width: 45px;
    height: 45px;
    margin-right: 12px;
    img{
      width: 100%;
      height: 100%;
    }
  }
  .logistics_cent{
    span{
      display: block;
      font-size: 12px;
    }
  }
}
.trees-coadd{
  width: 100%;
  height: 400px;
  border-radius: 4px;
  overflow: hidden;
  .scollhide{
    width: 100%;
    height: 100%;
    overflow: auto;
    margin-left: 18px;
    padding: 10px 0 10px 0;
    box-sizing: border-box;
    .content{
      font-size: 12px;
    }
    .time{
      font-size: 12px;
      color: #2d8cf0;
    }
  }
}
.scollhide::-webkit-scrollbar {
  display: none; /* Chrome Safari */
}

</style>
