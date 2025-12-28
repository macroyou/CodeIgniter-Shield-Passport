# Vue3 网站部署到 WampServer 说明

## 一、构建生产版本

### 1. 构建项目

```bash
cd demo/site_vue
npm run build
```

构建完成后，会在 `demo/site_vue/dist` 目录下生成生产版本文件。

## 二、配置 WampServer 虚拟主机

### 1. 创建网站目录

假设 WampServer 安装在 `C:\wamp64`，创建以下目录：

```
C:\wamp64\www\vue_site\
```

### 2. 复制文件

将 `demo/site_vue/dist` 目录下的所有文件复制到 `C:\wamp64\www\vue_site\` 目录。

### 3. 配置 Apache 虚拟主机

编辑 `C:\wamp64\bin\apache\apache2.x.x\conf\extra\httpd-vhosts.conf` 文件，添加以下配置：

#### 同域网站配置（推荐）

```apache
# Vue3 业务网站 - 同域模式
<VirtualHost *:80>
    ServerName vue.sso.my
    DocumentRoot "C:/wamp64/www/vue_site"
    
    <Directory "C:/wamp64/www/vue_site">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "C:/wamp64/logs/vue_site_error.log"
    CustomLog "C:/wamp64/logs/vue_site_access.log" common
</VirtualHost>
```

#### 跨域网站配置（可选）

如果需要测试跨域，可以使用不同的域名：

```apache
# Vue3 业务网站 - 跨域模式
<VirtualHost *:80>
    ServerName vue.otherdomain.com
    DocumentRoot "C:/wamp64/www/vue_site"
    
    <Directory "C:/wamp64/www/vue_site">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "C:/wamp64/logs/vue_site_error.log"
    CustomLog "C:/wamp64/logs/vue_site_access.log" common
</VirtualHost>
```

### 4. 启用虚拟主机

确保 `C:\wamp64\bin\apache\apache2.x.x\conf\httpd.conf` 文件中包含：

```apache
Include conf/extra/httpd-vhosts.conf
```

### 5. 配置 hosts 文件

编辑 `C:\Windows\System32\drivers\etc\hosts` 文件（需要管理员权限），添加：

#### 同域模式

```
127.0.0.1    vue.sso.my
```

#### 跨域模式

```
127.0.0.1    vue.otherdomain.com
```

### 6. 重启 WampServer

1. 右键点击 WampServer 图标
2. 选择 "Restart All Services"

## 三、配置 Vue3 网站

### 1. 修改 SSO 配置

编辑 `C:\wamp64\www\vue_site\` 目录下的配置文件（如果使用环境变量）或直接修改构建后的代码。

**注意**：构建后的代码是压缩的，建议在构建前修改 `src/config/sso.js`，然后重新构建。

### 2. 同域模式配置

在 `src/config/sso.js` 中设置：

```javascript
loginType: 1,  // 同域网站
userCenterApiUrl: 'http://usercenter.sso.my',
```

构建后访问：`http://vue.sso.my`

### 3. 跨域模式配置

在 `src/config/sso.js` 中设置：

```javascript
loginType: 2,  // 跨域网站
userCenterApiUrl: 'http://usercenter.sso.my',
```

构建后访问：`http://vue.otherdomain.com`

## 四、测试步骤

### 1. 同域模式测试

1. 配置 `loginType: 1`
2. 访问 `http://vue.sso.my`
3. 点击登录，跳转到用户中心
4. 登录成功后，应该自动同步登录状态（通过共享Cookie）

### 2. 跨域模式测试

1. 配置 `loginType: 2`
2. 访问 `http://vue.otherdomain.com`
3. 点击登录，跳转到用户中心
4. 登录成功后，通过URL参数传递token，然后同步登录状态

## 五、常见问题

### 1. 虚拟主机不生效

- 检查 `httpd.conf` 中是否启用了 `httpd-vhosts.conf`
- 检查 Apache 错误日志
- 确保 WampServer 已重启

### 2. hosts 文件修改无效

- 确保以管理员权限编辑
- 清除 DNS 缓存：`ipconfig /flushdns`
- 重启浏览器

### 3. 404 错误

- 确保 `.htaccess` 文件已复制到网站根目录
- 检查 Apache 是否启用了 `mod_rewrite` 模块

### 4. CORS 错误

- 确保用户中心 API 已配置 CORS
- 检查浏览器控制台的错误信息

## 六、快速部署脚本

可以创建一个批处理文件 `deploy.bat`：

```batch
@echo off
echo 正在构建 Vue3 网站...
cd /d D:\repos\fanqulab\passport_cursor\demo\site_vue
call D:\mysoft\nodejs\npm.cmd run build

echo 正在复制文件到 WampServer...
xcopy /E /I /Y dist\* C:\wamp64\www\vue_site\

echo 部署完成！
echo 请访问: http://vue.sso.my
pause
```

## 七、开发建议

### 1. 使用环境变量

创建 `.env.production` 文件：

```env
VITE_SSO_LOGIN_TYPE=1
VITE_USER_CENTER_API_URL=http://usercenter.sso.my
VITE_APP_ID=vue001
VITE_APP_SECRET=your_secret
```

构建时会自动使用这些环境变量。

### 2. 保持开发和生产配置分离

- 开发环境：使用 `npm run dev`，访问 `localhost:3000`
- 生产环境：构建后部署到 WampServer，使用自定义域名

### 3. 测试流程

1. 本地开发测试（localhost）
2. 构建生产版本
3. 部署到 WampServer
4. 使用自定义域名测试同域/跨域场景

