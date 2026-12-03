<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('encuesta_sectores', function(Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->timestamps();
        });
        foreach (['Guardia / SUE','Internación','Consultorios Externos','Diagnóstico por Imágenes','Laboratorio','Admisión'] as $nombre) {
            DB::table('encuesta_sectores')->insert(['nombre'=>$nombre,'created_at'=>now(),'updated_at'=>now()]);
        }
        Schema::table('encuestas', function(Blueprint $table) {
            $table->foreignId('sector_id')->nullable()->constrained('encuesta_sectores')->restrictOnDelete();
        });
    }
    public function down(): void {
        Schema::table('encuestas', function(Blueprint $table) {
            $table->dropConstrainedForeignId('sector_id');
        });
        Schema::dropIfExists('encuesta_sectores');
    }
};
