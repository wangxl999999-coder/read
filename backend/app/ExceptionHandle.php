<?php

namespace app;

class ExceptionHandle
{
    protected $ignoreReport = [
        \\Exception::class,
    ];

    public function report(\\Throwable $exception): void
    {
        //
    }

    public function render($request, \\Throwable $e): \\think\Response
    {
        if ($e instanceof \\think\\exception\\ValidateException) {
            return json(['code' => 400, 'message' => $e->getError()]);
        }
        
        if ($e instanceof \\think\\exception\\HttpResponseException) {
            return $e->getResponse();
        }
        
        if ($e instanceof \\think\\exception\\RouteNotFoundException) {
            return json(['code' => 404, 'message' => '路由不存在']);
        }
        
        if (env('APP_DEBUG')) {
            return json([
                'code' => 500,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
        
        return json(['code' => 500, 'message' => '服务器内部错误']);
    }
}
