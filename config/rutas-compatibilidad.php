<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Renombres aplicados
    |--------------------------------------------------------------------------
    |
    | Mapa de nombre legacy => nombre canónico, solo como registro de la
    | transición. Laravel conserva una sola ruta por método + URI y
    | refreshNameLookups() descarta los nombres previos, así que dos
    | definiciones con la misma URI no pueden conservar ambos nombres.
    |
    | Para estos renombres todos los consumidores eran internos y las URIs no
    | cambiaron: se actualizaron las referencias en el mismo cambio. Si en el
    | futuro un nombre legacy necesita seguir resolviendo para consumidores
    | externos o dinámicos, se implementará un resolvedor explícito y se
    | declarará en `route_names`.
    |
    */

    'renamed' => [
        'register_user' => 'usuarios.create',
        'store_user' => 'usuarios.store',
        'usuario.edit' => 'usuarios.edit',
        'user.update' => 'usuarios.update',
        'usuario.activar' => 'usuarios.activar',
        'usuario.desactivar' => 'usuarios.desactivar',
        'usuario_datos.index' => 'usuarios.show',
    ],

    /*
    |--------------------------------------------------------------------------
    | Aliases de nombre con resolvedor explícito
    |--------------------------------------------------------------------------
    |
    | Vacío por ahora. Se usará solo si un consumidor externo o dinámico
    | obliga a conservar un nombre anterior.
    |
    */

    'route_names' => [],

    /*
    |--------------------------------------------------------------------------
    | Aliases de URI
    |--------------------------------------------------------------------------
    |
    | Mapa de URI antigua => URI canónica. Se poblará en la fase 2
    | (normalización de URIs) y alimentará la telemetría de rutas legacy.
    |
    */

    'uris' => [],

];
