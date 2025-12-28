<?= $this->extend('layout') ?>

<?= $this->section('title') ?>首页<?= $this->endSection() ?>

<?= $this->section('main') ?>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h1 class="card-title mb-4">欢迎来到用户中心</h1>
                    
                    <?php if (auth()->loggedIn()) : ?>
                        <div class="alert alert-success" role="alert">
                            <h4 class="alert-heading">欢迎回来！</h4>
                            <p>当前登录用户：<strong><?= esc(auth()->user()->username) ?></strong></p>
                            <hr>
                            <p class="mb-0">
                                <a href="<?= url_to('logout') ?>" class="btn btn-danger">退出登录</a>
                            </p>
                        </div>
                    <?php else : ?>
                        <div class="alert alert-info" role="alert">
                            <h4 class="alert-heading">当前用户：游客</h4>
                            <p>您还没有登录，请先登录或注册。</p>
                            <hr>
                            <p class="mb-0">
                                <a href="<?= url_to('login') ?>" class="btn btn-primary me-2">登录</a>
                                <a href="<?= url_to('register') ?>" class="btn btn-outline-primary">注册</a>
                            </p>
                        </div>
                    <?php endif ?>

                    <?php if (session('message') !== null) : ?>
                        <div class="alert alert-success mt-3" role="alert">
                            <?= esc(session('message')) ?>
                        </div>
                    <?php endif ?>

                    <?php if (session('error') !== null) : ?>
                        <div class="alert alert-danger mt-3" role="alert">
                            <?= esc(session('error')) ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

