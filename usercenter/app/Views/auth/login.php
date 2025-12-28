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

            <form action="<?= url_to('login') ?>" method="post">
                <?= csrf_field() ?>

                <!-- 重定向URL（如果有） -->
                <?php if ($redirectUrl) : ?>
                    <input type="hidden" name="redirect_url" value="<?= esc($redirectUrl) ?>">
                <?php endif ?>

                <!-- Username -->
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="floatingUsernameInput" name="username" 
                           inputmode="text" autocomplete="username" 
                           placeholder="用户名" value="<?= old('username') ?>" required>
                    <label for="floatingUsernameInput">用户名</label>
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

                <?php if (setting('Auth.allowRegistration')) : ?>
                    <p class="text-center">还没有账号？ <a href="<?= url_to('register') ?>">立即注册</a></p>
                <?php endif ?>

            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

