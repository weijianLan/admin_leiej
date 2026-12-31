<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline>
            <el-form-item label="物流公司：">
              <el-select
                v-model="tableFrom.express_id"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList"
              >
                <el-option
                  v-for="item in merSelect"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="地区：">
              <el-select
                v-model="tableFrom.mexico_id"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList"
              >
                <el-option
                  v-for="item in merSelect2"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="重量：">
              <el-input v-model="tableFrom.keyword" type="number" @keyup.enter.native="getList" placeholder="请输入重量" class="selWidth">
                <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
              </el-input>
            </el-form-item>
          </el-form>
          <!-- <div class="demo-input-suffix acea-row">
            <span class="seachTiele">搜索：</span>
            <el-input v-model="tableFrom.keyword" @keyup.enter.native="getList" placeholder="请输入物流公司名称或者编码" class="selWidth" size="small">
              <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
            </el-input>
          </div>
          <div class="demo-input-suffix acea-row">
            <span class="seachTiele">搜索：</span>
            <el-input v-model="tableFrom.keyword" @keyup.enter.native="getList" placeholder="请输入物流公司名称或者编码" class="selWidth" size="small">
              <el-button slot="append" icon="el-icon-search" class="el-button-solt" size="small" @click="getList"/>
            </el-input>
          </div> -->
        </div>
        <el-button size="small" type="primary" @click="onAdd">添加物流价格</el-button>
        <el-button size="small" type="primary" @click="onImport">导入</el-button>
        <!-- <el-button size="small" type="primary" @click="onSync">同步物流公司</el-button> -->
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        highlight-current-row
      >
        <el-table-column
          prop="id"
          label="ID"
          min-width="50"
        />
        <el-table-column
          label="物流公司名称"
          min-width="100"
        >
          <template slot-scope="{ row }">
            {{row.express.name}}
          </template>
        </el-table-column>
        <el-table-column
          label="地区"
          min-width="100"
        >
          <template slot-scope="{ row }">
            {{row.mexicoArea.name}}
          </template>
        </el-table-column>
        <el-table-column
          prop="weight"
          label="重量/KG"
          min-width="120"
        />
        <el-table-column
          prop="money"
          label="金额（MXN$）"
          min-width="120"
          sortable
        />
        <!-- <el-table-column
          label="是否显示"
          min-width="120"
        >
          <template slot-scope="scope">
            <el-switch
              v-model="scope.row.is_show"
              :active-value="1"
              :inactive-value="0"
              active-text="显示"
              inactive-text="隐藏"
              @change="onchangeIsShow(scope.row)"
            />
          </template>
        </el-table-column> -->
        <el-table-column label="操作" min-width="100" fixed="right" align="center">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="onEdit(scope.row.id)">编辑</el-button>
            <el-button type="text" size="small" @click="handleDelete(scope.row.id, scope.$index)">删除</el-button>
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

    <el-dialog title="导入" :visible.sync="dialog" width="50%" :close-on-click-modal="false">
			<div style="min-height: 40vh">
				<el-upload drag list-type="picture" class="upload-demo" ref="upload" accept=".xlsx" :headers="headers"
					:action="upload" :on-remove="handleRemove" :on-change="handleChange" :file-list="fileList"
					:auto-upload="false">
					<i class="el-icon-upload"></i>
					<div class="el-upload__text" style="line-height: 40px">
						将文件拖到此处，或<em>点击上传</em>
					</div>
					<div slot="tip" class="el-upload__tip">只能上传xlsx文件！</div>
				</el-upload>
			</div>
			<div slot="footer" class="dialog-footer">
				<el-button type="primary" size="mini" @click="determine">确定</el-button>
				<el-button size="mini" @click="cannel">取消</el-button>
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
import { moneyListApi, moneyCreateApi, moneyUpdateApi, moneyDeleteApi, mexicoLstApi, expressLstApi, importExpressApi } from '@/api/freight'
export default {
  data() {
    return {
      dialog: false,
      merSelect: [],
      merSelect2: [],
      listLoading: true,
      tableData: {
        data: [],
        total: 0
      },
      tableFrom: {
        page: 1,
        limit: 20,
        keyword: '',
        express_id: '',
        mexico_id: ''
      },
      imgList: [],
      fileList: []
    }
  },
  mounted() {
    this.getList()

    //
    expressLstApi().then(res =>{
      this.merSelect = res.data
    })

    //
    mexicoLstApi().then(res =>{
      this.merSelect2 = res.data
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
    determine() {
      if (this.fileList.length == 0) {
        return this.$message.warning("请选取文件");
      }
      var formData = new FormData();
      formData.append("file", this.fileList[0].raw);
      importExpressApi(formData).then((res) => {
        this.$message.success("导入成功");
        this.cannel();
      });
    },
    cannel() {
      this.dialog = false;
      this.fileList = [];
      this.getList();
    },
    // 列表
    getList() {
      this.listLoading = true
      moneyListApi(this.tableFrom).then(res => {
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
      this.$modalForm(moneyCreateApi()).then(() => this.getList())
    },
    //同步物流公司
    // onSync(){
    //     syncExpressApi().then(res => {
    //         this.$message.success(res.message)
    //     }).catch(res => {
    //         this.$message.error(res.message)
    //     })
    // },
    // 编辑
    onEdit(id) {
      this.$modalForm(moneyUpdateApi(id)).then(() => this.getList())
    },
    // 删除
    handleDelete(id, idx) {
      this.$modalSure().then(() => {
        moneyDeleteApi(id).then(({ message }) => {
          this.$message.success(message)
          this.tableData.data.splice(idx, 1)
        }).catch(({ message }) => {
          this.$message.error(message)
        })
      })
    },
    // onchangeIsShow(row) {
    //   expressStatuseApi(row.id, row.is_show).then(({ message }) => {
    //     this.$message.success(message)
    //   }).catch(({ message }) => {
    //     this.$message.error(message)
    //   })
    // }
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
