<?php

use App\Models\Cotizacion;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cotizaciones Pendientes o Aprobadas cuya fecha de vencimiento pasó → Vencida (también se revisa al abrirlas).
Artisan::command('cotizaciones:vencer', function () {
    $this->info(Cotizacion::vencerAtrasadas().' cotizaciones vencidas.');
})->purpose('Marca como Vencidas las cotizaciones cuya fecha ya pasó');

Schedule::command('cotizaciones:vencer')->dailyAt('00:05');
