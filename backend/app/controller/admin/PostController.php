<?php

namespace app\controller\admin;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class PostController extends BaseController
{
    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $keyword = $this->request->get('keyword', '');
        $status = $this->request->get('status', -1);
        $type = $this->request->get('type', '');
        
        $query = Db::name('post')
            ->alias('p')
            ->leftJoin('user u', 'p.user_id = u.id')
            ->leftJoin('novel n', 'p.novel_id = n.id');
        
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('p.title', 'like', "%{$keyword}%")
                  ->whereOr('p.content', 'like', "%{$keyword}%");
            });
        }
        
        if ($status >= 0) {
            $query->where('p.status', $status);
        }
        
        if (!empty($type)) {
            $query->where('p.type', $type);
        }
        
        $total = $query->count();
        
        $posts = $query
            ->field('p.*, u.nickname, u.avatar, n.title as novel_title')
            ->order('p.id', 'desc')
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

    public function delete($id)
    {
        $post = Db::name('post')->where('id', $id)->find();
        
        if (!$post) {
            return json(['code' => 404, 'message' => '帖子不存在']);
        }
        
        Db::name('post')->where('id', $id)->delete();
        Db::name('comment')->where('post_id', $id)->delete();
        Db::name('post_like')->where('post_id', $id)->delete();
        
        return json(['code' => 200, 'message' => '删除成功']);
    }

    public function updateStatus()
    {
        $id = $this->request->post('id', 0);
        $status = $this->request->post('status', 1);
        
        if ($id <= 0) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        Db::name('post')
            ->where('id', $id)
            ->update([
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        
        return json(['code' => 200, 'message' => '状态更新成功']);
    }

    public function comments($postId)
    {
        $comments = Db::name('comment')
            ->alias('c')
            ->leftJoin('user u', 'c.user_id = u.id')
            ->where('c.post_id', $postId)
            ->field('c.*, u.nickname, u.avatar')
            ->order('c.created_at', 'desc')
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $comments]);
    }

    public function deleteComment($id)
    {
        $comment = Db::name('comment')->where('id', $id)->find();
        
        if (!$comment) {
            return json(['code' => 404, 'message' => '评论不存在']);
        }
        
        Db::name('comment')->where('id', $id)->delete();
        Db::name('post')->where('id', $comment['post_id'])->dec('comment_count')->update();
        
        return json(['code' => 200, 'message' => '删除成功']);
    }
}
