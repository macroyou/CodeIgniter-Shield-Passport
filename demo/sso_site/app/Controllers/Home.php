<?php

namespace App\Controllers;

use App\Libraries\UserCenterClient;

class Home extends BaseController
{
    
    protected $userCenter;
    
    public function __construct()
    {
        $this->userCenter = new UserCenterClient();
    }

    public function index(): string
    {
        // 检查登录状态
        // 优先使用JWT Token
        $token = session()->get('user_token');
        
        // 兼容旧版本：如果没有JWT Token，尝试使用Session ID
        if (!$token) {
            $token = session()->get('user_center_session_id');
        }
        
        // 如果有Token，添加Bearer前缀（如果是JWT Token）
        if ($token && strpos($token, 'Bearer ') !== 0 && !session()->get('user_center_session_id')) {
            $token = 'Bearer ' . $token;
        }
        
        $userInfo = $this->userCenter->verifyLogin($token);

        if (!$userInfo) {
            //未登录用户，显示为游客
            $data = [
                'is_login'=>0,
                'user' => '未登录的游客',
            ];
            // // 未登录，跳转到用户中心登录
            // // 注意：redirect_url应该指向登录回调页面，而不是当前页面
            // $redirectUrl = site_url('auth/loginback') . '?redirect_url=' . urlencode(current_url());
            // $loginUrl = getenv('USER_CENTER_API_URL') . '/login?redirect_url=' . urlencode($redirectUrl);
            // return redirect()->to($loginUrl);
        }else{
            // 已登录，显示页面
            $data = [
                'is_login' => 1,
                'user' => $userInfo['username'].'(ID:'.$userInfo['user_id'].')',
            ];
        }
        
        return view('welcome_sso', $data);
    }


}
