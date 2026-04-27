<?php

use app\admin\controller\{
    Index,
    Auth,
};
use app\admin\controller\permission\{
    Brand,
    Department,
    Job,
    Role,
    User,
    Permission,
};
use app\admin\controller\system\{
    DictType,
    DictData,
    District,
    LogOperate,
    LogLogin,
    Attachment,
    Config,
    EnumGenerator,
};
use app\admin\controller\approval\{
    Template as ApprovalTemplate,
    Step as ApprovalStep,
    Instance as ApprovalInstance,
    Record as ApprovalRecord,
    Condition as ApprovalCondition,
};
use app\admin\controller\develop\{
    Database,
    Cron,
    CronLog,
    OnlineUser,
    GeneratorTable,
    GeneratorRelation,
    CodeGenerator,
    TableDesigner,
};
use app\admin\controller\sms\{
    Provider,
    Template,
    TemplateGateway,
    Log,
    Send,
};
use app\admin\controller\factory\{
    Dealer,
    Order as FactoryOrder,
    Notice,
    Receipt,
};
use app\admin\controller\crm\{
    Community,
    Customer,
    Contact,
    TagGroup,
    Tag,
    CustomerActivity,
    Receivable,
    StoreVisit,
    Order,
    ServiceOrder,
    Introduce,
    IntroduceCompany,
};
use app\admin\controller\product\{
    ProductCategory,
    Product,
    ProductSpec,
    ProductSpecValue,
    ProductSku,
};
use app\admin\controller\content\{
    HelpCategory,
    Help,
};
use app\admin\controller\system\Upload;
use app\common\controller\Options;
use app\admin\middleware\AdminAuthMiddleware;
use app\admin\middleware\OperateLogMiddleware;
use app\admin\middleware\PermissionGateMiddleware;
use think\facade\Route;



Route::get('/', Index::class . '@index')
    ->middleware([AdminAuthMiddleware::class, OperateLogMiddleware::class]);

// 行政区划
Route::get('district/children', District::class . '@children');
Route::get('district/path/<id>', District::class . '@path');


Route::group('', function () {
    Route::get('user/info', User::class . '@info');
    Route::get('user/menu', User::class . '@getMenus');
    Route::get('user/codes', User::class . '@getCodes');
    Route::get('user/team-members', User::class . '@teamMembers');
    Route::get('options/<option>', Options::class . '@get');
    Route::get('dict-data/code/<code>', DictData::class . '@readByCode');
    Route::get('dict-data/all', DictData::class . '@all');
    // 公开公告列表（不需要权限控制）
    Route::get('notice/list', Notice::class . '@list');
})->middleware([AdminAuthMiddleware::class, OperateLogMiddleware::class]);

Route::group('', function () {
    // 品牌
    Route::post('brand/deletes', Brand::class . '@deletes');
    Route::resource('brand', Brand::class);
    // 经销商
    Route::post('factory/dealer/deletes', Dealer::class . '@deletes');
    Route::resource('factory/dealer', Dealer::class);
    // 工厂订单
    // 工厂订单配置
    Route::get('factory/order/config', FactoryOrder::class . '@config');
    // 编辑最新阶段记录
    Route::patch('factory/order/:id/stage/:stageLogId', FactoryOrder::class . '@updateStageLog');

    Route::post('factory/order/<id>/stage', FactoryOrder::class . '@stage');
    Route::get('factory/order/<id>/timeline', FactoryOrder::class . '@timeline');
    Route::resource('factory/order', FactoryOrder::class);
    // 工厂收款
    Route::post('factory/receipt/<id>/submit', Receipt::class . '@submit');
    Route::post('factory/receipt/<id>/confirm', Receipt::class . '@confirm');
    Route::post('factory/receipt/<id>/reject', Receipt::class . '@reject');
    Route::get('factory/receipt/<id>/approval-logs', Receipt::class . '@approvalLogs');
    Route::post('factory/receipt/deletes', Receipt::class . '@deletes');
    Route::resource('factory/receipt', Receipt::class);
    // 公告管理
    Route::post('factory/notice/<id>/top', Notice::class . '@top');
    Route::post('factory/notice/deletes', Notice::class . '@deletes');
    Route::resource('factory/notice', Notice::class);
    // 部门
    Route::get('department/org-tree', Department::class . '@orgTree');
    Route::post('department/sort', Department::class . '@sort');
    Route::resource('/department', Department::class);
    // 角色
    Route::resource('role', Role::class);
    // 权限
    Route::post('permission/actions', Permission::class . '@addDefaultActions');
    Route::post('permission/sort', Permission::class . '@sort');
    Route::resource('permission', Permission::class);
    // 岗位
    Route::post('job/deletes', Job::class . '@deletes');
    Route::resource('job', Job::class);
    // 用户
    // 测试
    Route::get('user/test', User::class . '@test');
    // 重置用户密码
    Route::put('user/<id>/reset-password', User::class . '@resetPassword');
    // 用户
    Route::resource('user', User::class);
    // 字典类型
    Route::post('dict-type/deletes', DictType::class . '@deletes');
    Route::resource('dict-type', DictType::class);
    // 字典数据
    Route::post('dict-data/deletes', DictData::class . '@deletes');
    Route::post('dict-data/sort', DictData::class . '@sort');
    Route::post('dict-data/refresh-cache', DictData::class . '@refreshCache');
    Route::post('dict-data/clear-cache', DictData::class . '@clearCache');
    Route::resource('dict-data', DictData::class);


    // 操作日志
    Route::post('log-operate/clean', LogOperate::class . '@clean');
    Route::get('log-operate/deletes', LogOperate::class . '@deletes');
    Route::resource('log-operate', LogOperate::class)->only(['index', 'read', 'delete']);

    // 登录日志
    Route::get('log-login/statistics', LogLogin::class . '@statistics');
    Route::get('log-login/user-history', LogLogin::class . '@userHistory');
    Route::get('log-login/failure-statistics', LogLogin::class . '@failureStatistics');
    Route::get('log-login/ip-statistics', LogLogin::class . '@ipStatistics');
    Route::get('log-login/check-abnormal', LogLogin::class . '@checkAbnormal');
    Route::post('log-login/batch-delete', LogLogin::class . '@batchDelete');
    Route::post('log-login/clean-expired', LogLogin::class . '@cleanExpired');
    Route::get('log-login/export', LogLogin::class . '@export');
    Route::resource('log-login', LogLogin::class)->only(['index', 'read', 'delete']);

    // 附件管理
    Route::post('attachment/deletes', Attachment::class . '@deletes');
    Route::resource('attachment', Attachment::class)->only(['index', 'read', 'delete']);

    // 配置管理
    Route::get('config/groups', Config::class . '@groups');
    Route::get('config/group', Config::class . '@group');
    Route::get('config/options', Config::class . '@options');
    Route::get('config/settings', Config::class . '@settings');
    Route::post('config/settings', Config::class . '@saveSettings');
    Route::get('config/instance', Config::class . '@instance');
    Route::get('config/value', Config::class . '@getValue');
    Route::post('config/refresh-cache', Config::class . '@refreshCache');
    Route::post('config/sort', Config::class . '@sort');
    Route::resource('config', Config::class);

    // 枚举生成器
    Route::post('enum-generator/generate', EnumGenerator::class . '@generateEnum');
    Route::post('enum-generator/generate-all', EnumGenerator::class . '@generateAllEnums');


    // 数据库管理
    Route::get('database/info', Database::class . '@info');
    Route::get('database/tables', Database::class . '@tables');
    Route::get('database/structure/<table>', Database::class . '@structure');
    Route::get('database/preview/<table>', Database::class . '@preview');
    Route::post('database/optimize', Database::class . '@optimize');
    Route::post('database/repair', Database::class . '@repair');

    // 定时任务管理
    Route::post('cron/<id>/execute', Cron::class . '@execute');
    Route::post('cron/execute-batch', Cron::class . '@executeBatch');
    Route::post('cron/<id>/reset-stats', Cron::class . '@resetStats');
    Route::post('cron/deletes', Cron::class . '@deletes');
    Route::resource('cron', Cron::class);

    // 定时任务日志管理
    Route::post('cron-log/clean', CronLog::class . '@clean');
    Route::get('cron-log/cron/<cron_id>', CronLog::class . '@getLogsByCron');
    Route::resource('cron-log', CronLog::class)->only(['index', 'read', 'delete']);

    // 在线用户管理
    Route::get('online-user/statistics', OnlineUser::class . '@statistics');
    Route::get('online-user/user-sessions', OnlineUser::class . '@userSessions');
    Route::post('online-user/force-logout', OnlineUser::class . '@forceLogout');
    Route::post('online-user/batch-force-logout', OnlineUser::class . '@batchForceLogout');
    Route::post('online-user/force-logout-user', OnlineUser::class . '@forceLogoutUser');
    Route::post('online-user/clean-expired', OnlineUser::class . '@cleanExpired');
    Route::resource('online-user', OnlineUser::class)->only(['index']);

    // 代码生成器管理
    Route::get('generator-table/get-tables', GeneratorTable::class . '@getTables');
    Route::post('generator-table/import-table', GeneratorTable::class . '@importTable');
    Route::get('generator-table/detail', GeneratorTable::class . '@detail');
    Route::post('generator-table/save-config', GeneratorTable::class . '@saveTableConfig');
    Route::resource('generator-table', GeneratorTable::class);

    // 生成器关联关系管理
    Route::get('generator-relation/table-relations', GeneratorRelation::class . '@getTableRelations');
    Route::post('generator-relation/save-relations', GeneratorRelation::class . '@saveRelations');
    Route::get('generator-relation/available-tables', GeneratorRelation::class . '@getAvailableTables');
    Route::get('generator-relation/table-columns', GeneratorRelation::class . '@getTableColumns');
    Route::post('generator-relation/preview-relation-code', GeneratorRelation::class . '@previewRelationCode');

    // 代码生成
    Route::get('code-generator/preview', CodeGenerator::class . '@preview');
    Route::get('code-generator/download', CodeGenerator::class . '@download');
    Route::post('code-generator/generate', CodeGenerator::class . '@generate');

    // 表设计器
    Route::get('table-designer/field-types', TableDesigner::class . '@getFieldTypes');
    Route::post('table-designer/validate', TableDesigner::class . '@validateTableDesign');
    Route::post('table-designer/preview-sql', TableDesigner::class . '@previewSQL');
    Route::post('table-designer/create-table', TableDesigner::class . '@createTable');

    // 短信管理 - 服务商管理
    Route::post('sms/provider/<id>/set-default', Provider::class . '@setDefault'); // 设置默认服务商
    Route::resource('sms/provider', Provider::class); // 资源路由

    // 短信管理 - 模板管理
    Route::get('sms/template/test', Template::class . '@test');
    Route::get('sms/template/<id>/gateway', Template::class . '@gateway'); // 获取模板网关配置
    Route::resource('sms/template', Template::class);

    // 短信管理 - 模板网关配置
    Route::post('sms/template-gateway/sort', TemplateGateway::class . '@sort');
    Route::resource('sms/template-gateway', TemplateGateway::class);


    // 短信管理 - 发送记录
    Route::post('sms/log/resend', Log::class . '@resend');
    Route::resource('sms/log', Log::class);

    // 短信管理 - 发送功能
    Route::post('sms/send/verify-code', Send::class . '@sendVerifyCode');
    Route::post('sms/send/batch', Send::class . '@batchSend');
    Route::post('sms/send', Send::class . '@send');
})->middleware([AdminAuthMiddleware::class, OperateLogMiddleware::class, PermissionGateMiddleware::class]);






Route::group('', function () {
    Route::post('/login', Auth::class . '@login');
    Route::post('/refresh-token', Auth::class . '@refreshToken');
    Route::post('/logout', Auth::class . '@logout');
    Route::post('/upload/image', Upload::class . '@image');
    Route::post('/upload/file', Upload::class . '@file');
    Route::post('/upload/cos-credentials', Upload::class . '@cosCredentials');
    Route::post('/upload/record-attachment', Upload::class . '@recordAttachment');
});
