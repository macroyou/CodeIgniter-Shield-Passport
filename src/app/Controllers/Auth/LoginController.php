<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use CodeIgniter\Shield\Controllers\LoginController as ShieldLoginController;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UserLoginLogModel;
use App\Models\UserActivityModel;
use App\Models\UserModel;
use App\Services\VerificationCodeService;
use App\Libraries\AccountIdentifier;

/**
 * Extended Login Controller
 * 扩展Shield的登录控制器，添加登录日志和活动记录
 */
class LoginController extends ShieldLoginController
{
    protected VerificationCodeService $codeService;
    protected UserModel $userModel;
    protected UserLoginLogModel $loginLogModel;
    
    public function __construct()
    {
        $this->codeService = new VerificationCodeService();
        $this->userModel = model(UserModel::class);
        $this->loginLogModel = new UserLoginLogModel();
    }
    /**
     * Displays the form the login to the site.
     * 显示登录表单（使用自定义视图）
     *
     * @return RedirectResponse|string
     */
    public function loginView()
    {
        // 如果已登录，检查是否有redirect_url（快捷登录场景）
        if (auth()->loggedIn()) {
            $redirectUrl = $this->request->getGet('redirect_url');
            
            // 如果有redirect_url，说明可能是跨域网站的快捷登录
            if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                // 解析redirect_url，获取应用信息
                $parsedUrl = parse_url($redirectUrl);
                $host = $parsedUrl['host'] ?? '';
                
                // 查询应用信息，判断是否为跨域网站（login_type=2）
                $applicationModel = new \App\Models\ApplicationModel();
                $app = $applicationModel->like('callback_url', $host)
                    ->where('login_type', 2)
                    ->where('status', 1)
                    ->first();
                
                if ($app) {
                    // 跨域网站快捷登录：显示已登录状态和快捷登录按钮
                    $data['redirectUrl'] = $redirectUrl;
                    $data['appName'] = $app['app_name'];
                    $data['user'] = auth()->user();
                    return $this->view('auth/quick_login', $data);
                }
            }
            
            // 没有redirect_url或不是跨域网站，正常重定向
            return redirect()->to(config('Auth')->loginRedirect());
        }

        /** @var \CodeIgniter\Shield\Authentication\Authenticators\Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();

        // If an action has been defined, start it up.
        if ($authenticator->hasAction()) {
            return redirect()->route('auth-action-show');
        }

        // 使用自定义视图
        $data['redirectUrl'] = $this->request->getGet('redirect_url');
        return $this->view(setting('Auth.views')['login'],$data);
    }

    /**
     * Returns the rules that should be used for validation.
     * 重写验证规则，使用用户名而不是邮箱
     *
     * @return array<string, array<string, list<string>|string>>
     */
    protected function getValidationRules(): array
    {
        // 使用自定义的登录验证规则（从Validation.php配置中读取）
        $customRules = setting('Validation.login');
        
        if ($customRules !== null) {
            return $customRules;
        }

        // 如果没有自定义规则，返回使用用户名的规则
        $rules = new \CodeIgniter\Shield\Validation\ValidationRules();
        $passwordRules = $rules->getPasswordRules();
        
        /** @var \Config\Auth $authConfig */
        $authConfig = config('Auth');
        
        return [
            'username' => $authConfig->usernameValidationRules,
            'password' => $passwordRules,
        ];
    }

    /**
     * Attempts to log the user in.
     */
    public function loginAction(): RedirectResponse
    {
        $remember = (bool) $this->request->getPost('remember');
        $redirectUrl = $this->request->getPost('redirect_url');
        
        // 如果表单使用的是account字段（而不是username），需要转换为username
        // 因为Shield的默认登录验证期望username字段
        $account = $this->request->getPost('account');
        if ($account && !$this->request->getPost('username')) {
            // 将account字段转换为username字段，Shield会使用findByCredentials来处理多标识符登录
            // 注意：这里直接使用account作为username传递，因为UserModel的findByCredentials已经支持多标识符
            $_POST['username'] = $account;
            // 同时也要更新Request对象中的数据
            $this->request->setGlobal('post', array_merge($this->request->getPost(), ['username' => $account]));
        }

        // 调用父类方法进行登录
        $result = parent::loginAction();

        // 如果登录成功，记录登录日志和活动
        if (auth()->loggedIn()) {
            // 注意：必须在result返回之前设置Cookie，确保Cookie被包含在响应中
            // 如果result是RedirectResponse，需要将Cookie添加到这个响应对象中
            $user = auth()->user();
            $loginLogModel = new UserLoginLogModel();
            $activityModel = new UserActivityModel();

            // 记录登录日志
            $loginLogModel->insert([
                'user_id'    => $user->id,
                'app_id'     => null, // Web登录时app_id为null
                'login_ip'   => $this->request->getIPAddress(),
                'login_time' => date('Y-m-d H:i:s'),
                'remember_me' => $remember ? 1 : 0,
            ]);

            // 更新用户最后活动时间
            // 使用auth()->getProvider()获取UserModel，会自动使用配置的自定义UserModel
            $userModel = auth()->getProvider();
            $userModel->update($user->id, [
                'last_activity_at' => date('Y-m-d H:i:s'),
            ]);
            
            // 生成JWT Token用于共享Cookie（同域网站同步登录）
            /** @var \CodeIgniter\Shield\Authentication\JWTManager $jwtManager */
            $jwtManager = service('jwtmanager');
            $ttl = $remember ? 86400 * 30 : 3600; // 30天或1小时
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 设置共享Cookie（同域网站可以通过此Cookie同步登录）
            helper('cookie');
            $cookieDomain = config('Cookie')->domain; // 如 .sso.my
            
            log_message('debug', 'SSO登录：准备设置共享Cookie');
            log_message('debug', 'SSO登录：Cookie域名=' . ($cookieDomain ?: '(空)'));
            log_message('debug', 'SSO登录：Token长度=' . strlen($jwtToken));
            log_message('debug', 'SSO登录：Token过期时间=' . $ttl . '秒');
            
            if ($cookieDomain) {
                // 设置共享Cookie，包含JWT Token
                // 注意：HttpOnly设置为false，允许JavaScript读取（如果需要）
                // 但实际上Cookie主要是服务端使用，可以设置为true提高安全性
                // 注意：prefix设置为空字符串，避免Cookie名称被添加前缀
                // 注意：SameSite设置为Lax或None，允许跨站点访问（同域名不同子域名）
                $cookieConfig = config('Cookie');
                $cookiePrefix = $cookieConfig->prefix ?? '';
                
                // 对于同域网站，SameSite=Lax应该足够，因为是在同一主域名下
                // 如果仍然有问题，可以尝试设置为None（但需要Secure=true，即HTTPS）
                $sameSite = $cookieConfig->samesite ?? 'Lax';
                $secure = $cookieConfig->secure ?? false;
                
                // 使用Response对象直接设置Cookie，确保所有属性正确设置
                // 重要：如果result是RedirectResponse，需要在RedirectResponse上设置Cookie
                if ($result instanceof \CodeIgniter\HTTP\RedirectResponse) {
                    // RedirectResponse也是Response的子类，可以直接设置Cookie
                    $result->setCookie(
                        'sso_login_token',  // name
                        $jwtToken,          // value
                        time() + $ttl,      // expire (timestamp)
                        $cookieDomain,      // domain
                        '/',                // path
                        $cookiePrefix,      // prefix
                        $secure,            // secure
                        false,              // httpOnly (设置为false，允许JavaScript读取)
                        $sameSite           // sameSite
                    );
                    log_message('debug', 'SSO登录：Cookie已添加到RedirectResponse');
                } else {
                    // 普通Response对象
                    $response = service('response');
                    $response->setCookie(
                        'sso_login_token',  // name
                        $jwtToken,          // value
                        time() + $ttl,      // expire (timestamp)
                        $cookieDomain,      // domain
                        '/',                // path
                        $cookiePrefix,      // prefix
                        $secure,            // secure
                        false,              // httpOnly (设置为false，允许JavaScript读取)
                        $sameSite           // sameSite
                    );
                    log_message('debug', 'SSO登录：Cookie已添加到Response');
                }
                
                log_message('debug', 'SSO登录：共享Cookie已设置，域名=' . $cookieDomain . '，路径=/，前缀=' . ($cookiePrefix ?: '(空)') . '，过期时间=' . $ttl . '秒，SameSite=' . $sameSite . '，Secure=' . ($secure ? 'true' : 'false'));
                
                // 调试：检查Cookie是否真的被设置到响应中
                $responseToCheck = $result instanceof \CodeIgniter\HTTP\RedirectResponse ? $result : service('response');
                $cookieStore = $responseToCheck->getCookieStore();
                if ($cookieStore->has('sso_login_token', $cookiePrefix)) {
                    $cookie = $cookieStore->get('sso_login_token', $cookiePrefix);
                    log_message('debug', 'SSO登录：Cookie已添加到响应，完整信息=' . json_encode([
                        'name' => $cookie->getName(),
                        'domain' => $cookie->getDomain(),
                        'path' => $cookie->getPath(),
                        'sameSite' => $cookie->getSameSite(),
                        'secure' => $cookie->isSecure(),
                        'httpOnly' => $cookie->isHTTPOnly(),
                    ]));
                } else {
                    log_message('error', 'SSO登录：Cookie未正确添加到响应中！');
                }
            } else {
                log_message('warning', 'SSO登录：Cookie域名为空，无法设置共享Cookie！');
            }
        }

        // 如果有重定向URL（来自业务网站），需要判断是否为同域网站
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            // 解析redirect_url，获取域名
            $parsedUrl = parse_url($redirectUrl);
            $host = $parsedUrl['host'] ?? '';
            
            // 查询应用信息，判断是否为同域网站（login_type=1）
            $applicationModel = new \App\Models\ApplicationModel();
            $app = $applicationModel->like('callback_url', $host)
                ->where('status', 1)
                ->first();
            
            // 如果是同域网站（login_type=1），不需要重定向，共享Cookie已足够
            if ($app && isset($app['login_type']) && $app['login_type'] == 1) {
                log_message('debug', 'SSO登录：同域网站登录，共享Cookie已设置，无需重定向，redirect_url=' . $redirectUrl);
                // 同域网站通过共享Cookie自动同步，直接返回用户中心首页或原result
                return $result;
            }
            
            // 跨域网站（login_type=2）需要重定向并携带token
            log_message('debug', 'SSO登录：跨域网站登录，准备重定向并携带token，redirect_url=' . $redirectUrl);
            
            // 使用Shield的JWTManager生成JWT Token（推荐方式，更安全）
            /** @var \CodeIgniter\Shield\Authentication\JWTManager $jwtManager */
            $jwtManager = service('jwtmanager');
            
            // 设置Token过期时间（记住登录时更长）
            $ttl = $remember ? 86400 * 30 : 3600; // 30天或1小时
            
            // 生成JWT Token，包含用户名信息
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 将JWT Token附加到重定向URL
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'token=' . urlencode($jwtToken);
            
            // 创建新的重定向响应
            $newRedirect = redirect()->to($redirectUrl);
            
            // 重要：将从result中设置的Cookie复制到新的重定向响应中
            // 这样即使有redirectUrl，共享Cookie也不会丢失（虽然跨域网站不需要，但保持一致性）
            if ($result instanceof \CodeIgniter\HTTP\RedirectResponse) {
                $cookieStore = $result->getCookieStore();
                foreach ($cookieStore as $cookie) {
                    $newRedirect->setCookie($cookie);
                }
                log_message('debug', 'SSO登录：已将Cookie复制到redirect_url的重定向响应中');
            }
            
            return $newRedirect;
        }

        return $result;
    }

    /**
     * 快捷登录接口（跨域网站使用）
     * GET /auth/quick-login?redirect_url=xxx
     */
    public function quickLogin(): RedirectResponse
    {
        if (!auth()->loggedIn()) {
            return redirect()->to('login');
        }
        
        $redirectUrl = $this->request->getGet('redirect_url');
        if (!$redirectUrl || !filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            return redirect()->to('/');
        }
        
        $user = auth()->user();
        
        // 生成JWT Token
        /** @var \CodeIgniter\Shield\Authentication\JWTManager $jwtManager */
        $jwtManager = service('jwtmanager');
        $ttl = 3600; // 1小时
        $jwtToken = $jwtManager->generateToken($user, [
            'username' => $user->username,
        ], $ttl);
        
        // 重定向到业务网站，携带Token
        $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
        $redirectUrl .= $separator . 'token=' . urlencode($jwtToken);
        
        return redirect()->to($redirectUrl);
    }

    /**
     * Logs the current user out.
     */
    public function logoutAction(): RedirectResponse
    {
        $user = auth()->user();

        // 记录退出时间
        if ($user) {
            $loginLogModel = new UserLoginLogModel();
            $loginLogModel->where('user_id', $user->id)
                ->where('logout_time', null)
                ->orderBy('login_time', 'DESC')
                ->limit(1)
                ->set('logout_time', date('Y-m-d H:i:s'))
                ->update();
        }
        
        // 调用父类方法退出登录（先退出，再清除Cookie）
        $result = parent::logoutAction();
        
        // 清除共享Cookie（同域网站同步退出）
        // 注意：必须在调用父类方法之后清除Cookie，确保Cookie被添加到响应中
        helper('cookie');
        $cookieConfig = config('Cookie');
        $cookieDomain = $cookieConfig->domain;
        $cookiePrefix = $cookieConfig->prefix ?? '';
        $sameSite = $cookieConfig->samesite ?? 'Lax';
        $secure = $cookieConfig->secure ?? false;
        
            if ($cookieDomain) {
            // 清除共享Cookie
            // 注意：需要确保Cookie的所有属性（domain、path、prefix等）与设置时一致
            // 如果result是RedirectResponse，需要在RedirectResponse上设置Cookie
            if ($result instanceof \CodeIgniter\HTTP\RedirectResponse) {
                // RedirectResponse也是Response的子类，可以直接设置Cookie
                // 重要：设置过期时间为过去的时间（1小时前），确保Cookie立即过期
                $result->setCookie(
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
                log_message('debug', 'SSO退出：已清除共享Cookie（添加到RedirectResponse），域名=' . $cookieDomain . '，路径=/，前缀=' . ($cookiePrefix ?: '(空)') . '，过期时间=' . date('Y-m-d H:i:s', time() - 3600));
            } else {
                // 普通Response对象
                $response = service('response');
                $response->setCookie(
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
                log_message('debug', 'SSO退出：已清除共享Cookie（添加到Response），域名=' . $cookieDomain . '，路径=/，前缀=' . ($cookiePrefix ?: '(空)') . '，过期时间=' . date('Y-m-d H:i:s', time() - 3600));
            }
            
            // 调试：检查Cookie是否真的被设置到响应中
            $responseToCheck = $result instanceof \CodeIgniter\HTTP\RedirectResponse ? $result : service('response');
            $cookieStore = $responseToCheck->getCookieStore();
            if ($cookieStore->has('sso_login_token', $cookiePrefix)) {
                $cookie = $cookieStore->get('sso_login_token', $cookiePrefix);
                log_message('debug', 'SSO退出：Cookie已添加到响应，完整信息=' . json_encode([
                    'name' => $cookie->getName(),
                    'domain' => $cookie->getDomain(),
                    'path' => $cookie->getPath(),
                    'value' => $cookie->getValue() ? '(有值)' : '(空值-已清除)',
                    'expires' => $cookie->getExpiresTimestamp(),
                ]));
            } else {
                log_message('error', 'SSO退出：Cookie未正确添加到响应中！');
            }
        } else {
            log_message('warning', 'SSO退出：Cookie域名为空，无法清除共享Cookie！');
        }
        
        // 同步退出所有业务网站
        // 查询所有同域应用（login_type=1）和跨域应用（login_type=2）
        $applicationModel = new \App\Models\ApplicationModel();
        $sameDomainApps = $applicationModel->where('login_type', 1)
            ->where('status', 1)
            ->findAll();
        
        $crossDomainApps = $applicationModel->where('login_type', 2)
            ->where('status', 1)
            ->findAll();
        
        // 如果有同域应用，需要在退出页面中通过iframe通知
        if (!empty($sameDomainApps)) {
            // 将应用列表传递给退出页面，通过JavaScript通知
            session()->setFlashdata('sso_logout_apps', $sameDomainApps);
        }
        
        // 如果有跨域应用，也需要通知（虽然跨域网站无法通过iframe直接调用API，但可以通过其他方式通知）
        // 实际上，跨域网站的退出主要由跨域网站自己通过心跳接口检测
        // 但为了完整性，我们也可以记录到日志中
        if (!empty($crossDomainApps)) {
            log_message('debug', 'SSO退出：发现' . count($crossDomainApps) . '个跨域应用，跨域应用需要通过心跳接口自行检测退出状态');
        }

        return $result;
    }

    /**
     * 发送登录验证码
     * POST /auth/send-login-code
     */
    public function sendLoginCode(): ResponseInterface
    {
        $account = $this->request->getPost('account'); // 手机号或邮箱
        
        if (!$account) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '请输入手机号或邮箱',
            ])->setStatusCode(400);
        }
        
        // 自动识别账号类型
        $identifier = AccountIdentifier::identify($account);
        $type = $identifier['type']; // 'phone' 或 'email'
        
        try {
            // 检查用户是否存在（登录时用户必须已注册）
            $user = null;
            if ($type === 'phone') {
                $user = $this->userModel->findByPhone($account);
            } elseif ($type === 'email') {
                $user = $this->userModel->findByEmail($account);
            }
            
            if (!$user) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => '该' . ($type === 'phone' ? '手机号' : '邮箱') . '未注册',
                ])->setStatusCode(400);
            }
            
            // 生成并发送验证码
            $result = $this->codeService->generateCode($type, $account, 'login');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => '验证码已发送',
                'data' => [
                    'expires_in' => $result['expires_in'],
                ],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '发送验证码失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }

    /**
     * 验证码登录
     * POST /auth/login-by-code
     */
    public function loginByCode(): ResponseInterface
    {
        $account = $this->request->getPost('account'); // 手机号或邮箱
        $code = $this->request->getPost('code');
        $redirectUrl = $this->request->getPost('redirect_url') ?: $this->request->getGet('redirect_url');
        
        if (!$account || !$code) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '账号和验证码不能为空',
            ])->setStatusCode(400);
        }
        
        // 自动识别账号类型
        $identifier = AccountIdentifier::identify($account);
        $type = $identifier['type']; // 'phone' 或 'email'
        
        // 验证验证码
        if (!$this->codeService->verifyCode($type, $account, $code, 'login')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '验证码错误或已过期',
            ])->setStatusCode(400);
        }
        
        // 查找用户
        $user = null;
        if ($type === 'phone') {
            $user = $this->userModel->findByPhone($account);
        } elseif ($type === 'email') {
            $user = $this->userModel->findByEmail($account);
        }
        
        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '用户不存在',
            ])->setStatusCode(400);
        }
        
        try {
            // 自动登录
            $authenticator = auth('session')->getAuthenticator();
            $authenticator->startLogin($user);
            $authenticator->completeLogin($user);
            
            // 记录登录日志
            $this->loginLogModel->insert([
                'user_id' => $user->id,
                'app_id' => null,
                'login_ip' => $this->request->getIPAddress(),
                'login_time' => date('Y-m-d H:i:s'),
                'remember_me' => 0,
            ]);
            
            // 更新用户最后活动时间
            $this->userModel->update($user->id, [
                'last_activity_at' => date('Y-m-d H:i:s'),
            ]);
            
            // 生成JWT Token用于共享Cookie（同域网站同步登录）
            $jwtManager = service('jwtmanager');
            $ttl = 3600; // 1小时
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 设置共享Cookie（同域网站可以通过此Cookie同步登录）
            $this->setSsoLoginCookie($jwtToken, $ttl);
            
            // 如果有重定向URL（来自业务网站），需要判断是否为同域网站或跨域网站
            if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                // 解析redirect_url，获取域名
                $parsedUrl = parse_url($redirectUrl);
                $host = $parsedUrl['host'] ?? '';
                
                // 查询应用信息，判断是否为同域网站（login_type=1）还是跨域网站（login_type=2）
                $applicationModel = new \App\Models\ApplicationModel();
                $app = $applicationModel->like('callback_url', $host)
                    ->where('status', 1)
                    ->first();
                
                if ($app) {
                    if (isset($app['login_type']) && $app['login_type'] == 1) {
                        // 同域网站：通过共享Cookie自动同步，返回JSON，前端重定向到redirect_url
                        log_message('debug', 'SSO验证码登录：同域网站登录，共享Cookie已设置，redirect_url=' . $redirectUrl);
                        return $this->response->setJSON([
                            'success' => true,
                            'message' => '登录成功',
                            'data' => [
                                'user' => [
                                    'id' => $user->id,
                                    'username' => $user->username,
                                ],
                                'token' => $jwtToken,
                                'redirect_url' => $redirectUrl, // 返回redirect_url供前端使用
                            ],
                        ]);
                    } elseif (isset($app['login_type']) && $app['login_type'] == 2) {
                        // 跨域网站：需要重定向并携带token
                        log_message('debug', 'SSO验证码登录：跨域网站登录，准备重定向并携带token，redirect_url=' . $redirectUrl);
                        
                        // 将JWT Token附加到重定向URL
                        $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
                        $redirectUrl .= $separator . 'token=' . urlencode($jwtToken);
                        
                        // 重定向到跨域网站
                        return redirect()->to($redirectUrl);
                    }
                }
            }
            
            // 没有redirect_url或不是业务网站，返回JSON响应（session cookie 已经在 startLogin 中通过 session()->regenerate() 设置）
            return $this->response->setJSON([
                'success' => true,
                'message' => '登录成功',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                    ],
                    'token' => $jwtToken,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '登录失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
    
    /**
     * 设置SSO登录共享Cookie
     * @param string $jwtToken JWT Token
     * @param int $ttl 过期时间（秒）
     * @return ResponseInterface
     */
    protected function setSsoLoginCookie(string $jwtToken, int $ttl): ResponseInterface
    {
        helper('cookie');
        $cookieDomain = config('Cookie')->domain; // 如 .sso.my
        
        if ($cookieDomain) {
            $cookieConfig = config('Cookie');
            $cookiePrefix = $cookieConfig->prefix ?? '';
            $sameSite = $cookieConfig->samesite ?? 'Lax';
            $secure = $cookieConfig->secure ?? false;
            
            // 设置共享Cookie
            $this->response->setCookie(
                'sso_login_token',  // name
                $jwtToken,          // value
                time() + $ttl,      // expire (timestamp)
                $cookieDomain,      // domain
                '/',                // path
                $cookiePrefix,      // prefix
                $secure,            // secure
                false,              // httpOnly (设置为false，允许JavaScript读取)
                $sameSite           // sameSite
            );
        }
        
        return $this->response;
    }
}

