#!/bin/bash

# 使用 SSH Config 中定义的主机别名
SSH_ALIAS="ShengXinServer"
TARGET_DIR="/www/wwwroot/ShengXin_Factory/Api"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
LOCAL_DIR="$SCRIPT_DIR" # 后端项目根目录
BACKUP_DIR="/www/wwwroot/ShengXin_Factory_Backups/api"
BACKUP_NAME="backup_$(date +%Y%m%d_%H%M%S)"
# rsync 排除项，避免覆盖环境配置和运行时数据
EXCLUDES=(
  ".git"
  ".env"
  ".DS_Store"
  ".idea"
  ".vscode"
  "public/uploads/*"
  "public/storage/*"
  ".cunzhi-memory/"
  "runtime/*"
  ".serena/"
  ".claude/"
  ".cursor/"
)
RSYNC_EXCLUDES=""
for pattern in "${EXCLUDES[@]}"; do
  RSYNC_EXCLUDES+=" --exclude=${pattern}"
done

# 需要设置可写权限的目录（相对于项目根目录）
# 使用 chmod -R 会递归设置所有子目录权限，只需配置父目录即可
WRITABLE_DIRS=(
  "runtime"
  "public/uploads"
  "public/storage"
)

# Web 服务器用户组（deployer 用户属于此组）
WEB_SERVER_GROUP="www"

# 需要设置的目录权限
WRITABLE_PERM="775"

# 创建备份函数
create_backup() {
  echo "📦 正在创建备份..."
  
  # 首先确保备份目录存在
  if ! ssh "$SSH_ALIAS" "mkdir -p $BACKUP_DIR/$BACKUP_NAME"; then
    echo "❌ 错误：无法创建备份目录"
    return 1
  fi

  # 然后复制文件
  if ssh "$SSH_ALIAS" "cp -r $TARGET_DIR/{.[!.],}* $BACKUP_DIR/$BACKUP_NAME/ 2>/dev/null || true"; then
    echo "✅ 备份创建成功：$BACKUP_NAME"
    return 0
  else
    echo "❌ 备份创建失败"
    # 清理失败的备份目录
    ssh "$SSH_ALIAS" "rm -rf $BACKUP_DIR/$BACKUP_NAME"
    return 1
  fi
}

# 设置目录权限函数
set_directory_permissions() {
  echo "🔧 正在设置目录权限..."
  
  # 1. 设置整个 TARGET_DIR 的所有者为 deployer:www
  echo "  - 设置整个项目目录所有者（deployer:$WEB_SERVER_GROUP）..."
  ssh "$SSH_ALIAS" "sudo chown -R deployer:$WEB_SERVER_GROUP $TARGET_DIR"
  
  # 2. 设置标准权限：文件 644，目录 755
  echo "  - 设置标准权限（文件 644，目录 755）..."
  ssh "$SSH_ALIAS" "sudo find $TARGET_DIR -type f -exec chmod 644 {} \;"
  ssh "$SSH_ALIAS" "sudo find $TARGET_DIR -type d -exec chmod 755 {} \;"
  
  # 3. 对所有目录设置 SGID，确保新建文件自动继承 www 组
  echo "  - 设置 SGID，确保新建文件自动继承 $WEB_SERVER_GROUP 组..."
  ssh "$SSH_ALIAS" "sudo find $TARGET_DIR -type d -exec chmod g+s {} \;"
  
  # 4. 设置可写目录权限为 775
  echo "  - 设置可写目录权限（权限：$WRITABLE_PERM）..."
  for dir in "${WRITABLE_DIRS[@]}"; do
    local full_path="$TARGET_DIR/$dir"
    echo "    - 设置 $dir 权限..."
    
    # 确保目录存在
    ssh "$SSH_ALIAS" "mkdir -p $full_path" || {
      echo "    ⚠️  警告：无法创建目录 $full_path"
      continue
    }
    
    # 设置目录和文件权限为 775（组可写）
    ssh "$SSH_ALIAS" "sudo chmod -R $WRITABLE_PERM $full_path"
    
    echo "    ✅ 目录权限设置完成"
  done
  
  echo "✅ 目录权限设置完成"
}


# 回滚函数
rollback() {
  if [ -z "$1" ]; then
    echo "❌ 错误：未指定回滚版本"
    echo "💡 使用方式: ./deploy.sh rollback <备份名称>"
    exit 1
  fi
  
  local rollback_version="$1"
  echo "🔄 正在回滚到版本：$rollback_version..."
  
  if ssh "$SSH_ALIAS" "[ -d $BACKUP_DIR/$rollback_version ]"; then
    if ssh "$SSH_ALIAS" "cp -r $BACKUP_DIR/$rollback_version/* $TARGET_DIR/"; then
      echo "✅ 回滚成功！"
      exit 0
    else
      echo "❌ 回滚失败"
      exit 1
    fi
  else
    echo "❌ 错误：找不到指定的备份版本"
    echo "💡 可用的备份版本："
    ssh "$SSH_ALIAS" "ls -l $BACKUP_DIR"
    exit 1
  fi
}

# 检查是否是回滚操作
if [ "$1" = "rollback" ]; then
  rollback "$2"
  exit 0
fi

# 检查是否安装了 rsync
if ! command -v rsync &> /dev/null; then
  echo "❌ 错误：未安装 rsync"
  echo "💡 请先安装 rsync"
  exit 1
fi

# 检查 SSH 配置是否存在
if ! ssh -q "$SSH_ALIAS" exit &> /dev/null; then
  echo "❌ 错误：无法连接到服务器 $SSH_ALIAS"
  echo "💡 请检查 SSH 配置是否正确"
  exit 1
fi

# 检查本地目录是否存在且为后端根目录
if [ ! -d "$LOCAL_DIR" ]; then
  echo "❌ 错误：本地目录 $LOCAL_DIR 不存在"
  exit 1
fi

if [ ! -f "$LOCAL_DIR/composer.json" ] || [ ! -f "$LOCAL_DIR/think" ]; then
  echo "❌ 错误：请在后端 Api 项目根目录执行脚本（缺少 composer.json 或 think 文件）"
  exit 1
fi

if [ ! -d "$LOCAL_DIR/app" ] || [ ! -d "$LOCAL_DIR/public" ]; then
  echo "❌ 错误：未找到 app 或 public 目录，请检查路径是否正确"
  exit 1
fi

if [ -z "$(ls -A "$LOCAL_DIR")" ]; then
  echo "❌ 错误：本地目录 $LOCAL_DIR 是空的，取消部署"
  exit 1
fi

# 创建备份
create_backup || exit 1

# 部署到服务器
echo "🔄 正在同步到服务器..."
echo "ℹ️ 已跳过：.env、runtime、public/uploads、public/storage 以及 IDE 配置"
if rsync -avz --delete --progress $RSYNC_EXCLUDES "$LOCAL_DIR/" "$SSH_ALIAS:$TARGET_DIR"; then
  echo "✅ 文件同步成功！"
  
  # 设置目录权限
  set_directory_permissions
  
  echo "✅ 部署成功！"
  echo "🌐 访问地址: https://factory.tlsxkj.com"
else
  echo "❌ 部署失败"
  echo "💡 请检查网络连接和服务器状态"
  echo "💡 如需回滚，请执行：./deploy.sh rollback $BACKUP_NAME"
  exit 1
fi
