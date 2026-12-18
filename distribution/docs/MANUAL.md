# Manual de la aplicación CCSM

## Índice

1. Acceso y navegación.
2. Preparar el club.
3. Socios y cuotas.
4. Catálogo e inventario.
5. Proveedores y compras.
6. Dispensario: atención, monedero y venta.
7. Historial, impresión y anulaciones.
8. Informes y resumen.
9. Personal, perfiles y permisos individuales.
10. Configuración, rutina de trabajo y límites.

## 1. Acceso y navegación

Abre la URL de tu instalación. Sin sesión aparece únicamente el login.
Introduce el usuario y la contraseña proporcionados por el administrador.
Si no puedes acceder, contacta con el responsable de esa instalación: no hay
registro público ni recuperación automática de contraseña por email.

Tras entrar, se abre Administración si tienes tareas administrativas asignadas;
en otro caso, Dispensario si tienes permiso de TPV. Una cuenta sin acceso a
ninguna sección recibe un aviso y necesita que el administrador revise sus
permisos.

La cabecera permite pasar de Dispensario a Administración según tus permisos,
y salir. Administración agrupa tareas en:

- **Club:** Socios y Cuotas.
- **Compras:** Compras y Proveedores, si está instalado el plugin.
- **Inventario:** Productos, Categorías y Variedades.
- **Control:** Personal, Roles, Configuración e Informes si está instalado el plugin.

No todas las personas ven todos los enlaces. Esta edición no incluye la
portada comercial, la demo ni su bandeja de contacto.

## 2. Preparar el club

Antes de atender operaciones reales, el Administrador Maestro debe:

1. Revisar Configuración: impresión y margen orientativo.
2. Crear o revisar cuotas antes de asignarlas a socios.
3. Dar de alta categorías y su medida: gramos o unidades.
4. Crear las variedades necesarias.
5. Si está instalado el plugin de compras, registrar proveedores.
6. Crear productos con categoría, PVP, visibilidad y, si se conoce, precio de
   compra. No dupliques el mismo producto por cada proveedor.
7. Registrar las existencias mediante compras, si está instalado el plugin, o indicar el stock inicial en
   la ficha. No hagas ambas cosas para las mismas existencias.
8. Crear cuentas personales y limitar sus permisos.
9. Dar de alta socios activos, sin cargar saldos dos veces.

La aplicación no crea productos ni socios automáticamente. Los perfiles base
incluidos son un punto de partida: revisa sus accesos antes de usarlos.

## 3. Socios y cuotas

En **Club → Socios**, consulta el listado y utiliza las acciones disponibles
para inscribir o editar una ficha. El formulario recoge nombre, apellidos,
identificación, fecha de nacimiento, género, país, cuota, previsión de consumo,
saldo y fotografías/documentos según la pantalla y permisos.

Comprueba los datos antes de guardar. Subir documentos personales requiere que
tu organización tenga una finalidad y base legal apropiadas. No uses datos
reales para pruebas de formación.

La cuota y exención pueden estar restringidas a usuarios con permiso de
edición. En **Club → Cuotas** se mantienen las tarifas y sus importes.
Asignar una cuota no equivale a emitir una factura, domiciliar cobros ni crear
un sistema automático de facturación periódica.

Para recargas habituales utiliza el botón del monedero en el TPV. Modificar
saldo directamente desde la ficha es una acción administrativa y debe reservarse
a personas autorizadas. Desactiva una ficha cuando corresponda sin asumir que
eso borra sus operaciones históricas.

## 4. Catálogo e inventario

### Categorías y variedades

Las categorías agrupan artículos e indican la unidad de medida. Revisa la
distinción entre gramos y unidades antes de registrar compras o ventas.
Puedes asignar iconos a las categorías; el nombre sigue visible en el TPV.
Las variedades permiten clasificar los productos cuando sea necesario.

### Productos

En **Inventario → Productos** crea o edita nombre, categoría, variedad,
PVP, precio de compra opcional, impuesto, stock del dispensario, visibilidad
e imagen, según el formulario.

El PVP es el precio de venta. La orientación calculada a partir del coste y
margen no sustituye una decisión sobre el precio real.

Para aparecer en el catálogo del TPV el producto debe ser visible y tener
stock positivo. Si no aparece, comprueba esas condiciones y la categoría.
Ocultar un artículo no elimina sus compras ni sus ventas.

No cambies la medida de una categoría con histórico sin revisar el efecto:
los informes usan las relaciones actuales del catálogo. Evita correcciones
manuales de stock sin documentar externamente el motivo.

## 5. Proveedores y compras

Esta sección requiere el plugin opcional de compras y proveedores. Sin él,
puedes modificar las existencias desde la ficha del producto, pero ese ajuste
no registra una compra ni genera el mismo movimiento de stock.

### Proveedores

En **Compras → Proveedores**, registra los datos de los distribuidores y
edítalos cuando cambien. El proveedor se elige una sola vez para cada compra.

### Registrar una compra

1. Abre **Compras → Registrar compra**.
2. Selecciona el proveedor.
3. Selecciona el primer artículo. Se muestran su stock y medida, precio de
   compra actual y PVP, además del stock previsto tras la entrada.
4. Introduce precio de compra, cantidad e IVA de la línea.
5. Si necesitas cambiar el precio de venta, rellena **Nuevo PVP**. Vacío
   significa conservar el actual.
6. Usa **Añadir artículo** para más productos del mismo proveedor. Un mismo
   producto no puede repetirse: ajusta su cantidad en la línea existente.
7. Comprueba subtotales, IVA y total conjunto.
8. Pulsa **Confirmar compra completa** y comprueba el historial.

Los artículos por unidades requieren enteros; los gramos admiten dos
decimales. El estado mostrado corresponde a la carga del formulario. Al
confirmar, el servidor consulta y bloquea el stock actual para aplicar la
entrada sin sobrescribir otro incremento concurrente.

El precio de compra del producto se actualiza al coste recibido. El PVP no
cambia salvo indicación explícita. **Usar PVP sugerido** rellena el campo
opcional con coste, margen configurado e IVA; compruébalo antes de confirmar.

El servidor calcula importes por línea redondeando a céntimos y guarda la
cabecera, líneas y movimientos de stock en una única transacción. Si falla
una línea no se guarda la compra a medias. Revisa el mensaje y el formulario
antes de reintentar; si hubo un corte de conexión, consulta primero el historial
para evitar duplicados.

### Historial de compras

Cada compra nueva aparece agrupada con proveedor, fecha, artículos y total.
Despliega el registro para ver precio, cantidad, IVA y totales por línea.
Los registros antiguos sin agrupación se muestran individualmente.
Los filtros por artículo muestran la compra completa cuando coincide una
línea: el total sigue siendo el de toda la compra.

No hay un flujo de aprobación, ni un circuito de devolución o anulación de
compras en esta versión. No registres una venta ficticia para corregir una
compra; pide al responsable que revise la incidencia.

## 6. Dispensario: atención, monedero y venta

El TPV ocupa el espacio de trabajo sin los menús administrativos extensos.

1. Busca y selecciona un socio activo. Comprueba que es la persona correcta.
2. Revisa la ficha, saldo y los datos disponibles.
3. Si necesita saldo, usa **Recargar Monedero**, introduce el importe y
   confirma. Comprueba el nuevo saldo.
4. Busca los artículos por nombre o filtra por categoría.
5. Añádelos a la cesta y revisa cantidades e importes.
6. Comprueba el total a descontar y confirma la retirada.
7. Revisa el resultado antes de atender al siguiente socio.
8. Usa **Limpiar** para quitar la selección y vaciar la cesta.

La venta descuenta stock y saldo prepago. No se admite vender con saldo o
stock insuficiente. Ventas y recargas no requieren aprobación.

La opción de inscribir socios aparece solo con permiso de alta. El historial,
las impresiones y las anulaciones tienen permisos independientes.

Importante: la cesta de venta se procesa por líneas. No tiene la garantía
de transacción conjunta de las compras multilínea. Si una línea falla después
de otras confirmadas, revisa saldo e historial antes de repetir la cesta;
no asumas que toda la venta se ha revertido.

## 7. Historial, impresión y anulaciones

Con permiso de historial puedes consultar las retiradas del socio seleccionado
y las operaciones recientes del TPV. Para intervalos exactos utiliza el plugin
opcional de Informes:
los listados de operaciones del TPV pueden contener fechas anteriores aunque
algún rótulo se refiera a la jornada.

Los tickets y las facturas PDF requieren sus respectivos plugins opcionales.
Una vez instalado el plugin, su botón requiere también el permiso individual
correspondiente y la opción de impresión habilitada en Configuración. El plugin
de facturas necesita la extensión PHP `mbstring`. Consulta la guía de
mantenimiento para instalarlos. Permite las ventanas emergentes para los tickets.
La impresión usa el navegador y la impresora configurada; no integra
automáticamente un dispositivo físico o un sistema fiscal.

**Anular** requiere permiso específico y confirmación. Devuelve la cantidad
al stock y el importe al monedero, y elimina la línea de venta del histórico.
No es una simple marca de cancelación: esta versión no conserva un registro
inmutable de ventas anuladas. Limita este permiso y conserva tus controles
externos de incidencias.

Los comprobantes se orientan a consumos internos. No presupongas que cumplen
los requisitos de facturación o certificación de tu jurisdicción.

## 8. Informes y resumen

Con el plugin de informes instalado y el permiso correspondiente, en
**Control → Informes** se consultan:

- Historial de ventas.
- Ventas agrupadas por producto.
- Ventas agrupadas por socio.
- Historial de compras.

Filtra por fechas, producto y socio o proveedor según el informe.
La fecha final está incluida. Los totales corresponden al filtro completo,
no solo a la página visible; se muestran 50 resultados por página.
Las cantidades en gramos y unidades se presentan separadas.

En Informes una operación es una línea de venta o compra, no una cesta ni
una compra agrupada. Para la compra completa usa la sección Compras.
Las ventas anuladas se eliminan y no aparecen.

El resumen financiero de Administración está reservado al Administrador
Maestro. Es una ayuda operativa basada en registros y relaciones actuales,
no una contabilidad completa ni una auditoría certificada.

## 9. Personal, perfiles y permisos individuales

En **Control → Personal** crea una cuenta por persona: nombre, email, usuario,
contraseña, perfil base y estado de acceso. No compartas la cuenta maestra.

El perfil reúne permisos de consulta, alta y modificación. En cada cuenta
puedes elegir excepciones:

- **Heredar perfil:** usa el valor definido por su perfil.
- **Permitir:** concede ese acceso a esa persona.
- **Denegar:** retira ese acceso aunque el perfil lo conceda.

Existen permisos adicionales para TPV, compras, informes, configuración,
historial, tickets, facturas y anulaciones. Conceder impresión no implica
conceder automáticamente el historial necesario para encontrar operaciones.
Conceder un permiso de alta o edición puede hacer visible el listado de ese
módulo aunque no se haya concedido consulta por separado.

Los perfiles de fábrica conservan reglas históricas: por ejemplo, Compras
dispone de accesos propios, y algunos perfiles heredan anulación a partir
del permiso de editar socios. Comprueba las excepciones para restringir esos
accesos; no deduzcas las facultades solo por el nombre del perfil.

El Administrador Maestro conserva todos los permisos y no puede modificarse
desde la pantalla de personal; su rol también está protegido. Guarda las
credenciales iniciales: los cambios o recuperación de esa cuenta requieren
intervención técnica, no hay un formulario público para restablecerla.

Después de cambiar permisos, verifica con una cuenta de prueba que ve lo
esperado y que una URL no autorizada se deniega. No basta con ocultar enlaces.

No hay aprobaciones ni umbrales automáticos de autorización en esta edición:
el permiso habilita la operación directamente.

## 10. Configuración y rutina de trabajo

En **Control → Configuración** se ajusta el margen orientativo y se habilitan
los plugins de tickets y facturas PDF que estén instalados. El permiso de
consulta no permite guardar cambios.

Al abrir la jornada, comprueba acceso, stock, precios y cuentas del personal.
Durante el trabajo revisa socio y cesta antes de confirmar y evita duplicar
operaciones tras un error de red. Al cerrar, revisa los informes disponibles, las
incidencias y las copias de seguridad; cierra sesión en equipos compartidos.

No se incluye un cierre formal de caja, conciliación bancaria, pago con
tarjeta, envío automático de emails, devolución de compras, aprobación de
operaciones ni bitácora inmutable general. El historial disponible no debe
confundirse con esas funciones.

El titular de la instalación es responsable de los accesos, retención,
seguridad y cumplimiento legal de los datos. Para copias, recuperación y
actualizaciones consulta [MANTENIMIENTO.md](MANTENIMIENTO.md).
