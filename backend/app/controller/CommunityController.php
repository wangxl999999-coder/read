<?php

namespace app\controller;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class CommunityController extends BaseController
{
    public function posts()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $type = $this->request->get('type', 'latest');
        
        $query = Db::name('post')
            ->alias('p')
            ->leftJoin('user u', 'p.user_id = u.id')
            ->leftJoin('novel n', 'p.novel_id = n.id')
            ->where('p.status', 1);
        
        $total = $query->count();
        
        if ($type === 'hot') {
            $query->order('p.like_count', 'desc');
        } else {
            $query->order('p.created_at', 'desc');
        }
        
        $posts = $query
            ->field('p.*, u.nickname, u.avatar, n.title as novel_title, n.cover as novel_cover')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $posts,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function postDetail($id)
    {
        $post = Db::name('post')
            ->alias('p')
            ->leftJoin('user u', 'p.user_id = u.id')
            ->leftJoin('novel n', 'p.novel_id = n.id')
            ->where('p.id', $id)
            ->where('p.status', 1)
            ->field('p.*, u.nickname, u.avatar, n.title as novel_title, n.cover as novel_cover')
            ->find();
        
        if (!$post) {
            return json(['code' => 404, 'message' => '帖子不存在']);
        }
        
        Db::name('post')->where('id', $id)->inc('view_count')->update();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $post]);
    }

    public function createPost()
    {
        $userId = $this->request->userId;
        $data = $this->request->post();
        
        if (empty($data['title']) || empty($data['content'])) {
            return json(['code' => 400, 'message' => '标题和内容不能为空']);
        }
        
        $postId = Db::name('post')->insertGetId([
            'user_id' => $userId,
            'novel_id' => $data['novel_id'] ?? 0,
            'title' => $data['title'],
            'content' => $data['content'],
            'type' => $data['type'] ?? 'discuss',
            'view_count' => 0,
            'like_count' => 0,
            'comment_count' => 0,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        return json(['code' => 200, 'message' => '发布成功', 'data' => ['id' => $postId]]);
    }

    public function likePost($postId)
    {
        $userId = $this->request->userId;
        
        $post = Db::name('post')->where('id', $postId)->find();
        if (!$post) {
            return json(['code' => 404, 'message' => '帖子不存在']);
        }
        
        $exists = Db::name('post_like')
            ->where('user_id', $userId)
            ->where('post_id', $postId)
            ->find();
        
        if ($exists) {
            Db::name('post_like')->where('id', $exists['id'])->delete();
            Db::name('post')->where('id', $postId)->dec('like_count')->update();
            return json(['code' => 200, 'message' => '已取消点赞', 'data' => ['is_liked' => false]]);
        }
        
        Db::name('post_like')->insert([
            'user_id' => $userId,
            'post_id' => $postId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        
        Db::name('post')->where('id', $postId)->inc('like_count')->update();
        
        return json(['code' => 200, 'message' => '点赞成功', 'data' => ['is_liked' => true]]);
    }

    public function comments($postId)
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 20);
        
        $query = Db::name('comment')
            ->alias('c')
            ->leftJoin('user u', 'c.user_id = u.id')
            ->where('c.post_id', $postId)
            ->where('c.status', 1);
        
        $total = $query->count();
        
        $comments = $query
            ->field('c.*, u.nickname, u.avatar')
            ->order('c.created_at', 'asc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $comments,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function createComment($postId)
    {
        $userId = $this->request->userId;
        $data = $this->request->post();
        
        if (empty($data['content'])) {
            return json(['code' => 400, 'message' => '评论内容不能为空']);
        }
        
        $post = Db::name('post')->where('id', $postId)->find();
        if (!$post) {
            return json(['code' => 404, 'message' => '帖子不存在']);
        }
        
        $commentId = Db::name('comment')->insertGetId([
            'user_id' => $userId,
            'post_id' => $postId,
            'reply_id' => $data['reply_id'] ?? 0,
            'content' => $data['content'],
            'like_count' => 0,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Db::name('post')->where('id', $postId)->inc('comment_count')->update();
        
        return json(['code' => 200, 'message' => '评论成功', 'data' => ['id' => $commentId]]);
    }
}
