/**
 * 认证状态管理 Composable
 */
import { ref, onMounted, onUnmounted } from 'vue';
import * as ssoService from '../services/sso/index.js';
import { sendHeartbeat } from '../services/sso/index.js';
import { getUserInfo } from '../services/user.js';
import config from '../config/sso.js';
import { clearToken } from '../services/api.js';

// 全局状态
const isLoggedIn = ref(false);
const userInfo = ref(null);
const isLoading = ref(false);
const heartbeatTimer = ref(null);

/**
 * 检查登录状态
 */
export async function checkAuth() {
  isLoading.value = true;
  
  try {
    // 先检查登录回调（跨域场景）
    // 检查 URL 中是否有 token 参数
    const urlParams = new URLSearchParams(window.location.search);
    const hasTokenInUrl = urlParams.has('token');
    
    if (config.loginType === 2 && hasTokenInUrl) {
      console.log('检测到 URL 中的 token，开始处理登录回调');
      const callbackUser = await ssoService.handleLoginCallback();
      if (callbackUser) {
        console.log('登录回调成功，用户信息', callbackUser);
        userInfo.value = callbackUser;
        isLoggedIn.value = true;
        
        // 登录回调成功后，立即获取用户详细信息
        // token 已经在 handleLoginCallback 中保存到 localStorage
        try {
          console.log('开始获取用户详细信息...');
          const detailInfo = await getUserInfo();
          console.log('获取用户详细信息成功', detailInfo);
          if (detailInfo) {
            // 合并详细信息
            userInfo.value = { ...userInfo.value, ...detailInfo };
            console.log('合并后的用户信息', userInfo.value);
          }
        } catch (error) {
          console.error('获取用户详细信息失败', error);
          // 如果获取详细信息失败，至少显示基本用户信息
        }
        
        isLoading.value = false;
        startHeartbeat();
        return;
      }
    }
    
    // 检查当前登录状态
    const user = await ssoService.checkLoginStatus();
    
    if (user) {
      userInfo.value = user;
      isLoggedIn.value = true;
      
      // 获取用户详细信息
      try {
        const detailInfo = await getUserInfo();
        if (detailInfo) {
          userInfo.value = { ...userInfo.value, ...detailInfo };
        }
      } catch (error) {
        console.warn('获取用户详细信息失败', error);
      }
      
      startHeartbeat();
    } else {
      userInfo.value = null;
      isLoggedIn.value = false;
      stopHeartbeat();
    }
  } catch (error) {
    console.error('检查登录状态失败', error);
    userInfo.value = null;
    isLoggedIn.value = false;
    stopHeartbeat();
  } finally {
    isLoading.value = false;
  }
}

/**
 * 登录
 */
export function login() {
  ssoService.redirectToLogin();
}

/**
 * 退出登录
 */
export async function logout() {
  isLoading.value = true;
  
  try {
    await ssoService.logout();
    // logout方法内部会处理跳转或刷新，这里不需要额外操作
  } catch (error) {
    console.error('退出登录失败', error);
    // 即使退出失败，也清除本地状态
    userInfo.value = null;
    isLoggedIn.value = false;
    stopHeartbeat();
    isLoading.value = false;
  }
}

/**
 * 启动心跳
 */
function startHeartbeat() {
  if (heartbeatTimer.value) {
    return;
  }
  
  if (!userInfo.value || !userInfo.value.user_id) {
    return;
  }
  
  heartbeatTimer.value = setInterval(async () => {
    if (isLoggedIn.value && userInfo.value) {
      try {
        await sendHeartbeat(userInfo.value.user_id);
        console.log('心跳发送成功');
      } catch (error) {
        console.error('心跳发送失败', error);
      }
    }
  }, config.heartbeatInterval * 1000);
  
  console.log('心跳已启动，间隔', config.heartbeatInterval, '秒');
}

/**
 * 停止心跳
 */
function stopHeartbeat() {
  if (heartbeatTimer.value) {
    clearInterval(heartbeatTimer.value);
    heartbeatTimer.value = null;
    console.log('心跳已停止');
  }
}

/**
 * 刷新用户信息
 */
export async function refreshUserInfo() {
  if (!isLoggedIn.value) {
    return;
  }
  
  try {
    const detailInfo = await getUserInfo();
    if (detailInfo) {
      userInfo.value = { ...userInfo.value, ...detailInfo };
    }
  } catch (error) {
    console.error('刷新用户信息失败', error);
  }
}

/**
 * 使用认证状态
 */
export function useAuth() {
  // 组件挂载时检查登录状态
  // 只在页面加载时检查，不在切换标签时检查
  onMounted(() => {
    // 同域网站：检查退出标记Cookie（用户中心退出后设置的）
    if (config.loginType === 1) {
      const checkLogoutCookie = () => {
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
          const [name, value] = cookie.trim().split('=');
          if (name === 'sso_clear_cache' && value === '1') {
            console.log('检测到退出标记Cookie，清除登录状态');
            // 清除本地状态
            userInfo.value = null;
            isLoggedIn.value = false;
            stopHeartbeat();
            clearToken();
            // 清除Cookie
            document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
            // 刷新页面
            window.location.reload();
            return;
          }
        }
      };
      checkLogoutCookie();
    }
    
    checkAuth();
  });
  
  // 组件卸载时停止心跳
  onUnmounted(() => {
    stopHeartbeat();
  });
  
  return {
    isLoggedIn,
    userInfo,
    isLoading,
    checkAuth,
    login,
    logout,
    refreshUserInfo
  };
}

