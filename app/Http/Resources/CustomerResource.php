<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transformación de Cliente a JSON
     * Incluye todos los campos incluyendo distrito
     * @version 1.1
     */
    public function toArray($request): array
    {
        // Lógica defensiva para Fotos de Fachada
        // Solo se incluyen si la relación está cargada (en show(), no en index())
        // Esto evita enviar datos innecesarios en listados y resuelve el error de Binder Transaction Size
        $fotosFachadaData = $this->when($this->relationLoaded('fotosFachada'), function () {
            return $this->fotosFachada->map(function ($foto) {
                return [
                    'idFotoFachada' => $foto->idFotoFachada,
                    'foto' => url('storage/img/fotosFachada/' . $foto->foto),
                ];
            });
        });

        return [
            'idCliente' => $this->idCliente,
            'codigoCliente' => $this->codigoCliente,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'tipoCliente' => $this->tipoCliente,
            'dni' => $this->dni,
            'ruc' => $this->ruc ?? null,
            'razonSocial' => $this->razon_social ?? null, // Asegúrate que este campo coincida con tu DB (snake_case)
            'direccion' => $this->direccion,
            'distrito' => $this->distrito ?? null,
            
            // Forzar URL de texto para perfil
            'fotoCliente' => $this->fotoCliente 
                ? url('storage/img/fotosCliente/' . $this->fotoCliente) 
                : null,

            // Coordenadas seguras
            'coordenadas' => $this->coordenadas ?? null,

            // Relación de Teléfonos
            'telefonos' => $this->whenLoaded('telefonos', function () {
                return $this->telefonos->map(function ($tel) {
                    return [
                        'idTelefono' => $tel->idTelefono,
                        'number' => $tel->number, // o 'numero' según tu DB
                        'description' => $tel->description
                    ];
                });
            }),

            // Las fotos de fachada solo se incluyen si la relación está cargada
            'fotosFachada' => $fotosFachadaData,
        ];
    }
}