/**
 * 跨域网站SSO实现
 * 通过URL参数传递token实现快捷登录
 */
import config from '../../config/sso.js';
import { callUserCenterAPI, saveToken, clearToken } from '../api.js';

/**
 * 检查登录状态
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function checkLoginStatus() {
  // 从localStorage读取token
  const token = localStorage.getItem(config.tokenKey);
  
  if (!token) {
    console.log('跨域SSO：未找到token');
    return null;
  }
  
  console.log('跨域SSO：找到token，开始验证');
  
  try {
    // 调用用户中心API验证token
    const result = await callUserCenterAPI('/api/sso/verify', {
      method: 'POST',
      body: JSON.stringify({
        app_id: config.appId,
        app_secret: config.appSecret,
        token: token
      })
    });
    
    if (result.success && result.data) {
      // 验证成功
      return result.data;
    } else {
      console.warn('跨域SSO：Token验证失败', result.message);
      clearToken();
      return null;
    }
  } catch (error) {
    console.error('跨域SSO：验证token失败', error);
    clearToken();
    return null;
  }
}

/**
 * 处理登录回调
 * 从URL参数中获取token并验证
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function handleLoginCallback() {
  const urlParams = new URLSearchParams(window.location.search);
  const token = urlParams.get('token');
  
  if (!token) {
    console.log('跨域SSO：URL中未找到token参数');
    return null;
  }
  
  console.log('跨域SSO：从URL获取token，开始验证');
  console.log('跨域SSO：Token长度', token.length);
  
  try {
    // 调用用户中心API验证token
    const result = await callUserCenterAPI('/api/sso/verify', {
      method: 'POST',
      body: JSON.stringify({
        app_id: config.appId,
        app_secret: config.appSecret,
        token: token
      })
    });
    
    console.log('跨域SSO：API验证结果', result);
    
    if (result.success && result.data) {
      // 验证成功，保存token
      saveToken(token);
      
      // 清除URL中的token参数，并跳转到根路径（避免URL叠加）
      // 如果当前路径是回调路径，跳转到根路径；否则保持当前路径但移除查询参数
      const currentPath = window.location.pathname;
      const callbackPath = config.callbackUrl.startsWith('/') ? config.callbackUrl : '/' + config.callbackUrl;
      
      // 如果当前路径是回调路径，跳转到根路径
      if (currentPath === callbackPath || currentPath.endsWith(callbackPath)) {
        window.history.replaceState({}, '', '/');
      } else {
        // 否则只移除查询参数
        window.history.replaceState({}, '', currentPath);
      }
      
      console.log('跨域SSO：登录成功，用户信息', result.data);
      return result.data;
    } else {
      console.warn('跨域SSO：Token验证失败', result.message);
      clearToken();
      return null;
    }
  } catch (error) {
    console.error('跨域SSO：验证token失败', error);
    console.error('跨域SSO：错误详情', error.message);
    clearToken();
    return null;
  }
}

/**
 * 跳转到登录页面
 */
export function redirectToLogin() {
  // 获取基础URL（根路径），避免URL叠加
  // 如果当前路径是回调路径，使用根路径；否则使用当前路径
  const currentPath = window.location.pathname;
  const callbackPath = config.callbackUrl.startsWith('/') ? config.callbackUrl : '/' + config.callbackUrl;
  
  // 如果当前路径是回调路径，使用根路径作为基础URL
  let baseUrl;
  if (currentPath === callbackPath || currentPath.endsWith(callbackPath)) {
    baseUrl = window.location.origin + '/';
  } else {
    // 否则使用当前路径（去除查询参数和哈希）
    baseUrl = window.location.origin + currentPath;
  }
  
  // 确保 callbackUrl 以 / 开头，避免双斜杠
  const callbackPathNormalized = config.callbackUrl.startsWith('/') ? config.callbackUrl : '/' + config.callbackUrl;
  
  // 拼接回调URL（如果baseUrl不是根路径，需要拼接回调路径）
  let callbackUrl;
  if (baseUrl.endsWith('/')) {
    // 如果baseUrl是根路径，直接拼接回调路径（去除开头的斜杠）
    callbackUrl = baseUrl.replace(/\/$/, '') + callbackPathNormalized;
  } else {
    // 如果baseUrl不是根路径，说明是其他页面，回调应该回到根路径的回调地址
    callbackUrl = window.location.origin + callbackPathNormalized;
  }
  
  const loginUrl = `${config.userCenterApiUrl}/login?redirect_url=${encodeURIComponent(callbackUrl)}`;
  
  console.log('跨域SSO：跳转到用户中心登录', loginUrl);
  console.log('跨域SSO：当前路径', currentPath);
  console.log('跨域SSO：回调URL', callbackUrl);
  window.location.href = loginUrl;
}

/**
 * 退出登录
 * 遵循标准接口规范：
 * - app_id, app_secret: 通过JSON body传递
 * - token: 仅通过Authorization头传递（标准方式），不再在body中重复
 */
export async function logout() {
  const token = localStorage.getItem(config.tokenKey);
  
  // 如果有token，先调用用户中心退出接口
  if (token) {
    try {
      // token通过apiRequest自动添加到Authorization头中
      // body中只包含app_id和app_secret，符合标准规范
      await callUserCenterAPI('/api/sso/logout', {
        method: 'POST',
        body: JSON.stringify({
          app_id: config.appId,
          app_secret: config.appSecret
        })
      });
    } catch (error) {
      console.error('跨域SSO：调用退出接口失败', error);
      // 即使调用失败，也要清除本地token
    }
  }
  
  // 清除本地token
  clearToken();
  
  // 刷新页面
  console.log('跨域SSO：退出登录，不刷新页面');
  //window.location.reload();
}

/**
 * 发送心跳
 * 遵循标准接口规范：
 * - app_id, app_secret, user_id: 通过JSON body传递
 * - token: 仅通过Authorization头传递（标准方式），不再在body中重复
 * @param {number} userId 用户ID
 * @returns {Promise<boolean>}
 */
export async function sendHeartbeat(userId) {
  const token = localStorage.getItem(config.tokenKey);
  
  if (!token) {
    return false;
  }
  
  try {
    // token通过apiRequest自动添加到Authorization头中
    // body中只包含app_id、app_secret和user_id，符合标准规范
    const result = await callUserCenterAPI('/api/sso/heartbeat', {
      method: 'POST',
      body: JSON.stringify({
        app_id: config.appId,
        app_secret: config.appSecret,
        user_id: userId
      })
    });
    
    return result.success === true;
  } catch (error) {
    console.error('跨域SSO：心跳发送失败', error);
    return false;
  }
}

