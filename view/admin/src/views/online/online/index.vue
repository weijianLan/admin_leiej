<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="filter-container">
          <div class="demo-input-suffix acea-row">
            <span class="seachTiele">搜索：</span>
            <el-input v-model="tableFrom.keyword" @keyup.enter.native="getList" placeholder="请输入关键词" class="selWidth" size="small">
              <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
            </el-input>
          </div>
        </div>
        <el-button size="small" type="primary" @click="onAdd">添加合作方</el-button>
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        highlight-current-row
      >
        <el-table-column
          prop="online_id"
          label="ID"
          min-width="50"
        />
        <el-table-column
          prop="partner"
          label="合作方名称"
          min-width="100"
        />
        <el-table-column
          prop="code"
          label="合作编码"
          min-width="100"
        />
        <el-table-column
          prop="online_name"
          label="联系人名称"
          min-width="100"
        />
        <el-table-column
          prop="phone"
          label="联系方式"
          min-width="120"
        />
        <el-table-column
          prop="source"
          label="来源渠道"
          min-width="120"
        >
        <template slot-scope="scope">
          <span v-if="(scope.row.source == 1)">TikTok</span>
          <span v-if="(scope.row.source == 2)">Facebook</span>
          <span v-if="(scope.row.source == 3)">Twitter</span>
          <span v-if="(scope.row.source == 4)">Pinterest</span>
          <span v-if="(scope.row.source == 5)">Youtube</span>
          <span v-if="(scope.row.source == 6)">Instagram</span>
        </template>
        </el-table-column>
        <el-table-column
          prop="source_type"
          label="来源类型"
          min-width="120"
        >
        <template slot-scope="scope">
          <span v-if="(scope.row.source_type == 1)">网红</span>
          <span v-if="(scope.row.source_type == 2)">广告账户</span>
          <span v-if="(scope.row.source_type == 3)">代理商</span>
        </template>
        </el-table-column>
        <el-table-column
          prop="region"
          label="合作地区"
          min-width="120"
        >
        <template slot-scope="scope">
          <span v-if="(scope.row.region == 1)">墨西哥</span>
          <span v-if="(scope.row.region == 2)">巴西</span>
        </template>
        </el-table-column>
        <el-table-column
          label="状态"
          min-width="120"
        >
          <template slot-scope="scope">
            <el-switch
              v-model="scope.row.status"
              :active-value="1"
              :inactive-value="2"
              active-text="正常"
              inactive-text="停用"
              @change="onchangeIsShow(scope.row)"
            />
          </template>
        </el-table-column>

        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="120"
        />
        <el-table-column
          prop="remark"
          label="备注"
          min-width="120"
        />
        <el-table-column label="操作" min-width="100" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onEdit(scope.row.online_id)">编辑</el-button>
            <el-button type="text" size="small" @click="handleDelete(scope.row.online_id, scope.$index)">删除</el-button>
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
import { onlineListApi, onlineCreateApi, onlineUpdateApi, onlineDeleteApi, onlineStatuseApi } from '@/api/online'
import { roterPre } from '@/settings'
export default {
  name: 'OnlineOnline',
  data() {
    return {
      roterPre: roterPre,
      listLoading: true,
      tableData: {
        data: [],
        total: 0
      },
      tableFrom: {
        page: 1,
        limit: 20,
        keyword: ''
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
      onlineListApi(this.tableFrom).then(res => {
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
      this.$modalForm(onlineCreateApi()).then(() => this.getList())
    },
    // 编辑
    onEdit(id) {
      this.$modalForm(onlineUpdateApi(id)).then(() => this.getList())
    },
    // 删除
    handleDelete(id, idx) {
      this.$modalSure().then(() => {
        onlineDeleteApi(id).then(({ message }) => {
          this.$message.success(message)
          this.tableData.data.splice(idx, 1)
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    },
    onchangeIsShow(row) {
      onlineStatuseApi(row.online_id, row.status).then(({ message }) => {
        this.$message.success(message)
      }).catch(({ message }) => {
        this.$message.error(message)
      })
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
