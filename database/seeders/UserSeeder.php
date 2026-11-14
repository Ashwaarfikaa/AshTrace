<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password123');

        // 1. System Administrator
        User::firstOrCreate(
            ['email' => 'admin@cargotrace.test'],
            [
                'name' => 'Wawa',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::ADMIN,
                'phone' => '+62-811-9988-771',
                'company_name' => 'AshTrace Global Operations HQ',
            ]
        );

        // 2. Logistics Operators (2 accounts)
        User::firstOrCreate(
            ['email' => 'operator1@cargotrace.test'],
            [
                'name' => 'Budi Santoso (SEA Dispatcher)',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::OPERATOR,
                'phone' => '+62-812-3344-556',
                'company_name' => 'CargoTrace Hub Tanjung Priok',
            ]
        );

        User::firstOrCreate(
            ['email' => 'operator2@cargotrace.test'],
            [
                'name' => 'Jan Van Der Meer (EUR Operations)',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::OPERATOR,
                'phone' => '+31-10-4455-889',
                'company_name' => 'CargoTrace Hub Rotterdam',
            ]
        );

        // 3. Customers (3 accounts)
        User::firstOrCreate(
            ['email' => 'customer1@cargotrace.test'],
            [
                'name' => 'Alexander Wong',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::CUSTOMER,
                'phone' => '+65-6789-0123',
                'company_name' => 'Wong Electronics International Pte Ltd',
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer2@cargotrace.test'],
            [
                'name' => 'Greta Schmidt',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::CUSTOMER,
                'phone' => '+49-40-7788-990',
                'company_name' => 'Schmidt Automobilteile GmbH',
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer3@cargotrace.test'],
            [
                'name' => 'Siti Rahmawati',
                'password' => $defaultPassword,
                'is_active' => true,
                'role' => UserRole::CUSTOMER,
                'phone' => '+62-813-7766-554',
                'company_name' => 'PT Nusantara Agro Ekspor',
            ]
        );
    }
}

