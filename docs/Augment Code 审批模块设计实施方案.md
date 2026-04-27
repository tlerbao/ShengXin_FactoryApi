# Augment Code 审批模块设计实施方案

## 1. 项目概述

### 1.1 设计目标

- 构建通用、可扩展的审批模块
- 支持多业务场景（订单、收款、合同等）
- 灵活的流程配置和条件驱动
- 完整的审批记录和状态管理

### 1.2 核心特性

- **业务解耦**：审批逻辑与具体业务完全分离
- **流程可配置**：支持可视化配置审批流程
- **条件驱动**：基于业务条件自动匹配审批流程
- **多种审批模式**：串行、并行、条件分支
- **完整审计**：全程审批记录和状态追踪

## 2. 数据库设计

### 2.1 核心表结构

#### ta_approval_template（审批模板表）

```sql
CREATE TABLE `ta_approval_template` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(100) NOT NULL COMMENT '模板名称',
  `business_type` varchar(50) NOT NULL COMMENT '业务类型(receivable,order,contract)',
  `description` varchar(255) DEFAULT NULL COMMENT '模板描述',
  `conditions` json DEFAULT NULL COMMENT '触发条件配置',
  `is_default` tinyint(1) DEFAULT 0 COMMENT '是否默认模板',
  `status` tinyint(1) DEFAULT 1 COMMENT '状态 1启用 0禁用',
  `sort` int(11) DEFAULT 100 COMMENT '排序权重',
  `creator_id` int(11) unsigned DEFAULT 0,
  `created_at` int(11) unsigned DEFAULT 0,
  `updated_at` int(11) unsigned DEFAULT 0,
  `deleted_at` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_business_type` (`business_type`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批模板表';
```

#### ta_approval_step（审批步骤表）

```sql
CREATE TABLE `ta_approval_step` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `template_id` int(11) unsigned NOT NULL COMMENT '模板ID',
  `step_name` varchar(100) NOT NULL COMMENT '步骤名称',
  `step_type` varchar(20) NOT NULL COMMENT '步骤类型(user,role,department,condition)',
  `step_order` int(11) NOT NULL COMMENT '步骤顺序',
  `approver_config` json NOT NULL COMMENT '审批人配置',
  `approval_mode` varchar(20) DEFAULT 'all' COMMENT '审批模式(all,any,sequence)',
  `is_required` tinyint(1) DEFAULT 1 COMMENT '是否必须审批',
  `timeout_hours` int(11) DEFAULT 0 COMMENT '超时时间(小时)',
  `auto_approve` tinyint(1) DEFAULT 0 COMMENT '超时是否自动通过',
  `conditions` json DEFAULT NULL COMMENT '步骤触发条件',
  `creator_id` int(11) unsigned DEFAULT 0,
  `created_at` int(11) unsigned DEFAULT 0,
  `updated_at` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_template_id` (`template_id`),
  KEY `idx_step_order` (`step_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批步骤表';
```

#### ta_approval_instance（审批实例表）

```sql
CREATE TABLE `ta_approval_instance` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `instance_no` varchar(50) NOT NULL COMMENT '审批单号',
  `template_id` int(11) unsigned NOT NULL COMMENT '使用的模板ID',
  `business_type` varchar(50) NOT NULL COMMENT '业务类型',
  `business_id` int(11) unsigned NOT NULL COMMENT '业务数据ID',
  `business_data` json DEFAULT NULL COMMENT '业务数据快照',
  `title` varchar(200) NOT NULL COMMENT '审批标题',
  `applicant_id` int(11) unsigned NOT NULL COMMENT '申请人ID',
  `current_step` int(11) DEFAULT 1 COMMENT '当前步骤',
  `status` varchar(20) DEFAULT 'draft' COMMENT '状态(draft,pending,returned,approved,rejected,cancelled)',
  `priority` tinyint(1) DEFAULT 1 COMMENT '优先级 1普通 2紧急 3特急',
  `started_at` int(11) unsigned DEFAULT 0 COMMENT '开始时间',
  `finished_at` int(11) unsigned DEFAULT 0 COMMENT '完成时间',
  `remark` text COMMENT '申请说明',
  `creator_id` int(11) unsigned DEFAULT 0,
  `created_at` int(11) unsigned DEFAULT 0,
  `updated_at` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_instance_no` (`instance_no`),
  KEY `idx_business` (`business_type`, `business_id`),
  KEY `idx_applicant` (`applicant_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批实例表';
```

#### ta_approval_record（审批记录表）

```sql
CREATE TABLE `ta_approval_record` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `instance_id` int(11) unsigned NOT NULL COMMENT '审批实例ID',
  `step_id` int(11) unsigned NOT NULL COMMENT '审批步骤ID',
  `approver_id` int(11) unsigned NOT NULL COMMENT '审批人ID',
  `action` varchar(20) NOT NULL COMMENT '操作(approve,reject,return,transfer,cancel)',
  `opinion` text COMMENT '审批意见',
  `attachments` json DEFAULT NULL COMMENT '附件',
  `ip_address` varchar(50) DEFAULT NULL COMMENT 'IP地址',
  `user_agent` varchar(500) DEFAULT NULL COMMENT '用户代理',
  `processed_at` int(11) unsigned DEFAULT 0 COMMENT '处理时间',
  `creator_id` int(11) unsigned DEFAULT 0,
  `created_at` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_instance_id` (`instance_id`),
  KEY `idx_approver_id` (`approver_id`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批记录表';
```

#### ta_approval_condition（审批条件表）

```sql
CREATE TABLE `ta_approval_condition` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT '条件名称',
  `business_type` varchar(50) NOT NULL COMMENT '业务类型',
  `field_name` varchar(100) NOT NULL COMMENT '字段名称',
  `operator` varchar(20) NOT NULL COMMENT '操作符(eq,gt,lt,in,between)',
  `field_value` varchar(500) NOT NULL COMMENT '字段值',
  `description` varchar(255) DEFAULT NULL COMMENT '条件描述',
  `status` tinyint(1) DEFAULT 1 COMMENT '状态',
  `creator_id` int(11) unsigned DEFAULT 0,
  `created_at` int(11) unsigned DEFAULT 0,
  `updated_at` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_business_type` (`business_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='审批条件表';
```

## 3. 业务流程设计

### 3.1 审批流程状态机

```
draft（草稿） → pending（待审批） → approved（已通过）
             ↑                  ↓
             └── returned（已退回）
                      ↓
                 rejected（已拒绝）
                      ↓
                 cancelled（已取消）
```

**状态说明：**

- **draft**：草稿状态，用户编辑中
- **pending**：待审批，已提交等待审批
- **returned**：已退回，审批人要求修改后重新提交
- **approved**：已通过，审批完成
- **rejected**：已拒绝，最终拒绝不可重新提交
- **cancelled**：已取消，申请人主动取消

### 3.2 审批模式

- **串行审批**：按顺序逐级审批
- **并行审批**：同级多人同时审批
- **条件分支**：根据条件选择不同审批路径

### 3.3 核心业务逻辑

#### 3.3.1 流程匹配算法

1. 根据业务类型查找可用模板
2. 按条件权重匹配最合适的模板
3. 如无匹配则使用默认模板

#### 3.3.2 审批人确定逻辑

- **指定用户**：直接指定具体用户
- **角色审批**：根据角色动态确定审批人
- **部门审批**：根据部门层级确定审批人
- **发起人上级**：自动获取发起人的直属上级

#### 3.3.3 退回重新编辑流程

1. **审批人退回**：审批人发现问题，选择"退回"操作，填写退回原因
2. **状态变更**：审批实例状态从 `pending` 变为 `returned`
3. **通知申请人**：系统通知申请人审批被退回，需要修改
4. **申请人修改**：申请人根据退回原因修改业务数据
5. **重新提交**：申请人修改完成后重新提交，状态变为 `pending`
6. **重新审批**：审批流程重新开始，从第一步开始审批

**关键设计点：**

- 退回后保留原审批记录，新增退回记录
- 重新提交时更新业务数据快照
- 支持多次退回修改，直到审批通过或最终拒绝
- 记录每次修改的原因和内容，便于审计追踪

## 4. API 接口设计

### 4.1 核心接口列表

- `POST /approval/submit` - 提交审批申请
- `POST /approval/{id}/approve` - 审批通过
- `POST /approval/{id}/reject` - 审批拒绝
- `POST /approval/{id}/return` - 退回修改
- `POST /approval/{id}/resubmit` - 重新提交
- `POST /approval/{id}/cancel` - 取消申请
- `GET /approval/pending` - 待审批列表
- `GET /approval/history` - 审批历史
- `GET /approval/{id}/detail` - 审批详情

### 4.2 接口示例

#### 提交审批申请

```json
{
  "business_type": "receivable",
  "business_id": 123,
  "title": "收款审批-客户张三-10000元",
  "remark": "客户张三订金收款",
  "attachments": ["receipt1.jpg", "receipt2.jpg"]
}
```

#### 审批操作

```json
{
  "action": "approve", // approve, reject, return
  "opinion": "金额核实无误，同意收款",
  "attachments": [],
  "return_reason": "订单金额填写错误，请重新核实后提交" // 退回时必填
}
```

#### 重新提交

```json
{
  "business_data": {
    "amount": 15000,
    "customer_id": 123,
    "remark": "已修正金额"
  },
  "modification_reason": "已根据审批意见修正订单金额"
}
```

## 5. 前端组件设计

### 5.1 核心组件

- **ApprovalSubmit**：审批提交组件
- **ApprovalList**：审批列表组件
- **ApprovalDetail**：审批详情组件
- **ApprovalFlow**：审批流程图组件
- **ApprovalHistory**：审批历史组件

### 5.2 组件特性

- 支持多种业务类型
- 可配置的表单字段
- 实时状态更新
- 移动端适配

## 6. 实施计划

### 6.1 第一阶段：基础架构（1 周）

- 创建数据库表结构
- 实现核心业务逻辑
- 完成基础 API 接口

### 6.2 第二阶段：业务集成（1 周）

- 集成收款审批
- 集成订单审批
- 完善条件匹配逻辑

### 6.3 第三阶段：前端开发（1 周）

- 开发审批组件
- 实现审批流程图
- 完成移动端适配

### 6.4 第四阶段：测试优化（0.5 周）

- 功能测试
- 性能优化
- 文档完善

## 7. 扩展规划

### 7.1 高级特性

- 审批流程可视化配置
- 智能审批建议
- 审批数据分析
- 移动端推送通知

### 7.2 集成能力

- 企业微信审批
- 钉钉审批
- 邮件通知
- 短信提醒

## 8. 技术要点

### 8.1 性能优化

- 审批列表分页查询
- 条件匹配缓存
- 异步通知处理

### 8.2 安全考虑

- 审批权限验证
- 操作日志记录
- 数据加密存储

### 8.3 监控告警

- 审批超时提醒
- 异常流程监控
- 性能指标统计
