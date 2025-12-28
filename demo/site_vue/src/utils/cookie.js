/**
 * Cookie工具函数
 */

/**
 * 获取Cookie值
 * @param {string} name Cookie名称
 * @returns {string|null} Cookie值
 */
export function getCookie(name) {
  if (!document.cookie) {
    return null;
  }
  
  // 方法1：使用标准方式解析
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  if (parts.length === 2) {
    const cookieValue = parts.pop().split(';').shift();
    // 尝试解码（如果被编码了）
    try {
      return decodeURIComponent(cookieValue);
    } catch (e) {
      return cookieValue;
    }
  }
  
  // 方法2：如果标准方式失败，尝试精确匹配
  const cookies = document.cookie.split(';');
  for (let i = 0; i < cookies.length; i++) {
    const cookie = cookies[i].trim();
    if (cookie.startsWith(name + '=')) {
      const cookieValue = cookie.substring(name.length + 1);
      try {
        return decodeURIComponent(cookieValue);
      } catch (e) {
        return cookieValue;
      }
    }
  }
  
  return null;
}

/**
 * 设置Cookie
 * @param {string} name Cookie名称
 * @param {string} value Cookie值
 * @param {number} days 过期天数
 */
export function setCookie(name, value, days = 0) {
  let expires = '';
  if (days) {
    const date = new Date();
    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
    expires = `; expires=${date.toUTCString()}`;
  }
  document.cookie = `${name}=${value}${expires}; path=/`;
}

/**
 * 删除Cookie
 * @param {string} name Cookie名称
 */
export function deleteCookie(name) {
  document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
}

/**
 * 获取所有Cookie
 * @returns {Object} Cookie对象
 */
export function getAllCookies() {
  const cookies = {};
  if (document.cookie) {
    document.cookie.split(';').forEach(cookie => {
      const parts = cookie.trim().split('=');
      if (parts.length === 2) {
        cookies[parts[0]] = decodeURIComponent(parts[1]);
      }
    });
  }
  return cookies;
}

