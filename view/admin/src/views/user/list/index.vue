<template>
<div class="divBox">
    <el-card class="box-card">
        <div slot="header" class="clearfix">
            <!-- <el-tabs v-model="user_type" @tab-click="getList(1)">
                <el-tab-pane label="全部用户" name="" />
                <el-tab-pane label="微信用户" name="wechat" />
                <el-tab-pane label="小程序用户" name="routine" />
                <el-tab-pane label="H5用户" name="h5" />
            </el-tabs> -->
            <div class="container">
                <el-form inline size="small" :label-position="labelPosition" label-width="100px">
                    <el-row>
                        <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                            <el-col v-bind="grid">
                                <el-form-item label="会员昵称：">
                                    <el-input v-model="userFrom.nickname" placeholder="请输入昵称" clearable class="selWidth" />
                                </el-form-item>
                                <el-form-item label="手机号：">
                                    <el-input v-model="userFrom.phone" placeholder="请输入手机号" clearable class="selWidth" />
                                </el-form-item>
                            </el-col>
                        </el-col>
                        <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                            <el-col v-bind="grid">
                                <el-form-item label="访问时间：" class="timeBox">
                                    <el-date-picker v-model="timeVal" value-format="yyyy/MM/dd" align="right" unlink-panels format="yyyy/MM/dd" size="small" type="daterange" placement="bottom-end" placeholder="自定义时间" class="selWidth" :picker-options="pickerOptions" @change="onchangeTime" />
                                </el-form-item>
                            </el-col>
                        </el-col>
                        <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                            <el-col v-bind="grid">
                                <el-form-item label="排除邮箱：">
                                    <el-input v-model="userFrom.not_in_email" placeholder="排除的邮箱" clearable class="selWidth" />
                                </el-form-item>
                            </el-col>
                        </el-col>
                        <template v-if="collapse">
                            <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                                <el-col v-bind="grid">
                                    <el-form-item label="会员分组：">
                                        <el-select v-model="userFrom.group_id" placeholder="请选择" class="selWidth" clearable filterable>
                                            <el-option value="">全部</el-option>
                                            <el-option v-for="(item, index) in groupList" :key="index" :value="item.group_id" :label="item.group_name" />
                                        </el-select>
                                    </el-form-item>
                                </el-col>
                                <el-col v-bind="grid">
                                    <el-form-item label="会员标签：">
                                        <el-select v-model="userFrom.label_id" placeholder="请选择" class="selWidth" clearable filterable>
                                            <el-option value="">全部</el-option>
                                            <el-option v-for="(item, index) in labelLists" :key="index" :value="item.label_id" :label="item.label_name" />
                                        </el-select>
                                    </el-form-item>
                                </el-col>
                            </el-col>
                            <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                                <el-col v-bind="grid">
                                    <el-form-item label="性别：">
                                        <el-radio-group v-model="userFrom.sex" type="button" class="selWidth">
                                            <el-radio-button label="">
                                                <span>全部</span>
                                            </el-radio-button>
                                            <el-radio-button label="1">
                                                <span>男</span>
                                            </el-radio-button>
                                            <el-radio-button label="2">
                                                <span>女</span>
                                            </el-radio-button>
                                            <el-radio-button label="0">
                                                <span>保密</span>
                                            </el-radio-button>
                                        </el-radio-group>
                                    </el-form-item>
                                </el-col>
                                <el-col v-bind="grid">
                                    <el-form-item label="身份：">
                                        <el-radio-group v-model="userFrom.is_promoter" type="button" class="selWidth">
                                            <el-radio-button label="">
                                                <span>全部</span>
                                            </el-radio-button>
                                            <el-radio-button label="1">
                                                <span>推广员</span>
                                            </el-radio-button>
                                            <el-radio-button label="0">
                                                <span>普通会员</span>
                                            </el-radio-button>
                                        </el-radio-group>
                                    </el-form-item>
                                </el-col>
                            </el-col>
                            <el-col :xs="24" :sm="24" :md="24" :lg="18" :xl="18">
                                <el-col v-bind="grid">
                                    <el-form-item label="访问情况：">
                                        <el-select v-model="userFrom.user_time_type" placeholder="请选择" class="selWidth" clearable>
                                            <!--<el-option value="visitno" label="时间段未访问" />-->
                                            <el-option value="visit" label="最后访问" />
                                            <el-option value="add_time" label="首次访问" />
                                        </el-select>
                                    </el-form-item>
                                </el-col>
                                <el-col v-bind="grid">
                                    <el-form-item label="消费情况：">
                                        <el-select v-model="userFrom.pay_count" placeholder="请选择" class="selWidth" clearable>
                                            <el-option value="-1" label="0次"></el-option>
                                            <el-option value="0" label="1次以上"></el-option>
                                            <el-option value="1" label="2次以上"></el-option>
                                            <el-option value="2" label="3次以上"></el-option>
                                            <el-option value="3" label="4次以上"></el-option>
                                            <el-option value="4" label="5次以上"></el-option>
                                        </el-select>
                                    </el-form-item>
                                </el-col>
                            </el-col>
                        </template>
                        <el-col :xs="24" :sm="24" :md="24" :lg="6" :xl="6" class="text-right userFrom">
                            <el-form-item>
                                <el-button type="primary" icon="ios-search" label="default" class="mr15" size="small" @click="userSearchs">搜索</el-button>
                                <el-button class="ResetSearch mr10" size="small" type="reset" @click="reset('userFrom')">重置</el-button>
                                <a class="ivu-ml-8" @click="collapse = !collapse">
                                    <template v-if="!collapse">
                                        展开 <i class="el-icon-arrow-down" />
                                    </template>
                                    <template v-else>
                                        收起 <i class="el-icon-arrow-up" />
                                    </template>
                                </a>
                            </el-form-item>
                        </el-col>
                    </el-row>

                </el-form>
            </div>
            <div class="mb15">
                <el-button v-show="user_type === 'wechat'" size="mini" class="mr10" @click="sendNews">发送图文消息</el-button>
                <el-button size="mini" class="mr10" @click="batchGroup">批量设置分组</el-button>
                <el-button size="mini" @click="batchlabel">批量设置标签</el-button>
                <el-button size="mini" @click="exportUser">导出列表</el-button>
            </div>
            <el-alert v-if="multipleSelection.length>0" :title="`已选择  ${multipleSelection.length}  项`" type="info" show-icon />
        </div>
        <el-table v-loading="listLoading" :data="tableData.data" style="width: 100%" size="small" highlight-current-row @selection-change="handleSelectionChange">
            <el-table-column type="expand">
                <template slot-scope="props">
                    <el-form label-position="left" inline class="demo-table-expand">
                        <el-form-item label="首次访问：">
                            <span>{{ props.row.create_time }}</span>
                        </el-form-item>
                        <el-form-item label="近次访问：">
                            <span>{{ props.row.last_time }}</span>
                        </el-form-item>
                        <el-form-item label="身份证号：">
                            <span>{{ props.row.card_id }}</span>
                        </el-form-item>
                        <el-form-item label="手机号：">
                            <span>{{ props.row.phone }}</span>
                        </el-form-item>
                        <el-form-item label="真实姓名：">
                            <span>{{ props.row.real_name }}</span>
                        </el-form-item>
                        <el-form-item label="标签：">
                            <span v-for="(item, index) in props.row.label" :key="index" v-text="item" />
                        </el-form-item>
                        <el-form-item label="生日：">
                            <span>{{ props.row.birthday }}</span>
                        </el-form-item>
                        <el-form-item label="地址：">
                            <span>{{ props.row.addres }}</span>
                        </el-form-item>
                        <el-form-item label="备注：">
                            <span>{{ props.row.mark }}</span>
                        </el-form-item>
                    </el-form>
                </template>
            </el-table-column>
            <el-table-column type="selection" width="55" />
            <el-table-column v-if="showColumn('uid')" prop="uid" label="ID" min-width="60" />
            <el-table-column v-if="showColumn('avatar')" label="头像" min-width="50">
                <template slot-scope="scope">
                    <div class="demo-image__preview">
                        <el-image style="width: 36px; height: 36px" :src="scope.row.avatar ? scope.row.avatar : moren" :preview-src-list="[scope.row.avatar || moren]" />
                    </div>
                </template>
            </el-table-column>
            <!-- <el-table-column label="认证状态" min-width="80">
                <template slot-scope="scope">
                  <span>{{ scope.row.account_type | userTypeFilter }}</span>
                </template>
              </el-table-column> -->
              <el-table-column v-if="showColumn('nickname')" label="昵称" min-width="150">
                  <template slot-scope="{row}">
                      <div class="acea-row">
                          <i v-show="row.sex===1" class="el-icon-male mr5" style="font-size: 15px; margin-top: 3px; color:#2db7f5;" />
                          <i v-show="row.sex===2" class="el-icon-female mr5" style="font-size: 15px; margin-top: 3px; color:#ed4014;" />
                          <div v-text="row.nickname" />
                      </div>
                      <div v-show="row.vip_name" class="vipName">{{ row.vip_name }}</div>
                  </template>
              </el-table-column>
              <el-table-column v-if="showColumn('first_name')" prop="first_name" label="姓名" min-width="120">
                <template slot-scope="{row}">
                    <span>{{ row.first_name }} {{ row.last_name }}</span>
                </template>
              </el-table-column>
            <el-table-column v-if="showColumn('email')" prop="email" label="邮箱" min-width="150" />
            <el-table-column v-if="showColumn('phone')" prop="phone" label="联系电话" min-width="120">
              <template slot-scope="{row}">
                  <span>{{ row.area_code }} {{ row.phone }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('create_time')" label="初次访问时间" min-width="140">
              <template slot-scope="scope">
                <span>{{ scope.row.create_time }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('last_page_time')" label="最后访问时间" min-width="140">
              <template slot-scope="scope">
                <span>{{ scope.row.last_page_time }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('last_content')" label="最后落地页" min-width="100">
              <template slot-scope="scope">
                <span>{{ scope.row.last_content }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('page_count')" label="浏览页面数量" min-width="140">
              <template slot-scope="scope">
                <span>{{ scope.row.page_count }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('view_time_count')" label="访问时长" min-width="100">
              <template slot-scope="scope">
                <span>{{ scope.row.view_time_count }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('pay_count')" label="发起结账次数" min-width="140">
              <template slot-scope="scope">
                <span>{{ scope.row.pay_count }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('cart_number')" label="加购数量" min-width="80">
              <template slot-scope="scope">
                <span>{{ scope.row.cart_number }}</span>
              </template>
            </el-table-column>
            <el-table-column v-if="showColumn('orderNumber')" label="成交订单量" min-width="100">
              <template slot-scope="scope">
                <span>{{ scope.row.orderNumber }}</span>
              </template>
            </el-table-column>
            <!-- <el-table-column label="等级" min-width="100">
                <template slot-scope="{row}">
                    <span>{{ row.member?row.member.brokerage_name:'-' }}</span>
                </template>
            </el-table-column>
            <el-table-column label="分组" min-width="100">
                <template slot-scope="{row}">
                    <span>{{ row.group?row.group.group_name:'无' }}</span>
                </template>
            </el-table-column>
            <el-table-column label="推荐人" min-width="140">
                <template slot-scope="{row}">
                  <span>{{ row.spread ? row.spread.nickname + ' / ' + row.spread.uid : '-'  }}</span>
                </template>
            </el-table-column>
            <el-table-column label="用户类型" min-width="100">
              <template slot-scope="{row}">
                <span>{{ row.user_type === 'routine' ? '小程序' : row.user_type === 'wechat' ? '公众号' : 'H5' }}</span>
              </template>
            </el-table-column> -->
            <el-table-column v-if="showColumn('equipment')" prop="equipment" label="用户设备" min-width="100" />
            <el-table-column v-if="showColumn('source')" prop="source" label="流量来源" min-width="100" />
            <!-- <el-table-column prop="now_money" label="余额" sortable min-width="100" :sort-method="(a,b)=>{return a.now_money - b.now_money}"/>
            <el-table-column prop="integral" label="当前可用积分" min-width="100" /> -->

            <el-table-column label="操作" min-width="130" fixed="right">
              <template slot="header" slot-scope="scope">
                <el-popover width="200" popper-class="tablePopover" trigger="manual" ref="tablePopover" v-model="popoverVisible" @show="showPopover">
                  <span slot="reference" @click="popoverVisible = true" style="color: #1890ff;">操作<i class="el-icon-arrow-down" style="font-weight: bold;" /></span>
                  <div class="popoverCheckBoxArea">
                    <el-checkbox :indeterminate="isIndeterminate" v-model="chekAll" @change="handleCheckAllChange">全选</el-checkbox>
                    <div style="margin:10px 0;"></div>
                    <el-checkbox-group v-model="checkedColumns" @change="handleCheckedColumnsChange">
                      <el-checkbox v-for="column in columns" :label="column.value" :key="column.value">{{column.text}}</el-checkbox>
                    </el-checkbox-group>
                  </div>
                  <div class="popoverCheckBoxButton">
                    <el-button size="mini" @click="canclePopover">取消</el-button>
                    <el-button type="primary" size="mini" @click="confirmPopover">确定</el-button>
                  </div>
                </el-popover>
                </template>
                <template slot-scope="scope">
                    <el-button type="text" size="small" class="mr10" @click="onEdit(scope.row.uid)">编辑</el-button>
                    <el-dropdown>
                        <span class="el-dropdown-link">
                            更多<i class="el-icon-arrow-down el-icon--right" />
                        </span>
                        <el-dropdown-menu slot="dropdown">
                            <el-dropdown-item @click.native="onDetails(scope.row.uid)">用户详情</el-dropdown-item>
                            <el-dropdown-item @click.native="setMoney(scope.row)">设置余额</el-dropdown-item>
                            <el-dropdown-item @click.native="changeIntegral(scope.row)">设置积分</el-dropdown-item>
                            <el-dropdown-item v-if="scope.row.vip_name">清除等级</el-dropdown-item>
                            <el-dropdown-item @click.native="setGroup(scope.row)">设置分组</el-dropdown-item>
                            <el-dropdown-item @click.native="setLabel(scope.row)">设置标签</el-dropdown-item>
                            <el-dropdown-item @click.native="setModify(scope.row)">修改推荐人</el-dropdown-item>
                            <el-dropdown-item @click.native="setMember(scope.row)">编辑会员等级</el-dropdown-item>
                        </el-dropdown-menu>
                    </el-dropdown>
                </template>
            </el-table-column>
        </el-table>
        <div class="block">
            <el-pagination :page-sizes="[20, 40, 60, 80]" :page-size="userFrom.limit" :current-page="userFrom.page" layout="total, sizes, prev, pager, next, jumper" :total="tableData.total" @size-change="handleSizeChange" @current-change="pageChange" />
        </div>
    </el-card>
    <el-dialog title="提示" :visible.sync="visible" width="1000px" :before-close="handleClose" class="dia">
        <news-category v-if="visible" :is-show-send="isShowSend" :wechat-ids="wechatIds" :user-ids="ids" :max-cols="maxCols" />
        <!--<span slot="footer" class="dialog-footer" />-->
    </el-dialog>
    <!--账户详情-->
    <el-dialog v-if="uid" title="用户详情" :visible.sync="visibleDetail" width="1000px" :before-close="Close">
        <user-details v-if="visibleDetail" ref="userDetails" :uid="uid" />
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
import {
    userLstApi,
    changeGroupApi,
    changelabelApi,
    changeNowMoneyApi,
    changeNowIntegralApi,
    batchChangeGroupApi,
    batchChangelabelApi,
    userUpdateApi,
    groupLstApi,
    labelLstApi,
    modifyUserReferrer,
    changeMemberApi,
    exportList
} from '@/api/user'
import newsCategory from '@/components/newsCategory/index.vue'
import userDetails from './userDetails'
export default {
    name: 'UserList',
    components: {
        newsCategory,
        userDetails
    },
    data() {
        return {
            moren: require("@/assets/images/f.png"),
            columns: [
              {text: "ID",value: 'uid',show:true},
              {text: "头像",value: 'avatar',show:true},
              {text: "昵称",value: 'nickname',show:true},
              {text: "姓名",value: 'first_name',show:true},
              {text: "邮箱",value: 'email',show:true},
              {text: "联系电话",value: 'phone',show:true},
              {text: "初次访问时间",value: 'create_time',show:true},
              {text: "最后访问时间",value: 'last_page_time',show:true},
              {text: "最后落地页",value: 'last_content',show:true},
              {text: "浏览页面数量",value: 'page_count',show:true},
              {text: "访问时长",value: 'view_time_count',show:true},
              {text: "发起结账次数",value: 'pay_count',show:true},
              {text: "加购数量",value: 'cart_number',show:true},
              {text: "成交订单量",value: 'orderNumber',show:true},
              {text: "用户设备",value: 'equipment',show:true},
              {text: "流量来源",value: 'source',show:true}
            ],
            popoverVisible: false,
            checkAll: true,
            checkedColumns: [],
            isIndeterminate: false,
            pickerOptions: {
                shortcuts: [{
                        text: '今天',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(new Date(new Date().getFullYear(), new Date().getMonth(), new Date().getDate()))
                            picker.$emit('pick', [start, end])
                        }
                    },
                    {
                        text: '昨天',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(start.setTime(new Date(new Date().getFullYear(), new Date().getMonth(), new Date().getDate() - 1)))
                            end.setTime(end.setTime(new Date(new Date().getFullYear(), new Date().getMonth(), new Date().getDate())))
                            picker.$emit('pick', [start, end])
                        }
                    },
                    {
                        text: '最近7天',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 7)
                            picker.$emit('pick', [start, end])
                        }
                    },
                    {
                        text: '最近30天',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 30)
                            picker.$emit('pick', [start, end])
                        }
                    },
                    {
                        text: '本月',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(start.setTime(new Date(new Date().getFullYear(), new Date().getMonth(), 1)))
                            picker.$emit('pick', [start, end])
                        }
                    },
                    {
                        text: '本年',
                        onClick(picker) {
                            const end = new Date()
                            const start = new Date()
                            start.setTime(start.setTime(new Date(new Date().getFullYear(), 0, 1)))
                            picker.$emit('pick', [start, end])
                        }
                    }
                ]
            },
            timeVal: [],
            collapse: false,
            visibleDetail: false,
            maxCols: 3,
            isShowSend: true,
            visible: false,
            user_type: '',
            tableData: {
                data: [],
                total: 0
            },
            listLoading: true,
            multipleSelection: [],
            ids: '',
            wechatIds: '',
            uid: '',
            labelPosition: 'right',
            userProps: {
                children: 'children',
                label: 'name',
                value: 'name'
            },
            userFrom: {
                label_id: '',
                user_type: '',
                sex: '',
                is_promoter: '',
                country: '',
                pay_count: '',
                user_time_type: '',
                user_time: '',
                nickname: '',
                phone: '',
                province: '',
                city: '',
                page: 1,
                limit: 20,
                group_id: ''
            },
            address: [],
            grid: {
                xl: 8,
                lg: 12,
                md: 12,
                sm: 24,
                xs: 24
            },
            grid2: {
                xl: 18,
                lg: 16,
                md: 12,
                sm: 24,
                xs: 24
            },
            grid3: {
                xl: 8,
                lg: 12,
                md: 12,
                sm: 24,
                xs: 24
            },
            addresData: [],
            groupList: [],
            labelLists: []
        }
    },
    mounted() {
        this.groupLists()
        this.getTagList()
        this.getList('')
    },
    methods: {
      openPopover(){
        this.popoverVisible = true;
        this.$nextTick(()=>{
          document.getElementsByClassName('tablePopover')[1].style.display = 'none';
        })
      },
      showPopover(){
        this.checkedColumns = [];
        this.columns.map(item => {
          if(item.show){
            this.checkedColumns.push(item.value);
          }
        });
        if(this.columns.length == this.checkedColumns.length){
          this.checkAll = true;
          this.isIndeterminate = false;
        }
        this.$nextTick(() =>{
          this.$refs.multipleTable.doLayout();
        })
      },
      handleCheckAllChange(val){
        let columnsValueList = [];
        this.columns.map(item => columnsValueList.push(item.value));
        this.checkedColumns = val ? columnsValueList : [];
        this.isIndeterminate = false;
      },
      handleCheckedColumnsChange(value){
        let checkedCount = value.length;
        this.checkAll = checkedCount === this.columns.length;
        this.isIndeterminate = checkedCount > 0 && checkedCount < this.columns.length;
      },
      canclePopover(){
        this.popoverVisible = false;
      },
      confirmPopover(){
        if(this.checkedColumns.length == 0){
          this.$message({
            message: "请选择需要展示的表格字段",
            center: true,
            customClass: 'message-error'
          });
          return;
        }
        this.columns.forEach(item =>{
          if(this.checkedColumns.some(el => el == item.value)){
            item.show = true;
          }else{
            item.show = false;
          }
        })
        this.popoverVisible = false;
        this.$nextTick(() =>{
          this.$refs.multipleTable.doLayout();
        })
      },
      showColumn(currentColumn){
        return this.columns.find(item => item.value == currentColumn).show;
      },
        // 选择时间
        selectChange(tab) {
            this.timeVal = []
            this.userFrom.user_time = tab
            this.getList('')
        },
        // 具体日期
        onchangeTime(e) {
            this.timeVal = e
            this.userFrom.user_time = e ? this.timeVal.join('-') : ''
        },
        userSearchs() {
          if(!this.userFrom.user_time_type && (this.userFrom.user_time)){
            this.userFrom.user_time_type = 'add_time';
            //this.$message.error('请选择访问情况')
          }
          if(this.userFrom.user_time_type && (!this.userFrom.user_time)){
            this.$message.error('请选择访问时间')
          }else{
            this.getList(1)
          }
        },
        // 分组列表
        groupLists() {
            groupLstApi({
                page: 1,
                limit: 9999
            }).then(async res => {
                this.groupList = res.data.list
            }).catch(res => {
                this.$message.error(res.message)
            })
        },
        // 标签列表
        getTagList() {
            labelLstApi({
                page: 1,
                limit: 9999
            }).then(res => {
                this.labelLists = res.data.list
            }).catch(res => {
                this.$message.error(res.message)
            })
        },
        // 账户详情
        onDetails(id) {
            this.uid = id
            this.visibleDetail = true
        },
        Close() {
            this.visibleDetail = false
        },
        sendNews() {
            if (this.multipleSelection.length === 0) return this.$message.warning('请先选择用户')
            this.visible = true
        },
        handleClose() {
            this.visible = false
        },
        handleSelectionChange(val) {
            this.multipleSelection = val
            const data = []
            const wechatData = []
            this.multipleSelection.map((item) => {
                data.push(item.uid)
                wechatData.push(item.wechat_user_id)
            })
            this.ids = data.join(',')
            this.wechatIds = wechatData.join(',')
        },
        // 修改分组
        setGroup(row) {
            this.$modalForm(changeGroupApi(row.uid))
        },
        // 批量分组
        batchGroup() {
            if (this.multipleSelection.length === 0) return this.$message.warning('请先选择用户')
            this.$modalForm(batchChangeGroupApi({
                ids: this.ids
            }))
        },
        // 修改标签
        setLabel(row) {
            this.$modalForm(changelabelApi(row.uid))
        },
        // 编辑会员等级
        setMember(row) {
            this.$modalForm(changeMemberApi(row.uid))
        },
        // 修改推荐人
        setModify(row){
            this.$modalForm(modifyUserReferrer(row.uid)).then(({ message }) => {
                // this.$message.success(message)
                // this.getList();
            });
        },
        // 批量标签
        batchlabel() {
            if (this.multipleSelection.length === 0) return this.$message.warning('请先选择用户')
            this.$modalForm(batchChangelabelApi({
                ids: this.ids
            }))
        },
        exportUser() {
            this.userFrom.user_type = this.user_type
            this.userFrom.province = this.address[0]
            this.userFrom.city = this.address[1]
            if (this.userFrom.user_type === '0') this.userFrom.user_type = ''
            exportList(this.userFrom).then(res => {
                window.open(res.data.url)
            }).catch(res => {
                this.$message.error(res.message)
            })
        },
        // 修改余额
        setMoney(row) {
            this.$modalForm(changeNowMoneyApi(row.uid))
        },
        // 修改积分余额
        changeIntegral(row){
            this.$modalForm(changeNowIntegralApi(row.uid))
        },
        // 列表
        getList(num) {
            this.listLoading = true
            this.userFrom.page = num ? num : this.userFrom.page;
            this.userFrom.user_type = this.user_type
            this.userFrom.province = this.address[0]
            this.userFrom.city = this.address[1]
            if (this.userFrom.user_type === '0') this.userFrom.user_type = ''
            userLstApi(this.userFrom).then(res => {
                this.tableData.data = res.data.list
                this.tableData.total = res.data.count
                this.listLoading = false
            }).catch(res => {
                this.listLoading = false
                this.$message.error(res.message)
            })
        },
        pageChange(page) {
            this.userFrom.page = page
            this.getList('')
        },
        handleSizeChange(val) {
            this.userFrom.limit = val
            this.getList('')
        },
        // 编辑
        onEdit(id) {
            this.$modalForm(userUpdateApi(id)).then(() => this.getList(''))
        },
        // 重置
        reset() {
            this.userFrom = {
                label_id: '',
                user_type: '',
                sex: '',
                is_promoter: '',
                country: '',
                pay_count: '',
                user_time_type: '',
                user_time: '',
                nickname: '',
                province: '',
                city: '',
                page: 1,
                limit: 20,
                group_id: ''
            }
            this.timeVal=[]
        }
    }
}
</script>

<style lang="scss" scoped>
  .tablePopover {
    .popoverCheckBoxArea {
      padding: 10px 20px 0 20px;
      margin-bottom: 10px;
      max-height: 600px;
      overflow-y: auto;
      overflow-x: hidden;
    }
    .popoverCheckBoxButton {
      text-align: center;
      padding-bottom: 10px;
    }
  }
.selWidth {
    width: 100% !important;
}

.dia {
    ::v-deep .el-dialog__body {
        height: 700px !important;
    }
}

.text-right {
    text-align: right;
}

.container {
    min-width: 821px;

    ::v-deep.el-form-item {
        width: 100%;
    }

    ::v-deep.el-form-item__content {
        width: 72%;
    }
}

.vipName {
    color: #dab176
}

.el-dropdown-link {
    cursor: pointer;
    color: #409EFF;
    font-size: 12px;
}

.el-icon-arrow-down {
    font-size: 12px;
}

.demo-table-expand {
    font-size: 0;
}

.demo-table-expand label {
    width: 90px;
    color: #99a9bf;
}

.demo-table-expand .el-form-item {
    margin-right: 0;
    margin-bottom: 0;
    width: 33.33%;
}

::v-deep[type=reset],
[type=submit],
button,
html [type=button] {
    -webkit-appearance: none !important;
}
</style>
