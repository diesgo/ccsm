# Instalación de CCSM

## 1. Requisitos

- Hosting con Apache, `mod_rewrite` y reglas `.htaccess` habilitadas.
- PHP con PDO MySQL, Mbstring y Fileinfo. El instalador admite desde PHP 7.4;
  para producción utiliza una rama PHP con soporte vigente. El paquete se
  verifica con PHP 8.3 y MariaDB en el entorno de preparación.
- MariaDB compatible con el esquema incluido. No se ha certificado este
  paquete contra todas las versiones de MySQL.
- Una base de datos vacía y un usuario propio con acceso a ella y permisos
  para crear tablas, índices y claves foráneas, insertar y actualizar datos.
  Si la base no existe, el instalador necesita permiso para crearla.
- HTTPS y un navegador actualizado con JavaScript.
- Espacio para base de datos, fotos, sesiones, logs y sus copias de seguridad.

Para instalar o actualizar plugins firmados desde Configuración, PHP necesita
también las extensiones `zip` y `sodium`, y permisos de escritura en `plugins/`.
Para utilizar el catálogo oficial se necesita además acceso HTTPS saliente y
`allow_url_fopen`. Estos requisitos son opcionales para la instalación inicial
de CCSM. Consulta [Mantenimiento](MANTENIMIENTO.md) para conocer los pasos y
la alternativa de instalación manual.

No hacen falta Composer, Node.js, Python ni Git en el hosting para instalar.
El ZIP ya contiene los recursos PHP, CSS, JavaScript y fuentes necesarios.

## 2. Preparar el hosting

Crea una carpeta exclusiva y una base vacía. No reutilices la base de otra web.
Conserva las credenciales en un gestor de contraseñas; nunca en un directorio
público ni en un repositorio.

Extrae el ZIP en tu ordenador y sube su contenido, no una carpeta contenedora
extra, con SFTP o FTPS. Activa la visualización de archivos ocultos.

Ejemplo: si la raíz del dominio principal es `/` y CCSM está en `/public2/`,
la copia debe quedar así:

```text
/
  public/                 (web principal, no modificar)
  public2/                (raíz exclusiva de CCSM)
    index.php
    install.php
    .htaccess
    schema_produccion.sql
    config/
    core/
    src/
    public/
      index.php
      install.php
      css/
      js/
      uploads/
```

El `public/` de CCSM está dentro de `public2/`: no es el de la web principal.
La ruta FTP puede ser relativa a la cuenta; no añadas el nombre del dominio
como carpeta si no forma parte de esa ruta.

Configura la raíz documental del subdominio para apuntar a la carpeta de CCSM.
También puede apuntar a su `public/`, dejando el código fuera del área pública.
No muevas los archivos fuera de la estructura del paquete.

Para instalar en una subcarpeta, por ejemplo `https://ejemplo.test/club`,
sube ahí el paquete e indica esa URL en el asistente.

## 3. Permisos de escritura

El proceso PHP necesita escribir en:

- `config/`, para generar configuración y candados.
- `sessions_temp/`, para las sesiones.
- `logs/`, para los errores.
- `public/uploads/socios/` y `public/uploads/productos/`, para las fotos.

Usa los permisos y propietario adecuados a tu proveedor (habitualmente
directorios 755 y archivos 644). No habilites 777 de forma general.
Si falta alguna carpeta, revisa la extracción: el ZIP las incluye.

## 4. Ejecutar el autoinstalador

Abre la URL de la aplicación. Sin `config/config.php`, se redirige al
asistente. También puedes abrir `/install.php` directamente.

El asistente comprueba los requisitos y pide:

1. Host, puerto, base, usuario y contraseña de MariaDB.
2. URL pública o ruta de la aplicación. Comprueba la detección automática.
   Para un subdominio no introduzcas la ruta del sistema de archivos.
3. Nombre, email, usuario y contraseña de Administrador Maestro.
4. Confirmación de que la base es nueva y está vacía.

La contraseña administrativa debe coincidir en los dos campos y tener entre
12 y 72 bytes. Utiliza una contraseña larga, única y almacenada de forma segura.

Al confirmar, se importa `schema_produccion.sql`, se crea el Administrador
Maestro con contraseña cifrada y se generan `config/config.php` y
`config/installed.lock`. Producción queda activada y la demo deshabilitada.
No hay cuentas ni datos de negocio de ejemplo. Los países, géneros, impuestos,
destinos, perfiles base y ajustes son catálogos del sistema.

No importes migraciones adicionales: el esquema ya las incorpora.
La interfaz empieza en español. Puedes añadir otros idiomas después siguiendo
la sección de paquetes de idioma de [Mantenimiento](MANTENIMIENTO.md).

## 5. Finalizar y verificar

1. Retira `install.php` y `public/install.php` del servidor tras el éxito.
   Conserva `config/installed.lock`, `config/config.php` y
   `config/distribution.php`.
2. Abre la raíz: sin sesión debe llevar al formulario sencillo de login.
3. Entra con las credenciales creadas. El Maestro verá Administración.
4. Comprueba categorías, productos, socios, personal y compras.
5. Configura los catálogos y permisos siguiendo el manual.
6. Cierra sesión y verifica que no se accede a secciones internas sin entrar.

Antes de usar datos reales, confirma que `/config/`, `/src/`, `/core/`,
`/logs/`, `/sessions_temp/` y el esquema SQL no se descargan por HTTP.
Si se descargan, detén el despliegue y solicita al proveedor que active las
protecciones Apache. No uses datos reales hasta resolverlo.

## 6. Errores habituales

- **No aparece el instalador:** revisa el destino de subida y la raíz documental.
- **404 o estilos ausentes:** faltan `.htaccess`, `mod_rewrite`, recursos o una
  URL pública correcta. No desactives la autenticación para servir recursos.
- **No se puede conectar:** revisa host, puerto y usuario desde el panel privado.
  No compartas contraseñas en mensajes ni capturas.
- **Base con tablas:** no la vacíes automáticamente. Usa otra base vacía o
  solicita una actualización, no una instalación.
- **Instalación protegida:** existe configuración o candado; no los borres para
  forzar una reinstalación sobre datos existentes.
- **El panel de plugins indica que falta `sodium` o `zip`:** activa las
  extensiones que falten en el PHP del servidor web y recarga el servicio según
  las instrucciones de tu proveedor. El PHP de la terminal puede ser distinto
  del que usa Apache.
- **Fallo a mitad del esquema:** MariaDB no revierte automáticamente los DDL.
  Revisa esa base y utiliza una nueva vacía antes de repetir, conservando los
  archivos necesarios para diagnosticar el fallo.
- **Error 500:** consulta `logs/php_errors.log` y el registro del hosting.
  No actives la visualización pública de errores con datos reales.
- **Login con error de permisos:** revisa el esquema/importación y la tabla
  `user_permission_overrides`.

Consulta también [MANTENIMIENTO.md](MANTENIMIENTO.md).
