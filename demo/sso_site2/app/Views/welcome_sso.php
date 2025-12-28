<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SSO-跨域站2</title>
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
                <h1 style="margin:5px;"><a href="http://sso2.my">sso2.my</h1></a>
            </li>
            <li class="menu-toggle"><button id="menuToggle">&#9776;</button></li>
            <li class="menu-item hidden"><a href="http://sso.my/" target="_blank">主站</a></li>
            <li class="menu-item hidden"><a href="http://site.sso.my/" target="_blank">同域分站</a></li>
            <li class="menu-item hidden"><a href="http://usercenter.sso.my/" target="_blank">用户中心</a></li>
            <li class="menu-item hidden"><a href="http://sso1.my" target="_blank">跨域站1</a></li>
            <li class="menu-item hidden"><a href="http://sso2.my" target="_blank">跨域站2</a></li>
        </ul>
    </div>
    <div class="heroe">
        <h1>SSO-跨域站1</h1>
        <h2> for CodeIgniter <?= CodeIgniter\CodeIgniter::CI_VERSION ?></h2>
    </div>

</header>

<!-- CONTENT -->

<section>

    <h1>当前登录用户：<?= $user ?></h1>
    <?php if($is_login){ ?>
        <p><a href="http://sso1.my/auth/logout">退出登录</a></p>
    <?php }else{ ?>
        <p><a href="http://usercenter.sso.my/login?redirect_url=http://sso2.my/auth/loginback?redirect_url=http://sso2.my">登录</a> | <a href="http://usercenter.sso.my/register">注册</a></p>
    <?php } ?>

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
    
    // SSO同步登录配置
    window.SSO_CONFIG = {
        userCenterApiUrl: '<?= getenv('USER_CENTER_API_URL') ?: 'http://usercenter.sso.my' ?>',
        callbackUrl: '/auth/sso-callback',
        checkInterval: 5 * 60 * 1000, // 5分钟
        cookieDomain: '<?= config("Cookie")->domain ?>' // Cookie配置的domain，用于清除cookie时使用
    };
    
    // 检查是否需要清除localStorage（当用户退出登录时）
    // 通过检查cookie来判断
    function getCookie(name) {
        var value = "; " + document.cookie;
        var parts = value.split("; " + name + "=");
        if (parts.length === 2) {
            return parts.pop().split(";").shift();
        }
        return null;
    }
    
    // 检查是否需要清除localStorage（当用户退出登录时）
    var clearCacheCookie = getCookie('sso_clear_cache');
    console.log('sso_clear_cache cookie值:', clearCacheCookie);
    
    if (clearCacheCookie === '1') {
        console.log('检测到sso_clear_cache标记，开始清除');
        
        // 清除localStorage中的SSO检查标记
        localStorage.removeItem('sso_checked');
        localStorage.removeItem('sso_last_check_time');
        
        // 清除cookie（尝试多个可能的domain）
        var hostname = window.location.hostname;
        // 先尝试当前domain（不带domain参数，适用于当前域名设置的cookie）
        document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        
        // 如果配置了cookieDomain，尝试使用配置的domain
        if (window.SSO_CONFIG && window.SSO_CONFIG.cookieDomain && window.SSO_CONFIG.cookieDomain) {
            document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + window.SSO_CONFIG.cookieDomain + ';';
        }
        
        // 尝试当前域名的父级domain（如果cookie配置使用了父级domain）
        var parts = hostname.split('.');
        if (parts.length >= 2) {
            // 尝试二级域名（如 .example.com）
            var parentDomain = '.' + parts.slice(-2).join('.');
            document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + parentDomain + ';';
        }
        if (parts.length >= 3) {
            // 如果域名有三级，也尝试三级域名（如 .sub.example.com）
            var grandParentDomain = '.' + parts.slice(-3).join('.');
            document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + grandParentDomain + ';';
        }
        
        console.log('已清除SSO缓存标记');
        
        // 设置一个标记，表示已经清除过了，避免重复执行
        sessionStorage.setItem('sso_cache_cleared', Date.now().toString());
    }
</script>

<!-- SSO同步登录脚本 -->
<script src="/js/sso-sync.js" {csp-script-nonce}></script>

<!-- -->

</body>
</html>
