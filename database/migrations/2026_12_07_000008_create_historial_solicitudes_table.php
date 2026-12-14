<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('evento', 100);
            $table->string('valor_anterior')->nullable();
            $table->string('valor_nuevo')->nullable();
            $table->text('nota')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('solicitud_id', 'idx_historial_solicitud_id');
            $table->index(['evento', 'created_at'], 'idx_historial_evento_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_solicitudes');
    }
};
