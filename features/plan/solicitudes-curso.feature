# language: es
Característica: Las solicitudes de curso usan el nombre de dominio
  Como responsable de la base de datos
  Quiero que la tabla `dncs` y su modelo usen el nombre de dominio
  Para que el esquema y las clases describan lo que representan sin perder datos

  Antecedente:
    Dado que las solicitudes de curso se guardan en la tabla `dncs`
    Y que la aplicación tiene datos locales que no deben recrearse
    Y que las URLs y los roles de las rutas `solicitudes.*` no deben cambiar

  Escenario: La tabla adopta el nombre de dominio
    Cuando se aplica el renombre de solicitudes
    Entonces existe la tabla solicitudes_curso
    Y ya no existe la tabla dncs

  Escenario: El modelo adopta el nombre de dominio
    Dado el modelo de solicitudes de curso
    Cuando Eloquent resuelve su tabla
    Entonces usa solicitudes_curso

  Escenario: Las solicitudes existentes se conservan
    Dado una solicitud con usuario, departamento, objetivo y estatus
    Cuando se aplica el renombre
    Entonces la solicitud conserva sus datos y su estatus
    Y su relación con el usuario y el departamento sigue vigente

  Escenario: Las claves foráneas siguen protegiendo la integridad
    Dado un usuario con solicitudes creadas
    Cuando se elimina el usuario
    Entonces sus solicitudes se eliminan en cascada

  Escenario: Las rutas canónicas y legacy no cambian
    Dado una solicitud existente
    Cuando se consulta por sus rutas canónicas o legacy
    Entonces se obtiene la misma solicitud que antes del renombre

  Escenario: La reversión restaura el esquema anterior
    Dado un esquema con la tabla renombrada
    Cuando se revierte el renombre
    Entonces vuelve a existir dncs
    Y los datos siguen disponibles
