<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\ApplicationModel;

/**
 * App Auth Filter
 * 应用授权过滤器，用于验证业务网站的授权码
 */
class AppAuthFilter implements FilterInterface
{
    /**
     * 验证应用授权
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // OPTIONS 预检请求直接通过，不需要验证应用授权
        // CORS 预检请求由控制器处理
        if ($request->getMethod() === 'OPTIONS' || $request->is('options')) {
            return null;
        }
        
        // 尝试多种方式获取应用授权信息
        $appId = null;
        $appSecret = null;
        
        // 方法1: 从 POST 参数获取（表单数据）
        $appId = $request->getPost('app_id');
        $appSecret = $request->getPost('app_secret');
        
        // 方法2: 如果 POST 中没有，尝试从 JSON body 获取
        if (!$appId || !$appSecret) {
            $contentType = $request->getHeaderLine('Content-Type');
            if (strpos($contentType, 'application/json') !== false) {
                $jsonBody = $request->getJSON(true);
                if ($jsonBody) {
                    $appId = $appId ?: ($jsonBody['app_id'] ?? null);
                    $appSecret = $appSecret ?: ($jsonBody['app_secret'] ?? null);
                }
            }
        }
        
        // 方法3: 从 GET 参数获取（兼容）
        $appId = $appId ?: $request->getGet('app_id');
        $appSecret = $appSecret ?: $request->getGet('app_secret');
        
        // 方法4: 从请求头获取（兼容）
        $appId = $appId ?: $request->getHeaderLine('X-App-Id');
        $appSecret = $appSecret ?: $request->getHeaderLine('X-App-Secret');

        if (!$appId || !$appSecret) {
            log_message('debug', 'AppAuthFilter：缺少应用授权信息，Content-Type=' . ($request->getHeaderLine('Content-Type') ?: '(空)'));
            log_message('debug', 'AppAuthFilter：POST数据=' . json_encode($request->getPost()));
            log_message('debug', 'AppAuthFilter：JSON Body=' . json_encode($request->getJSON(true)));
            
            return service('response')->setJSON([
                'success' => false,
                'message' => '缺少应用授权信息',
            ])->setStatusCode(401);
        }

        // 记录读取到的授权信息（不记录完整密钥，只记录长度）
        log_message('debug', 'AppAuthFilter：读取到应用授权信息，app_id=' . $appId . ', app_secret长度=' . strlen($appSecret));
        
        $applicationModel = new ApplicationModel();
        
        // 验证应用授权（包括检查应用是否存在、是否启用、密钥是否正确）
        $app = $applicationModel->verifyApplication($appId, $appSecret);

        if (!$app) {
            log_message('debug', 'AppAuthFilter：应用授权验证失败，app_id=' . $appId);
            log_message('debug', 'AppAuthFilter：可能的原因：1)应用不存在 2)应用未启用 3)密钥不匹配');
            return service('response')->setJSON([
                'success' => false,
                'message' => '应用授权验证失败',
            ])->setStatusCode(401);
        }
        
        log_message('debug', 'AppAuthFilter：应用授权验证成功，app_id=' . $appId . ', app_name=' . ($app['app_name'] ?? ''));

        // 将应用信息存储到请求中，供控制器使用
        $request->app = $app;

        return null;
    }

    /**
     * 后置处理
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // 不需要后置处理
    }
}

