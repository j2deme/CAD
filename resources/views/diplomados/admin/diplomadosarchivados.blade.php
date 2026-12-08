<x-app-diplomados-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Diplomados Archivados') }}
        </h2>
    </x-slot>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <style>
        .card-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            margin: 15px;
            padding: 25px;
        }
        .table-container {
            background: white;
            overflow: hidden;
            margin: -10px;
            border-radius: 8px;
        }
        .table thead th {
            background-color: #eceff1;
            color: #333;
            font-weight: 600;
            border: none;
            padding: 15px 12px;
            font-size: 14px;
        }
        .table tbody td {
            padding: 15px 12px;
            vertical-align: middle;
            border-color: #e9ecef;
            font-size: 14px;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .btn-action {
            width: 50px;
            height: 40px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            margin: 0 3px;
            text-decoration: none;
            font-size: 16px;
        }
        .btn-view { background-color: #2196F3; color: white; }
        .btn-restore { background-color: #4CAF50; color: white; }
        .btn-purge { background-color: #F44336; color: white; }
        .btn-action:hover {
            transform: translateY(-2px);
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .btn-view:hover { background-color: #1976D2; color: white; }
        .btn-restore:hover { background-color: #388E3C; color: white; }
        .btn-purge:hover { background-color: #D32F2F; color: white; }
    </style>

    <div class="container-fluid px-4 py-4">
        <div class="card-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-sm text-gray-500 mb-0">
                    Resultados: <strong>{{ $diplomados->count() }}</strong> diplomados archivados
                </p>
                <a href="{{ route('diplomados.gestion.index') }}"
                   class="inline-flex items-center px-3 py-2 bg-gray-700 text-white rounded-md shadow hover:bg-gray-800">
                    <i class="fas fa-arrow-left me-2"></i> Volver a diplomados
                </a>
            </div>

            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Sede</th>
                                <th>Inicio<br>Realización</th>
                                <th>Término<br>Realización</th>
                                <th>Archivado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($diplomados as $diplomado)
                                @php
                                    $conHistorial = $diplomado->solicitudes_participantes_count > 0
                                        || $diplomado->solicitudes_instructores_count > 0
                                        || $diplomado->modulos_count > 0
                                        || $diplomado->calificaciones_modulos_count > 0;
                                @endphp
                                <tr>
                                    <td><strong>{{ $diplomado->nombre }}</strong></td>
                                    <td>{{ $diplomado->tipo }}</td>
                                    <td>{{ $diplomado->sede }}</td>
                                    <td>{{ \Carbon\Carbon::parse($diplomado->inicio_realizacion)->format('d/m/Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($diplomado->termino_realizacion)->format('d/m/Y') }}</td>
                                    <td>{{ $diplomado->deleted_at?->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <a href="{{ route('diplomados.cursos.show', $diplomado->id) }}"
                                               class="btn-action btn-view"
                                               title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </a>

                                            @if (in_array('admin', $user_roles) or in_array('CAD', $user_roles))
                                                <form action="{{ route('diplomados.gestion.restaurar', $diplomado->id) }}"
                                                      method="POST"
                                                      style="display: inline;"
                                                      onsubmit="return confirm('¿Restaurar este diplomado? Volverá a aparecer en la gestión activa.')">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit"
                                                            class="btn-action btn-restore"
                                                            title="Restaurar">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                </form>

                                                @unless ($conHistorial)
                                                    <form action="{{ route('diplomados.gestion.purgar', $diplomado->id) }}"
                                                          method="POST"
                                                          style="display: inline;"
                                                          onsubmit="return confirm('¿Eliminar definitivamente este diplomado? Esta acción no se puede deshacer.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="btn-action btn-purge"
                                                                title="Eliminar definitivamente">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endunless
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        No hay diplomados archivados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</x-app-diplomados-layout>
