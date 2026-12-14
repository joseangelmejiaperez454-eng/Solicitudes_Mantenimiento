<?php

use Illuminate\Support\Facades\Schedule;

// HU-29: Verificación cada 15 minutos de solicitudes por vencer (<20% del plazo) y vencidas.
Schedule::command('solicitudes:alertar-vencimientos')->everyFifteenMinutes();

// HU-14: Cierre automático de solicitudes resueltas tras 3 días sin respuesta del solicitante.
Schedule::command('solicitudes:cerrar-resueltas')->hourly();
