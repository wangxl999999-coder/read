<template>
  <div class="category-page">
    <div class="container">
      <div class="page-header">
        <h1>小说分类</h1>
      </div>
      
      <div class="category-tabs">
        <div
          v-for="category in categories"
          :key="category.id"
          class="category-tab"
          :class="{ active: currentCategoryId === category.id }"
          @click="selectCategory(category)"
        >
          {{ category.name }}
        </div>
        <div
          class="category-tab"
          :class="{ active: currentCategoryId === 0 }"
          @click="selectCategory({ id: 0, name: '全部' })"
        >
          全部
        </div>
      </div>
      
      <div class="novel-grid" v-if="novels.length > 0">
        <NovelCard
          v-for="novel in novels"
          :key="novel.id"
          :novel="novel"
        />
      </div>
      
      <EmptyState
        v-else-if="!loading && novels.length === 0"
        icon="Search"
        text="该分类暂无小说"
      />
      
      <div class="load-more" v-if="hasMore">
        <el-button type="primary" plain :loading="loading" @click="loadMore">
          加载更多
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { novelApi } from '@/api'
import NovelCard from '@/components/NovelCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'

const route = useRoute()

const categories = ref([])
const novels = ref([])
const loading = ref(false)
const page = ref(1)
const hasMore = ref(true)

const currentCategoryId = computed(() => Number(route.params.id) || 0)

const fetchCategories = async () => {
  try {
    const res = await novelApi.getCategories()
    categories.value = res.data
  } catch (error) {
    console.error('获取分类失败:', error)
  }
}

const fetchNovels = async (reset = true) => {
  if (loading.value) return
  loading.value = true
  
  try {
    const res = await novelApi.getNovels({
      page: reset ? 1 : page.value,
      page_size: 12,
      category_id: currentCategoryId.value > 0 ? currentCategoryId.value : undefined,
    })
    
    if (reset) {
      novels.value = res.data.list
      page.value = 2
    } else {
      novels.value = [...novels.value, ...res.data.list]
      page.value++
    }
    
    hasMore.value = novels.value.length < res.data.total
  } catch (error) {
    ElMessage.error('获取小说列表失败')
  } finally {
    loading.value = false
  }
}

const selectCategory = (category) => {
  if (category.id > 0) {
    router.push(`/category/${category.id}`)
  } else {
    router.push('/category/0')
  }
}

const loadMore = () => {
  fetchNovels(false)
}

onMounted(() => {
  fetchCategories()
  fetchNovels(true)
})
</script>

<style lang="scss" scoped>
.category-page {
  padding: 20px 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.page-header {
  margin-bottom: 24px;
  
  h1 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin: 0;
  }
}

.category-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 24px;
}

.category-tab {
  padding: 8px 20px;
  background-color: #f5f7fa;
  border-radius: 20px;
  font-size: 14px;
  color: #666;
  cursor: pointer;
  transition: all 0.3s;
  
  &:hover {
    background-color: #ecf5ff;
    color: #409eff;
  }
  
  &.active {
    background-color: #409eff;
    color: #fff;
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
  .category-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .category-tabs {
    gap: 8px;
  }
  
  .category-tab {
    padding: 6px 14px;
    font-size: 13px;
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
