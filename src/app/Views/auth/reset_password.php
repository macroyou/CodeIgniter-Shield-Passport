<?= $this->extend('layout') ?>

<?= $this->section('title') ?>找回密码<?= $this->endSection() ?>

<?= $this->section('main') ?>
<div class="container d-flex justify-content-center p-5">
    <div class="card col-12 col-md-5 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-5 text-center">找回密码</h5>

            <div id="alertContainer"></div>

            <!-- 找回方式切换 -->
            <ul class="nav nav-tabs mb-4" id="resetTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="phone-reset-tab" data-bs-toggle="tab" data-bs-target="#phone-reset" type="button" role="tab">
                        手机号找回
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="email-reset-tab" data-bs-toggle="tab" data-bs-target="#email-reset" type="button" role="tab">
                        邮箱找回
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="resetTabsContent">
                <!-- 手机号找回 -->
                <div class="tab-pane fade show active" id="phone-reset" role="tabpanel">
                    <form id="phoneResetForm">
                        <!-- 手机号 -->
                        <div class="form-floating mb-3">
                            <input type="tel" class="form-control" id="resetPhoneInput" name="phone" 
                                   inputmode="numeric" autocomplete="tel" 
                                   placeholder="手机号" maxlength="11" required>
                            <label for="resetPhoneInput">手机号</label>
                        </div>

                        <!-- 验证码 -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="resetPhoneCodeInput" name="code" 
                                   inputmode="numeric" autocomplete="off" 
                                   placeholder="验证码" maxlength="6" required>
                            <label for="resetPhoneCodeInput">验证码</label>
                        </div>

                        <!-- 发送验证码按钮 -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="sendResetPhoneCodeBtn" onclick="sendResetCode('phone')">
                                发送验证码
                            </button>
                        </div>

                        <!-- 新密码 -->
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="resetPhonePasswordInput" name="password" 
                                   inputmode="text" autocomplete="new-password" 
                                   placeholder="新密码" required>
                            <label for="resetPhonePasswordInput">新密码</label>
                            <small class="form-text text-muted">至少8个字符</small>
                        </div>

                        <!-- 确认密码 -->
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="resetPhonePasswordConfirmInput" name="password_confirm" 
                                   inputmode="text" autocomplete="new-password" 
                                   placeholder="确认密码" required>
                            <label for="resetPhonePasswordConfirmInput">确认密码</label>
                        </div>

                        <!-- 重置按钮 -->
                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="button" class="btn btn-primary btn-block" onclick="resetPassword('phone')">重置密码</button>
                        </div>
                    </form>
                </div>

                <!-- 邮箱找回 -->
                <div class="tab-pane fade" id="email-reset" role="tabpanel">
                    <form id="emailResetForm">
                        <!-- 邮箱 -->
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="resetEmailInput" name="email" 
                                   inputmode="email" autocomplete="email" 
                                   placeholder="邮箱" required>
                            <label for="resetEmailInput">邮箱</label>
                        </div>

                        <!-- 验证码 -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="resetEmailCodeInput" name="code" 
                                   inputmode="numeric" autocomplete="off" 
                                   placeholder="验证码" maxlength="6" required>
                            <label for="resetEmailCodeInput">验证码</label>
                        </div>

                        <!-- 发送验证码按钮 -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="sendResetEmailCodeBtn" onclick="sendResetCode('email')">
                                发送验证码
                            </button>
                        </div>

                        <!-- 新密码 -->
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="resetEmailPasswordInput" name="password" 
                                   inputmode="text" autocomplete="new-password" 
                                   placeholder="新密码" required>
                            <label for="resetEmailPasswordInput">新密码</label>
                            <small class="form-text text-muted">至少8个字符</small>
                        </div>

                        <!-- 确认密码 -->
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="resetEmailPasswordConfirmInput" name="password_confirm" 
                                   inputmode="text" autocomplete="new-password" 
                                   placeholder="确认密码" required>
                            <label for="resetEmailPasswordConfirmInput">确认密码</label>
                        </div>

                        <!-- 重置按钮 -->
                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="button" class="btn btn-primary btn-block" onclick="resetPassword('email')">重置密码</button>
                        </div>
                    </form>
                </div>
            </div>

            <p class="text-center mt-3">
                <a href="<?= url_to('login') ?>">返回登录</a>
            </p>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
let resetPhoneCountdownTimer = null;
let resetEmailCountdownTimer = null;
let resetPhoneCountdownSeconds = 60;
let resetEmailCountdownSeconds = 60;

function showAlert(message, type = 'danger') {
    const container = document.getElementById('alertContainer');
    container.innerHTML = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
        message +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
        '</div>';
}

function sendResetCode(type) {
    let input, btn, countdownVar, timerVar;
    
    if (type === 'phone') {
        input = document.getElementById('resetPhoneInput');
        btn = document.getElementById('sendResetPhoneCodeBtn');
    } else {
        input = document.getElementById('resetEmailInput');
        btn = document.getElementById('sendResetEmailCodeBtn');
    }
    
    const value = input.value.trim();
    if (!value) {
        showAlert(type === 'phone' ? '请输入手机号' : '请输入邮箱');
        return;
    }

    btn.disabled = true;

    const formData = new FormData();
    formData.append('type', type);
    if (type === 'phone') {
        formData.append('phone', value);
    } else {
        formData.append('email', value);
    }

    fetch('<?= site_url('auth/send-reset-code') ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('验证码已发送，请查收', 'success');
            startResetCountdown(type);
        } else {
            showAlert(data.message || '发送验证码失败');
            btn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('发送验证码失败，请稍后重试');
        btn.disabled = false;
    });
}

function startResetCountdown(type) {
    let btn;
    
    if (type === 'phone') {
        btn = document.getElementById('sendResetPhoneCodeBtn');
        resetPhoneCountdownSeconds = 60;
        resetPhoneCountdownTimer = setInterval(() => {
            resetPhoneCountdownSeconds--;
            btn.textContent = `重新发送(${resetPhoneCountdownSeconds}秒)`;
            
            if (resetPhoneCountdownSeconds <= 0) {
                clearInterval(resetPhoneCountdownTimer);
                btn.disabled = false;
                btn.textContent = '发送验证码';
            }
        }, 1000);
    } else {
        btn = document.getElementById('sendResetEmailCodeBtn');
        resetEmailCountdownSeconds = 60;
        resetEmailCountdownTimer = setInterval(() => {
            resetEmailCountdownSeconds--;
            btn.textContent = `重新发送(${resetEmailCountdownSeconds}秒)`;
            
            if (resetEmailCountdownSeconds <= 0) {
                clearInterval(resetEmailCountdownTimer);
                btn.disabled = false;
                btn.textContent = '发送验证码';
            }
        }, 1000);
    }
}

function resetPassword(type) {
    let phoneInput, emailInput, codeInput, passwordInput, passwordConfirmInput;
    
    if (type === 'phone') {
        phoneInput = document.getElementById('resetPhoneInput');
        codeInput = document.getElementById('resetPhoneCodeInput');
        passwordInput = document.getElementById('resetPhonePasswordInput');
        passwordConfirmInput = document.getElementById('resetPhonePasswordConfirmInput');
    } else {
        emailInput = document.getElementById('resetEmailInput');
        codeInput = document.getElementById('resetEmailCodeInput');
        passwordInput = document.getElementById('resetEmailPasswordInput');
        passwordConfirmInput = document.getElementById('resetEmailPasswordConfirmInput');
    }
    
    const phone = phoneInput ? phoneInput.value.trim() : '';
    const email = emailInput ? emailInput.value.trim() : '';
    const code = codeInput.value.trim();
    const password = passwordInput.value.trim();
    const passwordConfirm = passwordConfirmInput.value.trim();
    
    if ((type === 'phone' && !phone) || (type === 'email' && !email)) {
        showAlert(type === 'phone' ? '请输入手机号' : '请输入邮箱');
        return;
    }
    
    if (!code || !password || !passwordConfirm) {
        showAlert('请填写完整信息');
        return;
    }
    
    if (password !== passwordConfirm) {
        showAlert('两次输入的密码不一致');
        return;
    }
    
    if (password.length < 8) {
        showAlert('密码长度至少8位');
        return;
    }

    const formData = new FormData();
    formData.append('type', type);
    if (type === 'phone') {
        formData.append('phone', phone);
    } else {
        formData.append('email', email);
    }
    formData.append('code', code);
    formData.append('password', password);
    formData.append('password_confirm', passwordConfirm);

    fetch('<?= site_url('auth/reset-password') ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('密码重置成功，请使用新密码登录', 'success');
            setTimeout(() => {
                window.location.href = '<?= url_to('login') ?>';
            }, 2000);
        } else {
            showAlert(data.message || '重置密码失败');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('重置密码失败，请稍后重试');
    });
}
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>

