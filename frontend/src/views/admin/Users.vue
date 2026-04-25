<template>
  <div class="admin-users-page">
    <div class="page-toolbar">
      <el-input
        v-model="searchForm.keyword"
        placeholder="搜索用户名、昵称、邮箱"
        style="width: 250px"
        clearable
        @keyup.enter="handleSearch"
        @clear="handleSearch"
      />
      <el-select
        v-model="searchForm.status"
        placeholder="选择状态"
        clearable
        @change="handleSearch"
      >
        <el-option label="正常" :value="1" />
        <el-option label="禁用" :value="0" />
      </el-select>
    </div>
    
    <el-table
      :data="users"
      v-loading="loading"
      style="width: 100%; margin-bottom: 20px"
    >
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column label="头像" width="80">
        <template #default="{ row }">
          <el-avatar :size="40" :src="row.avatar">
            <el-icon><User /></el-icon>
          </el-avatar>
        </template>
      </el-table-column>
      <el-table-column prop="username" label="用户名" width="120" />
      <el-table-column prop="nickname" label="昵称" width="120" />
      <el-table-column prop="email" label="邮箱" min-width="150" />
      <el-table-column prop="phone" label="手机号" width="120" />
      <el-table-column prop="is_admin" label="角色" width="80">
        <template #default="{ row }">
          <el-tag v-if="row.is_admin === 1" type="danger" size="small">管理员</el-tag>
          <el-tag v-else type="info" size="small">普通用户</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="80">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'danger'" size="small">
            {{ row.status === 1 ? '正常' : '禁用' }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="created_at" label="注册时间" width="160">
        <template #default="{ row }">
          {{ formatTime(row.created_at) }}
        </template>
      </el-table-column>
      <el-table-column prop="last_login_at" label="最后登录" width="160">
        <template #default="{ row }">
          {{ formatTime(row.last_login_at) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button type="primary" text size="small" @click="viewDetail(row)">
            详情
          </el-button>
          <el-button
            :type="row.status === 1 ? 'warning' : 'success'"
            text
            size="small"
            @click="toggleStatus(row)"
            v-if="row.is_admin !== 1"
          >
            {{ row.status === 1 ? '禁用' : '启用' }}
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
      @size-change="fetchUsers"
      @current-change="fetchUsers"
    />
    
    <el-dialog v-model="showDetail" title="用户详情" width="500px">
      <el-descriptions :column="1" border v-if="userDetail">
        <el-descriptions-item label="ID">{{ userDetail.id }}</el-descriptions-item>
        <el-descriptions-item label="用户名">{{ userDetail.username }}</el-descriptions-item>
        <el-descriptions-item label="昵称">{{ userDetail.nickname || '-' }}</el-descriptions-item>
        <el-descriptions-item label="邮箱">{{ userDetail.email || '-' }}</el-descriptions-item>
        <el-descriptions-item label="手机号">{{ userDetail.phone || '-' }}</el-descriptions-item>
        <el-descriptions-item label="角色">
          <el-tag v-if="userDetail.is_admin === 1" type="danger" size="small">管理员</el-tag>
          <el-tag v-else type="info" size="small">普通用户</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="状态">
          <el-tag :type="userDetail.status === 1 ? 'success' : 'danger'" size="small">
            {{ userDetail.status === 1 ? '正常' : '禁用' }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="注册时间">{{ formatTime(userDetail.created_at) }}</el-descriptions-item>
        <el-descriptions-item label="最后登录">{{ formatTime(userDetail.last_login_at) }}</el-descriptions-item>
      </el-descriptions>
      
      <div class="user-stats" v-if="userDetail">
        <h4>阅读统计</h4>
        <div class="stats-grid">
          <div class="stat-item">
            <span class="stat-value">{{ formatTime(userDetail.reading_time) }}</span>
            <span class="stat-label">阅读时长</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ userDetail.bookshelf_count || 0 }}</span>
            <span class="stat-label">书架数量</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ userDetail.favorite_count || 0 }}</span>
            <span class="stat-label">收藏数量</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ userDetail.post_count || 0 }}</span>
            <span class="stat-label">帖子数量</span>
          </div>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { adminApi } from '@/api'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'

const loading = ref(false)

const searchForm = reactive({
  keyword: '',
  status: undefined,
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0,
})

const users = ref([])
const showDetail = ref(false)
const userDetail = ref(null)

const formatTime = (time) => {
  if (!time) return '-'
  return dayjs(time).format('YYYY-MM-DD HH:mm')
}

const fetchUsers = async () => {
  loading.value = true
  try {
    const res = await adminApi.getUsers({
      page: pagination.page,
      page_size: pagination.pageSize,
      keyword: searchForm.keyword || undefined,
      status: searchForm.status,
    })
    users.value = res.data.list
    pagination.total = res.data.total
  } catch (error) {
    ElMessage.error('获取用户列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchUsers()
}

const viewDetail = async (row) => {
  try {
    const res = await adminApi.getUser(row.id)
    userDetail.value = res.data
    showDetail.value = true
  } catch (error) {
    ElMessage.error('获取用户详情失败')
  }
}

const toggleStatus = async (row) => {
  const action = row.status === 1 ? '禁用' : '启用'
  try {
    await ElMessageBox.confirm(
      `确定要${action}用户「${row.username}」吗？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await adminApi.updateUserStatus(row.id, row.status === 1 ? 0 : 1)
    ElMessage.success(`${action}成功`)
    fetchUsers()
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('操作失败')
    }
  }
}

onMounted(() => {
  fetchUsers()
})
</script>

<style lang="scss" scoped>
.admin-users-page {
  .page-toolbar {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
  }
  
  .user-stats {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #eee;
    
    h4 {
      margin: 0 0 16px 0;
      font-size: 16px;
      font-weight: 600;
      color: #333;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }
    
    .stat-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 16px;
      background-color: #f5f7fa;
      border-radius: 8px;
      
      .stat-value {
        font-size: 18px;
        font-weight: 600;
        color: #333;
        margin-bottom: 4px;
      }
      
      .stat-label {
        font-size: 12px;
        color: #999;
      }
    }
  }
}

@media (max-width: 768px) {
  .admin-users-page {
    .page-toolbar {
      flex-direction: column;
      
      .el-input,
      .el-select {
        width: 100% !important;
      }
    }
    
    .user-stats {
      .stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
  }
}
</style>
