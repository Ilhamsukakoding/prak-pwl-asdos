<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // database/migrations/xxxx_create_kelas_table.php
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            // TEXT bukan string() — hasil enkripsi bisa sangat panjang!
            $table->text('nama_kelas');
            $table->timestamps();
});


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
