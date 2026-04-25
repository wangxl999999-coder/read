<template>
  <div class="admin-novels-page">
    <div class="page-toolbar">
      <el-input
        v-model="searchForm.keyword"
        placeholder="搜索书名、作者"
        style="width: 250px"
        clearable
        @keyup.enter="handleSearch"
        @clear="handleSearch"
      />
      <el-select
        v-model="searchForm.category_id"
        placeholder="选择分类"
        clearable
        @change="handleSearch"
      >
        <el-option
          v-for="category in categories"
          :key="category.id"
          :label="category.name"
          :value="category.id"
        />
      </el-select>
      <el-select
        v-model="searchForm.status"
        placeholder="选择状态"
        clearable
        @change="handleSearch"
      >
        <el-option label="已完结" :value="0" />
        <el-option label="连载中" :value="1" />
      </el-select>
      <el-button type="primary" @click="showCreateDialog = true">
        <el-icon><Plus /></el-icon>
        添加小说
      </el-button>
    </div>
    
    <el-table
      :data="novels"
      v-loading="loading"
      style="width: 100%; margin-bottom: 20px"
    >
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="title" label="书名" min-width="180">
        <template #default="{ row }">
          <div class="novel-cell">
            <img
              :src="row.cover || 'https://picsum.photos/40/56'"
              class="novel-cover"
            />
            <span>{{ row.title }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column prop="author" label="作者" width="100" />
      <el-table-column prop="category_name" label="分类" width="80" />
      <el-table-column prop="word_count" label="字数" width="100">
        <template #default="{ row }">
          {{ formatWordCount(row.word_count) }}
        </template>
      </el-table-column>
      <el-table-column prop="view_count" label="浏览量" width="80">
        <template #default="{ row }">
          {{ formatNumber(row.view_count) }}
        </template>
      </el-table-column>
      <el-table-column prop="is_recommend" label="推荐" width="60">
        <template #default="{ row }">
          <el-tag v-if="row.is_recommend === 1" type="success" size="small">是</el-tag>
          <el-tag v-else type="info" size="small">否</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="80">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'warning' : 'success'" size="small">
            {{ row.status === 1 ? '连载中' : '已完结' }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="200" fixed="right">
        <template #default="{ row }">
          <el-button text size="small" @click="viewChapters(row)">
            章节
          </el-button>
          <el-button type="primary" text size="small" @click="editNovel(row)">
            编辑
          </el-button>
          <el-button type="danger" text size="small" @click="deleteNovel(row)">
            删除
          </el-button>
        </template>
      </el-table-column>
    </el-table>
    
    <el-pagination
      v-model:current-page="pagination.page"
      v-model:page-size="pagination.pageSize"
      :page-sizes="[10, 20, 50, 100]"
      :total="pagination.total"
      layout="total, sizes, prev, pager, next"
      @size-change="fetchNovels"
      @current-change="fetchNovels"
    />
    
    <el-dialog
      v-model="showCreateDialog"
      :title="editingNovel ? '编辑小说' : '添加小说'"
      width="600px"
      :close-on-click-modal="false"
    >
      <el-form :model="novelForm" :rules="novelRules" ref="novelFormRef" label-width="100px">
        <el-form-item label="书名" prop="title">
          <el-input v-model="novelForm.title" placeholder="请输入书名" />
        </el-form-item>
        <el-form-item label="作者" prop="author">
          <el-input v-model="novelForm.author" placeholder="请输入作者" />
        </el-form-item>
        <el-form-item label="分类" prop="category_id">
          <el-select v-model="novelForm.category_id" placeholder="请选择分类" style="width: 100%">
            <el-option
              v-for="category in categories"
              :key="category.id"
              :label="category.name"
              :value="category.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="封面">
          <el-input v-model="novelForm.cover" placeholder="请输入封面图片URL" />
        </el-form-item>
        <el-form-item label="简介">
          <el-input
            v-model="novelForm.description"
            type="textarea"
            :rows="4"
            placeholder="请输入简介"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="novelForm.status">
            <el-radio :value="1">连载中</el-radio>
            <el-radio :value="0">已完结</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="推荐">
          <el-radio-group v-model="novelForm.is_recommend">
            <el-radio :value="1">是</el-radio>
            <el-radio :value="0">否</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="字数">
          <el-input-number v-model="novelForm.word_count" :min="0" :step="1000" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showCreateDialog = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="saveNovel">
          保存
        </el-button>
      </template>
    </el-dialog>
    
    <el-dialog
      v-model="showChapterDialog"
      title="章节目录"
      width="800px"
    >
      <div class="chapter-toolbar">
        <el-button type="primary" @click="addChapter">
          <el-icon><Plus /></el-icon>
          添加章节
        </el-button>
      </div>
      
      <el-table :data="chapters" style="width: 100%; margin-top: 16px">
        <el-table-column prop="sort" label="序号" width="80" />
        <el-table-column prop="title" label="章节标题" min-width="200" />
        <el-table-column prop="word_count" label="字数" width="100">
          <template #default="{ row }">
            {{ formatWordCount(row.word_count) }}
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="180">
          <template #default="{ row }">
            {{ formatTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="160">
          <template #default="{ row }">
            <el-button type="primary" text size="small" @click="editChapter(row)">
              编辑
            </el-button>
            <el-button type="danger" text size="small" @click="deleteChapter(row)">
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-dialog>
    
    <el-dialog
      v-model="showChapterForm"
      :title="editingChapter ? '编辑章节' : '添加章节'"
      width="600px"
    >
      <el-form :model="chapterForm" label-width="100px">
        <el-form-item label="章节标题">
          <el-input v-model="chapterForm.title" placeholder="请输入章节标题" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="chapterForm.sort" :min="1" />
        </el-form-item>
        <el-form-item label="字数">
          <el-input-number v-model="chapterForm.word_count" :min="0" />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="chapterForm.status">
            <el-radio :value="1">正常</el-radio>
            <el-radio :value="0">下架</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="章节内容">
          <el-input
            v-model="chapterForm.content"
            type="textarea"
            :rows="12"
            placeholder="请输入章节内容"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showChapterForm = false">取消</el-button>
        <el-button type="primary" :loading="savingChapter" @click="saveChapter">
          保存
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { adminApi, novelApi } from '@/api'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'

const loading = ref(false)
const saving = ref(false)
const savingChapter = ref(false)

const searchForm = reactive({
  keyword: '',
  category_id: undefined,
  status: undefined,
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0,
})

const novels = ref([])
const chapters = ref([])
const categories = ref([])

const showCreateDialog = ref(false)
const showChapterDialog = ref(false)
const showChapterForm = ref(false)

const editingNovel = ref(null)
const editingChapter = ref(null)
const currentNovelId = ref(0)

const novelFormRef = ref(null)

const novelForm = reactive({
  id: null,
  title: '',
  author: '',
  category_id: null,
  cover: '',
  description: '',
  status: 1,
  is_recommend: 0,
  word_count: 0,
})

const chapterForm = reactive({
  id: null,
  novel_id: 0,
  title: '',
  sort: 1,
  word_count: 0,
  status: 1,
  content: '',
})

const novelRules = {
  title: [{ required: true, message: '请输入书名', trigger: 'blur' }],
  author: [{ required: true, message: '请输入作者', trigger: 'blur' }],
  category_id: [{ required: true, message: '请选择分类', trigger: 'change' }],
}

const formatWordCount = (count) => {
  if (!count) return '0'
  if (count >= 10000) {
    return (count / 10000).toFixed(1) + '万'
  }
  return count.toString()
}

const formatNumber = (num) => {
  if (!num) return '0'
  if (num >= 10000) {
    return (num / 10000).toFixed(1) + '万'
  }
  return num.toString()
}

const formatTime = (time) => {
  if (!time) return '-'
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const fetchCategories = async () => {
  try {
    const res = await novelApi.getCategories()
    categories.value = res.data
  } catch (error) {
    console.error('获取分类失败:', error)
  }
}

const fetchNovels = async () => {
  loading.value = true
  try {
    const res = await adminApi.getNovels({
      page: pagination.page,
      page_size: pagination.pageSize,
      keyword: searchForm.keyword || undefined,
      category_id: searchForm.category_id,
      status: searchForm.status,
    })
    novels.value = res.data.list
    pagination.total = res.data.total
  } catch (error) {
    ElMessage.error('获取小说列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchNovels()
}

const resetNovelForm = () => {
  novelForm.id = null
  novelForm.title = ''
  novelForm.author = ''
  novelForm.category_id = null
  novelForm.cover = ''
  novelForm.description = ''
  novelForm.status = 1
  novelForm.is_recommend = 0
  novelForm.word_count = 0
}

const editNovel = (row) => {
  editingNovel.value = row
  novelForm.id = row.id
  novelForm.title = row.title
  novelForm.author = row.author
  novelForm.category_id = row.category_id
  novelForm.cover = row.cover
  novelForm.description = row.description
  novelForm.status = row.status
  novelForm.is_recommend = row.is_recommend
  novelForm.word_count = row.word_count
  showCreateDialog.value = true
}

const saveNovel = async () => {
  const valid = await novelFormRef.value?.validate().catch(() => false)
  if (!valid) return
  
  saving.value = true
  try {
    await adminApi.createNovel({
      id: novelForm.id,
      title: novelForm.title,
      author: novelForm.author,
      category_id: novelForm.category_id,
      cover: novelForm.cover,
      description: novelForm.description,
      status: novelForm.status,
      is_recommend: novelForm.is_recommend,
      word_count: novelForm.word_count,
    })
    
    ElMessage.success(novelForm.id ? '更新成功' : '添加成功')
    showCreateDialog.value = false
    resetNovelForm()
    fetchNovels()
  } catch (error) {
    ElMessage.error('保存失败')
  } finally {
    saving.value = false
  }
}

const deleteNovel = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除小说《${row.title}》吗？删除后将无法恢复。`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.deleteNovel(row.id)
    ElMessage.success('删除成功')
    fetchNovels()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

const viewChapters = async (row) => {
  currentNovelId.value = row.id
  try {
    const res = await adminApi.getNovelChapters(row.id)
    chapters.value = res.data
  } catch (error) {
    ElMessage.error('获取章节列表失败')
  }
  showChapterDialog.value = true
}

const addChapter = () => {
  editingChapter.value = null
  chapterForm.id = null
  chapterForm.novel_id = currentNovelId.value
  chapterForm.title = ''
  chapterForm.sort = chapters.value.length + 1
  chapterForm.word_count = 0
  chapterForm.status = 1
  chapterForm.content = ''
  showChapterForm.value = true
}

const editChapter = (row) => {
  editingChapter.value = row
  chapterForm.id = row.id
  chapterForm.novel_id = row.novel_id
  chapterForm.title = row.title
  chapterForm.sort = row.sort
  chapterForm.word_count = row.word_count
  chapterForm.status = row.status
  chapterForm.content = ''
  showChapterForm.value = true
}

const saveChapter = async () => {
  if (!chapterForm.title.trim()) {
    ElMessage.warning('请输入章节标题')
    return
  }
  
  savingChapter.value = true
  try {
    await adminApi.saveChapter({
      id: chapterForm.id,
      novel_id: chapterForm.novel_id,
      title: chapterForm.title,
      sort: chapterForm.sort,
      word_count: chapterForm.word_count,
      status: chapterForm.status,
      content: chapterForm.content,
    })
    
    ElMessage.success(chapterForm.id ? '更新成功' : '添加成功')
    showChapterForm.value = false
    viewChapters({ id: chapterForm.novel_id })
  } catch (error) {
    ElMessage.error('保存失败')
  } finally {
    savingChapter.value = false
  }
}

const deleteChapter = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除章节《${row.title}》吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.deleteChapter(row.id)
    ElMessage.success('删除成功')
    viewChapters({ id: chapterForm.novel_id || currentNovelId.value })
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

onMounted(() => {
  fetchCategories()
  fetchNovels()
})
</script>

<style lang="scss" scoped>
.admin-novels-page {
  .page-toolbar {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }
  
  .novel-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    
    .novel-cover {
      width: 40px;
      height: 56px;
      object-fit: cover;
      border-radius: 4px;
    }
  }
  
  .chapter-toolbar {
    display: flex;
    justify-content: flex-end;
  }
}

@media (max-width: 768px) {
  .admin-novels-page {
    .page-toolbar {
      flex-direction: column;
      
      .el-input,
      .el-select {
        width: 100% !important;
      }
    }
  }
}
</style>
