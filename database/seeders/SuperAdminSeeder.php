<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        // Ensure the super-admin role exists
        $role = Role::firstOrCreate(['name' => 'super-admin']);

        // Create or update the user
        $user = User::updateOrCreate(
            ['email' => 'noreply@acelucid.com'],
            [
                'name' => 'Super Admin',
                'email_verified_at' => now(),
                'employee_id'=>'AL01',
                'designation'=>'CEO',
                'department'=>'Management'
            ]
        );

        // Attach the super-admin role if not already attached
        if (!$user->roles()->where('name', 'super-admin')->exists()) {
            $user->roles()->attach($role->id);
        }
    }
}
