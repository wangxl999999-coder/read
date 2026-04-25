<template>
  <div class="dashboard-page">
    <div class="stats-grid">
      <div class="stat-card user-card">
        <div class="stat-icon">
          <el-icon :size="32"><User /></el-icon>
        </div>
        <div class="stat-content">
          <span class="stat-value">{{ stats?.user_count || 0 }}</span>
          <span class="stat-label">用户总数</span>
        </div>
        <div class="stat-today">
          今日新增：{{ stats?.today_users || 0 }}
        </div>
      </div>
      
      <div class="stat-card novel-card">
        <div class="stat-icon">
          <el-icon :size="32"><Reading /></el-icon>
        </div>
        <div class="stat-content">
          <span class="stat-value">{{ stats?.novel_count || 0 }}</span>
          <span class="stat-label">小说总数</span>
        </div>
        <div class="stat-today">
          章节总数：{{ stats?.chapter_count || 0 }}
        </div>
      </div>
      
      <div class="stat-card post-card">
        <div class="stat-icon">
          <el-icon :size="32"><ChatDotRound /></el-icon>
        </div>
        <div class="stat-content">
          <span class="stat-value">{{ stats?.post_count || 0 }}</span>
          <span class="stat-label">帖子总数</span>
        </div>
        <div class="stat-today">
          今日新增：{{ stats?.today_posts || 0 }}
        </div>
      </div>
      
      <div class="stat-card comment-card">
        <div class="stat-icon">
          <el-icon :size="32"><Message /></el-icon>
        </div>
        <div class="stat-content">
          <span class="stat-value">{{ stats?.comment_count || 0 }}</span>
          <span class="stat-label">评论总数</span>
        </div>
        <div class="stat-today">
          社区互动活跃
        </div>
      </div>
    </div>
    
    <div class="dashboard-grid">
      <div class="dashboard-panel">
        <div class="panel-header">
          <h3>最新用户</h3>
          <el-button text size="small" @click="goToUsers">
            查看全部
          </el-button>
        </div>
        <el-table :data="latestUsers" style="width: 100%" v-if="latestUsers.length > 0">
          <el-table-column prop="username" label="用户名" width="120" />
          <el-table-column prop="nickname" label="昵称" width="120" />
          <el-table-column prop="email" label="邮箱" />
          <el-table-column prop="created_at" label="注册时间" width="160">
            <template #default="{ row }">
              {{ formatTime(row.created_at) }}
            </template>
          </el-table-column>
        </el-table>
        <EmptyState v-else icon="User" text="暂无用户数据" />
      </div>
      
      <div class="dashboard-panel">
        <div class="panel-header">
          <h3>最新小说</h3>
          <el-button text size="small" @click="goToNovels">
            查看全部
          </el-button>
        </div>
        <el-table :data="latestNovels" style="width: 100%" v-if="latestNovels.length > 0">
          <el-table-column prop="title" label="书名" width="180">
            <template #default="{ row }">
              <div class="novel-cell">
                <img :src="row.cover || 'https://picsum.photos/40/56'" class="novel-cover" />
                <span>{{ row.title }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column prop="author" label="作者" width="100" />
          <el-table-column prop="category_name" label="分类" width="80" />
          <el-table-column prop="view_count" label="浏览量" width="80">
            <template #default="{ row }">
              {{ formatNumber(row.view_count) }}
            </template>
          </el-table-column>
          <el-table-column prop="status" label="状态" width="80">
            <template #default="{ row }">
              <el-tag :type="row.status === 1 ? 'warning' : 'success'" size="small">
                {{ row.status === 1 ? '连载中' : '已完结' }}
              </el-tag>
            </template>
          </el-table-column>
        </el-table>
        <EmptyState v-else icon="Reading" text="暂无小说数据" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { adminApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage } from 'element-plus'
import dayjs from 'dayjs'

const router = useRouter()

const stats = ref(null)
const latestUsers = ref([])
const latestNovels = ref([])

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

const fetchStats = async () => {
  try {
    const res = await adminApi.getDashboardStats()
    stats.value = res.data.statistics
    latestUsers.value = res.data.latest_users || []
    latestNovels.value = res.data.latest_novels || []
  } catch (error) {
    ElMessage.error('获取统计数据失败')
  }
}

const goToUsers = () => {
  router.push('/admin/users')
}

const goToNovels = () => {
  router.push('/admin/novels')
}

onMounted(() => {
  fetchStats()
})
</script>

<style lang="scss" scoped>
.dashboard-page {
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    margin-bottom: 24px;
  }
  
  .stat-card {
    background-color: #fff;
    border-radius: 12px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    
    .stat-icon {
      width: 56px;
      height: 56px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 16px;
      color: #fff;
    }
    
    .stat-content {
      display: flex;
      flex-direction: column;
      margin-bottom: 8px;
      
      .stat-value {
        font-size: 32px;
        font-weight: 600;
        color: #333;
      }
      
      .stat-label {
        font-size: 14px;
        color: #999;
        margin-top: 4px;
      }
    }
    
    .stat-today {
      font-size: 13px;
      color: #666;
    }
    
    &.user-card {
      .stat-icon {
        background: linear-gradient(135deg, #667eea, #764ba2);
      }
    }
    
    &.novel-card {
      .stat-icon {
        background: linear-gradient(135deg, #f093fb, #f5576c);
      }
    }
    
    &.post-card {
      .stat-icon {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
      }
    }
    
    &.comment-card {
      .stat-icon {
        background: linear-gradient(135deg, #43e97b, #38f9d7);
      }
    }
  }
  
  .dashboard-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
  }
  
  .dashboard-panel {
    background-color: #fff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  }
  
  .panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    
    h3 {
      font-size: 16px;
      font-weight: 600;
      color: #333;
      margin: 0;
    }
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
    
    span {
      font-size: 14px;
      color: #333;
    }
  }
}

@media (max-width: 1024px) {
  .dashboard-page {
    .stats-grid {
      grid-template-columns: repeat(2, 1fr);
    }
  }
}

@media (max-width: 768px) {
  .dashboard-page {
    .stats-grid {
      grid-template-columns: 1fr;
      gap: 16px;
    }
    
    .stat-card {
      flex-direction: row;
      align-items: center;
      gap: 20px;
      padding: 16px;
      
      .stat-icon {
        margin-bottom: 0;
        width: 48px;
        height: 48px;
        
        .el-icon {
          font-size: 24px !important;
        }
      }
      
      .stat-content {
        margin-bottom: 0;
        
        .stat-value {
          font-size: 24px;
        }
      }
      
      .stat-today {
        margin-left: auto;
      }
    }
    
    .dashboard-panel {
      padding: 16px;
    }
  }
}
</style>
