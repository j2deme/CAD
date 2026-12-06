# language: es
Característica: Consulta de la documentación operativa
  Como persona usuaria de la plataforma
  Quiero consultar los flujos operativos y sus escenarios
  Para revisar el comportamiento actual sin exponer información personal

  Escenario: Consultar la documentación con sesión activa
    Dado que una persona tiene una sesión activa
    Cuando consulta la documentación operativa
    Entonces puede recorrer los módulos y sus escenarios
    Y se indica que el contenido describe el comportamiento actual sujeto a revisión

  Escenario: Consultar la documentación sin sesión
    Dado que una persona no tiene una sesión activa
    Cuando intenta consultar la documentación operativa
    Entonces se le solicita iniciar sesión

  Escenario: Consultar la documentación sin un rol asignado
    Dado que una persona tiene una sesión activa y no tiene roles asignados
    Cuando consulta la documentación operativa
    Entonces puede verla sin que se exija un rol específico

  Escenario: Consultar un flujo operativo
    Dado que una persona consulta la documentación operativa
    Cuando abre un módulo documentado
    Entonces puede conocer su flujo general y los escenarios registrados
    Y no se muestran datos personales ni registros reales
