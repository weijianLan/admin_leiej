<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <div class="container">
          <el-form size="small" inline label-width="100px">
            <el-form-item label="订单状态：">
              <el-radio-group v-model="tableFrom.status" type="button" @change="getList(1),getCardList()">
                <el-radio-button label="">全部 {{ '(' +orderChartType.all?orderChartType.all:0 + ')' }}</el-radio-button>
                <!-- <el-radio-button
                  label="1"
                >待付定金 {{ '(' +orderChartType.unpaid?orderChartType.unpaid:0+ ')' }}</el-radio-button> -->
                <el-radio-button
                  label="9"
                >生产中 {{ '(' +orderChartType.unpaid?orderChartType.factory:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="10"
                >质检中 {{ '(' +orderChartType.unpaid?orderChartType.quality:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="11"
                >物流确认 {{ '(' +orderChartType.unpaid?orderChartType.deliver:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="12"
                >待付尾款 {{ '(' +orderChartType.unpaid?orderChartType.final:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="1"
                >待付款 {{ '(' +orderChartType.unpaid?orderChartType.unpaid:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="2"
                >待发货 {{ '(' +orderChartType.unshipped?orderChartType.unshipped:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="13"
                >待清关 {{ '(' +orderChartType.unshipped?orderChartType.clearance:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="3"
                >待收货 {{ '(' +orderChartType.untake?orderChartType.untake:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="4"
                >待评价 {{ '(' +orderChartType.unevaluate?orderChartType.unevaluate:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="5"
                >交易完成 {{ '(' +orderChartType.complete?orderChartType.complete:0+ ')' }}</el-radio-button>
                <el-radio-button label="14">退款中 {{ '(' +orderChartType.refunding?orderChartType.refunding:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="-1"
                >已退款 {{ '(' +orderChartType.refundend?orderChartType.refundend:0+ ')' }}</el-radio-button>
                <el-radio-button
                  label="7"
                >已删除 {{ '(' +orderChartType.del?orderChartType.del:0+ ')' }}</el-radio-button>
              </el-radio-group>
            </el-form-item>
            <el-form-item label="时间选择：" class="width100">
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
                style="width: 250px;"
                @change="onchangeTime"
              />
            </el-form-item>
            <!-- <el-form-item label="活动类型：" style="display: inline-block;">
              <el-select
                v-model="tableFrom.activity_type"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList(1),getCardList()"
              >
                <el-option
                  v-for="item in activity"
                  :key="item.type"
                  :label="item.name"
                  :value="item.type"
                />
              </el-select>
            </el-form-item> -->
            <el-form-item label="时间类型：" style="display: inline-block;">
              <el-select
                v-model="tableFrom.time_type"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
              >
                <el-option
                  v-for="item in time_class"
                  :key="item.type"
                  :label="item.name"
                  :value="item.type"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="商户名称：" style="display: inline-block;">
              <el-select
                v-model="tableFrom.mer_id"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList(1),getCardList()"
              >
                <el-option
                  v-for="item in merSelect"
                  :key="item.mer_id"
                  :label="item.mer_name"
                  :value="item.mer_id"
                />
              </el-select>
            </el-form-item>
            <!-- <el-form-item label="商户类别：" style="display: inline-block;">
              <el-select
                v-model="tableFrom.is_trader"
                clearable
                placeholder="请选择"
                class="selWidth"
                @change="getList(1),getCardList()"
              >
                <el-option label="自营" value="1" />
                <el-option label="非自营" value="0" />
              </el-select>
            </el-form-item> -->
            <el-form-item label="商品名称：" class="width100" style="display: inline-block;">
              <el-input
                v-model="tableFrom.store_name"
                @keyup.enter.native="getList(1),getCardList()"
                placeholder="请输入商品名称"
                class="selWidth"
                size="small"
              >
                <el-button slot="append" icon="el-icon-search" size="small" class="el-button-solt" @click="getList(1),getCardList()" />
              </el-input>
            </el-form-item>
            <el-form-item label="关键字：" class="width100" style="display: inline-block;">
              <el-input
                v-model="tableFrom.keywords"
                @keyup.enter.native="getList(1),getCardList()"
                placeholder="请输入订单号/收货人/联系方式/用户邮箱"
                class="selWidth"
                size="small"
              >
                <el-button slot="append" icon="el-icon-search" size="small" class="el-button-solt" @click="getList(1),getCardList()" />
              </el-input>
            </el-form-item>
            <el-form-item label="总单单号：" class="width100" style="display: inline-block;">
              <el-input
                v-model="tableFrom.group_order_sn"
                @keyup.enter.native="getList(1),getCardList()"
                placeholder="请输入总单单号"
                class="selWidth"
                size="small"
              >
                <el-button slot="append" icon="el-icon-search" size="small" class="el-button-solt" @click="getList(1),getCardList()" />
              </el-input>
            </el-form-item>
            <el-form-item label="用户信息：" class="width100" style="display: inline-block;">
              <el-input
                v-model="tableFrom.username"
                @keyup.enter.native="getList(1),getCardList()"
                placeholder="请输入用户昵称/手机号"
                class="selWidth el-button-solt"
                size="small"
              >
                <el-button slot="append" icon="el-icon-search" size="small" class="el-button-solt" @click="getList(1),getCardList()" />
              </el-input>
              <el-form-item label="导出类型：" style="display: inline-block;">
                <el-select
                  v-model="tableFrom.export_type"
                  clearable
                  filterable
                  placeholder="请选择"
                  class="selWidth"
                >
                  <el-option
                    v-for="item in export_class"
                    :key="item.type"
                    :label="item.name"
                    :value="item.type"
                  />
                </el-select>
              </el-form-item>
              <el-button @click.native="exportOrder" size="small" type="primary">导出订单</el-button>
              <el-button size="small" type="primary" @click="getExportFileList">查看已导出列表</el-button>
              <el-button size="small" type="primary" @click="onImport">批量发货</el-button>
            </el-form-item>
            <el-form-item label="支付方式" style="display: inline-block;">
              <el-select
                v-model="tableFrom.pay_type"
                clearable
                filterable
                placeholder="请选择"
                class="selWidth"
                @change="getList(1),getCardList()"
              >
                <el-option
                  v-for="(item, index) in paySelect"
                  :key="index"
                  :label="item"
                  :value="index"
                />
              </el-select>
            </el-form-item>
          </el-form>
        </div>
        <el-tabs v-if="headeNum.length > 0" v-model="tableFrom.order_type" @tab-click="getList(1),getCardList()">
                <el-tab-pane v-for="(item,index) in headeNum" :key="index" :name="item.order_type.toString()" :label="item.title +'('+item.count +')' " />
        </el-tabs>
        <cards-data :card-lists="cardLists" />
      </div>
      <el-table
        v-loading="listLoading"
        :data="tableData.data"
        style="width: 100%"
        size="mini"
        class="table"
        highlight-current-row
        :cell-class-name="addTdClass"
      >
        <el-table-column type="expand">
          <template slot-scope="props">
            <el-form label-position="left" inline class="demo-table-expand">
              <el-form-item label="商品总价：">
                <span>{{ props.row.total_price | filterEmpty }}</span>
              </el-form-item>
              <el-form-item label="下单时间：">
                <span>{{ props.row.create_time | filterEmpty }}</span>
              </el-form-item>
              <el-form-item label="用户备注：">
                <span>{{ props.row.mark | filterEmpty }}</span>
              </el-form-item>
              <el-form-item label="商家备注：">
                <span>{{ props.row.remark | filterEmpty }}</span>
              </el-form-item>
              <el-form-item label="总单号：">
                <span>{{ props.row.groupOrder ? props.row.groupOrder.group_order_sn : '' }}</span>
              </el-form-item>
              <el-form-item label="数量：">
                <span>{{ props.row.total_num | filterEmpty }}</span>
              </el-form-item>
            </el-form>
            <div
              v-for="(val, i ) in props.row.orderProduct"
              :key="i"
              class="tabBox acea-row row-middle"
            >
              <div class="demo-image__preview">
                <el-image
                  :src="val.cart_info.productAttr.image || val.cart_info.product.image"
                  :preview-src-list="[val.cart_info.productAttr.image || val.cart_info.product.image]"
                />
              </div>
              <span
                class="tabBox_tit"
              >{{ val.cart_info.product.store_name }}</span>
              <span
                class="tabBox_tit"
              >SKU: {{ val.bar_code }} * {{ val.cart_info.productAttr.sku }}</span>
              <span class="tabBox_pice">
                {{ '￥'+ val.cart_info.productAttr.price + ' x '+ val.product_num }}
                <em
                  v-if="val.refund_num < val.product_num && val.refund_num  > 0"
                  style="color: red;font-style: normal;"
                >(-{{ val.product_num - val.refund_num }})</em>
              </span>
            </div>
          </template>
        </el-table-column>
        <!-- <el-table-column label="测试" min-width="170">
          <template slot-scope="scope">
            <span style="display: block;" v-text="scope.row.status" />
            <span v-show="scope.row.is_del > 0" style="color: #ED4014;display: block;">订单已删除</span>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('order_sn')" label="订单编号" min-width="150">
          <template slot-scope="scope">
            <span style="display: block;" v-text="scope.row.order_sn" />
            <span v-show="scope.row.is_del > 0" style="color: #ED4014;display: block;">订单已删除</span>
          </template>
        </el-table-column>
        <!-- <el-table-column label="订单类型" min-width="90">
          <template slot-scope="scope">
            <span>{{ scope.row.order_type == 0 ? "普通订单" : "核销订单" }}</span>
          </template>
        </el-table-column> -->
        <!-- <el-table-column label="活动类型" min-width="100">
          <template slot-scope="scope">
            <span v-if="scope.row.activity_type != 4">{{ scope.row.activity_type === 1 ? "秒杀" : scope.row.activity_type === 2 ? "预售" : scope.row.activity_type === 3 ? "助力" : "--"}}</span>
            <span v-else>拼团订单 <span v-if="scope.row.groupUser && scope.row.groupUser.groupBuying">-{{scope.row.groupUser.groupBuying.status | activityOrderStatus}}</span></span>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('real_name')" prop="real_name" label="收货人" min-width="100" />
        <el-table-column v-if="showColumn('mer_name')" label="商户名称" min-width="150">
          <template slot-scope="scope">
            <span>{{ scope.row.merchant ? scope.row.merchant.mer_name :'' }}</span>
          </template>
        </el-table-column>
        <!-- <el-table-column prop="mer_name" label="商户类别" min-width="90">
          <template slot-scope="scope">
            <span v-if="scope.row.merchant" class="spBlock">{{ scope.row.merchant.is_trader ? '自营' : '非自营' }}</span>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('product_info')" label="商品信息" min-width="120">
          <template slot-scope="scope">
            <div class="demo-image__preview">
              <el-image
                v-for="(val, i ) in scope.row.orderProduct"
                :key="i"
                v-if="i < 6"
                :src="val.cart_info.productAttr.image || val.cart_info.product.image"
                :preview-src-list="[val.cart_info.productAttr.image || val.cart_info.product.image]"
                style="margin: 0 5px;"
              />
            </div>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('status')" label="订单状态" min-width="100">
          <template slot-scope="scope">
            <span v-if="(scope.row.status > 0)" style="background-color: mediumspringgreen;color:white;display: inline-block;padding: 0 5px;border-radius: 5px;">已发货</span>
            <span v-else style="background-color: darkorange;color:white;display: inline-block;padding: 0 5px;border-radius: 5px;">未发货</span>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('pay_price')" label="商品价格" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.pay_price }}</span>
            <!-- <p v-if="scope.row.finalOrder">尾款：{{ scope.row.finalOrder.pay_price }}</p> -->
          </template>
        </el-table-column>
        <!-- <el-table-column label="支付定金" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.deposit_price }}</span>
            <div class="demo-image__preview" v-if="scope.row.storeOrderOfflie1">
              <el-image
                :src="scope.row.storeOrderOfflie1.img"
                :preview-src-list="[scope.row.storeOrderOfflie1.img]"
              />
            </div>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('pay_type_name')" label="支付类型" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.pay_type_name }}</span>
            <div class="demo-image__preview" v-if="scope.row.storeOrderOfflie1">
              <el-image
                :src="scope.row.storeOrderOfflie1.img"
                :preview-src-list="[scope.row.storeOrderOfflie1.img]"
              />
            </div>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('paid')" label="支付结果" min-width="80">
          <template slot-scope="scope">
            <span v-if="scope.row.paid > 0" style="background-color: mediumspringgreen;color:green;display: inline-block;padding: 0 5px;border-radius: 5px;">支付成功</span>
            <span v-else>未完成</span>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('pay_error_msg')" label="支付失败信息" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.groupOrder.pay_error_msg }}</span>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('pay_time')" label="支付时间" min-width="100">
          <template slot-scope="scope">
            <div class="demo-image__preview" v-if="scope.row.paid > 0">
                <span>{{ scope.row.pay_time }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column v-if="showColumn('postage_code')" label="物流单号" min-width="100">
          <template slot-scope="scope">
            <div class="demo-image__preview" v-if="scope.row.OrderPostage">
                <span>{{ scope.row.OrderPostage.postage_code }}</span>
            </div>
          </template>
        </el-table-column>
        <!-- <el-table-column label="尾款价格" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.final_price || 0 }}</span>
            <div class="demo-image__preview" v-if="scope.row.storeOrderOfflie2">
              <el-image
                :src="scope.row.storeOrderOfflie2.img"
                :preview-src-list="[scope.row.storeOrderOfflie2.img]"
              />
            </div>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('storeOrderOfflie2')" label="物流价格" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.pay_postage || 0 }}</span>
            <div class="demo-image__preview" v-if="scope.row.storeOrderOfflie2">
              <el-image
                :src="scope.row.storeOrderOfflie2.img"
                :preview-src-list="[scope.row.storeOrderOfflie2.img]"
              />
            </div>
          </template>
        </el-table-column>
        <!-- <el-table-column label="清关费用" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.clearance_price || 0 }}</span>
            <div class="demo-image__preview" v-if="scope.row.storeOrderOfflie3">
              <el-image
                :src="scope.row.storeOrderOfflie3.img"
                :preview-src-list="[scope.row.storeOrderOfflie3.img]"
              />
            </div>
          </template>
        </el-table-column> -->
        <!-- <el-table-column label="订单佣金" min-width="100">
          <template slot-scope="scope">
            <span>{{ (parseFloat(scope.row.extension_one) + parseFloat(scope.row.extension_two) + parseFloat(scope.row.refund_extension_one) + parseFloat(scope.row.refund_extension_two)).toFixed(2) }}</span>
            <em v-if="(scope.row.refund_extension_one > 0) || (scope.row.refund_extension_two > 0)" style="color: red;font-style: normal;">(-{{ (parseFloat(scope.row.refund_extension_one)+parseFloat(scope.row.refund_extension_two)).toFixed(2) }})</em>
          </template>
        </el-table-column> -->

        <!-- <el-table-column label="支付状态" min-width="80">
          <template slot-scope="scope">
            <span>{{ scope.row.paid == 0 ? "未支付" : "已支付" }}</span>
          </template>
        </el-table-column> -->
        <!-- <el-table-column label="订单状态" min-width="100">
          <template slot-scope="scope">
            <span v-if="scope.row.is_del === 0">
              <span v-if="scope.row.order_type === 0">{{ scope.row.status | orderStatusFilter }}</span>
              <span v-else>{{ scope.row.status | takeOrderStatusFilter }}</span>
            </span>
            <span v-else>已删除</span>
          </template>
        </el-table-column> -->
        <el-table-column v-if="showColumn('create_time')" prop="serviceScore" label="下单时间" min-width="130">
          <template slot-scope="scope">
            <span>{{ scope.row.create_time }}</span>
          </template>
        </el-table-column>
        <!-- <el-table-column label="推广人" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.spread && scope.row.spread.nickname || '无' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="上级推广人" min-width="100">
          <template slot-scope="scope">
            <span>{{ scope.row.TopSpread && scope.row.TopSpread.nickname || '无' }}</span>
          </template>
        </el-table-column> -->
        <el-table-column label="操作" min-width="150" fixed="right" align="center">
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
            <!-- <span v-for="(val, i ) in scope.row.orderProduct" :key="i">
              <el-button
                v-if="orderFilter(scope.row)"
                type="text"
                size="small"
                @click="onRefundDetail(scope.row.order_sn)"
              >查看退款单</el-button>
            </span> -->
            <el-button
              v-if="scope.row.status == 14  && scope.row.paid === 2"
              type="text"
              size="small"
              @click="onRefundDetail(scope.row.order_sn)"
            >查看退款单</el-button>
            <el-button type="text" size="small" @click="onOrderDetails(scope.row.order_id)">详情</el-button>
            <el-button
              v-if="canCancelOrder(scope.row)"
              type="text"
              size="small"
              @click="openCancelOrder(scope.row)"
            >取消订单</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status === 0 && scope.row.paid === 0&&scope.row.pay_type==9"
              type="text"
              size="small"
              @click="confirmVerify(scope.row.order_id,scope.row.storeOrderOfflie1.type)">审核线下打款</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status === 11 && scope.row.paid === 2&&scope.row.final_pay_type==9"
              type="text"
              size="small"
              @click="confirmVerify(scope.row.order_id,scope.row.storeOrderOfflie2.type)">审核线下打款</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status === 12 && scope.row.paid === 2&&scope.row.clearance_pay_type==9"
              type="text"
              size="small"
              @click="confirmVerify(scope.row.order_id,scope.row.storeOrderOfflie3.type)">审核线下打款</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status === 0 && scope.row.paid === 2"
              type="text"
              size="small"
              @click="confirmSend(scope.row.order_id)">确认发货</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status === 7 && scope.row.paid === 2"
              type="text"
              size="small"
              @click="qualityUploadShow(scope.row.order_id)">上传质检报告</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status == 12 && scope.row.paid === 2"
              type="text"
              size="small"
              @click="CustomsUpload(scope.row.order_id)">上传清关信息</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status > 7 && scope.row.paid === 2 && scope.row.OrderPostage!=null"
              type="text"
              size="small"
              @click="editLogistics(scope.row.order_id)">查看物流信息</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status >7 && scope.row.paid === 2 && scope.row.status != 14"
              type="text"
              size="small"
              @click="qualityEditShow(scope.row.order_id,scope.row.url)">查看质检报告</el-button>
            <el-button
              v-if="scope.row.order_type == 0 && scope.row.status >7 && scope.row.status != 14 && scope.row.paid === 2 && scope.row.OrderPostage.url"
              type="text"
              size="small"
              @click="checkPrice(scope.row.OrderPostage.url)">查看物流报价表</el-button>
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
    <!--上传质检报告-->
    <el-dialog :title="qualityEdit?'修改质检报告':'上传质检报告'" @close="quality_url=[];qualityEdit=false" :visible.sync="qualityVisible" width="700px">
      <el-form ref="formValidate" label-width="120px">
        <el-form-item label="质检报告：" prop="image_input">
          <div class="upLoadPicBox" style="display: flex;">
            <div v-if="quality_url.length>0" style="display: flex;">
              <div style="position: relative;">
                <el-image
                  class="pictrue"
                  v-for="(item,index) in quality_url"
                  :key="index"
                  :src="item"
                  :preview-src-list="quality_url">
                </el-image>
                <i @click="removeUrl(index)" class="el-icon-close" style="font-size: 18px;position: absolute;right: 3px;top: -6px;color: red;font-weight: bold;" />
              </div>
            </div>
            <div @click="modalPicTap('5')" class="upLoad">
              <i class="el-icon-camera cameraIconfont" />
            </div>
          </div>
        </el-form-item>
      </el-form>
      <span slot="footer" class="dialog-footer">
        <el-button type="primary" @click="qualityUpload">确定</el-button>
      </span>
    </el-dialog>
    <!--详情-->
    <details-from ref="orderDetail" />
    <!--导出订单列表-->
    <file-list ref="exportList" />
    <el-dialog title="批量发货" :visible.sync="dialog" width="50%" :close-on-click-modal="false">
    	<div style="min-height: 40vh">
    		<el-upload
    		        drag
    		        list-type="picture"
    		        class="upload-demo"
    		        ref="upload"
    		        accept=".xlsx"
    		        :headers="headers"
    		        :action="upload"
    		        :on-remove="handleRemove"
    		        :on-change="handleChange"
    		        :file-list="fileList"
    		        :auto-upload="false"
    		      >
    			<i class="el-icon-upload"></i>
    			<div class="el-upload__text" style="line-height: 40px">
    				将文件拖到此处，或<em>点击上传</em>
    			</div>
    			<div slot="tip" class="el-upload__tip">只能上传xlsx文件！</div>
    		</el-upload>
    	</div>
    	<div slot="footer" class="dialog-footer">
    		<el-button type="primary" size="mini" :loading="uploading" @click="determine">确定</el-button>
    		      <el-button size="mini" :disabled="uploading" @click="cannel">取消</el-button>
    	</div>
    </el-dialog>
    <el-dialog title="取消订单" :visible.sync="cancelDialogVisible" width="520px" :close-on-click-modal="false">
      <p v-if="cancelOrderRow && isSpeiPaidOrder(cancelOrderRow)" class="cancel-order-tip">
        请填写SPEI退款收款资料。提交后将创建仅退款单并直接进入平台审核，平台审核时再上传转账凭证。
      </p>
      <p v-else-if="cancelOrderRow && isManualRefundOrder(cancelOrderRow)" class="cancel-order-tip">
        此支付渠道需要人工退款。提交后请先在对应支付渠道完成退款，再到退款管理确认退款完成。
      </p>
      <p v-else class="cancel-order-tip">
        未支付订单会直接取消；已支付订单将按现有支付渠道发起原路退款。
      </p>
      <el-form v-if="cancelOrderRow && isSpeiPaidOrder(cancelOrderRow)" label-width="120px">
        <el-form-item label="收款人姓名">
          <el-input v-model="speiRefundInfo.account_name" />
        </el-form-item>
        <el-form-item label="银行名称">
          <el-input v-model="speiRefundInfo.bank_name" />
        </el-form-item>
        <el-form-item label="银行账号">
          <el-input v-model="speiRefundInfo.bank_account" />
        </el-form-item>
        <el-form-item label="CLABE/账号关键码">
          <el-input v-model="speiRefundInfo.account_key" />
        </el-form-item>
      </el-form>
      <span slot="footer" class="dialog-footer">
        <el-button @click="cancelDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="cancelLoading" @click="submitCancelOrder">确认取消</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>
import { getToken } from "@/utils/auth";
import { orderListApi, cancelOrderApi, exportOrderApi, chartApi, cardListApi,qualityUpload,qualityUpdate,logisticsUpdate,CustomsUpload,offlineUpdate,importDeliverApi} from "@/api/order";
import { merSelectApi,paySelectApi } from "@/api/product";
import detailsFrom from "./orderDetail";
import cardsData from "@/components/cards/index";
import { fromList } from "@/libs/constants.js";
import SettingMer from "@/libs/settingMer";
import fileList from '@/components/exportFile/fileList'
import {roterPre} from '@/settings'
export default {
  components: { detailsFrom, cardsData, fileList },
  data() {
    return {
      orderId: 0,
      tableData: {
        data: [],
        total: 0,
      },
      columns: [
        {text: "订单编号",value: 'order_sn',show:true},
        {text: "收货人",value: 'real_name',show:true},
        {text: "商户名称",value: 'mer_name',show:true},
        {text: "商品信息",value: 'product_info',show:true},
        {text: "订单状态",value: 'status',show:true},
        {text: "商品价格",value: 'pay_price',show:true},
        {text: "支付类型",value: 'pay_type_name',show:true},
        {text: "支付结果",value: 'paid',show:true},
        {text: "支付失败信息",value: 'pay_error_msg',show:true},
        {text: "支付时间",value: 'pay_time',show:true},
        {text: "物流单号",value: 'postage_code',show:true},
        {text: "物流价格",value: 'storeOrderOfflie2',show:true},
        {text: "下单时间",value: 'create_time',show:true}
      ],
      popoverVisible: false,
      checkAll: true,
      checkedColumns: [],
      isIndeterminate: false,
      activity: [
        {name: "普通订单",type: 0},
        {name: "秒杀订单",type: 1},
        {name: "预售订单",type: 2},
        {name: "助力订单",type: 3},
        {name: "拼团订单",type: 4}
      ],
      time_class: [
        {name: "创建时间",type: 1},
        {name: "支付时间",type: 2}
      ],
      export_class: [
        {name: "标准模版",type: 1},
        {name: "UseePay模板",type: 2}
      ],
      listLoading: true,
      tableFrom: {
        order_sn: this.$route.query.order_sn ? this.$route.query.order_sn : "",
        group_order_sn: '',
        keywords: "",
        username: "",
        store_name: "",
        status: "",
        date: "",
        mer_id: "",
        page: 1,
        limit: 20,
        is_trader: '',
        activity_type: '',
        time_type: 1
      },
      orderChartType: {},
      headeNum: [],
      timeVal: [],
      fromList: fromList,
      selectionList: [],
      ids: "",
      tableFromLog: {
        page: 1,
        limit: 10,
      },
      tableDataLog: {
        data: [],
        total: 0,
      },
      LogLoading: false,
      dialogVisible: false,
      cardLists: [],
      orderDatalist: null,
      merSelect: [],
      paySelect: [],
      qualityVisible:false,
      myHeaders: { "X-Token": getToken() },
      quality_url:[],
      qualityEdit:false,
      fileVisible: false,
      roterPre: roterPre,
      dialog: false,
      uploading: false,
      fileList: [],
      cancelDialogVisible: false,
      cancelLoading: false,
      cancelOrderRow: null,
      speiRefundInfo: {
        bank_name: '',
        bank_account: '',
        account_key: '',
        account_name: ''
      }
    };
  },
  computed: {
    voiceUrl() {
      return SettingMer.https + `/wechat/reply/upload/voice`;
    },
    httpsURL() {
      return SettingMer.httpUrl;
    }
  },
  mounted() {
    if (this.$route.query.hasOwnProperty("order_sn")) {
      this.tableFrom.order_sn = this.$route.query.order_sn;
    } else {
      this.tableFrom.order_sn = "";
    }
    this.headerList();
    this.getMerSelect();
    this.getPaySelect();
    this.getCardList()
    this.getList('');
  },
  // 被缓存接收参数
  activated() {
    if (this.$route.query.hasOwnProperty("order_sn")) {
      this.tableFrom.order_sn = this.$route.query.order_sn;
    } else {
      this.tableFrom.order_sn = "";
    }
    this.headerList();
    this.getMerSelect();
    this.getPaySelect();
    this.getCardList()
    this.getList('');
  },
  methods: {
    // 查看物流报价表
    checkPrice(docUrl){
      let url = encodeURIComponent(docUrl)
      let officeUrl = 'https://view.xdocin.com/view?src='+url
      // 在新窗口打开编码后 的链接
      window.open(officeUrl,'_target')
    },
    // 生成订单
    exportOrder() {
      exportOrderApi(this.tableFrom)
        .then((res) => {
          const h = this.$createElement
          this.$msgbox({
            title: '提示',
            message: h('p', null, [
              h('span', null, '文件正在生成中，请稍后点击"'),
              h('span', { style: 'color: teal' }, '导出已生成列表'),
              h('span', null, '"查看~ ')
            ]),
            confirmButtonText: '我知道了'
          }).then(action => {
            console.log(this.roterPre + "/group/exportList")
            this.$router.push({ path: this.roterPre + "/group/exportList" });
          })
        }).catch((res) => {
          this.$message.error(res.message)
        })
    },
    onImport(){
      this.dialog = true
    },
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
      this.uploading = true;
      var formData = new FormData();
      formData.append("file", this.fileList[0].raw);
      importDeliverApi(formData).then((res) => {
        console.log(res);
        this.$message.success(res.message);
        this.uploading = false;
        this.cannel();
      });
    },
    cannel() {
      this.dialog = false;
      this.fileList = [];
    },
    getExportFileList() {
      this.fileVisible = true
      this.$refs.exportList.exportFileList()
    },
    // 上传成功
    modalPicTap(tit) {
      const _this = this
      this.$modalUpload(function(img) {
        _this.quality_url = _this.quality_url.concat(img)
      }, tit)
    },
    removeUrl(index){
      this.quality_url.splice(index)
    },
    // 退款详情页
    onRefundDetail(sn) {
      console.log(sn, "sn");
      this.$router.push({
        path: "refund",
        query: {
          sn: sn,
        },
      });
    },
    canCancelOrder(order) {
      return Number(order.status) !== 3 &&
        Number(order.status) !== 14 &&
        Number(order.status) !== -1 &&
        Number(order.is_del) !== 1 &&
        Number(order.is_system_del) !== 1
    },
    isSpeiPaidOrder(order) {
      if (Number(order.paid) <= 0) return false
      return this.getPaidOrderPaymentTypes(order).some(type => Number(type) === 9)
    },
    isManualRefundOrder(order) {
      return Number(order.paid) > 0 &&
        this.getPaidOrderPaymentTypes(order).some(type => [9, 11, 12, 13].indexOf(Number(type)) !== -1)
    },
    getPaidOrderPaymentTypes(order) {
      const types = [order.pay_type]
      if (order.final_payment_id || order.final_pay_time) types.push(order.final_pay_type)
      if (order.clearance_payment_id || order.clearance_pay_time) types.push(order.clearance_pay_type)
      if (order.finalOrder && (Number(order.finalOrder.paid) > 0 || order.finalOrder.payment_id)) {
        types.push(order.finalOrder.pay_type)
      }
      return types
    },
    openCancelOrder(order) {
      this.cancelOrderRow = order
      this.speiRefundInfo = {
        bank_name: '',
        bank_account: '',
        account_key: '',
        account_name: ''
      }
      this.cancelDialogVisible = true
    },
    submitCancelOrder() {
      if (!this.cancelOrderRow) return
      const payload = {}
      if (this.isSpeiPaidOrder(this.cancelOrderRow)) {
        for (const field of ['bank_name', 'bank_account', 'account_key', 'account_name']) {
          payload[field] = this.speiRefundInfo[field].trim()
          if (!payload[field]) {
            this.$message.warning('请完整填写SPEI退款收款资料')
            return
          }
        }
      }
      this.cancelLoading = true
      cancelOrderApi(this.cancelOrderRow.order_id, payload).then(res => {
        this.$message.success(res.message)
        this.cancelDialogVisible = false
        this.getList(1)
        this.getCardList()
      }).catch(({ message }) => {
        this.$message.error(message)
      }).then(() => {
        this.cancelLoading = false
      })
    },
    // 订单筛选
    orderFilter(item) {
      let status = false;
      item.orderProduct.forEach((el) => {
        if (el.refund_num > 0 && el.refund_num < el.product_num) {
          status = true;
        }
      });
      return status;
    },
    // 表格某一行添加特定的样式
    addTdClass(val) {
      if (val.row.status > 0 && val.row.paid == 1) {
        for (let i = 0; i < val.row.orderProduct.length; i++) {
          if (val.row.orderProduct[i].refund_num > 0 && val.row.orderProduct[i].refund_num < val.row.orderProduct[i].product_num) {
            return "row-bg";
          }
        }
      } else {
        return " ";
      }
    },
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

    // 商户列表；
    getMerSelect() {
      merSelectApi()
        .then((res) => {
          this.merSelect = res.data;
        })
        .catch((res) => {
          this.$message.error(res.message);
        });
    },
    // 支付方式列表；
    getPaySelect() {
      paySelectApi()
        .then((res) => {
          this.paySelect = res.data;
        })
        .catch((res) => {
          this.$message.error(res.message);
        });
    },
    // 详情
    onOrderDetails(id) {
      this.orderId = id;
      this.$refs.orderDetail.dialogVisible = true;
      this.$refs.orderDetail.onOrderDetails(id);
    },
    // 查看物流
    editLogistics(id){
      this.$modalForm(logisticsUpdate(id)).then(() =>{
        this.getList('');
        this.headerList();
      })
    },
    // 确认发货
    confirmSend(id){
      this.$modalForm(logisticsUpdate(id)).then(() => {
        this.getList('');
        this.headerList();
      })
    },
    // 审核通过
    confirmVerify(id,type){
      this.$modalForm(offlineUpdate(id,type)).then(() => {
        this.getList('');
        this.headerList();
      })
    },
    // 上传清关信息
    CustomsUpload(id){
      this.$modalForm(CustomsUpload(id)).then(() => {
        this.getList('');
        this.headerList();
      })
    },
    // 上传质检报告
    qualityUploadShow(id){
      this.orderId = id;
      this.qualityVisible = true
    },
    // 查看或编辑质检报告
    qualityEditShow(id,url){
      this.orderId = id;
      this.qualityVisible = true
      this.quality_url = url
      this.qualityEdit = true
    },
    qualityUpload(){
      if(this.quality_url.length==0){
        return
      }
      if(this.qualityEdit){
        qualityUpdate(this.orderId,{
          url:this.quality_url
        })
          .then((res) => {
            this.$message.success(res.message);
            this.qualityVisible = false;
            this.qualityEdit = false;
            this.quality_url = [];
            this.getList('');
            this.headerList();
          })
          .catch((res) => {
            this.$message.error(res.message);
          });
      }else{
        qualityUpload(this.orderId,{
          url:this.quality_url
        })
          .then((res) => {
            this.$message.success(res.message);
            this.qualityVisible = false;
            this.qualityEdit = false;
            this.quality_url = [];
            this.getList('');
            this.headerList();
          })
          .catch((res) => {
            this.$message.error(res.message);
          });
      }

    },
    pageChangeLog(page) {
      this.tableFromLog.page = page;
      this.getList('');
    },
    handleSizeChangeLog(val) {
      this.tableFromLog.limit = val;
      this.getList('');
    },
    // 选择时间
    selectChange(tab) {
      this.tableFrom.date = tab;
      this.tableFrom.page = 1;
      this.timeVal = [];
      this.getCardList()
      this.getList(1);
    },
    // 具体日期
    onchangeTime(e) {
      this.timeVal = e;
      this.tableFrom.date = e ? this.timeVal.join("-") : "";
      this.tableFrom.page = 1;
      this.getCardList()
      this.getList(1);
    },
    // 列表
    getList(num) {
      this.listLoading = true;
      this.tableFrom.page = num ? num : this.tableFrom.page;
      orderListApi(this.tableFrom)
        .then((res) => {
          this.tableData.data = res.data.list;
          this.tableData.total = res.data.count;
          console.log('-------');
          console.log(this.tableData.data);
        //   this.cardLists = res.data.stat;
          this.listLoading = false;
        //   this.getCardList();
        })
        .catch((res) => {
          this.$message.error(res.message);
          this.listLoading = false;
        });
    },
    getCardList(){
        cardListApi(this.tableFrom)
        .then((res) => {
          this.cardLists = res.data;
        })
        .catch((res) => {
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
    headerList() {
      chartApi()
        .then((res) => {
          this.orderChartType = res.data;
        })
        .catch((res) => {
          this.$message.error(res.message);
        });
    },
  },
};
</script>
<style>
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
  .avatar-uploader .el-upload {
      border: 1px dashed #d9d9d9;
      border-radius: 6px;
      cursor: pointer;
      position: relative;
      overflow: hidden;
    }
    .avatar-uploader .el-upload:hover {
      border-color: #409EFF;
    }
    .avatar-uploader-icon {
      font-size: 28px;
      color: #8c939d;
      width: 178px;
      height: 178px;
      line-height: 178px;
      text-align: center;
    }
    .avatar {
      width: 178px;
      height: 178px;
      display: block;
    }
</style>
<style lang="scss" scoped>

.demo-table-expand {
  ::v-deep label {
    width: 83px !important;
  }
}
.selWidth {
  width: 300px;
}
.el-dropdown-link {
  cursor: pointer;
  color: #409eff;
  font-size: 12px;
}
.el-icon-arrow-down {
  font-size: 12px;
}
.tabBox_tit {
  width: 60%;
  font-size: 12px !important;
  margin: 0 2px 0 10px;
  letter-spacing: 1px;
  padding: 5px 0;
  box-sizing: border-box;
}

::v-deep.row-bg {
  .cell {
    color: red !important;
  }
}
</style>
