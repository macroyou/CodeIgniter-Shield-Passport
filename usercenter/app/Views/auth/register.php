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

            <form action="<?= url_to('register') ?>" method="post">
                <?= csrf_field() ?>

                <!-- Username -->
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="floatingUsernameInput" name="username" 
                           inputmode="text" autocomplete="username" 
                           placeholder="用户名" value="<?= old('username') ?>" required>
                    <label for="floatingUsernameInput">用户名</label>
                    <small class="form-text text-muted">3-30个字符，只能包含字母、数字和点号</small>
                </div>

                <!-- Password -->
                <div class="form-floating mb-3">
                    <input type="password" class="form-control" id="floatingPasswordInput" name="password" 
                           inputmode="text" autocomplete="new-password" 
                           placeholder="密码" required>
                    <label for="floatingPasswordInput">密码</label>
                    <small class="form-text text-muted">至少8个字符</small>
                </div>

                <!-- Password (Again) -->
                <div class="form-floating mb-4">
                    <input type="password" class="form-control" id="floatingPasswordConfirmInput" name="password_confirm" 
                           inputmode="text" autocomplete="new-password" 
                           placeholder="确认密码" required>
                    <label for="floatingPasswordConfirmInput">确认密码</label>
                </div>

                <div class="d-grid col-12 col-md-8 mx-auto m-3">
                    <button type="submit" class="btn btn-primary btn-block">注册</button>
                </div>

                <p class="text-center">已有账号？ <a href="<?= url_to('login') ?>">立即登录</a></p>

            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

