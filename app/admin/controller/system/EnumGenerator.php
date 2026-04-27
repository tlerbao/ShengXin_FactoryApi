<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\service\EnumGeneratorService;
use app\common\enums\SmsDriver;
use think\facade\View;
use think\Response;

/**
 * 枚举生成控制器
 */
class EnumGenerator extends AdminController
{
    protected EnumGeneratorService $enumService;

    public function initialize(): void
    {
        parent::initialize();
        $this->enumService = new EnumGeneratorService();
    }

    /**
     * 生成单个枚举
     */
    public function generateEnum(): Response
    {
        $dictCode = $this->request->param('dict_code');

        if (!$dictCode) {
            return $this->error('请指定字典类型代码');
        }

        try {
            $success = $this->enumService->generateEnum($dictCode);

            if ($success) {
                return $this->success('枚举生成成功');
            } else {
                return $this->error('枚举生成失败');
            }
        } catch (\Exception $e) {
            return $this->error('枚举生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 批量生成所有枚举
     */
    public function generateAllEnums(): Response
    {
        try {
            $results = $this->enumService->generateAllEnums();

            $successCount = 0;
            $failCount = 0;

            foreach ($results as $result) {
                if ($result['success']) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }

            $message = "生成完成: 成功 {$successCount} 个，失败 {$failCount} 个";

            return $this->success([
                'results' => $results,
                'success_count' => $successCount,
                'fail_count' => $failCount
            ], $message);
        } catch (\Exception $e) {
            return $this->error('批量生成失败: ' . $e->getMessage());
        }
    }
}
