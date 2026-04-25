<template>
  <div class="downloads-page">
    <div class="container">
      <div class="page-header">
        <h1>离线下载</h1>
      </div>
      
      <div class="download-list" v-if="downloads.length > 0">
        <div
          v-for="download in downloads"
          :key="download.id"
          class="download-item"
        >
          <div class="novel-info">
            <div class="novel-cover" @click="goToNovel(download.novel_id)">
              <img :src="download.cover || 'https://picsum.photos/200/280'" :alt="download.title" />
            </div>
            <div class="novel-detail">
              <h3 class="novel-title" @click="goToNovel(download.novel_id)">{{ download.title }}</h3>
              <p class="novel-author">{{ download.author }}</p>
              <p class="chapter-count">已下载 {{ download.chapter_count }} 章</p>
              <p class="download-time">{{ formatTime(download.created_at) }}</p>
            </div>
          </div>
          
          <div class="download-actions">
            <el-button type="primary" @click="startReading(download)">
              开始阅读
            </el-button>
            <el-button type="danger" text @click="handleDelete(download)">
              删除
            </el-button>
          </div>
        </div>
      </div>
      
      <EmptyState
        v-else
        icon="Download"
        text="暂无离线下载"
        :show-action="true"
        action-text="去发现好书"
        @action="goToHome"
      />
      
      <div class="local-storage-tip" v-if="downloads.length > 0">
        <el-alert
          title="提示"
          type="info"
          :closable="false"
          show-icon
        >
          <template #default>
            离线下载的内容已存储在服务器端，登录后可随时查看。您也可以在阅读器中点击"离线下载"将小说保存到本地浏览器存储，支持无网络阅读。
          </template>
        </el-alert>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { downloadApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'

const router = useRouter()
const userStore = useUserStore()

const downloads = ref([])

const formatTime = (time) => {
  if (!time) return ''
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const fetchDownloads = async () => {
  try {
    const res = await downloadApi.getList()
    downloads.value = res.data
  } catch (error) {
    ElMessage.error('获取下载列表失败')
  }
}

const goToNovel = (novelId) => {
  router.push(`/novel/${novelId}`)
}

const goToHome = () => {
  router.push('/')
}

const startReading = (download) => {
  router.push(`/read/${download.novel_id}`)
}

const handleDelete = async (download) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除《${download.title}》的离线下载吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await downloadApi.delete(download.id)
    ElMessage.success('删除成功')
    fetchDownloads()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

onMounted(() => {
  if (userStore.isLoggedIn) {
    fetchDownloads()
  }
})
</script>

<style lang="scss" scoped>
.downloads-page {
  padding: 20px 0;
}

.container {
  max-width: 900px;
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

.download-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.download-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background-color: #fff;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.novel-info {
  display: flex;
  gap: 16px;
  flex: 1;
}

.novel-cover {
  width: 80px;
  flex-shrink: 0;
  cursor: pointer;
  
  img {
    width: 100%;
    aspect-ratio: 3/4;
    object-fit: cover;
    border-radius: 8px;
  }
}

.novel-detail {
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.novel-title {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin: 0 0 6px 0;
  cursor: pointer;
  
  &:hover {
    color: #409eff;
  }
}

.novel-author,
.chapter-count,
.download-time {
  font-size: 13px;
  color: #999;
  margin: 3px 0;
}

.download-actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.local-storage-tip {
  margin-top: 30px;
}

@media (max-width: 768px) {
  .downloads-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .download-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
    padding: 16px;
  }
  
  .download-actions {
    width: 100%;
    flex-direction: row;
    
    .el-button {
      flex: 1;
    }
  }
}
</style>
