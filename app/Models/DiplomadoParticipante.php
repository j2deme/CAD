<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiplomadoParticipante extends Model
{
    use HasFactory;

    protected $table = 'diplomado_participante';

    protected $fillable = [
        'diplomado_id',
        'participante_id',
        'estatus',
        'carta_compromiso',
        'numero_registro',
        'comentario_revision',
    ];

    public function diplomado()
    {
        return $this->belongsTo(Diplomado::class);
    }

    public function participante()
    {
        return $this->belongsTo(Participante::class);
    }
}
