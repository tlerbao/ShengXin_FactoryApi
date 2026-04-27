<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;

class LogLogin extends AndyEntity
{
    /**
     * 获取登录日志统计数据
     */
    public function getStatistics(array $params = []): array
    {
        $query = $this->buildQuery($params);

        $total = $query->count();
        $successCount = $query->where('status', 1)->count();
        $failureCount = $query->where('status', 0)->count();

        // 按日期统计
        $dailyStats = $query->field('DATE(FROM_UNIXTIME(login_time)) as date, COUNT(*) as count')
            ->group('date')
            ->order('date desc')
            ->limit(30)
            ->select()
            ->toArray();

        // 按小时统计（今日）
        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $todayEnd = strtotime(date('Y-m-d 23:59:59'));
        $hourlyStats = $query->where('login_time', 'between', [$todayStart, $todayEnd])
            ->field('HOUR(FROM_UNIXTIME(login_time)) as hour, COUNT(*) as count')
            ->group('hour')
            ->order('hour asc')
            ->select()
            ->toArray();

        // 按设备类型统计
        $deviceStats = $query->field('device_type, COUNT(*) as count')
            ->group('device_type')
            ->order('count desc')
            ->select()
            ->toArray();

        // 按浏览器统计
        $browserStats = $query->field('browser, COUNT(*) as count')
            ->group('browser')
            ->order('count desc')
            ->limit(10)
            ->select()
            ->toArray();

        // 按地区统计
        $locationStats = $query->field('location, COUNT(*) as count')
            ->where('location', '<>', '')
            ->group('location')
            ->order('count desc')
            ->limit(10)
            ->select()
            ->toArray();

        return [
            'total' => $total,
            'success_count' => $successCount,
            'failure_count' => $failureCount,
            'success_rate' => $total > 0 ? round(($successCount / $total) * 100, 2) : 0,
            'daily_stats' => $dailyStats,
            'hourly_stats' => $hourlyStats,
            'device_stats' => $deviceStats,
            'browser_stats' => $browserStats,
            'location_stats' => $locationStats,
        ];
    }

    /**
     * 获取用户登录历史
     */
    public function getUserLoginHistory(int $userId, int $limit = 10): array
    {
        return $this->where('user_id', $userId)
            ->with('user')
            ->order('login_time desc')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    /**
     * 获取失败登录统计
     */
    public function getFailureStatistics(): array
    {
        return $this->where('status', 0)
            ->field('failure_reason, COUNT(*) as count')
            ->group('failure_reason')
            ->order('count desc')
            ->limit(10)
            ->select()
            ->toArray();
    }

    /**
     * 获取IP登录统计
     */
    public function getIpStatistics(int $limit = 10): array
    {
        return $this->field('login_ip, COUNT(*) as count, MAX(login_time) as last_login')
            ->group('login_ip')
            ->order('count desc')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    /**
     * 检查异常登录
     */
    public function checkAbnormalLogin(int $userId): array
    {
        $recentLogins = $this->where('user_id', $userId)
            ->where('login_time', '>', time() - 7 * 24 * 60 * 60) // 最近7天
            ->order('login_time desc')
            ->select()
            ->toArray();

        $abnormalSigns = [];

        if (count($recentLogins) > 0) {
            $ips = array_column($recentLogins, 'login_ip');
            $uniqueIps = array_unique($ips);

            // 检查是否有多个IP登录
            if (count($uniqueIps) > 3) {
                $abnormalSigns[] = '多个IP地址登录';
            }

            // 检查是否有异常时间登录（凌晨2-6点）
            foreach ($recentLogins as $login) {
                $hour = date('H', $login['login_time']);
                if ($hour >= 2 && $hour <= 6) {
                    $abnormalSigns[] = '异常时间登录';
                    break;
                }
            }
        }

        return $abnormalSigns;
    }

    /**
     * 清理过期日志
     */
    public function cleanExpiredLogs(int $days = 90): int
    {
        $expiredTime = time() - ($days * 24 * 60 * 60);
        return $this->where('created_at', '<', $expiredTime)->delete();
    }
}
