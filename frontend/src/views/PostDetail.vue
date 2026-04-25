<template>
  <div class="post-detail-page">
    <div class="container" v-loading="loading">
      <el-button text @click="goBack" class="back-btn">
        <el-icon><ArrowLeft /></el-icon>
        返回列表
      </el-button>
      
      <div class="post-content" v-if="post">
        <h1 class="post-title">{{ post.title }}</h1>
        
        <div class="post-meta">
          <el-avatar :size="36" :src="post.avatar">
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
        
        <div class="post-body">
          {{ post.content }}
        </div>
        
        <div class="post-novel" v-if="post.novel_title">
          <span class="label">推荐小说：</span>
          <span class="novel-name" @click.stop="goToNovel(post.novel_id)">
            {{ post.novel_title }}
          </span>
        </div>
        
        <div class="post-actions">
          <span class="stat">
            <el-icon><View /></el-icon>
            {{ post.view_count }} 阅读
          </span>
          <el-button
            :type="isLiked ? 'danger' : 'default'"
            @click="handleLike"
          >
            <el-icon><ThumbUp v-if="!isLiked" /><ThumbUpFilled v-else /></el-icon>
            {{ post.like_count }}
          </el-button>
          <span class="stat">
            <el-icon><ChatDotRound /></el-icon>
            {{ post.comment_count }} 评论
          </span>
        </div>
      </div>
      
      <div class="comment-section">
        <div class="section-header">
          <h3>评论</h3>
          <span class="count">{{ comments.length }} 条</span>
        </div>
        
        <div class="comment-input" v-if="userStore.isLoggedIn">
          <el-input
            v-model="commentContent"
            type="textarea"
            placeholder="写下你的评论..."
            :rows="3"
            maxlength="500"
            show-word-limit
          />
          <div class="input-actions">
            <el-button type="primary" :loading="commentLoading" @click="submitComment">
              发布评论
            </el-button>
          </div>
        </div>
        
        <div class="comment-list" v-if="comments.length > 0">
          <div
            v-for="comment in comments"
            :key="comment.id"
            class="comment-item"
          >
            <el-avatar :size="32" :src="comment.avatar">
              <el-icon><User /></el-icon>
            </el-avatar>
            <div class="comment-info">
              <div class="comment-header">
                <span class="nickname">{{ comment.nickname }}</span>
                <span class="time">{{ formatTime(comment.created_at) }}</span>
              </div>
              <p class="comment-text">{{ comment.content }}</p>
            </div>
          </div>
        </div>
        
        <EmptyState
          v-else
          icon="ChatDotRound"
          text="暂无评论，快来抢沙发吧"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { communityApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'
import dayjs from 'dayjs'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const postId = ref(route.params.id)

const loading = ref(false)
const commentLoading = ref(false)
const post = ref(null)
const comments = ref([])
const commentContent = ref('')
const isLiked = ref(false)

const formatTime = (time) => {
  if (!time) return ''
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const goBack = () => {
  router.back()
}

const goToNovel = (novelId) => {
  if (novelId > 0) {
    router.push(`/novel/${novelId}`)
  }
}

const fetchPostDetail = async () => {
  loading.value = true
  try {
    const res = await communityApi.getPostDetail(postId.value)
    post.value = res.data
  } catch (error) {
    ElMessage.error('获取帖子详情失败')
  } finally {
    loading.value = false
  }
}

const fetchComments = async () => {
  try {
    const res = await communityApi.getComments(postId.value, { page_size: 50 })
    comments.value = res.data.list
  } catch (error) {
    console.error('获取评论失败:', error)
  }
}

const handleLike = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  try {
    const res = await communityApi.likePost(postId.value)
    isLiked.value = res.data.is_liked
    if (post.value) {
      post.value.like_count += res.data.is_liked ? 1 : -1
    }
  } catch (error) {
    ElMessage.error('操作失败')
  }
}

const submitComment = async () => {
  if (!commentContent.value.trim()) {
    ElMessage.warning('请输入评论内容')
    return
  }
  
  commentLoading.value = true
  try {
    await communityApi.createComment(postId.value, {
      content: commentContent.value.trim(),
    })
    
    ElMessage.success('评论成功')
    commentContent.value = ''
    fetchComments()
    if (post.value) {
      post.value.comment_count++
    }
  } catch (error) {
    ElMessage.error('评论失败')
  } finally {
    commentLoading.value = false
  }
}

onMounted(() => {
  fetchPostDetail()
  fetchComments()
})
</script>

<style lang="scss" scoped>
.post-detail-page {
  padding: 20px 0;
}

.container {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 15px;
}

.back-btn {
  margin-bottom: 20px;
  font-size: 14px;
}

.post-content {
  background-color: #fff;
  border-radius: 12px;
  padding: 30px;
  margin-bottom: 24px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.post-title {
  font-size: 24px;
  font-weight: 600;
  color: #333;
  margin: 0 0 20px 0;
}

.post-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-bottom: 20px;
  margin-bottom: 20px;
  border-bottom: 1px solid #f0f0f0;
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

.post-body {
  font-size: 15px;
  line-height: 1.8;
  color: #333;
  white-space: pre-wrap;
  word-break: break-word;
  margin-bottom: 20px;
}

.post-novel {
  padding: 12px 16px;
  background-color: #f5f7fa;
  border-radius: 8px;
  font-size: 14px;
  margin-bottom: 20px;
  
  .label {
    color: #999;
  }
  
  .novel-name {
    color: #409eff;
    font-weight: 500;
    cursor: pointer;
    
    &:hover {
      text-decoration: underline;
    }
  }
}

.post-actions {
  display: flex;
  gap: 20px;
  padding-top: 16px;
  border-top: 1px solid #f0f0f0;
}

.stat {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 14px;
  color: #666;
  
  .el-icon {
    font-size: 16px;
  }
}

.comment-section {
  background-color: #fff;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.section-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  
  h3 {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin: 0;
  }
  
  .count {
    font-size: 14px;
    color: #999;
  }
}

.comment-input {
  margin-bottom: 24px;
}

.input-actions {
  text-align: right;
  margin-top: 12px;
}

.comment-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.comment-item {
  display: flex;
  gap: 12px;
  padding-bottom: 20px;
  border-bottom: 1px solid #f0f0f0;
  
  &:last-child {
    border-bottom: none;
    padding-bottom: 0;
  }
}

.comment-info {
  flex: 1;
}

.comment-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
  
  .nickname {
    font-size: 14px;
    font-weight: 500;
    color: #333;
  }
  
  .time {
    font-size: 12px;
    color: #999;
  }
}

.comment-text {
  font-size: 14px;
  line-height: 1.6;
  color: #666;
  margin: 0;
  word-break: break-word;
}

@media (max-width: 768px) {
  .post-detail-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .post-content {
    padding: 20px;
  }
  
  .post-title {
    font-size: 20px;
  }
  
  .comment-section {
    padding: 16px;
  }
}
</style>
