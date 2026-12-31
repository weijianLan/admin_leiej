<template>
  <div class="divBox">
    <el-card class="box-card">
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="small"
        highlight-current-row
      >
        <el-table-column
          label="用户认证人"
          prop="nickname"
        ></el-table-column>
        <el-table-column
          label="认证类型"
        >
          <template slot-scope="{row}">
            {{ row.account_type == 1 ? '个人' : '公司' }}
          </template>
        </el-table-column>
        <el-table-column
          label="联系人"
          prop="contacts"
        ></el-table-column>
        <el-table-column
          label="联系人电话"
          prop="contacts_phone"
        ></el-table-column>
        <el-table-column
          label="联系人邮箱"
          prop="contacts_email"
          min-width="150"
        ></el-table-column>
        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="150"
        />
        <el-table-column label="操作" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onCheck(scope.row)">审核</el-button>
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

    <!--审核详情-->
    <details-from ref="orderDetail" />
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
import {
  auditLstApi
} from '@/api/user'
import detailsFrom from "./detail";
export default {
  name: 'UserAuthe',
  components: { detailsFrom },
  data() {
    return {
      tableFrom: {
        page: 1,
        limit: 20
      },
      tableData: {
        data: [],
        total: 0
      },
      listLoading: true
    }
  },
  mounted() {
    this.getList()
  },
  methods: {
    // 列表
    getList() {
      this.listLoading = true
      auditLstApi(this.tableFrom).then(res => {
        this.tableData.data = res.data.list
        this.tableData.total = res.data.count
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
    // 编辑
    onCheck(row) {
      this.$refs.orderDetail.dialogVisible = true;
      this.$refs.orderDetail.orderDatalist = row;
    },
  }
}
</script>

<style scoped lang="scss">

</style>
