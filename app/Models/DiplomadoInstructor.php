<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiplomadoInstructor extends Model
{
    use HasFactory;

    protected $table = 'diplomado_instructor';

    protected $fillable = [
        'diplomado_id',
        'instructor_id',
        'estatus',
        'carta_terminacion',
        'numero_registro',
        'comentario_revision',
    ];

    public function diplomado()
    {
        return $this->belongsTo(Diplomado::class, 'diplomado_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }
}
