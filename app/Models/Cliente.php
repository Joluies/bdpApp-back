<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\FotoFachada;

class Cliente extends Model
{
    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'cliente';

    /**
     * La clave primaria de la tabla.
     *
     * @var string
     */
    protected $primaryKey = 'idCliente';

    /**
     * Indica si la clave primaria es autoincremental.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * El tipo de dato de la clave primaria.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Indica si el modelo debe manejar automáticamente las columnas `created_at` y `updated_at`.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tipoCliente',
        'nombre',
        'apellidos',
        'dni',
        'ruc',
        'razon_social',
        'direccion',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tipoCliente' => 'string', // Enum: Minorista, Mayorista, Independiente
    ];

    public function telefonos(): HasMany
    {
        return $this->hasMany(Telefono::class, 'idCliente', 'idCliente');
    }

    public function fotosFachada(): HasMany
    {
        return $this->hasMany(FotoFachada::class, 'idCliente', 'idCliente');
    }
}