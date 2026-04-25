<?php

namespace app\controller\admin;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class UserController extends BaseController
{
    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $keyword = $this->request->get('keyword', '');
        $status = $this->request->get('status', -1);
        
        $query = Db::name('user');
        
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                  ->whereOr('nickname', 'like', "%{$keyword}%")
                  ->whereOr('email', 'like', "%{$keyword}%");
            });
        }
        
        if ($status >= 0) {
            $query->where('status', $status);
        }
        
        $total = $query->count();
        
        $users = $query
            ->field('id, username, nickname, avatar, email, phone, is_admin, status, created_at, last_login_at')
            ->order('id', 'desc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $users,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function updateStatus()
    {
        $id = $this->request->post('id', 0);
        $status = $this->request->post('status', 1);
        
        if ($id <= 0) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        $user = Db::name('user')->where('id', $id)->find();
        
        if (!$user) {
            return json(['code' => 404, 'message' => '用户不存在']);
        }
        
        if ($user['is_admin'] == 1) {
            return json(['code' => 403, 'message' => '不能修改管理员状态']);
        }
        
        Db::name('user')
            ->where('id', $id)
            ->update([
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        
        return json(['code' => 200, 'message' => '状态更新成功']);
    }

    public function detail($id)
    {
        $user = Db::name('user')
            ->field('id, username, nickname, avatar, email, phone, is_admin, status, created_at, last_login_at')
            ->where('id', $id)
            ->find();
        
        if (!$user) {
            return json(['code' => 404, 'message' => '用户不存在']);
        }
        
        $readingTime = Db::name('reading_history')
            ->where('user_id', $id)
            ->sum('reading_seconds');
        
        $bookshelfCount = Db::name('bookshelf')
            ->where('user_id', $id)
            ->count();
        
        $favoriteCount = Db::name('favorite')
            ->where('user_id', $id)
            ->count();
        
        $postCount = Db::name('post')
            ->where('user_id', $id)
            ->count();
        
        $user['reading_time'] = (int)$readingTime;
        $user['bookshelf_count'] = $bookshelfCount;
        $user['favorite_count'] = $favoriteCount;
        $user['post_count'] = $postCount;
        
        return json(['code' => 200, 'message' => 'success', 'data' => $user]);
    }
}
