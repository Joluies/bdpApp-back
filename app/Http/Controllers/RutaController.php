<?php

namespace App\Http\Controllers;

use App\Models\Ruta;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RutaController extends Controller
{
    /**
     * Obtener todas las rutas con paginación.
     */
    public function index(Request $request)
    {
        $query = Ruta::with(['vendedor:id,nombre,apellido', 'despacho:id,nombre,apellido']);

        // Filtros
        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->has('idVendedor')) {
            $query->where('idVendedor', $request->idVendedor);
        }

        if ($request->has('idDespacho')) {
            $query->where('idDespacho', $request->idDespacho);
        }

        if ($request->has('prioridad')) {
            $query->where('prioridad', $request->prioridad);
        }

        // Búsqueda por nombre
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('nombre', 'like', "%$search%")
                ->orWhere('descripcion', 'like', "%$search%");
        }

        $rutas = $query->paginate($request->get('per_page', 15));

        return response()->json($rutas);
    }

    /**
     * Crear una nueva ruta.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|unique:ruta,nombre',
            'descripcion' => 'nullable|string',
            'idVendedor' => 'nullable|exists:users,id',
            'idDespacho' => 'nullable|exists:users,id',
            'estado' => 'in:Activa,Completada,Cancelada',
            'prioridad' => 'in:Baja,Media,Alta',
            'fecha_programada' => 'nullable|date',
        ]);

        $ruta = Ruta::create($validated);

        return response()->json($ruta, 201);
    }

    /**
     * Obtener una ruta específica con sus clientes.
     */
    public function show($idRuta)
    {
        $ruta = Ruta::with([
            'vendedor:id,nombre,apellido',
            'despacho:id,nombre,apellido',
            'clientes' => function ($query) {
                $query->orderBy('pivot_orden')
                    ->select('cliente.idCliente', 'cliente.nombre', 'cliente.apellidos', 
                        'cliente.direccion', 'cliente.coordenadas', 'cliente.telefono', 'cliente.tipoCliente');
            }
        ])->findOrFail($idRuta);

        return response()->json($ruta);
    }

    /**
     * Actualizar una ruta.
     */
    public function update(Request $request, $idRuta)
    {
        $ruta = Ruta::findOrFail($idRuta);

        $validated = $request->validate([
            'nombre' => 'sometimes|string|unique:ruta,nombre,' . $idRuta . ',idRuta',
            'descripcion' => 'nullable|string',
            'idVendedor' => 'nullable|exists:users,id',
            'idDespacho' => 'nullable|exists:users,id',
            'estado' => 'in:Activa,Completada,Cancelada',
            'prioridad' => 'in:Baja,Media,Alta',
            'fecha_programada' => 'nullable|date',
        ]);

        $ruta->update($validated);

        return response()->json($ruta);
    }

    /**
     * Eliminar una ruta.
     */
    public function destroy($idRuta)
    {
        $ruta = Ruta::findOrFail($idRuta);
        $ruta->delete();

        return response()->json(['message' => 'Ruta eliminada correctamente'], 200);
    }

    /**
     * Agregar cliente a una ruta.
     */
    public function agregarCliente(Request $request, $idRuta)
    {
        $ruta = Ruta::findOrFail($idRuta);

        $validated = $request->validate([
            'idCliente' => 'required|exists:cliente,idCliente',
            'orden' => 'nullable|integer|min:0',
            'tiempo_estimado' => 'nullable|integer|min:0',
        ]);

        try {
            $ruta->agregarCliente(
                $validated['idCliente'],
                $validated['orden'] ?? null,
                $validated['tiempo_estimado'] ?? null
            );

            return response()->json(['message' => 'Cliente agregado a la ruta'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Remover cliente de una ruta.
     */
    public function removerCliente($idRuta, $idCliente)
    {
        $ruta = Ruta::findOrFail($idRuta);
        $ruta->removerCliente($idCliente);

        return response()->json(['message' => 'Cliente removido de la ruta'], 200);
    }

    /**
     * Agrupar clientes por proximidad geográfica (clustering).
     * POST /api/rutas/agrupar-clientes
     * {
     *   "idVendedor": 1,
     *   "radio_km": 2,
     *   "max_clientes_ruta": 10,
     *   "crear_rutas": true
     * }
     */
    public function agruparClientes(Request $request)
    {
        $validated = $request->validate([
            'idVendedor' => 'required|exists:users,id',
            'radio_km' => 'numeric|min:0.1|max:50',
            'max_clientes_ruta' => 'integer|min:1|max:100',
            'crear_rutas' => 'boolean',
        ]);

        $idVendedor = $validated['idVendedor'];
        $radioKm = $validated['radio_km'] ?? 2;
        $maxClientesRuta = $validated['max_clientes_ruta'] ?? 10;
        $crearRutas = $validated['crear_rutas'] ?? false;

        // Obtener clientes del vendedor que tengan coordenadas
        $clientes = Cliente::where(function ($q) {
            $q->whereNotNull('coordenadas')
                ->where('coordenadas', '!=', '');
        })->get();

        if ($clientes->isEmpty()) {
            return response()->json(['error' => 'No hay clientes con coordenadas registradas'], 400);
        }

        // Algoritmo de clustering: agrupar clientes cercanos
        $clusters = $this->clusterizarClientes($clientes, $radioKm, $maxClientesRuta);

        // Opcional: crear rutas automáticamente
        $rutas = [];
        if ($crearRutas) {
            $rutas = $this->crearRutasDesdeClusteres($clusters, $idVendedor);
        }

        return response()->json([
            'total_clusters' => count($clusters),
            'clusters' => $clusters,
            'rutas_creadas' => $rutas,
        ]);
    }

    /**
     * Algoritmo para clusterizar clientes por proximidad.
     * Utiliza K-means simple o agrupamiento geográfico.
     */
    private function clusterizarClientes($clientes, $radioKm, $maxClientesRuta)
    {
        $clusters = [];
        $clientesUsados = [];

        foreach ($clientes as $cliente) {
            // Saltar si ya fue asignado a un cluster
            if (in_array($cliente->idCliente, $clientesUsados)) {
                continue;
            }

            // Obtener coordenadas del cliente
            $coordenadas = $this->obtenerCoordenadas($cliente);
            if (!$coordenadas) {
                continue;
            }

            // Crear nuevo cluster
            $nuevoCluster = [
                'centro' => $coordenadas,
                'clientes' => [$cliente],
                'idClientes' => [$cliente->idCliente],
            ];

            $clientesUsados[] = $cliente->idCliente;

            // Buscar clientes cercanos dentro del radio
            foreach ($clientes as $clienteCercano) {
                if (in_array($clienteCercano->idCliente, $clientesUsados)) {
                    continue;
                }

                if (count($nuevoCluster['clientes']) >= $maxClientesRuta) {
                    break;
                }

                $coordenadas2 = $this->obtenerCoordenadas($clienteCercano);
                if (!$coordenadas2) {
                    continue;
                }

                // Calcular distancia entre clientes
                $distancia = $this->haversineDistance(
                    $coordenadas['lat'],
                    $coordenadas['lng'],
                    $coordenadas2['lat'],
                    $coordenadas2['lng']
                );

                // Si está dentro del radio, agregarlo al cluster
                if ($distancia <= $radioKm) {
                    $nuevoCluster['clientes'][] = $clienteCercano;
                    $nuevoCluster['idClientes'][] = $clienteCercano->idCliente;
                    $clientesUsados[] = $clienteCercano->idCliente;
                }
            }

            $clusters[] = $nuevoCluster;
        }

        return $clusters;
    }

    /**
     * Crear rutas desde los clusters generados.
     */
    private function crearRutasDesdeClusteres($clusters, $idVendedor)
    {
        $rutasCreadas = [];

        foreach ($clusters as $index => $cluster) {
            // Crear ruta
            $ruta = Ruta::create([
                'nombre' => 'Ruta Automática ' . ($index + 1),
                'descripcion' => 'Ruta generada automáticamente por proximidad geográfica',
                'idVendedor' => $idVendedor,
                'estado' => 'Activa',
                'total_clientes' => count($cluster['clientes']),
            ]);

            // Agregar clientes a la ruta
            $orden = 1;
            foreach ($cluster['clientes'] as $cliente) {
                $ruta->agregarCliente($cliente->idCliente, $orden);
                $orden++;
            }

            $rutasCreadas[] = $ruta;
        }

        return $rutasCreadas;
    }

    /**
     * Obtener coordenadas en formato [lat, lng] desde Cliente.
     */
    private function obtenerCoordenadas($cliente)
    {
        $coords = $cliente->coordenadas;

        if (is_array($coords) && isset($coords['latitud'], $coords['longitud'])) {
            return [
                'lat' => (float) $coords['latitud'],
                'lng' => (float) $coords['longitud'],
            ];
        }

        if (is_object($coords) && isset($coords->latitud, $coords->longitud)) {
            return [
                'lat' => (float) $coords->latitud,
                'lng' => (float) $coords->longitud,
            ];
        }

        return null;
    }

    /**
     * Calcular distancia entre dos puntos geográficos usando fórmula Haversine.
     * Retorna distancia en kilómetros.
     */
    private function haversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadiusKm * $c;

        return $distance;
    }

    /**
     * Optimizar orden de visita en una ruta usando algoritmo nearest neighbor.
     * POST /api/rutas/{idRuta}/optimizar-orden
     */
    public function optimizarOrden($idRuta)
    {
        $ruta = Ruta::with('clientes')->findOrFail($idRuta);

        if ($ruta->clientes->isEmpty()) {
            return response()->json(['error' => 'La ruta no tiene clientes'], 400);
        }

        // Obtener primer cliente (punto de salida)
        $clientesOrdenados = $ruta->getClientesOrdenados();
        $clienteInicio = $clientesOrdenados->first();

        $orden = 1;
        $visitados = [$clienteInicio->idCliente];
        $clienteActual = $clienteInicio;

        // Algoritmo nearest neighbor
        while (count($visitados) < $ruta->clientes->count()) {
            $clienteMasCercano = null;
            $menorDistancia = PHP_FLOAT_MAX;

            $coordActual = $this->obtenerCoordenadas($clienteActual);

            foreach ($ruta->clientes as $cliente) {
                if (in_array($cliente->idCliente, $visitados)) {
                    continue;
                }

                $coordCliente = $this->obtenerCoordenadas($cliente);
                if (!$coordCliente || !$coordActual) {
                    continue;
                }

                $distancia = $this->haversineDistance(
                    $coordActual['lat'],
                    $coordActual['lng'],
                    $coordCliente['lat'],
                    $coordCliente['lng']
                );

                if ($distancia < $menorDistancia) {
                    $menorDistancia = $distancia;
                    $clienteMasCercano = $cliente;
                }
            }

            if ($clienteMasCercano) {
                $orden++;
                $visitados[] = $clienteMasCercano->idCliente;
                $clienteActual = $clienteMasCercano;

                // Actualizar orden en la tabla pivote
                $ruta->clientes()->updateExistingPivot($clienteMasCercano->idCliente, [
                    'orden' => $orden,
                ]);
            } else {
                break;
            }
        }

        return response()->json([
            'message' => 'Orden optimizado correctamente',
            'ruta' => $ruta->load('clientes'),
        ]);
    }
}
