/**
 * 用户信息服务
 */
import { callUserCenterAPI } from './api.js';

/**
 * 获取用户详细信息
 * @returns {Promise<Object|null>} 用户信息或null
 */
export async function getUserInfo() {
  try {
    // 调用用户中心API获取用户信息
    // 注意：这里需要根据实际的用户中心API接口调整
    const result = await callUserCenterAPI('/api/auth/user', {
      method: 'GET'
    });
    
    if (result.success && result.data) {
      return result.data;
    }
    
    return null;
  } catch (error) {
    console.error('获取用户信息失败', error);
    return null;
  }
}

