<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * orders(status, placed_at): the hourly expiry job and "pending" admin filters.
     * carts(updated_at): the guest cart pruning job.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'placed_at']);
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'placed_at']);
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->dropIndex(['updated_at']);
        });
    }
};
