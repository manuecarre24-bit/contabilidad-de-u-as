# Estudio de Uñas — Panel de Administración

Aplicación web local para reemplazar el facturero físico: registra ventas con
reparto automático 30% negocio / 70% trabajadora, controla egresos diarios de
insumos, costos fijos mensuales, y calcula la utilidad neta real — todo detrás
de un login.

## 1. Instalar y ubicar el proyecto

1. Instala **XAMPP** (https://www.apachefriends.org) si no lo tienes.
2. Copia toda esta carpeta `unas_studio` dentro de:
   - Windows: `C:\xampp\htdocs\unas_studio`
   - Mac: `/Applications/XAMPP/htdocs/unas_studio`

## 2. Crear la base de datos

1. Abre el **Panel de control de XAMPP** y enciende **Apache** y **MySQL**.
2. Ve a `http://localhost/phpmyadmin`.
3. Haz clic en la pestaña **Importar** → elige el archivo `database.sql` de esta
   carpeta → **Continuar**. Esto crea la base `unas_studio` con todas las
   tablas y un usuario administrador de ejemplo.

## 3. Verificar la conexión

Abre `config.php` y confirma que coincide con tu instalación de XAMPP
(por defecto XAMPP usa usuario `root` sin contraseña, que ya está configurado):

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'unas_studio');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## 4. Entrar al sistema

1. Ve a `http://localhost/unas_studio`.
2. Ingresa con el usuario de ejemplo:
   - **Usuario:** `admin`
   - **Contraseña:** `admin123`
3. **Importante:** cambia esta contraseña cuanto antes. La forma más simple
   es generar un nuevo hash y actualizarlo en phpMyAdmin:
   - Crea un archivo temporal `hash.php` con:
     ```php
     <?php echo password_hash('TU_NUEVA_CLAVE', PASSWORD_DEFAULT);
     ```
   - Ábrelo en el navegador, copia el texto que empieza por `$2y$...`.
   - En phpMyAdmin, edita la fila del usuario `admin` en la tabla `usuarios`
     y pega ese texto en la columna `password_hash`.
   - Borra el archivo `hash.php` después de usarlo.

## 5. Trabajadoras

Por defecto se crean 3 trabajadoras genéricas ("Trabajadora 1, 2 y 3"), cada
una con un color identificador que se usa en las tablas de ventas. Para
ponerles su nombre real, edita la tabla `trabajadoras` desde phpMyAdmin (o
pídeme que agregue una pantalla de administración para esto).

## Estructura del proyecto

```
unas_studio/
├── config.php            → credenciales de conexión a MySQL
├── database.sql          → esquema completo + datos iniciales
├── login.php / logout.php
├── index.php              → dashboard principal
├── ventas.php             → registro de servicios + reparto automático
├── egresos.php            → compras diarias de insumos
├── costos_fijos.php       → gastos mensuales fijos + utilidad neta
├── includes/
│   ├── auth.php           → protege las páginas (exige sesión activa)
│   ├── functions.php      → formato de moneda, helpers
│   ├── header.php / footer.php
└── assets/
    ├── css/style.css
    └── js/ventas.js       → vista previa en vivo del cálculo 30/70
```

## Notas de seguridad

- Las contraseñas se guardan con `password_hash()` (bcrypt), nunca en texto
  plano.
- Todas las consultas SQL usan sentencias preparadas (PDO) para evitar
  inyección SQL.
- El reparto 30/70 se recalcula siempre en el servidor al guardar, nunca se
  confía en el cálculo hecho en el navegador.
- La sesión se cierra sola tras 60 minutos de inactividad.
