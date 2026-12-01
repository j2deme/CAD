<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    /**
     * Nombres canónicos de los roles del sistema.
     *
     * Cualquier comparación de roles debe hacerse contra estas constantes
     * (o con Role::normalizar) para evitar fallos por mayúsculas o acentos.
     */
    public const ADMIN = 'admin';
    public const JEFE_DEPARTAMENTO = 'Jefe departamento';
    public const SUBDIRECTOR = 'Subdirector Academico';
    public const CAD = 'CAD';
    public const INSTRUCTOR = 'Instructor';

    public const NOMBRES = [
        self::ADMIN,
        self::JEFE_DEPARTAMENTO,
        self::SUBDIRECTOR,
        self::CAD,
        self::INSTRUCTOR,
    ];

    protected $fillable = ['nombre'];

    /**
     * Normaliza el nombre de un rol para comparaciones tolerantes a
     * mayúsculas/minúsculas, acentos y espacios repetidos.
     */
    public static function normalizar(?string $nombre): string
    {
        $nombre = strtr((string) $nombre, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
            'ñ' => 'n', 'Ñ' => 'N',
        ]);

        return preg_replace('/\s+/', ' ', mb_strtolower(trim($nombre)));
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_roles', 'role_id', 'user_id');
    }
}
