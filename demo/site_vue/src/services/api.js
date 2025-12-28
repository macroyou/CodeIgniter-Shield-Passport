/**
 * API请求封装
 */
import config from '../config/sso.js';
import { getCookie } from '../utils/cookie.js';

/**
 * 获取当前token
 * @returns {string|null}
 */
function getToken() {
  if (config.loginType === 1) {
    // 同域：从Cookie读取
    return getCookie(config.cookieName);
  } else {
    // 跨域：从localStorage读取
    return localStorage.getItem(config.tokenKey);
  }
}

/**
 * 保存token
 * @param {string} token
 */
export function saveToken(token) {
  if (config.loginType === 1) {
    // 同域：token存储在Cookie中（由用户中心设置），这里不需要操作
    // 但可以将token保存到localStorage作为备份
    if (token) {
      localStorage.setItem(config.tokenKey, token);
    }
  } else {
    // 跨域：保存到localStorage
    if (token) {
      localStorage.setItem(config.tokenKey, token);
    } else {
      localStorage.removeItem(config.tokenKey);
    }
  }
}

/**
 * 清除token
 */
export function clearToken() {
  if (config.loginType === 1) {
    // 同域：Cookie由用户中心管理，这里只清除localStorage备份
    localStorage.removeItem(config.tokenKey);
  } else {
    // 跨域：清除localStorage
    localStorage.removeItem(config.tokenKey);
  }
}

/**
 * API请求封装
 * @param {string} url 请求URL
 * @param {Object} options 请求选项
 * @returns {Promise<Response>}
 */
export async function apiRequest(url, options = {}) {
  const token = getToken();
  
  const headers = {
    'Content-Type': 'application/json',
    ...options.headers
  };
  
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }
  
  const response = await fetch(url, {
    ...options,
    headers
  });
  
  return response;
}

/**
 * 调用用户中心API
 * @param {string} endpoint API端点
 * @param {Object} options 请求选项
 * @returns {Promise<Object>}
 */
export async function callUserCenterAPI(endpoint, options = {}) {
  const url = `${config.userCenterApiUrl}${endpoint}`;
  
  try {
    const response = await apiRequest(url, options);
    
    // 检查响应状态
    if (!response.ok) {
      // 尝试解析错误信息
      let errorMessage = `HTTP ${response.status}`;
      try {
        const errorData = await response.json();
        errorMessage = errorData.message || errorMessage;
      } catch (e) {
        // 如果无法解析JSON，使用状态文本
        errorMessage = response.statusText || errorMessage;
      }
      
      console.error('API请求失败:', {
        url,
        status: response.status,
        statusText: response.statusText,
        message: errorMessage
      });
      
      throw new Error(errorMessage);
    }
    
    return await response.json();
  } catch (error) {
    // 如果是网络错误（如CORS），提供更详细的错误信息
    if (error instanceof TypeError && error.message.includes('fetch')) {
      console.error('API请求网络错误（可能是CORS问题）:', {
        url,
        error: error.message
      });
      throw new Error('网络请求失败，可能是CORS配置问题。请检查用户中心API的CORS设置。');
    }
    throw error;
  }
}

