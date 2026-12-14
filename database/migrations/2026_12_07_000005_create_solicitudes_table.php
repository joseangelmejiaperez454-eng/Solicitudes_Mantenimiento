<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('registrada_por_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete();
            $table->foreignId('prioridad_id')->constrained('prioridades')->restrictOnDelete();
            $table->foreignId('prioridad_sugerida_id')->nullable()->constrained('prioridades')->restrictOnDelete();
            $table->foreignId('estado_id')->constrained('estados')->restrictOnDelete();
            $table->string('titulo', 120);
            $table->text('descripcion');
            $table->text('solucion')->nullable();
            $table->dateTime('fecha_limite');
            $table->dateTime('asignada_at')->nullable();
            $table->dateTime('resuelta_at')->nullable();
            $table->dateTime('cerrada_at')->nullable();
            $table->unsignedTinyInteger('calificacion')->nullable();
            $table->string('comentario_calificacion', 300)->nullable();
            $table->dateTime('alerta_por_vencer_at')->nullable();
            $table->dateTime('alerta_vencida_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['estado_id', 'prioridad_id', 'created_at'], 'idx_solicitudes_estado_prio_created');
            $table->index(['solicitante_id', 'estado_id'], 'idx_solicitudes_solicitante_estado');
            $table->index(['tecnico_id', 'estado_id'], 'idx_solicitudes_tecnico_estado');
            $table->index('fecha_limite', 'idx_solicitudes_fecha_limite');
            $table->index(['categoria_id', 'ubicacion_id', 'estado_id'], 'idx_solicitudes_cat_ubi_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
    }
};
