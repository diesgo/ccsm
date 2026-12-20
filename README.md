# GreenPower CCSM

GreenPower CCSM es una aplicación de gestión de clubes que puede instalarse de
forma independiente. El sitio dbold.es y CCSM utilizan código, configuración y
bases de datos separados.

## Desarrollo local

1. Copia `config/config.example.php` como `config/config.php`.
2. Configura la conexión a la base de datos local y la URL en `config/config.php`.
3. Crea una base de datos vacía para CCSM e importa o instala su esquema.
4. Mantén fuera de Git las subidas, sesiones, registros y `config/config.php`.

## Alojamiento

Para `ccsm.dbold.es`, configura la raíz documental del subdominio apuntando al
directorio de la aplicación CCSM. Sube allí el contenido de este repositorio y
ejecuta `https://ccsm.dbold.es/install.php`. Configura una base de datos y un
usuario específicos para CCSM; no reutilices las credenciales ni la base de
datos de dbold.es.

Consulta [DESPLIEGUE_PRODUCCION.md](./DESPLIEGUE_PRODUCCION.md) para conocer el
procedimiento completo de instalación y actualización.

## Idiomas de la interfaz

El código fuente admite español, inglés, catalán, alemán y neerlandés mediante
traducciones locales; no necesita ningún servicio de traducción. La descarga
independiente se inicia en español e incluye únicamente el catálogo en español.
El generador de paquetes también crea archivos ZIP de idioma independientes
para inglés, catalán, alemán y neerlandés. Cada cuenta guarda su preferencia de
idioma. Las instalaciones existentes deben aplicar
`migracion_idioma_usuario.sql` antes de desplegar el selector de idioma.

El inicio de sesión, la navegación, las pantallas de socios y productos, el
dispensario, la gestión de categorías y variedades, los tickets y las facturas
cuentan con traducciones locales. Otras secciones y algunos mensajes del
servidor permanecen en español. Los nombres y demás datos introducidos por el
club no se traducen.

El plugin opcional de facturas utiliza la fuente Windows-1252 integrada de FPDF
y requiere la extensión PHP `mbstring`. Se muestra un error en lugar de
corromper los caracteres no compatibles, como emojis o escrituras no latinas.
Los PDF no están etiquetados para accesibilidad.

## SFTP en VS Code

La extensión opcional `Natizyskunk.sftp` permite subir este proyecto mediante
SFTP. Copia `.vscode/sftp.json.example` como `.vscode/sftp.json` y completa el
servidor, el usuario y la ruta remota de la aplicación con los datos de
FileZilla. El ejemplo mantiene desactivada la subida al guardar y excluye la
configuración local y los datos de ejecución. La extensión solicita la
contraseña si no está guardada en su configuración.

## Distribución independiente

Para crear una edición limpia de la aplicación con un inicio de sesión mínimo,
las rutas de demo y contacto desactivadas, un instalador guiado y manuales de
instalación, uso y mantenimiento en español:

```bash
python3 bin/empaquetar.py --output /ruta/fuera-del-repositorio/GreenPower-CCSM.zip
```

Solo se necesita Python 3.9 o posterior en el equipo que genera los paquetes.
El generador utiliza una lista explícita de archivos permitidos para la
ejecución, crea imágenes de sustitución neutras y nunca copia configuración
local, subidas, sesiones, datos de demostración, herramientas de desarrollo ni
ajustes de FTP. Junto al ZIP de la aplicación, que solo incluye español, crea
un ZIP opcional por cada idioma adicional compatible y ZIP independientes para
los plugins de tickets, facturas, informes, compras con proveedores, alertas
de cuotas, control de inventario, auditoría de actividad y copias de seguridad.
Alertas, inventario y auditoría necesitan aplicar su migración antes de usarlos;
la auditoría requiere además activación explícita. El plugin de copias necesita
PHP ZIP con AES-256 y una carpeta privada fuera de la raíz documental. Consulta
la guía de mantenimiento. La aplicación independiente no incluye esas funciones
salvo que se instalen sus plugins. Las instalaciones existentes que conservan los controladores
anteriores mantienen esas funciones. Consulta la guía de mantenimiento incluida
antes de añadir o eliminar un plugin. El paquete firmado de compras está
disponible en el catálogo oficial para instalaciones compatibles.
El generador escribe manifiestos por archivo, metadatos de construcción para el
paquete de la aplicación y sumas de comprobación SHA-256 externas.
Utiliza `--epoch SEGUNDOS` (o `SOURCE_DATE_EPOCH`) para obtener marcas de tiempo
de construcción reproducibles. Se incluyen los cambios del código fuente;
`VERSION.json` identifica el hash del contenido y si el árbol de trabajo tenía
cambios sin confirmar.

El código fuente también contiene una herramienta experimental de firma Ed25519
separada, `bin/firma-paquetes.php`, que requiere la extensión PHP `sodium`.
Puede generar un par de claves, firmar un archivo y verificar una firma; ejecútala
sin argumentos para consultar su uso. Guarda la clave privada en un directorio
accesible únicamente para su propietario (modo 0700), fuera del repositorio y
de la raíz documental web, y conserva una copia de seguridad segura.
La firma se genera por separado del generador de paquetes. La edición
independiente verifica la firma de los plugins instalados desde Configuración
con la clave pública incorporada; rechaza los paquetes sin firma válida.
Consulta la [guía de mantenimiento](distribution/docs/MANTENIMIENTO.md) para
conocer los requisitos, permisos y precauciones de instalación.

En el sitio oficial, la portada pública está en `/inicio`; el inicio de sesión
(`/login`), la demo (`/demo`) y las descargas (`/descargar`) están separados.
la página de descargas enlaza los cuatro ZIP de idioma y sus sumas de
comprobación en `public/descargas/idiomas/`, y los plugins opcionales de
tickets, facturas, informes, compras con proveedores, alertas de cuotas,
control de inventario, auditoría y copias de seguridad, junto con sus sumas y
firmas, en `public/descargas/plugins/`. Los plugins de alertas, inventario y
auditoría requieren una versión compatible y que se aplique la migración
incluida; la auditoría también requiere activación.
El plugin de copias cifra el contenido con AES-256 y no incluye restauración web.
Publicar los paquetes de idioma
no requiere sustituir el ZIP de la aplicación. Cuando la raíz de la aplicación
es la raíz documental, su `.htaccess` dirige `/descargas/` a ese directorio;
conserva las reglas específicas del alojamiento al actualizarlo. Consulta el
[procedimiento de subida y verificación](DESPLIEGUE_PRODUCCION.md#publicar-los-paquetes-de-idioma-de-la-web-oficial).

La portada pública utiliza su propia hoja de estilos y capturas de la demo en
`public/css/sitio/`. Las capturas muestran únicamente datos ficticios de
demostración y la interfaz en español. Incluye ese directorio al desplegar el
sitio oficial; no forma parte del paquete independiente.

Solo el archivo distribuido recibe `config/distribution.php`. Conserva este
marcador en la aplicación instalada. No despliegues el ZIP independiente sobre
el sitio oficial. Consulta [distribution/LEEME.md](distribution/LEEME.md) para
ver la documentación incluida. El instalador es HTML con mejora progresiva: con
JavaScript guía al usuario por el entorno, la conexión, la cuenta y la
revisión; sin JavaScript todas las secciones siguen disponibles en un único
formulario. No se cargan recursos externos.

Comprobaciones de la distribución (las pruebas HTTP utilizan bases de datos
MariaDB temporales y aisladas con la conexión de desarrollo local, nunca sus
tablas de negocio):

```bash
python3 tests/distribucion_paquete.py
python3 tests/distribucion_http.py --archive /ruta/a/GreenPower-CCSM.zip
python3 tests/distribucion_http.py --preview
```

El último comando muestra una URL temporal del instalador y permanece en
ejecución hasta que se interrumpe. Si Playwright está disponible en el equipo
de pruebas, ejecuta `node tests/instalador_browser.js http://127.0.0.1:PORT`
contra esa URL. La misma función exportada `testInstaller(page, base)` puede
ejecutarse en una sesión de Playwright gestionada. Comprueba la validación, la
revisión segura, la disposición móvil, los fallos de conexión y la alternativa
con el script de mejora bloqueado. El servidor CLI de PHP utilizado por estas
pruebas no valida el comportamiento de `.htaccess` en Apache; compruébalo por
separado en el alojamiento de destino antes de utilizar datos reales.
