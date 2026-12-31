<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <el-button size="small" type="primary" @click="onAdd">添加模板</el-button>
      </div>
      <el-table
        :data="tableData.data"
        style="width: 100%"
        size="small"
        row-key="config_classify_id"
        default-expand-all
        v-loading="listLoading"
      >
        <el-table-column
          prop="id"
          label="ID"
          min-width="60"
        />
        <el-table-column
          prop="title"
          label="标题"
          min-width="150"
          :tree-props="{children: 'children', hasChildren: 'hasChildren'}"
        />
        <el-table-column
          prop="title_english"
          label="标题(英文)"
          min-width="150"
          :tree-props="{children: 'children', hasChildren: 'hasChildren'}"
        />
        <el-table-column
          prop="title_spanish"
          label="标题(西班牙语)"
          min-width="150"
          :tree-props="{children: 'children', hasChildren: 'hasChildren'}"
        />
		<el-table-column
          prop="template_id"
          label="模板ID"
          min-width="150"
          :tree-props="{children: 'children', hasChildren: 'hasChildren'}"
        />
        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="150"
        />

        <el-table-column label="操作" min-width="100" fixed="right">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onEdit(scope.row.id)">编辑</el-button>
            <el-button type="text" size="small" @click="handleDelete(scope.row.id, scope.$index)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>
    <el-dialog title="编辑" :visible.sync="dialogVisible" width="1000px" :before-close="handleClose" :append-to-body='append'>
      <el-form ref="formValidate" v-loading="fullscreenLoading" class="formValidate mt20" :rules="ruleValidate" :model="formValidate" label-width="156px" @submit.native.prevent>
        <el-form-item label="模板ID：" prop="template_id">
          <el-input v-model="formValidate.template_id" placeholder="请输入模板ID" />
        </el-form-item><el-form-item label="标题：" prop="title">
          <el-input v-model="formValidate.title" placeholder="请输入标题" />
        </el-form-item>
        <el-form-item label="标题(英文)：" prop="title_english">
          <el-input v-model="formValidate.title_english" placeholder="请输入标题(英文)" />
        </el-form-item>
        <el-form-item label="标题(西班牙语)：" prop="title_spanish">
          <el-input v-model="formValidate.title_spanish" placeholder="请输入标题(西班牙语)" />
        </el-form-item>
        <el-col :span="24">
          <el-form-item label="内容：">
            <ueditor-from v-model="formValidate.content" :content="formValidate.content" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="内容(英文)：">
            <ueditor-from v-model="formValidate.content_english" :content="formValidate.content_english" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="内容(西班牙语)：">
            <ueditor-from v-model="formValidate.content_spanish" :content="formValidate.content_spanish" />
          </el-form-item>
        </el-col>
        <el-form-item style="margin-top:30px;">
          <el-button type="primary" class="submission" size="small" @click="handleSubmit('formValidate')">保存</el-button>
        </el-form-item>
      </el-form>
    </el-dialog>

    <el-dialog title="添加模板" :visible.sync="addDialogVisible" width="1000px" :before-close="addHandleClose" :append-to-body='addappend'>
      <el-form ref="addFormValidate" v-loading="fullscreenLoading" class="addFormValidate mt20" :rules="ruleValidate" :model="addFormValidate" label-width="156px" @submit.native.prevent>
        <el-form-item label="模板ID：" prop="template_id">
          <el-input v-model="addFormValidate.template_id" placeholder="请输入模板ID" />
        </el-form-item><el-form-item label="标题：" prop="title">
          <el-input v-model="addFormValidate.title" placeholder="请输入标题" />
        </el-form-item>
        <el-form-item label="标题(英文)：" prop="title_english">
          <el-input v-model="addFormValidate.title_english" placeholder="请输入标题(英文)" />
        </el-form-item>
        <el-form-item label="标题(西班牙语)：" prop="title_spanish">
          <el-input v-model="addFormValidate.title_spanish" placeholder="请输入标题(西班牙语)" />
        </el-form-item>
        <el-col :span="24">
          <el-form-item label="内容：">
            <ueditor-from v-model="addFormValidate.content" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="内容(英文)：">
            <ueditor-from v-model="addFormValidate.content_english" />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="内容(西班牙语)：">
            <ueditor-from v-model="addFormValidate.content_spanish" />
          </el-form-item>
        </el-col>
        <el-form-item style="margin-top:30px;">
          <el-button type="primary" class="submission" size="small" @click="addHandleSubmit('addFormValidate')">提交</el-button>
        </el-form-item>
      </el-form>
    </el-dialog>
  </div>


</template>

<script>
import {
  createConfigEmailTemplateTable,
  updateConfigEmailTemplateTable,
  configEmailTemplateLst,
  emailTemplateDelApi,
  emailTemplateDetail,
  createTmailTemplate,
  updateTmailTemplate
} from '@/api/system'

import ueditorFrom from '@/components/ueditorFrom'
export default {
  name: 'EmailTemplate',
  components: {
    ueditorFrom
  },
  data() {
    return {
      tableData: {
        data: [],
        total: 0
      },
      Id: 0,
      append: true,
      addappend: true,
      listLoading: true,
      dialogVisible: false,
      addDialogVisible: false,
      fullscreenLoading: false,
      ruleValidate: {
        title: [{
          required: true,
          message: "请输入标题",
          trigger: "blur"
        },],
        title_english: [{
          required: true,
          message: "请输入标题(英文)",
          trigger: "blur"
        },],
        title_spanish: [{
          required: true,
          message: "请输入标题(西班牙语)",
          trigger: "blur"
        },],
        content: [{
          required: true,
          message: "请输入内容",
          trigger: "blur"
        },],
        content_english: [{
          required: true,
          message: "请输入内容(英文)",
          trigger: "blur"
        },],
        content_spanish: [{
          required: true,
          message: "请输入内容(西班牙语)",
          trigger: "blur"
        },]
      },
      formValidate: {
        template_id: '',
        content: '',
        content_english: '',
        content_spanish: '',
        title: '',
        title_english: '',
        title_spanish: '',
      },
      addFormValidate: {
        template_id: '',
        content: '',
        content_english: '',
        content_spanish: '',
        title: '',
        title_english: '',
        title_spanish: '',
      },
    }
  },
  mounted() {
    this.getList()
  },
  methods: {
    // 列表
    getList() {
      this.listLoading = true
      configEmailTemplateLst().then(res => {
        this.tableData.data = res.data.list
        this.tableData.total = res.data.count
        this.listLoading = false
      }).catch(res => {
        this.listLoading = false
        this.$message.error(res.message)
      })
    },
    pageChange(page) {
      this.tableData.page = page
      this.getList()
    },
    handleSizeChange(val) {
      this.tableData.limit = val
      this.getList()
    },
    onchangeIsShow(row) {
      changeConfigClassifyStatus(row.config_classify_id, row.status).then(({ message }) => {
        this.$message.success(message)
      }).catch(({ message }) => {
        this.$message.error(message)
      })
    },
    getInfo(id) {
      this.fullscreenLoading = true
      this.checkboxGroup = [];
      emailTemplateDetail(id).then(res => {
        const info = res.data
        this.formValidate = {
          template_id: info.template_id,
          content: info.content,
          content_english: info.content_english,
          content_spanish: info.content_spanish,
          title: info.title,
          title_english: info.title_english,
          title_spanish: info.title_spanish,
        }
        this.fullscreenLoading = false
        console.log(this.formValidate)
      }).catch(res => {
        this.$message.error(res.message)
        this.fullscreenLoading = false
      })
    },

    onEdit(id) {
      this.Id = id
      this.getInfo(id)
      this.dialogVisible = true
    },


    handleClose() {
      this.dialogVisible = false
    },

    addHandleClose() {
      this.addDialogVisible = false
    },

    // 添加
    onAdd() {
      this.addDialogVisible = true
      // this.$modalForm(createConfigEmailTemplateTable()).then(() => this.getList())
    },

    // 提交修改
    handleSubmit(name) {
      this.$refs[name].validate((valid) => {
        if(valid) {
          updateTmailTemplate(this.Id, this.formValidate).then(async res => {
            this.fullscreenLoading = false
            this.$message.success(res.message)
            this.dialogVisible = false
            this.getList('')
          }).catch(res => {
            this.fullscreenLoading = false
            this.$message.error(res.message)
          })
        } else {
          return false
        }
      })
    },

    addHandleSubmit(name) {
      this.$refs[name].validate((valid) => {
        if(valid) {
          createTmailTemplate(this.addFormValidate).then(async res => {
            this.fullscreenLoading = false
            this.$message.success(res.message)
            this.dialogVisible = false
            this.getList('')
          }).catch(res => {
            this.fullscreenLoading = false
            this.$message.error(res.message)
          })
        } else {
          return false
        }
      })
    },

    // 编辑
    // onEdit(id) {
    //   this.$modalForm(updateConfigEmailTemplateTable(id)).then(() => this.getList())
    // },
    // 删除
    handleDelete(id, idx) {
      this.$modalSure().then(() => {
        emailTemplateDelApi(id).then(({ message }) => {
          this.$message.success(message)
          this.getList()
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    }
  }
}
</script>

<style scoped lang="scss">
</style>
