<template>
  <div class="main-layout">
    <header class="header" v-show="!isReaderPage && !isAdminPage">
      <div class="header-inner">
        <div class="logo" @click="goHome">
          <el-icon><Reading /></el-icon>
          <span>小说阅读器</span>
        </div>
        
        <el-input
          class="search-input"
          v-model="searchKeyword"
          placeholder="搜索小说名称、作者"
          clearable
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        
        <nav class="nav-menu" v-if="isDesktop">
          <router-link to="/" :class="{ active: $route.path === '/' }">首页</router-link>
          <router-link to="/bookshelf" :class="{ active: $route.path === '/bookshelf' }" v-if="userStore.isLoggedIn">书架</router-link>
          <router-link to="/community" :class="{ active: $route.path === '/community' }">圈子</router-link>
          <router-link to="/downloads" :class="{ active: $route.path === '/downloads' }" v-if="userStore.isLoggedIn">下载</router-link>
        </nav>
        
        <div class="user-actions">
          <template v-if="userStore.isLoggedIn">
            <el-dropdown @command="handleCommand">
              <div class="user-info">
                <el-avatar :size="32" :src="userStore.userInfo?.avatar">
                  <el-icon><User /></el-icon>
                </el-avatar>
                <span class="nickname">{{ userStore.userInfo?.nickname || '用户' }}</span>
                <el-icon class="arrow"><ArrowDown /></el-icon>
              </div>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item command="profile">个人中心</el-dropdown-item>
                  <el-dropdown-item command="bookshelf">我的书架</el-dropdown-item>
                  <el-dropdown-item command="favorites">我的收藏</el-dropdown-item>
                  <el-dropdown-item command="downloads">离线下载</el-dropdown-item>
                  <el-dropdown-item command="admin" v-if="userStore.isAdmin">管理后台</el-dropdown-item>
                  <el-dropdown-item divided command="logout">退出登录</el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
          </template>
          <template v-else>
            <el-button type="primary" @click="goLogin">登录</el-button>
            <el-button @click="goRegister">注册</el-button>
          </template>
        </div>
      </div>
    </header>
    
    <main class="main-content">
      <router-view />
    </main>
    
    <div class="bottom-nav" v-if="!isReaderPage && !isAdminPage && isMobile">
      <router-link to="/" :class="{ active: $route.path === '/' }">
        <el-icon><HomeFilled /></el-icon>
        <span>首页</span>
      </router-link>
      <router-link to="/bookshelf" :class="{ active: $route.path === '/bookshelf' }">
        <el-icon><Collection /></el-icon>
        <span>书架</span>
      </router-link>
      <router-link to="/community" :class="{ active: $route.path === '/community' }">
        <el-icon><ChatDotRound /></el-icon>
        <span>圈子</span>
      </router-link>
      <router-link to="/profile" :class="{ active: $route.path === '/profile' }">
        <el-icon><UserFilled /></el-icon>
        <span>我的</span>
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { ElMessage, ElMessageBox } from 'element-plus'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const searchKeyword = ref('')

const isMobile = computed(() => window.innerWidth <= 768)
const isDesktop = computed(() => window.innerWidth > 768)

const isReaderPage = computed(() => route.path.startsWith('/read'))
const isAdminPage = computed(() => route.path.startsWith('/admin'))

const goHome = () => {
  router.push('/')
}

const goLogin = () => {
  router.push('/login')
}

const goRegister = () => {
  router.push('/register')
}

const handleSearch = () => {
  if (searchKeyword.value.trim()) {
    router.push({ name: 'Search', query: { keyword: searchKeyword.value } })
  }
}

const handleCommand = (command) => {
  switch (command) {
    case 'profile':
      router.push('/profile')
      break
    case 'bookshelf':
      router.push('/bookshelf')
      break
    case 'favorites':
      router.push('/profile?tab=favorites')
      break
    case 'downloads':
      router.push('/downloads')
      break
    case 'admin':
      router.push('/admin')
      break
    case 'logout':
      ElMessageBox.confirm('确定要退出登录吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }).then(() => {
        userStore.logout()
        ElMessage.success('已退出登录')
        router.push('/')
      }).catch(() => {})
      break
  }
}
</script>

<style lang="scss" scoped>
.main-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: #f5f5f5;
}

.header {
  position: sticky;
  top: 0;
  z-index: 1000;
  background-color: #fff;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  
  &-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
    height: 60px;
    display: flex;
    align-items: center;
    gap: 20px;
  }
}

.logo {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 20px;
  font-weight: bold;
  color: #409eff;
  cursor: pointer;
  
  .el-icon {
    font-size: 28px;
  }
}

.search-input {
  flex: 1;
  max-width: 400px;
}

.nav-menu {
  display: flex;
  gap: 24px;
  
  a {
    color: #666;
    text-decoration: none;
    font-size: 15px;
    transition: color 0.3s;
    
    &:hover,
    &.active {
      color: #409eff;
    }
  }
}

.user-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  
  .nickname {
    font-size: 14px;
    color: #333;
  }
  
  .arrow {
    font-size: 12px;
    color: #999;
  }
}

.main-content {
  flex: 1;
}

.bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  height: 56px;
  background-color: #fff;
  border-top: 1px solid #eee;
  display: flex;
  align-items: center;
  justify-content: space-around;
  z-index: 1000;
  padding-bottom: env(safe-area-inset-bottom);
  
  a {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex: 1;
    height: 100%;
    text-decoration: none;
    color: #999;
    font-size: 12px;
    transition: color 0.3s;
    
    .el-icon {
      font-size: 22px;
      margin-bottom: 2px;
    }
    
    &.active {
      color: #409eff;
    }
  }
}

@media (max-width: 768px) {
  .header-inner {
    gap: 10px;
    padding: 0 10px;
  }
  
  .logo span {
    display: none;
  }
  
  .search-input {
    flex: 1;
    max-width: none;
  }
  
  .nav-menu {
    display: none;
  }
  
  .user-actions {
    gap: 8px;
  }
  
  .main-content {
    padding-bottom: 60px;
  }
}
</style>
