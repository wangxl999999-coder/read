<?php

namespace app\controller\admin;

use app\BaseController;
use think\facade\Db;

class DashboardController extends BaseController
{
    public function index()
    {
        $userCount = Db::name('user')->count();
        $novelCount = Db::name('novel')->count();
        $chapterCount = Db::name('chapter')->count();
        $postCount = Db::name('post')->count();
        $commentCount = Db::name('comment')->count();
        
        $todayUsers = Db::name('user')
            ->where('created_at', '>=', date('Y-m-d 00:00:00'))
            ->count();
        
        $todayPosts = Db::name('post')
            ->where('created_at', '>=', date('Y-m-d 00:00:00'))
            ->count();
        
        $latestUsers = Db::name('user')
            ->field('id, username, nickname, avatar, created_at')
            ->order('id', 'desc')
            ->limit(10)
            ->select()
            ->toArray();
        
        $latestNovels = Db::name('novel')
            ->alias('n')
            ->leftJoin('category c', 'n.category_id = c.id')
            ->field('n.*, c.name as category_name')
            ->order('n.id', 'desc')
            ->limit(10)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'statistics' => [
                    'user_count' => $userCount,
                    'novel_count' => $novelCount,
                    'chapter_count' => $chapterCount,
                    'post_count' => $postCount,
                    'comment_count' => $commentCount,
                    'today_users' => $todayUsers,
                    'today_posts' => $todayPosts,
                ],
                'latest_users' => $latestUsers,
                'latest_novels' => $latestNovels,
            ],
        ]);
    }
}
