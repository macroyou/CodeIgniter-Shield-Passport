/**
 * SSO同步登录脚本
 * 用于业务网站检查用户是否已在用户中心登录，并自动完成本地登录
 */
(function() {
    'use strict';
    
    // 配置（需要根据实际情况修改）
    var config = {
        // 用户中心API地址
        userCenterApiUrl: window.SSO_CONFIG?.userCenterApiUrl || 'http://usercenter.sso.my',
        // 业务网站登录回调接口
        callbackUrl: window.SSO_CONFIG?.callbackUrl || '/auth/sso-callback',
        // 检查间隔（毫秒），5分钟内不重复检查
        checkInterval: window.SSO_CONFIG?.checkInterval || 5 * 60 * 1000,
    };
    
    // 检查是否刚刚清除过缓存（通过sessionStorage判断）
    // 如果刚刚清除过，等待一小段时间再检查，避免重复刷新
    var cacheClearedTime = parseInt(window.sessionStorage.getItem('sso_cache_cleared') || '0', 10);
    var now = Date.now();
    if (cacheClearedTime > 0 && (now - cacheClearedTime) < 2000) {
        // 如果刚刚清除过缓存（2秒内），跳过本次检查，避免立即刷新
        console.log('刚刚清除过缓存，跳过本次检查');
        return;
    }
    
    // 检查本地是否已有登录状态
    // 注意：不能完全依赖localStorage，因为退出登录后localStorage可能还在
    // 但如果最近检查过且间隔未过，可以跳过检查（避免频繁请求）
    var lastCheckTime = parseInt(window.localStorage.getItem('sso_last_check_time') || '0', 10);
    if (lastCheckTime > 0 && (now - lastCheckTime) < config.checkInterval) {
        // 但如果是第一次加载页面，仍然应该检查（因为可能是新登录）
        // 通过检查localStorage中是否有标记来判断
        var hasCheckedBefore = window.localStorage.getItem('sso_checked') === 'true';
        if (hasCheckedBefore) {
            return;
        }
    }
    
    // 如果已经有同步脚本在运行，不再重复创建
    if (window.ssoSyncRunning) {
        return;
    }
    window.ssoSyncRunning = true;
    
    // 检查用户中心登录状态
    var checkUrl = config.userCenterApiUrl + '/api/sso/check';
    
    // 生成唯一回调函数名
    var callbackName = 'ssoCallback_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    
    // 创建隐藏iframe
    var iframe = document.createElement('iframe');
    iframe.id = 'sso-check-iframe';
    iframe.style.position = 'absolute';
    iframe.style.width = '1px';
    iframe.style.height = '1px';
    iframe.style.opacity = '0';
    iframe.style.border = 'none';
    iframe.style.pointerEvents = 'none';
    iframe.style.left = '-9999px';
    
    // 设置postMessage监听器
    var messageHandler = function(event) {
        // 验证消息来源（可选，但建议在生产环境中验证）
        // var userCenterOrigin = config.userCenterApiUrl.replace(/^https?:\/\/([^\/]+).*$/, '$1');
        // if (event.origin !== userCenterOrigin) {
        //     return;
        // }
        
        // 检查是否是我们的回调消息
        if (!event.data || event.data.callback !== callbackName) {
            return;
        }
        
        console.log('SSO postMessage收到数据:', event.data);
        
        var data = event.data;
        
        // 清理
        try {
            if (document.getElementById('sso-check-iframe')) {
                document.body.removeChild(iframe);
            }
        } catch (e) {
            console.error('清理iframe失败:', e);
        }
        
        // 移除消息监听器
        window.removeEventListener('message', messageHandler);
        window.ssoSyncRunning = false;
        
        // 标记已检查
        window.localStorage.setItem('sso_checked', 'true');
        window.localStorage.setItem('sso_last_check_time', Date.now().toString());
        
        if (data && data.success && data.logged_in && data.token) {
            console.log('SSO登录成功，准备调用本地登录接口:', data);
            console.log('回调接口URL:', config.callbackUrl);
            
            // 调用本地登录接口
            fetch(config.callbackUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    token: data.token
                })
            }).then(function(response) {
                console.log('登录接口响应状态:', response.status, response.statusText);
                console.log('登录接口Content-Type:', response.headers.get('Content-Type'));
                
                if (!response.ok) {
                    return response.text().then(function(text) {
                        console.error('登录接口响应错误:', text);
                        throw new Error('HTTP ' + response.status + ': ' + text);
                    });
                }
                
                // 先获取文本内容，然后尝试解析JSON
                return response.text().then(function(text) {
                    console.log('登录接口响应内容（前100字符）:', text.substring(0, 100));
                    
                    // 检查Content-Type是否为JSON，或者响应内容是否以{开头
                    var contentType = response.headers.get('Content-Type') || '';
                    if (contentType.includes('application/json') || text.trim().startsWith('{')) {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('JSON解析失败:', e, '响应内容:', text.substring(0, 200));
                            throw new Error('JSON解析失败: ' + e.message);
                        }
                    } else {
                        console.warn('登录接口返回非JSON格式:', text.substring(0, 200));
                        throw new Error('响应格式错误，期望JSON，实际Content-Type: ' + contentType);
                    }
                });
            }).then(function(result) {
                console.log('登录接口返回结果:', result);
                if (result && result.success) {
                    console.log('登录成功，准备刷新页面');
                    
                    // 清除可能存在的sso_clear_cache cookie（避免刷新后重复清除）
                    var hostname = window.location.hostname;
                    // 先尝试当前domain（不带domain参数）
                    document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
                    
                    // 如果配置了cookieDomain，尝试使用配置的domain
                    if (config.cookieDomain && config.cookieDomain) {
                        document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + config.cookieDomain + ';';
                    }
                    
                    // 尝试当前域名的父级domain
                    var parts = hostname.split('.');
                    if (parts.length >= 2) {
                        var parentDomain = '.' + parts.slice(-2).join('.');
                        document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + parentDomain + ';';
                    }
                    if (parts.length >= 3) {
                        var grandParentDomain = '.' + parts.slice(-3).join('.');
                        document.cookie = 'sso_clear_cache=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + grandParentDomain + ';';
                    }
                    
                    // 延迟一点时间再刷新，确保cookie清除完成
                    setTimeout(function() {
                        window.location.reload();
                    }, 100);
                } else {
                    console.error('SSO登录失败:', result?.message || '未知错误', result);
                }
            }).catch(function(error) {
                console.error('SSO登录请求失败:', error);
                console.error('错误堆栈:', error.stack);
            });
        } else {
            console.log('SSO检查结果：未登录或数据不完整', data);
        }
    };
    
    // 监听postMessage
    window.addEventListener('message', messageHandler);
    
    console.log('创建SSO检查iframe，回调函数名:', callbackName);
    console.log('检查URL:', checkUrl + '?callback=' + callbackName);
    
    // 设置iframe源（使用JSONP）
    iframe.src = checkUrl + '?callback=' + callbackName;
    
    // 监听iframe加载事件
    iframe.onload = function() {
        console.log('SSO检查iframe加载完成');
    };
    
    iframe.onerror = function(error) {
        console.error('SSO检查iframe加载失败:', error);
    };
    
    // 添加到页面
    if (document.body) {
        document.body.appendChild(iframe);
    } else {
        // 如果body还没准备好，等待DOM加载完成
        if (document.addEventListener) {
            document.addEventListener('DOMContentLoaded', function() {
                document.body.appendChild(iframe);
            });
        } else {
            // 兼容旧浏览器
            window.onload = function() {
                document.body.appendChild(iframe);
            };
        }
    }
    
    // 超时处理（5秒后移除iframe和监听器）
    setTimeout(function() {
        try {
            if (document.getElementById('sso-check-iframe')) {
                document.body.removeChild(iframe);
            }
        } catch (e) {
            // 忽略错误
        }
        // 移除消息监听器
        window.removeEventListener('message', messageHandler);
        window.ssoSyncRunning = false;
    }, 5000);
})();
