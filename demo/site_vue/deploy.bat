@echo off
chcp 65001 >nul
echo ========================================
echo Vue3 网站部署到 WampServer
echo ========================================
echo.

echo [1/3] 正在构建生产版本...
cd /d "%~dp0"
call D:\mysoft\nodejs\npm.cmd run build
if errorlevel 1 (
    echo 构建失败！
    pause
    exit /b 1
)
echo 构建完成！
echo.

echo [2/3] 正在复制文件到 WampServer...
if not exist "C:\wamp64\www\vue_site" (
    echo 创建目录: C:\wamp64\www\vue_site
    mkdir "C:\wamp64\www\vue_site"
)

echo 复制文件...
xcopy /E /I /Y /Q "dist\*" "C:\wamp64\www\vue_site\"
if errorlevel 1 (
    echo 复制失败！请检查 WampServer 是否已安装
    pause
    exit /b 1
)

echo 复制 .htaccess 文件...
copy /Y ".htaccess" "C:\wamp64\www\vue_site\" >nul
echo.

echo [3/3] 部署完成！
echo.
echo ========================================
echo 部署信息
echo ========================================
echo 网站目录: C:\wamp64\www\vue_site
echo 访问地址: http://vue.sso.my (需要配置 hosts 和虚拟主机)
echo.
echo 下一步操作:
echo 1. 配置 Apache 虚拟主机 (参考 部署说明-WampServer.md)
echo 2. 配置 hosts 文件: 127.0.0.1 vue.sso.my
echo 3. 重启 WampServer
echo ========================================
echo.
pause

