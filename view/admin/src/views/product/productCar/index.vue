<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <!-- <el-button size="small" type="primary" @click="onAdd">添加商品标签</el-button> -->
        <el-date-picker
          v-model="times"
          type="daterange"
          :picker-options="pickerOptions"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
          align="right"
          format="yyyy年MM月dd日"
          value-format="yyyy-MM-dd"
          size="small"
          @change="changeTimes()">
        </el-date-picker>
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="small"
      >
        <el-table-column prop="cart_id" label="购物车ID" min-width="60" />
        <el-table-column prop="product_id" label="产品ID" min-width="60" />
        <el-table-column label="商品图片" min-width="150">
          <template slot-scope="{ row }">
            <div class="demo-image__preview">
              <el-image
                :src="row.product.image || row.productAttr.image"
                :preview-src-list="[row.product.image || row.productAttr.image]"
                style="margin: 0 5px;"
              />
            </div>
          </template>
        </el-table-column>
        <el-table-column label="产品名称" min-width="150">
          <template slot-scope="{ row }">
            {{ row.product.store_name || row.productAttr.store_name }}
          </template>
        </el-table-column>
        <el-table-column label="产品价格" min-width="60">
          <template slot-scope="{ row }">
            {{ row.product.price || row.productAttr.price }}
          </template>
        </el-table-column>
        <el-table-column prop="create_time" label="加购时间" min-width="150" />
        <el-table-column label="最后落地页" min-width="150">
          <template slot-scope="{ row }">
            {{ row.last_content}}
          </template>
        </el-table-column>
        <el-table-column label="广告参数" min-width="150">
          <template slot-scope="{ row }">
            {{ row.user.facebook_pixel || '' }}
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
import {
  productCart,
  labelCreateApi,
  labelUpdateApi,
  labelDeleteApi,
  labelStatusApi,
} from "@/api/product";
export default {
  name: "LabelList",
  data() {
    return {
      listLoading: true,
      tableData: {
        data: [],
        total: 0,
      },
      tableFrom: {
        page: 1,
        limit: 20,
      },
      times: ['', ''],
      pickerOptions: {
        shortcuts: [{
          text: '昨天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 1);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '过去七天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 7);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '过去30天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 30);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '过去90天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 90);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '过去365天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 365);
            picker.$emit('pick', [start, end]);
          }
        }]
      }
    };
  },
  mounted() {
    this.getList('');
  },
  methods: {
    changeTimes() {
      this.getList('');
    },
    // 列表
    getList(num) {
      this.listLoading = true;
      this.tableFrom.page = num ? num : this.tableFrom.page;
      let queryFrom = this.tableFrom;
      if(this.times[0] != ''){
        queryFrom = { ...this.tableFrom, startTime: `${this.times[0]} 00:00:00`, endTime: `${this.times[1]} 23:59:59`, }
      }
      productCart(queryFrom)
        .then((res) => {
          // console.log(res)
          this.tableData.data = res.data.list;
          this.tableData.total = res.data.count;
          this.listLoading = false;
        })
        .catch((res) => {
          this.listLoading = false;
          this.$message.error(res.message);
        });
    },
    pageChange(page) {
      this.tableFrom.page = page;
      this.getList('');
    },
    handleSizeChange(val) {
      this.tableFrom.limit = val;
      this.getList('');
    },
    // 添加
    onAdd() {
      this.$modalForm(labelCreateApi()).then(() => this.getList(''));
    },
    // 编辑
    onEdit(id) {
      this.$modalForm(labelUpdateApi(id)).then(() => this.getList(''));
    },
    // 删除
    handleDelete(id, idx) {
      this.$modalSure('确定删除该标签').then(() => {
        labelDeleteApi(id)
          .then(({ message }) => {
            this.$message.success(message);
            this.getList('');
          })
          .catch(({ message }) => {
            this.$message.error(message);
          });
      });
    },
    onchangeIsShow(row) {
      labelStatusApi(row.product_label_id, row.status)
        .then(({ message }) => {
          this.$message.success(message);
          this.getList('');
        })
        .catch(({ message }) => {
          this.$message.error(message);
        });
    },
  },
};
</script>

<style scoped lang="scss">
.selWidth {
  width: 300px !important;
}
</style>
