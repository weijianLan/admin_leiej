<template>
  <div class="divBox">
    <el-card class="box-card">
      <h3 class="title">商户风险设置</h3>
      <el-form
        ref="formValidate"
        v-loading="fullscreenLoading"
        class="formValidate mt20"
        :model="formValidate"
        label-width="150px"
        @submit.native.prevent
      >
        <el-form-item label="预警订单数：">
          <el-input v-model="formValidate.sys_merchant_order_warning" />
        </el-form-item>
        <el-form-item label="预警金额：">
          <el-input v-model="formValidate.sys_merchant_order_money" />
        </el-form-item>
        <el-form-item label="预警退款率(%)：">
          <el-input v-model="formValidate.sys_merchant_refund_percent" />
        </el-form-item>
        <el-form-item style="margin-top:30px;">
          <el-button type="primary" class="submission" size="small" @click="handleSubmit('formValidate')">提交</el-button>
        </el-form-item>
      </el-form>
    </el-card>
  </div>
</template>

<script>
import { merchantSetInfo, merchantSetUpdate } from '@/api/merchant'

export default {
  name: 'ProductExamine1',
  data() {
    return {
      modals: false,
      props: {
        emitPath: false
      },
      formValidate: {
        sys_merchant_order_money: '',
        sys_merchant_order_warning: '',
        sys_merchant_refund_percent: ''
      },
      content: '',
      fullscreenLoading: false
    }
  },
  mounted() {
    this.getInfo()
  },
  methods: {
    getInfo() {
      this.fullscreenLoading = true
      merchantSetInfo()
        .then(res => {
          const info = res.data
          // 使用三元运算符兼容旧版浏览器，同时保留 0 值
          Object.assign(this.formValidate, {
            sys_merchant_order_money: info.sys_merchant_order_money !== undefined && info.sys_merchant_order_money !== null ? info.sys_merchant_order_money : '',
            sys_merchant_order_warning: info.sys_merchant_order_warning !== undefined && info.sys_merchant_order_warning !== null ? info.sys_merchant_order_warning : '',
            sys_merchant_refund_percent: info.sys_merchant_refund_percent !== undefined && info.sys_merchant_refund_percent !== null ? info.sys_merchant_refund_percent : ''
          })
          this.fullscreenLoading = false
        })
        .catch(res => {
          this.$message.error(res.message)
          this.fullscreenLoading = false
        })
    },

    handleSubmit(name) {
      const { sys_merchant_order_money, sys_merchant_order_warning, sys_merchant_refund_percent } = this.formValidate
      if (sys_merchant_order_money === '' || sys_merchant_order_money === null || sys_merchant_order_money === undefined) {
        this.$message.warning('请输预警金额！')
        return
      }
      if (sys_merchant_order_warning === '' || sys_merchant_order_warning === null || sys_merchant_order_warning === undefined) {
        this.$message.warning('请输入预警数量！')
        return
      }
      if (sys_merchant_refund_percent === '' || sys_merchant_refund_percent === null || sys_merchant_refund_percent === undefined) {
        this.$message.warning('请输入冻结金额(%)！')
        return
      }
      this.fullscreenLoading = true
      merchantSetUpdate(this.formValidate)
        .then(res => {
          this.fullscreenLoading = false
          this.$message.success(res.message)
        })
        .catch(res => {
          this.fullscreenLoading = false
          this.$message.error(res.message)
        })
    },
    previewProtol() {
      this.modals = true
    }
  }
}
</script>

<style scoped lang="scss">
.dialog-scustom,
.addDia {
  min-width: 400px;
  height: 900px;
  .el-dialog {
    width: 400px;
  }
  h3 {
    color: #333;
    font-size: 16px;
    text-align: center;
    font-weight: bold;
    margin: 0;
  }
}
.title {
  font-weight: bold;
  font-size: 18px;
  text-align: center;
  width: 90%;
}
.agreement {
  width: 350px;
  margin: 0 auto;
  box-shadow: 1px 5px 5px 2px rgba(0, 0, 0, 0.2);
  padding: 26px;
  border-radius: 15px;
  .content {
    height: 600px;
    overflow-y: scroll;
    ::v-deep p {
      font-size: 13px;
      line-height: 22px;
    }
  }
  ::v-deep img {
    max-width: 100%;
  }
  p {
    text-align: justify;
  }
}
::-webkit-scrollbar {
  width: 10px;
  height: 10px;
}
::-webkit-scrollbar-track {
  background-color: transparent;
  border-radius: 3px;
}
</style>
