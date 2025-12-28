# SSO系统API接口文档

## 一、概述

本文档详细说明用户中心SSO系统的所有API接口，包括接口地址、请求方式、参数说明、响应格式等。

## 二、接口规范

### 2.1 标准接口规范

**Token传递方式（标准）：**
- Token通过`Authorization`头传递：`Authorization: Bearer <token>`
- 不再在请求体中传递Token（避免重复）

**应用授权信息传递方式：**
- 通过请求体传递（JSON或表单数据）：
  ```json
  {
    "app_id": "app001",
    "app_secret": "..."
  }
  ```

**兼容性说明：**
- 为了兼容CI4等使用表单数据的客户端，接口仍然支持从POST参数获取Token
- 但新客户端应该遵循标准规范，只通过Authorization头传递Token

### 2.2 响应格式

**成功响应：**
```json
{
  "success": true,
  "message": "操作成功",
  "data": {
    // 具体数据
  }
}
```

**失败响应：**
```json
{
  "success": false,
  "message": "错误信息",
  "status": 401,
  "error": 401
}
```

## 三、业务网站接口（面向业务网站）

### 3.1 验证登录状态接口

**接口地址：** `POST /api/sso/verify`

**功能说明：** 验证用户在用户中心的登录状态

**请求头：**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**请求参数（JSON body）：**
```json
{
  "app_id": "app001",
  "app_secret": "..."
}
```

**兼容方式（表单数据）：**
```
Content-Type: application/x-www-form-urlencoded

app_id=app001&app_secret=...
```

**响应示例：**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "username": "user123"
  }
}
```

**错误响应：**
```json
{
  "success": false,
  "message": "未登录或登录状态已过期"
}
```

**使用场景：**
- 业务网站检查用户是否在用户中心已登录
- 同域网站Filter自动检查共享Cookie时调用
- 跨域网站验证Token时调用

### 3.2 活动心跳接口

**接口地址：** `POST /api/sso/heartbeat`

**功能说明：** 业务网站向用户中心发送用户活动心跳，更新用户最后活动时间

**请求头：**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**请求参数（JSON body）：**
```json
{
  "app_id": "app001",
  "app_secret": "...",
  "user_id": 1
}
```

**响应示例：**
```json
{
  "success": true,
  "message": "心跳更新成功"
}
```

**使用场景：**
- 业务网站定期发送心跳（推荐间隔：60秒）
- 更新用户最后活动时间，防止自动退出

### 3.3 退出登录接口

**接口地址：** `POST /api/sso/logout`

**功能说明：** 业务网站通知用户中心用户退出登录

**请求头：**
```
Authorization: Bearer <token>
Content-Type: application/json
```

**请求参数（JSON body）：**
```json
{
  "app_id": "app001",
  "app_secret": "..."
}
```

**响应示例：**
```json
{
  "success": true,
  "message": "退出登录成功"
}
```

**功能说明：**
- 记录退出时间（更新`user_login_logs`表的`logout_time`字段）
- 清除用户中心Session
- 清除共享Cookie（`sso_login_token`）
- 清除Remember-me tokens

**使用场景：**
- 跨域业务网站退出登录时调用
- 确保用户中心同步退出

## 四、前端接口（面向H5/APP）

### 4.1 用户注册接口

**接口地址：** `POST /api/auth/register`

**功能说明：** 用户注册

**认证方式：** 无需认证

**请求参数：**
```json
{
  "username": "user123",
  "password": "password123"
}
```

**响应示例：**
```json
{
  "success": true,
  "message": "注册成功",
  "data": {
    "user": {
      "id": 1,
      "username": "user123"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
  }
}
```

**错误响应：**
```json
{
  "success": false,
  "message": "注册失败：用户名已存在"
}
```

### 4.2 用户登录接口

**接口地址：** `POST /api/auth/login`

**功能说明：** 用户登录

**认证方式：** 无需认证

**请求参数：**
```json
{
  "username": "user123",
  "password": "password123",
  "remember_me": true
}
```

**响应示例：**
```json
{
  "success": true,
  "message": "登录成功",
  "data": {
    "user": {
      "id": 1,
      "username": "user123"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
  }
}
```

**功能说明：**
- 验证用户名和密码
- 创建Session
- 生成JWT Token
- 记录登录日志
- 更新用户最后活动时间

### 4.3 获取用户信息接口

**接口地址：** `GET /api/auth/user`

**功能说明：** 获取当前登录用户信息

**认证方式：** JWT Token（通过Authorization头传递）

**请求头：**
```
Authorization: Bearer <token>
```

**响应示例：**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "username": "user123",
    "last_activity_at": "2024-12-24 12:00:00",
    "created_at": "2024-12-18 08:01:46"
  }
}
```

**错误响应：**
```json
{
  "success": false,
  "message": "Token验证失败：Invalid JWT",
  "status": 401
}
```

### 4.4 刷新Token接口

**接口地址：** `POST /api/auth/refresh`

**功能说明：** 刷新JWT Token

**认证方式：** JWT Token（旧Token）

**请求头：**
```
Authorization: Bearer <token>
```

**响应示例：**
```json
{
  "success": true,
  "message": "Token刷新成功",
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
  }
}
```

### 4.5 退出登录接口

**接口地址：** `POST /api/auth/logout`

**功能说明：** 用户退出登录

**认证方式：** JWT Token

**请求头：**
```
Authorization: Bearer <token>
```

**响应示例：**
```json
{
  "success": true,
  "message": "退出登录成功"
}
```

## 五、CORS配置

### 5.1 CORS支持

所有API接口都支持CORS（跨域资源共享），包括：
- `Access-Control-Allow-Origin`: 允许的源（动态设置）
- `Access-Control-Allow-Credentials`: 允许携带凭证
- `Access-Control-Allow-Methods`: 允许的HTTP方法
- `Access-Control-Allow-Headers`: 允许的请求头

### 5.2 OPTIONS预检请求

所有API接口都支持OPTIONS预检请求，返回204状态码。

**示例：**
```
OPTIONS /api/sso/verify HTTP/1.1
Origin: http://sso3.my

响应：
HTTP/1.1 204 No Content
Access-Control-Allow-Origin: http://sso3.my
Access-Control-Allow-Credentials: true
Access-Control-Allow-Methods: POST, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization
```

## 六、错误码说明

| 错误码 | 说明 |
|--------|------|
| 400 | 请求参数错误 |
| 401 | 未授权（未登录或Token无效） |
| 403 | 禁止访问（应用授权失败） |
| 404 | 接口不存在 |
| 500 | 服务器内部错误 |

## 七、接口调用示例

### 7.1 PHP示例（CodeIgniter 4）

```php
// 使用UserCenterClient库
$userCenter = new \App\Libraries\UserCenterClient();

// 验证登录状态
$userInfo = $userCenter->verifyLogin('Bearer ' . $token);

// 发送心跳
$userCenter->sendHeartbeat($userId, 'Bearer ' . $token);

// 退出登录
$userCenter->logout('Bearer ' . $token);
```

### 7.2 JavaScript示例（Vue3）

```javascript
// 使用API封装
import { callUserCenterAPI } from './services/api.js';

// 验证登录状态
const result = await callUserCenterAPI('/api/sso/verify', {
  method: 'POST',
  body: JSON.stringify({
    app_id: config.appId,
    app_secret: config.appSecret
  })
});

// 发送心跳
await callUserCenterAPI('/api/sso/heartbeat', {
  method: 'POST',
  body: JSON.stringify({
    app_id: config.appId,
    app_secret: config.appSecret,
    user_id: userId
  })
});

// 退出登录
await callUserCenterAPI('/api/sso/logout', {
  method: 'POST',
  body: JSON.stringify({
    app_id: config.appId,
    app_secret: config.appSecret
  })
});
```

## 八、安全注意事项

1. **应用密钥安全**：
   - `app_secret`应该存储在服务器端，不要暴露在前端代码中
   - 使用加密存储（数据库中的`app_secret`字段已加密）

2. **Token安全**：
   - Token应该通过HTTPS传输
   - Token有过期时间，定期刷新
   - 退出登录时立即清除Token

3. **CORS安全**：
   - 生产环境应该限制`Access-Control-Allow-Origin`为特定域名
   - 当前实现为动态设置（根据请求的Origin），适合开发环境

---

**文档版本**: v1.0  
**创建日期**: 2024年12月  
**最后更新**: 2024年12月

