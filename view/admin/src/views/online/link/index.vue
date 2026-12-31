<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline>
            <el-form-item label="合作方：">
              <el-select
                v-model="tableFrom.online_id"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList"
              >
                <el-option
                  v-for="item in merSelect"
                  :key="item.online_id"
                  :label="item.partner"
                  :value="item.online_id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="产品/分类ID：">
              <el-input v-model="tableFrom.product_id" type="number" @keyup.enter.native="getList" placeholder="请输入产品/分类ID" class="selWidth">
                <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
              </el-input>
            </el-form-item>
          </el-form>

        </div>
        <el-button size="small" type="primary" @click="onAdd">生成推广链接</el-button>
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        highlight-current-row
      >
        <el-table-column
          prop="link_id"
          label="ID"
          min-width="50"
        />
        <el-table-column
          prop="partner"
          label="合作方名称"
          min-width="100"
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
          prop="content"
          label="推广内容"
          min-width="100"
        />

        <el-table-column
            label="推广链接"
            min-width="120"
            sortable
          >
            <template slot-scope="{ row }">
              <div style="display: flex; align-items: center; gap: 8px;">
                <span style="flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                  {{ row.url }}
                </span>
                <el-button
                  type="text"
                  size="mini"
                  @click.stop="copyUrl(row.url)"
                  style="flex-shrink: 0;"
                >
                  复制
                </el-button>
              </div>
            </template>
        </el-table-column>
        <el-table-column
          prop="resource_platform"
          label="推广平台"
          min-width="120"
        >
        <template slot-scope="scope">
          <span v-if="(scope.row.resource_platform == 1)">TikTok</span>
          <span v-if="(scope.row.resource_platform == 2)">Facebook</span>
          <span v-if="(scope.row.resource_platform == 3)">Twitter</span>
          <span v-if="(scope.row.resource_platform == 4)">Pinterest</span>
          <span v-if="(scope.row.resource_platform == 5)">Youtube</span>
          <span v-if="(scope.row.resource_platform == 6)">Instagram</span>
        </template>
        </el-table-column>
        <el-table-column
          prop="create_time"
          label="创建时间"
          min-width="120"
          sortable
        />

        <el-table-column label="操作" min-width="100" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onEdit(scope.row.link_id)">编辑</el-button>
            <el-button type="text" size="small" @click="handleDelete(scope.row.link_id, scope.$index)">删除</el-button>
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
import { onlineLinkListApi, onlineLinkCreateApi, onlineLinkUpdateApi, onlineLinkDeleteApi, onlineLstApi } from '@/api/online'
export default {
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
        online_id: '',
        product_id: ''
      },
      imgList: [],
      fileList: []
    }
  },
  mounted() {
    this.getList()

    //
    onlineLstApi().then(res =>{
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
      onlineLinkListApi(this.tableFrom).then(res => {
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
    onImport(){
      this.dialog = true
    },
    // 添加
    onAdd() {
      this.$modalForm(onlineLinkCreateApi()).then(() => this.getList())
    },
    // 编辑
    onEdit(id) {
      this.$modalForm(onlineLinkUpdateApi(id)).then(() => this.getList())
    },
    // 删除
    handleDelete(id, idx) {
      this.$modalSure().then(() => {
        onlineLinkDeleteApi(id).then(({ message }) => {
          this.$message.success(message)
          this.tableData.data.splice(idx, 1)
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    },
    copyUrl(url) {
        // 方法1: 使用 Clipboard API (现代浏览器)
        if (navigator.clipboard) {
          navigator.clipboard.writeText(url)
            .then(() => {
              this.$message.success('链接已复制到剪贴板');
            })
            .catch(err => {
              console.error('复制失败:', err);
              this.$message.error('复制失败');
            });
        }
        // 方法2: 备用方法 (兼容旧浏览器)
        else {
          const textarea = document.createElement('textarea');
          textarea.value = url;
          document.body.appendChild(textarea);
          textarea.select();

          try {
            const successful = document.execCommand('copy');
            if (successful) {
              this.$message.success('链接已复制到剪贴板');
            } else {
              this.$message.error('复制失败');
            }
          } catch (err) {
            console.error('复制失败:', err);
            this.$message.error('复制失败');
          }

          document.body.removeChild(textarea);
        }
      },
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
