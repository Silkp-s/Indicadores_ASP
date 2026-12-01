@extends('layouts.app')

@section('title', 'Reportes')
@section('page-title', 'Reportes')
@section('page-subtitle', 'Exportación de reportes mensuales, trimestrales y de alertas en Excel y PDF')

@php
    $inputClases = 'w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm font-medium text-brand-950 focus:border-accent-500 focus:outline-none focus:ring-2 focus:ring-accent-500/20';
@endphp

@section('content')
<div class="space-y-6">

    {{-- Estadísticas de datos disponibles --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Mediciones registradas</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-100 text-brand-900">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-extrabold text-brand-950">{{ number_format($stats['total_mediciones'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Indicador-mediciones históricas</p>
        </div>

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Períodos disponibles</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-accent-50 text-accent-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-extrabold text-brand-950">{{ $stats['periodos'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Meses con datos cargados</p>
        </div>

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Establecimientos</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-100 text-brand-900">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-extrabold text-brand-950">{{ $stats['establecimientos'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Recintos activos de la red</p>
        </div>

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Alertas abiertas</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-status-warn-bg text-status-warn-fg">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-extrabold text-brand-950">{{ $stats['alertas_abiertas'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Pendientes o revisadas</p>
        </div>
    </div>

    {{-- Formulario de generación --}}
    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-xs">
        <div class="flex items-center gap-3 border-b border-[#E2E8F0] bg-[#F8FAFC] px-5 py-4">
            <span class="inline-flex rounded-lg bg-accent-500/10 p-1.5 text-accent-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12l-3 3m0 0l-3-3m3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-brand-950">Generar reporte</h2>
                <p class="text-xs text-[#64748B]">Selecciona el tipo, el período y los filtros; el archivo incluye una hoja de resumen (con gráficos) y otra de detalle.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reportes.exportar') }}" class="p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Tipo de reporte --}}
                <div>
                    <label for="tipo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tipo de reporte</label>
                    <select id="tipo" name="tipo" class="{{ $inputClases }}">
                        <option value="mensual">Mensual de cumplimiento</option>
                        <option value="trimestral">Trimestral con proyección</option>
                        <option value="alertas">Bandeja de alertas</option>
                        <option value="historico">Histórico (rango de meses)</option>
                    </select>
                </div>

                {{-- Año --}}
                <div>
                    <label for="ano" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Año</label>
                    <select id="ano" name="ano" class="{{ $inputClases }}">
                        @for ($y = 2024; $y <= (int) now()->year + 1; $y++)
                            <option value="{{ $y }}" @selected($y === $ano)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                {{-- Mes (mensual / alertas) --}}
                <div id="campo-mes">
                    <label for="mes" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Mes</label>
                    <select id="mes" name="mes" class="{{ $inputClases }}">
                        @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $nombre)
                            <option value="{{ $i + 1 }}" @selected($i + 1 === $mes)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Trimestre (trimestral) --}}
                <div id="campo-trimestre" class="hidden">
                    <label for="trimestre" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Trimestre</label>
                    <select id="trimestre" name="trimestre" class="{{ $inputClases }}">
                        <option value="1">T1 (Ene–Mar)</option>
                        <option value="2">T2 (Abr–Jun)</option>
                        <option value="3">T3 (Jul–Sep)</option>
                        <option value="4">T4 (Oct–Dic)</option>
                    </select>
                </div>

                {{-- Rango histórico (historico) --}}
                <div id="campo-historico" class="hidden sm:col-span-2 lg:col-span-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="mes_desde" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Mes desde</label>
                            <select id="mes_desde" name="mes_desde" class="{{ $inputClases }}">
                                @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $nombre)
                                    <option value="{{ $i + 1 }}" @selected($i + 1 === 1)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="mes_hasta" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Mes hasta</label>
                            <select id="mes_hasta" name="mes_hasta" class="{{ $inputClases }}">
                                @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $nombre)
                                    <option value="{{ $i + 1 }}" @selected($i + 1 === (int) now()->month)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Establecimiento --}}
                <div>
                    <label for="establecimiento_id" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Establecimiento</label>
                    <select id="establecimiento_id" name="establecimiento_id" class="{{ $inputClases }}">
                        <option value="">Todos los establecimientos</option>
                        @foreach ($establecimientos as $est)
                            <option value="{{ $est->id }}">{{ $est->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Tipo de indicador (mensual / trimestral) --}}
                <div id="campo-tipo-indicador">
                    <label for="tipo_indicador" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Tipo de indicador</label>
                    <select id="tipo_indicador" name="tipo_indicador" class="{{ $inputClases }}">
                        <option value="">Todos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo }}">{{ $tipo }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Severidad (alertas) --}}
                <div id="campo-severidad" class="hidden">
                    <label for="severidad" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#64748B]">Severidad</label>
                    <select id="severidad" name="severidad" class="{{ $inputClases }}">
                        <option value="">Todas</option>
                        @foreach ($severidades as $severidad)
                            <option value="{{ $severidad }}">{{ $severidad }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Botones de descarga --}}
            <div class="mt-5 flex flex-wrap items-center justify-end gap-3 border-t border-[#F1F5F9] pt-4">
                <button type="submit" name="formato" value="xlsx" class="inline-flex items-center gap-2 rounded-lg bg-brand-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-brand-800 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12l-3 3m0 0l-3-3m3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    Exportar Excel
                </button>
                <button type="submit" name="formato" value="pdf" class="inline-flex items-center gap-2 rounded-lg border border-[#CBD5E1] bg-white px-4 py-2 text-sm font-semibold text-brand-950 shadow-xs hover:bg-[#F8FAFC] transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0v6m0 0L9 9m1.5 0l1.5-1.5m-5.25 12h12.75" />
                    </svg>
                    Exportar PDF
                </button>
            </div>
        </form>
    </div>

    {{-- Vista previa en vivo --}}
    <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-xs">
        <div class="flex items-center gap-3 border-b border-[#E2E8F0] bg-[#F8FAFC] px-5 py-4">
            <span class="inline-flex rounded-lg bg-brand-100 p-1.5 text-brand-900">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-brand-950">Vista previa</h2>
                <p class="text-xs text-[#64748B]">Resumen y primeras filas del reporte según los filtros seleccionados.</p>
            </div>
        </div>

        <div class="space-y-6 p-5">
            {{-- Encabezado del reporte --}}
            <div>
                <h3 id="preview-titulo" class="text-sm font-bold text-brand-950"></h3>
                <p id="preview-subtitulo" class="text-xs text-[#64748B]"></p>
            </div>

            {{-- KPIs de la hoja Resumen --}}
            <div id="preview-resumen" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"></div>

            {{-- Gráficos --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-xs">
                    <h4 id="preview-donut-titulo" class="mb-2 text-xs font-semibold uppercase tracking-wider text-[#64748B]"></h4>
                    <div id="preview-donut"></div>
                </div>
                <div id="preview-grafico-secundario" class="hidden rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-xs">
                    <h4 id="preview-grafico2-titulo" class="mb-2 text-xs font-semibold uppercase tracking-wider text-[#64748B]"></h4>
                    <div id="preview-grafico2"></div>
                </div>
            </div>

            {{-- Tabla de la hoja Detalle --}}
            <div class="overflow-x-auto rounded-lg border border-[#E2E8F0]">
                <table class="w-full text-left text-xs">
                    <thead id="preview-thead" class="bg-[#F8FAFC] text-[11px] font-bold uppercase tracking-wider text-[#64748B]"></thead>
                    <tbody id="preview-tbody" class="divide-y divide-[#F1F5F9]"></tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tipo = document.getElementById('tipo');
    const campoMes = document.getElementById('campo-mes');
    const campoTrimestre = document.getElementById('campo-trimestre');
    const campoTipoIndicador = document.getElementById('campo-tipo-indicador');
    const campoSeveridad = document.getElementById('campo-severidad');
    const campoHistorico = document.getElementById('campo-historico');
    const formFiltros = document.querySelector('form[action*="reportes/exportar"]');

    let donutChart = null;
    let grafico2Chart = null;

    const esc = (valor) => String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const badgeEstado = (texto) => {
        const t = String(texto ?? '');
        if (!t) return '';
        let cls = 'bg-[#E7F9EF] text-[#16A34A] border-[#BBF7D0]';
        if (/Riesgo|Advertencia|Pendiente/.test(t)) cls = 'bg-[#FFF4E5] text-[#D97706] border-[#FED7AA]';
        if (/Crít/i.test(t)) cls = 'bg-[#FDEDEC] text-[#DC2626] border-[#FECACA]';
        if (/Informativa/.test(t)) cls = 'bg-indigo-50 text-indigo-700 border-indigo-200';
        return `<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold border ${cls}">${esc(t)}</span>`;
    };

    function alternarCampos() {
        const valor = tipo.value;
        campoMes.classList.toggle('hidden', valor === 'trimestral');
        campoTrimestre.classList.toggle('hidden', valor !== 'trimestral');
        campoTipoIndicador.classList.toggle('hidden', valor === 'alertas');
        campoSeveridad.classList.toggle('hidden', valor !== 'alertas');
        campoHistorico.classList.toggle('hidden', valor !== 'historico');
    }

    function cargarVistaPrevia() {
        const params = new URLSearchParams({
            tipo: tipo.value,
            ano: document.getElementById('ano').value,
            mes: document.getElementById('mes').value,
            trimestre: document.getElementById('trimestre').value,
            mes_desde: document.getElementById('mes_desde').value,
            mes_hasta: document.getElementById('mes_hasta').value,
            establecimiento_id: document.getElementById('establecimiento_id').value,
            tipo_indicador: document.getElementById('tipo_indicador').value,
            severidad: document.getElementById('severidad').value,
        });

        fetch("{{ route('reportes.preview') }}?" + params.toString(), {
            headers: { 'Accept': 'application/json' },
        })
            .then((r) => r.json())
            .then(renderizarVistaPrevia)
            .catch(() => {});
    }

    function renderizarVistaPrevia(data) {
        document.getElementById('preview-titulo').textContent = data.titulo ?? '';
        document.getElementById('preview-subtitulo').textContent = data.subtitulo ?? '';

        // KPIs de la hoja Resumen
        document.getElementById('preview-resumen').innerHTML = data.resumen.map(([label, valor]) => `
            <div class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#64748B]">${esc(label)}</span>
                <span class="mt-0.5 block text-lg font-extrabold text-brand-950">${esc(valor)}</span>
            </div>
        `).join('');

        // Donut del semáforo / estados / severidad
        document.getElementById('preview-donut-titulo').textContent = data.grafico_titulo ?? 'Distribución';
        if (donutChart) donutChart.destroy();

        const totalItems = Object.values(data.grafico).reduce((a, b) => a + b, 0);
        const totalLabel = data.tipo === 'alertas' ? 'Alertas' : 'Indicadores';

        donutChart = new ApexCharts(document.getElementById('preview-donut'), {
            chart: { type: 'donut', height: 260, fontFamily: 'inherit' },
            series: Object.values(data.grafico),
            labels: Object.keys(data.grafico),
            colors: ['#16A34A', '#F97316', '#E11D2E'],
            legend: { position: 'bottom' },
            dataLabels: {
                enabled: true,
                formatter: (val) => val.toFixed(0) + '%',
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: totalLabel,
                                formatter: () => totalItems,
                            },
                        },
                    },
                },
            },
        });
        donutChart.render();

        // Gráfico secundario: barras (mensual) o trayectoria (trimestral)
        const secundario = document.getElementById('preview-grafico-secundario');
        if (grafico2Chart) { grafico2Chart.destroy(); grafico2Chart = null; }

        if (data.barras && data.barras.labels.length > 0) {
            secundario.classList.remove('hidden');
            document.getElementById('preview-grafico2-titulo').textContent = data.barras.titulo ?? '';
            grafico2Chart = new ApexCharts(document.getElementById('preview-grafico2'), {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [{ name: 'Cumplimiento (%)', data: data.barras.valores }],
                plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 4 } },
                dataLabels: { enabled: false },
                xaxis: { categories: data.barras.labels, labels: { rotate: -45, style: { colors: '#64748B', fontSize: '10px', fontWeight: 600 } } },
                yaxis: { max: 120, labels: { formatter: (v) => v.toFixed(0) + '%' } },
                colors: ['#2f6fed'],
                legend: { show: false },
            });
            grafico2Chart.render();
        } else if (data.trayectoria) {
            secundario.classList.remove('hidden');
            document.getElementById('preview-grafico2-titulo').textContent = 'Trayectoria anual (% de la meta)';
            grafico2Chart = new ApexCharts(document.getElementById('preview-grafico2'), {
                series: [
                    { name: 'Avance Real', type: 'area', data: data.trayectoria.series_real },
                    { name: 'Regresión Lineal', type: 'line', data: data.trayectoria.series_regresion },
                    { name: 'Media Móvil (SMA-3)', type: 'line', data: data.trayectoria.series_media_movil },
                    { name: 'Meta (100%)', type: 'line', data: data.trayectoria.series_target },
                ],
                chart: { height: 260, type: 'line', toolbar: { show: false }, fontFamily: 'inherit' },
                colors: ['#2563EB', '#F97316', '#16A34A', '#94A3B8'],
                stroke: { width: [3, 2.5, 2.5, 2], curve: ['smooth', 'straight', 'smooth', 'straight'], dashArray: [0, 5, 3, 4] },
                markers: { size: 4 },
                xaxis: { categories: data.trayectoria.categories },
                yaxis: { labels: { formatter: (v) => (v !== null && v !== undefined ? v.toFixed(0) + '%' : '') } },
                legend: { position: 'top' },
            });
            grafico2Chart.render();
        } else {
            secundario.classList.add('hidden');
        }

        // Tabla de la hoja Detalle
        document.getElementById('preview-thead').innerHTML = '<tr>' + data.encabezados.map((h) => `<th class="px-3 py-2.5 whitespace-nowrap">${esc(h)}</th>`).join('') + '</tr>';

        const tbody = document.getElementById('preview-tbody');
        if (data.filas.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${data.encabezados.length}" class="px-4 py-8 text-center text-sm text-[#94A3B8]">Sin datos para los filtros seleccionados.</td></tr>`;
        } else {
            tbody.innerHTML = data.filas.map((fila) => '<tr class="hover:bg-[#F8FAFC] transition-colors">' + fila.map((celda, i) => {
                const contenido = i === data.estado_indice ? badgeEstado(celda) : esc(celda);
                return `<td class="px-3 py-2.5 text-[#334155] whitespace-nowrap">${contenido}</td>`;
            }).join('') + '</tr>').join('');
        }
    }

    tipo.addEventListener('change', () => { alternarCampos(); cargarVistaPrevia(); });
    formFiltros.querySelectorAll('select').forEach((sel) => {
        if (sel.id !== 'tipo') sel.addEventListener('change', cargarVistaPrevia);
    });

    alternarCampos();
    cargarVistaPrevia();
});
</script>
@endpush
