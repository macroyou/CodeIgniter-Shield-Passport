<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Shield认证路由
// 排除login、register和logout路由，使用自定义控制器
// 检查auth服务是否可用（避免在迁移时出错）
try {
    $auth = service('auth');
    if ($auth !== null) {
        // 排除login、register和logout路由，使用自定义控制器
        $auth->routes($routes, ['except' => ['login', 'register', 'logout']]);
    }
} catch (\Exception $e) {
    // 在迁移等场景下，auth服务可能尚未初始化，忽略错误
}

// 使用扩展的登录、注册和退出控制器（必须在Shield路由之后定义，以覆盖默认路由）
$routes->group('', ['namespace' => 'App\Controllers\Auth'], static function ($routes) {
    $routes->get('login', 'LoginController::loginView', ['as' => 'login']);
    $routes->post('login', 'LoginController::loginAction');
    $routes->get('register', 'RegisterController::registerView', ['as' => 'register']);
    $routes->post('register', 'RegisterController::registerAction');
    $routes->get('logout', 'LoginController::logoutAction', ['as' => 'logout']);
    $routes->get('quick-login', 'LoginController::quickLogin', ['as' => 'quick-login']); // 快捷登录接口
    
    // 注册相关路由（手机号和邮箱注册）
    $routes->post('auth/send-register-code', 'RegisterController::sendRegisterCode');
    $routes->post('auth/register-by-phone', 'RegisterController::registerByPhone');
    $routes->post('auth/register-by-email', 'RegisterController::registerByEmail');
    
    // 登录相关路由（验证码登录）
    $routes->post('auth/send-login-code', 'LoginController::sendLoginCode');
    $routes->post('auth/login-by-code', 'LoginController::loginByCode');
    
    // 找回密码相关路由
    $routes->get('auth/reset-password', 'ResetPasswordController::resetPasswordView', ['as' => 'reset-password']); // 找回密码页面
    $routes->post('auth/send-reset-code', 'ResetPasswordController::sendResetCode');
    $routes->post('auth/reset-password', 'ResetPasswordController::resetPassword');
});

// SSO API路由
$routes->group('api/sso', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    // 登录状态检查接口（公开接口，不需要认证）
    $routes->get('check', 'SsoApiController::check', ['as' => 'api.sso.check']);
    
    // 其他接口需要应用授权，但需要支持CORS（包括OPTIONS预检请求）
    $routes->group('', ['filter' => 'app-auth'], static function ($routes) {
        // 支持OPTIONS预检请求
        $routes->options('verify', 'SsoApiController::verify');
        $routes->options('heartbeat', 'SsoApiController::heartbeat');
        $routes->options('logout', 'SsoApiController::logout');
        
        $routes->post('verify', 'SsoApiController::verify', ['as' => 'api.sso.verify']);
        $routes->post('heartbeat', 'SsoApiController::heartbeat', ['as' => 'api.sso.heartbeat']);
        $routes->post('logout', 'SsoApiController::logout', ['as' => 'api.sso.logout']);
    });
});

// 前端API路由（JWT认证）
$routes->group('api/auth', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    $routes->post('register', 'AuthApiController::register', ['as' => 'api.auth.register']);
    $routes->post('login', 'AuthApiController::login', ['as' => 'api.auth.login']);
    
    // 支持OPTIONS预检请求（必须在JWT filter之前）
    $routes->options('user', 'AuthApiController::user');
    $routes->options('refresh', 'AuthApiController::refresh');
    $routes->options('logout', 'AuthApiController::logout');
    
    $routes->get('user', 'AuthApiController::user', ['as' => 'api.auth.user', 'filter' => 'jwt']);
    $routes->post('refresh', 'AuthApiController::refresh', ['as' => 'api.auth.refresh', 'filter' => 'jwt']);
    $routes->post('logout', 'AuthApiController::logout', ['as' => 'api.auth.logout', 'filter' => 'jwt']);
});
