<template>
  <div class="divBox">
    <el-card class="box-card">
      <div slot="header" class="clearfix">
        <el-button size="small" type="primary" @click="openAlbumForm()">添加专辑</el-button>
      </div>
      <el-table v-loading="loading" :data="albums" size="small">
        <el-table-column prop="album_id" label="ID" width="70" />
        <el-table-column prop="title" label="专辑标题（中文）" min-width="180" />
        <el-table-column prop="title_english" label="专辑标题（英文）" min-width="180" />
        <el-table-column prop="title_spanish" label="专辑标题（西语）" min-width="180" />
        <el-table-column prop="sort" label="排序" width="90" />
        <el-table-column label="是否显示" width="110">
          <template slot-scope="scope">{{ Number(scope.row.status) === 1 ? '显示' : '隐藏' }}</template>
        </el-table-column>
        <el-table-column prop="product_count" label="商品数" width="90" />
        <el-table-column label="操作" width="220" fixed="right">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="openProducts(scope.row)">选择商品</el-button>
            <el-button type="text" size="small" @click="openAlbumForm(scope.row)">编辑</el-button>
            <el-button type="text" size="small" @click="removeAlbum(scope.row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <div class="block">
        <el-pagination
          :page-sizes="[10, 20, 40, 80]"
          :page-size="pagination.limit"
          :current-page="pagination.page"
          layout="total, sizes, prev, pager, next, jumper"
          :total="pagination.total"
          @size-change="changeLimit"
          @current-change="changePage"
        />
      </div>
    </el-card>

    <el-dialog :title="albumForm.album_id ? '编辑推广专辑' : '添加推广专辑'" :visible.sync="albumDialog" width="560px">
      <el-form ref="albumForm" :model="albumForm" :rules="albumRules" label-width="135px">
        <el-form-item label="专辑标题（中文）" prop="title">
          <el-input v-model="albumForm.title" maxlength="120" />
        </el-form-item>
        <el-form-item label="专辑标题（英文）">
          <el-input v-model="albumForm.title_english" maxlength="120" />
        </el-form-item>
        <el-form-item label="专辑标题（西语）">
          <el-input v-model="albumForm.title_spanish" maxlength="120" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="albumForm.sort" :min="0" :max="999999" />
        </el-form-item>
        <el-form-item label="是否显示">
          <el-switch v-model="albumForm.status" :active-value="1" :inactive-value="0" active-text="显示" inactive-text="隐藏" />
        </el-form-item>
      </el-form>
      <span slot="footer">
        <el-button size="small" @click="albumDialog = false">取消</el-button>
        <el-button size="small" type="primary" :loading="savingAlbum" @click="saveAlbum">保存</el-button>
      </span>
    </el-dialog>

    <el-dialog :title="`${activeAlbum.title || ''} - 商品管理`" :visible.sync="productsDialog" width="900px">
      <div class="product-search">
        <el-input
          v-model="productKeyword"
          size="small"
          clearable
          placeholder="按商品名称或商品ID搜索"
          @keyup.enter.native="searchProducts(1)"
        >
          <el-button slot="append" icon="el-icon-search" @click="searchProducts(1)" />
        </el-input>
      </div>
      <el-table v-loading="productSearchLoading" :data="searchResults" size="small" max-height="250">
        <el-table-column prop="product_id" label="ID" width="80" />
        <el-table-column label="图片" width="80">
          <template slot-scope="scope">
            <el-image :src="scope.row.image" style="width: 42px; height: 42px" fit="cover" />
          </template>
        </el-table-column>
        <el-table-column prop="store_name" label="商品名称" min-width="220" />
        <el-table-column label="操作" width="90">
          <template slot-scope="scope">
            <el-button type="text" size="small" :disabled="isSelected(scope.row.product_id)" @click="addProduct(scope.row)">
              {{ isSelected(scope.row.product_id) ? '已添加' : '添加' }}
            </el-button>
          </template>
        </el-table-column>
      </el-table>
      <div class="block">
        <el-pagination
          :page-sizes="[10, 20, 40]"
          :page-size="productPagination.limit"
          :current-page="productPagination.page"
          layout="total, sizes, prev, pager, next"
          :total="productPagination.total"
          @size-change="changeProductLimit"
          @current-change="searchProducts"
        />
      </div>

      <div class="selected-title">已选商品（可修改展示排序）</div>
      <el-table :data="selectedProducts" size="small" max-height="250">
        <el-table-column prop="product_id" label="ID" width="80" />
        <el-table-column label="图片" width="80">
          <template slot-scope="scope">
            <el-image :src="scope.row.image" style="width: 42px; height: 42px" fit="cover" />
          </template>
        </el-table-column>
        <el-table-column prop="store_name" label="商品名称" min-width="220" />
        <el-table-column label="排序" width="150">
          <template slot-scope="scope">
            <el-input-number v-model="scope.row.sort" size="small" :min="0" :max="999999" />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="80">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="removeProduct(scope.$index)">移除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <span slot="footer">
        <el-button size="small" @click="productsDialog = false">关闭</el-button>
        <el-button size="small" type="primary" :loading="savingProducts" @click="saveProducts">保存商品及排序</el-button>
      </span>
    </el-dialog>
  </div>
</template>

<script>
import {
  promotionAlbumCreateApi,
  promotionAlbumDeleteApi,
  promotionAlbumListApi,
  promotionAlbumProductSearchApi,
  promotionAlbumProductsApi,
  promotionAlbumSaveProductsApi,
  promotionAlbumUpdateApi
} from '@/api/promotionAlbum'

export default {
  name: 'PromotionAlbum',
  data() {
    return {
      loading: false,
      savingAlbum: false,
      savingProducts: false,
      productSearchLoading: false,
      albums: [],
      pagination: { page: 1, limit: 20, total: 0 },
      albumDialog: false,
      productsDialog: false,
      albumForm: this.emptyAlbum(),
      albumRules: {
        title: [{ required: true, message: '请填写中文标题', trigger: 'blur' }]
      },
      activeAlbum: {},
      productKeyword: '',
      searchResults: [],
      selectedProducts: [],
      productPagination: { page: 1, limit: 10, total: 0 }
    }
  },
  mounted() {
    this.getAlbums()
  },
  methods: {
    emptyAlbum() {
      return { album_id: 0, title: '', title_english: '', title_spanish: '', sort: 0, status: 1 }
    },
    getAlbums() {
      this.loading = true
      promotionAlbumListApi(this.pagination).then(res => {
        this.albums = res.data.list
        this.pagination.total = res.data.count
      }).catch(({ message }) => {
        this.$message.error(message)
      }).finally(() => {
        this.loading = false
      })
    },
    changePage(page) {
      this.pagination.page = page
      this.getAlbums()
    },
    changeLimit(limit) {
      this.pagination.limit = limit
      this.pagination.page = 1
      this.getAlbums()
    },
    openAlbumForm(row) {
      this.albumForm = row ? Object.assign(this.emptyAlbum(), row) : this.emptyAlbum()
      this.albumDialog = true
      this.$nextTick(() => this.$refs.albumForm && this.$refs.albumForm.clearValidate())
    },
    saveAlbum() {
      this.$refs.albumForm.validate(valid => {
        if (!valid) return
        this.savingAlbum = true
        const request = this.albumForm.album_id
          ? promotionAlbumUpdateApi(this.albumForm.album_id, this.albumForm)
          : promotionAlbumCreateApi(this.albumForm)
        request.then(({ message }) => {
          this.$message.success(message)
          this.albumDialog = false
          this.getAlbums()
        }).catch(({ message }) => {
          this.$message.error(message)
        }).finally(() => {
          this.savingAlbum = false
        })
      })
    },
    removeAlbum(row) {
      this.$modalSure(`确定删除专辑“${row.title}”及其商品关联吗？`).then(() => {
        promotionAlbumDeleteApi(row.album_id).then(({ message }) => {
          this.$message.success(message)
          this.getAlbums()
        }).catch(({ message }) => this.$message.error(message))
      })
    },
    openProducts(album) {
      this.activeAlbum = album
      this.productsDialog = true
      this.productKeyword = ''
      this.productPagination.page = 1
      this.selectedProducts = []
      promotionAlbumProductsApi(album.album_id).then(res => {
        this.selectedProducts = res.data.list
        this.searchProducts(1)
      }).catch(({ message }) => this.$message.error(message))
    },
    searchProducts(page) {
      this.productSearchLoading = true
      if (page) this.productPagination.page = page
      promotionAlbumProductSearchApi({
        ...this.productPagination,
        keyword: this.productKeyword
      }).then(res => {
        this.searchResults = res.data.list
        this.productPagination.total = res.data.count
      }).catch(({ message }) => {
        this.$message.error(message)
      }).finally(() => {
        this.productSearchLoading = false
      })
    },
    changeProductLimit(limit) {
      this.productPagination.limit = limit
      this.searchProducts(1)
    },
    isSelected(productId) {
      return this.selectedProducts.some(product => Number(product.product_id) === Number(productId))
    },
    addProduct(product) {
      if (this.isSelected(product.product_id)) return
      this.selectedProducts.push(Object.assign({}, product, { sort: (this.selectedProducts.length + 1) * 10 }))
    },
    removeProduct(index) {
      this.selectedProducts.splice(index, 1)
    },
    saveProducts() {
      this.savingProducts = true
      promotionAlbumSaveProductsApi(this.activeAlbum.album_id, {
        products: this.selectedProducts.map(({ product_id, sort }) => ({ product_id, sort }))
      }).then(({ message }) => {
        this.$message.success(message)
        this.productsDialog = false
        this.getAlbums()
      }).catch(({ message }) => {
        this.$message.error(message)
      }).finally(() => {
        this.savingProducts = false
      })
    }
  }
}
</script>

<style scoped>
.product-search {
  width: 360px;
  margin-bottom: 12px;
}
.selected-title {
  margin: 18px 0 10px;
  font-weight: 600;
}
</style>
