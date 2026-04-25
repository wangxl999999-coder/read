<template>
  <div class="empty-state">
    <el-icon :size="size">
      <component :is="icon" />
    </el-icon>
    <p class="empty-text">{{ text }}</p>
    <el-button type="primary" v-if="showAction" @click="$emit('action')">
      {{ actionText }}
    </el-button>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  icon: {
    type: String,
    default: 'DataLine',
  },
  text: {
    type: String,
    default: '暂无数据',
  },
  size: {
    type: Number,
    default: 64,
  },
  showAction: {
    type: Boolean,
    default: false,
  },
  actionText: {
    type: String,
    default: '去看看',
  },
})

defineEmits(['action'])
</script>

<style lang="scss" scoped>
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #999;
  
  .el-icon {
    margin-bottom: 16px;
    color: #c0c4cc;
  }
  
  .empty-text {
    font-size: 14px;
    margin-bottom: 16px;
  }
}
</style>
