<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\clienteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RutaController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\BonificacionController;
use App\Http\Controllers\ReglaBonificacionController;
use App\Http\Controllers\BonificacionAplicadaController;
use App\Http\Controllers\BonificacionPrecioConfigController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// ======================== MANEJO DE CORS ========================
Route::options('{any}', function () {
    return response()->json([]);
})->where('any', '.*');

// ======================== AUTENTICACIÓN ========================
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::post('/validate-token', [AuthController::class, 'validateToken']);
Route::post('/change-password', [AuthController::class, 'changePassword']);
Route::get('/me', [AuthController::class, 'me']);

// ======================== PRODUCTOS ========================
Route::get('/products', [ProductController::class, 'index']);
Route::post('/products', [ProductController::class, 'store']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::put('/products/{id}', [ProductController::class, 'update']);
Route::delete('/products/{id}', [ProductController::class, 'destroy']);

// Nueva ruta para crear clientes con validación JSON completa
Route::post('/customers/create', [CustomerController::class, 'createCustomer']);

// Endpoints RESTful solicitados
Route::get('/customers/lite', [CustomerController::class, 'indexLite']);             // ✅ USAR ESTA: Sin fotos de fachada (máximo 30 clientes)
Route::get('/customers', [CustomerController::class, 'index']);                      // Listar con fotos (puede fallar si hay muchos datos)
Route::get('/customers/{id}', [CustomerController::class, 'show']);                  // Detalle completo con fotos
Route::get('/customers/{id}/photos', [CustomerController::class, 'getCustomerPhotos']); // Solo fotos de fachada
Route::match(['put','patch'], '/customers/{id}', [CustomerController::class, 'updateCustomer']);
Route::delete('/customers/{id}', [CustomerController::class, 'destroyCustomer']);
// Ruta para subir foto individual
Route::post('/customers/{id}/photo', [CustomerController::class, 'uploadFachadaPhoto']);

// Ruta para eliminar foto individual
Route::delete('/customers/{id}/photo/{filename}', [CustomerController::class, 'deleteFachadaPhoto']);

// ======================== USUARIOS ========================
Route::get('/usuarios', [UsuarioController::class, 'index']);                        // Obtener todos los usuarios
Route::post('/usuarios/create', [UsuarioController::class, 'store']);                // Crear usuario
Route::get('/usuarios/{id}', [UsuarioController::class, 'show']);                    // Obtener usuario específico
Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);                  // Actualizar usuario
Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy']);              // Eliminar usuario
Route::post('/usuarios/{id}/roles', [UsuarioController::class, 'asignarRol']);       // Asignar rol a usuario
Route::get('/usuarios/{id}/roles', [UsuarioController::class, 'obtenerRoles']);      // Obtener roles de usuario
Route::get('/usuarios/{id}/permisos', [UsuarioController::class, 'obtenerPermisos']);// Obtener permisos de usuario

// ======================== ROLES Y PERMISOS ========================
// Rutas de roles
Route::prefix('roles')->group(function () {
    Route::get('/', [RoleController::class, 'index']);                              // Obtener todos los roles
    Route::post('/', [RoleController::class, 'store']);                             // Crear rol
    Route::get('/{id}', [RoleController::class, 'show']);                           // Obtener rol específico
    Route::put('/{id}', [RoleController::class, 'update']);                         // Actualizar rol
    Route::delete('/{id}', [RoleController::class, 'destroy']);                     // Eliminar rol
});

// Rutas de permisos
Route::prefix('permisos')->group(function () {
    Route::get('/', [RoleController::class, 'obtenerPermisos']);                    // Obtener todos los permisos
    Route::post('/', [RoleController::class, 'crearPermiso']);                      // Crear permiso
});

// Rutas de asignación de roles a usuarios
Route::prefix('usuarios')->group(function () {
    Route::post('/{userId}/roles', [RoleController::class, 'asignarRolUsuario']);   // Asignar rol a usuario
    Route::get('/{userId}/roles', [RoleController::class, 'rolesUsuario']);         // Obtener roles de usuario
    Route::get('/{userId}/permisos', [RoleController::class, 'permisosUsuario']);   // Obtener permisos de usuario
});

// Ruta de inicialización (ejecutar una sola vez)
Route::post('/inicializar-datos', [RoleController::class, 'inicializarDatos']);

// ======================== RUTAS DE DESPACHO ========================
Route::prefix('rutas')->group(function () {
    Route::get('/', [RutaController::class, 'index']);                              // Obtener todas las rutas
    Route::post('/', [RutaController::class, 'store']);                             // Crear nueva ruta
    Route::get('/{idRuta}', [RutaController::class, 'show']);                       // Obtener ruta específica con clientes
    Route::put('/{idRuta}', [RutaController::class, 'update']);                     // Actualizar ruta
    Route::delete('/{idRuta}', [RutaController::class, 'destroy']);                 // Eliminar ruta
    
    // Gestión de clientes en rutas
    Route::post('/{idRuta}/clientes', [RutaController::class, 'agregarCliente']);   // Agregar cliente a ruta
    Route::delete('/{idRuta}/clientes/{idCliente}', [RutaController::class, 'removerCliente']); // Remover cliente
    
    // Optimización y agrupamiento automático
    Route::post('/agrupar-clientes', [RutaController::class, 'agruparClientes']);   // Agrupar clientes por proximidad
    Route::post('/{idRuta}/optimizar-orden', [RutaController::class, 'optimizarOrden']); // Optimizar orden de visita
});

// ======================== PEDIDOS ========================
Route::prefix('pedidos')->group(function () {
    Route::get('/', [PedidoController::class, 'index']);                            // Obtener todos los pedidos
    Route::post('/', [PedidoController::class, 'store']);                           // Crear nuevo pedido
    Route::get('/{id}', [PedidoController::class, 'show']);                         // Obtener pedido específico
    Route::put('/{id}', [PedidoController::class, 'update']);                       // Actualizar pedido
    Route::delete('/{id}', [PedidoController::class, 'destroy']);                   // Eliminar pedido
    Route::patch('/{id}/estado', [PedidoController::class, 'cambiarEstado']);       // Cambiar estado del pedido
    
    // Pedidos por vendedor y cliente
    Route::get('/vendedor/{vendedorId}', [PedidoController::class, 'pedidosPorVendedor']); // Obtener pedidos de un vendedor
    Route::get('/cliente/{clienteId}', [PedidoController::class, 'pedidosPorCliente']);    // Obtener pedidos de un cliente
});

// ======================== BONIFICACIONES ========================
Route::prefix('bonificaciones')->group(function () {
    Route::get('/', [BonificacionController::class, 'index']);                      // Obtener todas las bonificaciones
    Route::get('/activas', [BonificacionController::class, 'activas']);             // Obtener bonificaciones activas
    Route::post('/', [BonificacionController::class, 'store']);                     // Crear bonificación
    Route::get('/productos', [BonificacionController::class, 'obtenerProductos']);  // Obtener productos para selector
    Route::get('/{id}', [BonificacionController::class, 'show']);                   // Obtener bonificación específica
    Route::put('/{id}', [BonificacionController::class, 'update']);                 // Actualizar bonificación
    Route::delete('/{id}', [BonificacionController::class, 'destroy']);             // Eliminar bonificación
    Route::post('/{id}/restore', [BonificacionController::class, 'restore']);       // Restaurar bonificación eliminada
    Route::post('/validar-aplicables', [BonificacionController::class, 'validarBonificacionesAplicables']); // Validar bonificaciones aplicables
});

// ======================== REGLAS DE BONIFICACIÓN ========================
Route::prefix('reglas-bonificacion')->group(function () {
    Route::get('/', [ReglaBonificacionController::class, 'index']);                            // Obtener todas las reglas
    Route::post('/', [ReglaBonificacionController::class, 'store']);                          // Crear regla
    Route::get('/{id}', [ReglaBonificacionController::class, 'show']);                        // Obtener regla específica
    Route::put('/{id}', [ReglaBonificacionController::class, 'update']);                      // Actualizar regla
    Route::delete('/{id}', [ReglaBonificacionController::class, 'destroy']);                  // Eliminar regla
    Route::post('/{id}/restore', [ReglaBonificacionController::class, 'restore']);            // Restaurar regla eliminada
    Route::get('/tabla-escalonada/{idProducto}', [ReglaBonificacionController::class, 'obtenerTablaProducto']); // Obtener tabla escalonada
    Route::get('/resumen/productos', [ReglaBonificacionController::class, 'resumenPorProducto']); // Resumen por producto
});

// ======================== BONIFICACIONES APLICADAS ========================
Route::prefix('bonificaciones-aplicadas')->group(function () {
    Route::get('/', [BonificacionAplicadaController::class, 'index']);                         // Obtener todas las bonificaciones aplicadas
    Route::post('/', [BonificacionAplicadaController::class, 'store']);                        // Crear bonificación aplicada
    Route::get('/{id}', [BonificacionAplicadaController::class, 'show']);                      // Obtener bonificación aplicada específica
    Route::put('/{id}', [BonificacionAplicadaController::class, 'update']);                    // Actualizar bonificación aplicada
    Route::delete('/{id}', [BonificacionAplicadaController::class, 'destroy']);                // Eliminar bonificación aplicada
    Route::post('/{id}/restore', [BonificacionAplicadaController::class, 'restore']);          // Restaurar bonificación eliminada
    Route::get('/pedido/{idPedido}', [BonificacionAplicadaController::class, 'obtenerPorPedido']); // Obtener bonificaciones por pedido
    Route::get('/resumen/vendedor', [BonificacionAplicadaController::class, 'resumenPorVendedor']); // Resumen por vendedor
});

// ======================== CONFIGURACIÓN DE BONIFICACIÓN POR PRECIO ========================
Route::prefix('bonificacion-precio-config')->group(function () {
    Route::get('/', [BonificacionPrecioConfigController::class, 'index']);                     // Obtener todas las configuraciones
    Route::post('/', [BonificacionPrecioConfigController::class, 'store']);                    // Crear configuración
    Route::get('/{id}', [BonificacionPrecioConfigController::class, 'show']);                  // Obtener configuración específica
    Route::put('/{id}', [BonificacionPrecioConfigController::class, 'update']);                // Actualizar configuración
    Route::delete('/{id}', [BonificacionPrecioConfigController::class, 'destroy']);            // Eliminar configuración
    Route::post('/{id}/restore', [BonificacionPrecioConfigController::class, 'restore']);      // Restaurar configuración eliminada
    Route::get('/activas/{idProducto}', [BonificacionPrecioConfigController::class, 'obtenerActivasPorProducto']); // Configuraciones activas por producto
});

// ======================== GESTIÓN DE INVENTARIO Y STOCK ========================
Route::prefix('inventory')->group(function () {
    Route::get('/estadisticas', [InventoryController::class, 'getEstadisticas']);              // Estadísticas generales
    Route::get('/stock-bajo', [InventoryController::class, 'getStockBajo']);                   // Productos con stock bajo
    Route::post('/add', [InventoryController::class, 'addStock']);                             // Agregar stock (entrada)
    Route::get('/current', [InventoryController::class, 'getCurrentStock']);                   // Obtener stock actual de todos
    Route::get('/{product_id}', [InventoryController::class, 'getProductStock']);              // Stock de un producto
    Route::get('/movements/{product_id}', [InventoryController::class, 'getMovements']);       // Movimientos de un producto
    Route::post('/adjust', [InventoryController::class, 'adjustStock']);                       // Ajuste manual de stock
});

// ======================== VENTAS Y MOVIMIENTOS ========================
Route::prefix('sales')->group(function () {
    Route::get('/', [PedidoController::class, 'obtenerVentas']);                               // Obtener pedidos confirmados como ventas
    Route::post('/', [SalesController::class, 'recordSale']);                                  // Registrar venta
    Route::post('/return', [SalesController::class, 'processReturn']);                         // Procesar devolución
    Route::get('/summary/today', [SalesController::class, 'getTodaySummary']);                 // Resumen de ventas hoy
    Route::get('/history', [SalesController::class, 'getSalesHistory']);                       // Historial de ventas
});

// ======================== REPORTES ========================
Route::prefix('reports')->group(function () {
    Route::get('/daily-stock', [ReportController::class, 'exportDailyStock']);                 // Reporte diario de stock (Excel/CSV)
    Route::get('/stock-movements', [ReportController::class, 'exportStockMovements']);         // Reporte de movimientos
    Route::get('/daily-closing', [ReportController::class, 'getDailyClosingReport']);          // Reporte de cierre diario
    Route::post('/process-daily-closing', [ReportController::class, 'processDailyClosing']);   // Procesar cierre diario
});
