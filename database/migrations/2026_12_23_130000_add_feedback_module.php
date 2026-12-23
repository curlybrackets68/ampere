<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sidebar menu "Feedback". Users see it once it is assigned in Admin → Rights.
     */
    public function up(): void
    {
        if (!DB::table('modules')->where('config_key', 'USER_FEEDBACK')->exists()) {
            DB::table('modules')->insert([
                'name'       => 'Feedback',
                'config_key' => 'USER_FEEDBACK',
                'route_name' => 'service-feedback.index',
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $moduleId = DB::table('modules')->where('config_key', 'USER_FEEDBACK')->value('id');

        if ($moduleId) {
            DB::table('user_rights')->where('module_id', $moduleId)->delete();
            DB::table('modules')->where('id', $moduleId)->delete();
        }
    }
};
