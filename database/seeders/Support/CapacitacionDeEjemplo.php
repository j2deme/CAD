<?php

namespace Database\Seeders\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Crea un escenario coherente y ficticio basado en los flujos habituales de
 * capacitación. Solo reutiliza títulos de cursos públicos del Excel de muestra;
 * nunca importa nombres, correos, RFC ni otros datos personales del archivo.
 */
class CapacitacionDeEjemplo
{
    public static function sembrar(string $ambiente, string $password): array
    {
        return DB::transaction(function () use ($ambiente, $password): array {
            $ahora = now();
            $departamentoNombre = 'Departamento de Ejemplo - Ciencias Básicas';
            $departamentoId = self::firstOrCreateId(
                'departamentos',
                ['nombre' => $departamentoNombre],
                ['updated_at' => $ahora, 'created_at' => $ahora]
            );

            $periodos = [];
            foreach ([2025, 2026, 2027] as $anio) {
                $periodos[$anio] = self::firstOrCreateId(
                    'periodos',
                    ['periodo' => "ENERO-MARZO {$anio}"],
                    ['anio' => $anio, 'trimestre' => 1, 'updated_at' => $ahora, 'created_at' => $ahora]
                );
            }

            $cuentas = [
                'jefatura' => [
                    'email' => "jefatura.{$ambiente}@example.test",
                    'tipo' => 2,
                    'rol' => Role::JEFE_DEPARTAMENTO,
                    'nombre' => 'Andrea',
                    'apellido' => 'Montes Ejemplo',
                    'puesto' => 'Jefatura de departamento (cuenta ficticia)',
                ],
                'instructora' => [
                    'email' => "instructora.{$ambiente}@example.test",
                    'tipo' => 1,
                    'rol' => Role::INSTRUCTOR,
                    'nombre' => 'Mariana',
                    'apellido' => 'Ríos Ejemplo',
                    'puesto' => 'Instructora (cuenta ficticia)',
                ],
                'docente_a' => [
                    'email' => "docente.a.{$ambiente}@example.test",
                    'tipo' => 1,
                    'rol' => null,
                    'nombre' => 'Gabriela',
                    'apellido' => 'Núñez Ejemplo',
                    'puesto' => 'Docente (cuenta ficticia)',
                ],
                'docente_b' => [
                    'email' => "docente.b.{$ambiente}@example.test",
                    'tipo' => 1,
                    'rol' => null,
                    'nombre' => 'Carlos',
                    'apellido' => 'Vega Ejemplo',
                    'puesto' => 'Docente (cuenta ficticia)',
                ],
                'docente_c' => [
                    'email' => "docente.c.{$ambiente}@example.test",
                    'tipo' => 1,
                    'rol' => null,
                    'nombre' => 'Lucía',
                    'apellido' => 'Soto Ejemplo',
                    'puesto' => 'Docente (cuenta ficticia)',
                ],
            ];

            $ids = ['usuarios' => [], 'participantes' => []];
            foreach ($cuentas as $clave => $datos) {
                $usuario = User::firstOrCreate(
                    ['email' => $datos['email']],
                    ['password' => Hash::make($password), 'tipo' => $datos['tipo'], 'estatus' => 1]
                );
                $ids['usuarios'][$clave] = $usuario->id;

                DB::table('datos_generales')->updateOrInsert(
                    ['user_id' => $usuario->id],
                    [
                        'departamento_id' => $departamentoId,
                        'nombre' => $datos['nombre'],
                        'apellido_paterno' => $datos['apellido'],
                        'apellido_materno' => 'Capacitación',
                        'puesto' => $datos['puesto'],
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );

                if ($datos['rol']) {
                    $rol = DB::table('roles')->where('nombre', $datos['rol'])->first();
                    if (! $rol) {
                        throw new RuntimeException("No existe el rol {$datos['rol']}; ejecuta RoleSeeder primero.");
                    }
                    DB::table('user_roles')->updateOrInsert(
                        ['user_id' => $usuario->id, 'role_id' => $rol->id],
                        ['updated_at' => $ahora, 'created_at' => $ahora]
                    );
                }

                $participanteId = DB::table('participantes')->where('user_id', $usuario->id)->value('id');
                if (! $participanteId) {
                    $participanteId = DB::table('participantes')->insertGetId([
                        'user_id' => $usuario->id,
                        'plantel' => 'TecNM - cuenta ficticia',
                        'horas' => '0',
                        'puesto' => $datos['puesto'],
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
                $ids['participantes'][$clave] = $participanteId;

                if ($clave === 'instructora') {
                    $instructorId = DB::table('instructores')->where('user_id', $usuario->id)->value('id');
                    if (! $instructorId) {
                        $instructorId = DB::table('instructores')->insertGetId([
                            'user_id' => $usuario->id,
                            'cvu' => 'EJEMPLO-CAPACITACION',
                            'created_at' => $ahora,
                            'updated_at' => $ahora,
                        ]);
                    }
                    $ids['instructor'] = $instructorId;
                }
            }

            $jefaturaId = $ids['usuarios']['jefatura'];
            $responsableActual = DB::table('departamentos')->where('id', $departamentoId)->value('user_id');
            if ($responsableActual && (int) $responsableActual !== (int) $jefaturaId) {
                throw new RuntimeException('El departamento reservado para ejemplos ya tiene otra jefatura asignada.');
            }
            DB::table('departamentos')->where('id', $departamentoId)->update([
                'user_id' => $jefaturaId,
                'updated_at' => $ahora,
            ]);

            $cursos = [
                [
                    'numero_registro' => '09-2025/901',
                    'nombre' => 'Estrategias Innovadoras para la Enseñanza de la Ingeniería en el TecNM',
                    'inicio' => '2025-01-13', 'termino' => '2025-01-17', 'periodo' => 2025,
                    'duracion' => 30, 'estado_calificacion' => 2, 'estatus' => 0,
                ],
                [
                    'numero_registro' => '09-2026/902',
                    'nombre' => 'Diseño de actividades para el pensamiento crítico en entornos mixtos',
                    'inicio' => '2026-08-17', 'termino' => '2026-08-21', 'periodo' => 2026,
                    'duracion' => 30, 'estado_calificacion' => 2, 'estatus' => 0,
                ],
            ];
            $cursoIds = [];
            foreach ($cursos as $indice => $curso) {
                $cursoId = DB::table('cursos')->where('numero_registro', $curso['numero_registro'])->value('id');
                $datosCurso = [
                    'departamento_id' => $departamentoId,
                    'nombre' => $curso['nombre'],
                    'fecha_inicio' => $curso['inicio'],
                    'fecha_termino' => $curso['termino'],
                    'objetivo' => 'Fortalecer competencias docentes mediante estrategias aplicables a la práctica académica.',
                    'modalidad' => 'Presencial',
                    'lugar' => 'Aula de capacitación (datos ficticios)',
                    'horario' => '09:00 a 15:00',
                    'duracion' => $curso['duracion'],
                    'numero_registro' => $curso['numero_registro'],
                    'periodo_id' => $periodos[$curso['periodo']],
                    'tipo' => 'Curso',
                    'es_tics' => $indice === 1,
                    'es_tutorias' => false,
                    'clase' => 'Docente',
                    'limite_participantes' => 25,
                    'estado_calificacion' => $curso['estado_calificacion'],
                    'estatus' => $curso['estatus'],
                    'updated_at' => $ahora,
                ];
                if ($cursoId) {
                    DB::table('cursos')->where('id', $cursoId)->update($datosCurso);
                } else {
                    $cursoId = DB::table('cursos')->insertGetId($datosCurso + ['created_at' => $ahora]);
                }
                $cursoIds[] = $cursoId;

                DB::table('curso_instructor')->updateOrInsert(
                    ['curso_id' => $cursoId, 'instructor_id' => $ids['instructor']],
                    ['numero_registro' => '09-'. $curso['periodo'] .'/I-90'.($indice + 1), 'created_at' => $ahora, 'updated_at' => $ahora]
                );

                $participantes = [
                    $ids['participantes']['docente_a'],
                    $ids['participantes']['docente_b'],
                    $ids['participantes']['docente_c'],
                ];
                $calificaciones = $indice === 0 ? [94, 82, 68] : [91, 87, 72];
                foreach ($participantes as $posicion => $participanteId) {
                    $calificacion = $calificaciones[$posicion];
                    DB::table('curso_participante')->updateOrInsert(
                        ['curso_id' => $cursoId, 'participante_id' => $participanteId],
                        [
                            'acreditado' => $calificacion === null ? 0 : ($calificacion >= 70 ? 2 : 1),
                            'calificacion' => $calificacion,
                            'comentarios' => 'Registro ficticio de ejemplo.',
                            'updated_at' => $ahora,
                            'created_at' => $ahora,
                        ]
                    );
                }
            }

            $cursoEncuesta = $cursoIds[1];
            DB::table('encuestas')->updateOrInsert(
                ['curso_id' => $cursoEncuesta, 'participante_id' => $ids['participantes']['docente_a']],
                [
                    'evento_expectativas' => 4, 'evento_objetivo' => 5, 'instructor_dudas' => 4,
                    'contenidos_material' => 4, 'contenidos_curso' => 5, 'condiciones_adecuadas' => 4,
                    'personal_organizador' => 5, 'instructor_habilidad' => 4, 'instructor_exposicion' => 4,
                    'instructor_aclara' => 5, 'competencias_desarrolladas' => 4, 'competencias_adquiridas' => 4,
                    'competencias_comprension' => 4, 'participacion' => 1,
                    'comentario' => 'Las actividades y los ejemplos fueron útiles para adaptar el contenido a clase. (dato ficticio)',
                    'updated_at' => $ahora, 'created_at' => $ahora,
                ]
            );

            $solicitudes = [
                [
                    'nombre' => 'Inducción a la práctica docente', 'estatus' => 0,
                    'prioridad' => 'Alta', 'origen' => 'Concentrado de capacitación',
                    'objetivo' => 'Acompañar a docentes de reciente incorporación en la planeación y conducción de clase.',
                ],
                [
                    'nombre' => 'Diseñador de peticiones para modelos de IA generativa (Prompts)', 'estatus' => 0,
                    'prioridad' => 'Media', 'origen' => 'Programas de estudio',
                    'objetivo' => 'Aplicar IA generativa con criterios de pertinencia, seguridad y evaluación académica.',
                ],
                [
                    'nombre' => $cursos[1]['nombre'], 'estatus' => 2,
                    'prioridad' => 'Media', 'origen' => 'Evaluación Docente',
                    'objetivo' => 'Atender necesidades de pensamiento crítico identificadas en la práctica docente.',
                ],
                [
                    'nombre' => 'Coaching Docente', 'estatus' => 1,
                    'prioridad' => 'Baja', 'origen' => 'Necesidades institucionales',
                    'objetivo' => 'Fortalecer acompañamiento, retroalimentación y mejora continua de la docencia.',
                ],
            ];
            foreach ($solicitudes as $solicitud) {
                DB::table('solicitudes_curso')->updateOrInsert(
                    ['user_id' => $jefaturaId, 'nombre' => $solicitud['nombre']],
                    [
                        'departamento_id' => $departamentoId,
                        'prioridad' => $solicitud['prioridad'],
                        'objetivo' => $solicitud['objetivo'],
                        'instructor_propuesto' => 'Por definir con la coordinación académica',
                        'contacto_propuesto' => 'capacitacion@example.test',
                        'num_participantes' => 12,
                        'origen' => $solicitud['origen'],
                        'origen_otro' => null,
                        'requerimientos' => 'Definir calendario, modalidad y recursos con la coordinación académica.',
                        'estatus' => $solicitud['estatus'],
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );
            }

            $capacitacionesExternas = [
                [
                    'nombre_capacitacion' => 'Protege tu Identidad Digital',
                    'tipo_capacitacion' => 'mooc', 'estado' => 'validado',
                    'folio' => 'TNM-169-09-2025/903', 'horas' => 20,
                    'fecha_inicio' => '2025-03-03', 'fecha_termino' => '2025-03-14',
                    'comentario_revision' => 'Evidencia revisada en el escenario ficticio.',
                ],
                [
                    'nombre_capacitacion' => 'Cadena de Valor de Litio',
                    'tipo_capacitacion' => 'diplomado', 'estado' => 'validado',
                    'folio' => 'TNM-169-09-2025/904', 'horas' => 40,
                    'fecha_inicio' => '2025-04-01', 'fecha_termino' => '2025-06-30',
                    'comentario_revision' => 'Diplomado externo de ejemplo validado.',
                ],
                [
                    'nombre_capacitacion' => 'Integración de tecnologías emergentes en el aula',
                    'tipo_capacitacion' => 'taller_curso', 'estado' => 'pendiente',
                    'folio' => null, 'horas' => 20,
                    'fecha_inicio' => '2027-01-18', 'fecha_termino' => '2027-01-22',
                    'comentario_revision' => null,
                ],
                [
                    'nombre_capacitacion' => 'Coaching Docente',
                    'tipo_capacitacion' => 'mooc', 'estado' => 'rechazado',
                    'folio' => null, 'horas' => 15,
                    'fecha_inicio' => '2025-08-04', 'fecha_termino' => '2025-08-08',
                    'comentario_revision' => 'La evidencia debe incluir fechas y horas cursadas.',
                ],
            ];
            foreach ($capacitacionesExternas as $capacitacion) {
                $identidad = [
                    'correo' => $cuentas['docente_a']['email'],
                    'nombre_capacitacion' => $capacitacion['nombre_capacitacion'],
                ];
                $id = DB::table('capacitaciones_externas')->where($identidad)->value('id');
                $datosExternos = $capacitacion + [
                    'user_id' => $ids['usuarios']['docente_a'],
                    'correo' => $cuentas['docente_a']['email'],
                    'nombre' => $cuentas['docente_a']['nombre'],
                    'apellido_paterno' => $cuentas['docente_a']['apellido'],
                    'apellido_materno' => 'Capacitación',
                    'anio' => (int) substr($capacitacion['fecha_inicio'], 0, 4),
                    'organismo' => 'TecNM (dato de ejemplo)',
                    'evidencia' => 'evidencias/ejemplo-capacitacion.pdf',
                    'updated_at' => $ahora,
                ];
                if ($id) {
                    DB::table('capacitaciones_externas')->where('id', $id)->update($datosExternos);
                } else {
                    DB::table('capacitaciones_externas')->insert($datosExternos + ['created_at' => $ahora]);
                }
            }

            $diplomadoId = DB::table('diplomados')
                ->where('nombre', 'Formación en Economía Social y Solidaria (ejemplo)')
                ->value('id');
            $datosDiplomado = [
                'nombre' => 'Formación en Economía Social y Solidaria (ejemplo)',
                'objetivo' => 'Aplicar principios de economía social en proyectos de formación y desarrollo.',
                'tipo' => 'Interno',
                'clase' => 'Docente',
                'sede' => 'TecNM - sede ficticia',
                'responsable' => 'Coordinación académica de ejemplo',
                'correo_contacto' => 'capacitacion@example.test',
                'inicio_oferta' => '2025-01-06',
                'termino_oferta' => '2025-02-28',
                'inicio_realizacion' => '2025-03-03',
                'termino_realizacion' => '2025-06-30',
                'updated_at' => $ahora,
            ];
            if ($diplomadoId) {
                DB::table('diplomados')->where('id', $diplomadoId)->update($datosDiplomado);
            } else {
                $diplomadoId = DB::table('diplomados')->insertGetId($datosDiplomado + ['created_at' => $ahora]);
            }

            $moduloId = DB::table('modulos')
                ->where('diplomado_id', $diplomadoId)
                ->where('numero', 1)
                ->value('id');
            $datosModulo = [
                'diplomado_id' => $diplomadoId,
                'instructor_id' => $ids['instructor'],
                'numero' => 1,
                'nombre' => 'Economía social y proyectos solidarios',
                'fecha_inicio' => '2025-03-03',
                'fecha_termino' => '2025-04-30',
                'duracion' => 40,
                'updated_at' => $ahora,
            ];
            if ($moduloId) {
                DB::table('modulos')->where('id', $moduloId)->update($datosModulo);
            } else {
                $moduloId = DB::table('modulos')->insertGetId($datosModulo + ['created_at' => $ahora]);
            }

            foreach ([
                [$ids['participantes']['docente_a'], 2, 'Solicitud ficticia aprobada.'],
                [$ids['participantes']['docente_b'], 0, null],
            ] as [$participanteId, $estatus, $comentario]) {
                DB::table('diplomado_participante')->updateOrInsert(
                    ['diplomado_id' => $diplomadoId, 'participante_id' => $participanteId],
                    ['estatus' => $estatus, 'comentario_revision' => $comentario, 'created_at' => $ahora, 'updated_at' => $ahora]
                );
            }
            DB::table('diplomado_instructor')->updateOrInsert(
                ['diplomado_id' => $diplomadoId, 'instructor_id' => $ids['instructor']],
                ['estatus' => 2, 'comentario_revision' => 'Participación ficticia aprobada.', 'created_at' => $ahora, 'updated_at' => $ahora]
            );
            DB::table('calificacion_modulos')->updateOrInsert(
                ['participante_id' => $ids['participantes']['docente_a'], 'modulo_id' => $moduloId],
                ['diplomado_id' => $diplomadoId, 'calificacion' => 91, 'created_at' => $ahora, 'updated_at' => $ahora]
            );

            return [
                'departamento_id' => $departamentoId,
                'usuarios' => $ids['usuarios'],
                'participantes' => $ids['participantes'],
                'cursos' => $cursoIds,
            ];
        });
    }

    private static function firstOrCreateId(string $tabla, array $identidad, array $valores): int
    {
        $id = DB::table($tabla)->where($identidad)->value('id');
        if ($id) {
            DB::table($tabla)->where('id', $id)->update($valores);

            return (int) $id;
        }

        return (int) DB::table($tabla)->insertGetId($identidad + $valores);
    }
}
