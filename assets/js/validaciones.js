/**
 * Validaciones del lado del cliente para TecnoStock.
 * Complementan (no reemplazan) las validaciones obligatorias en PHP.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Validación de Login
    const formLogin = document.getElementById('formLogin');
    if (formLogin) {
        formLogin.addEventListener('submit', (e) => {
            const correo = document.getElementById('correo').value.trim();
            const clave = document.getElementById('clave').value;
            if (!correo || !clave) {
                e.preventDefault();
                alert('Por favor, ingresa tu correo y contraseña.');
            }
        });
    }

    // 2. Validación de Formulario de Producto
    const formProducto = document.getElementById('formProducto');
    if (formProducto) {
        formProducto.addEventListener('submit', (e) => {
            const codigo = document.getElementById('codigo').value.trim();
            const nombre = document.getElementById('nombre').value.trim();
            const categoria = document.getElementById('id_categoria').value;
            const precio = parseFloat(document.getElementById('precio').value);
            const stockActual = parseInt(document.getElementById('stock_actual').value, 10);
            const stockMinimo = parseInt(document.getElementById('stock_minimo').value, 10);

            const errores = [];
            if (!codigo) errores.push('El código es obligatorio.');
            if (!nombre) errores.push('El nombre del producto es obligatorio.');
            if (!categoria) errores.push('Debes seleccionar una categoría.');
            if (isNaN(precio) || precio < 0) errores.push('El precio no puede ser negativo.');
            if (isNaN(stockActual) || stockActual < 0) errores.push('El stock actual no puede ser negativo.');
            if (isNaN(stockMinimo) || stockMinimo < 0) errores.push('El stock mínimo no puede ser negativo.');

            if (errores.length > 0) {
                e.preventDefault();
                alert('Corrige los siguientes campos:\n- ' + errores.join('\n- '));
            }
        });
    }

    // 3. Validación de Movimientos (Entradas / Salidas)
    const formMovimiento = document.getElementById('formMovimiento');
    if (formMovimiento) {
        formMovimiento.addEventListener('submit', (e) => {
            const selectProd = document.getElementById('id_producto');
            const tipo = document.getElementById('tipo').value;
            const cantidad = parseInt(document.getElementById('cantidad').value, 10);

            if (!selectProd.value) {
                e.preventDefault();
                alert('Debes seleccionar un producto.');
                return;
            }

            if (isNaN(cantidad) || cantidad <= 0) {
                e.preventDefault();
                alert('La cantidad debe ser mayor a 0.');
                return;
            }

            if (tipo === 'salida') {
                const opcion = selectProd.options[selectProd.selectedIndex];
                const stockDisponible = parseInt(opcion.getAttribute('data-stock') || '0', 10);
                if (cantidad > stockDisponible) {
                    e.preventDefault();
                    alert(`Stock insuficiente. Stock actual disponible: ${stockDisponible}.`);
                }
            }
        });
    }

    // 4. Validación de Categorías
    const formCategoria = document.getElementById('formCategoria');
    if (formCategoria) {
        formCategoria.addEventListener('submit', (e) => {
            const nombreCat = document.getElementById('nombre_cat').value.trim();
            if (!nombreCat) {
                e.preventDefault();
                alert('El nombre de la categoría es obligatorio.');
            }
        });
    }
});
