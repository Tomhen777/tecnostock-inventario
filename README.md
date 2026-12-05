# TecnoStock - Sistema de Inventario Web

Aplicación web desarrollada en **PHP 8 + PDO**, **MySQL**, **HTML5 + Bootstrap 5** y **JavaScript** (sin frameworks complejos) para la gestión de catálogo de productos y control de entradas y salidas de inventario.

## Estructura del proyecto

```text
tecnostock/
├── assets/
│   ├── css/styles.css          # Estilos propios
│   └── js/validaciones.js      # Validaciones del lado del cliente
├── config/
│   └── db.php                  # Conexión PDO a MySQL
├── docs/
│   └── analisis_y_pruebas.md   # Análisis de requerimientos, reglas y casos de prueba
├── includes/
│   ├── auth.php                # Verificación de sesión activa
│   ├── header.php              # Cabecera HTML5 + Navbar Bootstrap
│   └── footer.php              # Pie de página + carga de JS
├── sql/
│   └── database.sql            # Script SQL (tablas, relaciones, restricciones y datos)
├── index.php                   # Panel principal y alertas de stock bajo
├── login.php                   # Inicio de sesión
├── logout.php                  # Cierre de sesión
├── productos.php               # Listado, búsqueda y desactivación lógica
├── producto_form.php           # Registro y edición de productos
├── movimientos.php             # Registro de entradas/salidas e historial
└── categorias.php              # Gestión de categorías
```

## Instalación en XAMPP (Windows)

1. Copia la carpeta `tecnostock` dentro de `C:\xampp\htdocs\` (debe quedar `C:\xampp\htdocs\tecnostock\`).
2. Abre el **Panel de Control de XAMPP** e inicia **Apache** y **MySQL**.
3. Abre `http://localhost/phpmyadmin` en tu navegador.
4. Ve a la pestaña **Importar**, selecciona el archivo `sql/database.sql` y haz clic en **Importar** (esto creará la base de datos `tecnostock_db`, sus 4 tablas y los datos de prueba).
5. Ingresa en tu navegador a: `http://localhost/tecnostock/`

## Credenciales de acceso por defecto

- **Correo:** `admin@tecnostock.cl`
- **Contraseña:** `password`
