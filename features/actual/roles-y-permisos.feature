# language: es
# Radiografía descriptiva basada en rutas, RoleMiddleware y menús. El acceso efectivo también depende de condiciones de cada operación.
Característica: Roles y permisos generales en el comportamiento actual
  Como persona usuaria
  Quiero conocer qué actividades se asocian a los roles
  Para revisar posteriormente su correspondencia con las responsabilidades

  Escenario: Acceder a funciones de participante
    Dado que una persona autenticada tiene perfil de participante
    Cuando consulta sus cursos o diplomados como participante
    Entonces puede acceder a las funciones de consulta sujetas a las condiciones de cada sección

  Escenario: Acceder a funciones de instructor
    Dado que una persona tiene rol y perfil de instructor
    Cuando consulta las funciones de instrucción
    Entonces puede consultar sus cursos y diplomados como instructor

  Escenario: Gestionar usuarios y cursos
    Dado que una persona tiene rol de administración o CAD
    Cuando accede a las funciones de coordinación de capacitación
    Entonces puede gestionar usuarios y cursos

  Escenario: Presentar solicitudes de curso
    Dado que una persona tiene rol de jefatura de departamento
    Cuando accede a las funciones de solicitudes de curso
    Entonces puede registrar y consultar sus solicitudes

  Escenario: Consultar gestión general
    Dado que una persona tiene rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando consulta cursos, usuarios, periodos o departamentos
    Entonces puede acceder a los listados generales

  Escenario: Gestionar diplomados
    Dado que una persona tiene rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando accede a la gestión de diplomados
    Entonces puede acceder a las operaciones de diplomados, módulos y solicitudes

  Escenario: Revisar capacitaciones externas
    Dado que una persona tiene rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando consulta la capacitación externa
    Entonces puede consultar el listado general

  Escenario: Validar capacitación externa
    Dado que una persona tiene rol de administración o CAD
    Cuando revisa una capacitación externa
    Entonces puede validarla o rechazarla

  Escenario: Visibilidad y permisos de gestión
    Dado que la disponibilidad de opciones en los menús y las condiciones de las operaciones no siempre son iguales
    Cuando se revisan las actividades de un rol
    Entonces la visibilidad de una opción no basta para determinar todos sus permisos efectivos
