<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\Request;
use app\common\support\AndyUpload;
use app\common\service\CosService;

class Upload extends AdminController
{

  public function image(Request $request, AndyUpload $upload)
  {
    $file = $request->file('file');
    $path = $request->param('path');

    // 检查文件是否存在
    if (!$file) {
      return $this->error('请选择要上传的文件');
    }

    if ($path) {
      $upload->setPath($path);
    }

    // 验证图片并上传
    $result = $upload->validateImage()->upload($file);

    return $this->success($result['url'], '上传成功');
  }

  /**
   * 上传多张图片
   */
  public function multiImage(Request $request, AndyUpload $upload)
  {
    // 获取上传文件
    $files = $request->file('files');

    if (empty($files)) {
      return $this->error('请选择要上传的图片');
    }

    // 验证图片并上传
    $results = $upload->validateImage()->uploadMultiple($files);

    return $this->success($results, '上传成功');
  }

  /**
   * 上传文件
   */
  public function file(Request $request, AndyUpload $upload)
  {
    // 获取上传文件
    $file = $request->file('file');

    // 验证文件并上传
    $result = $upload->validateFile()->upload($file);

    return $this->success($result, '上传成功');
  }

  /**
   * 自定义验证规则上传
   */
  public function custom(Request $request, AndyUpload $upload)
  {
    // 获取上传文件
    $file = $request->file('file');

    // 设置自定义验证规则
    $result = $upload->setValidate([
      'fileSize' => 5 * 1024 * 1024, // 5MB
      'fileExt' => 'jpg,png,pdf',
      'fileMime' => 'image/jpeg,image/png,application/pdf'
    ])
      ->setPath('custom/' . date('Ym'))
      ->upload($file);

    return $this->success($result, '上传成功');
  }

  /**
   * 上传到指定驱动
   */
  public function toOss(Request $request)
  {
    // 获取上传文件
    $file = $request->file('file');

    // 上传到阿里云OSS
    $result = \app\common\support\AndyUpload::instance('oss', 'oss-files')
      ->validateImage()
      ->upload($file);

    return $this->success($result, '上传成功');
  }

  /**
   * 保存远程文件
   */
  public function saveRemote(Request $request, AndyUpload $upload)
  {
    // 获取远程文件URL
    $url = $request->param('url');

    if (empty($url)) {
      return $this->error('请提供远程文件地址');
    }

    // 保存远程文件
    $result = $upload->setPath('remote/' . date('Ym'))
      ->saveRemote($url);

    return $this->success($result, '保存成功');
  }

  /**
   * 记录COS直传附件信息
   */
  public function recordAttachment(Request $request)
  {
    // 获取附件信息
    $data = $request->param();

    // 验证必要字段
    if (empty($data['url']) || empty($data['path'])) {
      return $this->error('附件信息不完整');
    }

    try {
      // 准备附件数据
      $attachmentData = [
        'url' => $data['url'],
        'path' => $data['path'],
        'filename' => $data['filename'] ?? '',
        'size' => $data['file_size'] ?? 0,
        'mime' => $data['mime_type'] ?? '',
        'ext' => $data['file_ext'] ?? '',
        'driver' => $data['driver'] ?? 'cos',
        'is_front' => 1,
      ];

      // 触发附件事件，自动记录到数据库
      event(new \app\admin\event\AttachmentEvent($attachmentData));

      return $this->success($attachmentData, '附件记录成功');
    } catch (\Exception $e) {
      return $this->error('记录附件失败：' . $e->getMessage());
    }
  }

  /**
   * 保存Base64图片
   */
  public function base64(Request $request, AndyUpload $upload)
  {
    // 获取Base64内容
    $base64 = $request->param('base64');

    if (empty($base64)) {
      return $this->error('请提供Base64编码内容');
    }

    // 提取Base64内容
    if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
      $type = $matches[1];
      $base64 = substr($base64, strpos($base64, ',') + 1);
      $content = base64_decode($base64);

      if ($content === false) {
        return $this->error('Base64解码失败');
      }

      // 生成文件名
      $filename = uniqid() . '.' . $type;

      // 保存文件内容
      $result = $upload->setPath('base64/' . date('Ym'))
        ->saveContent($content, $filename);

      return $this->success($result, '保存成功');
    }

    return $this->error('无效的Base64编码');
  }

  /**
   * 删除文件
   */
  public function deleteFile(Request $request, AndyUpload $upload)
  {
    // 获取文件路径
    $path = $request->param('path');

    if (empty($path)) {
      return $this->error('请提供要删除的文件路径');
    }

    // 删除文件
    $result = $upload->delete($path);

    if ($result) {
      return $this->success([], '删除成功');
    }

    return $this->error('删除失败');
  }

  /**
   * 获取腾讯云 COS 临时密钥
   * 用于前端直传文件到 COS
   * 
   * @return \think\response\Json
   */
  public function cosCredentials()
  {
    try {
      // 使用 COS 服务类获取临时密钥
      $cosService = new CosService();

      // 获取请求参数
      $options = [];
      if ($this->request->has('duration')) {
        $options['duration'] = (int) $this->request->param('duration');
      }
      if ($this->request->has('path')) {
        $options['path'] = $this->request->param('path');
      }
      if ($this->request->has('prefixes')) {
        $options['prefixes'] = $this->request->param('prefixes');
      }

      // 获取临时密钥
      $credentials = $cosService->getTempCredentials($options);

      return $this->success($credentials, '获取临时凭证成功');
    } catch (\Exception $e) {
      // 记录错误日志
      \think\facade\Log::error('COS临时密钥获取失败: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
      ]);

      return $this->error('获取临时凭证失败：' . $e->getMessage());
    }
  }
}
