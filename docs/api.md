# API

La Plataforma CAD es principalmente una aplicación web Blade. Su API es deliberadamente mínima: hoy expone únicamente la identidad del usuario autenticado mediante **Laravel Sanctum**. Los endpoints de negocio existen como rutas web (`routes/web.php`), no como API REST.

> Si en el futuro se agregan endpoints de negocio, este documento debe crecer con ellos y con sus pruebas de contrato.

## Base y formato

- **Prefijo:** `/api`
- **Definición:** `routes/api.php`
- **Autenticación:** token Bearer de Sanctum (`Authorization: Bearer <token>`)
- **Formato:** JSON (`Accept: application/json`)
- **Rate limit:** 60 peticiones por minuto por usuario autenticado o IP (`RouteServiceProvider`)

## Autenticación

Los tokens se emiten con `Laravel\Sanctum\HasApiTokens` (ya incluido en `App\Models\User`). **No existe un endpoint de login que emita tokens**; se generan explícitamente desde tinker o código interno:

```bash
php artisan tinker --execute="echo App\Models\User::where('email', 'admin@example.test')->first()->createToken('integracion')->plainTextToken;"
```

Consideraciones:

- El middleware `auth:sanctum` valida el token.
- El middleware `cuenta.activa` (`VerificarCuentaActiva`) rechaza la petición si `users.estatus != 1`.
- La autenticación web por sesión (Breeze) es independiente de la API.
- Las rutas de framework `/sanctum/csrf-cookie` existen para flujos SPA con estado, pero la interfaz actual no las usa.

## Endpoints

### `GET /api/user`

Devuelve el usuario dueño del token.

**Middlewares:** `auth:sanctum`, `cuenta.activa`

**Respuesta `200`:**

```json
{
  "id": 1,
  "email": "admin@example.test",
  "tipo": 1,
  "estatus": 1,
  "email_verified_at": null,
  "created_at": "2026-12-19T00:00:00.000000Z",
  "updated_at": "2026-12-19T00:00:00.000000Z"
}
```

`password` y `remember_token` están ocultos por `$hidden` en el modelo. `tipo` usa el catálogo `1 = Docente`, `2 = Administrativo`, `3 = Otro` (ver `docs/diccionario-datos.md`).

**Errores:**

| Código | Cuerpo | Causa |
|---|---|---|
| `401` | `{"message": "Unauthenticated."}` | Token ausente, inválido o revocado. |
| `403` | `{"message": "La cuenta está inactiva."}` | El usuario tiene `estatus != 1`. |
| `429` | Cabeceras de throttling | Se superó el límite de 60 peticiones/minuto. |

**Ejemplo:**

```bash
curl -H "Accept: application/json" \
     -H "Authorization: Bearer $TOKEN" \
     http://localhost:8093/api/user
```

## Cómo extender la API

1. Registrar la ruta en `routes/api.php` dentro de `Route::middleware(['auth:sanctum', 'cuenta.activa'])`.
2. Crear el controlador en `app/Http/Controllers/Api/`.
3. Añadir pruebas en `tests/Feature/Auth/` o en una carpeta temática (`tests/Feature/Api/`).
4. Documentar aquí el endpoint, sus errores y su contrato.
5. Tener en cuenta que las rutas `api/*` quedan fuera de la cobertura de `DocumentacionTest` y de `InvariantesRutasTest`; su contrato se protege con pruebas propias.

## Pruebas relacionadas

- `tests/Feature/Auth/AuthenticationTest.php`: token válido y rechazo sin autenticación.
- `tests/Feature/Auth/CuentaInactivaTest.php`: bloqueo de token al desactivar la cuenta y recuperación al reactivarla.
