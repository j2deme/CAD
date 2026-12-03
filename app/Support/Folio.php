<?php

namespace App\Support;

/**
 * Normaliza los números de registro (folios) de la institución.
 *
 * Todos los folios institucionales llevan el prefijo TNM-169-. Un valor que
 * solo contiene el prefijo no identifica ningún documento, por lo que se
 * descarta antes de consultar la base de datos.
 */
final class Folio
{
    public const PREFIJO = 'TNM-169-';

    /** Longitud mínima de la parte variable para aceptar búsquedas. */
    public const MINIMO_PARTE = 4;

    /**
     * Devuelve el folio en mayúsculas y con el prefijo institucional, o null
     * cuando el valor está vacío o solo contiene el prefijo.
     */
    public static function normalizar(?string $valor): ?string
    {
        $valor = strtoupper(trim((string) $valor));
        $valor = preg_replace('/\s+/', '', $valor) ?? '';

        if ($valor === '') {
            return null;
        }

        $parte = self::parte($valor);

        if ($parte === '') {
            return null;
        }

        return self::PREFIJO . $parte;
    }

    /**
     * Variantes con y sin prefijo para seguir localizando folios antiguos
     * que se guardaron sin él. Devuelve una lista vacía cuando el folio es
     * inválido o demasiado corto para identificar un documento.
     *
     * @return array<int, string>
     */
    public static function variantes(?string $valor): array
    {
        $normalizado = self::normalizar($valor);

        if ($normalizado === null) {
            return [];
        }

        $parte = self::parte($normalizado);

        if (strlen($parte) < self::MINIMO_PARTE) {
            return [];
        }

        return [$normalizado, $parte];
    }

    /**
     * Parte variable del folio, sin el prefijo institucional.
     */
    public static function parte(string $valor): string
    {
        $valor = strtoupper(trim($valor));

        if (str_starts_with($valor, self::PREFIJO)) {
            return substr($valor, strlen(self::PREFIJO));
        }

        return $valor;
    }
}
