<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('encuestas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('estado')->default('borrador');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
        Schema::create('encuesta_preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encuesta_id')->constrained('encuestas')->cascadeOnDelete();
            $table->string('texto', 500);
            $table->string('tipo');
            $table->boolean('obligatoria')->default(true);
            $table->unsignedInteger('orden');
            $table->json('opciones')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('encuesta_preguntas');
        Schema::dropIfExists('encuestas');
    }
};
