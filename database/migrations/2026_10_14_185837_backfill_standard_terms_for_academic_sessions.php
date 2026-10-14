<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('academic_sessions')->select('id')->chunkById(100, function (Collection $sessions): void {
            foreach ($sessions as $session) {
                foreach (['First Term', 'Second Term', 'Third Term'] as $name) {
                    DB::table('terms')->insertOrIgnore([
                        'academic_session_id' => $session->id,
                        'name' => $name,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Retain reference records because lessons may now depend on them.
    }
};
