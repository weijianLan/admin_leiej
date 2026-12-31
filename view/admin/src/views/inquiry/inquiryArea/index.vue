<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form :inline="true">
            <el-form-item label="时间选择：" class="mr10" style="width: 100%">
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
                style="width: 260px;"
                @change="onchangeTime"
              />
            </el-form-item>
            <el-form-item label="产品名称：" class="mr10">
              <el-input
                v-model="tableFrom.keyword"
                @keyup.enter.native="getList(1)"
                placeholder="请输入产品名称搜索"
                class="selWidth"
                size="small"
              >
                <el-button slot="append" icon="el-icon-search" size="small" class="el-button-solt" @click="getList(1)" />
              </el-input>
            </el-form-item>
          </el-form>
        </div>
      </div>
      <el-table v-loading="listLoading" :data="tableData.data" style="width: 100%" size="mini" @rowclick.stop="closeEdit" :row-class-name="tableRowClassName">
        <el-table-column align="center" label="产品名称" min-width="60">
          <template scope="scope">
            <span>{{ scope.row.name }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="产品类型" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.category_name }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="产品描述" min-width="200">
          <template scope="scope">
            <span>{{ scope.row.description }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="需求数量" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.number }}{{scope.row.unit_id}}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="单价上线" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.price }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="截止日期" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.deadline }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="联系人" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.link_name }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="邮箱" min-width="50">
          <template scope="scope">
            <span>{{ scope.row.email }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="参考图片" min-width="120">
          <template slot-scope="scope">
            <div class="demo-image__preview">
              <el-image
                v-for="(item,index) in scope.row.images"
                style="width: 36px; height: 36px"
                :src="item"
                :preview-src-list="scope.row.images"
              />
            </div>
          </template>
        </el-table-column>
        <el-table-column align="center" label="发布时间" min-width="60" prop="create_time" />
        <el-table-column align="center" label="操作" min-width="80" fixed="right">
          <template slot-scope="scope">
            <!-- <el-button type="text" size="small" @click="handleReplayLst(scope.row.id)">查看回复</el-button> -->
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
    <!--询盘回复-->
    <el-dialog title="询盘回复" width="1000px" :visible.sync="dialogTableVisible">
      <el-table key="isIndex" v-loading="loadingChat" :data="tableChatData.data">
        <el-table-column align="center" label="商家名称" min-width="100">
          <template scope="scope">
            <span>{{ scope.row.mer_name }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="商品地址" min-width="100">
          <template scope="scope">
            <span>{{ scope.row.mer_price }}</span>
          </template>
        </el-table-column>
        <el-table-column align="center" label="回复时间" min-width="100">
          <template scope="scope">
            <span>{{ scope.row.create_time }}</span>
          </template>
        </el-table-column>
      </el-table>
      <div class="block">
        <el-pagination
          :page-sizes="[20, 40, 60, 80]"
          :page-size="tableFrom.limit"
          :current-page="tableFrom.page"
          layout="total, sizes, prev, pager, next, jumper"
          :total="tableChatData.total"
          @size-change="handleSizeChangeChat"
          @current-change="pageChangeChat"
        />
      </div>
    </el-dialog>
  </div>
</template>

<script>
import {
  inquiryLstApi,
  inquiryDeleteApi,
  inquiryReplayApi,
  inquiryReplayLstApi} from "@/api/inquiry";
import { fromList } from "@/libs/constants.js";
export default {
  name: "StoreComment",
  data() {
    return {
      fromList: fromList,
      tableData: {
        data: [],
        total: 0,
      },
      listLoading: true,
      tableFrom: {
        page: 1,
        limit: 20,
        type:'1',
        date: "",
        keyword: "",
      },
      timeVal: [],
      props: {},
      tabClickIndex: '',

      isChat: false,
      loadingChat: false,
      dialogTableVisible: false,
      tableChatFrom: {
        page: 1,
        limit: 8
      },
      tableChatData: {
        data: [],
        total: 0
      },
      inquiryId: 0
    };
  },
  mounted() {
    this.getList(1);
  },
  methods: {
    // 把每一行的索引放进row
    tableRowClassName({ row, rowIndex }) {
      row.index = rowIndex;
    },
    // 添加明细原因 row 当前行 column 当前列
    tabClick(row) {
      this.tabClickIndex = row.index;
    },
    // 失去焦点初始化
    inputBlur(scope) {
        if(!scope.row.sort || scope.row.sort<0)scope.row.sort=0
        guaranteeSortApi(scope.row.guarantee_id,{sort:scope.row.sort})
        .then((res) => {
          this.closeEdit();
        })
        .catch((res) => {
        });
    },
    closeEdit(){
        this.tabClickIndex = null;
    },
    add() {
      this.$modalForm(guaranteeAddApi("")).then(() => this.getList(1));
    },
    //编辑
    handleEdit(id){
      this.$modalForm(guaranteeUpdateApi(id)).then(() => this.getList(1));
    },
    //回复列表
    handleReplayLst(id){
      this.inquiryId = id
      this.dialogTableVisible = true
      this.tableChatFrom.page = 1
      this.getListRePlay()
    },
    getListRePlay(){
      this.loadingChat = true
      inquiryReplayLstApi(this.inquiryId, this.tableChatFrom).then(res => {
        this.tableChatData.data = res.data.list
        this.tableChatData.total = res.data.count
        this.loadingChat = false
      }).catch(res => {
        this.$message.error(res.message)
        this.loadingChat = false
      })
    },
    pageChangeChat(page) {
      this.tableChatFrom.page = page
      this.getListRePlay()
    },
    handleSizeChangeChat(val) {
      this.tableChatFrom.limit = val
      this.getListRePlay()
    },
    //回复
    handleReplay(id){
       this.$modalForm(inquiryReplayApi(id)).then(() => this.getList(1));
    },
    // 修改显示状态
    onchangeIsShow(row) {
      guaranteeStatusApi(row.guarantee_id, { status: row.status })
        .then(({ message }) => {
          this.$message.success(message);
          this.getList('');
        })
        .catch(({ message }) => {
          this.$message.error(message);
        });
    },
    // 选择时间
    selectChange(tab) {
      this.tableFrom.date = tab;
      this.timeVal = [];
      this.tableFrom.page = 1;
      this.getList(1);
    },
    // 具体日期
    onchangeTime(e) {
      this.timeVal = e;
      this.tableFrom.date = this.timeVal ? this.timeVal.join("-") : "";
      this.tableFrom.page = 1;
      this.getList(1);
    },
    // 列表
    getList(num) {
      this.listLoading = true;
      this.tableFrom.page = num ? num : this.tableFrom.page;
      console.log(this.tableFrom)
      inquiryLstApi(this.tableFrom)
        .then((res) => {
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
    // 删除
    handleDelete(id, idx) {
      this.$modalSure().then(() => {
        inquiryDeleteApi(id)
          .then(({ message }) => {
            this.$message.success(message);
            this.tableData.data.splice(idx, 1);
          })
          .catch(({ message }) => {
            this.$message.error(message);
          });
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
