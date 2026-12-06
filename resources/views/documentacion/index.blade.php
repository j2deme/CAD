@extends('layouts.documentacion')

@section('content')
    <style>
        .docs-shell { max-width: 1440px; margin: 0 auto; padding: 2rem 1rem 4rem; }
        .docs-intro, .docs-card, .docs-menu, .docs-actor { background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.35rem; }
        .docs-intro { margin-bottom: 1.5rem; border-left: 5px solid #1b396a; }
        .docs-intro h2 { font-size: 1.6rem; font-weight: 700; color: #1b396a; margin-bottom: .75rem; }
        .docs-intro p + p { margin-top: .75rem; }
        .docs-layout { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        .docs-menu { position: sticky; top: 1rem; max-height: calc(100vh - 2rem); overflow: auto; }
        .docs-menu h2 { font-weight: 700; margin-bottom: .5rem; color: #1b396a; }
        .docs-menu h3 { font-weight: 700; font-size: .9rem; margin-top: 1rem; }
        .docs-menu a { display: block; color: #1b396a; padding: .3rem 0; text-decoration: underline; font-size: .9rem; }
        .docs-card { margin-bottom: 1.5rem; scroll-margin-top: 1rem; }
        .docs-card h2 { color: #1b396a; font-size: 1.4rem; font-weight: 700; margin-bottom: .75rem; }
        .docs-card h3 { color: #243b5a; font-weight: 700; margin: 1.2rem 0 .5rem; }
        .docs-card p { margin: .5rem 0; }
        .docs-card ul { list-style: disc; padding-left: 1.5rem; }
        .docs-card li { margin: .35rem 0; }
        .docs-diagram { overflow-x: auto; margin: 1rem 0; padding: 1rem; background: #f8fafc; border-radius: 8px; text-align: center; }
        .docs-diagram svg { max-width: 100%; height: auto; }
        .docs-observations { background: #fff7ed; border-left: 4px solid #c2410c; padding: .75rem 1rem; margin-top: 1rem; }
        .docs-observations h3 { color: #9a3412; margin-top: 0; }
        .docs-observations li { margin: .45rem 0; }
        .docs-actor-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: .75rem; margin-top: 1rem; }
        .docs-actor h3 { font-weight: 700; color: #1b396a; }
        .docs-actor p { font-size: .92rem; }
        .docs-actor strong { color: #374151; }
        .docs-card details { border-top: 1px solid #e5e7eb; padding: .75rem 0; }
        .docs-card summary { cursor: pointer; color: #1b396a; font-weight: 600; }
        .docs-card details ul { list-style: none; padding: .5rem 0 0 1rem; }
        .docs-note { color: #4b5563; font-size: .92rem; }
        .docs-key { display: flex; flex-wrap: wrap; gap: .5rem 1rem; margin: 1rem 0; color: #374151; font-size: .9rem; }
        .docs-pill { display: inline-block; border-radius: 9999px; background: #e0e7ff; padding: .2rem .65rem; font-size: .8rem; font-weight: 600; }
        @media (max-width: 767px) { .docs-layout { grid-template-columns: 1fr; } .docs-menu { position: static; max-height: none; } }
    </style>

    <div class="docs-shell">
        <section class="docs-intro" aria-labelledby="docs-intro-title">
            <h2 id="docs-intro-title">Mapa operativo de la plataforma</h2>
            <p>{{ $alcance }}</p>
            <p><strong>Propósito:</strong> hacer visible quién inicia cada proceso, qué información entrega, qué puede consultar, quién responde y qué ocurre después. Los recorridos describen el estado observado, no una recomendación ni una política aprobada.</p>
            <p class="docs-note"><strong>Cómo leerlo:</strong> “rol” es una asignación de responsabilidades; “perfil” identifica la relación de participante o instructor; la pantalla disponible y el resultado de una operación pueden aplicar condiciones distintas. Las observaciones destacadas son hechos que ameritan revisión con las partes interesadas.</p>
            <p class="docs-note">La verificación de documentos es pública. Este mapa requiere sesión y no contiene registros reales. Los diagramas y resúmenes se mantienen mediante revisión; no se actualizan automáticamente con los cambios del sistema.</p>
            <div class="docs-key" aria-label="Leyenda">
                <span><span class="docs-pill">Actor</span> quién participa</span>
                <span><span class="docs-pill">Envía</span> información o acción iniciada</span>
                <span><span class="docs-pill">Recibe</span> respuesta o resultado visible</span>
                <span><span class="docs-pill" style="background:#ffedd5">Observación</span> comportamiento que debe revisarse</span>
            </div>
        </section>

        <div class="docs-layout">
            <nav class="docs-menu" aria-label="Índice del mapa operativo">
                <h2>Mapa completo</h2>
                <a href="#actores">Actores y responsabilidades</a>
                <a href="#bdd-previos">BDD adicionales por contrastar</a>
                <h3>Rutas de navegación</h3>
                @foreach ($navegacion as $mapa)
                    <a href="#{{ $mapa['id'] }}">{{ $mapa['title'] }}</a>
                @endforeach
                <h3>Procesos operativos</h3>
                @foreach ($procesos as $proceso)
                    <a href="#{{ $proceso['id'] }}">{{ $proceso['title'] }}</a>
                @endforeach
            </nav>

            <div>
                <section class="docs-card" id="actores" aria-labelledby="actores-title">
                    <h2 id="actores-title">Actores, responsabilidades e intercambio</h2>
                    <p class="docs-note">Los roles pueden combinarse. La tabla describe actividades encontradas, no asigna responsabilidades institucionales ni define el principio de permiso mínimo.</p>
                    <div class="docs-actor-grid">
                        @foreach ($actores as $actor)
                            <article class="docs-actor">
                                <h3>{{ $actor['name'] }}</h3>
                                <p>{{ $actor['kind'] }}</p>
                                <p><strong>Envía o realiza:</strong> {{ $actor['sends'] }}</p>
                                <p><strong>Consulta o ve:</strong> {{ $actor['sees'] }}</p>
                                <p><strong>Recibe:</strong> {{ $actor['receives'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="docs-card" id="bdd-previos" aria-labelledby="bdd-previos-title">
                    <h2 id="bdd-previos-title">BDD adicionales por contrastar</h2>
                    <p class="docs-note">Estos escenarios BDD están fuera de los archivos que describen el comportamiento actual y se muestran por separado para contrastarlos con la radiografía. Su presencia no demuestra que la aplicación los cumpla ni que se ejecuten como pruebas.</p>
                    @foreach ($bddPrevios as $especificacion)
                        <details>
                            <summary>{{ $especificacion['titulo'] }} ({{ count($especificacion['escenarios']) }})</summary>
                            <ul>
                                @foreach ($especificacion['escenarios'] as $escenario)
                                    <li>{{ $escenario }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </section>

                <section class="docs-card" id="mapa-casos-uso" aria-labelledby="casos-title">
                    <h2 id="casos-title">Mapa general de actores y casos de uso</h2>
                    <p>Relación de alto nivel entre personas y capacidades operativas identificadas.</p>
                    <div class="docs-diagram" hidden>
                        <pre class="mermaid" role="img" aria-label="Mapa general de actores y casos de uso">flowchart LR
    PAR([Participante]) --> CUR[Consultar / solicitar cursos]
    PAR --> DIP[Solicitar y seguir diplomados]
    PAR --> EXT[Registrar capacitación externa]
    PAR --> ENC[Contestar encuesta]
    INS([Instructor]) --> EVC[Consultar cursos y calificar]
    INS --> EVD[Solicitar / impartir diplomado]
    JEF([Jefatura]) --> DNC[Enviar y consultar necesidad]
    JEF --> CON[Consultas generales]
    CAD([Administración / CAD]) --> ADM[Administrar cuentas y organización]
    CAD --> COOR[Coordinar cursos, DNC y diplomados]
    CAD --> VAL[Revisar capacitación externa]
    SUB([Subdirección]) --> CON
    SUB --> DIP
    PUB([Persona verificadora]) --> VER[Verificar documento público]</pre>
                    </div>
                    <div class="docs-note">Este esquema organiza actividades por actor; no constituye un inventario de permisos aprobados.</div>
                </section>

                <section class="docs-card" id="comunicacion-global" aria-labelledby="comunicacion-title">
                    <h2 id="comunicacion-title">Quién envía, quién recibe y dónde aparece la respuesta</h2>
                    <p>Se distinguen los correos de cuenta, las respuestas inmediatas a quien opera y los resultados de negocio que otra persona revisa después.</p>
                    <div class="docs-diagram" hidden>
                        <pre class="mermaid" role="img" aria-label="Canales de comunicación">flowchart LR
    A[Actor inicia acción] --> M{Respuesta del sistema}
    M -->|Cuenta| E[Correo de verificación o recuperación al titular]
    M -->|Acción| T[Mensaje en pantalla al actor actual]
    M -->|Solicitud de negocio| L[Estado visible en lista / detalle]
    L --> R[Solicitante consulta su pantalla]
    T -. "No implica aviso a otra persona" .-> T</pre>
                    </div>
                    <p class="docs-note">En los flujos de negocio revisados no se encontró un aviso automático por correo al cambiar estados de DNC, solicitudes de diplomado o capacitación externa. Eso no descarta comunicaciones fuera de la aplicación.</p>
                </section>

                <section class="docs-card" aria-labelledby="nota-permisos-title">
                    <h2 id="nota-permisos-title">Cómo se reflejan roles y condiciones</h2>
                    <p>Las pantallas muestran opciones según el rol, el tipo de módulo y, en ocasiones, el perfil. Al mismo tiempo, cada operación puede volver a comprobar condiciones propias, como una inscripción, una solicitud aceptada o un estado.</p>
                    <p class="docs-note">El mapa describe ambas capas a nivel operativo. Si el recorrido no permite confirmar quién puede ver un objeto concreto, se indica como punto de revisión en vez de asumir que el menú es una protección completa.</p>
                </section>

                <h2 class="sr-only">Rutas de navegación por actor</h2>
                @foreach ($navegacion as $mapa)
                    <section class="docs-card" id="{{ $mapa['id'] }}" aria-labelledby="titulo-{{ $mapa['id'] }}">
                        <h2 id="titulo-{{ $mapa['id'] }}">{{ $mapa['title'] }}</h2>
                        <p>{{ $mapa['description'] }}</p>
                        <div class="docs-diagram" hidden>
                            <pre class="mermaid" role="img" aria-label="{{ $mapa['title'] }}">{{ $mapa['diagram'] }}</pre>
                        </div>
                    </section>
                @endforeach

                <h2 class="sr-only">Procesos operativos</h2>
                @foreach ($procesos as $proceso)
                    <section class="docs-card" id="{{ $proceso['id'] }}" aria-labelledby="titulo-{{ $proceso['id'] }}">
                        <h2 id="titulo-{{ $proceso['id'] }}">{{ $proceso['title'] }}</h2>
                        <p><strong>Actores:</strong> {{ $proceso['actors'] }}</p>
                        <p><strong>Cómo comienza:</strong> {{ $proceso['entry'] }}</p>
                        <p><strong>Qué se envía o hace:</strong> {{ $proceso['sends'] }}</p>
                        <p><strong>Qué se recibe o quién lo consulta:</strong> {{ $proceso['receives'] }}</p>
                        <h3>Flujo observado</h3>
                        <ol class="list-decimal pl-6">
                            @foreach ($proceso['steps'] as $paso)
                                <li class="my-2">{{ $paso }}</li>
                            @endforeach
                        </ol>
                        <div class="docs-diagram" hidden>
                            <pre class="mermaid" role="img" aria-label="Flujo operativo: {{ $proceso['title'] }}">{{ $proceso['diagram'] }}</pre>
                        </div>
                        @if ($proceso['observations'])
                            <div class="docs-observations">
                                <h3>Comportamientos que conviene revisar</h3>
                                <ul class="list-disc pl-5">
                                    @foreach ($proceso['observations'] as $observacion)
                                        <li>{{ $observacion }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($proceso['escenarios'])
                            <details>
                                <summary>Escenarios BDD que respaldan este recorrido ({{ count($proceso['escenarios']) }})</summary>
                                <div class="pl-3">
                                    @foreach ($proceso['escenarios'] as $escenario)
                                        <details>
                                            <summary>{{ $escenario['titulo'] }}</summary>
                                            <ul>
                                                @foreach ($escenario['pasos'] as $paso)
                                                    <li>{{ $paso }}</li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </div>
@endsection
