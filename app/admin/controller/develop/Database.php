<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use think\facade\Db;
use think\Response;
use think\Paginator;

/**
 * 数据字典控制器
 * 提供数据库管理功能：查看表结构、优化表等
 */
class Database extends AdminController
{
    /**
     * 初始化
     */
    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * 获取数据库信息概览
     */
    public function info(): Response
    {
        try {
            $database = config('database.connections.mysql.database');
            $tables = Db::query('SHOW TABLE STATUS');

            $totalSize = 0;
            $tableCount = count($tables);

            foreach ($tables as $table) {
                $totalSize += $table['Data_length'] + $table['Index_length'];
            }

            $data = [
                'database_name' => $database,
                'table_count' => $tableCount,
                'total_size' => $this->formatBytes($totalSize),
                'tables' => $tables
            ];

            return $this->success($data, '获取数据库信息成功');
        } catch (\Exception $e) {
            return $this->error('获取数据库信息失败：' . $e->getMessage());
        }
    }

    /**
     * 获取所有数据表列表
     */
    public function tables(): Response
    {
        try {
            $page = $this->request->param('page', 1);
            $limit = $this->request->param('limit', 20);
            $search = $this->request->param('search', '');

            // 构建查询
            $query = "SHOW TABLE STATUS";
            if ($search) {
                $query .= " WHERE Name LIKE '%{$search}%'";
            }

            $tables = Db::query($query);
            $total = count($tables);

            // 分页处理
            $paginatedTables = array_slice($tables, ($page - 1) * $limit, $limit);

            // 格式化数据
            foreach ($paginatedTables as &$table) {
                $table['size'] = $this->formatBytes($table['Data_length'] + $table['Index_length']);
                $table['data_size'] = $this->formatBytes($table['Data_length']);
                $table['index_size'] = $this->formatBytes($table['Index_length']);
                $table['avg_row_length'] = $this->formatBytes($table['Avg_row_length']);
            }

            // 使用 Paginator::make 创建分页器
            $paginator = Paginator::make($paginatedTables, $limit, $page, $total, false, []);

            return $this->paginate($paginator);
        } catch (\Exception $e) {
            return $this->error('获取数据表列表失败：' . $e->getMessage());
        }
    }

    /**
     * 获取指定表的结构信息
     */
    public function structure(string $table): Response
    {
        try {
            if (empty($table)) {
                return $this->error('表名不能为空');
            }

            // 获取表结构
            $columns = Db::query("SHOW FULL COLUMNS FROM `{$table}`");

            // 获取表索引
            $indexes = Db::query("SHOW INDEX FROM `{$table}`");

            // 获取表创建语句
            $createTable = Db::query("SHOW CREATE TABLE `{$table}`");

            // 获取表状态信息
            $tableStatus = Db::query("SHOW TABLE STATUS LIKE '{$table}'");

            $data = [
                'table_name' => $table,
                'columns' => $columns,
                'indexes' => $indexes,
                'create_table' => $createTable[0]['Create Table'] ?? '',
                'status' => $tableStatus[0] ?? []
            ];

            return $this->success($data, '获取表结构成功');
        } catch (\Exception $e) {
            return $this->error('获取表结构失败：' . $e->getMessage());
        }
    }

    /**
     * 获取指定表的数据预览
     */
    public function preview(string $table): Response
    {
        try {
            if (empty($table)) {
                return $this->error('表名不能为空');
            }

            $page = $this->request->param('page', 1);
            $limit = $this->request->param('limit', 10);

            // 获取总记录数
            $total = Db::table($table)->count();

            // 获取数据
            $data = Db::table($table)
                ->limit(($page - 1) * $limit, $limit)
                ->select()
                ->toArray();

            // 使用 Paginator::make 创建分页器
            $paginator = Paginator::make($data, $limit, $page, $total, false, []);

            return $this->paginate($paginator);
        } catch (\Exception $e) {
            return $this->error('获取表数据预览失败：' . $e->getMessage());
        }
    }

    /**
     * 优化数据表
     */
    public function optimize(): Response
    {
        try {
            $tables = $this->request->param('tables', []);

            if (empty($tables)) {
                return $this->error('请选择要优化的表');
            }

            $results = [];
            foreach ($tables as $table) {
                try {
                    Db::execute("OPTIMIZE TABLE `{$table}`");
                    $results[] = [
                        'table' => $table,
                        'status' => 'success',
                        'message' => '优化成功'
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'table' => $table,
                        'status' => 'error',
                        'message' => $e->getMessage()
                    ];
                }
            }

            return $this->success($results, '表优化操作完成');
        } catch (\Exception $e) {
            return $this->error('表优化失败：' . $e->getMessage());
        }
    }

    /**
     * 修复数据表
     */
    public function repair(): Response
    {
        try {
            $tables = $this->request->param('tables', []);

            if (empty($tables)) {
                return $this->error('请选择要修复的表');
            }

            $results = [];
            foreach ($tables as $table) {
                try {
                    Db::execute("REPAIR TABLE `{$table}`");
                    $results[] = [
                        'table' => $table,
                        'status' => 'success',
                        'message' => '修复成功'
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'table' => $table,
                        'status' => 'error',
                        'message' => $e->getMessage()
                    ];
                }
            }

            return $this->success($results, '表修复操作完成');
        } catch (\Exception $e) {
            return $this->error('表修复失败：' . $e->getMessage());
        }
    }

    /**
     * 格式化字节大小
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes, 1024));

        return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
    }
}
