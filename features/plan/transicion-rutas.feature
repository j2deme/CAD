# language: es
Característica: Higiene de rutas sin cambiar contratos
  La fase 0 prepara la transición de rutas corrigiendo defectos internos
  sin renombrar rutas ni cambiar las URLs visibles.

  Escenario: Las rutas existentes conservan su contrato
    Dado que la aplicación ya está en funcionamiento
    Cuando se ejecuta la fase 0
    Entonces cada ruta conserva su método y su URI
    Y cada nombre de ruta sigue siendo único
    Y no se introducen URIs nuevas con mayúsculas

  Escenario: El menú refleja la sección activa
    Dado que el usuario navega por el sistema
    Cuando abre una sección del menú
    Entonces el enlace correspondiente se muestra como activo
    Y el menú no depende de una ruta inexistente

  Escenario: Las páginas de entrada usan rutas nombradas
    Dado que un usuario cierra sesión o elimina su cuenta
    Cuando la aplicación lo redirige
    Entonces la redirección apunta a una ruta registrada
    Y no a una URL escrita a mano

  Escenario: Las rutas públicas siguen resolviendo
    Dado que existen enlaces de verificación y autenticación distribuidos
    Cuando se ejecuta la fase 0
    Entonces las rutas de verificación y de cuenta conservan su URI
    Y sus nombres siguen disponibles

  Escenario: Las rutas se pueden cachear
    Dado que la aplicación define sus páginas principales
    Cuando se genera la caché de rutas
    Entonces las páginas de entrada no dependen de funciones anónimas
    Y la aplicación puede resolverlas mediante controladores
