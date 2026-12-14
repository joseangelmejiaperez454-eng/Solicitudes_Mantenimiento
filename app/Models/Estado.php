<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estado extends Model
{
    use HasFactory;

    public const SLUG_PENDIENTE = 'pendiente';

    public const SLUG_ASIGNADA = 'asignada';

    public const SLUG_EN_PROCESO = 'en_proceso';

    public const SLUG_EN_ESPERA = 'en_espera';

    public const SLUG_RESUELTA = 'resuelta';

    public const SLUG_CERRADA = 'cerrada';

    public const SLUG_CANCELADA = 'cancelada';

    protected $table = 'estados';

    protected $fillable = [
        'nombre',
        'slug',
        'orden',
        'es_final',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'es_final' => 'boolean',
        ];
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'estado_id');
    }

    public static function porSlug(string $slug): self
    {
        return static::where('slug', $slug)->firstOrFail();
    }
}
