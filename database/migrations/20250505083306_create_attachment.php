<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateAttachment extends Migrator
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * http://docs.phinx.org/en/latest/migrations.html#the-abstractmigration-class
     *
     * The following commands can be used in this method and Phinx will
     * automatically reverse them when rolling back:
     *
     *    createTable
     *    renameTable
     *    addColumn
     *    renameColumn
     *    addIndex
     *    addForeignKey
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change()
    {
        // 创建附件表
        $this->table('attachment', ['engine' => 'MyISAM', 'comment' => '附件管理', 'id' => 'id', 'signed' => false])
            ->addColumn('path', 'string', ['limit' => 255, 'default' => '', 'comment' => '附件存储路径', 'null' => false])
            ->addColumn('url', 'string', ['limit' => 255, 'default' => '', 'comment' => '资源地址', 'null' => false])
            ->addColumn('mime_type', 'string', ['limit' => 100, 'default' => '', 'comment' => '资源mimeType', 'null' => false])
            ->addColumn('file_ext', 'string', ['limit' => 100, 'default' => '', 'comment' => '资源后缀', 'null' => false])
            ->addColumn('file_size', 'integer', ['signed' => true, 'default' => 0, 'comment' => '资源大小', 'null' => false])
            ->addColumn('filename', 'string', ['limit' => 255, 'default' => '', 'comment' => '资源名称', 'null' => false])
            ->addColumn('driver', 'string', ['limit' => 20, 'default' => '0', 'comment' => 'local,oss,qcloud,qiniu', 'null' => false])
            ->addColumn('created_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '创建时间', 'null' => false])
            ->addColumn('updated_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '更新时间', 'null' => false])
            ->addColumn('deleted_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '删除时间', 'null' => false])
            ->create();
    }
}
