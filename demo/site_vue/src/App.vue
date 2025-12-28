<template>
  <div class="app-container">
    <header class="app-header">
      <h1>{{ siteTitle }}</h1>
    </header>
    
    <main class="app-main">
      <div class="login-status-card">
        <h2>登录状态</h2>
        
        <div v-if="isLoading" class="loading">
          正在检查登录状态...
        </div>
        
        <div v-else-if="isLoggedIn" class="logged-in">
          <div class="status-badge success">已登录</div>
          <div class="user-info">
            <p><strong>用户名：</strong>{{ userInfo?.username || '未知' }}</p>
            <p v-if="userInfo?.id"><strong>用户ID：</strong>{{ userInfo.id }}</p>
            <p v-if="userInfo?.last_activity_at"><strong>最后活动时间：</strong>{{ formatDateTime(userInfo.last_activity_at) }}</p>
            <p v-if="userInfo?.created_at"><strong>注册时间：</strong>{{ formatDateTime(userInfo.created_at) }}</p>
          </div>
          <div class="actions">
            <button @click="refreshUserInfo" class="btn btn-secondary">刷新用户信息</button>
            <button @click="handleLogout" class="btn btn-danger">退出登录</button>
          </div>
        </div>
        
        <div v-else class="logged-out">
          <div class="status-badge warning">未登录</div>
          <p class="guest-info">当前用户是游客</p>
          <div class="actions">
            <button @click="handleLogin" class="btn btn-primary">登录</button>
          </div>
        </div>
      </div>
      
      <div class="info-card">
        <h3>系统信息</h3>
        <ul>
          <li><strong>登录类型：</strong>{{ loginTypeText }}</li>
          <li><strong>用户中心：</strong>{{ userCenterUrl }}</li>
          <li><strong>Cookie名称：</strong>{{ cookieName }}</li>
        </ul>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useAuth } from './composables/useAuth.js';
import config from './config/sso.js';

const {
  isLoggedIn,
  userInfo,
  isLoading,
  login,
  logout,
  refreshUserInfo
} = useAuth();

const siteTitle = 'Vue3 业务网站';

const loginTypeText = computed(() => {
  return config.loginType === 1 ? '同域网站（共享Cookie）' : '跨域网站（Token传递）';
});

const userCenterUrl = computed(() => {
  return config.userCenterApiUrl;
});

const cookieName = computed(() => {
  return config.cookieName;
});

function handleLogin() {
  login();
}

async function handleLogout() {
  if (confirm('确定要退出登录吗？')) {
    await logout();
  }
}

function formatDateTime(dateTime) {
  if (!dateTime) return '未知';
  
  // 如果是数组格式（CodeIgniter DateTime对象序列化后的格式）
  if (typeof dateTime === 'object' && dateTime.date) {
    dateTime = dateTime.date;
  }
  
  try {
    // 如果是字符串格式（如 "2025-12-23 12:12:09"），直接格式化
    if (typeof dateTime === 'string') {
      // 处理可能的时区信息
      const dateStr = dateTime.split('.')[0]; // 移除微秒部分
      const date = new Date(dateStr.replace(' ', 'T') + 'Z');
      if (!isNaN(date.getTime())) {
        return date.toLocaleString('zh-CN', {
          year: 'numeric',
          month: '2-digit',
          day: '2-digit',
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit'
        });
      }
    }
    
    // 尝试直接解析
    const date = new Date(dateTime);
    if (!isNaN(date.getTime())) {
      return date.toLocaleString('zh-CN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      });
    }
    
    return dateTime;
  } catch (e) {
    console.warn('日期格式化失败', e, dateTime);
    return String(dateTime);
  }
}
</script>

<style scoped>
.app-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.app-header {
  text-align: center;
  color: white;
  margin-bottom: 30px;
}

.app-header h1 {
  margin: 0;
  font-size: 2.5em;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.app-main {
  max-width: 800px;
  margin: 0 auto;
}

.login-status-card,
.info-card {
  background: white;
  border-radius: 10px;
  padding: 30px;
  margin-bottom: 20px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.login-status-card h2,
.info-card h3 {
  margin-top: 0;
  color: #333;
  border-bottom: 2px solid #667eea;
  padding-bottom: 10px;
}

.loading {
  text-align: center;
  padding: 20px;
  color: #666;
}

.status-badge {
  display: inline-block;
  padding: 5px 15px;
  border-radius: 20px;
  font-weight: bold;
  margin-bottom: 20px;
}

.status-badge.success {
  background: #10b981;
  color: white;
}

.status-badge.warning {
  background: #f59e0b;
  color: white;
}

.user-info {
  margin: 20px 0;
}

.user-info p {
  margin: 10px 0;
  color: #555;
}

.guest-info {
  color: #666;
  font-style: italic;
  margin: 20px 0;
}

.actions {
  margin-top: 20px;
  display: flex;
  gap: 10px;
}

.btn {
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-size: 16px;
  transition: all 0.3s;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.btn-primary {
  background: #667eea;
  color: white;
}

.btn-secondary {
  background: #6b7280;
  color: white;
}

.btn-danger {
  background: #ef4444;
  color: white;
}

.info-card ul {
  list-style: none;
  padding: 0;
}

.info-card li {
  padding: 10px 0;
  border-bottom: 1px solid #eee;
  color: #555;
}

.info-card li:last-child {
  border-bottom: none;
}
</style>

