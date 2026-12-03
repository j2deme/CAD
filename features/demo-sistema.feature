Feature: Datos demostrativos del sistema de capacitación
  Como responsable de presentar el sistema
  Quiero contar con registros de demostración en cada módulo principal
  Para mostrar los flujos de cursos, diplomados, capacitación externa y DNC

  Background:
    Given el sistema conserva sus cuentas y registros existentes
    And los registros de demostración están identificados como DEMO

  Scenario: Consultar un curso de demostración acreditado
    Given existe un curso DEMO con participante acreditado y encuesta contestada
    When el administrador abre el curso
    Then puede consultar al participante acreditado y sus resultados de encuesta
    And puede generar la constancia con su folio de verificación

  Scenario: Consultar un diplomado aprobado
    Given existe un diplomado DEMO con solicitudes aprobadas y módulos calificados
    When el administrador abre el diplomado
    Then puede consultar sus participantes e instructores
    And puede generar una constancia para la solicitud aprobada

  Scenario: Revisar capacitaciones externas de demostración
    Given existen capacitaciones externas DEMO pendientes, validadas y rechazadas
    When el administrador abre el listado de capacitación externa
    Then puede distinguir el estado y comentario de cada registro
    And una capacitación rechazada no muestra folio ni permite generar constancia

  Scenario: Consultar necesidades de capacitación de dos jefaturas DEMO
    Given existen dos jefaturas DEMO asignadas a departamentos sin jefe
    And cada jefatura envió una necesidad de capacitación identificada como DEMO
    When el administrador consulta el módulo de DNC
    Then puede revisar ambas necesidades y sus departamentos de origen
    And las jefaturas ya asignadas permanecen sin cambios
