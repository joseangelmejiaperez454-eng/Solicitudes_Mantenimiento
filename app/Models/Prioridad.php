<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prioridad extends Model
{
    use HasFactory;

    public const BAJA = 'Baja';

    public const MEDIA = 'Media';

    public const ALTA = 'Alta';

    public const CRITICA = 'Crítica';

    protected $table = 'prioridades';

    protected $fillable = [
        'nombre',
        'nivel',
        'horas_limite',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'nivel' => 'integer',
            'horas_limite' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'prioridad_id');
    }

    public function solicitudesSugeridas(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'prioridad_sugerida_id');
    }
}
