<template>
  <div class="search-page">
    <div class="container">
      <div class="search-header">
        <el-input
          v-model="keyword"
          placeholder="搜索小说名称、作者"
          size="large"
          clearable
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
          <template #append>
            <el-button type="primary" @click="handleSearch" :loading="loading">
              搜索
            </el-button>
          </template>
        </el-input>
      </div>
      
      <div class="search-history" v-if="!keyword && history.length > 0">
        <div class="section-header">
          <span>搜索历史</span>
          <el-button text size="small" @click="clearHistory">
            <el-icon><Delete /></el-icon>
            清空
          </el-button>
        </div>
        <div class="history-tags">
          <div
            v-for="(item, index) in history"
            :key="index"
            class="history-tag"
            @click="searchKeyword(item)"
          >
            {{ item }}
          </div>
        </div>
      </div>
      
      <div class="search-results" v-if="keyword">
        <div class="section-header">
          搜索 "<span class="keyword">{{ keyword }}</span>" 的结果
          <span class="count" v-if="total > 0">(共 {{ total }} 条)</span>
        </div>
        
        <div class="novel-grid" v-if="novels.length > 0">
          <NovelCard
            v-for="novel in novels"
            :key="novel.id"
            :novel="novel"
          />
        </div>
        
        <EmptyState
          v-else-if="!loading"
          icon="Search"
          text="未找到相关小说"
          :show-action="true"
          action-text="去首页看看"
          @action="goHome"
        />
        
        <div class="load-more" v-if="hasMore">
          <el-button type="primary" plain :loading="loading" @click="loadMore">
            加载更多
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { novelApi } from '@/api'
import NovelCard from '@/components/NovelCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'

const router = useRouter()
const route = useRoute()

const keyword = ref(route.query.keyword || '')
const novels = ref([])
const history = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const hasMore = ref(true)

const HISTORY_KEY = 'search_history'

const loadHistory = () => {
  const saved = localStorage.getItem(HISTORY_KEY)
  if (saved) {
    history.value = JSON.parse(saved)
  }
}

const saveHistory = (word) => {
  const index = history.value.indexOf(word)
  if (index > -1) {
    history.value.splice(index, 1)
  }
  history.value.unshift(word)
  history.value = history.value.slice(0, 10)
  localStorage.setItem(HISTORY_KEY, JSON.stringify(history.value))
}

const clearHistory = () => {
  history.value = []
  localStorage.removeItem(HISTORY_KEY)
}

const searchKeyword = (word) => {
  keyword.value = word
  handleSearch()
}

const handleSearch = async () => {
  if (!keyword.value.trim()) {
    return
  }
  
  saveHistory(keyword.value.trim())
  novels.value = []
  page.value = 1
  await fetchNovels(true)
}

const fetchNovels = async (reset = true) => {
  if (loading.value || !keyword.value.trim()) return
  
  loading.value = true
  try {
    const res = await novelApi.search(keyword.value.trim(), {
      page: reset ? 1 : page.value,
      page_size: 12,
    })
    
    if (reset) {
      novels.value = res.data.list
      page.value = 2
    } else {
      novels.value = [...novels.value, ...res.data.list]
      page.value++
    }
    
    total.value = res.data.total
    hasMore.value = novels.value.length < res.data.total
  } catch (error) {
    ElMessage.error('搜索失败')
  } finally {
    loading.value = false
  }
}

const loadMore = () => {
  fetchNovels(false)
}

const goHome = () => {
  router.push('/')
}

watch(() => route.query.keyword, (newKeyword) => {
  if (newKeyword) {
    keyword.value = newKeyword
    handleSearch()
  }
})

onMounted(() => {
  loadHistory()
  if (keyword.value) {
    handleSearch()
  }
})
</script>

<style lang="scss" scoped>
.search-page {
  padding: 20px 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.search-header {
  margin-bottom: 30px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  font-size: 16px;
  font-weight: 500;
  color: #333;
  
  .keyword {
    color: #409eff;
  }
  
  .count {
    font-size: 14px;
    color: #999;
    font-weight: normal;
  }
}

.search-history {
  margin-bottom: 30px;
}

.history-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.history-tag {
  padding: 6px 16px;
  background-color: #f5f7fa;
  border-radius: 16px;
  font-size: 14px;
  color: #666;
  cursor: pointer;
  transition: all 0.3s;
  
  &:hover {
    background-color: #ecf5ff;
    color: #409eff;
  }
}

.novel-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 20px;
  margin-bottom: 24px;
}

.load-more {
  text-align: center;
}

@media (max-width: 768px) {
  .search-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .novel-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
  }
}

@media (max-width: 480px) {
  .novel-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
