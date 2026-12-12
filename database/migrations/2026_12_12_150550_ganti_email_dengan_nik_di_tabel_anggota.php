<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan tabel anggota dengan ERD dan kamus data: menambah NIK dan menghapus email
 * (email akun tetap tersimpan di tabel users).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->unique()->after('nama_lengkap');
            $table->dropColumn('email');
        });
    }

    public function down(): void
    {
        Schema::table('anggota', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn('nik');
            $table->string('email', 150)->nullable()->after('telepon');
        });
    }
};
