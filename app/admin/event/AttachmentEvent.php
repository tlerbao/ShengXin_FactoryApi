<?php

declare(strict_types=1);

namespace app\admin\event;

/**
 * 附件事件类
 * 
 * 当文件上传成功后触发此事件，用于记录上传文件信息
 */
class AttachmentEvent
{
    /**
     * 上传信息
     *
     * @var array
     */
    protected array $data;

    /**
     * 构造函数
     *
     * @param array $data 上传信息
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * 获取上传信息
     *
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }
}
