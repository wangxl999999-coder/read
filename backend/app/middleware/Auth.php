<?php

namespace app\middleware;

use Closure;
use think\facade\Config;
use think\facade\Cache;
use think\Response;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth
{
    public function handle($request, Closure $next): Response
    {
        $authorization = $request->header('Authorization');
        
        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return json(['code' => 401, 'message' => '未登录或登录已过期']);
        }

        $token = substr($authorization, 7);
        
        try {
            $jwtConfig = Config::get('custom.jwt');
            $decoded = JWT::decode($token, new Key($jwtConfig['secret'], $jwtConfig['alg']));
            
            $userId = $decoded->data->id ?? null;
            
            if (!$userId) {
                return json(['code' => 401, 'message' => '无效的token']);
            }
            
            $blacklisted = Cache::get('token_blacklist:' . $userId);
            if ($blacklisted && in_array($token, $blacklisted)) {
                return json(['code' => 401, 'message' => 'token已失效']);
            }
            
            $request->userId = $userId;
            $request->user = $decoded->data;
            
        } catch (Exception $e) {
            return json(['code' => 401, 'message' => '登录已过期，请重新登录']);
        }

        return $next($request);
    }
}
