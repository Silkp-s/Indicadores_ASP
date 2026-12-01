<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\IndicadorMedida;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Construye los libros de cálculo (Excel/PDF) de los reportes exportables del Módulo 6.
 *
 * Genera tres reportes (mensual, trimestral y de alertas), cada uno con una hoja de
 * «Resumen» (KPIs + gráficos) y una de «Detalle» (tabla completa con brecha y establecimiento).
 */
class ReporteExportService
{
    /** Color de marca (brand-950) para títulos y cabeceras. */
    private const COLOR_MARCA = '0F1424';

    /** Fondo de las filas alternadas. */
    private const COLOR_FILA_ALTERNADA = 'F1F5F9';

    /** Nombres en español de los 12 meses. */
    private const MESES_NOMBRES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public function __construct(private readonly ProyeccionEstadisticaService $proyeccion) {}

    /**
     * Reporte mensual: resumen (KPIs + gráficos) y detalle por indicador/establecimiento.
     */
    public function generarMensual(int $ano, int $mes, ?int $establecimientoId = null, ?string $tipo = null): Spreadsheet
    {
        $medidas = IndicadorMedida::with(['indicador', 'establecimiento'])
            ->where('ano', $ano)
            ->where('mes', $mes)
            ->when($establecimientoId, fn ($q) => $q->where('establecimientos_id', $establecimientoId))
            ->when($tipo !== null && $tipo !== 'todas', fn ($q) => $q->whereHas('indicador', fn ($i) => $i->where('tipo', $tipo)))
            ->orderBy('establecimientos_id')
            ->orderBy('indicadores_id')
            ->get();

        $spreadsheet = $this->nuevoLibro('Reporte Mensual de Cumplimiento');
        $subtitulo = "Período: {$this->mesNombre($mes)} {$ano}";

        $promedio = $medidas->avg('porcentaje_cumplimiento');

        $resumen = $spreadsheet->getActiveSheet();
        $this->construirResumen($resumen, 'Reporte Mensual de Cumplimiento', $subtitulo, [
            'Total de mediciones' => (string) $medidas->count(),
            'Cumpliendo' => (string) $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => (string) $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => (string) $medidas->where('status', 'Crítico')->count(),
            'Cumplimiento promedio' => $promedio !== null ? number_format((float) $promedio, 1, ',', '.').' %' : '—',
        ]);

        $this->agregarGraficoCircular($resumen, 'Distribución del semáforo', [
            'Cumpliendo' => $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => $medidas->where('status', 'Crítico')->count(),
        ], 'semaforo');

        $porEstablecimiento = [];
        foreach ($medidas->groupBy('establecimientos_id') as $grupo) {
            $nombre = $grupo->first()->establecimiento?->nombre ?? 'Sin establecimiento';
            $porEstablecimiento[$nombre] = round((float) $grupo->avg('porcentaje_cumplimiento'), 1);
        }

        $this->agregarGraficoBarras($resumen, 'Cumplimiento promedio por establecimiento', $porEstablecimiento, 'establecimientos');

        $detalle = $spreadsheet->createSheet();
        $detalle->setTitle('Detalle');
        $this->titulo($detalle, 'Detalle de Mediciones', $subtitulo, 12);
        $this->encabezados($detalle, [
            'Código', 'Indicador', 'Tipo', 'Establecimiento', 'Numerador', 'Denominador', '% Cumplimiento', 'Meta', 'Brecha vs meta', 'Estado', 'Fuente', 'Periodicidad',
        ]);

        $fila = 4;
        foreach ($medidas as $medida) {
            $porcentaje = (float) $medida->porcentaje_cumplimiento;
            $target = (float) ($medida->indicador?->target_value ?? 0);

            $this->fila($detalle, $fila++, [
                $medida->indicador?->codigo,
                $medida->indicador?->nombre,
                $medida->indicador?->tipo,
                $medida->establecimiento?->nombre,
                (float) $medida->numerador_value,
                (float) $medida->denominador_value,
                $porcentaje,
                $target,
                round($porcentaje - $target, 1),
                $medida->status,
                $medida->indicador?->fu,
                $medida->indicador?->periodicidad,
            ], [
                5 => '#,##0.##',
                6 => '#,##0.##',
                7 => '0.0',
                8 => '0.0',
                9 => '+0.0;-0.0;0.0',
            ]);
        }

        $this->anchos($detalle, [10, 30, 12, 17, 9, 9, 10, 8, 9, 10, 8, 9]);
        $this->configurarImpresion($detalle, $fila - 1, 12);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Reporte trimestral: resumen de proyección (KPIs + gráfico) y detalle por indicador.
     */
    public function generarTrimestral(int $ano, int $trimestre, ?int $establecimientoId = null, ?string $tipo = null): Spreadsheet
    {
        $mesCorte = min(12, $trimestre * 3);
        $resultado = $this->proyeccion->obtenerProyeccionesDashboard($ano, $mesCorte, $establecimientoId, $tipo, null, null);

        $resumen = $resultado['resumen'];
        $proyecciones = $resultado['indicadores_proyectados'];

        $spreadsheet = $this->nuevoLibro('Reporte Trimestral de Proyección');
        $subtitulo = "Trimestre {$trimestre} de {$ano}";

        $hojaResumen = $spreadsheet->getActiveSheet();
        $this->construirResumen($hojaResumen, 'Reporte Trimestral de Proyección', $subtitulo, [
            'Indicadores evaluados' => (string) $resumen['total_evaluados'],
            'Cumplirán' => (string) $resumen['cumpliran_count'],
            'En Riesgo' => (string) $resumen['en_riesgo_count'],
            'Críticos' => (string) $resumen['criticos_count'],
            'Tasa de éxito proyectada' => number_format((float) $resumen['tasa_exito_proyectada'], 1, ',', '.').' %',
            'Cumplimiento promedio proyectado' => number_format((float) $resumen['cumplimiento_promedio_proyectado'], 1, ',', '.').' %',
        ]);

        $this->agregarGraficoCircular($hojaResumen, 'Estados anticipados a diciembre', [
            'Cumplirá' => $resumen['cumpliran_count'],
            'En Riesgo' => $resumen['en_riesgo_count'],
            'Crítico' => $resumen['criticos_count'],
        ], 'estados');

        $this->agregarGraficoLinea($hojaResumen, 'Trayectoria anual (% de la meta)', $resultado['chart_anual'], 'trayectoria');

        $detalle = $spreadsheet->createSheet();
        $detalle->setTitle('Detalle');
        $this->titulo($detalle, 'Detalle de Proyección', $subtitulo, 10);
        $this->encabezados($detalle, [
            'Código', 'Indicador', 'Tipo', 'Último mes', 'Cumplimiento actual', 'Proyección a dic.', 'Meta', 'Brecha', 'Estado anticipado', 'Confianza',
        ]);

        $fila = 4;
        foreach ($proyecciones as $p) {
            $this->fila($detalle, $fila++, [
                $p['codigo'],
                $p['nombre'],
                $p['tipo'],
                $this->mesNombre((int) $p['ultimo_mes_registrado']),
                (float) $p['cumplimiento_actual'],
                (float) $p['proyeccion_anual'],
                (float) $p['target'],
                (float) $p['brecha_proyectada'],
                $p['estado_anticipado'],
                (float) $p['confianza_modelo'],
            ], [
                5 => '0.0',
                6 => '0.0',
                7 => '0.0',
                8 => '+0.0;-0.0;0.0',
                10 => '0.0',
            ]);
        }

        $this->anchos($detalle, [10, 34, 13, 11, 12, 13, 9, 10, 13, 11]);
        $this->configurarImpresion($detalle, $fila - 1, 10);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Reporte de alertas: resumen por severidad/estado (KPIs + gráfico) y detalle de la bandeja.
     */
    public function generarAlertas(int $ano, int $mes, ?string $severidad = null): Spreadsheet
    {
        $alertas = Alerta::query()
            ->porSeveridad()
            ->with(['regla', 'indicador', 'establecimiento', 'usuario'])
            ->where('alertas.ano', $ano)
            ->where('alertas.mes', $mes)
            ->when($severidad !== null && $severidad !== 'todas', fn ($q) => $q->where('alerta_reglas.severidad', $severidad))
            ->get();

        $spreadsheet = $this->nuevoLibro('Reporte de Alertas');
        $subtitulo = "Período: {$this->mesNombre($mes)} {$ano}";

        $hojaResumen = $spreadsheet->getActiveSheet();
        $this->construirResumen($hojaResumen, 'Reporte de Alertas', $subtitulo, [
            'Total de alertas' => (string) $alertas->count(),
            'Críticas' => (string) $alertas->where('regla.severidad', 'Crítica')->count(),
            'Advertencias' => (string) $alertas->where('regla.severidad', 'Advertencia')->count(),
            'Informativas' => (string) $alertas->where('regla.severidad', 'Informativa')->count(),
            'Pendientes' => (string) $alertas->where('estado', 'Pendiente')->count(),
            'Revisadas' => (string) $alertas->where('estado', 'Revisada')->count(),
            'Resueltas' => (string) $alertas->where('estado', 'Resuelta')->count(),
        ]);

        $this->agregarGraficoCircular($hojaResumen, 'Distribución por severidad', [
            'Crítica' => $alertas->where('regla.severidad', 'Crítica')->count(),
            'Advertencia' => $alertas->where('regla.severidad', 'Advertencia')->count(),
            'Informativa' => $alertas->where('regla.severidad', 'Informativa')->count(),
        ], 'severidad');

        $detalle = $spreadsheet->createSheet();
        $detalle->setTitle('Detalle');
        $this->titulo($detalle, 'Detalle de Alertas', $subtitulo, 9);
        $this->encabezados($detalle, [
            'Establecimiento', 'Indicador', 'Regla', 'Severidad', 'Mensaje', 'Brecha', 'Estado', 'Fecha de detección', 'Gestionada por',
        ]);

        $fila = 4;
        foreach ($alertas as $alerta) {
            $this->fila($detalle, $fila++, [
                $alerta->establecimiento?->nombre,
                $alerta->indicador?->codigo,
                $alerta->regla?->codigo,
                $alerta->regla?->severidad,
                $alerta->mensaje,
                $alerta->brecha_detectada !== null ? (float) $alerta->brecha_detectada : null,
                $alerta->estado,
                $alerta->created_at?->format('d/m/Y H:i'),
                $alerta->usuario ? trim($alerta->usuario->name.' '.$alerta->usuario->apellido) : null,
            ], [
                6 => '0.0',
            ]);
        }

        $this->anchos($detalle, [20, 10, 9, 11, 34, 9, 10, 13, 16]);
        $this->configurarImpresion($detalle, $fila - 1, 9);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Reporte histórico: cumplimiento a lo largo de un rango de meses.
     */
    public function generarHistorico(int $ano, int $mesDesde, int $mesHasta, ?int $establecimientoId = null, ?string $tipo = null): Spreadsheet
    {
        $medidas = IndicadorMedida::with(['indicador', 'establecimiento'])
            ->where('ano', $ano)
            ->whereBetween('mes', [$mesDesde, $mesHasta])
            ->when($establecimientoId, fn ($q) => $q->where('establecimientos_id', $establecimientoId))
            ->when($tipo !== null && $tipo !== 'todas', fn ($q) => $q->whereHas('indicador', fn ($i) => $i->where('tipo', $tipo)))
            ->orderBy('mes')
            ->orderBy('establecimientos_id')
            ->orderBy('indicadores_id')
            ->get();

        $spreadsheet = $this->nuevoLibro('Reporte Histórico de Cumplimiento');
        $subtitulo = "Período: {$this->mesNombre($mesDesde)} a {$this->mesNombre($mesHasta)} de {$ano}";

        $promedio = $medidas->avg('porcentaje_cumplimiento');

        $resumen = $spreadsheet->getActiveSheet();
        $this->construirResumen($resumen, 'Reporte Histórico de Cumplimiento', $subtitulo, [
            'Total de mediciones' => (string) $medidas->count(),
            'Cumpliendo' => (string) $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => (string) $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => (string) $medidas->where('status', 'Crítico')->count(),
            'Cumplimiento promedio' => $promedio !== null ? number_format((float) $promedio, 1, ',', '.').' %' : '—',
        ]);

        $this->agregarGraficoCircular($resumen, 'Distribución del semáforo', [
            'Cumpliendo' => $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => $medidas->where('status', 'Crítico')->count(),
        ], 'semaforo_historico');

        $detalle = $spreadsheet->createSheet();
        $detalle->setTitle('Detalle');
        $this->titulo($detalle, 'Detalle Histórico', $subtitulo, 9);
        $this->encabezados($detalle, [
            'Período', 'Código', 'Indicador', 'Tipo', 'Establecimiento', '% Cumplimiento', 'Meta', 'Brecha vs meta', 'Estado',
        ]);

        $fila = 4;
        foreach ($medidas as $medida) {
            $porcentaje = (float) $medida->porcentaje_cumplimiento;
            $target = (float) ($medida->indicador?->target_value ?? 0);

            $this->fila($detalle, $fila++, [
                $this->mesNombre((int) $medida->mes).' '.$ano,
                $medida->indicador?->codigo,
                $medida->indicador?->nombre,
                $medida->indicador?->tipo,
                $medida->establecimiento?->nombre,
                $porcentaje,
                $target,
                round($porcentaje - $target, 1),
                $medida->status,
            ], [
                6 => '0.0',
                7 => '0.0',
                8 => '+0.0;-0.0;0.0',
            ]);
        }

        $this->anchos($detalle, [14, 10, 32, 12, 17, 11, 8, 10, 10]);
        $this->configurarImpresion($detalle, $fila - 1, 9);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    // ---------------------------------------------------------------------------------------------
    // Datos para la vista previa en vivo
    // ---------------------------------------------------------------------------------------------

    /**
     * Devuelve los datos del reporte pedido como arreglo para la vista previa en vivo.
     *
     * La estructura es la misma que se dibuja en el Excel/PDF: KPIs de la hoja «Resumen»,
     * gráfico de semáforo, gráfico secundario (barras en mensual, trayectoria en trimestral)
     * y las columnas de la hoja «Detalle».
     *
     * @return array{tipo: string, titulo: string, subtitulo: string, resumen: list<array{0: string, 1: string}>, grafico: array<string, int>, grafico_titulo: string, barras: array{titulo: string, labels: list<string>, valores: list<float>}|null, trayectoria: array<string, mixed>|null, encabezados: list<string>, estado_indice: int, filas: list<list<mixed>>}
     */
    public function vistaPrevia(string $tipo, int $ano, int $mes, int $trimestre, int $mesDesde, int $mesHasta, ?int $establecimientoId, ?string $tipoIndicador, ?string $severidad): array
    {
        return match ($tipo) {
            'mensual' => $this->datosMensual($ano, $mes, $establecimientoId, $tipoIndicador),
            'trimestral' => $this->datosTrimestral($ano, $trimestre, $establecimientoId, $tipoIndicador),
            'alertas' => $this->datosAlertas($ano, $mes, $severidad),
            'historico' => $this->datosHistorico($ano, $mesDesde, $mesHasta, $establecimientoId, $tipoIndicador),
        };
    }

    private function datosMensual(int $ano, int $mes, ?int $establecimientoId, ?string $tipo): array
    {
        $medidas = IndicadorMedida::with(['indicador', 'establecimiento'])
            ->where('ano', $ano)->where('mes', $mes)
            ->when($establecimientoId, fn ($q) => $q->where('establecimientos_id', $establecimientoId))
            ->when($tipo !== null && $tipo !== 'todas', fn ($q) => $q->whereHas('indicador', fn ($i) => $i->where('tipo', $tipo)))
            ->orderBy('establecimientos_id')->orderBy('indicadores_id')
            ->get();

        $promedio = $medidas->avg('porcentaje_cumplimiento');
        $semaforo = [
            'Cumpliendo' => $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => $medidas->where('status', 'Crítico')->count(),
        ];

        $porEstablecimiento = [];
        foreach ($medidas->groupBy('establecimientos_id') as $grupo) {
            $nombre = $grupo->first()->establecimiento?->nombre ?? 'Sin establecimiento';
            $porEstablecimiento[$nombre] = round((float) $grupo->avg('porcentaje_cumplimiento'), 1);
        }

        return [
            'tipo' => 'mensual',
            'titulo' => 'Reporte Mensual de Cumplimiento',
            'subtitulo' => "Período: {$this->mesNombre($mes)} {$ano}",
            'resumen' => [
                ['Total de mediciones', (string) $medidas->count()],
                ['Cumpliendo', (string) $semaforo['Cumpliendo']],
                ['En Riesgo', (string) $semaforo['En Riesgo']],
                ['Crítico', (string) $semaforo['Crítico']],
                ['Cumplimiento promedio', $promedio !== null ? number_format((float) $promedio, 1, ',', '.').' %' : '—'],
            ],
            'grafico' => $semaforo,
            'grafico_titulo' => 'Distribución del semáforo',
            'barras' => [
                'titulo' => 'Cumplimiento promedio por establecimiento',
                'labels' => array_keys($porEstablecimiento),
                'valores' => array_values($porEstablecimiento),
            ],
            'encabezados' => ['Código', 'Indicador', 'Tipo', 'Establecimiento', 'Numerador', 'Denominador', '% Cumplimiento', 'Meta', 'Brecha vs meta', 'Estado', 'Fuente', 'Periodicidad'],
            'estado_indice' => 9,
            'filas' => $medidas->take(20)->map(fn ($m) => [
                $m->indicador?->codigo,
                $m->indicador?->nombre,
                $m->indicador?->tipo,
                $m->establecimiento?->nombre,
                $this->num($m->numerador_value),
                $this->num($m->denominador_value),
                number_format((float) $m->porcentaje_cumplimiento, 1, ',', '.'),
                number_format((float) ($m->indicador?->target_value ?? 0), 1, ',', '.'),
                $this->brecha((float) $m->porcentaje_cumplimiento - (float) ($m->indicador?->target_value ?? 0)),
                $m->status,
                $m->indicador?->fu,
                $m->indicador?->periodicidad,
            ])->values()->all(),
        ];
    }

    private function datosTrimestral(int $ano, int $trimestre, ?int $establecimientoId, ?string $tipo): array
    {
        $mesCorte = min(12, $trimestre * 3);
        $resultado = $this->proyeccion->obtenerProyeccionesDashboard($ano, $mesCorte, $establecimientoId, $tipo, null, null);
        $resumen = $resultado['resumen'];

        return [
            'tipo' => 'trimestral',
            'titulo' => 'Reporte Trimestral de Proyección',
            'subtitulo' => "Trimestre {$trimestre} de {$ano}",
            'resumen' => [
                ['Indicadores evaluados', (string) $resumen['total_evaluados']],
                ['Cumplirán', (string) $resumen['cumpliran_count']],
                ['En Riesgo', (string) $resumen['en_riesgo_count']],
                ['Críticos', (string) $resumen['criticos_count']],
                ['Tasa de éxito proyectada', number_format((float) $resumen['tasa_exito_proyectada'], 1, ',', '.').' %'],
                ['Cumplimiento promedio proyectado', number_format((float) $resumen['cumplimiento_promedio_proyectado'], 1, ',', '.').' %'],
            ],
            'grafico' => [
                'Cumplirá' => $resumen['cumpliran_count'],
                'En Riesgo' => $resumen['en_riesgo_count'],
                'Crítico' => $resumen['criticos_count'],
            ],
            'grafico_titulo' => 'Estados anticipados a diciembre',
            'trayectoria' => $resultado['chart_anual'],
            'encabezados' => ['Código', 'Indicador', 'Tipo', 'Último mes', 'Cumplimiento actual', 'Proyección a dic.', 'Meta', 'Brecha', 'Estado anticipado', 'Confianza'],
            'estado_indice' => 8,
            'filas' => collect($resultado['indicadores_proyectados'])->take(20)->map(fn ($p) => [
                $p['codigo'],
                $p['nombre'],
                $p['tipo'],
                $this->mesNombre((int) $p['ultimo_mes_registrado']),
                number_format((float) $p['cumplimiento_actual'], 1, ',', '.'),
                number_format((float) $p['proyeccion_anual'], 1, ',', '.'),
                number_format((float) $p['target'], 1, ',', '.'),
                $this->brecha((float) $p['brecha_proyectada']),
                $p['estado_anticipado'],
                number_format((float) $p['confianza_modelo'], 1, ',', '.'),
            ])->values()->all(),
        ];
    }

    private function datosAlertas(int $ano, int $mes, ?string $severidad): array
    {
        $alertas = Alerta::query()
            ->with(['regla', 'indicador', 'establecimiento', 'usuario'])
            ->where('ano', $ano)->where('mes', $mes)
            ->when($severidad !== null && $severidad !== 'todas', fn ($q) => $q->whereHas('regla', fn ($r) => $r->where('severidad', $severidad)))
            ->get();

        return [
            'tipo' => 'alertas',
            'titulo' => 'Reporte de Alertas',
            'subtitulo' => "Período: {$this->mesNombre($mes)} {$ano}",
            'resumen' => [
                ['Total de alertas', (string) $alertas->count()],
                ['Críticas', (string) $alertas->where('regla.severidad', 'Crítica')->count()],
                ['Advertencias', (string) $alertas->where('regla.severidad', 'Advertencia')->count()],
                ['Informativas', (string) $alertas->where('regla.severidad', 'Informativa')->count()],
                ['Pendientes', (string) $alertas->where('estado', 'Pendiente')->count()],
                ['Revisadas', (string) $alertas->where('estado', 'Revisada')->count()],
                ['Resueltas', (string) $alertas->where('estado', 'Resuelta')->count()],
            ],
            'grafico' => [
                'Crítica' => $alertas->where('regla.severidad', 'Crítica')->count(),
                'Advertencia' => $alertas->where('regla.severidad', 'Advertencia')->count(),
                'Informativa' => $alertas->where('regla.severidad', 'Informativa')->count(),
            ],
            'grafico_titulo' => 'Distribución por severidad',
            'encabezados' => ['Establecimiento', 'Indicador', 'Regla', 'Severidad', 'Mensaje', 'Brecha', 'Estado', 'Fecha de detección', 'Gestionada por'],
            'estado_indice' => 3,
            'filas' => $alertas->take(20)->map(fn ($a) => [
                $a->establecimiento?->nombre,
                $a->indicador?->codigo,
                $a->regla?->codigo,
                $a->regla?->severidad,
                Str::limit((string) $a->mensaje, 60),
                $a->brecha_detectada !== null ? number_format((float) $a->brecha_detectada, 1, ',', '.') : '—',
                $a->estado,
                $a->created_at?->format('d/m/Y H:i'),
                $a->usuario ? trim($a->usuario->name.' '.$a->usuario->apellido) : '—',
            ])->values()->all(),
        ];
    }

    private function datosHistorico(int $ano, int $mesDesde, int $mesHasta, ?int $establecimientoId, ?string $tipo): array
    {
        $medidas = IndicadorMedida::with(['indicador', 'establecimiento'])
            ->where('ano', $ano)->whereBetween('mes', [$mesDesde, $mesHasta])
            ->when($establecimientoId, fn ($q) => $q->where('establecimientos_id', $establecimientoId))
            ->when($tipo !== null && $tipo !== 'todas', fn ($q) => $q->whereHas('indicador', fn ($i) => $i->where('tipo', $tipo)))
            ->orderBy('mes')->orderBy('establecimientos_id')->orderBy('indicadores_id')
            ->get();

        $promedio = $medidas->avg('porcentaje_cumplimiento');
        $semaforo = [
            'Cumpliendo' => $medidas->where('status', 'Cumpliendo')->count(),
            'En Riesgo' => $medidas->where('status', 'En Riesgo')->count(),
            'Crítico' => $medidas->where('status', 'Crítico')->count(),
        ];

        return [
            'tipo' => 'historico',
            'titulo' => 'Reporte Histórico de Cumplimiento',
            'subtitulo' => "Período: {$this->mesNombre($mesDesde)} a {$this->mesNombre($mesHasta)} de {$ano}",
            'resumen' => [
                ['Total de mediciones', (string) $medidas->count()],
                ['Cumpliendo', (string) $semaforo['Cumpliendo']],
                ['En Riesgo', (string) $semaforo['En Riesgo']],
                ['Crítico', (string) $semaforo['Crítico']],
                ['Cumplimiento promedio', $promedio !== null ? number_format((float) $promedio, 1, ',', '.').' %' : '—'],
            ],
            'grafico' => $semaforo,
            'grafico_titulo' => 'Distribución del semáforo',
            'encabezados' => ['Período', 'Código', 'Indicador', 'Tipo', 'Establecimiento', '% Cumplimiento', 'Meta', 'Brecha vs meta', 'Estado'],
            'estado_indice' => 8,
            'filas' => $medidas->take(20)->map(fn ($m) => [
                $this->mesNombre((int) $m->mes).' '.$ano,
                $m->indicador?->codigo,
                $m->indicador?->nombre,
                $m->indicador?->tipo,
                $m->establecimiento?->nombre,
                number_format((float) $m->porcentaje_cumplimiento, 1, ',', '.'),
                number_format((float) ($m->indicador?->target_value ?? 0), 1, ',', '.'),
                $this->brecha((float) $m->porcentaje_cumplimiento - (float) ($m->indicador?->target_value ?? 0)),
                $m->status,
            ])->values()->all(),
        ];
    }

    /**
     * Formatea un número para la vista previa (coma decimal, sin ceros sobrantes).
     */
    private function num(float|int|null $valor): string
    {
        if ($valor === null) {
            return '—';
        }

        return rtrim(rtrim(number_format((float) $valor, 2, ',', '.'), '0'), ',');
    }

    /**
     * Formatea una brecha con signo explícito (+ / -).
     */
    private function brecha(float $valor): string
    {
        $formateado = number_format(abs($valor), 1, ',', '.');

        return $valor >= 0 ? "+{$formateado}" : "-{$formateado}";
    }

    // ---------------------------------------------------------------------------------------------
    // Construcción de libros y estilos
    // ---------------------------------------------------------------------------------------------

    /**
     * Crea un libro con los metadatos y la primera hoja «Resumen».
     */
    private function nuevoLibro(string $titulo): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('DAS Talcahuano')
            ->setTitle($titulo)
            ->setSubject($titulo);

        $spreadsheet->getActiveSheet()->setTitle('Resumen');

        return $spreadsheet;
    }

    /**
     * Construye la hoja de resumen con los indicadores clave del reporte.
     */
    private function construirResumen(Worksheet $hoja, string $titulo, string $subtitulo, array $kpis): void
    {
        $hoja->setCellValue('A1', $titulo);
        $hoja->mergeCells('A1:D1');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::COLOR_MARCA);

        $hoja->setCellValue('A2', $subtitulo);
        $hoja->mergeCells('A2:D2');
        $hoja->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');

        $hoja->setCellValue('A4', 'Indicador');
        $hoja->setCellValue('B4', 'Valor');
        $hoja->getStyle('A4:B4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hoja->getStyle('A4:B4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_MARCA);
        $hoja->getStyle('A4:B4')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $fila = 5;
        foreach ($kpis as $etiqueta => $valor) {
            $hoja->setCellValue("A{$fila}", $etiqueta);
            $hoja->setCellValue("B{$fila}", $valor);
            $hoja->getStyle("A{$fila}")->getFont()->setBold(true);

            if ($fila % 2 === 0) {
                $hoja->getStyle("A{$fila}:B{$fila}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB(self::COLOR_FILA_ALTERNADA);
            }

            $fila++;
        }

        $hoja->getColumnDimension('A')->setWidth(30);
        $hoja->getColumnDimension('B')->setWidth(24);
        $hoja->getColumnDimension('C')->setWidth(24);
        $hoja->getColumnDimension('D')->setWidth(14);

        $this->configurarImpresion($hoja, 40, 8, true);
    }

    /**
     * Agrega un gráfico circular (donut) como imagen, con leyenda en C:D.
     */
    private function agregarGraficoCircular(Worksheet $hoja, string $titulo, array $datos, string $nombre): void
    {
        $hoja->setCellValue('C4', 'Categoría');
        $hoja->setCellValue('D4', 'Cantidad');
        $this->estiloCabeceraGrafico($hoja, 'C4:D4');

        $fila = 5;
        foreach ($datos as $etiqueta => $valor) {
            $hoja->setCellValue("C{$fila}", $etiqueta);
            $hoja->setCellValue("D{$fila}", (int) $valor);
            $fila++;
        }

        $this->insertarImagen($hoja, $this->generarImagenCircular($datos), $titulo, 'F4', 250, 250);
    }

    /**
     * Agrega un gráfico de barras como imagen.
     */
    private function agregarGraficoBarras(Worksheet $hoja, string $titulo, array $datos, string $nombre): void
    {
        $this->insertarImagen($hoja, $this->generarImagenBarras($datos), $titulo, 'F22', 396, 220);
    }

    /**
     * Agrega un gráfico de línea (trayectoria anual) como imagen, con leyenda en C:D.
     */
    private function agregarGraficoLinea(Worksheet $hoja, string $titulo, array $chart, string $nombre): void
    {
        $hoja->setCellValue('C9', 'Serie');
        $hoja->setCellValue('D9', 'Descripción');
        $this->estiloCabeceraGrafico($hoja, 'C9:D9');

        $leyenda = [
            'Real Observado' => 'Avance real (meses 1..n)',
            'Regresión Lineal' => 'Proyección a diciembre',
            'Media Móvil (SMA-3)' => 'Proyección a diciembre',
            'Meta (100%)' => 'Línea de meta',
        ];

        $fila = 10;
        foreach ($leyenda as $etiqueta => $descripcion) {
            $hoja->setCellValue("C{$fila}", $etiqueta);
            $hoja->setCellValue("D{$fila}", $descripcion);
            $fila++;
        }

        $this->insertarImagen($hoja, $this->generarImagenLinea($chart), $titulo, 'F22', 396, 220);
    }

    /**
     * Inserta una imagen (PNG) en la hoja, visible tanto en Excel como en PDF.
     */
    private function insertarImagen(Worksheet $hoja, string $ruta, string $nombre, string $coordenada, int $ancho, int $alto): void
    {
        $drawing = new Drawing;
        $drawing->setName($nombre);
        $drawing->setDescription($nombre);
        $drawing->setPath($ruta);
        $drawing->setCoordinates($coordenada);
        $drawing->setWidth($ancho);
        $drawing->setHeight($alto);
        $drawing->setWorksheet($hoja);
    }

    /**
     * Genera un gráfico circular (donut) con GD y devuelve la ruta del PNG.
     */
    private function generarImagenCircular(array $datos): string
    {
        // Se dibuja a 3x y se reduce con remuestreo para suavizar los bordes del arco.
        $escala = 3;
        $size = 360 * $escala;
        $img = imagecreatetruecolor($size, $size);
        $blanco = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $blanco);

        $colores = [[22, 163, 74], [249, 115, 22], [225, 29, 46]];
        $total = max(array_sum($datos), 1);
        $cx = (int) ($size / 2);
        $cy = (int) ($size / 2);

        $inicio = 0;
        $i = 0;
        foreach ($datos as $valor) {
            $angulo = ((int) $valor / $total) * 360;
            if ($angulo <= 0) {
                $i++;

                continue;
            }

            [$r, $g, $b] = $colores[$i % count($colores)];
            $color = imagecolorallocate($img, $r, $g, $b);
            $fin = $inicio + $angulo;
            if ($fin > 360) {
                $fin = 360;
            }

            imagefilledarc($img, $cx, $cy, $size, $size, (int) $inicio, (int) $fin, $color, IMG_ARC_PIE);
            $inicio = $fin;
            $i++;
        }

        $agujero = imagecolorallocate($img, 255, 255, 255);
        imagefilledellipse($img, $cx, $cy, (int) ($size * 0.55), (int) ($size * 0.55), $agujero);

        $img = $this->redimensionar($img, 360, 360);

        $ruta = tempnam(sys_get_temp_dir(), 'grafico_').'.png';
        imagepng($img, $ruta);
        imagedestroy($img);

        return $ruta;
    }

    /**
     * Genera un gráfico de barras con GD y devuelve la ruta del PNG.
     */
    private function generarImagenBarras(array $datos): string
    {
        $escala = 2;
        $ancho = 720;
        $alto = 400;

        $img = imagecreatetruecolor($ancho * $escala, $alto * $escala);
        imageantialias($img, true);
        $blanco = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $blanco);

        $colorBarra = imagecolorallocate($img, 47, 111, 237);
        $colorEje = imagecolorallocate($img, 148, 163, 184);
        $texto = imagecolorallocate($img, 51, 65, 85);

        $margenIzq = 60 * $escala;
        $margenDer = 20 * $escala;
        $margenSup = 30 * $escala;
        $margenInf = 70 * $escala;

        $areaAncho = ($ancho * $escala) - $margenIzq - $margenDer;
        $areaAlto = ($alto * $escala) - $margenSup - $margenInf;

        $maxValor = 100.0;
        foreach ($datos as $valor) {
            $maxValor = max($maxValor, (float) $valor);
        }

        imagesetthickness($img, 2);
        imageline($img, $margenIzq, $margenSup, $margenIzq, $margenSup + $areaAlto, $colorEje);
        imageline($img, $margenIzq, $margenSup + $areaAlto, $margenIzq + $areaAncho, $margenSup + $areaAlto, $colorEje);
        imagesetthickness($img, 1);

        $n = max(count($datos), 1);
        $espacio = $areaAncho / $n;
        $anchoBarra = $espacio * 0.6;

        $i = 0;
        foreach ($datos as $etiqueta => $valor) {
            $valor = (float) $valor;
            $x = $margenIzq + $i * $espacio + ($espacio - $anchoBarra) / 2;
            $alturaBarra = ($valor / $maxValor) * $areaAlto;
            $y1 = $margenSup + $areaAlto - $alturaBarra;
            $y2 = $margenSup + $areaAlto;

            imagefilledrectangle($img, (int) $x, (int) $y1, (int) ($x + $anchoBarra), (int) $y2, $colorBarra);
            imagestring($img, 5, (int) $x, (int) ($y1 - 30), number_format($valor, 1, ',', '.').'%', $texto);

            $etiqueta = mb_substr($this->ascii($etiqueta), 0, 14);
            imagestring($img, 5, (int) $x, $margenSup + $areaAlto + 24, $etiqueta, $texto);

            $i++;
        }

        $img = $this->redimensionar($img, $ancho, $alto);

        $ruta = tempnam(sys_get_temp_dir(), 'grafico_').'.png';
        imagepng($img, $ruta);
        imagedestroy($img);

        return $ruta;
    }

    /**
     * Genera un gráfico de línea (trayectoria anual) con GD y devuelve la ruta del PNG.
     *
     * @param  array<string, mixed>  $chart  Estructura `chart_anual` del ProyeccionEstadisticaService.
     */
    private function generarImagenLinea(array $chart): string
    {
        $categories = $chart['categories'] ?? array_fill(0, 12, '');
        $series = [
            $chart['series_real'] ?? [],
            $chart['series_regresion'] ?? [],
            $chart['series_media_movil'] ?? [],
            $chart['series_target'] ?? [],
        ];

        $escala = 2;
        $ancho = 720;
        $alto = 400;

        $img = imagecreatetruecolor($ancho * $escala, $alto * $escala);
        imageantialias($img, true);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));

        $colores = [
            imagecolorallocate($img, 37, 99, 235),
            imagecolorallocate($img, 249, 115, 22),
            imagecolorallocate($img, 22, 163, 74),
            imagecolorallocate($img, 148, 163, 184),
        ];
        $eje = imagecolorallocate($img, 148, 163, 184);
        $texto = imagecolorallocate($img, 51, 65, 85);
        $grid = imagecolorallocate($img, 226, 232, 240);

        imagesetthickness($img, 2);

        $margenIzq = 55 * $escala;
        $margenDer = 20 * $escala;
        $margenSup = 30 * $escala;
        $margenInf = 60 * $escala;

        $areaAncho = ($ancho * $escala) - $margenIzq - $margenDer;
        $areaAlto = ($alto * $escala) - $margenSup - $margenInf;

        $maxValor = 120.0;
        foreach ($series as $serie) {
            foreach ($serie as $valor) {
                if ($valor !== null) {
                    $maxValor = max($maxValor, (float) $valor);
                }
            }
        }
        $maxValor = min($maxValor, 1000.0);

        $n = 12;
        $x = fn (int $i): float => $margenIzq + ($areaAncho * $i / max($n - 1, 1));
        $y = fn (float $valor): float => $margenSup + $areaAlto - (($valor / $maxValor) * $areaAlto);

        foreach ([0, 25, 50, 75, 100] as $guia) {
            $gy = (int) $y((float) $guia);
            imageline($img, $margenIzq, $gy, $margenIzq + $areaAncho, $gy, $grid);
            imagestring($img, 4, 10, $gy - 12, "{$guia}%", $texto);
        }

        imageline($img, $margenIzq, $margenSup, $margenIzq, $margenSup + $areaAlto, $eje);
        imageline($img, $margenIzq, $margenSup + $areaAlto, $margenIzq + $areaAncho, $margenSup + $areaAlto, $eje);

        for ($i = 0; $i < $n; $i++) {
            $label = $this->ascii($categories[$i] ?? '');
            imagestring($img, 4, (int) $x($i) - 16, $margenSup + $areaAlto + 16, $label, $texto);
        }

        $patrones = [null, [10, 10], [6, 6], [8, 8]];
        foreach ($series as $indice => $serie) {
            $puntos = [];
            foreach ($serie as $i => $valor) {
                if ($valor !== null) {
                    $puntos[] = [(int) $x($i), (int) $y((float) $valor)];
                }
            }

            if ($puntos === []) {
                continue;
            }

            if (count($puntos) === 1) {
                imagesetpixel($img, $puntos[0][0], $puntos[0][1], $colores[$indice]);

                continue;
            }

            if ($patrones[$indice] !== null) {
                $this->lineaPunteada($img, $puntos, $colores[$indice], $patrones[$indice]);
            } else {
                for ($k = 0; $k < count($puntos) - 1; $k++) {
                    imageline($img, $puntos[$k][0], $puntos[$k][1], $puntos[$k + 1][0], $puntos[$k + 1][1], $colores[$indice]);
                }
            }

            foreach ($puntos as $punto) {
                imagefilledellipse($img, $punto[0], $punto[1], 10, 10, $colores[$indice]);
            }
        }

        $img = $this->redimensionar($img, $ancho, $alto);

        $ruta = tempnam(sys_get_temp_dir(), 'grafico_').'.png';
        imagepng($img, $ruta);
        imagedestroy($img);

        return $ruta;
    }

    /**
     * Dibuja una línea punteada entre puntos consecutivos.
     *
     * @param  list<array{0: int, 1: int}>  $puntos
     * @param  list{0: int, 1: int}  $patron
     */
    private function lineaPunteada($img, array $puntos, int $color, array $patron): void
    {
        [$on, $off] = [$patron[0] ?? 5, $patron[1] ?? 5];

        for ($k = 0; $k < count($puntos) - 1; $k++) {
            [$x1, $y1] = $puntos[$k];
            [$x2, $y2] = $puntos[$k + 1];
            $dx = $x2 - $x1;
            $dy = $y2 - $y1;
            $distancia = sqrt($dx * $dx + $dy * $dy);

            if ($distancia <= 0) {
                continue;
            }

            $ux = $dx / $distancia;
            $uy = $dy / $distancia;
            $avance = 0.0;
            $dibujar = true;

            while ($avance < $distancia) {
                $segmento = $dibujar ? $on : $off;
                $fin = min($avance + $segmento, $distancia);

                if ($dibujar) {
                    imageline(
                        $img,
                        (int) ($x1 + $ux * $avance),
                        (int) ($y1 + $uy * $avance),
                        (int) ($x1 + $ux * $fin),
                        (int) ($y1 + $uy * $fin),
                        $color,
                    );
                }

                $avance = $fin;
                $dibujar = ! $dibujar;
            }
        }
    }

    /**
     * Convierte un texto a ASCII (sin acentos) para las fuentes de GD.
     */
    private function ascii(string $texto): string
    {
        $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $convertido !== false ? $convertido : preg_replace('/[^\x20-\x7E]/', '', $texto);
    }

    /**
     * Reduce una imagen a las dimensiones pedidas con remuestreo (suaviza bordes).
     */
    private function redimensionar($img, int $ancho, int $alto)
    {
        $final = imagecreatetruecolor($ancho, $alto);
        imagecopyresampled($final, $img, 0, 0, 0, 0, $ancho, $alto, imagesx($img), imagesy($img));
        imagedestroy($img);

        return $final;
    }

    /**
     * Estilo de cabecera para las tablas de datos de los gráficos.
     */
    private function estiloCabeceraGrafico(Worksheet $hoja, string $rango): void
    {
        $hoja->getStyle($rango)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hoja->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_MARCA);
        $hoja->getStyle($rango)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    /**
     * Escribe el título (fila 1) y el subtítulo (fila 2), fusionados a lo ancho de la tabla.
     */
    private function titulo(Worksheet $hoja, string $titulo, string $subtitulo, int $columnas): void
    {
        $ultima = Coordinate::stringFromColumnIndex($columnas);

        $hoja->setCellValue('A1', $titulo);
        $hoja->mergeCells("A1:{$ultima}1");
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::COLOR_MARCA);

        $hoja->setCellValue('A2', $subtitulo);
        $hoja->mergeCells("A2:{$ultima}2");
        $hoja->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');

        $hoja->getRowDimension(1)->setRowHeight(24);
        $hoja->getRowDimension(2)->setRowHeight(18);
    }

    /**
     * Escribe la fila de encabezados (fila 3) con el estilo de la marca.
     */
    private function encabezados(Worksheet $hoja, array $columnas): void
    {
        $columna = 1;
        foreach ($columnas as $titulo) {
            $letra = Coordinate::stringFromColumnIndex($columna);
            $hoja->setCellValue("{$letra}3", $titulo);
            $columna++;
        }

        $ultima = Coordinate::stringFromColumnIndex(count($columnas));
        $estilo = $hoja->getStyle("A3:{$ultima}3");
        $estilo->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_MARCA);
        $estilo->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $estilo->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $hoja->getRowDimension(3)->setRowHeight(22);
        $hoja->freezePane('A4');
    }

    /**
     * Escribe una fila de datos con formatos numéricos opcionales por columna y fondo alternado.
     */
    private function fila(Worksheet $hoja, int $numFila, array $valores, array $formatos = []): void
    {
        $columna = 1;
        foreach ($valores as $valor) {
            $letra = Coordinate::stringFromColumnIndex($columna);
            $celda = "{$letra}{$numFila}";
            $hoja->setCellValue($celda, $valor);

            if (isset($formatos[$columna])) {
                $hoja->getStyle($celda)->getNumberFormat()->setFormatCode($formatos[$columna]);
            }

            $columna++;
        }

        if ($numFila % 2 === 0) {
            $ultima = Coordinate::stringFromColumnIndex(count($valores));
            $hoja->getStyle("A{$numFila}:{$ultima}{$numFila}")
                ->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB(self::COLOR_FILA_ALTERNADA);
        }
    }

    /**
     * Ajusta el ancho de las columnas (índice 1 = columna A).
     */
    private function anchos(Worksheet $hoja, array $anchos): void
    {
        foreach ($anchos as $indice => $ancho) {
            $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($indice + 1))->setWidth($ancho);
        }
    }

    /**
     * Configura la impresión de la hoja: orientación, tamaño A4, ajuste al ancho y área de impresión.
     */
    private function configurarImpresion(Worksheet $hoja, int $filaFinal, int $columnas, bool $horizontal = true): void
    {
        $ultima = Coordinate::stringFromColumnIndex($columnas);

        $setup = $hoja->getPageSetup();
        $setup->setOrientation($horizontal ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT);
        $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $setup->setFitToWidth($horizontal ? 1 : 0);
        $setup->setFitToHeight(0);
        $setup->setPrintArea("A1:{$ultima}{$filaFinal}");

        $margenes = $hoja->getPageMargins();
        $margenes->setLeft(0.4);
        $margenes->setRight(0.4);
        $margenes->setTop(0.5);
        $margenes->setBottom(0.5);
    }

    private function mesNombre(int $mes): string
    {
        return self::MESES_NOMBRES[$mes] ?? "Mes {$mes}";
    }
}
