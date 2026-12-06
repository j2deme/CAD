<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DocumentacionTest extends TestCase
{
    public function test_la_documentacion_requiere_sesion(): void
    {
        $this->get(route('documentacion.index'))->assertRedirect(route('login'));
    }

    public function test_la_documentacion_esta_disponible_sin_rol_y_sin_datos_de_cuenta(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuarioConRoles([]))
            ->get(route('documentacion.index'))
            ->assertOk()
            ->assertSee('Mapa operativo de la plataforma')
            ->assertSee('BDD adicionales por contrastar')
            ->assertSee('Datos demostrativos del sistema de capacitación')
            ->assertSee('Actores, responsabilidades e intercambio')
            ->assertSee('Recorrido de navegación: participante')
            ->assertSee('Quién envía, quién recibe y dónde aparece la respuesta')
            ->assertSee('Cursos internos: oferta, inscripción y salida')
            ->assertSee('ANOMALÍA OBSERVADA: una inscripción antigua sigue apareciendo como Cursando')
            ->assertSee('DIFERENCIA DE ALCANCE: la comprobación del proceso reconoce más perfiles')
            ->assertSee('Recorrido de navegación: verificación pública')
            ->assertDontSee('AuthenticatedSessionController')
            ->assertDontSee('CursoParticipanteController')
            ->assertDontSee('features/actual/')
            ->assertDontSee('usuario@example.test')
            ->assertDontSee('NombrePrivado');
    }

    public function test_la_documentacion_esta_disponible_para_un_usuario_con_rol(): void
    {
        $this->withoutVite();
        $this->actingAs($this->usuarioConRoles([Role::INSTRUCTOR]))
            ->get(route('documentacion.index'))
            ->assertOk()
            ->assertSee('Documentación operativa');
    }

    public function test_los_escenarios_de_la_radiografia_aparecen_en_el_documento(): void
    {
        $this->withoutVite();
        $response = $this->actingAs($this->usuarioConRoles([]))->get(route('documentacion.index'));
        $response->assertOk();

        $archivos = glob(base_path('features/actual/*.feature'));
        $this->assertGreaterThanOrEqual(13, count($archivos));
        foreach ($archivos as $archivo) {
            preg_match_all('/^\s*Escenario:\s*(.+)$/mu', file_get_contents($archivo), $escenarios);
            $this->assertNotEmpty($escenarios[1], basename($archivo));
            foreach ($escenarios[1] as $titulo) {
                $response->assertSee($titulo);
            }
        }

        foreach (glob(base_path('features/*.feature')) ?: [] as $archivo) {
            $contenido = file_get_contents($archivo);
            preg_match('/^\s*(?:Feature|Característica):\s*(.+)$/m', $contenido, $feature);
            $this->assertNotEmpty($feature[1] ?? null, basename($archivo));
            $response->assertSee($feature[1]);
            preg_match_all('/^\s*(?:Scenario(?: Outline)?|Escenario):\s*(.+)$/m', $contenido, $escenariosPrevios);
            foreach ($escenariosPrevios[1] as $titulo) {
                $response->assertSee($titulo);
            }
        }
        $response->assertDontSee('Los escenarios de esta sección no están disponibles');
    }

    public function test_todas_las_rutas_web_de_negocio_quedan_asociadas_a_procesos_documentados(): void
    {
        $documentacion = config('operational-documentation');
        $procesos = array_column($documentacion['processes'], 'id');

        foreach ($documentacion['route_coverage'] as $controlador => $procesosAsignados) {
            $this->assertNotEmpty($procesosAsignados, $controlador);
            foreach ($procesosAsignados as $proceso) {
                $this->assertContains($proceso, $procesos, "Proceso inexistente: {$proceso}");
            }
        }

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, 'api/') || str_starts_with($uri, 'sanctum/') || str_starts_with($uri, '_ignition/')) {
                continue;
            }

            $action = $route->getActionName();
            if (str_starts_with($action, 'App\\Http\\Controllers\\')) {
                $controller = strstr($action, '@', true) ?: $action;
                $this->assertArrayHasKey($controller, $documentacion['route_coverage'], "Controlador sin mapear: {$controller}");
                continue;
            }

            if ($action === 'Closure') {
                $this->assertArrayHasKey($uri, $documentacion['closure_coverage'], "Flujo de página sin mapear: {$uri}");
                continue;
            }

            $this->fail("Ruta web sin asignar a un proceso: {$uri} ({$action})");
        }
    }

    public function test_los_identificadores_de_secciones_son_unicos_y_los_diagramas_estan_presentes(): void
    {
        $documentacion = config('operational-documentation');
        $identificadores = array_merge(
            array_column($documentacion['navigation'], 'id'),
            array_column($documentacion['processes'], 'id')
        );
        $this->assertCount(count(array_unique($identificadores)), $identificadores);

        foreach ($documentacion['navigation'] as $mapa) {
            $this->assertNotEmpty($mapa['diagram'], $mapa['title']);
        }
        foreach ($documentacion['processes'] as $proceso) {
            $this->assertNotEmpty($proceso['diagram'], $proceso['title']);
            foreach ($proceso['features'] as $feature) {
                $this->assertFileExists(base_path('features/actual/'.$feature));
            }
        }
    }

    private function usuarioConRoles(array $nombres): User
    {
        $user = new User(['email' => 'usuario@example.test', 'tipo' => 1, 'estatus' => 1]);
        $user->id = 1;
        $user->setRelation('roles', collect($nombres)->map(fn ($nombre) => new Role(['nombre' => $nombre])));
        $user->setRelation('datos_generales', (new \App\Models\Datos_generale())->forceFill([
            'nombre' => 'NombrePrivado',
        ]));

        return $user;
    }
}
