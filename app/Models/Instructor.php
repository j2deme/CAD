<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Instructor extends Model
{
    use HasFactory;

    protected $table = 'instructores';

    protected $fillable = [
        'user_id',
        'cvu',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function cursos()
    {
        return $this->belongsToMany(Curso::class, 'cursos_instructores', 'instructor_id', 'curso_id');
    }

    // Relaciones para Diplomados
    public function modulos()
    {
        return $this->hasMany(Modulo::class, 'instructor_id');
    }

    public function solicitudInstructores()
    {
        return $this->hasMany(solicitud_instructore::class, 'instructor_id');
    }

    public function solicitudes()
    {
        return $this->belongsToMany(Diplomado::class, 'solicitud_instructores', 'instructor_id', 'diplomado_id');
    }
}
