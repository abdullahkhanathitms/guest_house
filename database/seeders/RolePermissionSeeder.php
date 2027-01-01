<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['name' => 'View Dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],

            // Hotels
            ['name' => 'View Hotels', 'slug' => 'hotels.view', 'module' => 'hotels'],
            ['name' => 'Manage Hotels', 'slug' => 'hotels.manage', 'module' => 'hotels'],

            // Financial Ledger
            ['name' => 'View Financial Ledger', 'slug' => 'ledger.view', 'module' => 'ledger'],
            ['name' => 'Manage Financial Ledger', 'slug' => 'ledger.manage', 'module' => 'ledger'],
            ['name' => 'Export Financial Ledger', 'slug' => 'ledger.export', 'module' => 'ledger'],

            // Bookings
            ['name' => 'View Bookings', 'slug' => 'bookings.view', 'module' => 'bookings'],
            ['name' => 'Create Bookings', 'slug' => 'bookings.create', 'module' => 'bookings'],
            ['name' => 'Edit Bookings', 'slug' => 'bookings.edit', 'module' => 'bookings'],
            ['name' => 'Check-In / Check-Out', 'slug' => 'bookings.checkin_checkout', 'module' => 'bookings'],
            ['name' => 'Cancel Bookings', 'slug' => 'bookings.cancel', 'module' => 'bookings'],

            // Rooms
            ['name' => 'View Rooms', 'slug' => 'rooms.view', 'module' => 'rooms'],
            ['name' => 'Manage Rooms', 'slug' => 'rooms.manage', 'module' => 'rooms'],

            // Guests
            ['name' => 'View Guests', 'slug' => 'guests.view', 'module' => 'guests'],
            ['name' => 'Manage Guests', 'slug' => 'guests.manage', 'module' => 'guests'],
            ['name' => 'View Guest ID Documents', 'slug' => 'guests.documents.view', 'module' => 'guests'],

            // Invoices
            ['name' => 'View Invoices', 'slug' => 'invoices.view', 'module' => 'invoices'],
            ['name' => 'Manage Invoices', 'slug' => 'invoices.manage', 'module' => 'invoices'],

            // Payments
            ['name' => 'View Payments', 'slug' => 'payments.view', 'module' => 'payments'],
            ['name' => 'Receive Payments', 'slug' => 'payments.manage', 'module' => 'payments'],
            ['name' => 'Process Refunds', 'slug' => 'payments.refund', 'module' => 'payments'],

            // Cash Management
            ['name' => 'View Cash Management', 'slug' => 'cash.view', 'module' => 'cash'],
            ['name' => 'Manage Cash Sessions', 'slug' => 'cash.manage', 'module' => 'cash'],

            // Expenses
            ['name' => 'View Expenses', 'slug' => 'expenses.view', 'module' => 'expenses'],
            ['name' => 'Manage Expenses', 'slug' => 'expenses.manage', 'module' => 'expenses'],
            ['name' => 'Delete Expenses', 'slug' => 'expenses.delete', 'module' => 'expenses'],

            // Staff
            ['name' => 'View Staff', 'slug' => 'staff.view', 'module' => 'staff'],
            ['name' => 'Manage Staff & Attendance', 'slug' => 'staff.manage', 'module' => 'staff'],
            ['name' => 'Manage Salaries', 'slug' => 'staff.salary', 'module' => 'staff'],

            // Reports
            ['name' => 'View Financial & Operational Reports', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'View Police Guest Reports', 'slug' => 'reports.police', 'module' => 'reports'],

            // Settings & Users
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'module' => 'settings'],
            ['name' => 'Manage Users & Roles', 'slug' => 'users.manage', 'module' => 'users'],
        ];

        $permissionModels = [];
        foreach ($permissions as $item) {
            $permissionModels[$item['slug']] = Permission::updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }

        $rolesConfig = [
            'admin' => [
                'name' => 'Admin',
                'description' => 'Complete system access across all modules and settings',
                'is_system' => true,
                'permissions' => array_keys($permissionModels),
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Operational oversight, bookings, rooms, staff, and reports',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'hotels.view', 'hotels.manage',
                    'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.checkin_checkout', 'bookings.cancel',
                    'rooms.view', 'rooms.manage',
                    'guests.view', 'guests.manage', 'guests.documents.view',
                    'invoices.view', 'invoices.manage',
                    'payments.view', 'payments.manage', 'payments.refund',
                    'ledger.view', 'ledger.manage', 'ledger.export',
                    'cash.view', 'cash.manage',
                    'expenses.view', 'expenses.manage',
                    'staff.view', 'staff.manage', 'staff.salary',
                    'reports.view', 'reports.police',
                ],
            ],
            'receptionist' => [
                'name' => 'Receptionist',
                'description' => 'Front-desk bookings, check-in/out, guests, and payments',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'hotels.view',
                    'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.checkin_checkout',
                    'rooms.view',
                    'guests.view', 'guests.manage', 'guests.documents.view',
                    'invoices.view', 'invoices.manage',
                    'payments.view', 'payments.manage',
                    'ledger.view',
                    'cash.view', 'cash.manage',
                    'reports.police',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Payments, invoices, expenses, cash sessions, salaries, and financial reports',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'hotels.view',
                    'bookings.view',
                    'guests.view',
                    'invoices.view', 'invoices.manage',
                    'payments.view', 'payments.manage', 'payments.refund',
                    'ledger.view', 'ledger.manage', 'ledger.export',
                    'cash.view', 'cash.manage',
                    'expenses.view', 'expenses.manage', 'expenses.delete',
                    'staff.view', 'staff.salary',
                    'reports.view',
                ],
            ],
            'staff' => [
                'name' => 'Staff',
                'description' => 'Basic room status and front-desk view access',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'rooms.view',
                    'bookings.view',
                ],
            ],
        ];

        $roleModels = [];
        foreach ($rolesConfig as $slug => $config) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $config['name'],
                    'description' => $config['description'],
                    'is_system' => $config['is_system'],
                ]
            );
            $permIds = collect($config['permissions'])
                ->map(fn (string $pSlug) => $permissionModels[$pSlug]->id)
                ->all();
            $role->permissions()->sync($permIds);
            $roleModels[$slug] = $role;
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@guest.com'],
            [
                'name' => 'Admin',
                'username' => 'admin',
                'phone' => null,
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->roles()->sync([$roleModels['admin']->id]);
    }
}
