<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapat_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapat_id')->constrained('rapats')->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->string('path')->unique();
            $table->string('mime', 100);
            $table->longText('isi');
            $table->timestamps();
            $table->unique(['rapat_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapat_dokumen');
    }
};
