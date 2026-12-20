# Mantenimiento y recuperación

## Copias de seguridad

Realiza una copia antes de actualizar y con la frecuencia que requiera la
actividad. Copia de forma coherente:

- La base de datos de CCSM, incluidos tablas, datos, índices y relaciones.
- `public/uploads/`, incluidas fotos de socios y documentos.
- `config/config.php`, configuración privada, candado `installed.lock` y
  marcador `distribution.php`.
- La versión del código instalado. `VERSION.json` identifica la versión, pero
  no sustituye una copia de los archivos de código.

El plugin de copias incluye la base de CCSM, configuración, archivos subidos y
`VERSION.json`; no exporta las cuentas ni privilegios del servidor MariaDB y
no incluye el código de la aplicación.

Conserva las copias cifradas fuera del directorio público, limita su acceso
y define su retención. Prueba la restauración en un entorno aislado.
Un ZIP de código no es una copia de los datos de la instalación.

### Plugin de copias cifradas

El plugin opcional crea copias manuales desde **Copias de seguridad**. Solo el
Administrador Maestro puede crearlas, descargarlas o eliminarlas. El archivo
incluye el volcado SQL de las tablas InnoDB, `config/`, `public/uploads/` y
`VERSION.json` cuando está disponible. No incluye el código de la aplicación.
No se ejecuta una restauración desde la web.

1. Detén el uso de la aplicación y confirma que no hay operaciones en curso.
   La casilla es una confirmación del administrador, no un bloqueo técnico de
   todas las escrituras. No crees una copia durante la actividad del club.
2. Introduce y confirma una contraseña aleatoria de al menos 16 caracteres.
   No se guarda en el servidor; consérvala en un gestor de contraseñas separado.
3. La aplicación guarda el ZIP fuera del directorio de la aplicación y limita
   los permisos del directorio a su usuario. Puedes descargarlo y eliminar
   copias antiguas manualmente. El directorio debe estar fuera del document
   root y tener espacio suficiente.
4. El contenido de cada archivo del ZIP se cifra con AES-256. Los nombres de
   archivo permanecen visibles. Necesitas una herramienta compatible con ZIP
   WinZip AES, como 7-Zip, para extraerlo; `database.sql` se importa en una base
   vacía con MariaDB/MySQL. Restaura configuración y archivos en una copia
   aislada antes de volver a producción. No se puede recuperar una contraseña
   perdida.

El hosting debe disponer de PHP `zip` con AES-256, PDO MySQL y permisos para
escribir en una carpeta privada. El volcado SQL se genera con PDO; no requiere
`mysqldump`. Por defecto se usa una carpeta hermana oculta
de la raíz de la aplicación. Si esa ubicación está dentro del document root,
define `CCSM_BACKUP_DIR` en `config/config.php` con una ruta absoluta privada
fuera del directorio público. La aplicación rechaza ubicaciones dentro de la
raíz o del document root. El volcado se detiene explícitamente si encuentra
tablas que no usan InnoDB o vistas, disparadores, rutinas o eventos, para evitar
ofrecer una copia incompleta.

## Actualizar una instalación

Este ZIP está pensado para una instalación nueva. Antes de utilizar una
versión posterior para actualizar:

1. Identifica la versión de origen y las migraciones que aún le faltan.
2. Haz copia de archivos y base, y detén nuevas operaciones.
3. Prueba la actualización en una copia aislada.
4. Aplica solo las migraciones pendientes en el orden indicado por la nueva
   versión. No importes el esquema completo encima de datos existentes.
5. Sube el código, sin sobrescribir configuración, candados, marcador de
   distribución ni imágenes existentes.
6. Comprueba login, permisos, TPV, compras y los plugins instalados. Recarga sin caché.
7. Reanuda el servicio únicamente cuando las comprobaciones sean correctas.

No uses sincronizaciones que borren archivos remotos ni paquetes de la web
oficial para sustituir esta edición. Elimina los instaladores que reaparezcan
al actualizar. No vuelvas a ejecutar el instalador sobre una base con datos.

## Añadir un idioma opcional

El paquete base incluye español. Cada idioma adicional se distribuye en su
propio ZIP (`-en`, `-ca`, `-de` o `-nl`) y no necesita una migración de base de
datos.

1. Descarga el paquete de idioma correspondiente y verifica su archivo `.sha256`.
2. Haz una copia de seguridad de la instalación.
3. Extrae el ZIP en tu ordenador y sube por FTP/SFTP únicamente el archivo
   `core/idiomas/<idioma>.php`, conservando esa ruta dentro de la aplicación.
4. Recarga la página. El idioma aparecerá en el selector y cada persona podrá
   elegirlo; la preferencia se guarda en su cuenta.

No reemplaces `core/traducciones.php`, no subas el ZIP a una carpeta pública y
no elimines las reglas de protección de `core/`. Si retiras un catálogo, las
cuentas que lo tuvieran seleccionado volverán a español hasta que se instale
otra vez.

## Instalar o actualizar plugins desde el panel

En la edición independiente, quienes tengan permiso para modificar
Configuración pueden abrir **Configuración > Instalar o actualizar plugins**.
Selecciona el plugin y elige el catálogo oficial si el paquete está publicado,
o sube el ZIP y su archivo `.sig` correspondiente. Solo se aceptan paquetes firmados
por la clave pública incorporada a esta versión; los ZIP antiguos sin firma
deben instalarse manualmente según los apartados siguientes.

Esta función requiere las extensiones PHP `zip` y `sodium`, y que PHP pueda
crear y escribir en `plugins/`. La descarga desde el catálogo requiere además
acceso HTTPS saliente y `allow_url_fopen`. El archivo de firma se descarga
junto al ZIP en la web oficial. Los límites de subida de PHP deben admitir el
paquete. El plugin de facturas también requiere `mbstring`.

Haz una copia de seguridad y comprueba la compatibilidad antes de actualizar:
la firma confirma el origen y la integridad, pero no comprueba versiones ni
evita instalar una versión anterior. Al actualizar, se conserva la carpeta
anterior bajo `plugins/.respaldo-<plugin>-...`; mantiene las protecciones del
plugin y no se elimina automáticamente. Para restaurarla, detén el servicio,
haz una copia y cambia las carpetas mediante acceso de administración al
servidor. No publiques los respaldos ni borres datos sin verificarlos.

El permiso para modificar Configuración incluye instalar código PHP firmado
con acceso a los datos del servidor: concédelo únicamente a personas de
confianza. La firma solo protege mientras la clave privada del editor siga
siendo secreta. La instalación manual sigue disponible si el hosting no
permite escritura o no tiene las extensiones necesarias.

## Alertas de cuotas y control de inventario

Estos plugins requieren una versión de CCSM que los reconozca. La instalación
de sus archivos no ejecuta migraciones: antes de usarlos haz una copia de
seguridad de archivos y base de datos, selecciona la base de datos correcta
de CCSM en tu administrador de MariaDB e importa `migracion.sql` desde la
carpeta del plugin. La migración crea solo la tabla propia del plugin y puede
volverse a aplicar. Verifica los permisos y el funcionamiento después.

Alertas de cuotas registra manualmente vencimientos, importes y fechas de
pago, y permite corregirlos; avisa 15 días antes y no cobra ni modifica saldos
o caja. Las correcciones sustituyen los valores anteriores y no generan un
historial de auditoría. Para consultar
se necesitan permisos de consulta de socios y de consulta o edición de cuotas;
para registrar datos, además, el permiso de edición de cuotas.

Control de inventario permite definir y retirar el umbral por producto. Solo
avisa sobre productos visibles y no cambia las existencias. Necesita permiso
de consulta o edición de productos para ver la lista y de edición para guardar.
Los indicadores de la lista general de productos siguen utilizando sus límites
originales; los umbrales configurables se consultan en este plugin.

Retirar el directorio de un plugin no elimina su tabla. Conserva los registros
y una copia de seguridad; no borres tablas para desinstalarlo.

## Auditoría de actividad

Este plugin necesita la base compatible con auditoría y las versiones
compatibles de compras, alertas de cuotas y control de inventario que estén
instaladas. No se puede activar sobre la versión anterior de la aplicación.
Haz una copia de archivos y base de datos, detén las operaciones y prueba
primero la instalación en una copia aislada:

1. Actualiza la base y los plugins instalados a versiones compatibles.
2. Instala el paquete firmado de auditoría o sube `plugins/auditoria/`
   completo, incluido `.htaccess`.
3. En la base de datos correcta importa `plugins/auditoria/migracion.sql`.
   El instalador de plugins no ejecuta la migración.
4. Añade `define('CCSM_AUDITORIA_ACTIVA', true);` al archivo PHP privado
   `config/config.php`, antes de un posible cierre `?>`. Conserva el resto de
   su contenido. Recarga el código PHP si el servidor utiliza OPcache.
5. Comprueba el acceso como Administrador Maestro y una operación de prueba;
   verifica su entrada en **Auditoría de actividad** antes de reanudar el uso.

La auditoría registra altas y cambios de socios, tarifas, vencimientos,
productos, umbrales, usuarios y compras, así como entradas y salidas de
sesión. Una dispensación o recarga también registra los cambios afectados en
socios y productos. No registra operaciones anteriores a la activación,
intentos de acceso fallidos ni modificaciones directas en la base de datos.

Los valores personales protegidos, imágenes, documentos y contraseñas no se
guardan en el historial: solo se indica que el campo cambió. Se conservan
los valores anteriores y nuevos de los demás campos incluidos. El historial
no se borra automáticamente y solo se muestra al Administrador Maestro.
Las fechas se almacenan en UTC. Limita también el acceso a la base de datos
y a sus copias: el historial no es inmutable frente a sus administradores.

Si no es posible registrar una operación de datos, se cancela. Para garantizar
el rollback, las tablas implicadas deben usar InnoDB. Un fallo de auditoría
impide iniciar sesión; al cerrar sesión se permite salir y se advierte del
fallo. Revisa el registro del servidor y no reanudes las operaciones hasta
resolverlo. Si un plugin instalado no es compatible, actualízalo antes de
activar la auditoría; sus operaciones auditadas se rechazan hasta actualizarlo.
Desactivar la constante interrumpe la cobertura. Retirar
la carpeta del plugin oculta la pantalla, pero no detiene el registro mientras
la constante siga activada. Ninguna de estas acciones elimina el historial.

## Añadir o retirar el plugin de compras y proveedores

El plugin necesita una versión de CCSM compatible. Para instalarlo manualmente,
extrae el paquete y sube por FTP/SFTP la carpeta `plugins/compras/` completa,
incluido `.htaccess`. El catálogo requiere que se haya publicado previamente
el paquete firmado correspondiente.

Al retirarlo, conserva las tablas y los datos de compras, proveedores,
albaranes y movimientos. Los informes pueden seguir consultando el historial.
Sin el plugin, las existencias pueden modificarse en la ficha del producto,
pero ese ajuste no registra una compra ni su movimiento de stock. En una
instalación antigua, los controladores anteriores pueden mantener disponible
la función: revísalos antes de retirarlos y conserva una copia.

## Añadir o retirar el plugin de tickets

La aplicación base nueva no incluye la impresión de tickets. El paquete de
tickets solo es compatible con versiones que incluyan el soporte para este
plugin. También puede instalarse manualmente:

1. Haz una copia de seguridad y verifica la suma `.sha256` del paquete obtenido
   de una fuente de confianza. Una suma no demuestra su procedencia.
2. Extrae el ZIP en tu ordenador y sube por FTP/SFTP `plugins/tickets/` a la
   raíz de la aplicación, incluyendo el archivo oculto `.htaccess`.
3. Comprueba en configuración que el ticket esté activado, concede el permiso
   de impresión a quien lo necesite y prueba una venta existente.

Para retirarlo, elimina solo `plugins/tickets/` mediante FTP/SFTP. No se
eliminan ventas, socios, configuración ni permisos. Si esta instalación se
actualizó desde una versión anterior, puede conservar el controlador antiguo
`src/Controllers/TicketController.php`; mientras exista, seguirá habilitando
la impresión. Para retirarla también en ese caso, haz copia de ese archivo y
elimínalo. No borres otros controladores ni carpetas.

## Añadir o retirar el plugin de facturas

La aplicación base nueva no incluye la generación de facturas PDF. El plugin
requiere una versión de CCSM compatible y la extensión PHP `mbstring`.
También puede instalarse manualmente:

1. Haz una copia de seguridad y verifica la suma `.sha256` del paquete obtenido
   de una fuente de confianza. Una suma no demuestra su procedencia.
2. Extrae el ZIP en tu ordenador y sube por FTP/SFTP `plugins/facturas/`
   completo, con la biblioteca `fpdf/` y el archivo oculto `.htaccess`, a la
   raíz de la aplicación.
3. En configuración, activa la factura, concede el permiso correspondiente y
   comprueba una venta existente.

Para retirarlo, elimina solo `plugins/facturas/` mediante FTP/SFTP. No se
eliminan ventas, socios, configuración ni permisos. Las instalaciones
actualizadas pueden conservar `src/Controllers/FacturaController.php` y
`core/fpdf/` de la versión anterior; el controlador antiguo seguirá habilitando
la factura. Para retirarla también en ese caso, haz copia del controlador
antiguo y elimínalo. No elimines bibliotecas u otros archivos existentes sin
comprobar antes sus dependencias.

## Añadir o retirar el plugin de informes

La aplicación base nueva no incluye informes de ventas y compras. El plugin
requiere una versión de CCSM compatible. También puede instalarse manualmente:

1. Haz una copia de seguridad y verifica la suma `.sha256` del paquete obtenido
   de una fuente de confianza. Una suma no demuestra su procedencia.
2. Extrae el ZIP en tu ordenador y sube por FTP/SFTP `plugins/informes/`
   completo, incluido el archivo oculto `.htaccess`, a la raíz de la aplicación.
3. Concede el permiso de consulta de informes y comprueba los datos mostrados.

Para retirarlo, elimina solo `plugins/informes/` mediante FTP/SFTP. No se
eliminan ventas, compras, socios ni permisos. Las instalaciones actualizadas
pueden conservar `src/Controllers/InformeController.php` y sus dependencias:
mientras exista ese controlador, seguirán disponibles los informes antiguos.
Para retirarlos también en ese caso, haz copia del controlador y elimínalo. No
elimines otros archivos sin comprobar antes sus dependencias.

## Restauración y retroceso

Si falla una actualización, mantén el servicio detenido. Restaura conjuntamente
el código anterior, su configuración, imágenes y una copia coherente de la
base. No basta con retroceder PHP si cambió el esquema. Comprueba la restauración
con el personal antes de reanudar operaciones.

Si debes reinstalar desde cero, usa una carpeta y base nuevas. No borres
configuración o candados para forzar una instalación sobre la original.

## Cuentas y contraseñas

Crea cuentas individuales y revisa permisos periódicamente. Al cesar una
persona, desactiva su acceso y revisa las sesiones abiertas con el responsable
técnico. La recuperación de credenciales del Maestro requiere intervención
técnica sobre una copia de seguridad y acceso privado al servidor; no existe
un enlace de recuperación automática por correo.

El paquete no contiene contraseñas por defecto y deshabilita el acceso
provisional de desarrollo. No añadas contraseñas universales ni publiques
consultas o hashes que permitan recuperar acceso a terceros.

## Diagnóstico

Revisa `logs/php_errors.log` y los registros Apache/PHP del proveedor.
Comparte solo el error necesario, sin credenciales, documentos ni datos de
socios. No publiques volcados de base ni archivos de sesión.

- Si faltan cambios tras subir: verifica el destino FTP real, no el nombre
  del dominio; comprueba `VERSION.json` y un recurso estático. Recarga la
  extensión de subida si mantiene una ruta anterior.
- Si PHP sigue sirviendo código anterior con archivos correctos: consulta
  al proveedor por OPcache o reinicio del proceso PHP. No dejes una URL
  pública que ejecute comandos de mantenimiento.
- Si hay errores de base: comprueba esquema, permisos y migraciones antes
  de repetir operaciones.
- Si falla la impresión: comprueba permiso, ajustes, ventanas emergentes y
  configuración de la impresora. El navegador realiza la impresión.

## Datos personales y operación

El alojamiento y las copias pueden contener identificación y documentos de
socios. Define quién puede acceder, por qué, durante cuánto tiempo y cómo se
atienden las solicitudes de las personas afectadas. La aplicación no resuelve
automáticamente esas políticas ni certifica su cumplimiento.

Esta edición no habilita demos ni analítica de visitantes. El esquema conserva
tablas técnicas vacías por compatibilidad, pero no se ofrecen sus rutas.
Apache, el proveedor y el CDN de iconos pueden registrar solicitudes bajo sus
propias políticas.

## Comprobar integridad del paquete

Verifica la suma SHA-256 del ZIP frente al archivo `.sha256` entregado junto a
él. Después de extraer, desde la raíz del paquete:

```bash
sha256sum -c MANIFEST.sha256
```

La verificación corresponde al estado original, antes de instalar o actualizar.
Las sumas detectan cambios, pero no son una firma digital ni acreditan por sí
solas la identidad de quien entrega el paquete.
