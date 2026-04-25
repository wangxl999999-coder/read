<template>
  <div class="novel-detail-page">
    <div class="container" v-loading="loading">
      <div class="novel-header">
        <div class="novel-cover">
          <img :src="coverUrl" :alt="novel.title" />
        </div>
        <div class="novel-info">
          <h1 class="novel-title">{{ novel.title }}</h1>
          <p class="novel-author">作者：{{ novel.author }}</p>
          <div class="novel-meta">
            <span class="category">{{ novel.category_name }}</span>
            <span class="status">{{ novel.status === 1 ? '连载中' : '已完结' }}</span>
            <span class="word-count">{{ formatWordCount(novel.word_count) }}字</span>
            <span class="view-count">{{ formatViewCount(novel.view_count) }}阅读</span>
          </div>
          <p class="novel-desc">{{ novel.description || '暂无简介' }}</p>
          
          <div class="novel-actions">
            <el-button
              type="primary"
              size="large"
              :loading="actionLoading"
              @click="handleBookshelf"
            >
              <el-icon v-if="!inShelf"><Plus /></el-icon>
              <el-icon v-else><Check /></el-icon>
              {{ inShelf ? '已在书架' : '加入书架' }}
            </el-button>
            <el-button
              size="large"
              :type="isFavorite ? 'danger' : 'default'"
              :loading="actionLoading"
              @click="handleFavorite"
            >
              <el-icon v-if="isFavorite"><StarFilled /></el-icon>
              <el-icon v-else><Star /></el-icon>
              {{ isFavorite ? '已收藏' : '收藏' }}
            </el-button>
            <el-button
              size="large"
              @click="startReading"
            >
              <el-icon><Reading /></el-icon>
              开始阅读
            </el-button>
          </div>
        </div>
      </div>
      
      <div class="novel-chapters">
        <div class="chapter-header">
          <h2>章节目录</h2>
          <span class="chapter-count">共 {{ novel.chapter_count || 0 }} 章</span>
        </div>
        
        <div class="chapter-list" v-if="chapters.length > 0">
          <template v-if="isExpanded">
            <div
              v-for="chapter in chapters"
              :key="chapter.id"
              class="chapter-item"
              @click="goToRead(chapter)"
            >
              <span class="chapter-title">{{ chapter.title }}</span>
              <span class="chapter-word">{{ formatWordCount(chapter.word_count) }}</span>
            </div>
          </template>
          <template v-else>
            <div
              v-for="chapter in chapters.slice(0, 10)"
              :key="chapter.id"
              class="chapter-item"
              @click="goToRead(chapter)"
            >
              <span class="chapter-title">{{ chapter.title }}</span>
              <span class="chapter-word">{{ formatWordCount(chapter.word_count) }}</span>
            </div>
            <div class="expand-btn" @click="toggleExpand">
              展开全部章节
              <el-icon><ArrowDown /></el-icon>
            </div>
          </template>
        </div>
        
        <EmptyState
          v-else
          icon="Document"
          text="暂无章节"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { novelApi, bookshelfApi, favoriteApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const novelId = computed(() => route.params.id)

const loading = ref(true)
const actionLoading = ref(false)
const novel = ref({})
const chapters = ref([])
const inShelf = ref(false)
const isFavorite = ref(false)
const isExpanded = ref(false)

const coverUrl = computed(() => {
  return novel.value.cover || 'https://picsum.photos/200/280'
})

const formatWordCount = (count) => {
  if (!count) return '0'
  if (count >= 10000) {
    return (count / 10000).toFixed(1) + '万'
  }
  return count.toString()
}

const formatViewCount = (count) => {
  if (!count) return '0'
  if (count >= 10000) {
    return (count / 10000).toFixed(1) + '万'
  }
  return count.toString()
}

const fetchNovelDetail = async () => {
  loading.value = true
  try {
    const res = await novelApi.getNovelDetail(novelId.value)
    novel.value = res.data
  } catch (error) {
    ElMessage.error('获取小说详情失败')
  } finally {
    loading.value = false
  }
}

const fetchChapters = async () => {
  try {
    const res = await novelApi.getChapters(novelId.value)
    chapters.value = res.data
  } catch (error) {
    console.error('获取章节列表失败:', error)
  }
}

const checkStatus = async () => {
  if (!userStore.isLoggedIn) return
  
  try {
    const [shelfRes, favRes] = await Promise.all([
      bookshelfApi.checkInShelf(novelId.value),
      favoriteApi.check(novelId.value),
    ])
    inShelf.value = shelfRes.data.in_shelf
    isFavorite.value = favRes.data.is_favorite
  } catch (error) {
    console.error('检查状态失败:', error)
  }
}

const handleBookshelf = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  if (inShelf.value) {
    return
  }
  
  actionLoading.value = true
  try {
    await bookshelfApi.add(novelId.value)
    inShelf.value = true
    ElMessage.success('已加入书架')
  } catch (error) {
    ElMessage.error('操作失败')
  } finally {
    actionLoading.value = false
  }
}

const handleFavorite = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  actionLoading.value = true
  try {
    const res = await favoriteApi.toggle(novelId.value)
    isFavorite.value = res.data.is_favorite
    ElMessage.success(res.message)
  } catch (error) {
    ElMessage.error('操作失败')
  } finally {
    actionLoading.value = false
  }
}

const startReading = () => {
  router.push(`/read/${novelId.value}`)
}

const goToRead = (chapter) => {
  router.push(`/read/${novelId.value}/${chapter.id}`)
}

const toggleExpand = () => {
  isExpanded.value = !isExpanded.value
}

onMounted(() => {
  fetchNovelDetail()
  fetchChapters()
  checkStatus()
})
</script>

<style lang="scss" scoped>
.novel-detail-page {
  padding: 20px 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.novel-header {
  display: flex;
  gap: 30px;
  background-color: #fff;
  border-radius: 12px;
  padding: 30px;
  margin-bottom: 30px;
}

.novel-cover {
  width: 180px;
  flex-shrink: 0;
  
  img {
    width: 100%;
    aspect-ratio: 3/4;
    object-fit: cover;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  }
}

.novel-info {
  flex: 1;
}

.novel-title {
  font-size: 28px;
  font-weight: 600;
  color: #333;
  margin: 0 0 12px 0;
}

.novel-author {
  font-size: 16px;
  color: #666;
  margin: 0 0 16px 0;
}

.novel-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 20px;
  
  span {
    padding: 4px 12px;
    background-color: #f5f7fa;
    border-radius: 4px;
    font-size: 13px;
    color: #666;
  }
  
  .category {
    background-color: #ecf5ff;
    color: #409eff;
  }
  
  .status {
    background-color: #f0f9eb;
    color: #67c23a;
  }
}

.novel-desc {
  font-size: 14px;
  color: #666;
  line-height: 1.8;
  margin: 0 0 24px 0;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.novel-actions {
  display: flex;
  gap: 16px;
}

.novel-chapters {
  background-color: #fff;
  border-radius: 12px;
  padding: 30px;
}

.chapter-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 15px;
  border-bottom: 1px solid #eee;
  
  h2 {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin: 0;
  }
  
  .chapter-count {
    font-size: 14px;
    color: #999;
  }
}

.chapter-list {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}

.chapter-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  background-color: #fafafa;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s;
  
  &:hover {
    background-color: #ecf5ff;
    color: #409eff;
  }
}

.chapter-title {
  font-size: 14px;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.chapter-word {
  font-size: 12px;
  color: #999;
  flex-shrink: 0;
  margin-left: 12px;
}

.expand-btn {
  grid-column: span 3;
  text-align: center;
  padding: 12px;
  color: #409eff;
  font-size: 14px;
  cursor: pointer;
  
  .el-icon {
    margin-left: 4px;
  }
}

@media (max-width: 768px) {
  .novel-detail-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .novel-header {
    flex-direction: column;
    padding: 20px;
    gap: 20px;
  }
  
  .novel-cover {
    width: 140px;
    margin: 0 auto;
  }
  
  .novel-title {
    font-size: 22px;
    text-align: center;
  }
  
  .novel-author {
    text-align: center;
  }
  
  .novel-meta {
    justify-content: center;
  }
  
  .novel-actions {
    flex-wrap: wrap;
    
    .el-button {
      flex: 1;
      min-width: 100px;
    }
  }
  
  .novel-chapters {
    padding: 20px;
  }
  
  .chapter-list {
    grid-template-columns: 1fr;
  }
  
  .expand-btn {
    grid-column: span 1;
  }
}
</style>
