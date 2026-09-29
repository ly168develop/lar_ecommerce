<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('eyebrow', 120)->nullable()->after('title');
            $table->string('subtitle', 255)->nullable()->after('eyebrow');
            $table->string('button_text', 60)->nullable()->after('subtitle');
            $table->string('accent_text', 120)->nullable()->after('button_text');
            $table->string('layout', 20)->default('full')->after('accent_text');
            $table->string('text_position', 10)->default('left')->after('layout');
            // Split layouts may run without a picture.
            $table->string('image')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['eyebrow', 'subtitle', 'button_text', 'accent_text', 'layout', 'text_position']);
        });
    }
};
