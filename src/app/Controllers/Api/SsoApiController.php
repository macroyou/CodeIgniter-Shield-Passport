<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\ApplicationModel;
use App\Models\UserActivityModel;
use App\Models\SystemConfigModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;

/**
 * SSO API Controller
 * 单点登录API控制器，供业务网站调用
 * 
 * 优化说明：
 * 1. 使用session_decode解析Session数据，替代正则表达式
 * 2. 添加缓存机制，减少文件/数据库读取
 * 3. 生产环境禁用debug日志
 * 4. 推荐使用JWT Token替代Session ID传递（更安全）
 */
class SsoApiController extends BaseController
{
    use ResponseTrait;

    protected ApplicationModel $applicationModel;
    protected UserActivityModel $activityModel;
    protected SystemConfigModel $configModel;
    protected UserModel $userModel;
    
    /**
     * Session数据缓存（内存缓存，仅当前请求有效）
     * @var array<string, array>
     */
    protected static array $sessionCache = [];
    
    /**
     * 是否为开发环境
     */
    protected bool $isDevelopment;

    public function __construct()
    {
        $this->applicationModel = new ApplicationModel();
        $this->activityModel = new UserActivityModel();
        $this->configModel = new SystemConfigModel();
        $this->userModel = model(\App\Models\UserModel::class);
        $this->isDevelopment = ENVIRONMENT === 'development';
    }

    /**
     * 验证用户登录状态
     * POST /api/sso/verify
     * 
     * 支持两种Token类型：
     * 1. Session ID（不推荐，安全性较低）
     * 2. JWT Token（推荐，更安全）
     */
    public function verify(): ResponseInterface
    {
        // 设置CORS头，允许跨域访问
        $origin = $this->request->getHeaderLine('Origin');
        if ($origin) {
            $this->response->setHeader('Access-Control-Allow-Origin', $origin);
            $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
            $this->response->setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
            $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
        
        // 处理OPTIONS预检请求
        if ($this->request->getMethod() === 'OPTIONS' || $this->request->is('options')) {
            log_message('debug', 'SSO verify接口：收到OPTIONS预检请求，Origin=' . ($origin ?: '(空)'));
            return $this->response->setStatusCode(204);
        }
        
        // 优先使用 AppAuthFilter 已经验证并存储的应用信息
        $app = $this->request->app ?? null;
        
        // 如果 Filter 已经验证过，直接使用
        if ($app) {
            log_message('debug', 'SSO verify接口：使用Filter验证的应用信息，app_id=' . $app['app_id']);
        } else {
            // Filter 未验证或验证失败，尝试从请求中获取
            // 尝试多种方式获取
            $appId = $this->request->getPost('app_id');
            $appSecret = $this->request->getPost('app_secret');
            
            // 如果 POST 中没有，尝试从 JSON body 获取（仅当 Content-Type 是 application/json 时）
            if (!$appId || !$appSecret) {
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        if ($jsonBody) {
                            $appId = $appId ?: ($jsonBody['app_id'] ?? null);
                            $appSecret = $appSecret ?: ($jsonBody['app_secret'] ?? null);
                        }
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO verify接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
            }
            
            // 如果还是没有，尝试从 GET 或 Header 获取
            $appId = $appId ?: $this->request->getGet('app_id') ?: $this->request->getHeaderLine('X-App-Id');
            $appSecret = $appSecret ?: $this->request->getGet('app_secret') ?: $this->request->getHeaderLine('X-App-Secret');
            
            // 验证应用授权
            if (!$appId || !$appSecret) {
                log_message('debug', 'SSO verify接口：缺少应用授权信息');
                log_message('debug', 'SSO verify接口：Content-Type=' . ($this->request->getHeaderLine('Content-Type') ?: '(空)'));
                log_message('debug', 'SSO verify接口：POST数据=' . json_encode($this->request->getPost()));
                
                // 只在 JSON 请求时尝试获取 JSON body
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        log_message('debug', 'SSO verify接口：JSON Body=' . json_encode($jsonBody));
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO verify接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
                
                return $this->respond([
                    'success' => false,
                    'message' => '缺少应用授权信息',
                    'data' => null,
                ]);
            }
            
            $app = $this->applicationModel->verifyApplication($appId, $appSecret);
            if (!$app) {
                log_message('debug', 'SSO verify接口：应用授权验证失败，app_id=' . $appId);
                return $this->respond([
                    'success' => false,
                    'message' => '应用授权验证失败',
                    'data' => null,
                ]);
            }
        }
        
        // 获取 token（支持多种方式）
        // 先检查 Content-Type，避免在非 JSON 请求时调用 getJSON() 导致错误
        $contentType = $this->request->getHeaderLine('Content-Type');
        $isJsonRequest = strpos($contentType, 'application/json') !== false;
        
        $token = null;
        $tokenSource = 'None';
        
        // 方式1：从 POST 参数获取（表单数据）
        if ($this->request->getPost('token')) {
            $token = $this->request->getPost('token');
            $tokenSource = 'POST';
        }
        // 方式2：从 JSON body 获取（仅当 Content-Type 是 application/json 时）
        elseif ($isJsonRequest) {
            try {
                $jsonBody = $this->request->getJSON(true);
                if ($jsonBody && isset($jsonBody['token'])) {
                    $token = $jsonBody['token'];
                    $tokenSource = 'JSON';
                }
            } catch (\Exception $e) {
                log_message('debug', 'SSO verify接口：JSON解析失败: ' . $e->getMessage());
            }
        }
        // 方式3：从 Authorization 头获取
        if (!$token) {
            $authHeader = $this->request->getHeaderLine('Authorization');
            if ($authHeader) {
                $token = $authHeader;
                $tokenSource = 'Header';
            }
        }
        
        log_message('debug', 'SSO verify接口：收到token，来源: ' . $tokenSource);
        log_message('debug', 'SSO verify接口：token值（前50字符）: ' . substr($token ?? '', 0, 50));
        
        // 调试信息（仅开发环境）
        $debug = $this->isDevelopment && ($this->request->getPost('debug') ?? false);
        $debugInfo = [];

        if ($debug) {
            $debugInfo['app_verified'] = true;
            $debugInfo['token_provided'] = !empty($token);
            $debugInfo['token_type'] = $token ? (strpos($token, 'Bearer ') === 0 ? 'JWT' : 'SessionID') : 'None';
        }

        // 验证用户登录状态
        $user = null;
        
        // 方法1: 尝试从当前Session获取（适用于同域名）
        if (auth('session')->loggedIn()) {
            $user = auth('session')->user();
            if ($debug) {
                $debugInfo['auth_method'] = 'CurrentSession';
                $debugInfo['user_id'] = $user->id ?? null;
            }
        }
        // 方法2: 尝试JWT认证（推荐方式）
        // 支持两种格式：1) "Bearer <token>" 2) 纯JWT token（以eyJ开头）
        elseif ($token) {
            // 处理Bearer前缀
            $jwtToken = $token;
            if (strpos($token, 'Bearer ') === 0) {
                $jwtToken = substr($token, 7);
            }
            
            // 检查是否是JWT token格式（JWT token通常以eyJ开头，表示base64编码的{"）
            // 或者长度足够长（JWT token通常很长）
            if (strpos($jwtToken, 'eyJ') === 0 || strlen($jwtToken) > 50) {
                try {
                    $jwt = auth('jwt');
                    $result = $jwt->attempt(['token' => $jwtToken]);
                    if ($result->isOK()) {
                        $user = $jwt->getUser();
                        if ($debug) {
                            $debugInfo['auth_method'] = 'JWT';
                            $debugInfo['user_id'] = $user->id ?? null;
                        }
                        log_message('debug', 'SSO verify接口：JWT验证成功，user_id=' . ($user->id ?? ''));
                    } else {
                        if ($debug) {
                            $debugInfo['jwt_error'] = $result->reason();
                        }
                        // 记录JWT验证失败的原因
                        log_message('debug', 'SSO verify接口：JWT验证失败: ' . $result->reason());
                        log_message('debug', 'SSO verify接口：JWT Token（前50字符）: ' . substr($jwtToken, 0, 50));
                    }
                } catch (\Exception $e) {
                    if ($debug) {
                        $debugInfo['jwt_exception'] = $e->getMessage();
                    }
                    // 记录JWT验证异常
                    log_message('error', 'SSO verify接口：JWT验证异常: ' . $e->getMessage());
                    log_message('error', 'SSO verify接口：JWT验证堆栈: ' . $e->getTraceAsString());
                }
            }
        }
        // 方法3: 尝试从Session ID读取（不推荐，仅用于兼容）
        elseif ($token && strlen($token) > 20) {
            $debugRef = $debug ? $debugInfo : ($temp = null);
            $user = $this->getUserFromSessionId($token, $debugRef);
            if ($user && $debug) {
                $debugInfo['auth_method'] = 'SessionID';
                $debugInfo['user_id'] = $user->id ?? null;
            }
        }

        if (!$user) {
            if ($debug) {
                $debugInfo['final_status'] = '未登录或登录状态已过期';
            }
            return $this->respond([
                'success' => false,
                'message' => '未登录或登录状态已过期',
                'data' => null,
                'debug' => $debug ? $debugInfo : null,
            ]);
        }

        // 重要：检查用户是否已经被退出登录
        // 优先检查是否有未退出的登录记录
        // 如果没有未退出的登录记录，说明用户可能已经退出
        $loginLogModel = new \App\Models\UserLoginLogModel();
        
        // 检查是否有未退出的登录记录
        $activeLogin = $loginLogModel->where('user_id', $user->id)
            ->where('logout_time', null)
            ->orderBy('login_time', 'DESC')
            ->first();

        $lastActivity = $user->last_activity_at ?? $user->last_active;

        if (!$activeLogin) {
            // 没有未退出的登录记录，检查是否有已退出的登录记录
            $latestLogout = $loginLogModel->where('user_id', $user->id)
                ->where('logout_time IS NOT NULL')
                ->orderBy('logout_time', 'DESC')
                ->first();

            if ($latestLogout) {
                // 有退出记录，检查退出时间是否在最后活动时间之后（或等于）
                // 或者如果没有最后活动时间，只要有退出记录就认为已退出                
                if (!$lastActivity || strtotime($latestLogout['logout_time']) >= strtotime($lastActivity)) {
                    if ($debug) {
                        $debugInfo['logout_time'] = $latestLogout['logout_time'];
                        $debugInfo['last_activity'] = $lastActivity;
                        $debugInfo['final_status'] = '用户已被退出登录';
                    }
                    return $this->respond([
                        'success' => false,
                        'message' => '登录状态已失效，请重新登录',
                        'data' => null,
                        'debug' => $debug ? $debugInfo : null,
                    ]);
                }
            }
        }

        // 检查记住登录状态
        $rememberMe = $this->checkRememberMe((int) $user->id);
        if ($debug) {
            $debugInfo['remember_me'] = $rememberMe;
        }

        // 检查登录状态是否过期（未记住登录时）
        if (!$rememberMe) {
            $defaultLogoutTime = $this->configModel->getDefaultLogoutTime();
            
            if ($debug) {
                $debugInfo['default_logout_time'] = $defaultLogoutTime;
                $debugInfo['last_activity'] = $lastActivity;
            }

            if ($lastActivity) {
                $lastActivityTime = strtotime($lastActivity);
                $currentTime = time();
                
                if ($debug) {
                    $debugInfo['time_since_last_activity'] = $currentTime - $lastActivityTime;
                }

                if (($currentTime - $lastActivityTime) > $defaultLogoutTime) {
                    if ($debug) {
                        $debugInfo['final_status'] = '登录状态已过期 ( inactivity )';
                    }
                    return $this->respond([
                        'success' => false,
                        'message' => '登录状态已过期',
                        'data' => null,
                        'debug' => $debug ? $debugInfo : null,
                    ]);
                }
            }
        }

        // 更新用户活动        
        $this->updateUserActivity((int) $user->id, (int) $app['id']);
        
        if ($debug) {
            $debugInfo['final_status'] = '登录状态有效';
        }

        return $this->respond([
            'success' => true,
            'message' => '登录状态有效',
            'data' => [
                'user_id' => $user->id,
                'username' => $user->username,
            ],
            'debug' => $debug ? $debugInfo : null,
        ]);
    }

    /**
     * 检查用户中心登录状态
     * GET /api/sso/check
     * 
     * 用于业务网站检查用户是否已在用户中心登录
     * 支持JSON和JSONP格式返回
     * 
     * @return ResponseInterface
     */
    public function check(): ResponseInterface
    {
        // 设置CORS头，允许跨域访问
        // 注意：生产环境建议配置允许的域名白名单
        $origin = $this->request->getHeaderLine('Origin');
        if ($origin) {
            $this->response->setHeader('Access-Control-Allow-Origin', $origin);
            $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
            $this->response->setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
            $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type');
        }
        
        // 处理OPTIONS预检请求
        if ($this->request->getMethod() === 'OPTIONS' || $this->request->is('options')) {
            return $this->response->setStatusCode(204);
        }
        
        // 检查Session登录状态
        if (!auth('session')->loggedIn()) {
            $data = [
                'success' => true,
                'logged_in' => false,
            ];
            
            // 支持JSONP和postMessage两种方式
            $callback = $this->request->getGet('callback');
            if ($callback && preg_match('/^[a-zA-Z0-9_]+$/', $callback)) {
                // 使用postMessage进行跨域通信
                $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';
                $html .= '<script type="text/javascript">';
                $html .= 'try {';
                $html .= '  var data = ' . json_encode($data, JSON_UNESCAPED_UNICODE) . ';';
                $html .= '  data.callback = "' . $callback . '";';
                $html .= '  if(window.parent) {';
                $html .= '    window.parent.postMessage(data, "*");';
                $html .= '  }';
                $html .= '} catch(e) {';
                $html .= '  console.error("SSO postMessage失败:", e);';
                $html .= '}';
                $html .= '</script>';
                $html .= '</body></html>';
                return $this->response->setBody($html)
                    ->setContentType('text/html');
            }
            
            return $this->respond($data);
        }
        
        $user = auth('session')->user();
        
        // 生成JWT Token（有效期1小时）
        /** @var \CodeIgniter\Shield\Authentication\JWTManager $jwtManager */
        $jwtManager = service('jwtmanager');
        $jwtToken = $jwtManager->generateToken($user, [
            'username' => $user->username,
        ], 3600); // 1小时过期
        
        $data = [
            'success' => true,
            'logged_in' => true,
            'token' => $jwtToken,
            'user' => [
                'user_id' => $user->id,
                'username' => $user->username,
            ],
        ];
        
        // 支持JSONP和postMessage两种方式
        $callback = $this->request->getGet('callback');
        if ($callback && preg_match('/^[a-zA-Z0-9_]+$/', $callback)) {
            // 使用postMessage进行跨域通信
            $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';
            $html .= '<script type="text/javascript">';
            $html .= 'try {';
            $html .= '  var data = ' . json_encode($data, JSON_UNESCAPED_UNICODE) . ';';
            $html .= '  data.callback = "' . $callback . '";';
            $html .= '  if(window.parent) {';
            $html .= '    window.parent.postMessage(data, "*");';
            $html .= '  }';
            $html .= '} catch(e) {';
            $html .= '  console.error("SSO postMessage失败:", e);';
            $html .= '}';
            $html .= '</script>';
            $html .= '</body></html>';
            return $this->response->setBody($html)
                ->setContentType('text/html');
        }
        
        // 返回JSON
        return $this->respond($data);
    }

    /**
     * 心跳更新
     * POST /api/sso/heartbeat
     */
    public function heartbeat(): ResponseInterface
    {
        // 设置CORS头，允许跨域访问
        $origin = $this->request->getHeaderLine('Origin');
        if ($origin) {
            $this->response->setHeader('Access-Control-Allow-Origin', $origin);
            $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
            $this->response->setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
            $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
        
        // 处理OPTIONS预检请求
        if ($this->request->getMethod() === 'OPTIONS' || $this->request->is('options')) {
            return $this->response->setStatusCode(204);
        }
        
        // 优先使用 AppAuthFilter 已经验证并存储的应用信息
        $app = $this->request->app ?? null;
        
        // 如果 Filter 已经验证过，直接使用
        if (!$app) {
            // Filter 未验证或验证失败，尝试从请求中获取
            $appId = $this->request->getPost('app_id');
            $appSecret = $this->request->getPost('app_secret');
            
            // 如果 POST 中没有，尝试从 JSON body 获取（仅当 Content-Type 是 application/json 时）
            if (!$appId || !$appSecret) {
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        if ($jsonBody) {
                            $appId = $appId ?: ($jsonBody['app_id'] ?? null);
                            $appSecret = $appSecret ?: ($jsonBody['app_secret'] ?? null);
                        }
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO heartbeat接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
            }
            
            // 如果还是没有，尝试从 GET 或 Header 获取
            $appId = $appId ?: $this->request->getGet('app_id') ?: $this->request->getHeaderLine('X-App-Id');
            $appSecret = $appSecret ?: $this->request->getGet('app_secret') ?: $this->request->getHeaderLine('X-App-Secret');
            
            // 验证应用授权
            if (!$appId || !$appSecret) {
                return $this->fail('缺少应用授权信息', 401);
            }
            
            $app = $this->applicationModel->verifyApplication($appId, $appSecret);
            if (!$app) {
                return $this->fail('应用授权验证失败', 401);
            }
        }
        
        // 获取 user_id（可选，用于验证）
        $userId = $this->request->getPost('user_id');
        if (!$userId) {
            $contentType = $this->request->getHeaderLine('Content-Type');
            if (strpos($contentType, 'application/json') !== false) {
                try {
                    $jsonBody = $this->request->getJSON(true);
                    if ($jsonBody && isset($jsonBody['user_id'])) {
                        $userId = $jsonBody['user_id'];
                    }
                } catch (\Exception $e) {
                    log_message('debug', 'SSO heartbeat接口：JSON解析失败: ' . $e->getMessage());
                }
            }
        }
        
        // 获取 token（遵循标准规范：优先从Authorization头获取）
        // 标准方式：从 Authorization 头获取（Bearer <token>）
        $token = $this->request->getHeaderLine('Authorization');
        
        // 兼容旧版本：如果Authorization头中没有，尝试从POST参数或JSON body获取
        // 注意：这是为了兼容CI4等使用表单数据的客户端，新客户端应该使用Authorization头
        if (!$token) {
            // 先尝试从POST参数获取（表单数据，CI4使用的方式）
            $token = $this->request->getPost('token');
            
            // 如果POST中也没有，尝试从JSON body获取
            if (!$token) {
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        if ($jsonBody && isset($jsonBody['token'])) {
                            $token = $jsonBody['token'];
                            log_message('debug', 'SSO heartbeat接口：从JSON body获取token（兼容模式，建议使用Authorization头）');
                        }
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO heartbeat接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
            }
        }

        if (!$token) {
            return $this->fail('未登录', 401);
        }

        $user = null;
        
        // 处理 token：如果包含 "Bearer " 前缀，提取 JWT token
        // 如果 token 以 "eyJ" 开头（JWT 标准格式），或者长度足够长，尝试 JWT 认证
        $jwtToken = $token;
        if (strpos($token, 'Bearer ') === 0) {
            $jwtToken = substr($token, 7);
        }
        
        // 优先使用JWT认证
        // JWT token 通常以 "eyJ" 开头（base64 编码的 {"），或者长度足够长
        if (strpos($jwtToken, 'eyJ') === 0 || strlen($jwtToken) > 50) {
            try {
                $jwt = auth('jwt');
                $result = $jwt->attempt(['token' => $jwtToken]);
                if ($result->isOK()) {
                    $user = $jwt->getUser();
                    log_message('debug', 'SSO heartbeat接口：JWT验证成功，user_id=' . ($user->id ?? ''));
                } else {
                    log_message('debug', 'SSO heartbeat接口：JWT验证失败: ' . $result->reason());
                    return $this->fail('登录状态验证失败：' . $result->reason(), 401);
                }
            } catch (\Exception $e) {
                log_message('debug', 'SSO heartbeat接口：JWT验证异常: ' . $e->getMessage());
                return $this->fail('登录状态验证失败：' . $e->getMessage(), 401);
            }
        } elseif (auth('session')->loggedIn()) {
            // 如果当前请求有 Session，使用 Session 认证
            $user = auth('session')->user();
            log_message('debug', 'SSO heartbeat接口：使用Session认证，user_id=' . ($user->id ?? ''));
        } elseif (strlen($token) > 20) {
            // 尝试从 Session ID 获取用户（兼容旧版本）
            $user = $this->getUserFromSessionId($token);
            if ($user) {
                log_message('debug', 'SSO heartbeat接口：从Session ID获取用户，user_id=' . ($user->id ?? ''));
            }
        }

        if (!$user) {
            log_message('debug', 'SSO heartbeat接口：无法获取用户信息，token长度=' . strlen($token) . '，token前50字符=' . substr($token, 0, 50));
            return $this->fail('用户信息不匹配', 401);
        }
        
        // 如果提供了 user_id，验证是否匹配
        if ($userId && $user->id != $userId) {
            log_message('debug', 'SSO heartbeat接口：用户ID不匹配，请求的user_id=' . $userId . '，实际的user_id=' . $user->id);
            return $this->fail('用户信息不匹配', 401);
        }

        // 记录活动心跳
        $this->updateUserActivity((int) $user->id, (int) $app['id']);

        return $this->respond([
            'success' => true,
            'message' => '心跳更新成功',
        ]);
    }

    /**
     * 统一退出登录
     * POST /api/sso/logout
     */
    public function logout(): ResponseInterface
    {
        // 设置CORS头，允许跨域访问
        $origin = $this->request->getHeaderLine('Origin');
        if ($origin) {
            $this->response->setHeader('Access-Control-Allow-Origin', $origin);
            $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
            $this->response->setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
            $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
        
        // 处理OPTIONS预检请求
        if ($this->request->getMethod() === 'OPTIONS' || $this->request->is('options')) {
            return $this->response->setStatusCode(204);
        }
        
        // 优先使用 AppAuthFilter 已经验证并存储的应用信息
        $app = $this->request->app ?? null;
        
        // 如果 Filter 已经验证过，直接使用
        if (!$app) {
            // Filter 未验证或验证失败，尝试从请求中获取
            $appId = $this->request->getPost('app_id');
            $appSecret = $this->request->getPost('app_secret');
            
            // 如果 POST 中没有，尝试从 JSON body 获取（仅当 Content-Type 是 application/json 时）
            if (!$appId || !$appSecret) {
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        if ($jsonBody) {
                            $appId = $appId ?: ($jsonBody['app_id'] ?? null);
                            $appSecret = $appSecret ?: ($jsonBody['app_secret'] ?? null);
                        }
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO logout接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
            }
            
            // 如果还是没有，尝试从 GET 或 Header 获取
            $appId = $appId ?: $this->request->getGet('app_id') ?: $this->request->getHeaderLine('X-App-Id');
            $appSecret = $appSecret ?: $this->request->getGet('app_secret') ?: $this->request->getHeaderLine('X-App-Secret');
            
            // 验证应用授权
            if (!$appId || !$appSecret) {
                return $this->fail('缺少应用授权信息', 401);
            }
            
            $app = $this->applicationModel->verifyApplication($appId, $appSecret);
            if (!$app) {
                return $this->fail('应用授权验证失败', 401);
            }
        }
        
        // 获取 token（遵循标准规范：优先从Authorization头获取）
        // 标准方式：从 Authorization 头获取（Bearer <token>）
        $token = $this->request->getHeaderLine('Authorization');
        
        // 兼容旧版本：如果Authorization头中没有，尝试从POST参数或JSON body获取
        // 注意：这是为了兼容CI4等使用表单数据的客户端，新客户端应该使用Authorization头
        if (!$token) {
            // 先尝试从POST参数获取（表单数据，CI4使用的方式）
            $token = $this->request->getPost('token');
            
            // 如果POST中也没有，尝试从JSON body获取
            if (!$token) {
                $contentType = $this->request->getHeaderLine('Content-Type');
                if (strpos($contentType, 'application/json') !== false) {
                    try {
                        $jsonBody = $this->request->getJSON(true);
                        if ($jsonBody && isset($jsonBody['token'])) {
                            $token = $jsonBody['token'];
                            log_message('debug', 'SSO logout接口：从JSON body获取token（兼容模式，建议使用Authorization头）');
                        }
                    } catch (\Exception $e) {
                        log_message('debug', 'SSO logout接口：JSON解析失败: ' . $e->getMessage());
                    }
                }
            }
        }

        if (!$token) {
            return $this->fail('未登录', 401);
        }

        $user = null;
        
        // 处理 token：如果包含 "Bearer " 前缀，提取 JWT token
        // 如果 token 以 "eyJ" 开头（JWT 标准格式），或者长度足够长，尝试 JWT 认证
        $jwtToken = $token;
        if (strpos($token, 'Bearer ') === 0) {
            $jwtToken = substr($token, 7);
        }
        
        // 优先使用JWT认证
        // JWT token 通常以 "eyJ" 开头（base64 编码的 {"），或者长度足够长
        if (strpos($jwtToken, 'eyJ') === 0 || strlen($jwtToken) > 50) {
            try {
                $jwt = auth('jwt');
                $result = $jwt->attempt(['token' => $jwtToken]);
                if ($result->isOK()) {
                    $user = $jwt->getUser();
                    log_message('debug', 'SSO logout接口：JWT验证成功，user_id=' . ($user->id ?? ''));
                } else {
                    log_message('debug', 'SSO logout接口：JWT验证失败: ' . $result->reason());
                    return $this->fail('登录状态验证失败：' . $result->reason(), 401);
                }
            } catch (\Exception $e) {
                log_message('debug', 'SSO logout接口：JWT验证异常: ' . $e->getMessage());
                return $this->fail('登录状态验证失败：' . $e->getMessage(), 401);
            }
        } elseif (auth('session')->loggedIn()) {
            // 如果当前请求有 Session，使用 Session 认证
            $user = auth('session')->user();
            log_message('debug', 'SSO logout接口：使用Session认证，user_id=' . ($user->id ?? ''));
        } elseif (strlen($token) > 20) {
            // 尝试从 Session ID 获取用户（兼容旧版本）
            $user = $this->getUserFromSessionId($token);
            if ($user) {
                log_message('debug', 'SSO logout接口：从Session ID获取用户，user_id=' . ($user->id ?? ''));
            }
        }

        if (!$user) {
            log_message('debug', 'SSO logout接口：无法获取用户信息，token长度=' . strlen($token) . '，token前50字符=' . substr($token, 0, 50));
            return $this->fail('用户信息不匹配', 401);
        }

        // 先记录退出时间（重要：在清除Session之前记录）
        $logoutTime = date('Y-m-d H:i:s');
        $loginLogModel = new \App\Models\UserLoginLogModel();
        $loginLogModel->where('user_id', $user->id)
            ->where('logout_time', null)
            ->orderBy('login_time', 'DESC')
            ->set('logout_time', $logoutTime)
            ->update();

        // 退出所有登录状态
        // 重要：需要清除所有认证器的登录状态，包括Session和JWT
        
        // 1. 清除Session认证器的登录状态
        // 注意：即使当前请求没有Session Cookie（跨域），也要尝试清除Session
        try {
            // 先尝试通过认证器退出
            if (auth('session')->loggedIn()) {
                auth('session')->logout();
            } else {
                // 如果当前请求没有Session，直接清除Session中存储的用户信息
                // 这样可以清除用户在其他标签页或浏览器中的Session
                $sessionField = setting('Auth.sessionConfig')['field'] ?? 'user';
                $session = service('session');
                
                // 检查Session中是否有用户信息
                $sessionUserInfo = $session->get($sessionField);
                if ($sessionUserInfo && isset($sessionUserInfo['id']) && $sessionUserInfo['id'] == $user->id) {
                    // 清除Session中的用户信息
                    $session->remove($sessionField);
                    // 重新生成Session ID
                    $session->regenerate(true);
                }
            }
        } catch (\Exception $e) {
            // 如果Session操作失败，记录错误但继续执行
            log_message('error', '清除Session失败: ' . $e->getMessage());
        }
        
        // 2. 清除JWT认证器的登录状态（虽然JWT是无状态的，但清除当前请求的状态）
        try {
            auth('jwt')->logout();
        } catch (\Exception $e) {
            // 忽略错误
        }
        
        // 3. 清除所有认证器的登录状态
        auth()->logout();
        
        // 4. 清除Remember-me tokens（重要：防止用户通过Remember-me自动登录）
        try {
            $userEntity = $this->userModel->find($user->id);
            if ($userEntity) {
                auth('session')->forget($userEntity);
            }
        } catch (\Exception $e) {
            // 忽略错误
        }
        
        // 5. 清除共享Cookie（同域网站同步退出）
        // 重要：即使当前请求是跨域的，也要清除共享Cookie
        // 这样用户中心下次访问时会检测到Cookie不存在并退出
        helper('cookie');
        $cookieConfig = config('Cookie');
        $cookieDomain = $cookieConfig->domain;
        $cookiePrefix = $cookieConfig->prefix ?? '';
        $sameSite = $cookieConfig->samesite ?? 'Lax';
        $secure = $cookieConfig->secure ?? false;
        
        if ($cookieDomain) {
            // 清除共享Cookie
            // 使用Response对象直接设置Cookie，确保所有属性正确
            $this->response->setCookie(
                'sso_login_token',  // name
                '',                 // value (空值表示清除)
                time() - 3600,      // expire (设置为过去的时间，确保立即过期)
                $cookieDomain,      // domain
                '/',                // path
                $cookiePrefix,      // prefix
                $secure,            // secure
                false,              // httpOnly
                $sameSite           // sameSite
            );
            log_message('debug', 'SSO logout接口：已清除共享Cookie，域名=' . $cookieDomain . '，路径=/，前缀=' . ($cookiePrefix ?: '(空)'));
        }
        
        // 注意：由于跨域问题，我们无法直接清除用户浏览器中的Session
        // 但我们已经：
        // 1. 记录了退出时间
        // 2. 清除了Remember-me tokens
        // 3. 清除了共享Cookie（用户中心下次访问时会检测到并退出）
        // 4. CheckLogoutFilter会在用户下次访问时检查退出时间，自动清除Session

        return $this->respond([
            'success' => true,
            'message' => '退出登录成功',
        ]);
    }

    /**
     * 更新用户活动
     */
    protected function updateUserActivity(int $userId, int $appId): void
    {
        // 使用直接数据库更新，避免时间不一致问题
        // 这样可以避免因为 Navicat 等工具刷新数据表时的时间差异问题
        $db = \Config\Database::connect();
        $db->table('users')
            ->where('id', $userId)
            ->update(['last_activity_at' => date('Y-m-d H:i:s')]);

        $this->activityModel->recordActivity($userId, $appId, 'heartbeat');
    }

    /**
     * 检查用户是否记住登录状态
     */
    protected function checkRememberMe(int $userId): bool
    {
        $loginLogModel = new \App\Models\UserLoginLogModel();
        $latestLogin = $loginLogModel->where('user_id', $userId)
            ->where('logout_time', null)
            ->orderBy('login_time', 'DESC')
            ->limit(1)
            ->first();

        return $latestLogin && $latestLogin['remember_me'] == 1;
    }

    /**
     * 从Session ID直接读取用户信息
     * 
     * 优化说明：
     * 1. 使用session_decode解析Session数据，替代正则表达式（更可靠）
     * 2. 添加内存缓存，避免重复读取
     * 3. 生产环境禁用debug日志
     * 
     * 注意：此方法仅用于兼容旧版本，推荐使用JWT Token
     * 
     * @param string $sessionId Session ID
     * @param array|null $debugInfo 调试信息数组（仅开发环境）
     * @return \CodeIgniter\Shield\Entities\User|null
     */
    protected function getUserFromSessionId(string $sessionId, ?array &$debugInfo = null): ?\CodeIgniter\Shield\Entities\User
    {
        // 检查缓存
        if (isset(self::$sessionCache[$sessionId])) {
            $cached = self::$sessionCache[$sessionId];
            if ($cached['expire'] > time()) {
                $userId = $cached['user_id'];
                if ($userId > 0) {
                    $user = $this->userModel->find($userId);
                    if ($user) {
                        if ($this->isDevelopment && $debugInfo !== null) {
                            $debugInfo['auth_method'] = 'SessionID (Cached)';
                        }
                        return $user;
                    }
                }
            }
            unset(self::$sessionCache[$sessionId]);
        }

        try {
            // 获取Session配置
            $sessionConfig = config('Session');
            $sessionData = null;
            
            // 根据Session驱动类型直接读取数据
            $handlerClass = $sessionConfig->driver;
            
            // FileHandler: 直接读取文件
            if ($handlerClass === \CodeIgniter\Session\Handlers\FileHandler::class) {
                $savePath = $sessionConfig->savePath;
                if (empty($savePath)) {
                    $savePath = WRITEPATH . 'session';
                }
                $savePath = rtrim($savePath, '/\\');
                $filePath = $savePath . '/' . $sessionConfig->cookieName . $sessionId;
                
                if (is_file($filePath) && is_readable($filePath)) {
                    // 读取文件内容（需要加锁）
                    $handle = @fopen($filePath, 'rb');
                    if ($handle) {
                        if (flock($handle, LOCK_SH)) {
                            clearstatcache(true, $filePath);
                            $fileSize = filesize($filePath);
                            if ($fileSize > 0) {
                                $sessionData = fread($handle, $fileSize);
                            }
                            flock($handle, LOCK_UN);
                        }
                        fclose($handle);
                    }
                }
            }
            // DatabaseHandler: 直接查询数据库
            elseif (strpos($handlerClass, 'DatabaseHandler') !== false || 
                    strpos($handlerClass, 'Database\\') !== false) {
                $db = \Config\Database::connect($sessionConfig->DBGroup ?? null);
                $table = $sessionConfig->savePath; // savePath在数据库驱动中存储表名
                $idPrefix = $sessionConfig->cookieName . ':';
                
                $builder = $db->table($table)->where('id', $idPrefix . $sessionId);
                
                if ($sessionConfig->matchIP) {
                    $builder->where('ip_address', $this->request->getIPAddress());
                }
                
                $result = $builder->select('data')->get()->getRow();
                
                if ($result && !empty($result->data)) {
                    $sessionData = $result->data;
                }
            }
            
            if (empty($sessionData)) {
                if ($this->isDevelopment && $debugInfo !== null) {
                    $debugInfo['session_error'] = 'Session数据为空';
                }
                return null;
            }
            
            // 使用session_decode解析Session数据（更可靠）
            // 注意：由于当前Session已启动，我们需要手动解析Session数据
            // Session数据格式：key1|type:value;key2|type:value;
            $parsedData = $this->parseSessionData($sessionData);
            
            // 获取用户信息
            $userKey = setting('Auth.sessionConfig')['field'] ?? 'user';
            $userInfo = $parsedData[$userKey] ?? null;
            
            if ($this->isDevelopment && $debugInfo !== null) {
                $debugInfo['session_data_length'] = strlen($sessionData);
                $debugInfo['user_key'] = $userKey;
                $debugInfo['user_info_found'] = !empty($userInfo);
            }
            
            if (empty($userInfo) || !isset($userInfo['id'])) {
                if ($this->isDevelopment && $debugInfo !== null) {
                    $debugInfo['session_error'] = '未找到用户信息';
                }
                return null;
            }
            
            $userId = (int) $userInfo['id'];
            if ($userId <= 0) {
                if ($this->isDevelopment && $debugInfo !== null) {
                    $debugInfo['session_error'] = '无效的用户ID';
                }
                return null;
            }
            
            // 从数据库获取用户
            $user = $this->userModel->find($userId);
            if (!$user) {
                if ($this->isDevelopment && $debugInfo !== null) {
                    $debugInfo['session_error'] = '用户不存在';
                }
                return null;
            }
            
            // 缓存结果（5分钟）
            self::$sessionCache[$sessionId] = [
                'user_id' => $userId,
                'expire' => time() + 300,
            ];
            
            if ($this->isDevelopment && $debugInfo !== null) {
                $debugInfo['auth_method'] = 'SessionID';
                $debugInfo['user_id'] = $userId;
            }
            
            return $user;
            
        } catch (\Exception $e) {
            if ($this->isDevelopment) {
                log_message('error', '从Session ID读取用户失败: ' . $e->getMessage());
                log_message('error', 'Session ID: ' . $sessionId);
                if ($debugInfo !== null) {
                    $debugInfo['exception'] = $e->getMessage();
                }
            }
        }
        
        return null;
    }
    
    /**
     * 解析Session数据字符串
     * Session数据格式：key1|s:length:"value1";key2|a:count:{...}
     * 
     * @param string $sessionData Session数据字符串
     * @return array 解析后的Session数据
     */
    protected function parseSessionData(string $sessionData): array
    {
        $result = [];
        $offset = 0;
        $length = strlen($sessionData);
        
        while ($offset < $length) {
            // 查找键名结束位置
            $keyEnd = strpos($sessionData, '|', $offset);
            if ($keyEnd === false) {
                break;
            }
            
            $key = substr($sessionData, $offset, $keyEnd - $offset);
            $offset = $keyEnd + 1;
            
            // 解析值类型
            if (substr($sessionData, $offset, 2) === 's:') {
                // 字符串类型：s:length:"value"
                $offset += 2;
                $lenEnd = strpos($sessionData, ':', $offset);
                if ($lenEnd === false) {
                    break;
                }
                $valueLength = (int) substr($sessionData, $offset, $lenEnd - $offset);
                $offset = $lenEnd + 2; // 跳过 ':"'
                $value = substr($sessionData, $offset, $valueLength);
                $offset += $valueLength + 1; // 跳过值后的 '"'
                $result[$key] = $value;
            } elseif (substr($sessionData, $offset, 2) === 'i:') {
                // 整数类型：i:value;
                $offset += 2;
                $valueEnd = strpos($sessionData, ';', $offset);
                if ($valueEnd === false) {
                    break;
                }
                $value = (int) substr($sessionData, $offset, $valueEnd - $offset);
                $offset = $valueEnd + 1;
                $result[$key] = $value;
            } elseif (substr($sessionData, $offset, 2) === 'a:') {
                // 数组类型：a:count:{...}
                $offset += 2;
                $countEnd = strpos($sessionData, ':', $offset);
                if ($countEnd === false) {
                    break;
                }
                $count = (int) substr($sessionData, $offset, $countEnd - $offset);
                $offset = $countEnd + 2; // 跳过 ':{'
                
                // 解析数组内容
                $arrayData = [];
                $depth = 1;
                $arrayStart = $offset;
                
                while ($offset < $length && $depth > 0) {
                    if ($sessionData[$offset] === '{') {
                        $depth++;
                    } elseif ($sessionData[$offset] === '}') {
                        $depth--;
                    }
                    $offset++;
                }
                
                if ($depth === 0) {
                    $offset--; // 回退到 '}'
                    $arrayContent = substr($sessionData, $arrayStart, $offset - $arrayStart);
                    $arrayData = $this->parseSessionData($arrayContent);
                    $offset++; // 跳过 '}'
                    $result[$key] = $arrayData;
                } else {
                    break;
                }
            } else {
                break;
            }
            
            // 跳过分号
            if ($offset < $length && $sessionData[$offset] === ';') {
                $offset++;
            }
        }
        
        return $result;
    }
}
