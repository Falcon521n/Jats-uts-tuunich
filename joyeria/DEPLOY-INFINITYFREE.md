# Publicar en InfinityFree

1. En el panel de InfinityFree, confirma los datos de MySQL y reemplaza
   `TU_NUEVA_CONTRASEÑA` en `htdocs/config/database.php` por la contraseña
   de esa base de datos.
2. Sube **el contenido de `joyeria/htdocs/`** a la carpeta `htdocs` de tu
   cuenta. No subas `database/` ni `bin/` dentro de la carpeta pública.
3. Si la base de datos está vacía, importa `joyeria/database/schema.sql`
   desde phpMyAdmin. Si ya tiene las tablas del proyecto, ejecuta esta
   actualización en phpMyAdmin para añadir la tercera categoría:

   ```sql
   INSERT IGNORE INTO categories (name, description)
   VALUES ('accesorios', 'Accesorios y complementos para toda ocasión');
   ```

   Las cuentas administrativas, que también gestionan el inventario, se crean
   con `joyeria/bin/create_admin.php`.
4. Selecciona PHP 8.0 o posterior en el panel y verifica que esté habilitado
   PDO MySQL.
5. Abre el dominio HTTPS y comprueba el catálogo, el registro y las imágenes.
   La carpeta `htdocs/uploads/` debe permitir que PHP guarde archivos.

Sube también el archivo oculto `htdocs/.htaccess`: configura las rutas limpias
(por ejemplo, `/acceso` y `/productos`) y las redirecciones desde los nombres
`.php`. La carpeta `config/` ya deniega acceso HTTP a sus archivos. No compartas
ni publiques el archivo `config/database.php` después de añadir la contraseña.
