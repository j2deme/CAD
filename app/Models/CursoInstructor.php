<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CursoInstructor extends Model
{
    use HasFactory;

    /**
     * Tabla física histórica; se conserva para no alterar el esquema.
     */
    protected $table = 'cursos_instructores';

    protected $fillable = [
        'instructor_id',
        'curso_id',
        'numero_registro'
    ];

    public $timestamps = true;

    public function curso()
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }
}
