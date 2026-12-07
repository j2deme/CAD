<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroCapacitacionesExt extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_VALIDADO = 'validado';
    public const ESTADO_RECHAZADO = 'rechazado';

    protected $table = 'registrocapacitacionesext';

    protected $fillable = [
        'correo',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'tipo_capacitacion',
        'nombre_capacitacion',
        'anio',
        'organismo',
        'horas',
        'evidencia',
        'fecha_inicio',
        'fecha_termino',
        'comentario_revision',
        'folio',
        'estado',
    ];

    /**
     * Capacitaciones que pueden verificarse y generar constancia.
     */
    public function scopeValidadas($query)
    {
        return $query->where('estado', self::ESTADO_VALIDADO);
    }
}
