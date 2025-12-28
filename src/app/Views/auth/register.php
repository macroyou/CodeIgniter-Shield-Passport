<?= $this->extend('layout') ?>

<?= $this->section('title') ?>用户注册<?= $this->endSection() ?>

<?= $this->section('main') ?>
<div class="container d-flex justify-content-center p-5">
    <div class="card col-12 col-md-5 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-5 text-center">用户注册</h5>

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

            <!-- 注册方式切换 -->
            <ul class="nav nav-tabs mb-4" id="registerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="phone-register-tab" data-bs-toggle="tab" data-bs-target="#phone-register" type="button" role="tab">
                        手机号注册
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="email-register-tab" data-bs-toggle="tab" data-bs-target="#email-register" type="button" role="tab">
                        邮箱注册
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="registerTabsContent">
                <!-- 手机号注册 -->
                <div class="tab-pane fade show active" id="phone-register" role="tabpanel">
                    <form id="phoneRegisterForm">
                        <!-- 手机号 -->
                        <div class="form-floating mb-3">
                            <input type="tel" class="form-control" id="phoneInput" name="phone" 
                                   inputmode="numeric" autocomplete="tel" 
                                   placeholder="手机号" maxlength="11" required>
                            <label for="phoneInput">手机号</label>
                        </div>

                        <!-- 验证码 -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="phoneCodeInput" name="code" 
                                   inputmode="numeric" autocomplete="off" 
                                   placeholder="验证码" maxlength="6" required>
                            <label for="phoneCodeInput">验证码</label>
                        </div>

                        <!-- 发送验证码按钮 -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="sendPhoneCodeBtn" onclick="sendRegisterCode('phone')">
                                发送验证码
                            </button>
                        </div>

                        <!-- 注册按钮 -->
                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="button" class="btn btn-primary btn-block" onclick="registerByPhone()">注册</button>
                        </div>
                    </form>
                </div>

                <!-- 邮箱注册 -->
                <div class="tab-pane fade" id="email-register" role="tabpanel">
                    <form id="emailRegisterForm">
                        <!-- 邮箱 -->
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="emailInput" name="email" 
                                   inputmode="email" autocomplete="email" 
                                   placeholder="邮箱" required>
                            <label for="emailInput">邮箱</label>
                        </div>

                        <!-- 验证码 -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="emailCodeInput" name="code" 
                                   inputmode="numeric" autocomplete="off" 
                                   placeholder="验证码" maxlength="6" required>
                            <label for="emailCodeInput">验证码</label>
                        </div>

                        <!-- 发送验证码按钮 -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="sendEmailCodeBtn" onclick="sendRegisterCode('email')">
                                发送验证码
                            </button>
                        </div>

                        <!-- 注册按钮 -->
                        <div class="d-grid col-12 col-md-8 mx-auto m-3">
                            <button type="button" class="btn btn-primary btn-block" onclick="registerByEmail()">注册</button>
                        </div>
                    </form>
                </div>
            </div>

            <p class="text-center mt-3">已有账号？ <a href="<?= url_to('login') ?>">立即登录</a></p>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
let phoneCountdownTimer = null;
let emailCountdownTimer = null;
let phoneCountdownSeconds = 60;
let emailCountdownSeconds = 60;

function sendRegisterCode(type) {
    let input, btn, countdownVar, timerVar;
    
    if (type === 'phone') {
        input = document.getElementById('phoneInput');
        btn = document.getElementById('sendPhoneCodeBtn');
        countdownVar = 'phoneCountdownSeconds';
        timerVar = 'phoneCountdownTimer';
    } else {
        input = document.getElementById('emailInput');
        btn = document.getElementById('sendEmailCodeBtn');
        countdownVar = 'emailCountdownSeconds';
        timerVar = 'emailCountdownTimer';
    }
    
    const value = input.value.trim();
    if (!value) {
        alert(type === 'phone' ? '请输入手机号' : '请输入邮箱');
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

    fetch('<?= site_url('auth/send-register-code') ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('验证码已发送，请查收');
            startCountdown(type);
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

function startCountdown(type) {
    let btn, timerVar, countdownVar;
    
    if (type === 'phone') {
        btn = document.getElementById('sendPhoneCodeBtn');
        timerVar = phoneCountdownTimer;
        countdownVar = phoneCountdownSeconds;
        phoneCountdownSeconds = 60;
    } else {
        btn = document.getElementById('sendEmailCodeBtn');
        timerVar = emailCountdownTimer;
        countdownVar = emailCountdownSeconds;
        emailCountdownSeconds = 60;
    }
    
    if (type === 'phone') {
        phoneCountdownTimer = setInterval(() => {
            phoneCountdownSeconds--;
            btn.textContent = `重新发送(${phoneCountdownSeconds}秒)`;
            
            if (phoneCountdownSeconds <= 0) {
                clearInterval(phoneCountdownTimer);
                btn.disabled = false;
                btn.textContent = '发送验证码';
            }
        }, 1000);
    } else {
        emailCountdownTimer = setInterval(() => {
            emailCountdownSeconds--;
            btn.textContent = `重新发送(${emailCountdownSeconds}秒)`;
            
            if (emailCountdownSeconds <= 0) {
                clearInterval(emailCountdownTimer);
                btn.disabled = false;
                btn.textContent = '发送验证码';
            }
        }, 1000);
    }
}

function registerByPhone() {
    const phone = document.getElementById('phoneInput').value.trim();
    const code = document.getElementById('phoneCodeInput').value.trim();
    
    if (!phone || !code) {
        alert('请输入手机号和验证码');
        return;
    }

    const formData = new FormData();
    formData.append('phone', phone);
    formData.append('code', code);

    fetch('<?= site_url('auth/register-by-phone') ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('注册成功');
            window.location.href = '<?= site_url('/') ?>';
        } else {
            alert(data.message || '注册失败');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('注册失败，请稍后重试');
    });
}

function registerByEmail() {
    const email = document.getElementById('emailInput').value.trim();
    const code = document.getElementById('emailCodeInput').value.trim();
    
    if (!email || !code) {
        alert('请输入邮箱和验证码');
        return;
    }

    const formData = new FormData();
    formData.append('email', email);
    formData.append('code', code);

    fetch('<?= site_url('auth/register-by-email') ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('注册成功');
            window.location.href = '<?= site_url('/') ?>';
        } else {
            alert(data.message || '注册失败');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('注册失败，请稍后重试');
    });
}
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>

