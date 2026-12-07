<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Raka Pratama (Admin)',
                'email' => 'admin@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMINISTRATOR,
                'company_name' => 'SAMOSIR CARGO Global HQ',
                'phone' => '+62-21-5550-0100',
                'is_active' => true,
            ],
            [
                'name' => 'Nadia Kusuma (Operator)',
                'email' => 'operator@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_LOGISTICS_OPERATOR,
                'company_name' => 'SAMOSIR CARGO Operations Center',
                'phone' => '+62-21-5550-0201',
                'is_active' => true,
            ],
            [
                'name' => 'Dimas Wijaya (Operator)',
                'email' => 'operator2@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_LOGISTICS_OPERATOR,
                'company_name' => 'SAMOSIR CARGO Maritime Desk',
                'phone' => '+65-6700-0202',
                'is_active' => true,
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'customer@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'PT Nusantara Global Trade',
                'phone' => '+62-21-8890-1122',
                'is_active' => true,
            ],
            [
                'name' => 'Elena Vance',
                'email' => 'customer2@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Pacific Euro Logistics Ltd',
                'phone' => '+31-10-445-8890',
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'customer3@samosircargo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Astra Marine Exports',
                'phone' => '+62-31-7721-3344',
                'is_active' => true,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, ['email_verified_at' => now()])
            );
        }
    }
}
