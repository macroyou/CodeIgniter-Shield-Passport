<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use CodeIgniter\Shield\Controllers\RegisterController as ShieldRegisterController;
use CodeIgniter\HTTP\RedirectResponse;
use App\Models\UserLoginLogModel;

/**
 * Extended Register Controller
 * 扩展Shield的注册控制器，添加注册后的处理逻辑
 */
class RegisterController extends ShieldRegisterController
{
    /**
     * Displays the registration form.
     * 显示注册表单（使用自定义视图）
     *
     * @return RedirectResponse|string
     */
    public function registerView()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->registerRedirect());
        }

        // Check if registration is allowed
        if (! setting('Auth.allowRegistration')) {
            return redirect()->back()->withInput()
                ->with('error', lang('Auth.registerDisabled'));
        }

        /** @var \CodeIgniter\Shield\Authentication\Authenticators\Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();

        // If an action has been defined, start it up.
        if ($authenticator->hasAction()) {
            return redirect()->route('auth-action-show');
        }

        // 使用自定义视图
        return $this->view(setting('Auth.views')['register']);
    }

    /**
     * Attempts to register the user.
     */
    public function registerAction(): RedirectResponse
    {
        // 调用父类方法进行注册
        $result = parent::registerAction();

        // 如果注册成功，记录登录日志
        if (auth()->loggedIn()) {
            $user = auth()->user();
            $loginLogModel = new UserLoginLogModel();

            // 记录登录日志（注册后自动登录）
            $loginLogModel->insert([
                'user_id'    => $user->id,
                'app_id'     => null, // Web注册时app_id为null
                'login_ip'   => $this->request->getIPAddress(),
                'login_time' => date('Y-m-d H:i:s'),
                'remember_me' => 0, // 注册时默认不记住登录状态
            ]);

            // 更新用户最后活动时间
            // 使用auth()->getProvider()获取UserModel，会自动使用配置的自定义UserModel
            $userModel = auth()->getProvider();
            $userModel->update($user->id, [
                'last_activity_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $result;
    }
}

