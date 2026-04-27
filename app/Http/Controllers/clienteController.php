<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class clienteController extends Controller
{
    //
    public function index()
    {
        $clientes = Cliente::all();
        if ($clientes->isEmpty()) {
            $data = [
                'message' => "No se encontraron clientes",
                "clientes" => []
            ];
            return response()->json($data, 400);
        }

        $data = [
            "message" => "Clientes encontrados",
            "clientes" => $clientes
        ];
        return response()->json($data, 200);
    }
    public function store(Request $request)
    {
        // Validación condicional según tipoCliente
        $rules = [
            'tipoCliente' => "required|in:minorista,mayorista,independiente",
            'nombre' => "required|max:100",
            'apellidos' => "required|max:100",
            'dni' => "required|digits:8",
            'direccion' => "required",
        ];

        // Agregar validaciones específicas según el tipo de cliente
        if ($request->tipoCliente === 'mayorista') {
            $rules['ruc'] = "required|digits:11";
            $rules['razonSocial'] = "required|max:200";
        } else {
            // Para minoristas e independientes, RUC y razonSocial son opcionales
            $rules['ruc'] = "nullable|digits:11";
            $rules['razonSocial'] = "nullable|max:200";
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $data = [
                'message' => "Error en la validacion",
                "errors" => $validator->errors(),
                "status" => 400
            ];
            return response()->json($data, 400);
        }

        $newClient = Cliente::create([
            'tipoCliente' => $request->tipoCliente,
            'nombre' => $request->nombre,
            'apellidos' => $request->apellidos,
            'dni' => $request->dni,
            'ruc' => $request->ruc ?? null,
            'razon_social' => $request->razonSocial ?? null,
            'direccion' => $request->direccion,
        ]);

        if (!$newClient) {
            $data = [
                "message" => "Error al crear el cliente",
                "status" => 500
            ];

            return response()->json($data, 500);
        }

        $data = [
            "message" => "Cliente creado satisfatoriamente",
            "cliente" => $newClient,
            "status" => 200
        ];

        return response()->json($data, 200);
    }

    public function show($id)
    {
        $product = Cliente::find($id);

        if (!$product) {
            return response()->json(['message' => 'Cliente no encontrado'], 404);
        }

        return response()->json($product, 200);
    }

    public function update(Request $request, $id)
    {
        $cliente = Cliente::findOrFail($id);

        $request->validate([
            'tipoCliente' => 'sometimes|required|in:Minorista,Mayorista,Independiente',
            'nombre' => 'sometimes|required|string|max:100',
            'apellidos' => 'sometimes|required|string|max:100',
            'dni' => 'nullable|string|size:8|unique:cliente,dni,' . $id . ',idCliente',
            'ruc' => 'nullable|string|size:11|unique:cliente,ruc,' . $id . ',idCliente',
            'razonSocial' => 'nullable|string|max:200',
            'direccion' => 'nullable|string',
        ]);

        $cliente->update($request->all());

        return response()->json($cliente);
    }

    public function destroy($id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json([
                'message' => 'Cliente no encontrado'
            ], 404);
        }

        $cliente->delete();

        return response()->json([
            'message' => 'Cliente eliminado correctamente'
        ], 200);
    }
}
