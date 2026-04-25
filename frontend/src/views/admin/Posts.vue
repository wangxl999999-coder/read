<template>
  <div class="admin-posts-page">
    <div class="page-toolbar">
      <el-input
        v-model="searchForm.keyword"
        placeholder="搜索帖子标题、内容"
        style="width: 250px"
        clearable
        @keyup.enter="handleSearch"
        @clear="handleSearch"
      />
      <el-select
        v-model="searchForm.type"
        placeholder="选择类型"
        clearable
        @change="handleSearch"
      >
        <el-option label="讨论" value="discuss" />
        <el-option label="推荐" value="recommend" />
        <el-option label="提问" value="question" />
      </el-select>
      <el-select
        v-model="searchForm.status"
        placeholder="选择状态"
        clearable
        @change="handleSearch"
      >
        <el-option label="正常" :value="1" />
        <el-option label="下架" :value="0" />
      </el-select>
    </div>
    
    <el-table
      :data="posts"
      v-loading="loading"
      style="width: 100%; margin-bottom: 20px"
    >
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="type" label="类型" width="80">
        <template #default="{ row }">
          <el-tag v-if="row.type === 'recommend'" type="success" size="small">推荐</el-tag>
          <el-tag v-else-if="row.type === 'question'" type="warning" size="small">提问</el-tag>
          <el-tag v-else type="info" size="small">讨论</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="title" label="标题" min-width="200">
        <template #default="{ row }">
          <div class="post-title">
            {{ row.title }}
          </div>
        </template>
      </el-table-column>
      <el-table-column prop="nickname" label="发布者" width="100" />
      <el-table-column prop="view_count" label="浏览" width="80">
        <template #default="{ row }">
          {{ formatNumber(row.view_count) }}
        </template>
      </el-table-column>
      <el-table-column prop="like_count" label="点赞" width="80">
        <template #default="{ row }">
          {{ formatNumber(row.like_count) }}
        </template>
      </el-table-column>
      <el-table-column prop="comment_count" label="评论" width="80">
        <template #default="{ row }">
          {{ formatNumber(row.comment_count) }}
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="80">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'danger'" size="small">
            {{ row.status === 1 ? '正常' : '下架' }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="created_at" label="发布时间" width="160">
        <template #default="{ row }">
          {{ formatTime(row.created_at) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="200" fixed="right">
        <template #default="{ row }">
          <el-button type="primary" text size="small" @click="viewComments(row)">
            评论
          </el-button>
          <el-button
            :type="row.status === 1 ? 'warning' : 'success'"
            text
            size="small"
            @click="toggleStatus(row)"
          >
            {{ row.status === 1 ? '下架' : '恢复' }}
          </el-button>
          <el-button type="danger" text size="small" @click="deletePost(row)">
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
      @size-change="fetchPosts"
      @current-change="fetchPosts"
    />
    
    <el-dialog v-model="showComments" title="评论列表" width="700px">
      <el-table :data="comments" v-loading="commentsLoading" style="width: 100%">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="nickname" label="评论者" width="100" />
        <el-table-column prop="content" label="评论内容" min-width="200">
          <template #default="{ row }">
            <div class="comment-content">{{ row.content }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="评论时间" width="160">
          <template #default="{ row }">
            {{ formatTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="100">
          <template #default="{ row }">
            <el-button type="danger" text size="small" @click="deleteComment(row)">
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <EmptyState
        v-if="!commentsLoading && comments.length === 0"
        icon="ChatDotRound"
        text="暂无评论"
      />
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { adminApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'

const loading = ref(false)
const commentsLoading = ref(false)

const searchForm = reactive({
  keyword: '',
  type: undefined,
  status: undefined,
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0,
})

const posts = ref([])
const comments = ref([])
const showComments = ref(false)
const currentPostId = ref(0)

const formatTime = (time) => {
  if (!time) return '-'
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const formatNumber = (num) => {
  if (!num) return '0'
  if (num >= 10000) {
    return (num / 10000).toFixed(1) + '万'
  }
  return num.toString()
}

const fetchPosts = async () => {
  loading.value = true
  try {
    const res = await adminApi.getPosts({
      page: pagination.page,
      page_size: pagination.pageSize,
      keyword: searchForm.keyword || undefined,
      type: searchForm.type,
      status: searchForm.status,
    })
    posts.value = res.data.list
    pagination.total = res.data.total
  } catch (error) {
    ElMessage.error('获取帖子列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchPosts()
}

const viewComments = async (row) => {
  currentPostId.value = row.id
  comments.value = []
  showComments.value = true
  
  commentsLoading.value = true
  try {
    const res = await adminApi.getPostComments(row.id, { page_size: 50 })
    comments.value = res.data.list
  } catch (error) {
    ElMessage.error('获取评论列表失败')
  } finally {
    commentsLoading.value = false
  }
}

const toggleStatus = async (row) => {
  const action = row.status === 1 ? '下架' : '恢复'
  try {
    await ElMessageBox.confirm(
      `确定要${action}该帖子吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.updatePostStatus(row.id, row.status === 1 ? 0 : 1)
    ElMessage.success(`${action}成功`)
    fetchPosts()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('操作失败')
    }
  }
}

const deletePost = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除该帖子吗？删除后将无法恢复。`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.deletePost(row.id)
    ElMessage.success('删除成功')
    fetchPosts()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

const deleteComment = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除该评论吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.deleteComment(row.id)
    ElMessage.success('删除成功')
    viewComments({ id: currentPostId.value })
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

onMounted(() => {
  fetchPosts()
})
</script>

<style lang="scss" scoped>
.admin-posts-page {
  .page-toolbar {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }
  
  .post-title {
    font-size: 14px;
    color: #333;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  
  .comment-content {
    font-size: 13px;
    color: #666;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
}

@media (max-width: 768px) {
  .admin-posts-page {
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
