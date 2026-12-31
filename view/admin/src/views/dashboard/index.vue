<template>
  <div class="divBox" style="background: #F0F2F5; padding: 0 20px 20px;">
    <!-- display: flex;justify-content: flex-end; -->
    <el-card class="box-card mb15" style="box-shadow: none;">
      <el-date-picker
        v-model="times"
        type="datetimerange"
        :picker-options="pickerOptions"
        range-separator="至"
        start-placeholder="开始日期"
        end-placeholder="结束日期"
        align="right"
        format="yyyy年MM月dd日 HH:mm:ss"
        value-format="yyyy-MM-dd HH:mm:ss"
        size="small"
        @change="changeTimes()"
        style="width: 420px;">
      </el-date-picker>
    </el-card>
    <!-- <div class="box-card statistics" style="height: 200px;background-color: #fff;">测试</div> -->
    <base-info ref="baseInfo" class="mb15" :times="times" />
    <!-- <to-day ref="toDay" class="mb15" :times="times" /> -->
    <!-- <el-row :gutter="20" class="mb15">
      <el-col v-bind="grid">
        <my-ranking :merchant-data="merchantStock" :mer-title="merTitle" @getList="getList" />
      </el-col>
      <el-col v-bind="grid">
        <my-ranking :mer-title="visitTitle" :merchant-data="merchantVisit" @getList="getVisit" />
      </el-col>
      <el-col v-bind="grid">
        <merchant-rate />
      </el-col>
    </el-row> -->
    <user-data ref="userData" class="mb15" :times="times" />
    <user-from ref="userFrom" :times="times" />
  </div>
</template>

<script>
import { merchantStockApi, merchantVisitApi } from "@/api/home";
import { checkAuthApi, authTypeApi } from "@/api/maintain";
import { mapGetters } from "vuex";
import baseInfo from "./components/baseInfo";
import toDay from "./components/toDay";
import myRanking from "./components/ranking";
import merchantRate from "./components/merchantRate";
import userData from "./components/userData";
import userFrom from "./components/user";
import Cookies from "js-cookie";
export default {
  name: "Dashboard",
  components: { baseInfo, toDay, myRanking, merchantRate, userData, userFrom },
  data() {
    return {
      merTitle: "商品销量排行",
      visitTitle: "商户访客量排行",
      currentRole: "adminDashboard",
      grid: {
        xl: 8,
        lg: 8,
        md: 12,
        sm: 12,
        xs: 24
      },
      merchantStock: [],
      merchantVisit: [],
      times: [],
      //设置为墨西哥时区 -14h
      pickerOptions: {
        shortcuts: [{
          text: '十分钟',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 60 * 10 * 1000 - 3600 * 1000 * 14);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '一个小时',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 3600 * 1000 - 3600 * 1000 * 14);
            picker.$emit('pick', [start, end]);
          }
        }, {
          text: '今天',
          onClick(picker) {
            const end = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            let time = `${end.toLocaleString().split(" ")[0]} 00:00:00`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), end]);
          }
        }, {
          text: '昨天',
          onClick(picker) {
            const end = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 24 * 1 - 3600 * 1000 * 14);
            let time = `${end.toLocaleString().split(" ")[0]} 00:00:00`
            let time2 = `${end.toLocaleString().split(" ")[0]} 23:59:59`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), new Date(time2.replaceAll('-', ','))]);
          }
        }, {
          text: '过去七天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 7 - 3600 * 1000 * 14);
            let time = `${start.toLocaleString().split(" ")[0]} 00:00:00`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), end]);
          }
        }, {
          text: '过去30天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 30 - 3600 * 1000 * 14);
            let time = `${start.toLocaleString().split(" ")[0]} 00:00:00`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), end]);
          }
        }, {
          text: '过去90天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 90 - 3600 * 1000 * 14);
            let time = `${start.toLocaleString().split(" ")[0]} 00:00:00`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), end]);
          }
        }, {
          text: '过去365天',
          onClick(picker) {
            const end = new Date();
            const start = new Date();
            end.setTime(end.getTime() - 3600 * 1000 * 14);
            start.setTime(start.getTime() - 3600 * 1000 * 24 * 365 - 3600 * 1000 * 14);
            let time = `${start.toLocaleString().split(" ")[0]} 00:00:00`
            picker.$emit('pick', [new Date(time.replaceAll('-', ',')), end]);
          }
        }]
      },
    };
  },
  computed: {
    ...mapGetters(["roles"])
  },
  mounted() {
    console.log(!Cookies.get("auth"));
    this.getAuth();
    this.getList("lately30");
    this.getVisit("lately30");
    if(!Cookies.get("auth")) {
      checkAuthApi()
        .then(res => {
          if(res.message !== "success") {
            return this.$notify.warning({
              title: "授权提醒",
              duration: 0,
              dangerouslyUseHTMLString: true,
              message: res.message,
              render: h => {
                return h("div", [
                  h(
                    "a",
                    {
                      attrs: {
                        href:
                          "http://www.crmeb.com/home/grant/applyauthorize.html",
                        target: "_blank"
                      }
                    },
                    res.message
                  )
                ]);
              },
              onClose() {
                Cookies.set("auth", true);
              }
            });
          }
        })
        .catch(res => { });
    } else {
    }
  },
  methods: {
    convertToGMT(dateStr) {
      const dateParts = dateStr.split(' ');
      const dateComponents = dateParts[0].split('');
      const timeComponents = dateParts[1].split(':');

      // JavaScript月份是从0开始的，所以需要减1
      dateComponents[1] = parseInt(dateComponents[1], 10) - 1;

      // 创建Date对象
      const date = new Date(
        dateComponents[0] + dateComponents[1] + dateComponents[2] + dateComponents[3], // year
        dateComponents[4] + dateComponents[5], // month
        dateComponents[6] + dateComponents[7], // day
        timeComponents[0], // hour
        timeComponents[1], // minute
        timeComponents[2] // second
      );

      // 使用toUTCString()获取GMT字符串
      return date.toUTCString();
    },
    changeTimes() {
      this.$refs.baseInfo.changeTimes(this.times)
      // this.$refs.toDay.changeTimes(this.times)
      // this.$refs.userData.changeTimes(this.times)
      // this.$refs.userFrom.changeTimes(this.times)
    },
    getAuth() {
      authTypeApi()
        .then(res => {
          const data = res.data || {};
          if(data.auth_code && data.auth) {
            this.authCode = data.auth_code;
            this.auth = true;
          }
        })
    },
    // 商品销量
    getList(val) {
      merchantStockApi({ date: val })
        .then(res => {
          if(res.status === 200) {
            this.merchantStock = res.data.list;
          }
        })
        .catch(res => {
          this.$message.error(res.message);
        });
    },
    // 商户访客量
    getVisit(val) {
      merchantVisitApi({ date: val })
        .then(res => {
          if(res.status === 200) {
            this.merchantVisit = res.data.list;
          }
        })
        .catch(res => {
          this.$message.error(res.message);
        });
    }
  }
};
</script>
