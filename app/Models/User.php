<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'apellido',
        'username',
        'password',
        'tipo_usuario',
        'activo',
        'ultimo_acceso',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
        ];
    }

    /**
     * Relación muchos a muchos con roles
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    /**
     * Obtener nombre completo del usuario
     */
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->nombre} {$this->apellido}";
    }

    /**
     * Asignar un rol al usuario
     */
    public function asignarRol(string|int $roleId): void
    {
        if (is_string($roleId)) {
            $role = Role::where('nombre', $roleId)->firstOrFail();
            $roleId = $role->id;
        }

        // Sincronizar roles (reemplazar los existentes)
        $this->roles()->sync([$roleId]);
    }

    /**
     * Asignar múltiples roles al usuario
     */
    public function asignarRoles(array $roleIds): void
    {
        $this->roles()->sync($roleIds);
    }

    /**
     * Verificar si el usuario tiene un rol específico
     */
    public function tieneRol(string|int $roleNombre): bool
    {
        if (is_int($roleNombre)) {
            return $this->roles()->where('id', $roleNombre)->exists();
        }

        return $this->roles()->where('nombre', $roleNombre)->exists();
    }

    /**
     * Verificar si el usuario tiene cualquiera de los roles especificados
     */
    public function tieneAlgunRol(array $rolesNombres): bool
    {
        return $this->roles()
            ->whereIn('nombre', $rolesNombres)
            ->exists();
    }

    /**
     * Verificar si el usuario tiene un permiso específico
     */
    public function tienePermiso(string $nombrePermiso): bool
    {
        return $this->roles()
            ->whereHas('permisos', function ($query) use ($nombrePermiso) {
                $query->where('nombre', $nombrePermiso);
            })
            ->exists();
    }

    /**
     * Obtener todos los permisos del usuario
     */
    public function obtenerPermisos(): array
    {
        return $this->roles()
            ->with('permisos')
            ->get()
            ->pluck('permisos')
            ->flatten()
            ->pluck('nombre')
            ->unique()
            ->toArray();
    }

    /**
     * Verificar si es admin
     */
    public function esAdmin(): bool
    {
        return $this->tieneRol('admin');
    }
}
