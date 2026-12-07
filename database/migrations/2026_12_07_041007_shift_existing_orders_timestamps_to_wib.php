<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->shiftOrderTimestamps(7);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->shiftOrderTimestamps(-7);
    }

    private function shiftOrderTimestamps(int $hours): void
    {
        $driver = Schema::getConnection()->getDriverName();
        $tables = ['orders', 'order_details', 'order_detail_variants'];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::table($table)->update([
                    'created_at' => DB::raw("DATE_ADD(created_at, INTERVAL {$hours} HOUR)"),
                    'updated_at' => DB::raw("DATE_ADD(updated_at, INTERVAL {$hours} HOUR)"),
                ]);
            } elseif ($driver === 'sqlite') {
                $sign = $hours >= 0 ? '+' : '';
                DB::table($table)->update([
                    'created_at' => DB::raw("datetime(created_at, '{$sign}{$hours} hours')"),
                    'updated_at' => DB::raw("datetime(updated_at, '{$sign}{$hours} hours')"),
                ]);
            }
        }
    }
};
