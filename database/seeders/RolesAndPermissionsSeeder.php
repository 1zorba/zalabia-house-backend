<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // مسح الصلاحيات المخزنة مؤقتاً قبل التعديل
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';

        // الصلاحيات الأساسية للنظام
        $permissions = [
            // Dashboard
            'dashboard.view',

            // Users and roles
            'users.view',
            'users.manage',
            'roles.manage',

            // Categories and products
            'categories.view',
            'categories.manage',
            'products.view',
            'products.manage',

            // Orders
            'orders.view',
            'orders.update_status',
            'orders.cancel',

            // Payments
            'payments.view',
            'payments.review',
            'payments.upload_proof',

            // Delivery
            'delivery.view_assigned',
            'delivery.assign',
            'delivery.update_status',
            'delivery.verify_pin',

            // Restaurant configuration
            'zones.manage',
            'wallets.manage',
            'settings.manage',

            // Reports and notifications
            'reports.view',
            'notifications.view',

            // Customer operations
            'catalog.view',
            'orders.create',
            'orders.track',
            'profile.manage',
        ];

        // إنشاء الصلاحيات دون تكرارها
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        // إنشاء الأدوار
        $admin = Role::findOrCreate('Admin', $guard);
        $manager = Role::findOrCreate('Manager', $guard);
        $delivery = Role::findOrCreate('Delivery', $guard);
        $customer = Role::findOrCreate('Customer', $guard);

        // المدير العام: جميع الصلاحيات
        $admin->syncPermissions(
            Permission::where('guard_name', $guard)->get()
        );

        // مدير المطعم
        $manager->syncPermissions([
            'dashboard.view',
            'categories.view',
            'categories.manage',
            'products.view',
            'products.manage',
            'orders.view',
            'orders.update_status',
            'orders.cancel',
            'payments.view',
            'payments.review',
            'delivery.assign',
            'zones.manage',
            'wallets.manage',
            'reports.view',
            'notifications.view',
        ]);

        // مندوب التوصيل
        $delivery->syncPermissions([
            'delivery.view_assigned',
            'delivery.update_status',
            'delivery.verify_pin',
            'notifications.view',
        ]);

        // العميل المسجل
        $customer->syncPermissions([
            'catalog.view',
            'orders.create',
            'orders.track',
            'orders.cancel',
            'payments.upload_proof',
            'profile.manage',
        ]);

        // مسح Cache بعد الانتهاء
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
