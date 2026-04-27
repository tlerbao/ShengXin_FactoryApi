<?php

namespace app\admin\controller\sms;

use app\admin\controller\AdminController;
use app\common\model\SmsTemplateGateway;
use app\common\model\SmsTemplate;
use app\common\model\SmsProvider;
use app\common\enums\StatusEnum;

class TemplateGateway extends AdminController
{
    public function initialize()
    {
        parent::initialize();
    }

    /**
     * 创建网关配置
     */
    public function save()
    {
        $data = $this->request->param();
        
        // 验证必需字段
        if (empty($data['template_id']) || empty($data['provider_id'])) {
            return $this->error('模板ID和服务商ID不能为空');
        }

        // 验证模板是否存在
        $template = SmsTemplate::find($data['template_id']);
        if (!$template) {
            return $this->error('模板不存在');
        }

        // 验证服务商是否存在
        $provider = SmsProvider::find($data['provider_id']);
        if (!$provider) {
            return $this->error('服务商不存在');
        }

        // 检查是否已存在相同的配置
        $exists = SmsTemplateGateway::where('template_id', $data['template_id'])
            ->where('provider_id', $data['provider_id'])
            ->find();
        
        if ($exists) {
            return $this->error('该模板已配置此服务商，请勿重复添加');
        }

        try {
            // 设置默认值
            $data['status'] = $data['status'] ?? 1; // StatusEnum::ENABLE
            $data['sort_order'] = $data['sort_order'] ?? 100;
            $data['created_at'] = time();
            $data['updated_at'] = time();

            $gateway = SmsTemplateGateway::create($data);

            return $this->success([
                'id' => $gateway->id,
                'message' => '网关配置创建成功'
            ]);
        } catch (\Exception $e) {
            return $this->error('创建失败：' . $e->getMessage());
        }
    }

    /**
     * 更新网关配置
     */
    public function update($id)
    {
        $gateway = SmsTemplateGateway::find($id);
        if (!$gateway) {
            return $this->error('网关配置不存在');
        }

        $data = $this->request->param();
        $data['updated_at'] = time();

        try {
            $gateway->save($data);
            return $this->success('更新成功');
        } catch (\Exception $e) {
            return $this->error('更新失败：' . $e->getMessage());
        }
    }

    /**
     * 删除网关配置
     */
    public function delete($id)
    {
        $gateway = SmsTemplateGateway::find($id);
        if (!$gateway) {
            return $this->error('网关配置不存在');
        }

        try {
            $gateway->delete();
            return $this->success('删除成功');
        } catch (\Exception $e) {
            return $this->error('删除失败：' . $e->getMessage());
        }
    }

    /**
     * 批量删除网关配置
     */
    public function deletes()
    {
        $ids = $this->request->param('ids', []);
        
        if (empty($ids) || !is_array($ids)) {
            return $this->error('请选择要删除的项目');
        }

        try {
            SmsTemplateGateway::destroy($ids);
            return $this->success('批量删除成功');
        } catch (\Exception $e) {
            return $this->error('批量删除失败：' . $e->getMessage());
        }
    }

    /**
     * 更新排序
     */
    public function sort()
    {
        $data = $this->request->param('data', []);
        
        if (empty($data) || !is_array($data)) {
            return $this->error('排序数据不能为空');
        }

        try {
            foreach ($data as $item) {
                if (!isset($item['id']) || !isset($item['sort_order'])) {
                    continue;
                }
                
                SmsTemplateGateway::where('id', $item['id'])
                    ->update(['sort_order' => $item['sort_order'], 'updated_at' => time()]);
            }
            
            return $this->success('排序更新成功');
        } catch (\Exception $e) {
            return $this->error('排序更新失败：' . $e->getMessage());
        }
    }
}