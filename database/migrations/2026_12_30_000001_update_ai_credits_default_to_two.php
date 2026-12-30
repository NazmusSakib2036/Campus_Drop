<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_credits')) {
            return;
        }

        // Update column default to 2 on MySQL/MariaDB (SQLite ignores default alters cleanly).
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `ai_credits` MODIFY `balance` INT NOT NULL DEFAULT 2');
        }

        // Cap existing accounts to a maximum of 2 remaining starter credits minus what they already used.
        DB::table('ai_credits')
            ->where('balance', '>', 2)
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $used = max(0, (int) ($row->total_used ?? 0));
                    $newBalance = max(0, 2 - $used);
                    DB::table('ai_credits')
                        ->where('id', $row->id)
                        ->update(['balance' => $newBalance]);
                }
            });
    }

    public function down(): void
    {
        if (!Schema::hasTable('ai_credits')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `ai_credits` MODIFY `balance` INT NOT NULL DEFAULT 25');
        }
    }
};
