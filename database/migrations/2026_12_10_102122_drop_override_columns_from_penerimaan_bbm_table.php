<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fitur override batas pasokan bulanan dihapus: penerimaan yang melampaui batas selalu ditolak.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('penerimaan_bbm', 'override_oleh')) {
            Schema::table('penerimaan_bbm', function (Blueprint $table) {
                $table->dropConstrainedForeignId('override_oleh');
            });
        }

        $kolom = array_values(array_filter(
            ['override_pasokan', 'alasan_override'],
            fn (string $kol) => Schema::hasColumn('penerimaan_bbm', $kol)
        ));

        if ($kolom !== []) {
            Schema::table('penerimaan_bbm', function (Blueprint $table) use ($kolom) {
                $table->dropColumn($kolom);
            });
        }

        $izinId = DB::table('permissions')->where('name', 'pasokan.override')->value('id');

        if ($izinId !== null) {
            DB::table('role_has_permissions')->where('permission_id', $izinId)->delete();
            DB::table('model_has_permissions')->where('permission_id', $izinId)->delete();
            DB::table('permissions')->where('id', $izinId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('penerimaan_bbm', function (Blueprint $table) {
            if (! Schema::hasColumn('penerimaan_bbm', 'override_pasokan')) {
                $table->boolean('override_pasokan')->default(false)->after('status');
            }
            if (! Schema::hasColumn('penerimaan_bbm', 'alasan_override')) {
                $table->text('alasan_override')->nullable()->after('override_pasokan');
            }
        });

        if (! Schema::hasColumn('penerimaan_bbm', 'override_oleh')) {
            Schema::table('penerimaan_bbm', function (Blueprint $table) {
                $table->foreignId('override_oleh')->nullable()->after('alasan_override')->constrained('users')->restrictOnDelete();
            });
        }

        if (! DB::table('permissions')->where('name', 'pasokan.override')->exists()) {
            DB::table('permissions')->insert([
                'name' => 'pasokan.override', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
