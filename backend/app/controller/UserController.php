<?php

namespace app\controller;

use app\BaseController;
use think\facade\Config;
use think\facade\Db;
use Firebase\JWT\JWT;

class UserController extends BaseController
{
    public function register()
    {
        $data = $this->request->post();
        
        if (empty($data['username']) || empty($data['password'])) {
            return json(['code' => 400, 'message' => '用户名和密码不能为空']);
        }
        
        $exists = Db::name('user')->where('username', $data['username'])->find();
        if ($exists) {
            return json(['code' => 400, 'message' => '用户名已存在']);
        }
        
        $userData = [
            'username' => $data['username'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'nickname' => $data['nickname'] ?? $data['username'],
            'avatar' => '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'is_admin' => 0,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        $userId = Db::name('user')->insertGetId($userData);
        
        return json(['code' => 200, 'message' => '注册成功', 'data' => ['id' => $userId]]);
    }

    public function login()
    {
        $data = $this->request->post();
        
        if (empty($data['username']) || empty($data['password'])) {
            return json(['code' => 400, 'message' => '用户名和密码不能为空']);
        }
        
        $user = Db::name('user')->where('username', $data['username'])->find();
        
        if (!$user || !password_verify($data['password'], $user['password'])) {
            return json(['code' => 400, 'message' => '用户名或密码错误']);
        }
        
        if ($user['status'] != 1) {
            return json(['code' => 403, 'message' => '账号已被禁用']);
        }
        
        $jwtConfig = Config::get('custom.jwt');
        $payload = [
            'iat' => time(),
            'exp' => time() + $jwtConfig['expire'],
            'data' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'nickname' => $user['nickname'],
                'is_admin' => $user['is_admin'],
            ],
        ];
        
        $token = JWT::encode($payload, $jwtConfig['secret'], $jwtConfig['alg']);
        
        Db::name('user')->where('id', $user['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        return json([
            'code' => 200,
            'message' => '登录成功',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'nickname' => $user['nickname'],
                    'avatar' => $user['avatar'],
                    'email' => $user['email'],
                    'is_admin' => $user['is_admin'],
                ],
            ],
        ]);
    }

    public function profile()
    {
        $userId = $this->request->userId;
        
        $user = Db::name('user')->where('id', $userId)->find();
        if (!$user) {
            return json(['code' => 404, 'message' => '用户不存在']);
        }
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'nickname' => $user['nickname'],
                'avatar' => $user['avatar'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'is_admin' => $user['is_admin'],
                'created_at' => $user['created_at'],
                'last_login_at' => $user['last_login_at'],
            ],
        ]);
    }

    public function updateProfile()
    {
        $userId = $this->request->userId;
        $data = $this->request->post();
        
        $allowFields = ['nickname', 'email', 'phone'];
        $updateData = [];
        
        foreach ($allowFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (!empty($data['password'])) {
            $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            Db::name('user')->where('id', $userId)->update($updateData);
        }
        
        return json(['code' => 200, 'message' => '更新成功']);
    }

    public function stats()
    {
        $userId = $this->request->userId;
        
        $totalReadingTime = Db::name('reading_history')
            ->where('user_id', $userId)
            ->sum('reading_seconds');
        
        $readingBooks = Db::name('bookshelf')
            ->alias('b')
            ->leftJoin('novel n', 'b.novel_id = n.id')
            ->where('b.user_id', $userId)
            ->where('b.is_finished', 0)
            ->count();
        
        $finishedBooks = Db::name('bookshelf')
            ->alias('b')
            ->leftJoin('novel n', 'b.novel_id = n.id')
            ->where('b.user_id', $userId)
            ->where('b.is_finished', 1)
            ->count();
        
        $favoritesCount = Db::name('favorite')
            ->where('user_id', $userId)
            ->count();
        
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'total_reading_time' => (int)$totalReadingTime,
                'reading_books' => $readingBooks,
                'finished_books' => $finishedBooks,
                'favorites_count' => $favoritesCount,
            ],
        ]);
    }
}
