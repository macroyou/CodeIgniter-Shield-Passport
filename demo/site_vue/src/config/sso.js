/**
 * SSO配置
 * 用于区分同域网站和跨域网站的登录逻辑
 */
export default {
  /**
   * 登录类型
   * 1 = 同域网站（同步登录，通过共享Cookie）
   * 2 = 跨域网站（快捷登录，通过redirect_url传递Token）
   * 可以从环境变量读取，如果没有则使用默认值
   */
  loginType: parseInt(import.meta.env.VITE_SSO_LOGIN_TYPE || '2'),
  
  /**
   * 用户中心API地址
   * 可以从环境变量读取，如果没有则使用默认值
   */
  userCenterApiUrl: import.meta.env.VITE_USER_CENTER_API_URL || 'http://usercenter.sso.my',
  
  /**
   * 登录回调地址（跨域使用）
   */
  callbackUrl: '/loginback',
  
  /**
   * Cookie名称（同域使用）
   * 注意：需要考虑Cookie前缀，如果用户中心设置了prefix，需要包含前缀
   */
  cookieName: 'sso_login_token',
  
  /**
   * localStorage key（跨域使用）
   */
  tokenKey: 'sso_token',
  
  /**
   * 应用ID（用于调用用户中心API）
   * 可以从环境变量读取，如果没有则使用默认值
   */
  appId: import.meta.env.VITE_APP_ID || 'vue001',
  
  /**
   * 应用密钥（用于调用用户中心API）
   * 可以从环境变量读取，如果没有则使用默认值
   */
  appSecret: import.meta.env.VITE_APP_SECRET || '4440c18050f8dad851acc9d524b8794a569d26ec94fdf34a9581859c01c1861c',
  
  /**
   * 心跳间隔（秒）
   */
  heartbeatInterval: 60,
}

