# 用户中心系统

基于 CodeIgniter 4.6.3 和 CodeIgniter Shield v1.2.0 开发的统一用户认证中心系统，为多个业务网站提供单点登录（SSO）服务。

## 功能特性

- ✅ 用户注册和登录（用户名+密码）
- ✅ 单点登录（SSO）支持
- ✅ 应用管理和授权验证
- ✅ JWT Token认证（用于H5/APP）
- ✅ 登录状态管理和自动退出机制
- ✅ 活动心跳同步
- ✅ 统一退出登录
- ✅ 记住登录状态功能

## 技术栈

- **框架**: CodeIgniter 4.6.3
- **认证框架**: CodeIgniter Shield v1.2.0
- **数据库**: MySQL/MariaDB
- **PHP版本**: 8.1+

## 项目结构

```
usercenter/
├── app/
│   ├── Config/              # 配置文件
│   │   ├── Auth.php         # Shield认证配置
│   │   ├── AuthGroups.php   # 用户组配置
│   │   ├── AuthToken.php    # Token配置
│   │   └── AuthJWT.php      # JWT配置
│   ├── Controllers/         # 控制器
│   │   ├── Auth/            # 认证控制器
│   │   └── Api/              # API控制器
│   ├── Database/
│   │   └── Migrations/       # 数据库迁移文件
│   ├── Filters/             # 过滤器
│   ├── Models/              # 模型
│   └── ThirdParty/
│       └── shield/          # Shield源代码
├── 需求文档-用户中心系统.md
├── 业务网站API调用示例.md
└── 部署说明.md
```

## 快速开始

### 1. 环境配置

编辑 `usercenter/.env` 文件：

```env
# 数据库配置
database.default.hostname = localhost
database.default.database = usercenter
database.default.username = your_username
database.default.password = your_password

# 应用配置
app.baseURL = 'http://usercenter.example.com/'

# JWT密钥（需要生成）
authjwt.keys.default.0.secret = 'your_jwt_secret_key'
```

生成JWT密钥：

```bash
php -r 'echo base64_encode(random_bytes(32));'
```

### 2. 运行数据库迁移

```bash
cd usercenter
php spark migrate
```

### 3. 配置Web服务器

参考 `部署说明.md` 文件配置Apache或Nginx。

### 4. 创建应用

在数据库中创建测试应用：

```sql
INSERT INTO applications (app_name, app_id, app_secret, status, created_at, updated_at)
VALUES ('测试应用', 'test_app', 'test_secret', 1, NOW(), NOW());
```

**注意**：`app_secret` 需要加密存储，请参考 `部署说明.md`。

## API接口

### SSO API（业务网站调用）

- `POST /api/sso/verify` - 验证用户登录状态
- `POST /api/sso/heartbeat` - 发送活动心跳
- `POST /api/sso/logout` - 统一退出登录

### 前端API（H5/APP调用）

- `POST /api/auth/register` - 用户注册
- `POST /api/auth/login` - 用户登录
- `GET /api/auth/user` - 获取当前用户信息
- `POST /api/auth/refresh` - 刷新Token
- `POST /api/auth/logout` - 退出登录

详细API文档请参考 `业务网站API调用示例.md`。

## 数据库表结构

- `users` - 用户表
- `auth_identities` - 用户身份表
- `auth_logins` - 登录记录表
- `auth_token_logins` - Token登录记录表
- `auth_remember_tokens` - 记住登录Token表
- `auth_groups_users` - 用户组关联表
- `auth_permissions_users` - 用户权限表
- `applications` - 应用管理表
- `user_login_logs` - 用户登录日志表
- `user_activities` - 用户活动记录表
- `system_config` - 系统配置表

## 配置说明

### 默认退出时间

系统默认30分钟无操作自动退出，可在 `system_config` 表中修改：

```sql
UPDATE system_config SET config_value = '3600' WHERE config_key = 'default_logout_time';
```

### 心跳间隔

推荐业务网站每5分钟发送一次心跳，可在 `system_config` 表中查看：

```sql
SELECT * FROM system_config WHERE config_key = 'heartbeat_interval';
```

## 开发规范

- 严格按照 CodeIgniter Shield 官方文档实现
- 遵循 CodeIgniter 4 编码规范
- 所有API接口返回JSON格式

## 文档

- [需求文档](需求文档-用户中心系统.md)
- [业务网站API调用示例](业务网站API调用示例.md)
- [部署说明](部署说明.md)

## 许可证

MIT License

## 支持

如有问题，请查看文档或提交Issue。

