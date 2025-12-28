<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SSO-用户中心</title>
    <meta name="description" content="The small framework with powerful features">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="image/png" href="/favicon.ico">

    <!-- STYLES -->

    <style {csp-style-nonce}>
        * {
            transition: background-color 300ms ease, color 300ms ease;
        }
        *:focus {
            background-color: rgba(221, 72, 20, .2);
            outline: none;
        }
        html, body {
            color: rgba(33, 37, 41, 1);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji";
            font-size: 16px;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
        }
        header {
            background-color: rgba(247, 248, 249, 1);
            padding: .4rem 0 0;
        }
        .menu {
            padding: .4rem 2rem;
        }
        header ul {
            border-bottom: 1px solid rgba(242, 242, 242, 1);
            list-style-type: none;
            margin: 0;
            overflow: hidden;
            padding: 0;
            text-align: right;
        }
        header li {
            display: inline-block;
        }
        header li a {
            border-radius: 5px;
            color: rgba(0, 0, 0, .5);
            display: block;
            height: 44px;
            text-decoration: none;
        }
        header li.menu-item a {
            border-radius: 5px;
            margin: 5px 0;
            height: 38px;
            line-height: 36px;
            padding: .4rem .65rem;
            text-align: center;
        }
        header li.menu-item a:hover,
        header li.menu-item a:focus {
            background-color: rgba(221, 72, 20, .2);
            color: rgba(221, 72, 20, 1);
        }
        header .logo {
            float: left;
            height: 44px;
            padding: .4rem .5rem;
        }
        header .menu-toggle {
            display: none;
            float: right;
            font-size: 2rem;
            font-weight: bold;
        }
        header .menu-toggle button {
            background-color: rgba(221, 72, 20, .6);
            border: none;
            border-radius: 3px;
            color: rgba(255, 255, 255, 1);
            cursor: pointer;
            font: inherit;
            font-size: 1.3rem;
            height: 36px;
            padding: 0;
            margin: 11px 0;
            overflow: visible;
            width: 40px;
        }
        header .menu-toggle button:hover,
        header .menu-toggle button:focus {
            background-color: rgba(221, 72, 20, .8);
            color: rgba(255, 255, 255, .8);
        }
        header .heroe {
            margin: 0 auto;
            max-width: 1100px;
            padding: 1rem 1.75rem 1.75rem 1.75rem;
        }
        header .heroe h1 {
            font-size: 2.5rem;
            font-weight: 500;
        }
        header .heroe h2 {
            font-size: 1.5rem;
            font-weight: 300;
        }
        section {
            margin: 0 auto;
            max-width: 1100px;
            padding: 2.5rem 1.75rem 3.5rem 1.75rem;
        }
        section h1 {
            margin-bottom: 2.5rem;
        }
        section h2 {
            font-size: 120%;
            line-height: 2.5rem;
            padding-top: 1.5rem;
        }
        section pre {
            background-color: rgba(247, 248, 249, 1);
            border: 1px solid rgba(242, 242, 242, 1);
            display: block;
            font-size: .9rem;
            margin: 2rem 0;
            padding: 1rem 1.5rem;
            white-space: pre-wrap;
            word-break: break-all;
        }
        section code {
            display: block;
        }
        section a {
            color: rgba(221, 72, 20, 1);
        }
        section svg {
            margin-bottom: -5px;
            margin-right: 5px;
            width: 25px;
        }
        .further {
            background-color: rgba(247, 248, 249, 1);
            border-bottom: 1px solid rgba(242, 242, 242, 1);
            border-top: 1px solid rgba(242, 242, 242, 1);
        }
        .further h2:first-of-type {
            padding-top: 0;
        }
        .svg-stroke {
            fill: none;
            stroke: #000;
            stroke-width: 32px;
        }
        footer {
            background-color: rgba(221, 72, 20, .8);
            text-align: center;
        }
        footer .environment {
            color: rgba(255, 255, 255, 1);
            padding: 2rem 1.75rem;
        }
        footer .copyrights {
            background-color: rgba(62, 62, 62, 1);
            color: rgba(200, 200, 200, 1);
            padding: .25rem 1.75rem;
        }
        @media (max-width: 629px) {
            header ul {
                padding: 0;
            }
            header .menu-toggle {
                padding: 0 1rem;
            }
            header .menu-item {
                background-color: rgba(244, 245, 246, 1);
                border-top: 1px solid rgba(242, 242, 242, 1);
                margin: 0 15px;
                width: calc(100% - 30px);
            }
            header .menu-toggle {
                display: block;
            }
            header .hidden {
                display: none;
            }
            header li.menu-item a {
                background-color: rgba(221, 72, 20, .1);
            }
            header li.menu-item a:hover,
            header li.menu-item a:focus {
                background-color: rgba(221, 72, 20, .7);
                color: rgba(255, 255, 255, .8);
            }
        }
    </style>
</head>
<body>

<!-- HEADER: MENU + HEROE SECTION -->
<header>

    <div class="menu">
        <ul>
            <li class="logo">
                <h1 style="margin:5px;"><a href="http://usercenter.sso.my">usercenter.sso.my</h1></a>
            </li>
            <li class="menu-toggle"><button id="menuToggle">&#9776;</button></li>
            <li class="menu-item hidden"><a href="http://www.sso.my/" target="_blank">主站</a></li>
            <li class="menu-item hidden"><a href="http://site.sso.my/" target="_blank">同域分站</a></li>
            <li class="menu-item hidden"><a href="http://usercenter.sso.my/" target="_blank">用户中心</a></li>
            <li class="menu-item hidden"><a href="http://sso1.my" target="_blank">跨域站1</a></li>
            <li class="menu-item hidden"><a href="http://sso2.my" target="_blank">跨域站2</a></li>
        </ul>
    </div>
    <div class="heroe">
        <h1>SSO-用户中心</h1>
        <h2> for CodeIgniter <?= CodeIgniter\CodeIgniter::CI_VERSION ?></h2>
    </div>

</header>

<!-- CONTENT -->

<section>

        <?php if (auth()->loggedIn()) : ?>
            <div class="alert alert-success" role="alert">
                <h1>当前登录用户：<strong><?= esc(auth()->user()->username) ?></strong></h1>
                <hr>
                <p class="mb-0">
                    <a href="<?= url_to('logout') ?>" class="btn btn-danger">退出登录</a>
                </p>
            </div>
        <?php else : ?>
            <div class="alert alert-info" role="alert">
                <h1>当前用户：游客</h1>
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

        <?php
        // 检查是否有同域应用需要同步退出
        $ssoLogoutApps = session()->getFlashdata('sso_logout_apps');
        if (!empty($ssoLogoutApps)) :
        ?>
        <script {csp-script-nonce}>
        // 同步退出所有同域网站
        (function() {
            var apps = <?= json_encode($ssoLogoutApps) ?>;
            console.log('开始同步退出同域网站，共' + apps.length + '个应用');
            
            apps.forEach(function(app) {
                try {
                    // 解析callback_url获取域名
                    var callbackUrl = app.callback_url || '';
                    // callback_url可能是域名（如 "sso.my"）或完整URL
                    var domain = callbackUrl;
                    if (callbackUrl.indexOf('http') === 0) {
                        var urlObj = new URL(callbackUrl);
                        domain = urlObj.hostname;
                    }
                    
                    // 构建退出回调URL
                    // 同域网站的退出回调地址应该是 /auth/logout 或类似的路径
                    // 这里使用iframe方式通知
                    var logoutUrl = 'http://' + domain + '/auth/logout';
                    
                    console.log('创建退出iframe，应用：' + app.app_name + '，URL：' + logoutUrl);
                    
                    // 创建隐藏的iframe来通知业务网站退出
                    var iframe = document.createElement('iframe');
                    iframe.style.display = 'none';
                    iframe.style.width = '0';
                    iframe.style.height = '0';
                    iframe.src = logoutUrl;
                    document.body.appendChild(iframe);
                    
                    // 5秒后移除iframe
                    setTimeout(function() {
                        if (iframe.parentNode) {
                            iframe.parentNode.removeChild(iframe);
                        }
                    }, 5000);
                } catch (e) {
                    console.error('同步退出失败，应用：' + app.app_name, e);
                }
            });
        })();
        </script>
        <?php endif ?>

</section>


<!-- FOOTER: DEBUG INFO + COPYRIGHTS -->

<footer>
    <div class="environment">

        <p>Page rendered in {elapsed_time} seconds using {memory_usage} MB of memory.</p>

        <p>Environment: <?= ENVIRONMENT ?></p>

    </div>

    <div class="copyrights">

        <p>&copy; <?= date('Y') ?> Fanqu.com .</p>

    </div>

</footer>

<!-- SCRIPTS -->

<script {csp-script-nonce}>
    document.getElementById("menuToggle").addEventListener('click', toggleMenu);
    function toggleMenu() {
        var menuItems = document.getElementsByClassName('menu-item');
        for (var i = 0; i < menuItems.length; i++) {
            var menuItem = menuItems[i];
            menuItem.classList.toggle("hidden");
        }
    }
</script>

<!-- -->

</body>
</html>
