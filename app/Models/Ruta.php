<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruta extends Model
{
    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'ruta';

    /**
     * La clave primaria de la tabla.
     *
     * @var string
     */
    protected $primaryKey = 'idRuta';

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
     * Indica si el modelo debe manejar automáticamente las columnas created_at y updated_at.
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
        'nombre',
        'descripcion',
        'idVendedor',
        'idDespacho',
        'estado',
        'prioridad',
        'fecha_programada',
        'total_clientes',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_programada' => 'datetime',
        'estado' => 'string', // Activa, Completada, Cancelada
    ];

    /**
     * Relación: Una ruta pertenece a un vendedor (usuario).
     */
    public function vendedor()
    {
        return $this->belongsTo(User::class, 'idVendedor', 'id');
    }

    /**
     * Relación: Una ruta puede ser asignada a un usuario del área de despacho.
     */
    public function despacho()
    {
        return $this->belongsTo(User::class, 'idDespacho', 'id');
    }

    /**
     * Relación: Una ruta tiene muchos clientes (relación muchos a muchos).
     */
    public function clientes(): BelongsToMany
    {
        return $this->belongsToMany(
            Cliente::class,
            'ruta_cliente',
            'idRuta',
            'idCliente'
        )
            ->withPivot('orden', 'tiempo_estimado')
            ->withTimestamps();
    }

    /**
     * Scope: Obtener rutas activas.
     */
    public function scopeActivas($query)
    {
        return $query->where('estado', 'Activa');
    }

    /**
     * Scope: Obtener rutas por vendedor.
     */
    public function scopePorVendedor($query, $idVendedor)
    {
        return $query->where('idVendedor', $idVendedor);
    }

    /**
     * Scope: Obtener rutas por despacho.
     */
    public function scopePorDespacho($query, $idDespacho)
    {
        return $query->where('idDespacho', $idDespacho);
    }

    /**
     * Método: Agregar cliente a la ruta.
     */
    public function agregarCliente($idCliente, $orden = null, $tiempoEstimado = null)
    {
        $ultimaOrden = $this->clientes()->max('orden') ?? 0;
        $orden = $orden ?? $ultimaOrden + 1;

        $this->clientes()->attach($idCliente, [
            'orden' => $orden,
            'tiempo_estimado' => $tiempoEstimado,
        ]);

        // Actualizar total de clientes
        $this->update(['total_clientes' => $this->clientes()->count()]);
    }

    /**
     * Método: Remover cliente de la ruta.
     */
    public function removerCliente($idCliente)
    {
        $this->clientes()->detach($idCliente);
        $this->update(['total_clientes' => $this->clientes()->count()]);
    }

    /**
     * Método: Obtener clientes ordenados por orden en la ruta.
     */
    public function getClientesOrdenados()
    {
        return $this->clientes()
            ->orderBy('ruta_cliente.orden')
            ->get();
    }
}
