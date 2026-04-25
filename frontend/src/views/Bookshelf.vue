<template>
  <div class="bookshelf-page">
    <div class="container">
      <div class="page-header">
        <h1>我的书架</h1>
        <div class="header-actions">
          <el-select v-model="sortBy" size="small" @change="handleSortChange">
            <el-option label="按更新时间" value="updated_at" />
            <el-option label="按添加时间" value="created_at" />
            <el-option label="按自定义排序" value="sort_order" />
          </el-select>
          <el-button
            v-if="books.length > 0"
            size="small"
            @click="toggleSortMode"
          >
            <el-icon v-if="sortMode"><Check /></el-icon>
            <el-icon v-else><Sort /></el-icon>
            {{ sortMode ? '完成排序' : '排序' }}
          </el-button>
        </div>
      </div>
      
      <div class="bookshelf-grid" v-if="books.length > 0">
        <draggable
          v-model="books"
          :disabled="!sortMode"
          handle=".sort-handle"
          item-key="id"
          @end="handleDragEnd"
          class="drag-list"
        >
          <template #item="{ element, index }">
            <div class="book-item" :class="{ 'sort-mode': sortMode }">
              <div class="sort-handle" v-if="sortMode">
                <el-icon><Rank /></el-icon>
              </div>
              <div class="book-cover" @click="goToRead(element)">
                <img :src="element.cover || 'https://picsum.photos/200/280'" :alt="element.title" />
                <div class="progress-overlay" v-if="element.chapter_id > 0">
                  <el-progress
                    type="circle"
                    :percentage="calculateProgress(element)"
                    :width="40"
                    :stroke-width="4"
                  />
                </div>
              </div>
              <div class="book-info">
                <h3 class="book-title" :title="element.title">{{ element.title }}</h3>
                <p class="book-author">{{ element.author }}</p>
                <p class="book-progress" v-if="element.current_chapter_title">
                  读到：{{ element.current_chapter_title }}
                </p>
                <p class="book-progress" v-else>
                  未开始阅读
                </p>
              </div>
              <div class="book-actions">
                <el-button
                  type="primary"
                  size="small"
                  @click="goToRead(element)"
                >
                  继续阅读
                </el-button>
                <el-button
                  type="danger"
                  text
                  size="small"
                  @click="handleRemove(element)"
                >
                  移除
                </el-button>
              </div>
            </div>
          </template>
        </draggable>
      </div>
      
      <EmptyState
        v-else
        icon="Collection"
        text="书架空空如也"
        :show-action="true"
        action-text="去发现好书"
        @action="goToHome"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { bookshelfApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import draggable from 'vuedraggable'
import { ElMessage, ElMessageBox } from 'element-plus'

const router = useRouter()
const userStore = useUserStore()

const books = ref([])
const sortBy = ref('updated_at')
const sortMode = ref(false)
const loading = ref(false)

const fetchBooks = async () => {
  loading.value = true
  try {
    const res = await bookshelfApi.getList({
      sort: sortBy.value,
    })
    books.value = res.data.list
  } catch (error) {
    ElMessage.error('获取书架失败')
  } finally {
    loading.value = false
  }
}

const calculateProgress = (book) => {
  if (!book.chapter_count || book.chapter_count === 0) return 0
  const chapters = books.value.find(b => b.novel_id === book.novel_id)
  if (!chapters || !chapters.chapter_count) return 0
  
  const total = chapters.chapter_count
  const current = book.chapter_id
  if (current === 0) return 0
  
  return Math.min(Math.round((current / total) * 100), 100)
}

const goToRead = (book) => {
  if (book.chapter_id > 0) {
    router.push(`/read/${book.novel_id}/${book.chapter_id}`)
  } else {
    router.push(`/read/${book.novel_id}`)
  }
}

const goToHome = () => {
  router.push('/')
}

const handleRemove = async (book) => {
  try {
    await ElMessageBox.confirm(
      `确定要将《${book.title}》从书架移除吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await bookshelfApi.remove(book.novel_id)
    ElMessage.success('已从书架移除')
    fetchBooks()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('移除失败')
    }
  }
}

const toggleSortMode = () => {
  sortMode.value = !sortMode.value
}

const handleSortChange = () => {
  fetchBooks()
}

const handleDragEnd = async () => {
  if (!sortMode.value) return
  
  const sortedIds = books.value.map(book => book.id)
  try {
    await bookshelfApi.updateSort({ sorted_ids: sortedIds })
    ElMessage.success('排序已保存')
  } catch (error) {
    ElMessage.error('保存排序失败')
  }
}

onMounted(() => {
  if (userStore.isLoggedIn) {
    fetchBooks()
  }
})
</script>

<style lang="scss" scoped>
.bookshelf-page {
  padding: 20px 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  
  h1 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin: 0;
  }
}

.header-actions {
  display: flex;
  gap: 12px;
}

.drag-list {
  display: contents;
}

.bookshelf-grid {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.book-item {
  display: flex;
  gap: 16px;
  padding: 16px;
  background-color: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  transition: all 0.3s;
  
  &:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
  }
  
  &.sort-mode {
    .book-cover,
    .book-info {
      cursor: move;
    }
  }
}

.sort-handle {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  cursor: grab;
  color: #999;
  font-size: 20px;
  
  &:active {
    cursor: grabbing;
  }
}

.book-cover {
  position: relative;
  width: 100px;
  flex-shrink: 0;
  cursor: pointer;
  
  img {
    width: 100%;
    aspect-ratio: 3/4;
    object-fit: cover;
    border-radius: 8px;
  }
}

.progress-overlay {
  position: absolute;
  bottom: 8px;
  right: 8px;
  background-color: rgba(255, 255, 255, 0.95);
  border-radius: 50%;
  padding: 4px;
}

.book-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  cursor: pointer;
}

.book-title {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin: 0 0 8px 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.book-author {
  font-size: 14px;
  color: #666;
  margin: 0 0 8px 0;
}

.book-progress {
  font-size: 13px;
  color: #999;
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.book-actions {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 8px;
}

@media (max-width: 768px) {
  .bookshelf-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .page-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    
    h1 {
      font-size: 20px;
    }
  }
  
  .book-item {
    padding: 12px;
    gap: 12px;
  }
  
  .sort-handle {
    width: 30px;
  }
  
  .book-cover {
    width: 80px;
  }
  
  .book-title {
    font-size: 14px;
  }
  
  .book-actions {
    .el-button {
      font-size: 12px;
      padding: 8px 12px;
    }
  }
}
</style>
