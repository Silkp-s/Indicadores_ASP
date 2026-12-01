<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\CentroMandoController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DeisController;
use App\Http\Controllers\EstablecimientoController;
use App\Http\Controllers\IaapsMetasController;
use App\Http\Controllers\ImportacionController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de autenticación
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/', function () {
        $credentials = request()->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        if (Auth::attempt($credentials, request()->boolean('remember'))) {
            request()->session()->regenerate();

            $user = Auth::user();

            if ($user->hasRole('Admin')) {
                return redirect()->intended(route('admin.dashboard'));
            }

            return redirect()->intended(route('centro-mando'));
        }

        return back()->withErrors([
            'email' => 'Las credenciales no son correctas.',
        ])->onlyInput('email');
    })->middleware('throttle:6,1')->name('login.post');

    Route::get('/password/request', function () {
        return view('auth.login'); // TODO: vista de recuperación de contraseña
    })->name('password.request');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

/*
|--------------------------------------------------------------------------
| Rutas protegidas - Usuario regular y Admin (Admin tiene acceso a todo)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Admin|Usuario'])->group(function () {
    Route::get('/centro-mando', [CentroMandoController::class, 'index'])->name('centro-mando');
    Route::get('/centro-mando/exportar/excel', [CentroMandoController::class, 'exportarExcel'])->name('centro-mando.exportar.excel');
    Route::get('/centro-mando/exportar/pdf', [CentroMandoController::class, 'exportarPdf'])->name('centro-mando.exportar.pdf');

    // Módulo 2 · IAAPS y Metas Sanitarias
    Route::get('/iaaps-metas', [IaapsMetasController::class, 'index'])->name('iaaps-metas.index');
    Route::post('/iaaps-metas', [IaapsMetasController::class, 'store'])->name('iaaps-metas.store')->middleware('role:Admin');
    Route::put('/iaaps-metas/{indicador}', [IaapsMetasController::class, 'update'])->name('iaaps-metas.update')->whereNumber('indicador')->middleware('role:Admin');
    Route::delete('/iaaps-metas/{indicador}', [IaapsMetasController::class, 'destroy'])->name('iaaps-metas.destroy')->whereNumber('indicador')->middleware('role:Admin');

    // Módulo Establecimientos de Salud (consulta; la administración vive en el panel de Admin)
    Route::get('/establecimientos', [EstablecimientoController::class, 'index'])->name('establecimientos.index');

    // Módulo de Importación REM (Metas Sanitarias 2026)
    Route::get('/importacion', [ImportacionController::class, 'index'])->name('importacion');
    // Leer planillas de hasta 35 MB es costoso: se limita por usuario para que no se pueda saturar el servidor.
    Route::post('/importacion/previsualizar', [ImportacionController::class, 'previsualizar'])->name('importacion.previsualizar')->middleware('throttle:10,1');
    Route::post('/importacion/guardar', [ImportacionController::class, 'guardar'])->name('importacion.guardar');
    Route::post('/importacion/procesar', [ImportacionController::class, 'previsualizar'])->name('importacion.procesar')->middleware('throttle:10,1');
    Route::post('/importacion/confirmar', [ImportacionController::class, 'guardar'])->name('importacion.confirmar');

    Route::get('/compromisos', function () {
        return view('en-construccion', ['titulo' => 'Compromisos']); // TODO: Módulo · Compromisos de Gestión
    })->name('compromisos.index');

    // Módulo Inteligencia DEIS (tableros SST y datasets abiertos DEIS-MINSAL)
    Route::get('/inteligencia-deis', [DeisController::class, 'index'])->name('inteligencia-deis.index');
    Route::post('/inteligencia-deis/actualizar', [DeisController::class, 'actualizar'])->name('inteligencia-deis.actualizar')->middleware('role:Admin');

    // Módulo 6 · Motor y Bandeja de Alertas
    Route::get('/alertas', [AlertaController::class, 'index'])->name('alertas.index');
    Route::post('/alertas/evaluar', [AlertaController::class, 'evaluar'])->name('alertas.evaluar')->middleware('throttle:10,1');
    Route::patch('/alertas/{alerta}', [AlertaController::class, 'update'])->name('alertas.update')->whereNumber('alerta');

    // Notificaciones de la campana del top-bar
    Route::post('/notificaciones/leer', [NotificacionController::class, 'leerTodas'])->name('notificaciones.leer');

    // Módulo 6 · Reportes exportables (PDF/Excel)
    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('/reportes/vista-previa', [ReporteController::class, 'preview'])->name('reportes.preview');
    Route::get('/reportes/exportar', [ReporteController::class, 'exportar'])->name('reportes.exportar');

    // Configuración: perfil y contraseña (todos) + parámetros del sistema (admin)
    Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuracion');
    Route::put('/configuracion/perfil', [ConfiguracionController::class, 'updatePerfil'])->name('configuracion.perfil');
    Route::put('/configuracion/password', [ConfiguracionController::class, 'updatePassword'])->name('configuracion.password');
    Route::put('/configuracion/sistema', [ConfiguracionController::class, 'updateSistema'])->name('configuracion.sistema')->middleware('role:Admin');
});

/*
|--------------------------------------------------------------------------
| Rutas protegidas - Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin_only'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');

    // Sección 1 · Usuarios
    Route::post('/users', [AdminController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'destroy'])->name('users.destroy');

    // Sección 2 · Metas Sanitarias e IAAPS
    Route::post('/indicadores', [AdminController::class, 'storeIndicador'])->name('indicadores.store');
    Route::put('/indicadores/{indicador}', [AdminController::class, 'updateIndicador'])->name('indicadores.update')->whereNumber('indicador');
    Route::delete('/indicadores/{indicador}', [AdminController::class, 'destroyIndicador'])->name('indicadores.destroy')->whereNumber('indicador');
    Route::patch('/indicadores/{indicador}/estado', [AdminController::class, 'cambiarEstadoIndicador'])->name('indicadores.estado')->whereNumber('indicador');

    // Sección 3 · Mapeo de Celdas REM
    Route::post('/rem-mappings', [AdminController::class, 'storeRemMapping'])->name('rem-mappings.store');
    Route::put('/rem-mappings/{mapping}', [AdminController::class, 'updateRemMapping'])->name('rem-mappings.update')->whereNumber('mapping');
    Route::delete('/rem-mappings/{mapping}', [AdminController::class, 'destroyRemMapping'])->name('rem-mappings.destroy')->whereNumber('mapping');
    Route::patch('/rem-mappings/{mapping}/estado', [AdminController::class, 'cambiarEstadoRemMapping'])->name('rem-mappings.estado')->whereNumber('mapping');

    // Sección 4 · Establecimientos
    Route::post('/establecimientos', [AdminController::class, 'storeEstablecimiento'])->name('establecimientos.store');
    Route::put('/establecimientos/{establecimiento}', [AdminController::class, 'updateEstablecimiento'])->name('establecimientos.update')->whereNumber('establecimiento');
    Route::delete('/establecimientos/{establecimiento}', [AdminController::class, 'destroyEstablecimiento'])->name('establecimientos.destroy')->whereNumber('establecimiento');
    Route::patch('/establecimientos/{establecimiento}/estado', [AdminController::class, 'cambiarEstadoEstablecimiento'])->name('establecimientos.estado')->whereNumber('establecimiento');

    // Sección 5 · Reglas de Alertas
    Route::put('/reglas/{regla}', [AdminController::class, 'updateRegla'])->name('reglas.update')->whereNumber('regla');
    Route::patch('/reglas/{regla}/estado', [AdminController::class, 'cambiarEstadoRegla'])->name('reglas.estado')->whereNumber('regla');
});

/*
|--------------------------------------------------------------------------
| Fallback: redirigir según rol si accede a ruta no autorizada
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/home', function () {
    $user = Auth::user();

    if ($user->hasRole('Admin')) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('centro-mando');
})->name('home');
