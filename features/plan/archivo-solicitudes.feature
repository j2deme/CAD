# language: es
Característica: Archivo lógico de solicitudes de curso negadas
  Como jefatura de departamento y responsable de la base de datos
  Quiero conservar las solicitudes negadas que la jefatura archiva
  Para mantener el historial sin mezclarlo con las solicitudes activas

  Escenario: La tabla de solicitudes admite archivo lógico
    Dado que la migración de archivo de solicitudes está aplicada
    Entonces la tabla solicitudes_curso tiene la columna deleted_at

  Escenario: Archivar una solicitud negada conserva sus datos
    Dado una solicitud negada de una jefatura
    Cuando la jefatura archiva la solicitud
    Entonces la solicitud conserva sus datos en la base
    Y queda marcada con fecha de archivo
    Y no aparece en las consultas activas

  Escenario: Una solicitud pendiente eliminada no se conserva como archivada
    Dado una solicitud pendiente de una jefatura
    Cuando la jefatura elimina la solicitud
    Entonces la solicitud deja de existir en la base

  Escenario: La reversión del archivo lógico retira la columna sin perder solicitudes
    Dado que existen solicitudes activas en la base
    Cuando se revierte la migración de archivo
    Entonces la columna deleted_at deja de existir
    Y las solicitudes activas permanecen registradas
