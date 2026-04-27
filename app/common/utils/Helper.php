<?php

declare(strict_types=1);

namespace app\common\utils;

use think\helper\Str;

class Helper
{
    /**
     * 字符串转换成数组
     *
     * @param string $string
     * @param string $dep
     * @return array
     */
    public static function stringToArrayBy(string $string, string $dep = ','): array
    {
        if (Str::contains($string, $dep)) {
            return explode($dep, trim($string, $dep));
        }

        return [$string];
    }



    /**
     * 表前缀
     *
     * @return mixed
     */
    public static function tablePrefix(): mixed
    {
        return \config('database.connections.mysql.prefix');
    }

    /**
     * 删除表前缀
     *
     * @param string $table
     * @return string|string[]
     */
    public static function tableWithoutPrefix(string $table): array|string
    {
        return str_replace(self::tablePrefix(), '', $table);
    }

    /**
     * 添加表前缀
     *
     * @param string $table
     * @return string
     */
    public static function tableWithPrefix(string $table): string
    {
        return Str::contains($table, self::tablePrefix()) ?
            $table : self::tablePrefix() . $table;
    }


    /**
     * public path
     *
     * @param string $path
     * @return string
     */
    public static function publicPath(string $path = ''): string
    {
        return root_path($path ? 'public/' . $path : 'public');
    }


    /**
     * 过滤空字符字段
     *
     * @param $data
     * @return mixed
     */
    public static function filterEmptyValue($data): mixed
    {
        foreach ($data as $k => $v) {
            if (!$v) {
                unset($data[$k]);
            }
        }

        return $data;
    }

    /**
     * 获取浏览器信息
     *
     * @param string $agent User Agent字符串
     * @return string 浏览器名称和版本
     */
    public static function getBrowser(string $agent): string
    {
        if (preg_match('/MSIE\s([^\s|;]+)/i', $agent, $matches)) {
            return 'Internet Explorer ' . $matches[1];
        } elseif (preg_match('/Firefox\/([^\s]+)/i', $agent, $matches)) {
            return 'Firefox ' . $matches[1];
        } elseif (preg_match('/Chrome\/([^\s]+)/i', $agent, $matches)) {
            return 'Chrome ' . $matches[1];
        } elseif (preg_match('/Safari\/([^\s]+)/i', $agent, $matches)) {
            return 'Safari ' . $matches[1];
        } elseif (preg_match('/Opera[\s|\/]([^\s]+)/i', $agent, $matches)) {
            return 'Opera ' . $matches[1];
        } elseif (preg_match('/Trident\/([^\s]+)/i', $agent, $matches)) {
            return 'Internet Explorer 11';
        } else {
            return '未知浏览器';
        }
    }

    /**
     * 获取操作系统信息
     *
     * @param string $agent User Agent字符串
     * @return string 操作系统名称
     */
    public static function getOS(string $agent): string
    {
        if (preg_match('/windows nt 10/i', $agent)) {
            return 'Windows 10';
        } elseif (preg_match('/windows nt 6\.3/i', $agent)) {
            return 'Windows 8.1';
        } elseif (preg_match('/windows nt 6\.2/i', $agent)) {
            return 'Windows 8';
        } elseif (preg_match('/windows nt 6\.1/i', $agent)) {
            return 'Windows 7';
        } elseif (preg_match('/windows nt 6\.0/i', $agent)) {
            return 'Windows Vista';
        } elseif (preg_match('/windows nt 5\.2/i', $agent)) {
            return 'Windows Server 2003';
        } elseif (preg_match('/windows nt 5\.1/i', $agent)) {
            return 'Windows XP';
        } elseif (preg_match('/windows xp/i', $agent)) {
            return 'Windows XP';
        } elseif (preg_match('/macintosh|mac os x/i', $agent)) {
            return 'Mac OS X';
        } elseif (preg_match('/mac_powerpc/i', $agent)) {
            return 'Mac OS 9';
        } elseif (preg_match('/linux/i', $agent)) {
            return 'Linux';
        } elseif (preg_match('/ubuntu/i', $agent)) {
            return 'Ubuntu';
        } elseif (preg_match('/iphone/i', $agent)) {
            return 'iPhone';
        } elseif (preg_match('/ipod/i', $agent)) {
            return 'iPod';
        } elseif (preg_match('/ipad/i', $agent)) {
            return 'iPad';
        } elseif (preg_match('/android/i', $agent)) {
            return 'Android';
        } elseif (preg_match('/blackberry/i', $agent)) {
            return 'BlackBerry';
        } elseif (preg_match('/webos/i', $agent)) {
            return 'Mobile';
        } else {
            return '未知操作系统';
        }
    }

    /**
     * 获取设备类型
     *
     * @param string $agent User Agent字符串
     * @return string 设备类型（手机/平板/桌面电脑）
     */
    public static function getDeviceType(string $agent): string
    {
        if (preg_match('/tablet|ipad|playbook|silk/i', $agent)) {
            return '平板';
        } elseif (preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i', $agent) || preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i', substr($agent, 0, 4))) {
            return '手机';
        } else {
            return '桌面电脑';
        }
    }

    /**
     * 获取IP地理位置
     * 
     * 注：实际项目中可以使用IP地址库或第三方API获取地理位置
     *
     * @param string $ip IP地址
     * @return string 地理位置信息
     */
    public static function getIpLocation(string $ip): string
    {
        // 实际项目中可以使用IP地址库或第三方API获取地理位置
        // 例如调用淘宝IP接口、百度IP接口、高德地图API等
        // 这里简化处理，仅返回IP地址
        return $ip;
    }

    /**
     * 解析路由规则，支持两种分隔符格式
     * 
     * @param string $rule 路由规则，如 app\admin\controller\permission\Brand/index 或 app\admin\controller\Index@index
     * @return array 返回包含 controllerPath 和 action 的数组
     */
    public static function parseRouteRule(string $rule): array
    {
        $controllerPath = '';
        $action = '';

        if (str_contains($rule, '/')) {
            // 格式为 app\admin\controller\permission\Brand/index
            [$controllerPath, $action] = explode('/', $rule);
        } elseif (str_contains($rule, '@')) {
            // 格式为 app\admin\controller\Index@index
            [$controllerPath, $action] = explode('@', $rule);
        } else {
            // 如果都不包含，则整个字符串作为控制器路径
            $controllerPath = $rule;
            $action = '';
        }

        return [
            'controllerPath' => $controllerPath,
            'action' => $action
        ];
    }
}
