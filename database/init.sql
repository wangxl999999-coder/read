-- 创建数据库
CREATE DATABASE IF NOT EXISTS `novel_reader` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `novel_reader`;

-- 用户表
CREATE TABLE IF NOT EXISTS `user` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '用户ID',
    `username` varchar(50) NOT NULL COMMENT '用户名',
    `password` varchar(255) NOT NULL COMMENT '密码',
    `nickname` varchar(50) DEFAULT NULL COMMENT '昵称',
    `avatar` varchar(255) DEFAULT '' COMMENT '头像',
    `email` varchar(100) DEFAULT '' COMMENT '邮箱',
    `phone` varchar(20) DEFAULT '' COMMENT '手机号',
    `is_admin` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否管理员：0-否，1-是',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-正常',
    `last_login_at` datetime DEFAULT NULL COMMENT '最后登录时间',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`),
    KEY `idx_email` (`email`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- 小说分类表
CREATE TABLE IF NOT EXISTS `category` (
    `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '分类ID',
    `name` varchar(50) NOT NULL COMMENT '分类名称',
    `icon` varchar(255) DEFAULT '' COMMENT '图标',
    `sort` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0-禁用，1-正常',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_sort` (`sort`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='小说分类表';

-- 小说表
CREATE TABLE IF NOT EXISTS `novel` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '小说ID',
    `category_id` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '分类ID',
    `title` varchar(100) NOT NULL COMMENT '书名',
    `author` varchar(50) NOT NULL COMMENT '作者',
    `cover` varchar(255) DEFAULT '' COMMENT '封面图片',
    `description` text COMMENT '简介',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '连载状态：0-已完结，1-连载中',
    `is_recommend` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否推荐：0-否，1-是',
    `word_count` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '字数',
    `view_count` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '浏览量',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_category_id` (`category_id`),
    KEY `idx_author` (`author`),
    KEY `idx_status` (`status`),
    KEY `idx_recommend` (`is_recommend`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='小说表';

-- 章节表
CREATE TABLE IF NOT EXISTS `chapter` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '章节ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `title` varchar(100) NOT NULL COMMENT '章节标题',
    `sort` int(11) NOT NULL DEFAULT 0 COMMENT '章节排序',
    `word_count` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '字数',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0-下架，1-正常',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_novel_id` (`novel_id`),
    KEY `idx_sort` (`sort`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='章节表';

-- 章节内容表
CREATE TABLE IF NOT EXISTS `chapter_content` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '内容ID',
    `chapter_id` bigint(20) unsigned NOT NULL COMMENT '章节ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `content` longtext NOT NULL COMMENT '章节内容',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_chapter_id` (`chapter_id`),
    KEY `idx_novel_id` (`novel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='章节内容表';

-- 书架表
CREATE TABLE IF NOT EXISTS `bookshelf` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `chapter_id` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '当前阅读章节ID',
    `is_finished` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否读完：0-否，1-是',
    `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_novel` (`user_id`, `novel_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_novel_id` (`novel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='书架表';

-- 收藏表
CREATE TABLE IF NOT EXISTS `favorite` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_novel` (`user_id`, `novel_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_novel_id` (`novel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='收藏表';

-- 阅读历史表
CREATE TABLE IF NOT EXISTS `reading_history` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `chapter_id` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '章节ID',
    `reading_seconds` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '阅读时长（秒）',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_novel` (`user_id`, `novel_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_novel_id` (`novel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='阅读历史表';

-- 离线下载表
CREATE TABLE IF NOT EXISTS `download` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `novel_id` bigint(20) unsigned NOT NULL COMMENT '小说ID',
    `chapter_count` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '章节数量',
    `chapters_data` longtext COMMENT '章节数据JSON',
    `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '状态：0-下载中，1-已完成',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_novel_id` (`novel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='离线下载表';

-- 帖子表
CREATE TABLE IF NOT EXISTS `post` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '帖子ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `novel_id` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '关联小说ID',
    `title` varchar(200) NOT NULL COMMENT '标题',
    `content` text NOT NULL COMMENT '内容',
    `type` varchar(20) NOT NULL DEFAULT 'discuss' COMMENT '类型：discuss-讨论，recommend-推荐，question-提问',
    `view_count` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '浏览量',
    `like_count` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '点赞数',
    `comment_count` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '评论数',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0-隐藏，1-正常',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_novel_id` (`novel_id`),
    KEY `idx_type` (`type`),
    KEY `idx_status` (`status`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子表';

-- 评论表
CREATE TABLE IF NOT EXISTS `comment` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '评论ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `post_id` bigint(20) unsigned NOT NULL COMMENT '帖子ID',
    `reply_id` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '回复的评论ID',
    `content` varchar(1000) NOT NULL COMMENT '评论内容',
    `like_count` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '点赞数',
    `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：0-隐藏，1-正常',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    `updated_at` datetime NOT NULL COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_post_id` (`post_id`),
    KEY `idx_reply_id` (`reply_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评论表';

-- 帖子点赞表
CREATE TABLE IF NOT EXISTS `post_like` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
    `post_id` bigint(20) unsigned NOT NULL COMMENT '帖子ID',
    `created_at` datetime NOT NULL COMMENT '创建时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_post` (`user_id`, `post_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_post_id` (`post_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子点赞表';

-- 初始化分类数据
INSERT INTO `category` (`name`, `icon`, `sort`, `status`, `created_at`, `updated_at`) VALUES
('玄幻', '', 1, 1, NOW(), NOW()),
('奇幻', '', 2, 1, NOW(), NOW()),
('武侠', '', 3, 1, NOW(), NOW()),
('仙侠', '', 4, 1, NOW(), NOW()),
('都市', '', 5, 1, NOW(), NOW()),
('历史', '', 6, 1, NOW(), NOW()),
('军事', '', 7, 1, NOW(), NOW()),
('游戏', '', 8, 1, NOW(), NOW()),
('科幻', '', 9, 1, NOW(), NOW()),
('灵异', '', 10, 1, NOW(), NOW()),
('女生', '', 11, 1, NOW(), NOW()),
('短篇', '', 12, 1, NOW(), NOW());

-- 初始化管理员账号（密码：admin123）
INSERT INTO `user` (`username`, `password`, `nickname`, `avatar`, `email`, `is_admin`, `status`, `created_at`, `updated_at`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '管理员', '', 'admin@example.com', 1, 1, NOW(), NOW());
