<?php

use think\migration\Migrator;

class AddServiceOrderDict extends Migrator
{
    /**
     * 迁移
     */
    public function up()
    {
        // 添加服务类型字典类型
        $this->execute("
            INSERT INTO ta_dict_type (name, code, status, remark, created_at, updated_at, deleted_at, creator_id) 
            VALUES ('服务类型', 'service_type', 1, '服务单的服务类型', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1)
            ON DUPLICATE KEY UPDATE name = VALUES(name)
        ");

        // 获取服务类型字典类型ID
        $serviceTypeId = $this->fetchRow("SELECT id FROM ta_dict_type WHERE code = 'service_type'")['id'];

        // 添加服务类型字典数据
        $this->execute("
            INSERT INTO ta_dict_data (type_id, label, `key`, value, code, status, sort, tag_type, tag_effect, tag_color, remark, created_at, updated_at, deleted_at, creator_id) VALUES
            ({$serviceTypeId}, '量尺', 'MEASUREMENT', 'MEASUREMENT', 'service_type', 1, 1, 'primary', 'light', '#1989fa', '量尺服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$serviceTypeId}, '设计', 'DESIGN', 'DESIGN', 'service_type', 1, 2, 'success', 'light', '#07c160', '设计服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$serviceTypeId}, '安装', 'INSTALLATION', 'INSTALLATION', 'service_type', 1, 3, 'warning', 'light', '#ff976a', '安装服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$serviceTypeId}, '售后', 'AFTER_SALES', 'AFTER_SALES', 'service_type', 1, 4, 'danger', 'light', '#ee0a24', '售后服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1)
            ON DUPLICATE KEY UPDATE label = VALUES(label)
        ");

        // 添加售后类型字典类型
        $this->execute("
            INSERT INTO ta_dict_type (name, code, status, remark, created_at, updated_at, deleted_at, creator_id) 
            VALUES ('售后类型', 'after_service_type', 1, '售后服务的问题类型', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1)
            ON DUPLICATE KEY UPDATE name = VALUES(name)
        ");

        // 获取售后类型字典类型ID
        $afterServiceTypeId = $this->fetchRow("SELECT id FROM ta_dict_type WHERE code = 'after_service_type'")['id'];

        // 添加售后类型字典数据
        $this->execute("
            INSERT INTO ta_dict_data (type_id, label, `key`, value, code, status, sort, tag_type, tag_effect, tag_color, remark, created_at, updated_at, deleted_at, creator_id) VALUES
            ({$afterServiceTypeId}, '维修', 'REPAIR', '1', 'after_service_type', 1, 1, 'primary', 'light', '', '维修服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$afterServiceTypeId}, '退换货', 'RETURN', '2', 'after_service_type', 1, 2, 'warning', 'light', '', '退换货服务', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$afterServiceTypeId}, '投诉', 'COMPLAINT', '3', 'after_service_type', 1, 3, 'danger', 'light', '', '投诉处理', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1),
            ({$afterServiceTypeId}, '其他', 'OTHER', '4', 'after_service_type', 1, 4, 'default', 'light', '', '其他售后问题', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 1)
            ON DUPLICATE KEY UPDATE label = VALUES(label)
        ");
    }

    /**
     * 回滚
     */
    public function down()
    {
        // 删除服务类型字典数据
        $this->execute("DELETE FROM ta_dict_data WHERE code = 'service_type'");

        // 删除服务类型字典类型
        $this->execute("DELETE FROM ta_dict_type WHERE code = 'service_type'");

        // 删除售后类型字典数据
        $this->execute("DELETE FROM ta_dict_data WHERE code = 'after_service_type'");

        // 删除售后类型字典类型
        $this->execute("DELETE FROM ta_dict_type WHERE code = 'after_service_type'");
    }
}
