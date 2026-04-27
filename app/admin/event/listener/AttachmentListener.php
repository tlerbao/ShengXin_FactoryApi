<?php

declare(strict_types=1);

namespace app\admin\event\listener;

use app\admin\event\AttachmentEvent;
use app\common\model\Attachment;
use think\facade\Db;
use think\facade\Log;

/**
 * 附件事件监听器
 */
class AttachmentListener
{
    /**
     * 处理附件事件
     *
     * @param AttachmentEvent $event 附件事件
     * @return void
     */
    public function handle(AttachmentEvent $event): void
    {
        try {
            // 获取上传信息
            $data = $event->getData();

            // 检查必要字段
            if (empty($data['path']) || empty($data['url'])) {
                Log::error('附件信息不完整，无法保存记录', $data);
                return;
            }

            // 准备要保存的数据
            $attachment = [
                'path' => $data['path'],
                'url' => $data['url'],
                'mime_type' => $data['mime'] ?? '',
                'file_ext' => $data['ext'] ?? '',
                'file_size' => $data['size'] ?? 0,
                'filename' => $data['filename'] ?? '',
                'driver' => $data['driver'] ?? 'local',
                'is_front' => $data['is_front'] ?? 0,
                'created_at' => time(),
                'updated_at' => time(),
            ];

            // 保存到数据库
            $attachment = Attachment::create($attachment);

            Log::info('附件记录已保存', [
                'id' => $attachment->id,
                'filename' => $attachment->filename
            ]);
        } catch (\Exception $e) {
            Log::error('保存附件记录失败', [
                'error' => $e->getMessage(),
                'data' => $event->getData()
            ]);
        }
    }
}
