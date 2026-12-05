# Análisis, Requerimientos y Pruebas – TecnoStock

## 1. Análisis y Requerimientos

- **Problema:** TecnoStock registra actualmente su inventario en una planilla, generando códigos duplicados, errores en las cantidades disponibles y poca claridad del stock real.
- **Alcance:** Aplicación web local (XAMPP) para centralizar el catálogo de productos, administrar categorías y controlar entradas/salidas de existencias.
- **Actor principal:** Encargado de inventario (administra productos, categorías y movimientos).

### Requerimientos Funcionales
1. **RF1 – Inicio de sesión:** Autenticación de usuario registrado mediante correo y clave encriptada (`password_verify`).
2. **RF2 – Registro de productos:** Alta de productos con código único, nombre, categoría, descripción, precio, stock actual y stock mínimo.
3. **RF3 – Consulta y búsqueda:** Listado de productos con filtro por código, nombre, categoría y estado.
4. **RF4 – Edición de productos:** Modificación de datos y precios manteniendo la unicidad del código.
5. **RF5 – Desactivación lógica:** Desactivar productos discontinuados sin eliminar físicamente registros con historial.
6. **RF6 – Movimientos de inventario:** Registro de entradas y salidas con actualización automática de stock mediante transacciones PDO.
7. **RF7 – Alerta de stock bajo:** Indicador visual en el panel principal y catálogo cuando `stock_actual < stock_minimo`.

### Reglas de Negocio Implementadas
- Código de producto único (`UNIQUE` en MySQL + validación previa en PHP).
- Precio, stock actual, stock mínimo y cantidad de movimiento no negativos (`CHECK` en MySQL + validación en JS y PHP).
- Todo movimiento registra fecha/hora, tipo, cantidad, producto y usuario responsable.
- Una salida no puede dejar el stock bajo cero (validación en JS + bloqueo transaccional en PHP).
- Los productos no se eliminan físicamente; se desactivan (`estado = 0`).

---

## 2. Casos de Prueba (Flujos Normales, Errores y Límites)

| ID | Caso de Prueba | Datos de Entrada | Resultado Esperado |
|----|----------------|------------------|--------------------|
| CP-01 | Inicio de sesión válido | `admin@tecnostock.cl` / `password` | Redirige a `index.php` con sesión iniciada. |
| CP-02 | Inicio de sesión inválido | Clave errónea | Muestra mensaje de credenciales incorrectas sin exponer detalles técnicos. |
| CP-03 | Registro de producto nuevo | Código `TEC-010`, precio `5990`, stock `10`, mín `3` | Se guarda en MySQL y aparece en el catálogo. |
| CP-04 | Código duplicado | Código existente `TEC-001` | PHP rechaza el registro y muestra alerta de código repetido. |
| CP-05 | Valores negativos | Precio `-100` o stock `-5` | JS y PHP bloquean el envío con mensaje de error. |
| CP-06 | Entrada de inventario | Producto `TEC-002` (stock 4), entrada `10` | Stock sube a `14` y desaparece la alerta de stock bajo (mín. 8). |
| CP-07 | Salida mayor al stock (Límite) | Producto `TEC-004` (stock 3), salida `5` | JS/PHP bloquean la operación; el stock permanece en `3`. |
| CP-08 | Desactivación lógica | Desactivar `TEC-005` | Pasa a estado `Desactivado` (`estado = 0`) conservando sus movimientos. |
