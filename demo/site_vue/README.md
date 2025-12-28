# Vue3 业务网站 - SSO 单点登录

纯前端 Vue3 业务网站，支持与用户中心进行 SSO 单点登录集成。

## 功能特性

- ✅ 支持同域网站（通过共享Cookie同步登录）
- ✅ 支持跨域网站（通过Token传递快捷登录）
- ✅ 自动检查登录状态
- ✅ 用户信息查询
- ✅ 心跳机制保持登录状态
- ✅ 统一退出登录

## 技术栈

- Vue 3.4+
- Vite 5.0+
- 纯前端实现，无需后端

## 安装和运行

### 安装依赖

```bash
npm install
```

### 开发模式

```bash
npm run dev
```

访问 http://localhost:3000

### 构建生产版本

```bash
npm run build
```

### 预览生产版本

```bash
npm run preview
```

## 配置说明

### SSO配置（`src/config/sso.js`）

```javascript
export default {
  // 登录类型：1=同域网站，2=跨域网站
  loginType: 1,
  
  // 用户中心API地址
  userCenterApiUrl: 'http://usercenter.sso.my',
  
  // 登录回调地址（跨域使用）
  callbackUrl: '/loginback',
  
  // Cookie名称（同域使用）
  cookieName: 'sso_login_token',
  
  // localStorage key（跨域使用）
  tokenKey: 'sso_token',
  
  // 应用ID和密钥（需要从用户中心获取）
  appId: 'your_app_id',
  appSecret: 'your_app_secret',
  
  // 心跳间隔（秒）
  heartbeatInterval: 300,
}
```

### 配置说明

1. **loginType**: 
   - `1` = 同域网站，使用共享Cookie机制
   - `2` = 跨域网站，使用Token传递机制

2. **userCenterApiUrl**: 用户中心的API地址

3. **appId 和 appSecret**: 
   - 需要在用户中心注册应用获取
   - 用于调用用户中心API接口

4. **cookieName**: 
   - 同域网站使用的共享Cookie名称
   - 注意：如果用户中心设置了Cookie前缀，需要包含前缀

## 使用说明

### 同域网站配置（loginType=1）

1. 确保业务网站与用户中心在同一主域名下（如：`*.sso.my`）
2. 用户中心设置的共享Cookie domain 为 `.sso.my`
3. 前端会自动读取共享Cookie并验证登录状态

### 跨域网站配置（loginType=2）

1. 业务网站可以与用户中心不同域名
2. 登录流程：
   - 点击登录 → 跳转到用户中心
   - 登录成功 → 重定向回业务网站（URL带token参数）
   - 业务网站接收token并验证

## 项目结构

```
site_vue/
├── src/
│   ├── config/
│   │   └── sso.js              # SSO配置
│   ├── services/
│   │   ├── api.js              # API请求封装
│   │   ├── user.js             # 用户信息服务
│   │   └── sso/
│   │       ├── index.js        # SSO服务统一入口
│   │       ├── sameDomain.js   # 同域实现
│   │       └── crossDomain.js  # 跨域实现
│   ├── composables/
│   │   └── useAuth.js          # 认证状态管理
│   ├── utils/
│   │   └── cookie.js          # Cookie工具函数
│   ├── App.vue                 # 主组件
│   └── main.js                 # 入口文件
├── index.html
├── vite.config.js
└── package.json
```

## API接口说明

### 1. 验证登录状态
- **接口**: `POST /api/sso/verify`
- **用途**: 验证token并获取用户信息

### 2. 获取用户信息
- **接口**: `GET /api/auth/user`
- **用途**: 获取当前登录用户的详细信息

### 3. 心跳更新
- **接口**: `POST /api/sso/heartbeat`
- **用途**: 保持登录状态，更新活动时间

### 4. 退出登录
- **接口**: `POST /api/sso/logout`
- **用途**: 退出登录（跨域使用）

## 注意事项

1. **Cookie读取限制**:
   - 同域场景需要用户中心设置的Cookie `HttpOnly=false`
   - 当前用户中心已设置为 `false`，可以正常读取

2. **CORS配置**:
   - 用户中心API需要配置CORS，允许业务网站跨域调用
   - 当前 `/api/sso/check` 和 `/api/sso/verify` 已支持CORS

3. **Token安全**:
   - 同域：Cookie自动携带，相对安全
   - 跨域：localStorage存储，注意XSS防护

4. **登录状态同步**:
   - 同域：Cookie变化时，前端需要重新检查
   - 跨域：localStorage不会自动同步，需要手动刷新

## 开发说明

### 修改配置

编辑 `src/config/sso.js` 文件，根据实际情况修改配置项。

### 添加新功能

1. 在 `src/services/` 目录下创建新的服务文件
2. 在组件中使用 `useAuth()` 获取认证状态
3. 调用相应的服务方法

## 与CodeIgniter 4逻辑一致性

本实现与现有的CodeIgniter 4业务网站逻辑保持一致：

| 功能 | CodeIgniter 4 | Vue3 前端 |
|------|--------------|-----------|
| 同域登录 | 读取共享Cookie，Filter自动同步 | 读取共享Cookie，手动调用API验证 |
| 跨域登录 | 重定向到用户中心，回调接收token | 重定向到用户中心，回调接收token |
| 退出登录 | 同域跳转用户中心，跨域调用API | 同域跳转用户中心，跨域调用API |
| Token存储 | Session | localStorage（跨域）或Cookie（同域） |
| 心跳机制 | 业务网站调用API | 前端定时调用API |

## 许可证

MIT

