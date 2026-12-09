# language: es
Característica: La capacitación externa se vincula a la cuenta
  Como responsable de la plataforma
  Quiero que cada capacitación externa pertenezca a una cuenta
  Para que el acceso no dependa de que el correo nunca cambie

  Antecedente:
    Dado que las capacitaciones externas ya existen
    Y que cada registro conserva el correo con el que se capturó

  Escenario: Registrar una capacitación externa
    Dado una cuenta autenticada
    Cuando registra una capacitación externa
    Entonces el registro queda vinculado a su cuenta
    Y conserva el correo de captura

  Escenario: Consultar mis capacitaciones
    Dado una cuenta con capacitaciones externas
    Cuando abre "Mis capacitaciones"
    Entonces ve únicamente los registros de su cuenta

  Escenario: El cambio de correo no rompe el acceso
    Dado una cuenta que cambió de correo
    Cuando consulta sus capacitaciones
    Entonces sigue viendo sus registros porque están vinculados a su cuenta

  Escenario: Conservar registros antiguos sin cuenta vinculada
    Dado un registro externo que solo tiene correo
    Cuando la cuenta con ese correo consulta sus capacitaciones
    Entonces el registro sigue apareciendo
    Y no se pierde

  Escenario: Impedir que otra cuenta elimine un registro ajeno
    Dado un registro externo de otra cuenta
    Cuando una cuenta distinta intenta eliminarlo
    Entonces la operación se rechaza

  Escenario: Revertir el vínculo
    Dado que la columna de cuenta fue agregada
    Cuando se revierte la migración
    Entonces la columna se retira
    Y los registros y sus correos se conservan
