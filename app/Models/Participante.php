<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Participante extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plantel',
        'horas',
        'puesto',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cursos()
    {
        return $this->belongsToMany(Curso::class, 'curso_participante', 'participante_id', 'curso_id');
    }

    // Relaciones para Diplomados
    public function diplomados()
    {
        return $this->belongsToMany(Diplomado::class, 'diplomado_participante', 'participante_id', 'diplomado_id');
    }

    public function solicitudesDiplomado()
    {
        return $this->hasMany(DiplomadoParticipante::class);
    }

    public function solicitudes()
    {
        return $this->belongsToMany(Diplomado::class, 'diplomado_participante', 'participante_id', 'diplomado_id');
    }

    public function calificacionesModulos()
    {
        return $this->hasMany(CalificacionModulo::class);
    }
}
