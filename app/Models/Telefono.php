<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Telefono extends Model
{
    protected $table = 'telefono';
    
    protected $primaryKey = 'idTelefono';

    protected $fillable = [
        'idCliente',
        'number',
        'description',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'idCliente', 'idCliente');
    }
}
