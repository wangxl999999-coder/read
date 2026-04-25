<?php

namespace app\middleware;

use Closure;
use think\facade\Db;
use think\Response;

class AdminAuth
{
    public function handle($request, Closure $next): Response
    {
        $userId = $request->userId ?? null;
        
        if (!$userId) {
            return json(['code' => 401, 'message' => '请先登录']);
        }
        
        $user = Db::name('user')->where('id', $userId)->find();
        
        if (!$user || $user['is_admin'] != 1) {
            return json(['code' => 403, 'message' => '没有管理员权限']);
        }
        
        return $next($request);
    }
}
