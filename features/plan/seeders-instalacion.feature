# language: es
Característica: Instalación limpia y seeders del sistema
  Como responsable técnico del despliegue
  Quiero que una instalación desde cero cree la cuenta administrativa y sus datos generales
  Para que la plataforma quede operativa sin depender de datos de demostración

  Escenario: La instalación desde cero crea la cuenta administrativa
    Dado una base de datos vacía con todas las migraciones aplicadas
    Cuando se ejecuta el seeder principal
    Entonces existe la cuenta administrativa configurada con contraseña protegida
    Y la cuenta tiene el rol admin asignado
    Y la cuenta tiene datos generales con nombre y departamento
    Y la cuenta tiene su perfil de participante

  Escenario: El seeder principal es idempotente
    Dado una base instalada con el seeder principal
    Cuando se ejecuta de nuevo el seeder principal
    Entonces no se duplican cuentas, roles, departamentos, periodos, datos generales ni participantes

  Escenario: El seeder principal no carga datos de demostración
    Dado una base de datos vacía con todas las migraciones aplicadas
    Cuando se ejecuta el seeder principal
    Entonces las cuentas y registros identificados como demostración no existen

  Escenario: El seeder de pruebas está separado de los datos de demostración
    Dado el entorno de pruebas
    Cuando se ejecuta el seeder exclusivo de pruebas
    Entonces se crean los datos mínimos y deterministas para pruebas
    Y no se confunde con el seeder de demostración

  Escenario: El seeder de pruebas no se ejecuta fuera del entorno de pruebas
    Dado un entorno distinto al de pruebas
    Cuando se intenta ejecutar el seeder exclusivo de pruebas
    Entonces el seeder rechaza la ejecución con un mensaje claro
