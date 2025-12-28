<?= $this->extend('layout') ?>

<?= $this->section('title') ?>用户登录<?= $this->endSection() ?>

<?= $this->section('main') ?>
<div class="container d-flex justify-content-center p-5">
    <div class="card col-12 col-md-5 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-5 text-center">用户登录</h5>

            <?php if (session('error') !== null) : ?>
                <div class="alert alert-danger" role="alert"><?= esc(session('error')) ?></div>
            <?php elseif (session('errors') !== null) : ?>
                <div class="alert alert-danger" role="alert">
                    <?php if (is_array(session('errors'))) : ?>
                        <?php foreach (session('errors') as $error) : ?>
                            <?= esc($error) ?>
                            <br>
                        <?php endforeach ?>
                    <?php else : ?>
                        <?= esc(session('errors')) ?>
                    <?php endif ?>
                </div>
            <?php endif ?>

            <?php if (session('message') !== null) : ?>
                <div class="alert alert-success" role="alert"><?= esc(session('message')) ?></div>
            <?php endif ?>

            <!-- 登录方式切换 -->
            <ul class="nav nav-tabs mb-4" id="loginTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="code-login-tab" data-bs-toggle="tab" data-bs-target="#code-login" type="button" role="tab">
                        验证码登录
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-login-tab" data-bs-toggle="tab" data-bs-target="#password-login" type="button" role="tab">
                        账号密码登录
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="loginTabsContent">
                <!-- 验证码登录 -->
                <div class="tab-pane fade show active" id="code-login" role="tabpanel">
                    <form id="codeLoginForm">
                        <!-- 账号（手机号或邮箱） -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="codeAccountInput" name="account" 
                                   inputmode="text" autocomplete="username" 
                                   placeholder="手机号或邮箱" required>
                            <label for="codeAccountInput">手机号或邮箱</label>
                        </div>

                        <!-- 验证码 -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="codeInput" name="code" 
                                   inputmode="numeric" autocomplete="off" 
                                   placeholder="验证码" maxlength="6" required>
                            <label for="codeInput">验证码</label>
                        </div>

                        <!-- 发送验证码按钮 -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="sendCodeBtn" onclick="sendLoginCode()">
                                发送验证码
                            </button>
                        </div>

                        <!-- 登录按钮 -->
                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="button" class="btn btn-primary btn-block" onclick="loginByCode()">登录</button>
                        </div>
                    </form>
                </div>

                <!-- 账号密码登录 -->
                <div class="tab-pane fade" id="password-login" role="tabpanel">
                    <form action="<?= url_to('login') ?>" method="post">
                        <?= csrf_field() ?>

                        <!-- 重定向URL（如果有） -->
                        <?php if (isset($redirectUrl) && $redirectUrl) : ?>
                            <input type="hidden" name="redirect_url" value="<?= esc($redirectUrl) ?>">
                        <?php endif ?>

                        <!-- 账号（手机号、邮箱或用户名） -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="passwordAccountInput" name="account" 
                                   inputmode="text" autocomplete="username" 
                                   placeholder="手机号、邮箱或用户名" value="<?= old('account') ?: old('username') ?>" required>
                            <label for="passwordAccountInput">手机号、邮箱或用户名</label>
                        </div>

                        <!-- Password -->
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="floatingPasswordInput" name="password" 
                                   inputmode="text" autocomplete="current-password" 
                                   placeholder="密码" required>
                            <label for="floatingPasswordInput">密码</label>
                        </div>

                        <!-- Remember me -->
                        <?php if (setting('Auth.sessionConfig')['allowRemembering']): ?>
                            <div class="form-check mb-3">
                                <label class="form-check-label">
                                    <input type="checkbox" name="remember" class="form-check-input" 
                                           <?php if (old('remember')): ?> checked<?php endif ?>>
                                    记住登录状态
                                </label>
                            </div>
                        <?php endif; ?>

                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="submit" class="btn btn-primary btn-block">登录</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (setting('Auth.allowRegistration')) : ?>
                <p class="text-center mt-3">还没有账号？ <a href="<?= url_to('register') ?>">立即注册</a></p>
            <?php endif ?>

            <p class="text-center mt-2">
                <a href="<?= url_to('reset-password') ?>">忘记密码？</a>
            </p>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
let countdownTimer = null;
let countdownSeconds = 60;

function sendLoginCode() {
    const account = document.getElementById('codeAccountInput').value.trim();
    if (!account) {
        alert('请输入手机号或邮箱');
        return;
    }

    const btn = document.getElementById('sendCodeBtn');
    btn.disabled = true;

    fetch('<?= site_url('auth/send-login-code') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'account=' + encodeURIComponent(account)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('验证码已发送，请查收');
            startCountdown();
        } else {
            alert(data.message || '发送验证码失败');
            btn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('发送验证码失败，请稍后重试');
        btn.disabled = false;
    });
}

function startCountdown() {
    const btn = document.getElementById('sendCodeBtn');
    countdownSeconds = 60;
    
    countdownTimer = setInterval(() => {
        countdownSeconds--;
        btn.textContent = `重新发送(${countdownSeconds}秒)`;
        
        if (countdownSeconds <= 0) {
            clearInterval(countdownTimer);
            btn.disabled = false;
            btn.textContent = '发送验证码';
        }
    }, 1000);
}

function loginByCode() {
    const account = document.getElementById('codeAccountInput').value.trim();
    const code = document.getElementById('codeInput').value.trim();
    
    if (!account || !code) {
        alert('请输入手机号/邮箱和验证码');
        return;
    }
    
    // 获取redirect_url（如果有）
    const urlParams = new URLSearchParams(window.location.search);
    const redirectUrl = urlParams.get('redirect_url') || '';
    
    let body = 'account=' + encodeURIComponent(account) + '&code=' + encodeURIComponent(code);
    if (redirectUrl) {
        body += '&redirect_url=' + encodeURIComponent(redirectUrl);
    }

    fetch('<?= site_url('auth/login-by-code') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: body
    })
    .then(response => {
        // 检查是否是重定向响应（跨域网站登录）
        if (response.redirected) {
            window.location.href = response.url;
            return;
        }
        return response.json();
    })
    .then(data => {
        if (data && data.success) {
            // 如果有redirect_url，跳转到redirect_url；否则跳转到首页
            if (data.data && data.data.redirect_url) {
                window.location.href = data.data.redirect_url;
            } else {
                window.location.href = '<?= site_url('/') ?>';
            }
        } else if (data) {
            alert(data.message || '登录失败');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('登录失败，请稍后重试');
    });
}
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>

