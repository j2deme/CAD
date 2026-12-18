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
    Y su nombre, apellidos, correo y datos generales quedan actualizados

  Escenario: Verificar el correo de una cuenta creada por administración
    Dado que administración o CAD registra una cuenta nueva
    Cuando guarda el alta con un correo electrónico
    Entonces la cuenta queda pendiente de verificar su correo
    Y se envía un correo de verificación a la dirección registrada

  Escenario: Verificar el correo desde el enlace enviado
    Dado que una cuenta tiene un enlace de verificación vigente
    Cuando la persona abre el enlace de verificación
    Entonces su correo queda marcado como verificado
    Y la plataforma confirma la verificación

  Escenario: Solicitar el reenvío del correo de verificación
    Dado que una cuenta tiene el correo pendiente de verificar
    Cuando solicita un nuevo enlace de verificación
    Entonces se envía un nuevo correo de verificación a su dirección

  Escenario: Recuperar el acceso mediante correo electrónico
    Dado que una cuenta existe y la persona puede recibir correo en su dirección registrada
    Cuando solicita restablecer su contraseña
    Entonces recibe un enlace para definir una nueva contraseña
    Y puede iniciar sesión con la nueva contraseña

  Escenario: Mantener deshabilitado el registro público
    Dado que una persona no tiene sesión activa
    Cuando intenta acceder al alta de usuarios
    Entonces el sistema le solicita iniciar sesión
    Y no se crea ninguna cuenta

  Escenario: Impedir el alta de usuarios sin rol administrativo
    Dado que una persona tiene sesión activa pero no tiene rol de administración ni CAD
    Cuando intenta acceder al alta de usuarios
    Entonces el sistema le niega el acceso
    Y no se crea ninguna cuenta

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
