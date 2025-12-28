<?= $this->extend('layout') ?>

<?= $this->section('title') ?>快捷登录<?= $this->endSection() ?>

<?= $this->section('main') ?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card mt-5">
                <div class="card-header">
                    <h4 class="mb-0">快捷登录</h4>
                </div>
                <div class="card-body">
                    <?php if (isset($user)): ?>
                        <div class="alert alert-info">
                            <strong>当前已登录：</strong><?= esc($user->username) ?>
                        </div>
                        
                        <p class="text-center mb-4">
                            您已登录用户中心，点击下方按钮快速登录到 <strong><?= esc($appName ?? '业务网站') ?></strong>
                        </p>
                        
                        <?php if (isset($redirectUrl)): ?>
                            <div class="d-grid">
                                <a href="<?= url_to('quick-login') ?>?redirect_url=<?= urlencode($redirectUrl) ?>" 
                                   class="btn btn-primary btn-lg">
                                    快捷登录到 <?= esc($appName ?? '业务网站') ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4">
                            <a href="<?= site_url('/') ?>">返回首页</a> | 
                            <a href="<?= site_url('auth/logout') ?>">退出登录</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            未找到用户信息
                        </div>
                        <div class="text-center">
                            <a href="<?= site_url('auth/login') ?>" class="btn btn-primary">前往登录</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

