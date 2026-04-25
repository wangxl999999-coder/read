<?php

namespace app\controller;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class NovelController extends BaseController
{
    public function list()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $categoryId = $this->request->get('category_id', 0);
        $status = $this->request->get('status', 1);
        
        $query = Db::name('novel')->where('status', $status);
        
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }
        
        $total = $query->count();
        
        $novels = $query
            ->order('is_recommend', 'desc')
            ->order('id', 'desc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $novels,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function detail($id)
    {
        $novel = Db::name('novel')->where('id', $id)->find();
        
        if (!$novel) {
            return json(['code' => 404, 'message' => '小说不存在']);
        }
        
        $category = Db::name('category')->where('id', $novel['category_id'])->find();
        $novel['category_name'] = $category ? $category['name'] : '';
        
        $chapterCount = Db::name('chapter')->where('novel_id', $id)->count();
        $novel['chapter_count'] = $chapterCount;
        
        $latestChapter = Db::name('chapter')
            ->where('novel_id', $id)
            ->order('sort', 'desc')
            ->find();
        $novel['latest_chapter'] = $latestChapter;
        
        Db::name('novel')->where('id', $id)->inc('view_count')->update();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $novel]);
    }

    public function chapters($novelId)
    {
        $novel = Db::name('novel')->where('id', $novelId)->find();
        if (!$novel) {
            return json(['code' => 404, 'message' => '小说不存在']);
        }
        
        $chapters = Db::name('chapter')
            ->where('novel_id', $novelId)
            ->where('status', 1)
            ->order('sort', 'asc')
            ->field('id, novel_id, title, sort, word_count, created_at')
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $chapters]);
    }

    public function chapterContent($novelId, $chapterId)
    {
        $chapter = Db::name('chapter')
            ->where('id', $chapterId)
            ->where('novel_id', $novelId)
            ->find();
        
        if (!$chapter) {
            return json(['code' => 404, 'message' => '章节不存在']);
        }
        
        $content = Db::name('chapter_content')->where('chapter_id', $chapterId)->value('content');
        
        $prevChapter = Db::name('chapter')
            ->where('novel_id', $novelId)
            ->where('sort', '<', $chapter['sort'])
            ->order('sort', 'desc')
            ->find();
        
        $nextChapter = Db::name('chapter')
            ->where('novel_id', $novelId)
            ->where('sort', '>', $chapter['sort'])
            ->order('sort', 'asc')
            ->find();
        
        $userId = $this->request->userId ?? null;
        if ($userId) {
            $exists = Db::name('reading_history')
                ->where('user_id', $userId)
                ->where('novel_id', $novelId)
                ->find();
            
            if ($exists) {
                Db::name('reading_history')
                    ->where('id', $exists['id'])
                    ->update([
                        'chapter_id' => $chapterId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            } else {
                Db::name('reading_history')->insert([
                    'user_id' => $userId,
                    'novel_id' => $novelId,
                    'chapter_id' => $chapterId,
                    'reading_seconds' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'chapter' => $chapter,
                'content' => $content,
                'prev_chapter' => $prevChapter,
                'next_chapter' => $nextChapter,
            ],
        ]);
    }

    public function search()
    {
        $keyword = $this->request->get('keyword', '');
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        
        if (empty($keyword)) {
            return json(['code' => 400, 'message' => '请输入搜索关键词']);
        }
        
        $query = Db::name('novel')
            ->where('status', 1)
            ->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->whereOr('author', 'like', "%{$keyword}%")
                  ->whereOr('description', 'like', "%{$keyword}%");
            });
        
        $total = $query->count();
        
        $novels = $query
            ->order('view_count', 'desc')
            ->order('id', 'desc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $novels,
                'total' => $total,
                'page' => (int)$page,
                'page_size' => (int)$pageSize,
            ],
        ]);
    }

    public function recommend()
    {
        $novels = Db::name('novel')
            ->where('status', 1)
            ->where('is_recommend', 1)
            ->order('id', 'desc')
            ->limit(10)
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $novels]);
    }
}
