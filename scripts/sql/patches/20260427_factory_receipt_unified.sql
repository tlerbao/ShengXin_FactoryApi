USE shengxin_factory;

-- ============================================================
-- 工厂收款模块统一上线补丁
-- 覆盖内容：
-- 1. 收款主表 ta_factory_receipt
-- 2. 收款审批日志表 ta_factory_receipt_approval_log
-- 3. 收款管理菜单与 action 权限
-- 说明：
-- - 线上尚未包含本次新开发的收款表，因此表结构一次性建齐。
-- - 本脚本不处理角色授权；角色权限由人工在后台或数据库中配置。
-- - 本脚本不包含已废弃的收款配置与撤回 action。
-- ============================================================

-- 1. 收款主表
CREATE TABLE IF NOT EXISTS `ta_factory_receipt` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '主键',
  `receipt_no` varchar(32) NOT NULL DEFAULT '' COMMENT '收款单号',
  `dealer_id` int NOT NULL DEFAULT 0 COMMENT '经销商ID',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '收款金额',
  `receipt_date` date NOT NULL COMMENT '收款日期',
  `payment_method` varchar(32) NOT NULL DEFAULT '' COMMENT '收款方式:cash,wechat,alipay,bank_transfer,other',
  `transaction_no` varchar(100) NOT NULL DEFAULT '' COMMENT '流水号/凭证号',
  `voucher_images` json DEFAULT NULL COMMENT '收款凭证图片',
  `status` varchar(20) NOT NULL DEFAULT 'draft' COMMENT '状态:draft草稿,pending待确认,confirmed已确认',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
  `confirmed_by` int NOT NULL DEFAULT 0 COMMENT '确认人ID',
  `confirmed_at` int NOT NULL DEFAULT 0 COMMENT '确认时间',
  `confirm_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '确认备注',
  `approval_round` int NOT NULL DEFAULT 0 COMMENT '审批轮次',
  `submitted_by` int NOT NULL DEFAULT 0 COMMENT '提交人ID',
  `submitted_at` int NOT NULL DEFAULT 0 COMMENT '提交时间',
  `creator_id` int NOT NULL DEFAULT 0 COMMENT '创建人ID',
  `created_at` int NOT NULL DEFAULT 0 COMMENT '创建时间',
  `updated_at` int NOT NULL DEFAULT 0 COMMENT '更新时间',
  `deleted_at` int NOT NULL DEFAULT 0 COMMENT '软删除字段',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_receipt_no` (`receipt_no`),
  KEY `idx_dealer_status` (`dealer_id`, `status`),
  KEY `idx_receipt_date` (`receipt_date`),
  KEY `idx_status` (`status`),
  KEY `idx_confirmed_by` (`confirmed_by`),
  KEY `idx_submitted_by` (`submitted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='工厂经销商收款记录表';

-- 2. 审批日志表
CREATE TABLE IF NOT EXISTS `ta_factory_receipt_approval_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `receipt_id` int NOT NULL DEFAULT 0 COMMENT '收款记录ID',
  `approval_round` int NOT NULL DEFAULT 0 COMMENT '审批轮次',
  `action` varchar(20) NOT NULL DEFAULT '' COMMENT '动作:submit提交,confirm确认,reject退回',
  `from_status` varchar(20) NOT NULL DEFAULT '' COMMENT '原状态',
  `to_status` varchar(20) NOT NULL DEFAULT '' COMMENT '目标状态',
  `operator_id` int NOT NULL DEFAULT 0 COMMENT '操作人ID',
  `operator_name` varchar(100) NOT NULL DEFAULT '' COMMENT '操作人名称快照',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注/原因',
  `receipt_snapshot` json DEFAULT NULL COMMENT '收款内容快照',
  `created_at` int NOT NULL DEFAULT 0 COMMENT '创建时间',
  `updated_at` int NOT NULL DEFAULT 0 COMMENT '更新时间',
  `deleted_at` int NOT NULL DEFAULT 0 COMMENT '软删除字段',
  PRIMARY KEY (`id`),
  KEY `idx_receipt_time` (`receipt_id`, `created_at`, `id`),
  KEY `idx_receipt_round` (`receipt_id`, `approval_round`),
  KEY `idx_action` (`action`),
  KEY `idx_operator` (`operator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='工厂收款审批操作日志表';

-- 3. 收款管理菜单与 action 权限
SET @factory_menu_id := (SELECT `id` FROM `ta_permission` WHERE `path` = '/factory' AND `deleted_at` = 0 LIMIT 1);

INSERT INTO `ta_permission` (`title`, `meta`, `type`, `parent_id`, `level`, `path`, `active_path`, `module`, `auth_code`, `component`, `status`, `link_src`, `sort`, `creator_id`, `created_at`, `updated_at`, `deleted_at`)
SELECT '收款管理', JSON_OBJECT('icon', 'lucide:receipt-text', 'title', '收款管理'), 'menu', @factory_menu_id, '', '/factory/receipt', NULL, 'factory', 'Receipt@index', '/factory/receipt/list', 1, '', 40, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0
WHERE @factory_menu_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `ta_permission` WHERE `path` = '/factory/receipt' AND `deleted_at` = 0);

SET @receipt_menu_id := (SELECT `id` FROM `ta_permission` WHERE `path` = '/factory/receipt' AND `deleted_at` = 0 LIMIT 1);

INSERT INTO `ta_permission` (`title`, `meta`, `type`, `parent_id`, `level`, `path`, `active_path`, `module`, `auth_code`, `component`, `status`, `link_src`, `sort`, `creator_id`, `created_at`, `updated_at`, `deleted_at`)
SELECT action_title, JSON_OBJECT('title', action_title), 'action', @receipt_menu_id, '', '', NULL, 'factory', auth_code, '', 1, '', action_sort, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0
FROM (
  SELECT '列表' AS action_title, 'Receipt@index' AS auth_code, 10 AS action_sort
  UNION ALL SELECT '新增', 'Receipt@save', 20
  UNION ALL SELECT '读取', 'Receipt@read', 30
  UNION ALL SELECT '编辑', 'Receipt@update', 40
  UNION ALL SELECT '删除', 'Receipt@delete', 50
  UNION ALL SELECT '批量删除', 'Receipt@deletes', 60
  UNION ALL SELECT '提交', 'Receipt@submit', 65
  UNION ALL SELECT '确认', 'Receipt@confirm', 70
  UNION ALL SELECT '退回', 'Receipt@reject', 75
  UNION ALL SELECT '审批记录', 'Receipt@approvalLogs', 80
) AS actions
WHERE @receipt_menu_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `ta_permission` p
    WHERE p.parent_id = @receipt_menu_id AND p.auth_code = actions.auth_code AND p.deleted_at = 0
  );
