<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'idCliente' => $this->idCliente,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'tipoCliente' => $this->tipoCliente,
            'dni' => $this->dni,
            'ruc' => $this->ruc ?? null,
            'razonSocial' => $this->razon_social ?? null,
            'direccion' => $this->direccion,
            'coordenadas' => $this->coordenadas, // accessor returns JSON {latitud,longitud} or null
            'telefonos' => TelefonoResource::collection($this->whenLoaded('telefonos')), // always array when loaded
            'fotosFachada' => FotoFachadaResource::collection($this->whenLoaded('fotosFachada')),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}