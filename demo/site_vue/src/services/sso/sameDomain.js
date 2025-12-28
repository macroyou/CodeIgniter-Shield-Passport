/**
 * 同域网站SSO实现
 * 通过共享Cookie实现同步登录
 */
import config from '../../config/sso.js';
import { getCookie } from '../../utils/cookie.js';
import { callUserCenterAPI, saveToken, clearToken } from '../api.js';

/**
 * 检查登录状态
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function checkLoginStatus() {
  // 读取共享Cookie
  // 注意：需要尝试读取带前缀和不带前缀的Cookie名称
  let token = getCookie(config.cookieName);
  
  // 如果没找到，尝试读取所有Cookie并打印调试信息
  if (!token) {
    const allCookies = document.cookie;
    console.log('同域SSO：未找到共享Cookie，当前所有Cookie:', allCookies);
    console.log('同域SSO：尝试读取的Cookie名称:', config.cookieName);
    
    // 尝试读取可能的Cookie名称变体
    const possibleNames = [
      config.cookieName,
      'sso_login_token',
      'sso_login_token' // 不带前缀
    ];
    
    for (const name of possibleNames) {
      token = getCookie(name);
      if (token) {
        console.log('同域SSO：找到Cookie，名称:', name);
        break;
      }
    }
  }
  
  if (!token) {
    console.log('同域SSO：未找到共享Cookie');
    return null;
  }
  
  console.log('同域SSO：找到共享Cookie，Token长度:', token.length, '开始验证token');
  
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
    
    console.log('同域SSO：API验证结果', result);
    
    if (result.success && result.data) {
      // 验证成功，保存token到localStorage作为备份
      saveToken(token);
      console.log('同域SSO：登录状态验证成功', result.data);
      return result.data;
    } else {
      console.warn('同域SSO：Token验证失败', result.message);
      clearToken();
      return null;
    }
  } catch (error) {
    console.error('同域SSO：验证token失败', error);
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
  
  console.log('同域SSO：跳转到用户中心登录', loginUrl);
  console.log('同域SSO：当前路径', currentPath);
  console.log('同域SSO：回调URL', callbackUrl);
  window.location.href = loginUrl;
}

/**
 * 退出登录
 */
export function logout() {
  // 清除本地token
  clearToken();
  
  // 跳转到用户中心退出（用户中心会同步清除所有同域网站的Cookie）
  const logoutUrl = `${config.userCenterApiUrl}/logout`;
  console.log('同域SSO：跳转到用户中心退出', logoutUrl);
  window.location.href = logoutUrl;
}

/**
 * 发送心跳
 * @param {number} userId 用户ID
 * @returns {Promise<boolean>}
 */
export async function sendHeartbeat(userId) {
  const token = getCookie(config.cookieName);
  
  if (!token) {
    return false;
  }
  
  try {
    const result = await callUserCenterAPI('/api/sso/heartbeat', {
      method: 'POST',
      body: JSON.stringify({
        app_id: config.appId,
        app_secret: config.appSecret,
        user_id: userId,
        token: token
      })
    });
    
    return result.success === true;
  } catch (error) {
    console.error('同域SSO：心跳发送失败', error);
    return false;
  }
}

