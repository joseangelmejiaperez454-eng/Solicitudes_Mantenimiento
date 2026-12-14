<?php

namespace Tests\Unit;

use App\Models\Estado;
use App\Services\SolicitudService;
use PHPUnit\Framework\TestCase;

class TransicionEstadoUnitTest extends TestCase
{
    public function test_matriz_de_transiciones_cumple_srs_4_2(): void
    {
        $matriz = SolicitudService::TRANSICIONES_VALIDAS;

        $this->assertEquals([Estado::SLUG_ASIGNADA, Estado::SLUG_CANCELADA], $matriz[Estado::SLUG_PENDIENTE]);
        $this->assertEquals([Estado::SLUG_EN_PROCESO, Estado::SLUG_PENDIENTE, Estado::SLUG_CANCELADA], $matriz[Estado::SLUG_ASIGNADA]);
        $this->assertEquals([Estado::SLUG_EN_ESPERA, Estado::SLUG_RESUELTA, Estado::SLUG_CANCELADA], $matriz[Estado::SLUG_EN_PROCESO]);
        $this->assertEquals([Estado::SLUG_EN_PROCESO, Estado::SLUG_CANCELADA], $matriz[Estado::SLUG_EN_ESPERA]);
        $this->assertEquals([Estado::SLUG_CERRADA, Estado::SLUG_EN_PROCESO], $matriz[Estado::SLUG_RESUELTA]);
        $this->assertSame([], $matriz[Estado::SLUG_CERRADA]);
        $this->assertSame([], $matriz[Estado::SLUG_CANCELADA]);
    }
}
