<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SupportAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }
        $admin = User::where('email', 'admin@sanaa.test')->where('role', 'admin')->firstOrFail();
        $support = User::firstOrNew(['email' => 'support@sanaa.test']);
        if (!$support->exists) {
            $support->forceFill(['full_name' => 'RAMZA Support', 'country' => $admin->country,
                'role' => 'support', 'password_hash' => $admin->password_hash, 'is_active' => true])->save();
        }
    }
}
