<template>
  <div
    class="reader-page"
    :class="[
      'theme-' + settings.theme,
      { 'immersive-mode': settings.immersive }
    ]"
    :style="{
      backgroundColor: settings.bgColor,
      color: settings.fontColor,
      fontSize: settings.fontSize + 'px',
      lineHeight: settings.lineHeight,
    }"
    @click="handlePageClick"
  >
    <div class="reader-header" v-if="!settings.immersive">
      <div class="header-left" @click.stop="goBack">
        <el-icon><ArrowLeft /></el-icon>
        <span>{{ novelTitle }}</span>
      </div>
      <div class="header-right">
        <el-icon @click.stop="toggleSettings"><Setting /></el-icon>
      </div>
    </div>
    
    <div class="reader-content" ref="contentRef" @click.stop>
      <div class="chapter-title" v-if="chapter">{{ chapter.title }}</div>
      <div class="chapter-content" v-if="content">
        <div
          v-for="(para, index) in contentParagraphs"
          :key="index"
          class="paragraph"
        >
          {{ para }}
        </div>
      </div>
      <EmptyState
        v-else
        icon="Document"
        text="章节内容加载中..."
      />
    </div>
    
    <div class="reader-footer" v-if="!settings.immersive">
      <div class="chapter-nav">
        <el-button
          text
          :disabled="!prevChapter"
          @click.stop="goPrevChapter"
        >
          <el-icon><ArrowLeft /></el-icon>
          上一章
        </el-button>
        <span class="chapter-info" @click.stop="showChapterList = true">
          {{ chapter?.title || '选择章节' }}
          <el-icon><ArrowDown /></el-icon>
        </span>
        <el-button
          text
          :disabled="!nextChapter"
          @click.stop="goNextChapter"
        >
          下一章
          <el-icon><ArrowRight /></el-icon>
        </el-button>
      </div>
    </div>
    
    <div class="reader-settings-panel" v-if="showSettings" @click.stop>
      <div class="settings-header">
        <h3>阅读设置</h3>
        <el-icon @click="toggleSettings"><Close /></el-icon>
      </div>
      
      <div class="settings-section">
        <h4>字体大小</h4>
        <div class="font-size-control">
          <el-button size="small" @click="decreaseFontSize">A-</el-button>
          <span>{{ settings.fontSize }}px</span>
          <el-button size="small" @click="increaseFontSize">A+</el-button>
        </div>
      </div>
      
      <div class="settings-section">
        <h4>行间距</h4>
        <el-slider
          v-model="settings.lineHeight"
          :min="1.4"
          :max="2.5"
          :step="0.1"
          :format-tooltip="(val) => val.toFixed(1)"
        />
      </div>
      
      <div class="settings-section">
        <h4>亮度</h4>
        <el-slider
          v-model="settings.brightness"
          :min="30"
          :max="100"
          :format-tooltip="(val) => val + '%'"
        />
      </div>
      
      <div class="settings-section">
        <h4>阅读主题</h4>
        <div class="theme-options">
          <div
            v-for="theme in themes"
            :key="theme.value"
            class="theme-option"
            :class="{ active: settings.theme === theme.value }"
            :style="{ backgroundColor: theme.bg, color: theme.font }"
            @click="selectTheme(theme)"
          >
            {{ theme.label }}
          </div>
        </div>
      </div>
      
      <div class="settings-actions">
        <el-button
          :type="settings.immersive ? 'primary' : 'default'"
          @click="toggleImmersive"
        >
          <el-icon><FullScreen /></el-icon>
          {{ settings.immersive ? '退出沉浸' : '沉浸模式' }}
        </el-button>
        
        <el-button
          :type="inShelf ? 'success' : 'primary'"
          :loading="actionLoading"
          @click="handleBookshelf"
        >
          <el-icon v-if="inShelf"><Check /></el-icon>
          <el-icon v-else><Plus /></el-icon>
          {{ inShelf ? '已在书架' : '加入书架' }}
        </el-button>
        
        <el-button
          :type="isFavorite ? 'danger' : 'default'"
          :loading="actionLoading"
          @click="handleFavorite"
        >
          <el-icon v-if="isFavorite"><StarFilled /></el-icon>
          <el-icon v-else><Star /></el-icon>
          收藏
        </el-button>
        
        <el-button
          :loading="downloadLoading"
          @click="handleDownload"
        >
          <el-icon><Download /></el-icon>
          离线下载
        </el-button>
      </div>
    </div>
    
    <el-drawer
      v-model="showChapterList"
      title="章节目录"
      direction="left"
      :size="360"
    >
      <div class="chapter-list-drawer">
        <div
          v-for="chapter in chapters"
          :key="chapter.id"
          class="chapter-item"
          :class="{ active: chapter.id === currentChapterId }"
          @click="selectChapter(chapter)"
        >
          <span class="chapter-title">{{ chapter.title }}</span>
          <span class="chapter-word">{{ formatWordCount(chapter.word_count) }}</span>
        </div>
      </div>
    </el-drawer>
    
    <div class="page-mask" v-if="showSettings || showChapterList" @click="hideAllPanels"></div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useUserStore } from '@/store'
import { novelApi, bookshelfApi, favoriteApi, downloadApi } from '@/api'
import EmptyState from '@/components/EmptyState.vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

const novelId = computed(() => Number(route.params.novelId))
const chapterId = computed(() => Number(route.params.chapterId || 0))

const novelTitle = ref('')
const chapters = ref([])
const chapter = ref(null)
const content = ref('')
const prevChapter = ref(null)
const nextChapter = ref(null)
const currentChapterId = ref(0)

const loading = ref(false)
const actionLoading = ref(false)
const downloadLoading = ref(false)
const inShelf = ref(false)
const isFavorite = ref(false)
const showSettings = ref(false)
const showChapterList = ref(false)

const themes = [
  { value: 'default', label: '默认', bg: '#fff', font: '#333' },
  { value: 'eye', label: '护眼', bg: '#c7edcc', font: '#3c3c3c' },
  { value: 'night', label: '夜间', bg: '#0d1117', font: '#c9d1d9' },
  { value: 'sepia', label: '羊皮纸', bg: '#f4ecd8', font: '#5c5c5c' },
  { value: 'green', label: '草绿', bg: '#e8f5e9', font: '#2e7d32' },
]

const defaultSettings = {
  theme: 'default',
  bgColor: '#fff',
  fontColor: '#333',
  fontSize: 18,
  lineHeight: 1.8,
  brightness: 100,
  immersive: false,
}

const settings = ref({ ...defaultSettings })

const contentParagraphs = computed(() => {
  if (!content.value) return []
  return content.value.split(/\n+/).filter(p => p.trim())
})

const formatWordCount = (count) => {
  if (!count) return '0'
  if (count >= 10000) {
    return (count / 10000).toFixed(1) + '万'
  }
  return count.toString()
}

const goBack = () => {
  router.back()
}

const handlePageClick = () => {
  if (showSettings.value || showChapterList.value) {
    hideAllPanels()
    return
  }
  showSettings.value = !showSettings.value
}

const hideAllPanels = () => {
  showSettings.value = false
  showChapterList.value = false
}

const toggleSettings = () => {
  showSettings.value = !showSettings.value
}

const increaseFontSize = () => {
  if (settings.value.fontSize < 40) {
    settings.value.fontSize += 2
  }
}

const decreaseFontSize = () => {
  if (settings.value.fontSize > 12) {
    settings.value.fontSize -= 2
  }
}

const selectTheme = (theme) => {
  settings.value.theme = theme.value
  settings.value.bgColor = theme.bg
  settings.value.fontColor = theme.font
}

const toggleImmersive = () => {
  settings.value.immersive = !settings.value.immersive
}

const fetchNovelInfo = async () => {
  try {
    const [novelRes, chaptersRes] = await Promise.all([
      novelApi.getNovelDetail(novelId.value),
      novelApi.getChapters(novelId.value),
    ])
    novelTitle.value = novelRes.data.title
    chapters.value = chaptersRes.data
  } catch (error) {
    console.error('获取小说信息失败:', error)
  }
}

const fetchChapterContent = async () => {
  if (!novelId.value) return
  
  loading.value = true
  try {
    let targetChapterId = chapterId.value
    
    if (!targetChapterId && chapters.value.length > 0) {
      targetChapterId = chapters.value[0].id
    }
    
    if (!targetChapterId) return
    
    const res = await novelApi.getChapterContent(novelId.value, targetChapterId)
    chapter.value = res.data.chapter
    content.value = res.data.content
    prevChapter.value = res.data.prev_chapter
    nextChapter.value = res.data.next_chapter
    currentChapterId.value = targetChapterId
    
    await updateReadingProgress()
  } catch (error) {
    ElMessage.error('加载章节失败')
  } finally {
    loading.value = false
  }
}

const updateReadingProgress = async () => {
  if (!userStore.isLoggedIn) return
  
  try {
    await bookshelfApi.updateProgress({
      novel_id: novelId.value,
      chapter_id: currentChapterId.value,
    })
    
    const exists = await bookshelfApi.checkInShelf(novelId.value)
    inShelf.value = exists.data.in_shelf
  } catch (error) {
    console.error('更新进度失败:', error)
  }
}

const checkFavoriteStatus = async () => {
  if (!userStore.isLoggedIn) return
  
  try {
    const res = await favoriteApi.check(novelId.value)
    isFavorite.value = res.data.is_favorite
  } catch (error) {
    console.error('检查收藏状态失败:', error)
  }
}

const goPrevChapter = () => {
  if (prevChapter.value) {
    router.push(`/read/${novelId.value}/${prevChapter.value.id}`)
  }
}

const goNextChapter = () => {
  if (nextChapter.value) {
    router.push(`/read/${novelId.value}/${nextChapter.value.id}`)
  }
}

const selectChapter = (chapterItem) => {
  showChapterList.value = false
  router.push(`/read/${novelId.value}/${chapterItem.id}`)
}

const handleBookshelf = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  if (inShelf.value) {
    return
  }
  
  actionLoading.value = true
  try {
    await bookshelfApi.add(novelId.value)
    inShelf.value = true
    ElMessage.success('已加入书架')
  } catch (error) {
    ElMessage.error('操作失败')
  } finally {
    actionLoading.value = false
  }
}

const handleFavorite = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  actionLoading.value = true
  try {
    const res = await favoriteApi.toggle(novelId.value)
    isFavorite.value = res.data.is_favorite
    ElMessage.success(res.message)
  } catch (error) {
    ElMessage.error('操作失败')
  } finally {
    actionLoading.value = false
  }
}

const handleDownload = async () => {
  if (!userStore.isLoggedIn) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  
  try {
    await ElMessageBox.confirm(
      '确定要下载该小说的全部章节吗？',
      '离线下载',
      {
        confirmButtonText: '确定下载',
        cancelButtonText: '取消',
        type: 'info',
      }
    )
    
    downloadLoading.value = true
    
    const chapterIds = chapters.value.map(c => c.id)
    await downloadApi.start(novelId.value, chapterIds)
    
    ElMessage.success(`下载了 ${chapters.value.length} 个章节`)
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error('下载失败')
    }
  } finally {
    downloadLoading.value = false
  }
}

const loadSettings = () => {
  const saved = localStorage.getItem('readerSettings')
  if (saved) {
    settings.value = { ...defaultSettings, ...JSON.parse(saved) }
  }
}

const saveSettings = () => {
  localStorage.setItem('readerSettings', JSON.stringify(settings.value))
}

watch(settings, () => {
  saveSettings()
}, { deep: true })

watch(chapterId, () => {
  fetchChapterContent()
})

onMounted(() => {
  loadSettings()
  fetchNovelInfo().then(() => {
    fetchChapterContent()
    checkFavoriteStatus()
  })
})
</script>

<style lang="scss" scoped>
.reader-page {
  min-height: 100vh;
  position: relative;
  transition: all 0.3s;
  background-color: #fff;
  display: flex;
  flex-direction: column;
  filter: brightness(v-bind(settings.brightness + '%'));
}

.reader-header {
  position: sticky;
  top: 0;
  z-index: 100;
  height: 50px;
  padding: 0 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background-color: inherit;
  border-bottom: 1px solid rgba(0, 0, 0, 0.08);
  
  .header-left {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 16px;
    
    .el-icon {
      font-size: 20px;
    }
  }
  
  .header-right {
    .el-icon {
      font-size: 20px;
      cursor: pointer;
    }
  }
}

.reader-content {
  flex: 1;
  max-width: 800px;
  margin: 0 auto;
  padding: 20px;
  overflow-y: auto;
}

.chapter-title {
  font-size: 24px;
  font-weight: 600;
  text-align: center;
  margin-bottom: 30px;
  padding-bottom: 20px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.1);
}

.chapter-content {
  text-align: justify;
}

.paragraph {
  text-indent: 2em;
  margin-bottom: 16px;
  line-height: inherit;
}

.reader-footer {
  position: sticky;
  bottom: 0;
  z-index: 100;
  background-color: inherit;
  border-top: 1px solid rgba(0, 0, 0, 0.08);
  padding: 12px 16px;
}

.chapter-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  max-width: 800px;
  margin: 0 auto;
}

.chapter-info {
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 14px;
  max-width: 40%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.reader-settings-panel {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 200;
  background-color: #fff;
  border-radius: 16px 16px 0 0;
  padding: 20px;
  max-height: 70vh;
  overflow-y: auto;
  box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15);
}

.settings-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid #eee;
  
  h3 {
    margin: 0;
    font-size: 18px;
    color: #333;
  }
  
  .el-icon {
    font-size: 20px;
    cursor: pointer;
    color: #999;
  }
}

.settings-section {
  margin-bottom: 24px;
  
  h4 {
    margin: 0 0 12px 0;
    font-size: 14px;
    font-weight: 600;
    color: #333;
  }
}

.font-size-control {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 20px;
  
  span {
    font-size: 16px;
    font-weight: 500;
    color: #333;
  }
}

.theme-options {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.theme-option {
  width: 80px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  border: 2px solid transparent;
  cursor: pointer;
  font-size: 13px;
  transition: all 0.3s;
  
  &.active {
    border-color: #409eff;
    box-shadow: 0 0 0 2px rgba(64, 158, 255, 0.2);
  }
}

.settings-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  padding-top: 16px;
  border-top: 1px solid #eee;
}

.chapter-list-drawer {
  .chapter-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 0;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: color 0.3s;
    
    &:hover {
      color: #409eff;
    }
    
    &.active {
      color: #409eff;
      font-weight: 500;
    }
  }
  
  .chapter-title {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 14px;
  }
  
  .chapter-word {
    font-size: 12px;
    color: #999;
    margin-left: 12px;
  }
}

.page-mask {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.3);
  z-index: 150;
}

.immersive-mode {
  .reader-header,
  .reader-footer {
    display: none;
  }
  
  .reader-content {
    padding-top: 40px;
    padding-bottom: 40px;
  }
}

.theme-night {
  background-color: #0d1117 !important;
  color: #c9d1d9 !important;
  
  .reader-header,
  .reader-footer,
  .reader-settings-panel {
    background-color: #161b22 !important;
    border-color: #30363d !important;
  }
}

.theme-eye {
  background-color: #c7edcc !important;
  color: #3c3c3c !important;
}

.theme-sepia {
  background-color: #f4ecd8 !important;
  color: #5c5c5c !important;
}

.theme-green {
  background-color: #e8f5e9 !important;
  color: #2e7d32 !important;
}

@media (max-width: 768px) {
  .reader-content {
    padding: 16px;
  }
  
  .chapter-title {
    font-size: 20px;
    margin-bottom: 24px;
  }
  
  .reader-settings-panel {
    padding: 16px;
  }
  
  .theme-option {
    width: 70px;
    height: 36px;
    font-size: 12px;
  }
}
</style>
