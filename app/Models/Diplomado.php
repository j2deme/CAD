<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Diplomado extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'nombre',
        'objetivo',
        'tipo',
        'clase',
        'sede',
        'responsable',
        'correo_contacto',
        'inicio_oferta',
        'termino_oferta',
        'inicio_realizacion',
        'termino_realizacion',
    ];

    public function solicitudDocentes()
    {
        return $this->hasMany(DiplomadoParticipante::class);
    }
    public function solicitud_instructor()
    {
        return $this->hasMany(DiplomadoInstructor::class, 'diplomado_id');
    }

    public function participante()
    {
        return $this->belongsToMany(Participante::class, 'diplomado_participante', 'diplomado_id', 'participante_id');
    }

    public function instructor()
    {
        return $this->belongsToMany(Instructor::class, 'diplomado_instructor', 'diplomado_id', 'instructor_id');
    }
    public function solicitudesParticipantes()
    {
        return $this->hasMany(DiplomadoParticipante::class);
    }

    public function solicitudesInstructores()
    {
        return $this->hasMany(DiplomadoInstructor::class);
    }
    public function calificacionesModulos()
    {
        return $this->hasMany(Calificacion_modulo::class);
    }

    public function modulos()
    {
        return $this->hasMany(Modulo::class);
    }
}
