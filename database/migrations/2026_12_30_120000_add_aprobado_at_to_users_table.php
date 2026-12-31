<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('aprobado_at')->nullable()->after('email_verified_at');
        });

        // Quien ya tenía cuenta conserva el acceso.
        DB::table('users')->update(['aprobado_at' => now()]);

        // El registro web guardaba las contraseñas sin cifrar: se cifran las que queden.
        DB::table('users')->select('id', 'password')->orderBy('id')->each(function (object $user) {
            if (! Hash::isHashed($user->password)) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['password' => Hash::make($user->password)]);
            }
        });

        // El rol «lider» nunca se usó: ese papel lo cumple el responsable del proyecto.
        $lider = DB::table('roles')->where('name', 'lider')->value('id');

        if ($lider && DB::table('model_has_roles')->where('role_id', $lider)->doesntExist()) {
            DB::table('roles')->where('id', $lider)->delete();
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('aprobado_at');
        });
    }
};
