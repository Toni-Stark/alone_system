<?php

namespace app\common\services\rbac;

class RbacMenuGroup
{
    public const GROUP_RBAC = 'rbac';

    public static function rbac(): array
    {
        return [
            [
                'label' => '部门管理',
                'icon' => 'far fa-circle',
                'route' => ['/home/rbac/department/index'],
                'activeRoutes' => [
                    'home/{module}/rbac/department/*',
                ],
            ],
            [
                'label' => '员工管理',
                'icon' => 'far fa-circle',
                'route' => ['/home/rbac/staff/index'],
                'activeRoutes' => [
                    'home/{module}/rbac/staff/*',
                ],
            ],
            [
                'label' => '角色管理',
                'icon' => 'far fa-circle',
                'route' => ['/home/rbac/role/index'],
                'activeRoutes' => [
                    'home/{module}/rbac/role/*',
                ],
            ],
            [
                'label' => '资源管理',
                'icon' => 'far fa-circle',
                'route' => ['/home/rbac/action/index'],
                'activeRoutes' => [
                    'home/{module}/rbac/action/*',
                ],
            ],
            [
                'label' => '角色授权',
                'icon' => 'far fa-circle',
                'route' => ['/home/rbac/auth/index'],
                'activeRoutes' => [
                    'home/{module}/rbac/auth/*',
                ],
            ],
        ];
    }

    public static function activeRoutes(): array
    {
        return [
            'home/{module}/rbac/*',
        ];
    }
}
