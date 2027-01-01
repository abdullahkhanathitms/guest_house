<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Seed new permissions for Hotels & Financial Ledger without resetting existing RBAC
        $newPermissions = [
            ['name' => 'View Hotels', 'slug' => 'hotels.view', 'module' => 'hotels'],
            ['name' => 'Manage Hotels', 'slug' => 'hotels.manage', 'module' => 'hotels'],
            ['name' => 'View Financial Ledger', 'slug' => 'ledger.view', 'module' => 'ledger'],
            ['name' => 'Manage Financial Ledger', 'slug' => 'ledger.manage', 'module' => 'ledger'],
            ['name' => 'Export Financial Ledger', 'slug' => 'ledger.export', 'module' => 'ledger'],
        ];

        $rolePermissions = [
            'admin' => ['hotels.view', 'hotels.manage', 'ledger.view', 'ledger.manage', 'ledger.export'],
            'manager' => ['hotels.view', 'hotels.manage', 'ledger.view', 'ledger.manage', 'ledger.export'],
            'receptionist' => ['hotels.view', 'ledger.view'],
            'accountant' => ['hotels.view', 'ledger.view', 'ledger.manage', 'ledger.export'],
        ];

        $permIds = [];
        foreach ($newPermissions as $perm) {
            $existingId = DB::table('permissions')->where('slug', $perm['slug'])->value('id');
            if (! $existingId) {
                $existingId = DB::table('permissions')->insertGetId([
                    'name' => $perm['name'],
                    'slug' => $perm['slug'],
                    'module' => $perm['module'],
                    'description' => $perm['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $permIds[$perm['slug']] = $existingId;
        }

        foreach ($rolePermissions as $roleSlug => $slugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if (! $roleId) {
                continue;
            }
            foreach ($slugs as $slug) {
                $pid = $permIds[$slug] ?? null;
                if ($pid && ! DB::table('permission_role')->where('role_id', $roleId)->where('permission_id', $pid)->exists()) {
                    DB::table('permission_role')->insert([
                        'permission_id' => $pid,
                        'role_id' => $roleId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Ensure standard room categories exist
        $roomTypes = [
            ['name' => 'Single', 'slug' => 'single', 'base_price' => 60, 'default_capacity' => 1, 'description' => 'Single occupancy / 1 PEX accommodation'],
            ['name' => 'Double', 'slug' => 'double', 'base_price' => 60, 'default_capacity' => 2, 'description' => 'Double occupancy / 2-bed room'],
            ['name' => 'Triple', 'slug' => 'triple', 'base_price' => 50, 'default_capacity' => 3, 'description' => 'Triple occupancy / 3-bed room'],
            ['name' => 'Quad', 'slug' => 'quad', 'base_price' => 130, 'default_capacity' => 4, 'description' => 'Quad sharing / 4-bed room'],
            ['name' => 'PEX', 'slug' => 'pex', 'base_price' => 12, 'default_capacity' => 10, 'description' => 'Per-person / group PEX accommodation'],
        ];
        foreach ($roomTypes as $rt) {
            if (! DB::table('room_types')->where('slug', $rt['slug'])->exists()) {
                DB::table('room_types')->insert(array_merge($rt, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Ensure default AL ISLAM TR ledger account exists if none exist yet
        if (! DB::table('ledger_accounts')->exists()) {
            DB::table('ledger_accounts')->insert([
                'account_code' => 'LED-1001',
                'name' => 'AL ISLAM TR',
                'account_type' => 'client',
                'opening_balance_date' => '2026-07-01',
                'opening_balance' => 0.00,
                'currency_code' => 'SAR',
                'notes' => 'Primary Hotel Financial Ledger Account',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Upgrade legacy demo Guest House branding settings to Hotel Management System & SAR defaults where untouched
        if (DB::table('settings')->exists()) {
            DB::table('settings')->where('key', 'guest_house_name')->where('value', 'Karista Guest House')->update(['value' => 'Hotel Management System']);
            DB::table('settings')->where('key', 'promo_title')->where('value', 'Karista Guest House')->update(['value' => 'Hotel Management System']);
            DB::table('settings')->where('key', 'currency_symbol')->where('value', 'Rs.')->update(['value' => 'SAR']);
            DB::table('settings')->where('key', 'currency_code')->where('value', 'PKR')->update(['value' => 'SAR']);
            DB::table('settings')->where('key', 'date_format')->where('value', 'd-m-Y')->update(['value' => 'd-M-y']);
        }
    }

    public function down(): void
    {
        // Keep seeded data non-destructively
    }
};
