<template>
  <div class="divBox">
    <el-card class="box-card">
      <h3 class="title">达人入驻协议</h3>
      <el-form
        v-loading="fullscreenLoading"
        class="formValidate mt20"
        :model="formValidate"
        label-width="100px"
        @submit.native.prevent
      >
        <el-col :span="24">
          <el-form-item label="协议内容：">
            <el-tabs v-model="activeLanguage">
              <el-tab-pane label="西班牙语" name="spanish">
                <ueditor-from v-model="formValidate.content_spanish" :content="formValidate.content_spanish" style="width: 100%" />
              </el-tab-pane>
              <el-tab-pane label="英语" name="english">
                <ueditor-from v-model="formValidate.content_english" :content="formValidate.content_english" style="width: 100%" />
              </el-tab-pane>
              <el-tab-pane label="中文" name="chinese">
                <ueditor-from v-model="formValidate.content_chinese" :content="formValidate.content_chinese" style="width: 100%" />
              </el-tab-pane>
            </el-tabs>
          </el-form-item>
        </el-col>
        <el-form-item style="margin-top: 30px">
          <el-button type="primary" size="small" @click="previewAgreement">预览当前语言</el-button>
          <el-button type="primary" size="small" @click="handleSubmit">提交</el-button>
        </el-form-item>
      </el-form>
    </el-card>
    <el-dialog
      :visible.sync="previewVisible"
      :title="`达人入驻协议预览（${languageLabels[activeLanguage]}）`"
      width="600px"
      custom-class="agreement-dialog"
    >
      <div class="agreement-content" v-html="formValidate[`content_${activeLanguage}`]" />
    </el-dialog>
  </div>
</template>

<script>
import ueditorFrom from '@/components/ueditorFrom'
import { influencerAgreementApi, influencerAgreementSaveApi } from '@/api/influencer'

export default {
  name: 'InfluencerAgreement',
  components: { ueditorFrom },
  data() {
    return {
      fullscreenLoading: false,
      previewVisible: false,
      activeLanguage: 'spanish',
      languageLabels: {
        spanish: '西班牙语',
        english: '英语',
        chinese: '中文'
      },
      formValidate: {
        content_spanish: '',
        content_english: '',
        content_chinese: ''
      }
    }
  },
  mounted() {
    this.getInfo()
  },
  methods: {
    getInfo() {
      this.fullscreenLoading = true
      influencerAgreementApi().then(({ data }) => {
        this.formValidate = {
          content_spanish: data.content_spanish || '',
          content_english: data.content_english || '',
          content_chinese: data.content_chinese || ''
        }
        this.fullscreenLoading = false
      }).catch(({ message }) => {
        this.fullscreenLoading = false
        this.$message.error(message)
      })
    },
    previewAgreement() {
      if (!this.formValidate[`content_${this.activeLanguage}`]) {
        this.$message.warning(`请先填写${this.languageLabels[this.activeLanguage]}协议内容`)
        return
      }
      this.previewVisible = true
    },
    handleSubmit() {
      const missingLanguage = ['spanish', 'english', 'chinese'].find(language => {
        return !this.formValidate[`content_${language}`].trim()
      })
      if (missingLanguage) {
        this.$message.warning(`请填写${this.languageLabels[missingLanguage]}协议内容`)
        return
      }
      this.fullscreenLoading = true
      influencerAgreementSaveApi(this.formValidate).then(({ message }) => {
        this.fullscreenLoading = false
        this.$message.success(message)
      }).catch(({ message }) => {
        this.fullscreenLoading = false
        this.$message.error(message)
      })
    }
  }
}
</script>

<style scoped lang="scss">
.title {
  width: 90%;
  font-size: 18px;
  font-weight: bold;
  text-align: center;
}

.form-tip {
  margin-top: 6px;
  color: #909399;
  font-size: 12px;
}

.agreement-content {
  max-height: 65vh;
  overflow-y: auto;
  word-break: break-word;
}

.agreement-content ::v-deep img {
  max-width: 100%;
}
</style>
