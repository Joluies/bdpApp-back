<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FotoFachada extends Model
{
    protected $table = 'foto_fachada';
    protected $primaryKey = 'idFotoFachada';
    public $timestamps = true;

    protected $fillable = [
        'idCliente',
        'foto',
    ];
}