import request from '@/utils/request'

export const userApi = {
  login(data) {
    return request({
      url: '/user/login',
      method: 'post',
      data
    })
  },
  
  register(data) {
    return request({
      url: '/user/register',
      method: 'post',
      data
    })
  },
  
  getProfile() {
    return request({
      url: '/user/profile',
      method: 'get'
    })
  },
  
  updateProfile(data) {
    return request({
      url: '/user/profile',
      method: 'put',
      data
    })
  },
  
  getStats() {
    return request({
      url: '/user/stats',
      method: 'get'
    })
  }
}

export const novelApi = {
  getCategories() {
    return request({
      url: '/category/list',
      method: 'get'
    })
  },
  
  getNovels(params) {
    return request({
      url: '/novel/list',
      method: 'get',
      params
    })
  },
  
  getNovelDetail(id) {
    return request({
      url: `/novel/${id}`,
      method: 'get'
    })
  },
  
  getChapters(novelId) {
    return request({
      url: `/novel/${novelId}/chapters`,
      method: 'get'
    })
  },
  
  getChapterContent(novelId, chapterId) {
    return request({
      url: `/novel/${novelId}/chapter/${chapterId}`,
      method: 'get'
    })
  },
  
  search(keyword, params) {
    return request({
      url: '/novel/search',
      method: 'get',
      params: { keyword, ...params }
    })
  },
  
  getRecommend() {
    return request({
      url: '/novel/recommend',
      method: 'get'
    })
  }
}

export const bookshelfApi = {
  getList(params) {
    return request({
      url: '/bookshelf/list',
      method: 'get',
      params
    })
  },
  
  add(novelId) {
    return request({
      url: '/bookshelf/add',
      method: 'post',
      data: { novel_id: novelId }
    })
  },
  
  remove(novelId) {
    return request({
      url: '/bookshelf/remove',
      method: 'post',
      data: { novel_id: novelId }
    })
  },
  
  updateProgress(data) {
    return request({
      url: '/bookshelf/progress',
      method: 'post',
      data
    })
  },
  
  updateSort(data) {
    return request({
      url: '/bookshelf/sort',
      method: 'post',
      data
    })
  },
  
  checkInShelf(novelId) {
    return request({
      url: `/bookshelf/check/${novelId}`,
      method: 'get'
    })
  }
}

export const favoriteApi = {
  getList(params) {
    return request({
      url: '/favorite/list',
      method: 'get',
      params
    })
  },
  
  toggle(novelId) {
    return request({
      url: '/favorite/toggle',
      method: 'post',
      data: { novel_id: novelId }
    })
  },
  
  check(novelId) {
    return request({
      url: `/favorite/check/${novelId}`,
      method: 'get'
    })
  }
}

export const downloadApi = {
  getList() {
    return request({
      url: '/download/list',
      method: 'get'
    })
  },
  
  start(novelId, chapterIds) {
    return request({
      url: '/download/start',
      method: 'post',
      data: { novel_id: novelId, chapter_ids: chapterIds }
    })
  },
  
  delete(downloadId) {
    return request({
      url: `/download/${downloadId}`,
      method: 'delete'
    })
  }
}

export const communityApi = {
  getPosts(params) {
    return request({
      url: '/community/posts',
      method: 'get',
      params
    })
  },
  
  getPostDetail(id) {
    return request({
      url: `/community/post/${id}`,
      method: 'get'
    })
  },
  
  createPost(data) {
    return request({
      url: '/community/post',
      method: 'post',
      data
    })
  },
  
  likePost(postId) {
    return request({
      url: `/community/post/${postId}/like`,
      method: 'post'
    })
  },
  
  getComments(postId, params) {
    return request({
      url: `/community/post/${postId}/comments`,
      method: 'get',
      params
    })
  },
  
  createComment(postId, data) {
    return request({
      url: `/community/post/${postId}/comment`,
      method: 'post',
      data
    })
  }
}

export const adminApi = {
  getNovels(params) {
    return request({
      url: '/admin/novels',
      method: 'get',
      params
    })
  },
  
  createNovel(data) {
    return request({
      url: '/admin/novels',
      method: 'post',
      data
    })
  },
  
  deleteNovel(id) {
    return request({
      url: `/admin/novels/${id}`,
      method: 'delete'
    })
  },
  
  getNovelChapters(novelId) {
    return request({
      url: `/admin/novels/${novelId}/chapters`,
      method: 'get'
    })
  },
  
  saveChapter(data) {
    return request({
      url: '/admin/chapters',
      method: 'post',
      data
    })
  },
  
  deleteChapter(id) {
    return request({
      url: `/admin/chapters/${id}`,
      method: 'delete'
    })
  },
  
  getUsers(params) {
    return request({
      url: '/admin/users',
      method: 'get',
      params
    })
  },
  
  getUser(id) {
    return request({
      url: `/admin/users/${id}`,
      method: 'get'
    })
  },
  
  updateUserStatus(id, status) {
    return request({
      url: '/admin/users/status',
      method: 'post',
      data: { id, status }
    })
  },
  
  getPosts(params) {
    return request({
      url: '/admin/posts',
      method: 'get',
      params
    })
  },
  
  deletePost(id) {
    return request({
      url: `/admin/posts/${id}`,
      method: 'delete'
    })
  },
  
  updatePostStatus(id, status) {
    return request({
      url: '/admin/posts/status',
      method: 'post',
      data: { id, status }
    })
  },
  
  getPostComments(postId, params) {
    return request({
      url: `/admin/posts/${postId}/comments`,
      method: 'get',
      params
    })
  },
  
  deleteComment(id) {
    return request({
      url: `/admin/comments/${id}`,
      method: 'delete'
    })
  },
  
  getDashboardStats() {
    return request({
      url: '/admin/dashboard',
      method: 'get'
    })
  }
}
