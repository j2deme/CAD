<?php

namespace Tests\Feature\Rutas;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guardarraíles de la línea base de rutas (fase 0).
 *
 * Estos invariantes no imponen todavía la convención final de nombres ni de
 * URIs: solo impiden que la línea base empeore mientras avanza la transición.
 */
class InvariantesRutasTest extends TestCase
{
    public function test_las_rutas_propias_siguen_la_convencion_de_nombres_y_parametros(): void
    {
        $parametrosPermitidos = [
            'anio', 'curso', 'departamento', 'diplomado', 'hash', 'id', 'inscripcion',
            'instructor', 'modulo', 'numero', 'participante', 'periodo', 'registro',
            'solicitud', 'tipo', 'token', 'usuario',
        ];

        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (str_starts_with($uri, '_ignition/') || str_starts_with($uri, 'sanctum/')) {
                continue;
            }
            if ($ruta->getName() !== null) {
                $this->assertMatchesRegularExpression(
                    '/^[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)*$/',
                    $ruta->getName(),
                    "Nombre de ruta fuera de convención: {$ruta->getName()}"
                );
            }
            foreach ($ruta->parameterNames() as $parametro) {
                $this->assertContains($parametro, $parametrosPermitidos, "Parámetro no documentado en {$uri}");
            }
        }
    }

    public function test_los_nombres_de_ruta_son_unicos(): void
    {
        $nombres = [];

        foreach (Route::getRoutes() as $route) {
            $nombre = $route->getName();

            if ($nombre === null) {
                continue;
            }

            $this->assertArrayNotHasKey(
                $nombre,
                $nombres,
                "El nombre de ruta '{$nombre}' está declarado más de una vez."
            );

            $nombres[$nombre] = $route->uri();
        }

        $this->assertNotEmpty($nombres);
    }

    public function test_no_hay_rutas_duplicadas_por_metodo_y_uri(): void
    {
        $vistas = [];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->methods() as $metodo) {
                if ($metodo === 'HEAD') {
                    continue;
                }

                $clave = $metodo.' '.$route->uri();

                $this->assertArrayNotHasKey(
                    $clave,
                    $vistas,
                    "La ruta '{$clave}' está declarada más de una vez."
                );

                $vistas[$clave] = true;
            }
        }
    }

    public function test_no_hay_uris_con_mayusculas(): void
    {
        $actuales = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if ($uri !== strtolower($uri)) {
                $actuales[] = $uri;
            }
        }

        $actuales = array_values(array_unique($actuales));
        sort($actuales);

        $this->assertSame(
            [],
            $actuales,
            'Hay URIs con mayúsculas: '.implode(', ', $actuales)
        );
    }

    public function test_las_rutas_publicas_y_de_autenticacion_siguen_presentes(): void
    {
        $esperadas = [
            'home' => '/',
            'inicio' => 'inicio',
            'login' => 'login',
            'logout' => 'logout',
            'password.request' => 'forgot-password',
            'password.reset' => 'reset-password/{token}',
            'verification.notice' => 'verify-email',
            'verification.verify' => 'verify-email/{id}/{hash}',
            'verificacion.constancia' => 'verificar-constancia/{numero}',
            'verificacion.reconocimiento' => 'verificar-reconocimiento/{numero}',
            'verificacion.diploma' => 'verificar-diploma/{numero}',
            'verificacion.general' => 'verificar/{numero}',
        ];

        foreach ($esperadas as $nombre => $uri) {
            $this->assertTrue(
                Route::has($nombre),
                "Falta la ruta pública o de autenticación '{$nombre}'."
            );

            $this->assertSame(
                $uri,
                Route::getRoutes()->getByName($nombre)->uri(),
                "La URI de la ruta '{$nombre}' cambió."
            );
        }
    }

    public function test_las_rutas_de_autenticacion_perfil_y_verificacion_conservan_metodo_uri(): void
    {
        $esperadas = [
            'login' => ['GET', 'login'],
            'logout' => ['POST', 'logout'],
            'password.request' => ['GET', 'forgot-password'],
            'password.email' => ['POST', 'forgot-password'],
            'password.reset' => ['GET', 'reset-password/{token}'],
            'password.store' => ['POST', 'reset-password'],
            'password.confirm' => ['GET', 'confirm-password'],
            'password.update' => ['PUT', 'password'],
            'verification.notice' => ['GET', 'verify-email'],
            'verification.verify' => ['GET', 'verify-email/{id}/{hash}'],
            'verification.send' => ['POST', 'email/verification-notification'],
            'profile.edit' => ['GET', 'profile'],
            'profile.update' => ['PATCH', 'profile'],
            'profile.destroy' => ['DELETE', 'profile'],
            'verificacion.constancia' => ['GET', 'verificar-constancia/{numero}'],
            'verificacion.reconocimiento' => ['GET', 'verificar-reconocimiento/{numero}'],
            'verificacion.diploma' => ['GET', 'verificar-diploma/{numero}'],
            'verificacion.general' => ['GET', 'verificar/{numero}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta protegida o pública '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no conserva el método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; el lote 6 la congela."
            );
        }
    }

    public function test_el_menu_no_usa_la_ruta_inexistente_dashboard(): void
    {
        $contenido = file_get_contents(resource_path('views/layouts/navigation.blade.php'));
        $prohibida = 'routeIs'."('dashboard')";

        $this->assertStringNotContainsString($prohibida, $contenido);
        $this->assertFalse(Route::has('dashboard'));
    }
}
