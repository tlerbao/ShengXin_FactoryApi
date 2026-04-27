<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\common\generator\CodeGeneratorService;
use app\common\generator\exception\GeneratorException;
use think\Request;

class CodeGenerator extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();

        // 初始化代码生成器服务
        CodeGeneratorService::init([
            'template_dir' => app_path() . 'admin/templates/generator/',
        ]);
    }

    /**
     * 生成代码预览
     */
    public function preview(Request $request)
    {
        $tableId = $request->param('table_id');
        $types = $request->param('types/a', []); // 支持指定生成类型

        if (empty($tableId)) {
            return $this->error('参数错误：缺少表ID');
        }

        try {
            // 获取表信息
            $tableModel = new \app\common\model\GeneratorTable();
            $table = $tableModel->with(['columns', 'relations'])->find($tableId);

            if (!$table) {
                return $this->error('表信息不存在');
            }

            // 转换为数组格式
            $tableData = $table->toArray();

            // 使用新的架构生成代码预览
            $files = CodeGeneratorService::preview($tableData, $types);

            // 按类型分组返回结果
            $groupedFiles = [];
            foreach ($files as $file) {
                $groupedFiles[$file['type']] = $file;
            }

            return $this->success([
                'files' => $groupedFiles,
                'table' => $tableData,
            ]);
        } catch (GeneratorException $e) {
            return $this->error('代码生成失败：' . $e->getMessage());
        } catch (\Exception $e) {
            return $this->error('系统错误：' . $e->getMessage());
        }
    }

    /**
     * 生成代码到项目目录
     */
    public function generate(Request $request)
    {
        $tableId = $request->param('table_id');
        $types = $request->param('types/a', []); // 支持指定生成类型
        $outputDir = $request->param('output_dir', ''); // 支持自定义输出目录
        $backup = $request->param('backup', true); // 是否备份现有文件

        if (empty($tableId)) {
            return $this->error('参数错误：缺少表ID');
        }

        try {
            // 获取表信息
            $tableModel = new \app\common\model\GeneratorTable();
            $table = $tableModel->with(['columns', 'relations'])->find($tableId);

            if (!$table) {
                return $this->error('表信息不存在');
            }

            // 转换为数组格式
            $tableData = $table->toArray();

            // 使用新的架构生成代码
            $result = CodeGeneratorService::generate($tableData, $outputDir, $types, $backup);

            return $this->success([
                'files' => $result['files'],
                'total' => $result['total'],
                'successful' => $result['successful'],
                'failed' => $result['failed'],
                'message' => "代码生成完成，共生成 {$result['successful']} 个文件"
            ]);
        } catch (GeneratorException $e) {
            return $this->error('代码生成失败：' . $e->getMessage());
        } catch (\Exception $e) {
            return $this->error('系统错误：' . $e->getMessage());
        }
    }

    /**
     * 下载生成的代码
     */
    public function download(Request $request)
    {
        $tableId = $request->param('table_id');
        $types = $request->param('types/a', []); // 支持指定生成类型

        if (empty($tableId)) {
            return $this->error('参数错误：缺少表ID');
        }

        try {
            // 获取表信息
            $tableModel = new \app\common\model\GeneratorTable();
            $table = $tableModel->with(['columns', 'relations'])->find($tableId);

            if (!$table) {
                return $this->error('表信息不存在');
            }

            // 转换为数组格式
            $tableData = $table->toArray();

            // 使用新的架构生成下载文件
            $result = CodeGeneratorService::download($tableData, $types);

            return $this->success([
                'download_url' => $result['download_url'],
                'files_count' => $result['files_count'],
                'message' => "代码包生成完成，共包含 {$result['files_count']} 个文件"
            ]);
        } catch (GeneratorException $e) {
            return $this->error('下载失败：' . $e->getMessage());
        } catch (\Exception $e) {
            return $this->error('系统错误：' . $e->getMessage());
        }
    }

    /**
     * 获取支持的生成器类型
     */
    public function getSupportedTypes(Request $request)
    {
        try {
            $types = CodeGeneratorService::getSupportedTypes();

            return $this->success([
                'types' => $types,
                'message' => '获取生成器类型成功'
            ]);
        } catch (\Exception $e) {
            return $this->error('获取生成器类型失败：' . $e->getMessage());
        }
    }

    /**
     * 获取启用的生成器类型
     */
    public function getEnabledTypes(Request $request)
    {
        try {
            $types = CodeGeneratorService::getEnabledTypes();

            return $this->success([
                'types' => $types,
                'message' => '获取启用的生成器类型成功'
            ]);
        } catch (\Exception $e) {
            return $this->error('获取启用的生成器类型失败：' . $e->getMessage());
        }
    }
}
