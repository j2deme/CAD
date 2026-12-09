<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroCapacitacionesExt extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_VALIDADO = 'validado';
    public const ESTADO_RECHAZADO = 'rechazado';

    protected $table = 'capacitaciones_externas';

    protected $fillable = [
        'user_id',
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
     * Cuenta que capturó la capacitación. Puede ser nula en registros
     * históricos que solo conservan el correo.
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * Capacitaciones que pueden verificarse y generar constancia.
     */
    public function scopeValidadas($query)
    {
        return $query->where('estado', self::ESTADO_VALIDADO);
    }
}
