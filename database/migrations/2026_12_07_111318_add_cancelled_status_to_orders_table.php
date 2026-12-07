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
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending', 'paid', 'failed', 'cancelled') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE orders MODIFY COLUMN kitchen_status ENUM('pending', 'cooking', 'ready', 'served', 'cancelled') NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::table('orders')->where('payment_status', 'cancelled')->update(['payment_status' => 'failed']);
            DB::table('orders')->where('kitchen_status', 'cancelled')->update(['kitchen_status' => 'served']);
            DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE orders MODIFY COLUMN kitchen_status ENUM('pending', 'cooking', 'ready', 'served') NOT NULL DEFAULT 'pending'");
        }
    }
};
