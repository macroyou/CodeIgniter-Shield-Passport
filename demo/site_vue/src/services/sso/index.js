/**
 * SSO服务统一入口
 * 根据配置自动选择同域或跨域实现
 */
import config from '../../config/sso.js';
import * as sameDomain from './sameDomain.js';
import * as crossDomain from './crossDomain.js';

// 根据配置选择实现
const ssoService = config.loginType === 1 ? sameDomain : crossDomain;

/**
 * 检查登录状态
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function checkLoginStatus() {
  return ssoService.checkLoginStatus();
}

/**
 * 处理登录回调（仅跨域使用）
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function handleLoginCallback() {
  if (config.loginType === 2) {
    return crossDomain.handleLoginCallback();
  }
  return null;
}

/**
 * 跳转到登录页面
 */
export function redirectToLogin() {
  ssoService.redirectToLogin();
}

/**
 * 退出登录
 */
export async function logout() {
  await ssoService.logout();
}

/**
 * 发送心跳
 * @param {number} userId 用户ID
 * @returns {Promise<boolean>}
 */
export async function sendHeartbeat(userId) {
  return ssoService.sendHeartbeat(userId);
}

