# language: es
Característica: Alias legacy con la misma autorización que su ruta vigente
  Las URLs anteriores se conservan por compatibilidad, pero no deben abrir
  accesos que la ruta vigente ya restringe. Un alias hereda el control de
  acceso de su destino, sin cambiar su URI ni su método HTTP.

  Antecedente:
    Dado que conviven las rutas vigentes y sus alias anteriores
    Y cada alias sigue disponible para no romper enlaces distribuidos

  Escenario: Un alias de gestión exige el mismo rol que su ruta vigente
    Dado que la ruta vigente de edición de curso exige coordinación académica
    Cuando una persona sin ese rol usa el alias anterior de edición
    Entonces se le niega el acceso
    Y se le redirige al inicio con un aviso de acceso denegado

  Escenario: Un alias de gestión conserva el acceso a quien sí tiene el rol
    Dado que una persona de coordinación académica usa el alias anterior
    Cuando abre la edición de un curso
    Entonces el alias la redirige a la ruta vigente
    Y conserva la cadena de consulta

  Escenario: Un alias de gestión de solicitudes exige el rol de jefatura
    Dado que la ruta vigente para registrar una solicitud exige jefatura de departamento
    Cuando una persona sin ese rol usa el alias anterior
    Entonces se le niega el acceso

  Escenario: Los alias de consulta propia siguen abiertos a cualquier sesión
    Dado que un usuario autenticado consulta sus cursos disponibles
    Cuando usa el alias anterior de cursos disponibles
    Entonces el alias lo redirige a la ruta vigente
    Y no se le exige un rol administrativo

  Escenario: Un alias nunca es más permisivo que su ruta vigente
    Dado que un alias anterior y su ruta vigente atienden la misma acción
    Cuando se comparan sus controles de acceso
    Entonces los roles admitidos por el alias están contenidos en los de la ruta vigente
    Y el alias exige una sesión autenticada
