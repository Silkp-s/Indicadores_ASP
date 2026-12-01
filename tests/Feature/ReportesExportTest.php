<?php

use App\Models\Alerta;
use App\Models\AlertaRegla;
use App\Models\Establecimiento;
use App\Models\Indicador;
use App\Models\IndicadorMedida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Usuario']);
    Role::firstOrCreate(['name' => 'Admin']);

    $this->user = User::factory()->create();
    $this->user->assignRole('Usuario');
});

test('un usuario no autenticado no puede acceder a reportes', function () {
    $this->get(route('reportes.index'))
        ->assertRedirect(route('login'));
});

test('un usuario autenticado puede ver el selector de reportes', function () {
    $this->actingAs($this->user)
        ->get(route('reportes.index'))
        ->assertOk()
        ->assertSee('Reportes')
        ->assertSee('Exportar Excel')
        ->assertSee('Exportar PDF');
});

test('exporta el reporte mensual en Excel con los datos del período', function () {
    $est = Establecimiento::factory()->create(['nombre' => 'CESFAM San Vicente']);
    $indicador = Indicador::factory()->create([
        'codigo' => 'MS-01',
        'nombre' => 'Recuperación del desarrollo psicomotor',
        'tipo' => 'Meta Sanitaria',
        'target_value' => 90,
    ]);

    IndicadorMedida::create([
        'indicadores_id' => $indicador->id,
        'establecimientos_id' => $est->id,
        'ano' => 2026,
        'mes' => 10,
        'numerador_value' => 80,
        'denominador_value' => 100,
        'porcentaje_cumplimiento' => 80,
        'status' => 'En Riesgo',
    ]);

    $this->actingAs($this->user)
        ->get(route('reportes.exportar', [
            'tipo' => 'mensual',
            'formato' => 'xlsx',
            'ano' => 2026,
            'mes' => 10,
        ]))
        ->assertOk()
        ->assertDownload('Reporte_Mensual_2026_10.xlsx')
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('exporta el reporte de alertas en PDF con la bandeja del período', function () {
    $est = Establecimiento::factory()->create(['nombre' => 'CESFAM Los Cerros']);
    $indicador = Indicador::factory()->create(['codigo' => 'MS-02', 'tipo' => 'Meta Sanitaria']);

    $regla = AlertaRegla::create([
        'codigo' => 'REG-01',
        'nombre' => 'Incumplimiento crítico de meta',
        'descripcion' => 'El avance es inferior al 85 % de la meta.',
        'severidad' => 'Crítica',
        'is_active' => true,
    ]);

    Alerta::create([
        'alerta_regla_id' => $regla->id,
        'indicadores_id' => $indicador->id,
        'establecimientos_id' => $est->id,
        'ano' => 2026,
        'mes' => 10,
        'mensaje' => 'CESFAM Los Cerros · MS-02: avance por debajo del 85 % tolerable.',
        'brecha_detectada' => 20,
        'estado' => 'Pendiente',
    ]);

    $this->actingAs($this->user)
        ->get(route('reportes.exportar', [
            'tipo' => 'alertas',
            'formato' => 'pdf',
            'ano' => 2026,
            'mes' => 10,
        ]))
        ->assertOk()
        ->assertDownload('Reporte_Alertas_2026_10.pdf')
        ->assertHeader('content-type', 'application/pdf');
});

test('exporta el reporte trimestral en Excel aun sin mediciones', function () {
    $this->actingAs($this->user)
        ->get(route('reportes.exportar', [
            'tipo' => 'trimestral',
            'formato' => 'xlsx',
            'ano' => 2026,
            'trimestre' => 3,
        ]))
        ->assertOk()
        ->assertDownload('Reporte_Trimestral_2026_T3.xlsx');
});

test('exporta el reporte trimestral en PDF con la trayectoria del gráfico', function () {
    $est = Establecimiento::factory()->create(['nombre' => 'CESFAM Los Cerros']);
    $indicador = Indicador::factory()->create([
        'codigo' => 'MS-01',
        'tipo' => 'Meta Sanitaria',
        'target_value' => 90,
    ]);

    for ($m = 1; $m <= 6; $m++) {
        IndicadorMedida::create([
            'indicadores_id' => $indicador->id,
            'establecimientos_id' => $est->id,
            'ano' => 2026,
            'mes' => $m,
            'numerador_value' => 50 + ($m * 5),
            'denominador_value' => 100,
            'porcentaje_cumplimiento' => 50 + ($m * 5),
            'status' => 'Cumpliendo',
        ]);
    }

    $this->actingAs($this->user)
        ->get(route('reportes.exportar', [
            'tipo' => 'trimestral',
            'formato' => 'pdf',
            'ano' => 2026,
            'trimestre' => 2,
        ]))
        ->assertOk()
        ->assertDownload('Reporte_Trimestral_2026_T2.pdf');
});

test('la vista previa en vivo devuelve los datos en JSON', function () {
    $this->actingAs($this->user)
        ->get(route('reportes.preview', ['tipo' => 'mensual', 'ano' => 2026, 'mes' => 10]))
        ->assertOk()
        ->assertJsonStructure(['tipo', 'titulo', 'subtitulo', 'resumen', 'grafico', 'grafico_titulo', 'barras', 'encabezados', 'estado_indice', 'filas'])
        ->assertJson(['tipo' => 'mensual', 'titulo' => 'Reporte Mensual de Cumplimiento']);
});

test('la vista previa trimestral incluye la trayectoria anual del gráfico', function () {
    $this->actingAs($this->user)
        ->get(route('reportes.preview', ['tipo' => 'trimestral', 'ano' => 2026, 'trimestre' => 3]))
        ->assertOk()
        ->assertJsonStructure(['trayectoria' => ['categories', 'series_real', 'series_regresion', 'series_media_movil', 'series_target']])
        ->assertJson(['tipo' => 'trimestral']);
});

test('exporta el reporte histórico en Excel con un rango de meses', function () {
    $this->actingAs($this->user)
        ->get(route('reportes.exportar', [
            'tipo' => 'historico',
            'formato' => 'xlsx',
            'ano' => 2026,
            'mes_desde' => 1,
            'mes_hasta' => 6,
        ]))
        ->assertOk()
        ->assertDownload('Reporte_Historico_2026_01-06.xlsx');
});
