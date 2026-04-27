<?php

namespace App\Services;

use App\Models\ReglaBonificacion;
use App\Models\BonificacionAplicada;
use App\Models\BonificacionPrecioConfig;
use App\Models\PedidoDetalle;
use Illuminate\Support\Facades\DB;

class BonificacionService
{
    /**
     * Calcula las bonificaciones aplicables para un detalle de pedido
     */
    public function calcularBonificacion(PedidoDetalle $detallePedido)
    {
        $regla = ReglaBonificacion::where('idProducto', $detallePedido->idProducto)
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', now())
            ->where(function ($query) {
                $query->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', now());
            })
            ->orderBy('valor_minimo', 'asc')
            ->first(function ($regla) use ($detallePedido) {
                return $detallePedido->cantidad >= $regla->valor_minimo &&
                       (is_null($regla->valor_maximo) || $detallePedido->cantidad <= $regla->valor_maximo);
            });
        
        if (!$regla) {
            return null;
        }
        
        return $this->registrarBonificacion(
            $detallePedido,
            $regla,
            $detallePedido->cantidad,
            $regla->bonificacion
        );
    }
    
    /**
     * Calcula bonificaciones por descuento de precio (para pedidos especiales)
     */
    public function calcularBonificacionPorDescuento(
        PedidoDetalle $detallePedido,
        float $precioAcordado
    ) {
        $config = BonificacionPrecioConfig::where('idProducto', $detallePedido->idProducto)
            ->where('precio_acordado', $precioAcordado)
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', now())
            ->where(function ($query) {
                $query->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', now());
            })
            ->first();
        
        if (!$config) {
            return null;
        }
        
        // Verificar si la cantidad de paquetes es suficiente
        if ($detallePedido->cantidad < $config->cantidad_minima_paquetes) {
            return null;
        }
        
        return $this->registrarBonificacionPrecio(
            $detallePedido,
            $config,
            $config->monto_bonificacion,
            $config->paquetes_bonificacion,
            $precioAcordado
        );
    }
    
    /**
     * Registra una bonificación aplicada
     */
    private function registrarBonificacion(
        PedidoDetalle $detallePedido,
        ReglaBonificacion $regla,
        int $cantidadComprada,
        int $cantidadBonificada
    ) {
        return BonificacionAplicada::create([
            'idDetallePedido' => $detallePedido->id,
            'idPedido' => $detallePedido->idPedido,
            'idRegla' => $regla->idRegla,
            'idProducto' => $detallePedido->idProducto,
            'cantidad_comprada' => $cantidadComprada,
            'cantidad_bonificada' => $cantidadBonificada,
            'tipo_bonificacion' => $regla->tipo_regla,
            'aplicada' => true,
            'calculado_por' => auth()->user()->email ?? 'system',
        ]);
    }
    
    /**
     * Registra una bonificación por descuento de precio
     */
    private function registrarBonificacionPrecio(
        PedidoDetalle $detallePedido,
        BonificacionPrecioConfig $config,
        float $monto,
        int $paquetes,
        float $precioAcordado
    ) {
        return BonificacionAplicada::create([
            'idDetallePedido' => $detallePedido->id,
            'idPedido' => $detallePedido->idPedido,
            'idProducto' => $detallePedido->idProducto,
            'cantidad_comprada' => $detallePedido->cantidad,
            'cantidad_bonificada' => $paquetes,
            'tipo_bonificacion' => 'precio_descuento',
            'precio_acordado' => $precioAcordado,
            'monto_bonificacion' => $monto,
            'aplicada' => true,
            'calculado_por' => auth()->user()->email ?? 'system',
        ]);
    }
    
    /**
     * Obtiene bonificaciones por rango de cantidad
     * Útil para obtener la tabla escalonada en el frontend
     */
    public function obtenerTablaEscalonada(int $idProducto)
    {
        return ReglaBonificacion::where('idProducto', $idProducto)
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', now())
            ->where(function ($query) {
                $query->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', now());
            })
            ->orderBy('valor_minimo', 'asc')
            ->get([
                'valor_minimo',
                'valor_maximo',
                'bonificacion',
                'tipo_regla',
                'unidad'
            ]);
    }
    
    /**
     * Obtiene las bonificaciones aplicadas a un pedido
     */
    public function obtenerBonificacionesPedido(int $idPedido)
    {
        return BonificacionAplicada::where('idPedido', $idPedido)
            ->where('aplicada', true)
            ->with(['detallePedido', 'producto', 'regla'])
            ->get();
    }
    
    /**
     * Obtiene resumen de bonificaciones por vendedor
     */
    public function resumenBonificacionesPorVendedor(int $idVendedor, $fechaInicio = null, $fechaFin = null)
    {
        $query = BonificacionAplicada::whereHas('pedido', function ($q) use ($idVendedor) {
            $q->where('idVendedor', $idVendedor);
        })
        ->where('aplicada', true);
        
        if ($fechaInicio) {
            $query->whereDate('created_at', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('created_at', '<=', $fechaFin);
        }
        
        return $query->selectRaw('
            tipo_bonificacion,
            COUNT(*) as total_bonificaciones,
            SUM(cantidad_bonificada) as total_bonificado,
            SUM(monto_bonificacion) as total_monto
        ')
        ->groupBy('tipo_bonificacion')
        ->get();
    }
    
    /**
     * Valida si hay bonificaciones aplicables a un pedido
     */
    public function validarBonificacionesAplicables(int $idPedido)
    {
        $detalles = DB::table('pedido_detalles')
            ->where('idPedido', $idPedido)
            ->get();
        
        $bonificacionesAplicables = [];
        
        foreach ($detalles as $detalle) {
            $reglas = ReglaBonificacion::where('idProducto', $detalle->idProducto)
                ->where('activo', true)
                ->orderBy('valor_minimo', 'asc')
                ->get();
            
            foreach ($reglas as $regla) {
                if ($detalle->cantidad >= $regla->valor_minimo &&
                    (is_null($regla->valor_maximo) || $detalle->cantidad <= $regla->valor_maximo)) {
                    $bonificacionesAplicables[] = [
                        'idDetallePedido' => $detalle->id,
                        'idProducto' => $detalle->idProducto,
                        'cantidad_comprada' => $detalle->cantidad,
                        'bonificacion' => $regla->bonificacion,
                        'tipo' => $regla->tipo_regla,
                        'unidad' => $regla->unidad,
                    ];
                    break; // Solo una regla aplica por detalle
                }
            }
        }
        
        return $bonificacionesAplicables;
    }
}
