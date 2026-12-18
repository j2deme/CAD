<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SolicitudCurso extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'solicitudes_curso';

    protected $fillable = [
        'user_id',
        'departamento_id',
        'nombre',
        'prioridad',
        'objetivo',
        'instructor_propuesto',
        'contacto_propuesto',
        'num_participantes',
        'origen',
        'requerimientos'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }
}
