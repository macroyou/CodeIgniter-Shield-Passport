<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?? '用户中心' ?></title>
    <link href="https://mystatic.cn/g=css/base?V0w" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .main-content {
            flex: 1;
        }
        footer {
            margin-top: auto;
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="<?= base_url('/') ?>">用户中心</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (auth()->loggedIn()) : ?>
                        <li class="nav-item">
                            <span class="navbar-text me-3">当前用户：<?= esc(auth()->user()->username) ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= url_to('logout') ?>">退出登录</a>
                        </li>
                    <?php else : ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= url_to('login') ?>">登录</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= url_to('register') ?>">注册</a>
                        </li>
                    <?php endif ?>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">
        <?= $this->renderSection('main') ?>
    </main>

    <footer class="bg-light py-3 mt-5">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; <?= date('Y') ?> 用户中心系统</p>
        </div>
    </footer>

    <script src="https://mystatic.cn/g=js/boolte.js?V0w"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

