<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// 登录回调路由（处理从用户中心登录成功后重定向回来的请求）
$routes->get('auth/loginback', 'Auth::loginback', ['as' => 'auth.loginback']);
$routes->post('auth/sso-callback', 'Auth::ssoCallback', ['as' => 'auth.ssoCallback']);
$routes->get('auth/logout', 'Auth::logout', ['as' => 'auth.logout']);
