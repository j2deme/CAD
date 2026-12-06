# language: es
# Radiografía descriptiva de altas y gestión de usuarios. No son reglas aprobadas ni pruebas automatizadas.
Característica: Usuarios, roles y perfiles en el comportamiento actual
  Como administración o CAD
  Quiero registrar y mantener cuentas de usuario
  Para que puedan participar en los procesos asignados

  Escenario: Dar de alta un usuario
    Dado que administración o CAD captura datos generales, departamento y datos de cuenta válidos
    Cuando registra al usuario
    Entonces se crea su cuenta y perfil de participante
    Y se inicia el flujo de verificación de correo

  Escenario: Crear un perfil de instructor
    Dado que administración o CAD registra a una persona con el rol de instructor
    Cuando guarda el alta
    Entonces se crea también el perfil de instructor

  Escenario: Asignar más de un rol
    Dado que una cuenta puede tener varias responsabilidades
    Cuando administración o CAD le asigna varios roles
    Entonces la persona conserva los roles asignados

  Escenario: Consultar y filtrar usuarios
    Dado que un usuario con rol de consulta general abre el listado
    Cuando aplica texto, departamento, estado de cuenta o rol
    Entonces el listado refleja los filtros

  Escenario: Modificar perfil y adscripción
    Dado que administración o CAD edita una cuenta
    Cuando actualiza datos generales, tipo de usuario o departamento
    Entonces el expediente conserva los datos modificados

  Escenario: Cambiar roles de un usuario
    Dado que administración o CAD edita una cuenta
    Cuando reemplaza los roles asignados
    Entonces la cuenta refleja el conjunto de roles guardado

  Escenario: Omitir roles al guardar la edición
    Dado que una cuenta tiene roles asignados
    Cuando se guarda su edición sin roles seleccionados
    Entonces los roles existentes se retiran

  Escenario: Activar o desactivar una cuenta
    Dado que administración o CAD consulta una cuenta
    Cuando cambia su estado de actividad
    Entonces el expediente muestra el nuevo estado
