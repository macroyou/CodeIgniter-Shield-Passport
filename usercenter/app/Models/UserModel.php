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

        // 添加last_activity_at字段到允许字段列表
        $this->allowedFields = [
            ...$this->allowedFields,
            'last_activity_at', // 添加最后活动时间字段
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
}

