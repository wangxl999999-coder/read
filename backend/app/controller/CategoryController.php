<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class CategoryController extends BaseController
{
    public function list()
    {
        $categories = Db::name('category')
            ->where('status', 1)
            ->order('sort', 'asc')
            ->select()
            ->toArray();
        
        return json(['code' => 200, 'message' => 'success', 'data' => $categories]);
    }
}
