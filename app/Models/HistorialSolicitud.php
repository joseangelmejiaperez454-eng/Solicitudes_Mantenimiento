<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class HistorialSolicitud extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'historial_solicitudes';

    protected $fillable = [
        'solicitud_id',
        'user_id',
        'evento',
        'valor_anterior',
        'valor_nuevo',
        'nota',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // RNF-16: El historial de eventos es de solo inserción (inmutable).
        static::updating(function () {
            throw new LogicException('El historial de solicitudes es inmutable y no se puede modificar.');
        });

        static::deleting(function () {
            throw new LogicException('El historial de solicitudes es inmutable y no se puede eliminar.');
        });
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
