<template>
  <div class="home-page">
    <div class="container">
      <section class="category-section">
        <h2 class="section-title">小说分类</h2>
        <div class="category-grid">
          <div
            v-for="category in categories"
            :key="category.id"
            class="category-item"
            @click="goToCategory(category)"
          >
            <div class="category-icon">
              <el-icon :size="32"><FolderOpened /></el-icon>
            </div>
            <span class="category-name">{{ category.name }}</span>
          </div>
        </div>
      </section>

      <section class="recommend-section" v-if="recommendNovels.length > 0">
        <h2 class="section-title">
          <el-icon><Star /></el-icon>
          推荐小说
        </h2>
        <div class="novel-grid">
          <NovelCard
            v-for="novel in recommendNovels"
            :key="novel.id"
            :novel="novel"
          />
        </div>
      </section>

      <section class="latest-section">
        <h2 class="section-title">
          <el-icon><Clock /></el-icon>
          最新小说
        </h2>
        <div class="novel-grid">
          <NovelCard
            v-for="novel in latestNovels"
            :key="novel.id"
            :novel="novel"
          />
        </div>
        <div class="load-more" v-if="hasMore">
          <el-button type="primary" plain :loading="loading" @click="loadMore">
            加载更多
          </el-button>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { novelApi, CategoryController } from '@/api'
import NovelCard from '@/components/NovelCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'

const router = useRouter()

const categories = ref([])
const recommendNovels = ref([])
const latestNovels = ref([])
const page = ref(1)
const hasMore = ref(true)
const loading = ref(false)

const fetchCategories = async () => {
  try {
    const res = await novelApi.getCategories()
    categories.value = res.data
  } catch (error) {
    console.error('获取分类失败:', error)
  }
}

const fetchRecommend = async () => {
  try {
    const res = await novelApi.getRecommend()
    recommendNovels.value = res.data
  } catch (error) {
    console.error('获取推荐失败:', error)
  }
}

const fetchLatest = async (reset = true) => {
  if (loading.value) return
  loading.value = true
  
  try {
    const res = await novelApi.getNovels({
      page: reset ? 1 : page.value,
      page_size: 12,
    })
    
    if (reset) {
      latestNovels.value = res.data.list
      page.value = 2
    } else {
      latestNovels.value = [...latestNovels.value, ...res.data.list]
      page.value++
    }
    
    hasMore.value = latestNovels.value.length < res.data.total
  } catch (error) {
    ElMessage.error('获取小说列表失败')
  } finally {
    loading.value = false
  }
}

const goToCategory = (category) => {
  router.push(`/category/${category.id}`)
}

onMounted(() => {
  fetchCategories()
  fetchRecommend()
  fetchLatest(true)
})
</script>

<style lang="scss" scoped>
.home-page {
  padding: 20px 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 18px;
  font-weight: 600;
  color: #333;
  margin: 0 0 20px 0;
  padding-bottom: 10px;
  border-bottom: 2px solid #409eff;
}

.category-section {
  margin-bottom: 40px;
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 16px;
}

.category-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 20px 16px;
  background-color: #fff;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s;
  
  &:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(64, 158, 255, 0.15);
    background-color: #f5faff;
    
    .category-icon {
      color: #409eff;
    }
  }
}

.category-icon {
  width: 56px;
  height: 56px;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #f5f7fa;
  border-radius: 50%;
  color: #666;
  margin-bottom: 12px;
  transition: all 0.3s;
}

.category-name {
  font-size: 14px;
  color: #333;
  font-weight: 500;
}

.recommend-section,
.latest-section {
  margin-bottom: 40px;
}

.novel-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 20px;
}

.load-more {
  text-align: center;
  margin-top: 30px;
}

@media (max-width: 768px) {
  .home-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .category-grid {
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
  }
  
  .category-item {
    padding: 16px 12px;
  }
  
  .category-icon {
    width: 44px;
    height: 44px;
    margin-bottom: 8px;
    
    .el-icon {
      font-size: 24px !important;
    }
  }
  
  .category-name {
    font-size: 12px;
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
