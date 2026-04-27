<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\FotoFachada;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;
use MatanYadaev\EloquentSpatial\Objects\Point;

class Cliente extends Model
{
    use HasSpatial;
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
        'distrito',
        'telefonos',
        'coordenadas',
        'fotoCliente',
        'codigoCliente',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tipoCliente' => 'string', // Enum: Minorista, Mayorista, Independiente
        'coordenadas' => 'array', // ✅ Castear coordenadas como array
    ];

    // Campos espaciales manejados vía casts y HasSpatial

    /**
     * Mutator: acepta JSON {latitud, longitud} y guarda POINT en MySQL o JSON en sqlite.
     */
    public function setCoordenadasAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['coordenadas'] = null;
            return;
        }

        // Permitir array/objeto con llaves latitud/longitud
        $lat = null;
        $lng = null;
        if (is_array($value)) {
            $lat = $value['latitud'] ?? $value['latitude'] ?? null;
            $lng = $value['longitud'] ?? $value['longitude'] ?? null;
        } elseif (is_object($value)) {
            $lat = $value->latitud ?? $value->latitude ?? null;
            $lng = $value->longitud ?? $value->longitude ?? null;
        }

        if ($lat === null || $lng === null) {
            // no set si formato inválido
            $this->attributes['coordenadas'] = null;
            return;
        }

        // Normalizar a float
        $lat = (float) $lat;
        $lng = (float) $lng;

        // Detectar driver para decidir almacenamiento
        $driver = config('database.default');
        $driverName = $driver ? config("database.connections.$driver.driver") : null;

        if (in_array($driverName, ['mysql', 'mariadb'], true)) {
            $this->attributes['coordenadas'] = new Point($lat, $lng);
        } else {
            // sqlite: almacenar JSON como texto
            $this->attributes['coordenadas'] = json_encode(['latitud' => $lat, 'longitud' => $lng]);
        }
    }

    /**
     * Accessor: devuelve JSON {latitud, longitud} para serialización consistente.
     */
    public function getCoordenadasAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        // Si SpatialTrait entregó Point, transformar a JSON esperado
        if ($value instanceof Point) {
            return [
                'latitud' => (float) $value->latitude,
                'longitud' => (float) $value->longitude,
            ];
        }

        // Si viene como texto (sqlite), intentar decodificar
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded) && isset($decoded['latitud']) && isset($decoded['longitud'])) {
                return [
                    'latitud' => (float) $decoded['latitud'],
                    'longitud' => (float) $decoded['longitud'],
                ];
            }
        }

        // Fallback: no convertible
        return null;
    }

    /**
     * Mutator: generar automáticamente codigoCliente basado en idCliente
     */
    public function setCodigoClienteAttribute($value): void
    {
        // Si no se proporciona valor, generar basado en idCliente
        if (empty($value) && $this->idCliente) {
            $this->attributes['codigoCliente'] = 'clientBdp' . str_pad($this->idCliente, 4, '0', STR_PAD_LEFT);
        } else {
            $this->attributes['codigoCliente'] = $value;
        }
    }

    /**
     * Accessor: devolver codigoCliente, generando si es necesario
     */
    public function getCodigoClienteAttribute($value)
    {
        // Si el valor está vacío, generar basado en idCliente
        if (empty($value) && $this->idCliente) {
            return 'clientBdp' . str_pad($this->idCliente, 4, '0', STR_PAD_LEFT);
        }
        return $value;
    }

    public function telefonos(): HasMany
    {
        return $this->hasMany(Telefono::class, 'idCliente', 'idCliente');
    }

    public function fotosFachada(): HasMany
    {
        return $this->hasMany(FotoFachada::class, 'idCliente', 'idCliente');
    }
}