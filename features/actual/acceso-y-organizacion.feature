# language: es
# Radiografía descriptiva basada en rutas, RoleMiddleware, navegación y ProfileController.
Característica: Acceso y organización en el comportamiento actual
  Como persona usuaria
  Quiero conocer las funciones generales de la plataforma
  Para entender los perfiles y actividades que intervienen

  Escenario: Consultar el inicio con sesión activa
    Dado que una persona tiene una sesión activa
    Cuando accede al inicio
    Entonces se muestra la página principal de la plataforma

  Escenario: Consultar una sección protegida sin sesión
    Dado que una persona no tiene una sesión activa
    Cuando intenta acceder a una sección que requiere autenticación
    Entonces se le solicita iniciar sesión

  Escenario: Consultar el perfil propio
    Dado que una persona tiene una sesión activa
    Cuando consulta su perfil
    Entonces puede ver el formulario de sus datos de cuenta

  Escenario: Actualizar el perfil propio
    Dado que una persona tiene una sesión activa y datos válidos para su perfil
    Cuando actualiza sus datos
    Entonces sus datos de perfil se guardan

  Escenario: Gestionar usuarios
    Dado que una persona tiene un rol de administración o CAD
    Cuando accede a las funciones de gestión de usuarios
    Entonces puede registrar, modificar, activar y desactivar usuarios

  Escenario: Consultar usuarios y organización
    Dado que una persona tiene un rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando consulta usuarios, departamentos o periodos
    Entonces puede acceder a sus listados generales

  Escenario: Combinar roles
    Dado que una persona tiene más de un rol asignado
    Cuando accede a una función protegida por roles
    Entonces basta con tener alguno de los roles admitidos para esa función
