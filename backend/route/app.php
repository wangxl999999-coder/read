<?php

use think\facade\Route;
use app\middleware\Cors;
use app\middleware\Auth;
use app\middleware\AdminAuth;

Route::group(function () {
    Route::post('user/register', 'UserController/register');
    Route::post('user/login', 'UserController/login');
    
    Route::get('category/list', 'CategoryController/list');
    
    Route::get('novel/list', 'NovelController/list');
    Route::get('novel/recommend', 'NovelController/recommend');
    Route::get('novel/search', 'NovelController/search');
    Route::get('novel/:id', 'NovelController/detail');
    Route::get('novel/:novelId/chapters', 'NovelController/chapters');
    Route::get('novel/:novelId/chapter/:chapterId', 'NovelController/chapterContent');
    
    Route::get('community/posts', 'CommunityController/posts');
    Route::get('community/post/:id', 'CommunityController/postDetail');
    Route::get('community/post/:postId/comments', 'CommunityController/comments');
})->middleware(Cors::class);

Route::group(function () {
    Route::get('user/profile', 'UserController/profile');
    Route::put('user/profile', 'UserController/updateProfile');
    Route::get('user/stats', 'UserController/stats');
    
    Route::get('bookshelf/list', 'BookshelfController/list');
    Route::post('bookshelf/add', 'BookshelfController/add');
    Route::post('bookshelf/remove', 'BookshelfController/remove');
    Route::post('bookshelf/progress', 'BookshelfController/updateProgress');
    Route::post('bookshelf/sort', 'BookshelfController/updateSort');
    Route::get('bookshelf/check/:novelId', 'BookshelfController/check');
    
    Route::get('favorite/list', 'FavoriteController/list');
    Route::post('favorite/toggle', 'FavoriteController/toggle');
    Route::get('favorite/check/:novelId', 'FavoriteController/check');
    
    Route::get('download/list', 'DownloadController/list');
    Route::post('download/start', 'DownloadController/start');
    Route::delete('download/:id', 'DownloadController/delete');
    
    Route::post('community/post', 'CommunityController/createPost');
    Route::post('community/post/:postId/like', 'CommunityController/likePost');
    Route::post('community/post/:postId/comment', 'CommunityController/createComment');
})->middleware([Cors::class, Auth::class]);

Route::group('admin', function () {
    Route::get('dashboard', 'admin.DashboardController/index');
    
    Route::get('novels', 'admin.NovelController/index');
    Route::post('novels', 'admin.NovelController/save');
    Route::delete('novels/:id', 'admin.NovelController/delete');
    Route::get('novels/:novelId/chapters', 'admin.NovelController/chapters');
    Route::post('chapters', 'admin.NovelController/saveChapter');
    Route::delete('chapters/:id', 'admin.NovelController/deleteChapter');
    
    Route::get('users', 'admin.UserController/index');
    Route::get('users/:id', 'admin.UserController/detail');
    Route::post('users/status', 'admin.UserController/updateStatus');
    
    Route::get('posts', 'admin.PostController/index');
    Route::delete('posts/:id', 'admin.PostController/delete');
    Route::post('posts/status', 'admin.PostController/updateStatus');
    Route::get('posts/:postId/comments', 'admin.PostController/comments');
    Route::delete('comments/:id', 'admin.PostController/deleteComment');
})->middleware([Cors::class, Auth::class, AdminAuth::class]);

Route::miss(function () {
    return json(['code' => 404, 'message' => '接口不存在']);
});
