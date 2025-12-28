<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

/**
 * Authorization Groups Configuration
 */
class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'user';

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     * An associative array of the available groups in the system, where the keys
     * are the group names and the values are arrays of the group info.
     */
    public array $groups = [
        'admin' => [
            'title'       => 'Admin',
            'description' => 'Administrators of the site.',
        ],
        'user' => [
            'title'       => 'User',
            'description' => 'General users of the site.',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * The available permissions in the system.
     */
    public array $permissions = [
        'admin.access'        => 'Can access the sites admin area',
        'users.manage'         => 'Can manage users',
        'applications.manage'  => 'Can manage applications',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     * Maps permissions to groups.
     */
    public array $matrix = [
        'admin' => [
            'admin.*',
            'users.*',
            'applications.*',
        ],
        'user' => [],
    ];
}

