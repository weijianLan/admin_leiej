<template>
  <div>
    <el-form ref="formDynamic" size="small" :model="formDynamic" :rules="rules" class="attrFrom mb20" label-width="100px" @submit.native.prevent>
      <el-row :gutter="24">
        <el-col :span="8">
          <el-form-item :label="lang?'模板名称：':'Nombre de la plantilla:' " prop="template_name">
            <el-input v-model="formDynamic.template_name" :placeholder="lang?'请输入标题名称':'Introduzca el nombre del título'" />
          </el-form-item>
        </el-col>
        <el-col v-for="(item, index) in formDynamic.template_value" :key="index" :span="24" class="noForm">
          <el-form-item>
            <div class="acea-row row-middle"><span class="mr5">{{ item.value }}</span><i class="el-icon-circle-close" @click="handleRemove(index)" /></div>
            <div class="rulesBox">
              <!-- <el-tag
                v-for="(j, indexn) in item.detail"
                :key="indexn"
                closable
                size="medium"
                :disable-transitions="false"
                class="mb5 mr10"
                @close="handleClose(item.detail,indexn)"
              >
                {{ j }}
              </el-tag>
              <el-input
                v-if="item.inputVisible"
                ref="saveTagInput"
                v-model="item.detail.attrsVal"
                class="input-new-tag"
                size="small"
                maxlength="30"
                @keyup.enter.native="createAttr(item.detail.attrsVal,index)"
                @blur="createAttr(item.detail.attrsVal,index)"
              /> -->
              <el-tag
                v-for="(j, indexn) in item.detail"
                :key="indexn" closable size="medium"
                :disable-transitions="false"
                class="mb5 mr10"
                @close="handleClose(item,indexn)">{{ j }}</el-tag>
              <el-input
                v-if="item.inputVisible" ref="saveTagInput"
                v-model="item.detail.attrsVal"
                class="input-new-tag" size="small"
                :placeholder="lang?'规格':'Especificación' "/>
              <el-input
                v-if="item.inputVisible" ref="saveTagInput"
                v-model="item.detail.attrsValEn"
                class="input-new-tag" size="small"
                :placeholder="lang?'规格(英文)':'Especificaciones (inglés)' "/>
              <el-input
                v-if="item.inputVisible" ref="saveTagInput"
                v-model="item.detail.attrsValEs"
                class="input-new-tag" size="small"
                :placeholder="lang?'规格(西班牙语)':'Especificaciones (español)' " />
              <el-button v-if="item.inputVisible" class="button-new-tag" type="primary" size="small" @click="createAttr(item,index)">{{lang?'确定':'Determinación'}}</el-button>
              <el-button v-if="item.inputVisible"  size="small" @click="hideInput(item)">{{lang?'取消':'Anulación'}}</el-button>
              <el-button v-else class="button-new-tag" size="small" @click="showInput(item)">+ {{lang?'添加':'Añadir'}}</el-button>
            </div>
          </el-form-item>
        </el-col>
        <el-col v-if="isBtn" :span="24" class="mt10" style="padding-left: 0;padding-right: 0;">
          <el-col :span="10">
            <el-form-item :label="lang?'规格：':'Especificaciones:' ">
              <el-input v-model="attrsName" maxlength="30" :placeholder="lang?'请输入规格':'Introduzca una especificación' " />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item :label="lang?'规格值：':'Valores de especificación:' ">
              <el-input v-model="attrsVal" maxlength="30" :placeholder="lang?'请输入规格值':'Introduzca un valor de especificación' " />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item :label="lang?'规格(英文)：':'Especificaciones (inglés):' ">
              <el-input v-model="attrsNameEn" :placeholder="lang?'请输入规格(英文)':'Por favor, introduzca las especificaciones (Español)' " />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item :label="lang?'规格值(英文)：':'Valores de especificación (inglés):' ">
              <el-input v-model="attrsValEn" :placeholder="lang?'请输入规格值(英文)':'Introduzca el valor de la especificación (en inglés)' " />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item :label="lang?'规格(西班牙语)：':'Especificaciones (español):' ">
              <el-input v-model="attrsNameEs" :placeholder="lang?'请输入规格(西班牙语)':'Por favor, introduzca las especificaciones' " />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item :label="lang?'规格值(西班牙语)：':'Valores de especificación (en español):' ">
              <el-input v-model="attrsValEs" :placeholder="lang?'请输入规格值(西班牙语)':'Por favor, introduzca los valores de las especificaciones' " />
            </el-form-item>
          </el-col>
          <el-col :span="24" style="text-align: center;">
            <el-button type="primary" class="mr10" @click="createAttrName">{{lang?'确定':'Determinación'}}</el-button>
            <el-button @click="offAttrName">{{lang?'取消':'Anulación'}}</el-button>
          </el-col>
        </el-col>
        <Spin v-if="spinShow" size="large" fix />
      </el-row>
      <el-form-item>
        <el-button v-if="!isBtn" type="primary" icon="md-add" class="mt10" @click="addBtn">{{lang?'添加新规格':'Añadir nuevas especificaciones'}}</el-button>
      </el-form-item>
      <div slot="footer" class="dialog-footer">
        <el-button @click="dialogFormVisible = false">{{lang?'取 消':'Anulación'}}</el-button>
        <el-button type="primary" @click="dialogFormVisible = false">{{lang?'确 定':'Determinación'}}</el-button>
      </div>
    </el-form>
    <span class="footer acea-row">
      <el-button @click="resetForm('formDynamic')">{{lang?'取 消':'Anulación'}}</el-button>
      <el-button type="primary" @click="handleSubmit('formDynamic')">{{lang?'确 定':'Determinación'}}</el-button>
    </span>
  </div>
</template>

<script>
import Cookies from "js-cookie";
import { attrCreatApi, attrEdittApi } from '@/api/product'
export default {
  name: 'CreatAttr',
  props: {
    currentRow: {
      type: Object,
      default: null
    }
  },
  data() {
    return {
      lang: Cookies.get("lang") == 'zn',
      dialogVisible: false,
      inputVisible: false,
      inputValue: '',
      spinShow: false,
      grid: {
        xl: 3,
        lg: 3,
        md: 12,
        sm: 24,
        xs: 24
      },
      modal: false,
      index: 1,
      rules: {
        template_name: [
          { required: true, message: Cookies.get("lang") == 'zn'?'请输入模板名称':'Introduzca el nombre de la plantilla', trigger: 'blur' }
        ]
      },
      formDynamic: {
        template_name: '',
        template_value: []
      },
      attrsName: '',
      attrsVal: '',
      attrsNameEn: '',
      attrsValEn: '',
      attrsNameEs: '',
      attrsValEs: '',
      formDynamicNameData: [],
      isBtn: false,
      formDynamicName: [],
      results: [],
      result: [],
      ids: 0
    }
  },
  watch: {
    currentRow: {
      handler: function(val, oldVal) {
        this.formDynamic = val
      },
      immediate: true
    }
  },
  mounted() {
    this.formDynamic.template_value.map(item => {
      this.$set(item, 'inputVisible', false)
    })
  },
  methods: {
    resetForm(formName) {
      this.$msgbox.close()
      this.clear()
      this.$refs[formName].resetFields()
    },
    // 添加按钮
    addBtn() {
      this.isBtn = true
    },
    handleClose(item, index) {
      console.log(item)
      // item.splice(index, 1)
      item.detail.splice(index, 1)
      item.detail_english.splice(index, 1)
      item.detail_spanish.splice(index, 1)
    },
    // 取消
    offAttrName() {
      this.isBtn = false
    },
    // 删除
    handleRemove(index) {
      this.formDynamic.template_value.splice(index, 1)
    },
    // 添加规则名称
    createAttrName() {
      if (this.attrsName && this.attrsVal && this.attrsValEn && this.attrsNameEs && this.attrsValEs && this.attrsNameEs) {
        const data = {
          value: this.attrsName,
          detail: [
            this.attrsVal
          ],
          value_english: this.attrsNameEn,
          detail_english: [
            this.attrsValEn
          ],
          value_spanish: this.attrsNameEs,
          detail_spanish: [
            this.attrsValEs
          ]
        }
        this.formDynamic.template_value.push(data)
        var hash = {}
        this.formDynamic.template_value = this.formDynamic.template_value.reduce(function(item, next) {
          /* eslint-disable */
            hash[next.value] ? '' : hash[next.value] = true && item.push(next);
            return item
          }, [])
          this.attrsName = '';
          this.attrsVal = '';
          this.isBtn = false;
        } else {
          this.$message.warning(this.lang?'请完善规格信息！':'Por favor, complete la información de especificación.');

        }
      },
      // 添加属性
      createAttr (num, idx) {
        if (num.detail.attrsVal&&num.detail.attrsValEn&&num.detail.attrsValEs) {
          // this.formDynamic.template_value[idx].detail.push(num);
          this.formDynamic.template_value[idx].detail.push(num.detail.attrsVal);
          this.formDynamic.template_value[idx].detail_english.push(num.detail.attrsValEn);
          this.formDynamic.template_value[idx].detail_spanish.push(num.detail.attrsValEs);
          var hash = {};
          this.formDynamic.template_value[idx].detail = this.formDynamic.template_value[idx].detail.reduce(function (item, next) {
            /* eslint-disable */
            hash[next] ? '' : hash[next] = true && item.push(next);
            return item
          }, [])
          this.formDynamic.template_value[idx].inputVisible = false
        } else {
          this.$message.warning(this.lang?'请添加属性':'Añada atributos');
        }
      },
    showInput(item) {
      this.$set(item, 'inputVisible', true)
    },
    hideInput(item) {
      this.$set(item, 'inputVisible', false)
    },
      // 提交
      handleSubmit (name) {
        this.$refs[name].validate((valid) => {
          if (valid) {
            if (this.formDynamic.template_value.length === 0) {
              return this.$message.warning(this.lang?'请至少添加一条属性规格！':'Por favor, añada al menos una especificación de propiedad.');
            }
            setTimeout(() => {
              this.currentRow.attr_template_id? attrEdittApi(this.currentRow.attr_template_id,this.formDynamic).then(res => {
                this.$message.success(res.message);
                setTimeout(() => {
                  this.$msgbox.close()
                }, 500);
                setTimeout(() => {
                  this.clear();
                  this.$emit('getList');
                }, 600);
              }).catch(res => {
                this.$message.error(res.message);
              }):attrCreatApi(this.formDynamic).then(res => {
                this.$message.success(res.message);
                setTimeout(() => {
                  this.$msgbox.close()
                }, 500);
                setTimeout(() => {
                  this.$emit('getList');
                  this.clear();
                }, 600);
              }).catch(res => {
                this.$message.error(res.message);
              })
            }, 1200);
          } else {
            return false
          }
        })
      },
      clear () {
        this.$refs['formDynamic'].resetFields();
        this.formDynamic.template_value = [];
        this.formDynamic.template_name=''
        this.isBtn = false;
        this.attrsName = '';
        this.attrsVal = '';
      },
      handleInputConfirm() {
        const inputValue = this.inputValue
        if (inputValue) {
          this.dynamicTags.push(inputValue)
        }
        this.inputVisible = false
        this.inputValue = ''
      }
    }
  }
</script>

<style scoped lang="scss">
  .button-new-tag {
    height: 28px;
    line-height: 26px;
    padding-top: 0;
    padding-bottom: 0;
  }
  .input-new-tag {
    width:120px;
    margin-left: 10px;
    vertical-align: bottom;
  }
  .footer{
    justify-content: flex-end;
  }
</style>
