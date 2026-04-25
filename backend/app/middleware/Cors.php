<?php

namespace app\middleware;

use Closure;
use think\facade\Db;
use think\Response;

class Cors
{
    public function handle($request, Closure $next): Response
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Origin, Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');

        if ($request->method(true) === 'OPTIONS') {
            return response('', 204);
        }

        return $next($request);
    }
}
