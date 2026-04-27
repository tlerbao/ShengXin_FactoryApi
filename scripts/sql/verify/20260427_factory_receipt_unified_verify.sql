USE shengxin_factory;

SELECT TABLE_NAME, TABLE_COMMENT
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('ta_factory_receipt', 'ta_factory_receipt_approval_log');

SHOW COLUMNS FROM `ta_factory_receipt`;
SHOW COLUMNS FROM `ta_factory_receipt_approval_log`;

SELECT `id`, `title`, `type`, `parent_id`, `path`, `module`, `auth_code`, `component`, `status`, `sort`, `deleted_at`, `meta`
FROM `ta_permission`
WHERE `path` = '/factory/receipt'
   OR (`module` = 'factory' AND `auth_code` IN (
     'Receipt@index', 'Receipt@save', 'Receipt@read', 'Receipt@update',
     'Receipt@delete', 'Receipt@deletes', 'Receipt@submit', 'Receipt@confirm',
     'Receipt@reject', 'Receipt@approvalLogs'
   ))
ORDER BY `type`, `sort`, `id`;
