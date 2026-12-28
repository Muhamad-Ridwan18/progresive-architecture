<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda proyek yang tampil di carousel Home. Pilihan kurasi (bukan konten), jadi tidak berversi
     * draft/published: berlaku langsung, dan hanya untuk proyek yang tayang.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->boolean('show_on_home')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('show_on_home');
        });
    }
};
