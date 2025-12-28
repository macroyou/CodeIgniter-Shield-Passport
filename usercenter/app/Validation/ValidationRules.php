<?php

declare(strict_types=1);

namespace App\Validation;

use CodeIgniter\Shield\Authentication\Passwords\ValidationRules as ShieldValidationRules;
use CodeIgniter\Shield\Authentication\Passwords;
use App\Entities\User;

/**
 * Custom Validation Rules
 * 自定义验证规则，使用自定义的User实体
 */
class ValidationRules extends ShieldValidationRules
{
    /**
     * Builds a new user instance from the global request.
     * 重写方法，使用自定义的User实体
     *
     * @deprecated This will be removed soon.
     */
    protected function buildUserFromRequest(): User
    {
        $fields = $this->prepareValidFields();

        /** @var \CodeIgniter\HTTP\IncomingRequest $request */
        $request = service('request');

        $data = $request->getPost($fields);

        // 使用自定义的User实体
        return new User($data);
    }

    /**
     * Builds a new user instance from assigned data.
     * 重写方法，使用自定义的User实体
     *
     * @param array $data Assigned data
     */
    protected function buildUserFromData(array $data = []): User
    {
        $fields = $this->prepareValidFields();

        $data = array_intersect_key($data, array_fill_keys($fields, null));

        // 使用自定义的User实体
        return new User($data);
    }
}

