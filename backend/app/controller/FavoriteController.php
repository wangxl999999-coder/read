<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class FavoriteController extends BaseController
{
    public function list()
    {
        $userId = $this->request->userId;
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 20);
        
        $query = Db::name('favorite')
            ->alias('f')
            ->leftJoin('novel n', 'f.novel_id = n.id')
            ->where('f.user_id', $userId);
        
        $total = $query->count();
        
        $favorites = $query
            ->field('f.*, n.title, n.author, n.cover, n.status')
            ->order('f.created_at', 'desc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $favorites,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function toggle()
    {
        $userId = $this->request->userId;
        $novelId = $this->request->post('novel_id', 0);
        
        if ($novelId <= 0) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        $novel = Db::name('novel')->where('id', $novelId)->find();
        if (!$novel) {
            return json(['code' => 404, 'message' => '小说不存在']);
        }
        
        $exists = Db::name('favorite')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        if ($exists) {
            Db::name('favorite')->where('id', $exists['id'])->delete();
            return json(['code' => 200, 'message' => '已取消收藏', 'data' => ['is_favorite' => false]]);
        }
        
        Db::name('favorite')->insert([
            'user_id' => $userId,
            'novel_id' => $novelId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        
        return json(['code' => 200, 'message' => '收藏成功', 'data' => ['is_favorite' => true]]);
    }

    public function check($novelId)
    {
        $userId = $this->request->userId;
        
        $exists = Db::name('favorite')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => ['is_favorite' => !empty($exists)],
        ]);
    }
}
