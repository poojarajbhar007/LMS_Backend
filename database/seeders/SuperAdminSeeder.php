<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        User::updateOrCreate(
            ['email' => 'noreply@acelucid.com'],
            [
                'name' => 'Super Admin',
                'roles' => ['admin'],
                'email_verified_at' => now(),
            ]
        );
    }
}
