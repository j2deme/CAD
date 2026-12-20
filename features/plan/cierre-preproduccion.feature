# language: es
Característica: Preparación segura de la operación académica
  Como responsable de capacitación
  Quiero que los cambios académicos sean explícitos y la instalación sea reproducible
  Para conservar expedientes consistentes antes de publicar la plataforma

  Escenario: Consultar una acción de calificaciones no cambia la información
    Dado que un curso tiene calificaciones pendientes de entrega
    Cuando una persona consulta la dirección de entrega sin confirmar la acción
    Entonces el estado de calificaciones permanece sin cambios

  Escenario: Entregar calificaciones de forma explícita
    Dado que el instructor cargó las calificaciones de un curso
    Cuando coordinación confirma la entrega
    Entonces las calificaciones quedan disponibles para participantes

  Escenario: Registrar una oferta externa para seguimiento institucional
    Dado que otra institución ofrece un diplomado
    Cuando administración registra la oferta externa en Diplomados
    Entonces el programa queda disponible para control y estadísticas institucionales

  Escenario: Registrar una capacitación externa individual
    Dado que una persona cuenta con evidencia de un diplomado externo
    Cuando registra su capacitación externa
    Entonces el expediente individual puede revisarse y recibir un folio

  Escenario: Impedir el acceso de una cuenta inactiva
    Dado que una cuenta ha sido desactivada
    Cuando intenta iniciar sesión con su contraseña correcta
    Entonces el acceso se rechaza sin borrar sus datos

  Escenario: Cerrar una sesión tras desactivar la cuenta
    Dado que una persona tiene sesión abierta y su cuenta fue desactivada
    Cuando solicita una página protegida
    Entonces la sesión deja de permitir el acceso

  Escenario: Impedir que la recuperación de contraseña reactive el acceso
    Dado que una cuenta está inactiva
    Cuando la persona restablece su contraseña
    Entonces la contraseña se actualiza sin permitir el inicio de sesión
    Y la cuenta permanece inactiva

  Escenario: Bloquear el acceso API mientras la cuenta esté inactiva
    Dado que una persona tiene un token de acceso vigente
    Cuando su cuenta es desactivada
    Entonces el token deja de permitir el acceso
    Y al reactivar la cuenta el token vuelve a permitir el acceso

  Escenario: Conservar la relación entre una solicitud y el curso que la atiende
    Dado que una jefatura tiene una solicitud DNC pendiente
    Cuando coordinación registra el curso que la atiende
    Entonces el curso conserva el vínculo con esa solicitud
    Y ningún otro curso puede usar la misma solicitud

  Escenario: Rechazar un curso para una solicitud ya resuelta o archivada
    Dado que una solicitud DNC ya fue negada, aceptada o archivada
    Cuando coordinación intenta registrar otro curso para esa solicitud
    Entonces el curso no se registra y el estatus de la solicitud no cambia

  Escenario: Conservar cursos y solicitudes al revertir el vínculo
    Dado que un curso atiende una solicitud DNC aceptada
    Cuando se revierte la migración que agregó el vínculo
    Entonces se conservan el curso y la solicitud
    Y el curso queda sin vínculo a la solicitud

  Escenario: Conservar la situación real en el historial de cuentas
    Dado que se registra una cuenta inicialmente inactiva
    Cuando se consulta su historial
    Entonces el historial refleja que la cuenta inició inactiva

  Escenario: Distinguir la participación en la encuesta de la acreditación
    Dado que un curso terminado tiene respuestas de encuesta afirmativas y negativas
    Cuando se consultan los resultados
    Entonces la participación se cuenta como Sí o No
    Y la acreditación de cada participante no cambia

  Escenario: Autorizar la consulta de resultados según la jefatura vigente
    Dado que un curso pertenece a un departamento con jefatura vigente
    Cuando la jefatura de ese departamento consulta los resultados
    Entonces accede a los resultados
    Y la jefatura de otro departamento no accede

  Escenario: Mantener una sola jefatura vigente por departamento
    Dado que un departamento tiene una jefatura asignada
    Cuando administración intenta asignar la misma persona a otro departamento
    Entonces la asignación se rechaza sin duplicar departamentos
    Y la persona conserva su adscripción y rol de jefatura

  Escenario: Aplicar el mínimo institucional de acreditación
    Dado que una persona obtuvo una calificación de 70
    Cuando el instructor registra su evaluación
    Entonces la persona queda acreditada

  Escenario: Preparar la cuenta inicial en una instalación nueva
    Dado que se configuraron las credenciales iniciales fuera del código
    Cuando se instala la plataforma en una base vacía
    Entonces se crea una cuenta administradora con esas credenciales
    Y la contraseña no queda almacenada en texto claro

  Escenario: Proteger una cuenta inicial existente
    Dado que la cuenta administradora inicial ya existe
    Cuando se repite la instalación con otras credenciales configuradas
    Entonces la contraseña de la cuenta existente no se sobrescribe

  Escenario: Repetir la instalación sin duplicar registros
    Dado que la instalación base ya se completó
    Cuando se vuelven a cargar sus datos iniciales
    Entonces no se duplican las cuentas ni los catálogos iniciales
