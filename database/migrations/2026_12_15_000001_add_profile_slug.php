<?php

use App\Models\FreelancerProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('freelancer_profiles', function (Blueprint $table) {
            $table->string('profile_slug', 80)->nullable()->unique();
        });
        FreelancerProfile::join('users','users.id','=','freelancer_profiles.user_id')
            ->select('user_id','full_name')->chunkById(200, function ($profiles) {
                foreach ($profiles as $profile) {
                    $base = rtrim(substr(\Illuminate\Support\Str::slug($profile->full_name), 0, 64), '-') ?: 'creative';
                    for ($i = 1; ; $i++) {
                        try {
                            FreelancerProfile::whereKey($profile->user_id)->update(['profile_slug' => $base.($i === 1 ? '' : '-'.$i)]);
                            break;
                        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                            continue;
                        }
                    }
                }
            }, 'user_id');
    }

    public function down(): void
    {
        Schema::table('freelancer_profiles', fn (Blueprint $table) => $table->dropColumn('profile_slug'));
    }
};
