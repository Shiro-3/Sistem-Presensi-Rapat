<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->string('undangan_path')->nullable();
            $table->string('undangan_name')->nullable();
            $table->string('notulensi_path')->nullable();
            $table->string('notulensi_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rapats', function (Blueprint $table) {
            $table->dropColumn([
                'undangan_path',
                'undangan_name',
                'notulensi_path',
                'notulensi_name',
            ]);
        });
    }
};
