<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Comentario extends Model
{
    use HasFactory;

    protected $table = 'comentarios';

    protected $fillable = [
        'solicitud_id',
        'user_id',
        'contenido',
        'es_interno',
    ];

    protected function casts(): array
    {
        return [
            'es_interno' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // RN-07: Los comentarios publicados no se editan ni se borran.
        static::updating(function () {
            throw new LogicException('Los comentarios publicados no se pueden editar.');
        });

        static::deleting(function () {
            throw new LogicException('Los comentarios publicados no se pueden eliminar.');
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

    public function adjuntos(): HasMany
    {
        return $this->hasMany(Adjunto::class, 'comentario_id');
    }
}
