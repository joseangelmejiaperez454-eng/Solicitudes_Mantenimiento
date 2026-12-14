<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('contenido');
            $table->boolean('es_interno')->default(false);
            $table->timestamps();

            $table->index('solicitud_id', 'idx_comentarios_solicitud_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comentarios');
    }
};
