<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo_usuario',
    ];

    /**
     * Relación muchos a muchos con permisos
     */
    public function permisos()
    {
        return $this->belongsToMany(Permiso::class, 'role_permiso');
    }

    /**
     * Relación muchos a muchos con usuarios
     */
    public function usuarios()
    {
        return $this->belongsToMany(User::class, 'user_role');
    }

    /**
     * Verificar si el rol tiene un permiso específico
     */
    public function tienePermiso(string $nombrePermiso): bool
    {
        return $this->permisos()
            ->where('permisos.nombre', $nombrePermiso)
            ->exists();
    }

    /**
     * Asignar múltiples permisos al rol
     */
    public function asignarPermisos(array $permisosIds): void
    {
        $this->permisos()->sync($permisosIds);
    }

    /**
     * Obtener todos los nombres de permisos del rol
     */
    public function obtenerNombresPermisos(): array
    {
        return $this->permisos()
            ->pluck('nombre')
            ->toArray();
    }
}
