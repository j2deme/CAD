<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Crea registros identificables para demostraciones sin modificar datos reales.
     * Ejecutar explícitamente con: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        if (!app()->environment('local')) {
            throw new \RuntimeException('DemoSeeder solo puede ejecutarse en APP_ENV=local.');
        }

        DB::transaction(function (): void {
            $ahora = now();
            $password = Hash::make('Demo-CAD-2026!');
            $departamentoId = DB::table('departamentos')
                ->where('nombre', 'Ciencias Químicas y Bioquímicas')
                ->value('id') ?? DB::table('departamentos')->orderBy('id')->value('id');
            $periodoId = DB::table('periodos')
                ->where('anio', 2026)
                ->where('trimestre', 1)
                ->value('id') ?? DB::table('periodos')->orderBy('id')->value('id');

            if (!$departamentoId || !$periodoId) {
                throw new \RuntimeException('Se requiere al menos un departamento y un periodo para preparar la demo.');
            }

            $participanteUser = User::firstOrCreate(
                ['email' => 'participante.demo@tecvalles.mx'],
                ['password' => $password, 'tipo' => 1, 'estatus' => 1]
            );
            $instructorUser = User::firstOrCreate(
                ['email' => 'instructor.demo@tecvalles.mx'],
                ['password' => $password, 'tipo' => 1, 'estatus' => 1]
            );

            $instructorRoleId = Role::firstOrCreate(['nombre' => Role::INSTRUCTOR])->id;
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $instructorUser->id, 'role_id' => $instructorRoleId],
                ['created_at' => $ahora, 'updated_at' => $ahora]
            );

            $jefeRoleId = Role::firstOrCreate(['nombre' => Role::JEFE_DEPARTAMENTO])->id;
            $jefesDemo = [];
            foreach ([
                ['jefe.basicas.demo@tecvalles.mx', 1, 'Jefe DEMO', 'Ciencias Básicas'],
                ['jefe.sistemas.demo@tecvalles.mx', 3, 'Jefe DEMO', 'Sistemas'],
            ] as [$email, $deptoId, $nombre, $apellido]) {
                $jefe = User::firstOrCreate(
                    ['email' => $email],
                    ['password' => $password, 'tipo' => 1, 'estatus' => 1]
                );
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $jefe->id, 'role_id' => $jefeRoleId],
                    ['created_at' => $ahora, 'updated_at' => $ahora]
                );

                $departamento = DB::table('departamentos')->where('id', $deptoId)->first();
                if (!$departamento || ($departamento->user_id && (int) $departamento->user_id !== (int) $jefe->id)) {
                    throw new \RuntimeException("El departamento {$deptoId} ya tiene una jefatura asignada; no se modificó.");
                }
                DB::table('departamentos')->where('id', $deptoId)->update([
                    'user_id' => $jefe->id,
                    'updated_at' => $ahora,
                ]);
                $jefesDemo[] = [$jefe, $deptoId, $nombre, $apellido];
            }

            foreach ([
                [$participanteUser, 'Participante', 'Demostración', $departamentoId],
                [$instructorUser, 'Instructor', 'Demostración', $departamentoId],
                ...array_map(fn ($jefe) => [$jefe[0], $jefe[2], $jefe[3], $jefe[1]], $jefesDemo),
            ] as [$user, $nombre, $apellido, $adscripcionId]) {
                DB::table('datos_generales')->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        'departamento_id' => $departamentoId,
                        'nombre' => $nombre,
                        'apellido_paterno' => $apellido,
                        'apellido_materno' => 'CAD',
                        'puesto' => $nombre . ' de demostración',
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );
            }

            $participanteId = DB::table('participantes')->where('user_id', $participanteUser->id)->value('id');
            if (!$participanteId) {
                $participanteId = DB::table('participantes')->insertGetId([
                    'user_id' => $participanteUser->id,
                    'plantel' => 'TecNM - DEMO',
                    'horas' => '0',
                    'puesto' => 'Participante de demostración',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            $adminParticipanteId = DB::table('participantes')->where('user_id', 1)->value('id');
            $instructorId = DB::table('instructores')->where('user_id', $instructorUser->id)->value('id');
            if (!$instructorId) {
                $instructorId = DB::table('instructores')->insertGetId([
                    'user_id' => $instructorUser->id,
                    'cvu' => 'DEMO-CAD-2026',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            // Curso activo con participantes acreditados, instructor y encuesta.
            $cursoId = DB::table('cursos')->where('nombre', 'Curso DEMO - Inducción a la Calidad')->value('id');
            if (!$cursoId) {
                $cursoId = DB::table('cursos')->insertGetId([
                    'departamento_id' => $departamentoId,
                    'nombre' => 'Curso DEMO - Inducción a la Calidad',
                    'fecha_inicio' => '2026-01-12',
                    'fecha_termino' => '2026-01-16',
                    'objetivo' => 'Registro de demostración para presentar los flujos principales del sistema.',
                    'modalidad' => 'Presencial',
                    'lugar' => 'Aula DEMO',
                    'horario' => '09:00 a 15:00',
                    'duracion' => 30,
                    'numero_registro' => 'DEMO-CURSO-2026',
                    'periodo_id' => $periodoId,
                    'tipo' => 'Curso',
                    'clase' => 'Curso',
                    'limite_participantes' => 30,
                    'estado_calificacion' => 2,
                    'estatus' => 1,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            foreach (array_unique(array_filter([$participanteId, $adminParticipanteId])) as $idParticipante) {
                DB::table('curso_participante')->updateOrInsert(
                    ['curso_id' => $cursoId, 'participante_id' => $idParticipante],
                    [
                        'acreditado' => 2,
                        'calificacion' => 95,
                        'comentarios' => 'Registro DEMO',
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );
            }
            DB::table('curso_instructor')->updateOrInsert(
                ['curso_id' => $cursoId, 'instructor_id' => $instructorId],
                ['numero_registro' => null, 'created_at' => $ahora, 'updated_at' => $ahora]
            );

            $encuestaId = DB::table('encuestas')
                ->where('curso_id', $cursoId)
                ->where('participante_id', $participanteId)
                ->value('id');
            $respuestas = [
                'curso_id' => $cursoId,
                'participante_id' => $participanteId,
                'evento_expectativas' => 5,
                'evento_objetivo' => 5,
                'instructor_dudas' => 5,
                'contenidos_material' => 4,
                'contenidos_curso' => 5,
                'condiciones_adecuadas' => 5,
                'personal_organizador' => 5,
                'instructor_habilidad' => 5,
                'instructor_exposicion' => 5,
                'instructor_aclara' => 5,
                'competencias_desarrolladas' => 5,
                'competencias_adquiridas' => 5,
                'competencias_comprension' => 5,
                'participacion' => 1,
                'comentario' => 'Respuesta de demostración.',
                'updated_at' => $ahora,
            ];
            if ($encuestaId) {
                DB::table('encuestas')->where('id', $encuestaId)->update($respuestas);
            } else {
                $respuestas['created_at'] = $ahora;
                DB::table('encuestas')->insert($respuestas);
            }

            // Diplomado con solicitudes aprobadas, módulos y calificaciones.
            $diplomadoId = DB::table('diplomados')->where('nombre', 'Diplomado DEMO - Competencias Docentes')->value('id');
            if (!$diplomadoId) {
                $diplomadoId = DB::table('diplomados')->insertGetId([
                    'nombre' => 'Diplomado DEMO - Competencias Docentes',
                    'objetivo' => 'Demostración de inscripción, módulos, evaluación y constancias.',
                    'tipo' => 'Presencial',
                    'clase' => 'Diplomado',
                    'sede' => 'TecNM - Aula DEMO',
                    'responsable' => 'Coordinación DEMO',
                    'correo_contacto' => 'admin@tecvalles.mx',
                    'inicio_oferta' => '2026-01-01',
                    'termino_oferta' => '2026-02-28',
                    'inicio_realizacion' => '2026-03-02',
                    'termino_realizacion' => '2026-03-20',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            $solicitudParticipanteId = DB::table('solicitud_docentes')
                ->where('diplomado_id', $diplomadoId)
                ->where('participante_id', $participanteId)
                ->value('id');
            if (!$solicitudParticipanteId) {
                $solicitudParticipanteId = DB::table('solicitud_docentes')->insertGetId([
                    'diplomado_id' => $diplomadoId,
                    'participante_id' => $participanteId,
                    'estatus' => 2,
                    'user_id' => $participanteUser->id,
                    'status' => 'Aprobada - DEMO',
                    'comentarios' => 'Solicitud de demostración.',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            DB::table('solicitud_docentes')->where('id', $solicitudParticipanteId)->update([
                'estatus' => 2,
                'updated_at' => $ahora,
            ]);

            $solicitudInstructorId = DB::table('solicitud_instructores')
                ->where('diplomado_id', $diplomadoId)
                ->where('instructor_id', $instructorId)
                ->value('id');
            if (!$solicitudInstructorId) {
                $solicitudInstructorId = DB::table('solicitud_instructores')->insertGetId([
                    'diplomado_id' => $diplomadoId,
                    'instructor_id' => $instructorId,
                    'estatus' => 2,
                    'user_id' => $instructorUser->id,
                    'status' => 'Aprobada - DEMO',
                    'comentarios' => 'Solicitud de demostración.',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            DB::table('solicitud_instructores')->where('id', $solicitudInstructorId)->update([
                'estatus' => 2,
                'updated_at' => $ahora,
            ]);

            $modulos = [
                [1, 'Planeación didáctica DEMO', '2026-03-02', '2026-03-06', 20],
                [2, 'Estrategias de enseñanza DEMO', '2026-03-09', '2026-03-13', 20],
                [3, 'Evaluación del aprendizaje DEMO', '2026-03-16', '2026-03-20', 20],
            ];
            foreach ($modulos as [$numero, $nombre, $inicio, $termino, $duracion]) {
                $moduloId = DB::table('modulos')
                    ->where('diplomado_id', $diplomadoId)
                    ->where('numero', $numero)
                    ->value('id');
                if (!$moduloId) {
                    $moduloId = DB::table('modulos')->insertGetId([
                        'diplomado_id' => $diplomadoId,
                        'instructor_id' => $instructorId,
                        'numero' => $numero,
                        'nombre' => $nombre,
                        'fecha_inicio' => $inicio,
                        'fecha_termino' => $termino,
                        'duracion' => $duracion,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
                DB::table('calificacion_modulos')->updateOrInsert(
                    [
                        'participante_id' => $participanteId,
                        'modulo_id' => $moduloId,
                        'diplomado_id' => $diplomadoId,
                    ],
                    ['calificacion' => 95, 'created_at' => $ahora, 'updated_at' => $ahora]
                );
            }

            // Registros externos de revisión: uno validado y otro rechazado.
            $comunExterna = [
                'correo' => 'admin@tecvalles.mx',
                'nombre' => 'Registro',
                'apellido_paterno' => 'Demostración',
                'apellido_materno' => 'CAD',
                'tipo_capacitacion' => 'mooc',
                'anio' => 2026,
                'organismo' => 'TecNM - DEMO',
                'horas' => 40,
                'evidencia' => 'evidencias/demo.pdf',
                'fecha_inicio' => '2026-02-01',
                'fecha_termino' => '2026-02-28',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
            DB::table('capacitaciones_externas')->updateOrInsert(
                ['correo' => $comunExterna['correo'], 'nombre_capacitacion' => 'Capacitación externa DEMO validada'],
                array_merge($comunExterna, [
                    'nombre_capacitacion' => 'Capacitación externa DEMO validada',
                    'comentario_revision' => 'Validación de demostración.',
                    'folio' => 'TNM-169-01-2026/901',
                    'estado' => 'validado',
                ])
            );
            DB::table('capacitaciones_externas')->updateOrInsert(
                ['correo' => $comunExterna['correo'], 'nombre_capacitacion' => 'Capacitación externa DEMO rechazada'],
                array_merge($comunExterna, [
                    'nombre_capacitacion' => 'Capacitación externa DEMO rechazada',
                    'comentario_revision' => 'Registro de rechazo para demostración.',
                    'folio' => null,
                    'estado' => 'rechazado',
                ])
            );
            DB::table('capacitaciones_externas')->updateOrInsert(
                ['correo' => $comunExterna['correo'], 'nombre_capacitacion' => 'Capacitación externa DEMO pendiente'],
                array_merge($comunExterna, [
                    'nombre_capacitacion' => 'Capacitación externa DEMO pendiente',
                    'comentario_revision' => null,
                    'folio' => null,
                    'estado' => 'pendiente',
                ])
            );

            // Dos necesidades DEMO, cada una creada por una jefatura de un
            // departamento que estaba sin jefe; no se reasigna ninguna jefatura real.
            foreach ($jefesDemo as [$jefe, $jefeDepartamentoId, $nombreJefe, $nombreDepartamento]) {
                DB::table('solicitudes_curso')->updateOrInsert(
                    ['user_id' => $jefe->id, 'nombre' => 'DNC DEMO - ' . $nombreDepartamento],
                    [
                        'departamento_id' => $jefeDepartamentoId,
                        'prioridad' => 'Alta',
                        'objetivo' => 'Fortalecer competencias docentes; registro exclusivo de demostración.',
                        'instructor_propuesto' => 'Instructor de Demostración',
                        'contacto_propuesto' => 'instructor.demo@tecvalles.mx',
                        'num_participantes' => 12,
                        'origen' => 'Necesidad de demostración para la presentación del sistema.',
                        'requerimientos' => 'Material didáctico y espacio de capacitación.',
                        'estatus' => 1,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]
                );
            }

            $this->command?->info('Datos DEMO creados/actualizados. Contraseña cuentas DEMO: Demo-CAD-2026!.');
        });
    }
}
