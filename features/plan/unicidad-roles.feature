# language: es
Característica: Una cuenta conserva una sola asignación por rol
  Como responsable de la plataforma
  Quiero que cada cuenta tenga una sola asignación de cada rol
  Para que los permisos no dependan de registros duplicados

  Antecedente:
    Dado que las cuentas y los roles ya existen
    Y que las asignaciones actuales se conservan

  Escenario: Asignar un rol a una cuenta
    Dado una cuenta sin ese rol
    Cuando se le asigna el rol
    Entonces la asignación queda registrada una sola vez

  Escenario: Evitar una asignación repetida
    Dado una cuenta que ya tiene un rol
    Cuando se intenta asignar el mismo rol otra vez
    Entonces la cuenta conserva una sola asignación de ese rol

  Escenario: Registrar una cuenta con roles repetidos en el formulario
    Dado un formulario de alta con el mismo rol repetido
    Cuando se guarda la cuenta
    Entonces la cuenta queda con una sola asignación de ese rol

  Escenario: Actualizar los roles de una cuenta
    Dado una cuenta con varios roles
    Cuando se actualizan sus roles
    Entonces conserva exactamente los roles seleccionados
    Y no quedan asignaciones repetidas

  Escenario: Consultar los roles de una cuenta
    Dado una cuenta con roles asignados
    Cuando se consulta su ficha o su menú
    Entonces ve los mismos roles que antes

  Escenario: Abortar si hay asignaciones duplicadas antes de restringir
    Dado que existen asignaciones repetidas en la base
    Cuando se aplica la restricción de unicidad
    Entonces la migración se detiene e informa los pares repetidos
    Y no elimina datos en silencio
