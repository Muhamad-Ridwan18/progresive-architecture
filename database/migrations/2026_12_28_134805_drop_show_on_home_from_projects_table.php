<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Home kini menampilkan semua proyek sebagai bingkai penuh, jadi penanda carousel Home tidak dipakai lagi. */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('show_on_home');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->boolean('show_on_home')->default(false)->after('status');
        });
    }
};
