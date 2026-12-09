<?php

use App\Http\Controllers\Catalogo\AutorController;
use App\Http\Controllers\Catalogo\CatalogoController;
use App\Http\Controllers\Catalogo\CategoriaLibroController;
use App\Http\Controllers\Catalogo\ColeccionLibroController;
use App\Http\Controllers\Catalogo\EjemplarController;
use App\Http\Controllers\Catalogo\LibroController;
use App\Http\Controllers\Circulacion\InspeccionController;
use App\Http\Controllers\Circulacion\LecturaController;
use App\Http\Controllers\Circulacion\MiLecturaController;
use App\Http\Controllers\Circulacion\SolicitudLecturaController;
use App\Http\Controllers\Donaciones\DonacionController;
use App\Http\Controllers\Donaciones\DonanteController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\Lectores\MiEstadoController;
use App\Http\Controllers\Lectores\EstadoLectorController;
use App\Http\Controllers\Reportes\HistorialController;
use App\Http\Controllers\Reportes\ReporteController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\Sanciones\IncidenciaController;
use App\Http\Controllers\Sanciones\ReglaSancionController;
use App\Http\Controllers\Sanciones\SancionController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/inicio', [InicioController::class, 'mostrar'])
    ->middleware(['auth', 'verified'])
    ->name('inicio');

Route::middleware('auth')->group(function () {
    Route::get('/perfil', [PerfilController::class, 'editar'])->name('perfil.editar');
    Route::patch('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::patch('/perfil/foto', [PerfilController::class, 'actualizarFoto'])->name('perfil.foto');
    Route::delete('/perfil/foto', [PerfilController::class, 'eliminarFoto'])->name('perfil.foto.eliminar');
    Route::delete('/perfil', [PerfilController::class, 'eliminar'])->name('perfil.eliminar');
});

Route::middleware(['auth'])->group(function () {
    // Usuarios
    Route::get('usuarios', [UsuarioController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.listar');
    Route::get('usuarios/crear', [UsuarioController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.crear');
    Route::post('usuarios', [UsuarioController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.guardar');
    Route::get('usuarios/{usuario}/editar', [UsuarioController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.editar');
    Route::put('usuarios/{usuario}', [UsuarioController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.actualizar');
    Route::delete('usuarios/{usuario}', [UsuarioController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.eliminar');

    // Autores
    Route::get('autores', [AutorController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.listar');
    Route::get('autores/crear', [AutorController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.crear');
    Route::post('autores', [AutorController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.guardar');
    Route::get('autores/{autor}', [AutorController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.mostrar');
    Route::get('autores/{autor}/editar', [AutorController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.editar');
    Route::put('autores/{autor}', [AutorController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.actualizar');
    Route::delete('autores/{autor}', [AutorController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('autores.eliminar');

    // Libros
    Route::get('libros', [LibroController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.listar');
    Route::get('libros/crear', [LibroController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.crear');
    Route::post('libros', [LibroController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.guardar');
    Route::get('libros/{libro}', [LibroController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.mostrar');
    Route::get('libros/{libro}/editar', [LibroController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.editar');
    Route::put('libros/{libro}', [LibroController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.actualizar');
    Route::delete('libros/{libro}', [LibroController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('libros.eliminar');

    // Catálogo y disponibilidad para el Lector (CU-04/CU-05, RN-08)
    Route::get('catalogo', [CatalogoController::class, 'listar'])
        ->middleware('verificar_permiso:consultar_catalogo')
        ->name('catalogo.listar');
    Route::get('catalogo/{libro}', [CatalogoController::class, 'mostrar'])
        ->middleware('verificar_permiso:consultar_catalogo')
        ->name('catalogo.mostrar');

    // Lecturas (lectura en sala) - permisos de un solo argumento
    Route::get('lecturas', [LecturaController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('lecturas.listar');
    Route::get('lecturas/crear', [LecturaController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('lecturas.crear');
    Route::post('lecturas', [LecturaController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('lecturas.guardar');
    Route::get('lecturas/{lectura}', [LecturaController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('lecturas.mostrar');
    Route::patch('lecturas/{lectura}/finalizar', [LecturaController::class, 'finalizar'])
        ->middleware('verificar_permiso:gestionar_devoluciones')
        ->name('lecturas.finalizar');
    Route::patch('inspecciones/{inspeccion}/corregir', [InspeccionController::class, 'corregir'])
        ->middleware('verificar_permiso:gestionar_devoluciones')
        ->name('inspecciones.corregir');

    // Solicitudes de lectura en sala (Frente 4, CU-22)
    Route::post('catalogo/{libro}/solicitar', [SolicitudLecturaController::class, 'solicitar'])
        ->middleware('verificar_permiso:leer_en_sala')
        ->name('solicitudes.solicitar');

    Route::get('solicitudes', [SolicitudLecturaController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('solicitudes.listar');
    Route::get('solicitudes/{solicitud}', [SolicitudLecturaController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('solicitudes.mostrar');
    Route::patch('solicitudes/{solicitud}/aprobar', [SolicitudLecturaController::class, 'aprobar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('solicitudes.aprobar');
    Route::patch('solicitudes/{solicitud}/rechazar', [SolicitudLecturaController::class, 'rechazar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('solicitudes.rechazar');
    Route::patch('solicitudes/{solicitud}/entregar', [SolicitudLecturaController::class, 'entregar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('solicitudes.entregar');

    // Mis solicitudes: cada lector solo ve las propias (accesible a todo lector).
    Route::get('mis-solicitudes', [SolicitudLecturaController::class, 'mias'])
        ->middleware('verificar_permiso:leer_en_sala')
        ->name('solicitudes.mias');
    Route::get('mis-solicitudes/{solicitud}', [SolicitudLecturaController::class, 'mia'])
        ->middleware('verificar_permiso:leer_en_sala')
        ->name('solicitudes.mia');

    // Mis lecturas (Frente 5C, CU-23): el Lector dueño pausa, reanuda o pide la devolución.
    Route::get('mis-lecturas', [MiLecturaController::class, 'listar'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('mis-lecturas.listar');
    Route::patch('mis-lecturas/{lectura}/pausar', [MiLecturaController::class, 'pausar'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('mis-lecturas.pausar');
    Route::patch('mis-lecturas/{lectura}/reanudar', [MiLecturaController::class, 'reanudar'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('mis-lecturas.reanudar');
    Route::patch('mis-lecturas/{lectura}/devolver', [MiLecturaController::class, 'devolver'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('mis-lecturas.devolver');

    // Estado del lector (CU-07): cada Lector ve solo su propio estado.
    Route::get('mi-estado', [MiEstadoController::class, 'mostrar'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('mi-estado');
    Route::get('lectores/{usuario}/estado', [EstadoLectorController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('lectores.estado');

    // Donaciones (CU-14) - registrar y decidir con permisos separados
    Route::get('donaciones', [DonacionController::class, 'listar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donaciones.listar');
    Route::get('donaciones/crear', [DonacionController::class, 'crear'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donaciones.crear');
    Route::post('donaciones', [DonacionController::class, 'guardar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donaciones.guardar');
    Route::get('donaciones/{donacion}', [DonacionController::class, 'mostrar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donaciones.mostrar');
    Route::patch('donaciones/{donacion}/decidir', [DonacionController::class, 'decidir'])
        ->middleware('verificar_permiso:decidir_donaciones')
        ->name('donaciones.decidir');

    // Incidencias y sanciones (RN-10, RN-11) - Director y Bibliotecario
    Route::get('incidencias', [IncidenciaController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.listar');
    Route::get('incidencias/crear', [IncidenciaController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.crear');
    Route::post('incidencias', [IncidenciaController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.guardar');
    Route::get('incidencias/{incidencia}', [IncidenciaController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.mostrar');
    Route::get('incidencias/{incidencia}/editar', [IncidenciaController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.editar');
    Route::put('incidencias/{incidencia}', [IncidenciaController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.actualizar');
    Route::patch('incidencias/{incidencia}/descartar', [IncidenciaController::class, 'descartar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidencias.descartar');

    // Reglas de sanción (RF-21) - solo Director, sin borrado
    Route::get('reglas-sancion', [ReglaSancionController::class, 'listar'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('reglas-sancion.listar');
    Route::get('reglas-sancion/crear', [ReglaSancionController::class, 'crear'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('reglas-sancion.crear');
    Route::post('reglas-sancion', [ReglaSancionController::class, 'guardar'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('reglas-sancion.guardar');
    Route::get('reglas-sancion/{regla}/editar', [ReglaSancionController::class, 'editar'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('reglas-sancion.editar');
    Route::put('reglas-sancion/{regla}', [ReglaSancionController::class, 'actualizar'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('reglas-sancion.actualizar');

    // Sanciones aplicadas (RF-20) - Director y Bibliotecario
    Route::get('sanciones', [SancionController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanciones.listar');
    Route::get('sanciones/{sancion}', [SancionController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanciones.mostrar');
    Route::post('sanciones', [SancionController::class, 'aplicar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanciones.aplicar');
    Route::patch('sanciones/{sancion}/cerrar', [SancionController::class, 'cerrar'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanciones.cerrar');

    // Reportes (CU-18) - solo Director
    Route::get('reportes', [ReporteController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_reportes')
        ->name('reportes.listar');
    Route::post('reportes/exportar', [ReporteController::class, 'exportar'])
        ->middleware('verificar_permiso:gestionar_reportes')
        ->name('reportes.exportar');

    // Historial (CU-19) - solo Director
    Route::get('historial', [HistorialController::class, 'listar'])
        ->middleware('verificar_permiso:consultar_historial')
        ->name('historial.listar');
    Route::post('historial/exportar', [HistorialController::class, 'exportar'])
        ->middleware('verificar_permiso:consultar_historial')
        ->name('historial.exportar');

    // Roles (fijos: solo edición de descripción y permisos)
    Route::get('roles', [RolController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_roles_usuarios')
        ->name('roles.listar');
    Route::get('roles/{rol}/editar', [RolController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('roles.editar');
    Route::put('roles/{rol}', [RolController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('roles.actualizar');

    // Permisos (catálogo fijo, solo lectura)
    Route::get('permisos', [PermisoController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('permisos.listar');

    // Colecciones de libros - permisos granulares
    Route::get('colecciones-libro', [ColeccionLibroController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.listar');
    Route::get('colecciones-libro/crear', [ColeccionLibroController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.crear');
    Route::post('colecciones-libro', [ColeccionLibroController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.guardar');
    Route::get('colecciones-libro/{coleccion}', [ColeccionLibroController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.mostrar');
    Route::get('colecciones-libro/{coleccion}/editar', [ColeccionLibroController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.editar');
    Route::put('colecciones-libro/{coleccion}', [ColeccionLibroController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.actualizar');
    Route::delete('colecciones-libro/{coleccion}', [ColeccionLibroController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('colecciones-libro.eliminar');

    // Donantes (inventario físico) - permisos granulares
    Route::get('donantes', [DonanteController::class, 'listar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.listar');
    Route::get('donantes/crear', [DonanteController::class, 'crear'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.crear');
    Route::post('donantes', [DonanteController::class, 'guardar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.guardar');
    Route::get('donantes/{donante}', [DonanteController::class, 'mostrar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.mostrar');
    Route::get('donantes/{donante}/editar', [DonanteController::class, 'editar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.editar');
    Route::put('donantes/{donante}', [DonanteController::class, 'actualizar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.actualizar');
    Route::delete('donantes/{donante}', [DonanteController::class, 'eliminar'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donantes.eliminar');

    // Categorías de libros - permisos granulares
    Route::get('categorias-libro', [CategoriaLibroController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.listar');
    Route::get('categorias-libro/crear', [CategoriaLibroController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.crear');
    Route::post('categorias-libro', [CategoriaLibroController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.guardar');
    Route::get('categorias-libro/{categoria}', [CategoriaLibroController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.mostrar');
    Route::get('categorias-libro/{categoria}/editar', [CategoriaLibroController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.editar');
    Route::put('categorias-libro/{categoria}', [CategoriaLibroController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.actualizar');
    Route::delete('categorias-libro/{categoria}', [CategoriaLibroController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('categorias-libro.eliminar');

    // Ejemplares - permisos granulares
    Route::get('ejemplares', [EjemplarController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.listar');
    Route::get('ejemplares/crear', [EjemplarController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.crear');
    Route::post('ejemplares', [EjemplarController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.guardar');
    Route::get('ejemplares/{ejemplar}', [EjemplarController::class, 'mostrar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.mostrar');
    Route::get('ejemplares/{ejemplar}/editar', [EjemplarController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.editar');
    Route::put('ejemplares/{ejemplar}', [EjemplarController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.actualizar');
    Route::delete('ejemplares/{ejemplar}', [EjemplarController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.eliminar');
    Route::patch('ejemplares/{ejemplar}/restriccion', [EjemplarController::class, 'actualizarRestriccion'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('ejemplares.restriccion');
});

require __DIR__.'/auth.php';
