<template>
  <div class="community-page">
    <div class="container">
      <div class="page-header">
        <h1>书友圈子</h1>
        <el-button type="primary" @click="showCreatePost = true" v-if="userStore.isLoggedIn">
          <el-icon><Edit /></el-icon>
          发布帖子
        </el-button>
      </div>
      
      <div class="post-tabs">
        <el-tabs v-model="activeTab" @tab-change="handleTabChange">
          <el-tab-pane label="最新" name="latest" />
          <el-tab-pane label="热门" name="hot" />
        </el-tabs>
      </div>
      
      <div class="post-list" v-if="posts.length > 0">
        <div
          v-for="post in posts"
          :key="post.id"
          class="post-item"
          @click="goToPostDetail(post)"
        >
          <div class="post-header">
            <el-avatar :size="40" :src="post.avatar">
              <el-icon><User /></el-icon>
            </el-avatar>
            <div class="user-info">
              <span class="nickname">{{ post.nickname }}</span>
              <span class="time">{{ formatTime(post.created_at) }}</span>
            </div>
            <el-tag v-if="post.type === 'recommend'" type="success" size="small">推荐</el-tag>
            <el-tag v-else-if="post.type === 'question'" type="warning" size="small">提问</el-tag>
            <el-tag v-else type="info" size="small">讨论</el-tag>
          </div>
          
          <div class="post-content">
            <h3 class="post-title">{{ post.title }}</h3>
            <p class="post-excerpt">{{ post.content?.substring(0, 150) }}...</p>
          </div>
          
          <div class="post-novel" v-if="post.novel_title">
            <span class="label">推荐小说：</span>
            <span class="novel-name">{{ post.novel_title }}</span>
          </div>
          
          <div class="post-footer">
            <span class="stat-item">
              <el-icon><View /></el-icon>
              {{ post.view_count }}
            </span>
            <span class="stat-item">
              <el-icon><ChatDotRound /></el-icon>
              {{ post.comment_count }}
            </span>
            <span class="stat-item">
              <el-icon><ThumbUp /></el-icon>
              {{ post.like_count }}
            </span>
          </div>
        </div>
      </div>
      
      <EmptyState
        v-else-if="!loading && posts.length === 0"
        icon="ChatDotRound"
        text="暂无帖子，快来发布第一篇吧"
      />
      
      <div class="load-more" v-if="hasMore">
        <el-button type="primary" plain :loading="loading" @click="loadMore">
          加载更多
        </el-button>
      </div>
    </div>
    
    <el-dialog v-model="showCreatePost" title="发布帖子" width="500px">
      <el-form :model="postForm" label-width="80px">
        <el-form-item label="类型">
          <el-select v-model="postForm.type" style="width: 100%">
            <el-option label="讨论" value="discuss" />
            <el-option label="推荐" value="recommend" />
            <el-option label="提问" value="question" />
          </el-select>
        </el-form-item>
        <el-form-item label="标题">
          <el-input v-model="postForm.title" placeholder="请输入标题" maxlength="50" show-word-limit />
        </el-form-item>
        <el-form-item label="内容">
          <el-input
            v-model="postForm.content"
            type="textarea"
            placeholder="请输入内容"
            :rows="6"
            maxlength="2000"
            show-word-limit
          />
        </el-form-item>
        <el-form-item label="关联小说">
          <el-autocomplete
            v-model="selectedNovel"
            :fetch-suggestions="searchNovels"
            placeholder="搜索小说（可选）"
            @select="selectNovel"
            :clearable="true"
            style="width: 100%"
          >
            <template #default="{ item }">
              <div class="suggestion-item">
                <span>{{ item.title }}</span>
                <span class="author">{{ item.author }}</span>
              </div>
            </template>
          </el-autocomplete>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showCreatePost = false">取消</el-button>
        <el-button type="primary" :loading="creating" @click="createPost">
          发布
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { communityApi, novelApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'
import dayjs from 'dayjs'

const router = useRouter()
const userStore = useUserStore()

const activeTab = ref('latest')
const posts = ref([])
const loading = ref(false)
const creating = ref(false)
const page = ref(1)
const hasMore = ref(true)

const showCreatePost = ref(false)
const selectedNovel = ref('')
const postForm = ref({
  type: 'discuss',
  title: '',
  content: '',
  novel_id: 0,
})

const formatTime = (time) => {
  if (!time) return ''
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const fetchPosts = async (reset = true) => {
  if (loading.value) return
  loading.value = true
  
  try {
    const res = await communityApi.getPosts({
      page: reset ? 1 : page.value,
      page_size: 10,
      type: activeTab.value,
    })
    
    if (reset) {
      posts.value = res.data.list
      page.value = 2
    } else {
      posts.value = [...posts.value, ...res.data.list]
      page.value++
    }
    
    hasMore.value = posts.value.length < res.data.total
  } catch (error) {
    ElMessage.error('获取帖子列表失败')
  } finally {
    loading.value = false
  }
}

const handleTabChange = () => {
  page.value = 1
  fetchPosts(true)
}

const loadMore = () => {
  fetchPosts(false)
}

const goToPostDetail = (post) => {
  router.push(`/community/post/${post.id}`)
}

const searchNovels = async (queryString, cb) => {
  try {
    const res = await novelApi.search(queryString, { page_size: 5 })
    const suggestions = res.data.list.map(item => ({
      ...item,
      value: item.title,
    }))
    cb(suggestions)
  } catch (error) {
    cb([])
  }
}

const selectNovel = (item) => {
  postForm.value.novel_id = item.id
}

const createPost = async () => {
  if (!postForm.value.title.trim()) {
    ElMessage.warning('请输入标题')
    return
  }
  if (!postForm.value.content.trim()) {
    ElMessage.warning('请输入内容')
    return
  }
  
  creating.value = true
  try {
    await communityApi.createPost({
      type: postForm.value.type,
      title: postForm.value.title,
      content: postForm.value.content,
      novel_id: postForm.value.novel_id,
    })
    
    ElMessage.success('发布成功')
    showCreatePost.value = false
    postForm.value = {
      type: 'discuss',
      title: '',
      content: '',
      novel_id: 0,
    }
    selectedNovel.value = ''
    fetchPosts(true)
  } catch (error) {
    ElMessage.error('发布失败')
  } finally {
    creating.value = false
  }
}

onMounted(() => {
  fetchPosts(true)
})
</script>

<style lang="scss" scoped>
.community-page {
  padding: 20px 0;
}

.container {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 15px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  
  h1 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin: 0;
  }
}

.post-tabs {
  margin-bottom: 20px;
}

.post-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.post-item {
  background-color: #fff;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  cursor: pointer;
  transition: all 0.3s;
  
  &:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
  }
}

.post-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.user-info {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.nickname {
  font-size: 14px;
  font-weight: 500;
  color: #333;
}

.time {
  font-size: 12px;
  color: #999;
}

.post-title {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin: 0 0 8px 0;
}

.post-excerpt {
  font-size: 14px;
  color: #666;
  line-height: 1.6;
  margin: 0;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.post-novel {
  margin-top: 12px;
  padding: 8px 12px;
  background-color: #f5f7fa;
  border-radius: 6px;
  font-size: 13px;
  
  .label {
    color: #999;
  }
  
  .novel-name {
    color: #409eff;
    font-weight: 500;
  }
}

.post-footer {
  display: flex;
  gap: 24px;
  margin-top: 16px;
  padding-top: 12px;
  border-top: 1px solid #f0f0f0;
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  color: #999;
  
  .el-icon {
    font-size: 16px;
  }
}

.load-more {
  text-align: center;
  margin-top: 24px;
}

.suggestion-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  
  .author {
    font-size: 12px;
    color: #999;
  }
}

@media (max-width: 768px) {
  .community-page {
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
  
  .post-item {
    padding: 16px;
  }
}
</style>
