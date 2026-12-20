# GreenPower CCSM — aplicación instalable

Este paquete es la aplicación de gestión del club, no la web oficial ni una
demo. Antes de instalar no contiene credenciales, usuarios, socios, productos,
ventas, compras, fotos personales ni sesiones. El instalador crea únicamente
la cuenta de Administrador Maestro que tú elijas y los catálogos de sistema.

## Empieza aquí

1. Lee [INSTALACION.md](docs/INSTALACION.md).
2. Extrae el ZIP y sube su contenido a una carpeta exclusiva de la aplicación,
   incluidos los archivos ocultos `.htaccess`.
3. Abre la URL de esa carpeta: se mostrará el autoinstalador.
4. Instala sobre una base vacía, con tus propias credenciales.
5. Retira los dos accesos al instalador y accede con tu cuenta.

Una vez instalado, abrir la aplicación sin sesión lleva a `/login`: solo
usuario, contraseña y botón Entrar. No hay portada comercial, acceso a demo
ni formulario de contacto. Tras identificarte accedes a Administración o al
Dispensario según tus permisos.

La aplicación recién instalada está en español. Los paquetes de idioma
opcionales se distribuyen por separado; consulta
[Mantenimiento](docs/MANTENIMIENTO.md) para añadirlos después.
Compras y proveedores, tickets, facturas, informes, auditoría, alertas de
cuotas, control de inventario y copias de seguridad son plugins opcionales;
consulta la misma guía antes de instalarlos. El plugin de copias requiere PHP
ZIP con AES-256 y almacena los archivos cifrados fuera del directorio público.

## Documentación incluida

- [Instalación y primera puesta en marcha](docs/INSTALACION.md).
- [Manual de la aplicación](docs/MANUAL.md).
- [Mantenimiento, actualizaciones y recuperación](docs/MANTENIMIENTO.md).
- [Componentes de terceros y sus licencias](docs/TERCEROS.md).

Cada documento está también en HTML, junto al Markdown, para abrirlo en el
navegador y, si se desea, imprimirlo o guardarlo como PDF.

## Identificación y precauciones

`VERSION.json` identifica el código y la fecha de construcción.
`MANIFEST.sha256` contiene las huellas de los archivos del paquete.
No se incluye una contraseña universal. El acceso provisional de desarrollo
no funciona en esta edición.

No subas este paquete encima de la web oficial ni de otra instalación sin
copia de seguridad y revisión previa. No contiene las migraciones históricas:
el instalador usa el esquema completo actualizado solo para instalaciones
nuevas. Para actualizaciones solicita las migraciones de la versión de origen.

Los datos permanecen en tu servidor; esta edición no envía analítica de uso
a la web oficial. Algunas pantallas cargan iconos Font Awesome desde un CDN
y una imagen ausente en el TPV puede intentar cargar un marcador externo.
No se ofrece garantía de funcionamiento completamente sin conexión.

La aplicación facilita la gestión interna; no sustituye las obligaciones
legales, de protección de datos, fiscales o contables de cada instalación.
