# Mantenimiento y recuperación

## Copias de seguridad

Realiza una copia antes de actualizar y con la frecuencia que requiera la
actividad. Copia de forma coherente:

- Toda la base MariaDB, incluidos usuarios, permisos y catálogos.
- `public/uploads/`, incluidas fotos de socios y documentos.
- `config/config.php`, configuración privada, candado `installed.lock` y
  marcador `distribution.php`.
- La versión de código instalada y `VERSION.json`.

Conserva las copias cifradas fuera del directorio público, limita su acceso
y define su retención. Prueba la restauración en un entorno aislado.
Un ZIP de código no es una copia de los datos de la instalación.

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
6. Comprueba login, permisos, TPV, compras e informes. Recarga sin caché.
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
