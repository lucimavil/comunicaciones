<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('encuesta_sectores', function(Blueprint $table) {
            $table->boolean('habilitado')->default(false);
        });
        DB::table('encuesta_sectores')->where('nombre','Guardia / SUE')->update(['habilitado'=>true]);
    }
    public function down(): void {
        Schema::table('encuesta_sectores', function(Blueprint $table) {
            $table->dropColumn('habilitado');
        });
    }
};
