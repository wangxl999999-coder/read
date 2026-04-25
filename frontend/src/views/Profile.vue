<template>
  <div class="profile-page">
    <div class="container">
      <div class="profile-header">
        <div class="user-info">
          <el-avatar :size="80" :src="userInfo?.avatar">
            <el-icon :size="40"><User /></el-icon>
          </el-avatar>
          <div class="user-detail">
            <h2>{{ userInfo?.nickname || userInfo?.username || '用户' }}</h2>
            <p class="user-id">ID: {{ userInfo?.id }}</p>
            <p class="user-email" v-if="userInfo?.email">{{ userInfo.email }}</p>
          </div>
        </div>
        <el-button type="primary" @click="showEdit = true">
          编辑资料
        </el-button>
      </div>
      
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon reading-time">
            <el-icon><Timer /></el-icon>
          </div>
          <div class="stat-content">
            <span class="stat-value">{{ formatTime(stats?.total_reading_time || 0) }}</span>
            <span class="stat-label">阅读时长</span>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon reading">
            <el-icon><Reading /></el-icon>
          </div>
          <div class="stat-content">
            <span class="stat-value">{{ stats?.reading_books || 0 }}</span>
            <span class="stat-label">在读本数</span>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon finished">
            <el-icon><CircleCheckFilled /></el-icon>
          </div>
          <div class="stat-content">
            <span class="stat-value">{{ stats?.finished_books || 0 }}</span>
            <span class="stat-label">读完本数</span>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon favorite">
            <el-icon><Star /></el-icon>
          </div>
          <div class="stat-content">
            <span class="stat-value">{{ stats?.favorites_count || 0 }}</span>
            <span class="stat-label">收藏数量</span>
          </div>
        </div>
      </div>
      
      <div class="quick-actions">
        <router-link to="/bookshelf" class="action-item">
          <el-icon><Collection /></el-icon>
          <span>我的书架</span>
          <el-icon class="arrow"><ArrowRight /></el-icon>
        </router-link>
        
        <router-link to="/downloads" class="action-item">
          <el-icon><Download /></el-icon>
          <span>离线下载</span>
          <el-icon class="arrow"><ArrowRight /></el-icon>
        </router-link>
        
        <router-link to="/community" class="action-item">
          <el-icon><ChatDotRound /></el-icon>
          <span>书友圈子</span>
          <el-icon class="arrow"><ArrowRight /></el-icon>
        </router-link>
        
        <router-link to="/admin" v-if="userStore.isAdmin" class="action-item">
          <el-icon><Setting /></el-icon>
          <span>管理后台</span>
          <el-icon class="arrow"><ArrowRight /></el-icon>
        </router-link>
      </div>
      
      <div class="logout-section">
        <el-button type="danger" plain @click="handleLogout">
          <el-icon><SwitchButton /></el-icon>
          退出登录
        </el-button>
      </div>
    </div>
    
    <el-dialog v-model="showEdit" title="编辑资料" width="400px">
      <el-form :model="editForm" label-width="80px">
        <el-form-item label="昵称">
          <el-input v-model="editForm.nickname" placeholder="请输入昵称" />
        </el-form-item>
        <el-form-item label="邮箱">
          <el-input v-model="editForm.email" placeholder="请输入邮箱" />
        </el-form-item>
        <el-form-item label="手机号">
          <el-input v-model="editForm.phone" placeholder="请输入手机号" />
        </el-form-item>
        <el-form-item label="新密码">
          <el-input
            v-model="editForm.password"
            type="password"
            placeholder="不修改请留空"
            show-password
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showEdit = false">取消</el-button>
        <el-button type="primary" :loading="editLoading" @click="saveProfile">
          保存
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { userApi } from '@/api'
import { ElMessage, ElMessageBox } from 'element-plus'

const router = useRouter()
const userStore = useUserStore()

const userInfo = ref(null)
const stats = ref(null)
const showEdit = ref(false)
const editLoading = ref(false)

const editForm = reactive({
  nickname: '',
  email: '',
  phone: '',
  password: '',
})

const formatTime = (seconds) => {
  if (seconds < 60) return `${seconds}秒`
  if (seconds < 3600) return `${Math.floor(seconds / 60)}分钟`
  if (seconds < 86400) return `${Math.floor(seconds / 3600)}小时${Math.floor((seconds % 3600) / 60)}分钟`
  return `${Math.floor(seconds / 86400)}天${Math.floor((seconds % 86400) / 3600)}小时`
}

const fetchUserInfo = async () => {
  try {
    const res = await userApi.getProfile()
    userInfo.value = res.data
    
    editForm.nickname = res.data.nickname || ''
    editForm.email = res.data.email || ''
    editForm.phone = res.data.phone || ''
  } catch (error) {
    console.error('获取用户信息失败:', error)
  }
}

const fetchStats = async () => {
  try {
    const res = await userApi.getStats()
    stats.value = res.data
  } catch (error) {
    console.error('获取统计失败:', error)
  }
}

const saveProfile = async () => {
  editLoading.value = true
  try {
    await userApi.updateProfile({
      nickname: editForm.nickname,
      email: editForm.email,
      phone: editForm.phone,
      password: editForm.password || undefined,
    })
    
    ElMessage.success('修改成功')
    showEdit.value = false
    fetchUserInfo()
  } catch (error) {
    ElMessage.error('修改失败')
  } finally {
    editLoading.value = false
  }
}

const handleLogout = async () => {
  try {
    await ElMessageBox.confirm(
      '确定要退出登录吗？',
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    userStore.logout()
    ElMessage.success('已退出登录')
    router.push('/')
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('退出失败')
    }
  }
}

onMounted(() => {
  if (userStore.isLoggedIn) {
    fetchUserInfo()
    fetchStats()
  }
})
</script>

<style lang="scss" scoped>
.profile-page {
  padding: 20px 0;
}

.container {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 15px;
}

.profile-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  background-color: #fff;
  border-radius: 16px;
  padding: 30px;
  margin-bottom: 24px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}

.user-info {
  display: flex;
  gap: 20px;
  align-items: center;
}

.user-detail {
  h2 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin: 0 0 8px 0;
  }
  
  .user-id,
  .user-email {
    font-size: 14px;
    color: #999;
    margin: 4px 0;
  }
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  display: flex;
  gap: 16px;
  background-color: #fff;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  align-items: center;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  color: #fff;
  
  &.reading-time {
    background: linear-gradient(135deg, #667eea, #764ba2);
  }
  
  &.reading {
    background: linear-gradient(135deg, #f093fb, #f5576c);
  }
  
  &.finished {
    background: linear-gradient(135deg, #4facfe, #00f2fe);
  }
  
  &.favorite {
    background: linear-gradient(135deg, #43e97b, #38f9d7);
  }
}

.stat-content {
  display: flex;
  flex-direction: column;
}

.stat-value {
  font-size: 20px;
  font-weight: 600;
  color: #333;
}

.stat-label {
  font-size: 13px;
  color: #999;
}

.quick-actions {
  background-color: #fff;
  border-radius: 12px;
  padding: 8px 0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  margin-bottom: 24px;
}

.action-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 20px;
  cursor: pointer;
  transition: background-color 0.3s;
  
  &:hover {
    background-color: #f5f7fa;
  }
  
  &:not(:last-child) {
    border-bottom: 1px solid #f0f0f0;
  }
  
  .el-icon:first-child {
    font-size: 20px;
    color: #409eff;
  }
  
  span {
    flex: 1;
    font-size: 15px;
    color: #333;
  }
  
  .arrow {
    color: #999;
    font-size: 16px;
  }
}

.logout-section {
  text-align: center;
}

@media (max-width: 768px) {
  .profile-page {
    padding: 15px 0;
  }
  
  .container {
    padding: 0 10px;
  }
  
  .profile-header {
    flex-direction: column;
    gap: 16px;
    padding: 20px;
    
    .el-button {
      align-self: flex-end;
    }
  }
  
  .user-info {
    flex-direction: column;
    text-align: center;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
  }
  
  .stat-card {
    padding: 16px;
    gap: 12px;
  }
  
  .stat-icon {
    width: 40px;
    height: 40px;
    font-size: 20px;
  }
  
  .stat-value {
    font-size: 18px;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
}
</style>
