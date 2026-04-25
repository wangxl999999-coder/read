<template>
  <div class="novel-card" @click="handleClick">
    <div class="novel-cover">
      <img :src="coverUrl" :alt="novel.title" />
      <div class="novel-status" v-if="novel.status === 0">
        已完结
      </div>
    </div>
    <div class="novel-info">
      <h3 class="novel-title" :title="novel.title">{{ novel.title }}</h3>
      <p class="novel-author">{{ novel.author }}</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

const props = defineProps({
  novel: {
    type: Object,
    required: true,
  },
})

const router = useRouter()

const coverUrl = computed(() => {
  return props.novel.cover || 'https://picsum.photos/200/280'
})

const handleClick = () => {
  router.push(`/novel/${props.novel.id}`)
}
</script>

<style lang="scss" scoped>
.novel-card {
  cursor: pointer;
  transition: transform 0.3s, box-shadow 0.3s;
  
  &:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    
    .novel-cover img {
      transform: scale(1.05);
    }
  }
}

.novel-cover {
  position: relative;
  width: 100%;
  aspect-ratio: 3/4;
  border-radius: 8px;
  overflow: hidden;
  background-color: #f0f0f0;
  
  img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
  }
}

.novel-status {
  position: absolute;
  top: 8px;
  left: 8px;
  padding: 2px 8px;
  background-color: rgba(64, 158, 255, 0.9);
  color: #fff;
  font-size: 12px;
  border-radius: 4px;
}

.novel-info {
  padding: 12px 4px;
}

.novel-title {
  font-size: 14px;
  font-weight: 500;
  color: #333;
  margin: 0 0 6px 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.novel-author {
  font-size: 12px;
  color: #999;
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
