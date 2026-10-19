document.addEventListener('DOMContentLoaded', function () {
    const contenedor = document.getElementById('lineas-compra');
    if (!contenedor) return;
    const productos = new Map(window.COMPRA_PRODUCTOS.map(producto => [String(producto.id_producto), producto]));
    const moneda = valor => valor.toLocaleString('es-ES', { style: 'currency', currency: 'EUR' });
    const numero = valor => valor.toLocaleString('es-ES', { maximumFractionDigits: 2 });
    const campo = (linea, nombre) => linea.querySelector(`[data-campo="${nombre}"]`);

    function actualizar() {
        let subtotalCompra = 0;
        let totalCompra = 0;
        const lineas = [...contenedor.children];
        document.getElementById('cantidad-lineas').value = lineas.length;
        const seleccionados = lineas.map(linea => campo(linea, 'producto_id').value);
        lineas.forEach((linea, indice) => {
            linea.querySelector('.titulo-linea').textContent = `Artículo ${indice + 1}`;
            linea.querySelector('.quitar-linea').disabled = lineas.length === 1;
            linea.querySelectorAll('[data-campo]').forEach(input => {
                const nombre = input.dataset.campo;
                input.id = `linea-${indice}-${nombre}`;
                if (nombre !== 'margen') input.name = `lineas[${indice}][${nombre}]`;
                linea.querySelector(`[data-label="${nombre}"]`).htmlFor = input.id;
            });
            const selector = campo(linea, 'producto_id');
            [...selector.options].forEach(opcion => {
                opcion.disabled = opcion.value !== '' && opcion.value !== selector.value && seleccionados.includes(opcion.value);
            });
            selector.setCustomValidity(selector.value && seleccionados.filter(id => id === selector.value).length > 1
                ? 'El producto ya está incluido en otra línea.' : '');
            const producto = productos.get(selector.value);
            linea.querySelector('.estado-producto').classList.toggle('d-none', !producto);
            const gramos = producto && Number(producto.servicio_id) === 1;
            const unidad = gramos ? 'g' : 'ud';
            linea.querySelector('[data-label="pcm"]').textContent = `Precio de compra (€/${unidad}) *`;
            linea.querySelector('[data-label="unidades"]').textContent = `Cantidad (${unidad}) *`;
            const cantidadInput = campo(linea, 'unidades');
            cantidadInput.step = gramos ? '0.01' : '1';
            cantidadInput.min = gramos ? '0.01' : '1';
            const cantidad = Number(cantidadInput.value) || 0;
            if (producto) {
                linea.querySelector('[data-estado="stock"]').textContent = `${numero(Number(producto.dispensario))} ${unidad}`;
                linea.querySelector('[data-estado="precio"]').textContent = producto.precio_compra === null ? 'Sin registrar' : moneda(Number(producto.precio_compra));
                linea.querySelector('[data-estado="pvp"]').textContent = moneda(Number(producto.pvp));
                linea.querySelector('[data-estado="previsto"]').textContent = `${numero(Number(producto.dispensario) + cantidad)} ${unidad}`;
            }
            const costeCentimos = Math.round((Number(campo(linea, 'pcm').value) || 0) * 100);
            const cantidadCentimos = Math.round(cantidad * 100);
            const subtotal = Math.round(costeCentimos * cantidadCentimos / 100);
            const total = Math.round(subtotal * (100 + Number(campo(linea, 'iva').value)) / 100);
            linea.querySelector('.total-linea').textContent = moneda(total / 100);
            subtotalCompra += subtotal;
            totalCompra += total;
        });
        document.getElementById('subtotal-compra').textContent = moneda(subtotalCompra / 100);
        document.getElementById('iva-compra').textContent = moneda((totalCompra - subtotalCompra) / 100);
        document.getElementById('total-compra').textContent = moneda(totalCompra / 100);
    }

    function agregar(datos = {}) {
        const linea = document.getElementById('plantilla-linea').content.firstElementChild.cloneNode(true);
        if (datos && typeof datos === 'object') {
            ['producto_id', 'pcm', 'unidades', 'iva', 'pvp_nuevo'].forEach(nombre => {
                if (typeof datos[nombre] === 'string' || typeof datos[nombre] === 'number') campo(linea, nombre).value = datos[nombre];
            });
        }
        campo(linea, 'producto_id').addEventListener('change', () => {
            const producto = productos.get(campo(linea, 'producto_id').value);
            campo(linea, 'pcm').value = producto && producto.precio_compra !== null ? producto.precio_compra : '';
            campo(linea, 'pvp_nuevo').value = '';
            actualizar();
        });
        linea.addEventListener('input', actualizar);
        linea.addEventListener('change', actualizar);
        linea.querySelector('.quitar-linea').addEventListener('click', () => {
            linea.remove();
            actualizar();
        });
        linea.querySelector('.sugerir-pvp').addEventListener('click', () => {
            const coste = campo(linea, 'pcm');
            const margen = campo(linea, 'margen');
            if (!coste.reportValidity() || !margen.reportValidity() || margen.value === '') return;
            const sugerido = Number(coste.value) * (1 + Number(margen.value) / 100) * (1 + Number(campo(linea, 'iva').value) / 100);
            campo(linea, 'pvp_nuevo').value = sugerido.toFixed(2);
            campo(linea, 'pvp_nuevo').reportValidity();
        });
        contenedor.appendChild(linea);
        actualizar();
    }

    document.getElementById('agregar-linea').addEventListener('click', () => {
        agregar();
        campo(contenedor.lastElementChild, 'producto_id').focus();
    });
    const iniciales = window.COMPRA_LINEAS.length ? window.COMPRA_LINEAS : [{}];
    iniciales.forEach(agregar);
});
