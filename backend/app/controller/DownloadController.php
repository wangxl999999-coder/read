<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class DownloadController extends BaseController
{
    public function list()
    {
        $userId = $this->request->userId;
        
        $downloads = Db::name('download')
            ->alias('d')
            ->leftJoin('novel n', 'd.novel_id = n.id')
            ->where('d.user_id', $userId)
            ->field('d.*, n.title, n.author, n.cover')
            ->order('d.created_at', 'desc')
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $downloads]);
    }

    public function start()
    {
        $userId = $this->request->userId;
        $novelId = $this->request->post('novel_id', 0);
        $chapterIds = $this->request->post('chapter_ids', []);
        
        if ($novelId <= 0 || empty($chapterIds)) {
            return json(['code' => 400, 'message' => '参数错误']);
        }
        
        $novel = Db::name('novel')->where('id', $novelId)->find();
        if (!$novel) {
            return json(['code' => 404, 'message' => '小说不存在']);
        }
        
        $chapters = Db::name('chapter')
            ->alias('c')
            ->leftJoin('chapter_content cc', 'c.id = cc.chapter_id')
            ->where('c.novel_id', $novelId)
            ->whereIn('c.id', $chapterIds)
            ->where('c.status', 1)
            ->field('c.id, c.title, c.sort, cc.content')
            ->order('c.sort', 'asc')
            ->select()
            ->toArray();
        
        $chaptersJson = json_encode($chapters, JSON_UNESCAPED_UNICODE);
        
        $exists = Db::name('download')
            ->where('user_id', $userId)
            ->where('novel_id', $novelId)
            ->find();
        
        if ($exists) {
            Db::name('download')
                ->where('id', $exists['id'])
                ->update([
                    'chapter_count' => count($chapters),
                    'chapters_data' => $chaptersJson,
                    'status' => 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        } else {
            Db::name('download')->insert([
                'user_id' => $userId,
                'novel_id' => $novelId,
                'chapter_count' => count($chapters),
                'chapters_data' => $chaptersJson,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        
        return json(['code' => 200, 'message' => '下载成功', 'data' => ['chapter_count' => count($chapters)]]);
    }

    public function delete($id)
    {
        $userId = $this->request->userId;
        
        $result = Db::name('download')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->delete();
        
        if ($result) {
            return json(['code' => 200, 'message' => '删除成功']);
        }
        
        return json(['code' => 404, 'message' => '记录不存在']);
    }
}
