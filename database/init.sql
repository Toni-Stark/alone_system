-- Company platform initial schema.
-- This SQL is for a fresh MySQL database. It keeps only the current
-- Company/RBAC/login/log tables and intentionally excludes removed
-- ICP/API/ISP/infosec tables and seed data.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `staff_oauth_bind`;
DROP TABLE IF EXISTS `app_access_log`;
DROP TABLE IF EXISTS `app_err_logs`;
DROP TABLE IF EXISTS `staff_role`;
DROP TABLE IF EXISTS `staff`;
DROP TABLE IF EXISTS `role_action`;
DROP TABLE IF EXISTS `role`;
DROP TABLE IF EXISTS `department`;
DROP TABLE IF EXISTS `action`;
DROP TABLE IF EXISTS `migration`;

CREATE TABLE `action` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '权限ID',
  `level1_name` varchar(100) NOT NULL DEFAULT '' COMMENT '一级菜单名称',
  `level2_name` varchar(100) NOT NULL DEFAULT '' COMMENT '二级菜单名称',
  `title` varchar(150) NOT NULL DEFAULT '' COMMENT '权限标题',
  `url` varchar(500) NOT NULL DEFAULT '' COMMENT '允许访问的URL，多个URL用换行保存',
  `level1_weight` int NOT NULL DEFAULT '0' COMMENT '一级菜单权重',
  `level2_weight` int NOT NULL DEFAULT '0' COMMENT '二级菜单权重',
  `weight` int NOT NULL DEFAULT '0' COMMENT 'action权重',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `merchant_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT '1' COMMENT '当前版本固定1',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_action_scope_status` (`merchant_id`, `app_id`, `status`),
  KEY `idx_action_menu` (`level1_name`, `level2_name`, `weight`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='权限表';

CREATE TABLE `department` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT '1' COMMENT '当前版本固定1',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '部门名称',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级部门ID',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_department_parent` (`pid`, `status`),
  UNIQUE KEY `uk_department_name_scope` (`merchant_id`, `app_id`, `pid`, `name`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='部门表';

CREATE TABLE `role` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '岗位ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT '1' COMMENT '当前版本固定1',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '岗位名称',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '父级岗位ID',
  `dept_id` int unsigned NOT NULL DEFAULT '0' COMMENT '所属部门ID',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_role_parent` (`pid`, `status`),
  KEY `idx_role_department` (`dept_id`, `status`),
  UNIQUE KEY `uk_role_name_scope` (`merchant_id`, `app_id`, `dept_id`, `pid`, `name`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='岗位表';

CREATE TABLE `role_action` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '岗位权限ID',
  `role_id` int unsigned NOT NULL DEFAULT '0' COMMENT '岗位ID',
  `action_id` int unsigned NOT NULL DEFAULT '0' COMMENT '权限ID',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_action` (`role_id`, `action_id`),
  KEY `idx_role_action_status` (`role_id`, `status`),
  KEY `idx_action_role_status` (`action_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='岗位权限表';

CREATE TABLE `staff` (
  `uid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '员工ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '当前版本固定0',
  `app_ids` varchar(500) NOT NULL DEFAULT '' COMMENT '授权应用ID列表，英文逗号分隔',
  `type` tinyint NOT NULL DEFAULT '1' COMMENT '99管理员 1普通员工',
  `nickname` varchar(100) NOT NULL DEFAULT '' COMMENT '昵称',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号',
  `email` varchar(100) NOT NULL DEFAULT '' COMMENT '邮箱',
  `sex` tinyint NOT NULL DEFAULT '0' COMMENT '0未知 1男 2女',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `login_name` varchar(50) NOT NULL DEFAULT '' COMMENT '登录名',
  `login_pwd` varchar(255) NOT NULL DEFAULT '' COMMENT '密码hash',
  `login_salt` varchar(64) NOT NULL DEFAULT '' COMMENT '密码盐',
  `dept_id` int unsigned NOT NULL DEFAULT '0' COMMENT '所属部门ID',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `superior_id` int unsigned NOT NULL DEFAULT '0' COMMENT '直属上级员工ID',
  `superior_id_str` varchar(500) NOT NULL DEFAULT '' COMMENT '所有上级ID路径',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`uid`),
  UNIQUE KEY `uk_staff_login_name` (`login_name`),
  UNIQUE KEY `uk_staff_mobile_scope` (`merchant_id`, `mobile`),
  KEY `idx_staff_department` (`dept_id`, `status`),
  KEY `idx_staff_superior` (`superior_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='员工表';

CREATE TABLE `staff_role` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `staff_id` int unsigned NOT NULL DEFAULT '0' COMMENT '员工ID',
  `role_id` int unsigned NOT NULL DEFAULT '0' COMMENT '岗位ID',
  `app_id` int unsigned NOT NULL DEFAULT '1' COMMENT '当前版本固定1',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_staff_role` (`staff_id`, `role_id`, `app_id`),
  KEY `idx_staff_role_status` (`staff_id`, `status`),
  KEY `idx_role_staff_status` (`role_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='员工岗位表';

CREATE TABLE `staff_oauth_bind` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '员工所属商户，当前版本默认0',
  `staff_id` int unsigned NOT NULL DEFAULT '0' COMMENT '员工ID，对应staff.uid',
  `openid` varchar(128) NOT NULL DEFAULT '' COMMENT '微信开放平台openid',
  `unionid` varchar(128) NOT NULL DEFAULT '' COMMENT '微信开放平台unionid',
  `type` varchar(32) NOT NULL DEFAULT '' COMMENT '绑定类型，wechat_open表示微信开放平台扫码登录',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_staff_oauth_bind_staff` (`merchant_id`, `staff_id`, `type`, `status`),
  KEY `idx_staff_oauth_bind_identity` (`type`, `openid`, `unionid`, `status`),
  KEY `idx_staff_oauth_bind_updated` (`updated_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='员工第三方登录绑定表';

CREATE TABLE `app_access_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '访问日志ID',
  `merchant_id` int unsigned NOT NULL DEFAULT '0' COMMENT '商户ID',
  `app_id` int unsigned NOT NULL DEFAULT '0' COMMENT '应用ID',
  `staff_id` int unsigned NOT NULL DEFAULT '0' COMMENT '员工ID',
  `staff_name` varchar(100) NOT NULL DEFAULT '' COMMENT '员工展示名',
  `referer_url` varchar(1000) NOT NULL DEFAULT '' COMMENT '来源URL',
  `target_url` varchar(1000) NOT NULL DEFAULT '' COMMENT '目标URL',
  `query_params` varchar(10000) NOT NULL DEFAULT '' COMMENT '脱敏后的GET和POST参数',
  `ua` varchar(500) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '客户端IP',
  `ip_desc` varchar(100) NOT NULL DEFAULT '' COMMENT 'IP归属地描述，当前可为空',
  `note` varchar(1000) NOT NULL DEFAULT '' COMMENT 'JSON格式备注字段',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_access_staff_time` (`staff_id`, `created_time`),
  KEY `idx_access_app_time` (`app_id`, `created_time`),
  KEY `idx_access_merchant_time` (`merchant_id`, `created_time`),
  KEY `idx_access_created_time` (`created_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台员工访问日志';

CREATE TABLE `app_err_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '错误日志ID',
  `app_name` varchar(50) NOT NULL DEFAULT '' COMMENT '应用或模块名称',
  `merchant_id` int unsigned NOT NULL DEFAULT '0' COMMENT '商户ID',
  `request_uri` varchar(1000) NOT NULL DEFAULT '' COMMENT '请求URI',
  `referer` varchar(1000) NOT NULL DEFAULT '' COMMENT '来源URL',
  `content` varchar(5000) NOT NULL DEFAULT '' COMMENT '脱敏后的错误摘要',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '客户端IP',
  `ua` varchar(1000) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `cookies` varchar(1000) NOT NULL DEFAULT '' COMMENT '脱敏后的Cookie摘要',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_err_app_time` (`app_name`, `created_time`),
  KEY `idx_err_merchant_time` (`merchant_id`, `created_time`),
  KEY `idx_err_created_time` (`created_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台错误日志';

CREATE TABLE `migration` (
  `version` varchar(180) NOT NULL,
  `apply_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `department` (`id`, `merchant_id`, `app_id`, `name`, `pid`, `status`, `created_time`, `updated_time`) VALUES
(1, 0, 1, '默认部门', 0, 1, NOW(), NOW());

INSERT INTO `role` (`id`, `merchant_id`, `app_id`, `name`, `pid`, `dept_id`, `status`, `created_time`, `updated_time`) VALUES
(1, 0, 1, '系统管理员', 0, 1, 1, NOW(), NOW());

-- Default login: admin / admin123. Change it immediately after first login.
INSERT INTO `staff` (
  `uid`, `merchant_id`, `app_ids`, `type`, `nickname`, `mobile`, `email`, `sex`, `avatar`,
  `login_name`, `login_pwd`, `login_salt`, `dept_id`, `status`, `superior_id`, `superior_id_str`,
  `created_time`, `updated_time`
) VALUES
(1, 0, '1', 99, 'admin', '13800000000', 'admin@example.com', 0, '', 'admin',
 '1005549ac9a51b5e72da4fba9aa225d1', '15f7ab034c45992f1753a4b19981b474', 1, 1, 0, '', NOW(), NOW());

INSERT INTO `action` (
  `id`, `level1_name`, `level2_name`, `title`, `url`, `level1_weight`, `level2_weight`,
  `weight`, `status`, `merchant_id`, `app_id`, `created_time`, `updated_time`
) VALUES
(1, '权限管理', '部门管理', '部门列表', 'home/rbac/department/index', 10, 10, 10, 1, 0, 1, NOW(), NOW()),
(2, '权限管理', '部门管理', '部门保存', 'home/rbac/department/create\nhome/rbac/department/update\nhome/rbac/department/status', 10, 10, 20, 1, 0, 1, NOW(), NOW()),
(3, '权限管理', '员工管理', '员工列表', 'home/rbac/staff/index', 10, 20, 10, 1, 0, 1, NOW(), NOW()),
(4, '权限管理', '员工管理', '员工保存', 'home/rbac/staff/create\nhome/rbac/staff/update\nhome/rbac/staff/status', 10, 20, 20, 1, 0, 1, NOW(), NOW()),
(5, '权限管理', '岗位管理', '岗位列表', 'home/rbac/role/index\nhome/rbac/role/by-department', 10, 30, 10, 1, 0, 1, NOW(), NOW()),
(6, '权限管理', '岗位管理', '岗位保存', 'home/rbac/role/create\nhome/rbac/role/update\nhome/rbac/role/status', 10, 30, 20, 1, 0, 1, NOW(), NOW()),
(7, '权限管理', '权限管理', '权限列表', 'home/rbac/action/index', 10, 40, 10, 1, 0, 1, NOW(), NOW()),
(8, '权限管理', '权限管理', '权限保存', 'home/rbac/action/create\nhome/rbac/action/update\nhome/rbac/action/copy\nhome/rbac/action/status', 10, 40, 20, 1, 0, 1, NOW(), NOW()),
(9, '权限管理', '岗位授权', '授权页面', 'home/rbac/auth/index\nhome/rbac/auth/actions', 10, 50, 10, 1, 0, 1, NOW(), NOW()),
(10, '权限管理', '岗位授权', '授权保存', 'home/rbac/auth/save', 10, 50, 20, 1, 0, 1, NOW(), NOW());

INSERT INTO `role_action` (`role_id`, `action_id`, `status`, `created_time`, `updated_time`) VALUES
(1, 1, 1, NOW(), NOW()),
(1, 2, 1, NOW(), NOW()),
(1, 3, 1, NOW(), NOW()),
(1, 4, 1, NOW(), NOW()),
(1, 5, 1, NOW(), NOW()),
(1, 6, 1, NOW(), NOW()),
(1, 7, 1, NOW(), NOW()),
(1, 8, 1, NOW(), NOW()),
(1, 9, 1, NOW(), NOW()),
(1, 10, 1, NOW(), NOW());

INSERT INTO `staff_role` (`staff_id`, `role_id`, `app_id`, `status`, `created_time`, `updated_time`) VALUES
(1, 1, 1, 1, NOW(), NOW());

-- Mark historical migrations as applied so removed ICP/API/ISP/infosec migrations
-- are not re-run on a database initialized from this SQL.
INSERT INTO `migration` (`version`, `apply_time`) VALUES
('m000000_000000_base', 0),
('m260522_000300_create_rbac_tables', UNIX_TIMESTAMP()),
('m260526_000400_add_staff_app_ids', UNIX_TIMESTAMP()),
('m260527_000500_create_staff_oauth_bind', UNIX_TIMESTAMP()),
('m260529_000600_create_app_log_tables', UNIX_TIMESTAMP()),
('m260529_000700_create_infosec_dns_table', UNIX_TIMESTAMP()),
('m260529_000800_seed_infosec_dns_rbac_actions', UNIX_TIMESTAMP()),
('m260604_000900_create_isp_merchant_table', UNIX_TIMESTAMP()),
('m260605_000100_seed_infosec_dns_plugin_rbac_actions', UNIX_TIMESTAMP()),
('m260606_000200_seed_infosec_dns_screenshot_rbac_action', UNIX_TIMESTAMP());

SET FOREIGN_KEY_CHECKS = 1;
