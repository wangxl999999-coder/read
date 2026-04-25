<?php

namespace app\controller\admin;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;

class NovelController extends BaseController
{
    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', Config::get('custom.pagination.default_size'));
        $keyword = $this->request->get('keyword', '');
        $categoryId = $this->request->get('category_id', 0);
        $status = $this->request->get('status', -1);
        
        $query = Db::name('novel');
        
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->whereOr('author', 'like', "%{$keyword}%");
            });
        }
        
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }
        
        if ($status >= 0) {
            $query->where('status', $status);
        }
        
        $total = $query->count();
        
        $novels = $query
            ->order('id', 'desc')
            ->page($page, $pageSize)
            ->select()
            ->toArray();
        
        foreach ($novels as &$novel) {
            $category = Db::name('category')->where('id', $novel['category_id'])->find();
            $novel['category_name'] = $category ? $category['name'] : '';
        }
        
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

    public function save()
    {
        $data = $this->request->post();
        
        if (empty($data['title']) || empty($data['author'])) {
            return json(['code' => 400, 'message' => '书名和作者不能为空']);
        }
        
        $novelData = [
            'category_id' => $data['category_id'] ?? 0,
            'title' => $data['title'],
            'author' => $data['author'],
            'cover' => $data['cover'] ?? '',
            'description' => $data['description'] ?? '',
            'status' => $data['status'] ?? 1,
            'is_recommend' => $data['is_recommend'] ?? 0,
            'word_count' => $data['word_count'] ?? 0,
            'view_count' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        if (!empty($data['id'])) {
            Db::name('novel')->where('id', $data['id'])->update($novelData);
            return json(['code' => 200, 'message' => '更新成功']);
        }
        
        $novelData['created_at'] = date('Y-m-d H:i:s');
        $id = Db::name('novel')->insertGetId($novelData);
        
        return json(['code' => 200, 'message' => '添加成功', 'data' => ['id' => $id]]);
    }

    public function delete($id)
    {
        $result = Db::name('novel')->where('id', $id)->delete();
        
        if ($result) {
            Db::name('chapter')->where('novel_id', $id)->delete();
            Db::name('chapter_content')->where('novel_id', $id)->delete();
            return json(['code' => 200, 'message' => '删除成功']);
        }
        
        return json(['code' => 404, 'message' => '小说不存在']);
    }

    public function chapters($novelId)
    {
        $chapters = Db::name('chapter')
            ->where('novel_id', $novelId)
            ->order('sort', 'asc')
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $chapters]);
    }

    public function saveChapter()
    {
        $data = $this->request->post();
        
        if (empty($data['novel_id']) || empty($data['title'])) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        $maxSort = Db::name('chapter')
            ->where('novel_id', $data['novel_id'])
            ->max('sort');
        
        $chapterData = [
            'novel_id' => $data['novel_id'],
            'title' => $data['title'],
            'sort' => $maxSort ? $maxSort + 1 : 1,
            'word_count' => $data['word_count'] ?? 0,
            'status' => $data['status'] ?? 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        if (!empty($data['id'])) {
            Db::name('chapter')->where('id', $data['id'])->update($chapterData);
            
            if (!empty($data['content'])) {
                $contentExists = Db::name('chapter_content')
                    ->where('chapter_id', $data['id'])
                    ->find();
                
                if ($contentExists) {
                    Db::name('chapter_content')
                        ->where('id', $contentExists['id'])
                        ->update(['content' => $data['content']]);
                } else {
                    Db::name('chapter_content')->insert([
                        'chapter_id' => $data['id'],
                        'novel_id' => $data['novel_id'],
                        'content' => $data['content'],
                    ]);
                }
            }
            
            return json(['code' => 200, 'message' => '更新成功']);
        }
        
        $chapterData['created_at'] = date('Y-m-d H:i:s');
        $chapterId = Db::name('chapter')->insertGetId($chapterData);
        
        if (!empty($data['content'])) {
            Db::name('chapter_content')->insert([
                'chapter_id' => $chapterId,
                'novel_id' => $data['novel_id'],
                'content' => $data['content'],
            ]);
        }
        
        return json(['code' => 200, 'message' => '添加成功', 'data' => ['id' => $chapterId]]);
    }

    public function deleteChapter($id)
    {
        $chapter = Db::name('chapter')->where('id', $id)->find();
        
        if ($chapter) {
            Db::name('chapter')->where('id', $id)->delete();
            Db::name('chapter_content')->where('chapter_id', $id)->delete();
            return json(['code' => 200, 'message' => '删除成功']);
        }
        
        return json(['code' => 404, 'message' => '章节不存在']);
    }
}
