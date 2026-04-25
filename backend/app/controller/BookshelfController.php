<?php

namespace app\controller;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class BookshelfController extends BaseController
{
    public function list()
    {
        $userId = $this->request->userId;
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $sort = $this->request->get('sort', 'updated_at');
        $order = $this->request->get('order', 'desc');
        
        $allowedSorts = ['updated_at', 'created_at', 'sort_order'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'updated_at';
        }
        
        $query = Db::name('bookshelf')
            ->alias('b')
            ->leftJoin('novel n', 'b.novel_id = n.id')
            ->leftJoin('chapter c', 'b.chapter_id = c.id')
            ->where('b.user_id', $userId);
        
        $total = $query->count();
        
        $books = $query
            ->field('b.*, n.title, n.author, n.cover, n.status as novel_status, n.chapter_count, c.title as current_chapter_title')
            ->order("b.{$sort}", $order)
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $books,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function add()
    {
        $userId = $this->request->userId;
        $novelId = $this->request->post('novel_id', 0);
        
        if ($novelId <= 0) {
            return json(['code' => 400, 'message' => '请选择要添加的小说']);
        }
        
        $novel = Db::name('novel')->where('id', $novelId)->find();
        if (!$novel) {
            return json(['code' => 404, 'message' => '小说不存在']);
        }
        
        $exists = Db::name('bookshelf')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        if ($exists) {
            return json(['code' => 400, 'message' => '该小说已在书架中']);
        }
        
        $maxSort = Db::name('bookshelf')
            ->where('user_id', $userId)
            ->max('sort_order');
        
        Db::name('bookshelf')->insert([
            'user_id' => $userId,
            'novel_id' => $novelId,
            'chapter_id' => 0,
            'is_finished' => 0,
            'sort_order' => ($maxSort ?? 0) + 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        return json(['code' => 200, 'message' => '添加成功']);
    }

    public function remove()
    {
        $userId = $this->request->userId;
        $novelId = $this->request->post('novel_id', 0);
        
        if ($novelId <= 0) {
            return json(['code' => 400, 'message' => '请选择要移除的小说']);
        }
        
        $result = Db::name('bookshelf')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->delete();
        
        if ($result) {
            return json(['code' => 200, 'message' => '移除成功']);
        }
        
        return json(['code' => 404, 'message' => '该小说不在书架中']);
    }

    public function updateProgress()
    {
        $userId = $this->request->userId;
        $novelId = $this->request->post('novel_id', 0);
        $chapterId = $this->request->post('chapter_id', 0);
        $readingSeconds = $this->request->post('reading_seconds', 0);
        
        if ($novelId <= 0) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        $bookshelf = Db::name('bookshelf')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        if ($bookshelf) {
            $updateData = [
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            
            if ($chapterId > 0) {
                $updateData['chapter_id'] = $chapterId;
            }
            
            Db::name('bookshelf')
                ->where('id', $bookshelf['id'])
                ->update($updateData);
        }
        
        if ($readingSeconds > 0) {
            Db::name('reading_history')
                ->where('user_id', $userId)
                ->where('novel_id', $novelId)
                ->inc('reading_seconds', $readingSeconds)
                ->update();
        }
        
        return json(['code' => 200, 'message' => '更新成功']);
    }

    public function updateSort()
    {
        $userId = $this->request->userId;
        $sortedIds = $this->request->post('sorted_ids', []);
        
        if (empty($sortedIds) || !is_array($sortedIds)) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        foreach ($sortedIds as $index => $id) {
            Db::name('bookshelf')
                ->where('id', $id)
                ->where('user_id', $userId)
                ->update(['sort_order' => $index + 1]);
        }
        
        return json(['code' => 200, 'message' => '排序更新成功']);
    }

    public function check($novelId)
    {
        $userId = $this->request->userId;
        
        $exists = Db::name('bookshelf')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => ['in_shelf' => !empty($exists)],
        ]);
    }
}
