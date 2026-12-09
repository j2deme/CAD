# language: es
Característica: El nombre de la cuenta vive en sus datos generales
  Como responsable de la plataforma
  Quiero una sola fuente para el nombre de la persona
  Para que el alta y la presentación no dependan de columnas duplicadas

  Antecedente:
    Dado que los datos generales ya guardan nombre y apellidos
    Y que las cuentas existentes conservan su información

  Escenario: Mostrar el nombre de la cuenta
    Dado una cuenta con datos generales
    Cuando se muestra su nombre en la interfaz
    Entonces se usa el nombre de sus datos generales

  Escenario: Conservar el nombre antes de retirar la columna
    Dado una cuenta con nombre en su registro de cuenta
    Cuando se retira la columna duplicada
    Entonces su nombre se copia a los datos generales si estaban vacíos
    Y no se pierde información

  Escenario: Abortar si el nombre no tiene dónde conservarse
    Dado una cuenta con nombre en su registro de cuenta
    Y sin datos generales
    Cuando se intenta retirar la columna duplicada
    Entonces la migración se detiene e informa la cuenta
    Y no borra datos en silencio

  Escenario: Revertir el cambio
    Dado que la columna duplicada fue retirada
    Cuando se revierte la migración
    Entonces la columna vuelve a existir
    Y se rellena con el nombre de los datos generales
