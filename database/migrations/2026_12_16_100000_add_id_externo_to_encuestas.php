<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('encuestas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_externo')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('encuestas', function (Blueprint $table) {
            $table->dropUnique(['id_externo']);
            $table->dropColumn('id_externo');
        });
    }
};
