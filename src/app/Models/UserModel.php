<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Shield\Models\UserModel as ShieldUserModel;
use CodeIgniter\Shield\Entities\User as ShieldUser;
use App\Entities\User;
use CodeIgniter\Shield\Authentication\Authenticators\Session;

/**
 * Custom User Model
 * 自定义用户模型，扩展Shield的UserModel
 * 添加last_activity_at字段到允许字段列表
 * 支持用户名注册（不使用邮箱）
 */
class UserModel extends ShieldUserModel
{
    protected $returnType = User::class;

    protected function initialize(): void
    {
        parent::initialize();

        // 添加新字段到允许字段列表
        $this->allowedFields = [
            ...$this->allowedFields,
            'last_activity_at', // 添加最后活动时间字段
            'phone',            // 手机号
            'email',            // 邮箱
            'phone_verified',   // 手机号是否已验证
            'email_verified',   // 邮箱是否已验证
            'temp_username',    // 是否为临时用户名
        ];
    }

    /**
     * Save Email Identity or Username Identity
     * 重写保存身份信息的方法，支持用户名注册
     *
     * Model event callback called by `afterInsert` and `afterUpdate`.
     */
    protected function saveEmailIdentity(array $data): array
    {
        // If insert()/update() gets an array data, do nothing.
        if ($this->tempUser === null) {
            return $data;
        }

        // Insert
        if ($this->tempUser->id === null) {
            /** @var User $user */
            $user = $this->find($this->db->insertID());

            if ($user === null) {
                $this->tempUser = null;
                return $data;
            }

            // If you get identity (email/password or username/password), the User object must have the id.
            $this->tempUser->id = $user->id;
            $user->id = $this->tempUser->id; // 确保用户对象有ID

            // 检查是否有邮箱和密码
            $hasEmail = !empty($this->tempUser->email);
            $hasPassword = !empty($this->tempUser->password) || !empty($this->tempUser->password_hash);

            // 如果有密码，创建身份记录
            if ($hasPassword) {
                if ($hasEmail) {
                    // 有邮箱，使用邮箱身份
                    // 确保用户对象有ID（saveEmailIdentity需要）
                    if ($user->id === null) {
                        $user->id = $this->tempUser->id;
                    }
                    $user->email         = $this->tempUser->email ?? '';
                    $user->password      = $this->tempUser->password ?? '';
                    $user->password_hash = $this->tempUser->password_hash ?? '';
                    $user->saveEmailIdentity();
                } else {
                    // 没有邮箱，使用用户名身份
                    // 确保用户对象有用户名和ID
                    if (empty($user->username) && !empty($this->tempUser->username)) {
                        $user->username = $this->tempUser->username;
                    }
                    if ($user->id === null) {
                        $user->id = $this->tempUser->id;
                    }
                    $user->password      = $this->tempUser->password ?? '';
                    $user->password_hash = $this->tempUser->password_hash ?? '';
                    $this->saveUsernameIdentity($user);
                }
            }

            $this->tempUser = null;

            return $data;
        }

        // Update
        // 确保用户对象有ID
        $this->tempUser->id = $this->tempUser->id ?? null;
        
        if ($this->tempUser->id === null) {
            $this->tempUser = null;
            return $data;
        }

        // 检查是否有邮箱和密码
        $hasEmail = !empty($this->tempUser->email);
        $hasPassword = !empty($this->tempUser->password) || !empty($this->tempUser->password_hash);

        if ($hasPassword) {
            if ($hasEmail) {
                // 有邮箱，使用邮箱身份
                $this->tempUser->saveEmailIdentity();
            } else {
                // 没有邮箱，使用用户名身份
                $this->saveUsernameIdentity($this->tempUser);
            }
        }

        $this->tempUser = null;

        return $data;
    }

    /**
     * 保存用户名身份信息
     * 当使用用户名注册时，创建用户名/密码身份记录
     */
    protected function saveUsernameIdentity(User $user): void
    {
        if ($user->id === null) {
            return;
        }

        /** @var \CodeIgniter\Shield\Models\UserIdentityModel $identityModel */
        $identityModel = model(\CodeIgniter\Shield\Models\UserIdentityModel::class);

        // 检查是否已存在用户名身份
        $identity = $identityModel->where('user_id', $user->id)
            ->where('type', Session::ID_TYPE_USERNAME)
            ->first();

        if ($identity === null) {
            // 创建新的用户名身份
            /** @var \CodeIgniter\Shield\Authentication\Passwords $passwords */
            $passwords = service('passwords');

            $passwordHash = $user->password_hash;
            if (empty($passwordHash) && !empty($user->password)) {
                $passwordHash = $passwords->hash($user->password);
            }

            if (!empty($passwordHash) && !empty($user->username)) {
                // 直接使用insert方法，避免调用需要用户ID的检查方法
                $identityModel->insert([
                    'user_id' => $user->id,
                    'type'    => Session::ID_TYPE_USERNAME,
                    'secret'  => $user->username, // 用户名存储在secret字段
                    'secret2' => $passwordHash, // 密码哈希存储在secret2字段
                ]);
            }
        } else {
            // 更新现有身份
            if (!empty($user->password)) {
                /** @var \CodeIgniter\Shield\Authentication\Passwords $passwords */
                $passwords = service('passwords');
                $identity->secret2 = $passwords->hash($user->password);
            } elseif (!empty($user->password_hash)) {
                $identity->secret2 = $user->password_hash;
            }

            if (!empty($user->username)) {
                $identity->secret = $user->username;
            }

            $identityModel->save($identity);
        }
    }

    /**
     * 通过手机号查找用户
     * @param string $phone 手机号
     * @return User|null
     */
    public function findByPhone(string $phone): ?User
    {
        return $this->where('phone', $phone)
            ->where('phone_verified', 1)
            ->first();
    }

    /**
     * 通过邮箱查找用户
     * @param string $email 邮箱
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return $this->where('email', $email)
            ->where('email_verified', 1)
            ->first();
    }

    /**
     * 通过用户名查找用户
     * @param string $username 用户名
     * @return User|null
     */
    public function findByUsername(string $username): ?User
    {
        return $this->where('username', $username)->first();
    }

    /**
     * 通过手机号、邮箱或用户名查找用户（自动识别）
     * @param string $account 账号（手机号、邮箱或用户名）
     * @return User|null
     */
    public function findByAccount(string $account): ?User
    {
        $identifier = \App\Libraries\AccountIdentifier::identify($account);
        
        switch ($identifier['type']) {
            case 'phone':
                return $this->findByPhone($identifier['value']);
            case 'email':
                return $this->findByEmail($identifier['value']);
            case 'username':
                return $this->findByUsername($identifier['value']);
            default:
                return null;
        }
    }

    /**
     * 生成临时用户名
     * 规则：user_ + 时间戳 + 随机数（4位）
     * 例如：user_1703123456_1234
     * @return string
     */
    public function generateTempUsername(): string
    {
        $maxAttempts = 10;
        $attempt = 0;
        
        do {
            $timestamp = time();
            $random = str_pad((string)mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $username = 'user_' . $timestamp . '_' . $random;
            
            // 检查是否已存在
            $exists = $this->where('username', $username)->first();
            
            if (!$exists) {
                return $username;
            }
            
            $attempt++;
        } while ($attempt < $maxAttempts);
        
        // 如果10次都失败，使用更长的随机数
        $random = str_pad((string)mt_rand(0, 99999), 5, '0', STR_PAD_LEFT);
        return 'user_' . time() . '_' . $random;
    }

    /**
     * 创建通过验证码注册的用户
     * @param array $data 用户数据（包含phone或email）
     * @return User
     */
    public function createUserByVerificationCode(array $data): User
    {
        // 生成临时用户名
        $username = $this->generateTempUsername();
        
        // 创建用户对象
        $userData = [
            'username' => $username,
            'temp_username' => true,
        ];
        
        // 设置手机号或邮箱
        if (isset($data['phone'])) {
            $userData['phone'] = $data['phone'];
            $userData['phone_verified'] = true;
        }
        
        if (isset($data['email'])) {
            $userData['email'] = $data['email'];
            $userData['email_verified'] = true;
        }
        
        // 使用 createNewUser 方法创建用户对象
        return $this->createNewUser($userData);
    }

    /**
     * Locate a User object by the given credentials.
     * 重写Shield的findByCredentials方法，支持多标识符登录（手机号、邮箱、用户名）
     *
     * @param array<string, string> $credentials
     */
    public function findByCredentials(array $credentials): ?User
    {
        // 如果credentials中有username字段，使用findByAccount方法支持多标识符查找
        // 因为前端表单使用account字段，会被转换为username字段
        if (isset($credentials['username'])) {
            $account = $credentials['username'];
            // 使用findByAccount方法，支持手机号、邮箱、用户名自动识别
            $user = $this->findByAccount($account);
            
            if ($user) {
                // 需要加载用户的身份信息（password_hash）以便Shield验证密码
                // Shield期望User对象包含password_hash属性
                $identityModel = model(\CodeIgniter\Shield\Models\UserIdentityModel::class);
                
                // 尝试获取用户名身份（username/password）
                $usernameIdentity = $identityModel->where('user_id', $user->id)
                    ->where('type', Session::ID_TYPE_USERNAME)
                    ->first();
                
                if ($usernameIdentity) {
                    // 使用用户名身份，设置password_hash
                    $user->password_hash = $usernameIdentity->secret2 ?? null;
                    return $user;
                }
                
                // 尝试获取邮箱身份（email/password）
                $emailIdentity = $identityModel->where('user_id', $user->id)
                    ->where('type', Session::ID_TYPE_EMAIL_PASSWORD)
                    ->first();
                
                if ($emailIdentity) {
                    // 使用邮箱身份，设置password_hash和email
                    $user->password_hash = $emailIdentity->secret2 ?? null;
                    $user->email = $emailIdentity->secret ?? null;
                    return $user;
                }
                
                // 如果没有找到身份信息，返回null（不应该发生）
                return null;
            }
            
            return null;
        }
        
        // 如果没有username字段，调用父类方法（支持email等字段）
        return parent::findByCredentials($credentials);
    }
}

