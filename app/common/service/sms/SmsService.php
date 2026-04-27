<?php

namespace app\common\service\sms;

use Overtrue\EasySms\EasySms;
use Overtrue\EasySms\Exceptions\NoGatewayAvailableException;
use app\common\model\SmsProvider;
use app\common\model\SmsTemplateGateway;
use app\common\model\SmsLog;
use app\admin\entity\sms\SmsTemplate as SmsTemplateEntity;
use app\common\enums\StatusEnum;

class SmsService
{
    protected EasySms $easySms;
    protected array $config;
    protected SmsTemplateEntity $templateEntity;

    public function __construct()
    {
        $this->config = $this->getConfig();
        $this->easySms = new EasySms($this->config);
        $this->templateEntity = new SmsTemplateEntity();
    }

    /**
     * 发送短信
     * @param string $mobile 手机号
     * @param string $templateCode 模板编号
     * @param array $variables 模板变量
     * @param array $options 额外选项
     * @return bool
     */
    public function send(string $mobile, string $templateCode, array $variables = [], array $options = []): bool
    {
        // 获取模板信息 - 使用模型查询
        $template = $this->templateEntity->where('code', $templateCode)
            ->where('status', StatusEnum::ENABLE->value())
            ->find();

        if (!$template) {
            throw new \Exception("短信模板 {$templateCode} 不存在或已禁用");
        }

        // 获取模板支持的网关配置（按优先级排序）
        $gatewayConfigs = $template->getSupportedGateways();
        if (empty($gatewayConfigs)) {
            throw new \Exception("模板 {$templateCode} 没有配置网关信息");
        }

        // 验证必需的模板变量
        $this->validateTemplateVariables($template, $variables);

        // 准备日志数据
        $logData = $this->prepareLogData($template, $mobile, $variables, $options);
        $gatewayErrors = [];

        // 按优先级逐个尝试网关
        foreach ($gatewayConfigs as $gatewayConfig) {
            try {
                $result = $this->sendWithTemplateGateway($mobile, $gatewayConfig, $variables, $options);

                // 发送成功，记录日志并返回
                $this->recordSuccessLog($logData, $gatewayConfig, $result);
                return true;
            } catch (\Exception $e) {
                // 记录网关错误，继续尝试下一个
                $gatewayErrors[$gatewayConfig->provider->driver] = $this->formatGatewayError($e, $gatewayConfig);
                continue;
            }
        }

        // 所有网关都失败了，记录失败日志
        $this->recordFailureLog($logData, is_array($gatewayConfigs) ? $gatewayConfigs : $gatewayConfigs->toArray(), $gatewayErrors);

        throw new \Exception("短信发送失败：所有可用网关都不可用，请查看短信日志");
    }

    /**
     * 验证模板变量
     */
    protected function validateTemplateVariables($template, array $variables): void
    {
        // 获取模板需要的变量
        $requiredVariables = $template->extractVariables();

        if (empty($requiredVariables)) {
            return; // 没有变量需求，跳过验证
        }

        $missingVariables = [];
        foreach ($requiredVariables as $variable) {
            if (!isset($variables[$variable]) || $variables[$variable] === '' || $variables[$variable] === null) {
                $missingVariables[] = $variable;
            }
        }

        if (!empty($missingVariables)) {
            throw new \Exception("模板变量缺失：" . implode(', ', $missingVariables));
        }
    }

    /**
     * 准备日志数据
     */
    protected function prepareLogData($template, string $mobile, array $variables, array $options): array
    {
        return [
            'template_id' => $template->id,
            'mobile' => $mobile,
            'content' => $this->renderTemplate($template->content, $variables),
            'variables' => $variables,
            'status' => SmsLog::STATUS_SENDING,
            'sent_at' => time(),
            'ip' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'business_type' => $options['business_type'] ?? '',
            'business_id' => $options['business_id'] ?? 0,
            'creator_id' => $options['creator_id'] ?? 0,
        ];
    }

    /**
     * 使用模板网关配置发送短信
     */
    protected function sendWithTemplateGateway(string $mobile, SmsTemplateGateway $gatewayConfig, array $variables, array $options): array
    {
        $gateway = $gatewayConfig->provider->driver;

        // 构建消息
        $message = [];

        if ($gatewayConfig->send_type === 'template') {
            // 模板型网关（阿里云、腾讯云等）
            $message['template'] = $gatewayConfig->gateway_template_id;
            $message['data'] = $variables;
        } elseif ($gatewayConfig->send_type === 'content') {
            // 内容型网关（云片等）
            $message['content'] = $gatewayConfig->getProcessedContent($variables);
        } else {
            // 回退到模板内容,防御性编程，实际没什么卵用
            $message['content'] = $this->renderTemplate($gatewayConfig->template->content, $variables);
        }

        // 添加签名
        if (!empty($gatewayConfig->sign_name)) {
            $message['sign_name'] = $gatewayConfig->sign_name;
        }
        if (!empty($options['sign_name'])) {
            $message['sign_name'] = $options['sign_name'];
        }

        // 添加其他配置
        $additionalConfig = $gatewayConfig->getGatewayConfig();
        if (!empty($additionalConfig) && is_array($additionalConfig)) {
            $message = array_merge($message, $additionalConfig);
        }

        return $this->easySms->send($mobile, $message, [$gateway]);
    }

    /**
     * 记录成功日志
     */
    protected function recordSuccessLog(array $logData, SmsTemplateGateway $gatewayConfig, array $result): void
    {
        $logData['status'] = SmsLog::STATUS_SUCCESS;
        $logData['result'] = $result;
        $logData['cost'] = $this->calculateCost($result);
        $logData['gateway'] = $gatewayConfig->provider->driver;
        $logData['provider_id'] = $gatewayConfig->provider_id;

        $this->recordLog($logData);
    }

    /**
     * 记录失败日志
     */
    protected function recordFailureLog(array $logData, array $gatewayConfigs, array $gatewayErrors): void
    {
        $gateways = array_map(function ($config) {
            // 处理数组格式的配置数据
            if (is_array($config)) {
                return $config['provider']['driver'] ?? 'unknown';
            }
            // 处理模型对象
            return $config->provider->driver ?? 'unknown';
        }, $gatewayConfigs);

        $logData['status'] = SmsLog::STATUS_FAILED;
        $logData['error_msg'] = '所有网关都不可用';
        $logData['gateway_errors'] = $gatewayErrors;
        $logData['gateway'] = implode(',', $gateways);

        $this->recordLog($logData);
    }

    /**
     * 格式化网关错误信息
     */
    protected function formatGatewayError(\Exception $e, SmsTemplateGateway $gatewayConfig): array
    {
        $gateway = $gatewayConfig->provider->driver;

        // 如果是 NoGatewayAvailableException，尝试提取真实错误
        if ($e instanceof NoGatewayAvailableException) {
            $exceptions = $e->getExceptions();
            if (isset($exceptions[$gateway])) {
                $realException = $exceptions[$gateway];
                return [
                    'error' => $realException->getMessage(),
                    'code' => $realException->getCode(),
                    'gateway' => $gateway,
                    'template_id' => $gatewayConfig->gateway_template_id,
                    'provider_id' => $gatewayConfig->provider_id,
                ];
            }
        }

        return [
            'error' => $e->getMessage(),
            'code' => $e->getCode(),
            'gateway' => $gateway,
            'template_id' => $gatewayConfig->gateway_template_id,
            'provider_id' => $gatewayConfig->provider_id,
        ];
    }

    /**
     * 批量发送短信
     * @param array $mobiles 手机号数组
     * @param string $templateCode 模板编号
     * @param array $variables 模板变量
     * @param array $options 额外选项
     * @return array
     */
    public function batchSend(array $mobiles, string $templateCode, array $variables = [], array $options = []): array
    {
        $results = [];
        $successCount = 0;
        $failCount = 0;

        foreach ($mobiles as $mobile) {
            try {
                $success = $this->send($mobile, $templateCode, $variables, $options);
                $results[] = [
                    'mobile' => $mobile,
                    'success' => $success,
                    'message' => '发送成功'
                ];
                if ($success) $successCount++;
            } catch (\Exception $e) {
                $results[] = [
                    'mobile' => $mobile,
                    'success' => false,
                    'message' => $e->getMessage()
                ];
                $failCount++;
            }
        }

        return [
            'total' => count($mobiles),
            'success_count' => $successCount,
            'fail_count' => $failCount,
            'results' => $results
        ];
    }

    /**
     * 发送验证码
     * @param string $mobile 手机号
     * @param string $code 验证码
     * @param array $options 额外选项
     * @return bool
     */
    public function sendVerifyCode(string $mobile, string $code, array $options = []): bool
    {
        return $this->send($mobile, 'verify_code', ['code' => $code], $options);
    }

    /**
     * 发送原始短信（不使用模板，不记录日志）
     * @param string $mobile 手机号
     * @param string $content 短信内容
     * @param array $options [gateway, sign_name, template_id, data]
     * @return bool
     */
    public function sendRaw(string $mobile, string $content, array $options = []): bool
    {
        // 构建消息
        $message = [];

        if (!empty($options['template_id'])) {
            // 使用模板方式
            $message['template'] = $options['template_id'];
            $message['data'] = $options['data'] ?? [];
        } else {
            // 使用内容方式
            $message['content'] = $content;
        }

        // 添加签名
        if (!empty($options['sign_name'])) {
            $message['sign_name'] = $options['sign_name'];
        }

        // 确定使用的网关
        $gateways = [];
        if (!empty($options['gateway'])) {
            $gateways = is_array($options['gateway']) ? $options['gateway'] : [$options['gateway']];
        } else {
            $gateways = $this->config['default']['gateways'] ?? [];
        }

        if (empty($gateways)) {
            throw new \Exception('没有可用的短信网关');
        }

        // 发送短信
        $this->easySms->send($mobile, $message, $gateways);

        return true;
    }

    /**
     * 获取 easy-sms 配置
     */
    protected function getConfig(): array
    {
        $providers = SmsProvider::where('status', 1)->order('is_default DESC')->select();

        if ($providers->isEmpty()) {
            throw new \Exception('没有可用的短信服务商');
        }

        $config = [
            'timeout' => 5.0,
            'default' => [
                'strategy' => \Overtrue\EasySms\Strategies\OrderStrategy::class,
                'gateways' => [],
            ],
            'gateways' => [],
        ];

        foreach ($providers as $provider) {
            $gatewayConfig = $provider->config;
            $config['gateways'][$provider->driver] = $gatewayConfig;
            $config['default']['gateways'][] = $provider->driver;
        }


        return $config;
    }

    /**
     * 计算发送费用
     */
    protected function calculateCost(array $result): float
    {
        // 这里可以根据不同服务商的返回结果计算费用
        // 暂时返回固定费用，实际项目中需要根据服务商API调整
        return 0.05; // 5分钱
    }

    /**
     * 记录发送日志
     */
    protected function recordLog(array $data): int
    {
        return SmsLog::create($data)->id;
    }


    /**
     * 重新加载配置
     */
    public function reloadConfig(): void
    {
        $this->config = $this->getConfig();
        $this->easySms = new EasySms($this->config);
    }

    /**
     * 获取服务商余额
     */
    public function getProviderBalance(int $providerId): array
    {
        try {
            $provider = SmsProvider::find($providerId);
            if (!$provider) {
                throw new \Exception('服务商不存在');
            }

            // 这里需要根据不同服务商的API实现余额查询
            // 暂时返回模拟数据
            return [
                'provider_id' => $providerId,
                'provider_name' => $provider->name,
                'balance' => 1000.00,
                'currency' => 'CNY'
            ];
        } catch (\Exception $e) {
            return [
                'provider_id' => $providerId,
                'error' => $e->getMessage()
            ];
        }
    }


    /**
     * 隐藏配置中的敏感信息
     */
    protected function maskSensitiveConfig(array $config): array
    {
        $maskedConfig = $config;
        $sensitiveKeys = ['access_key', 'secret_key', 'app_key', 'app_secret', 'password', 'token'];

        if (isset($maskedConfig['gateways'])) {
            foreach ($maskedConfig['gateways'] as $gateway => $gatewayConfig) {
                foreach ($sensitiveKeys as $key) {
                    if (isset($gatewayConfig[$key])) {
                        $value = $gatewayConfig[$key];
                        if (strlen($value) > 8) {
                            $maskedConfig['gateways'][$gateway][$key] = substr($value, 0, 4) . '****' . substr($value, -4);
                        } else {
                            $maskedConfig['gateways'][$gateway][$key] = '****';
                        }
                    }
                }
            }
        }

        return $maskedConfig;
    }

    /**
     * 渲染模板内容（统一方法）
     * @param string $content 模板内容
     * @param array $variables 变量数组
     * @return string
     */
    public function renderTemplate(string $content, array $variables = []): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{' . $key . '}', (string)$value, $content);
        }
        return $content;
    }

    /**
     * 根据网关名称获取提供商ID
     * @param string $gateway 网关名称
     * @return int
     */
    protected function getProviderIdByGateway(string $gateway): int
    {
        $provider = SmsProvider::where('driver', $gateway)
            ->where('status', 1)
            ->find();

        return $provider ? $provider->id : 0;
    }
}
