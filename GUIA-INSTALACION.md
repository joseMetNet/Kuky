# Kuky · Instalación de la página, el panel y el blog en BanaHosting

Hosting: **BanaHosting (cPanel)** con el dominio **somoskuky.com**.
Tiempo aproximado: 40 minutos. No hace falta saber programar.

Lo que queda funcionando:
- La página principal, igual a la de Vercel, servida desde el hosting.
- El panel en **https://somoskuky.com/admin/** para cambiar textos, fotos, videos, precios, combos, horarios de las sedes y el número de WhatsApp.
- El blog en **https://somoskuky.com/blog/** con los 3 artículos que ya existen. Si algún día no hay artículos publicados, la sección del blog y el enlace «Blog» del menú desaparecen solos.
- Las reseñas de «¿Ya probaste Kuky?» quedan guardadas en el panel y llegan por correo a info@somoskuky.com y a marianamezanaranjo@gmail.com.
- El tablero de Google Analytics y las palabras clave de Search Console dentro del panel.

> No cambie los registros MX ni TXT del dominio (son los del correo y la verificación de Google Search Console).

---

## 1. Entrar al cPanel
BanaHosting → Área de clientes → **Servicios** → el plan de somoskuky.com → **Login to cPanel**.
En la página de inicio del cPanel, columna derecha, anote la **Shared IP Address**. Se usa en el paso 9. Use esa IP y no la del nombre del servidor (hd-XXXX.banahosting.com): pueden ser distintas.

## 2. Revisar la versión de PHP
cPanel → **Select PHP Version** (o «MultiPHP Manager»).
- Elija **PHP 8.1 o superior** (ideal 8.2 o 8.3).
- Deben estar activas las extensiones `pdo_mysql`, `gd`, `curl`, `mbstring`, `dom`, `exif` y `openssl` (normalmente ya lo están).

## 3. Crear la base de datos
cPanel → **MySQL Database Wizard**.
1. Nombre de la base: `kuky` (cPanel le pone el prefijo del usuario, por ejemplo `abc123_kuky`).
2. Usuario: `kukyweb` con una contraseña fuerte (use el generador). **Anótela.**
3. Privilegios: marque **ALL PRIVILEGES**.

No hay que importar nada: el panel crea sus tablas solo la primera vez.

## 4. Subir los archivos
cPanel → **File Manager** → abra `public_html`.
1. Borre `default.htm` o el `index.html` de bienvenida si existen.
2. **Upload** → suba `kuky-sitio.zip`.
3. Clic derecho en el zip → **Extract**. Deben quedar las carpetas `admin`, `api`, `assets`, `blog`, `privado`, `subidas` y los archivos `index.php`, `index.html`, `.htaccess`, `.user.ini`…
   (Para ver los archivos que empiezan por punto: **Settings** → «Show Hidden Files».)
4. Borre el zip.
5. Verifique que la carpeta `subidas` tenga permisos **755** (clic derecho → Change Permissions).

## 5. El archivo de configuración (fuera de public_html)
En el File Manager vaya a la carpeta de inicio (`/home/SU_USUARIO`, la que está **encima** de `public_html`).
1. Suba allí **`kuky-config.php`** (viene junto a esta guía).
2. Clic derecho → **Edit** y complete:
   - `nombre`: el nombre completo de la base (con prefijo, ej. `abc123_kuky`)
   - `usuario`: el usuario completo (ej. `abc123_kukyweb`)
   - `clave`: la contraseña del paso 3
   - `clave_instalacion`: ya viene con una frase segura; **anótela**, se usa en el paso 10.
3. Guardar.

## 6. Buzón para los avisos de reseñas
cPanel → **Email Accounts** → **Create**.
1. Cree `notificaciones@somoskuky.com` con una contraseña fuerte.
2. En la lista de buzones toque **Connect Devices** junto a ese buzón y anote el **Outgoing Server** (por ejemplo `hd-5110.banahosting.com`) y el puerto **SMTP 465**.
3. En `kuky-config.php`, sección `correo`, ponga:
   - `activo` en `true`
   - `host`: el Outgoing Server
   - `usuario`: `notificaciones@somoskuky.com`
   - `clave`: la contraseña del buzón
   - `para` ya trae `info@somoskuky.com` y `marianamezanaranjo@gmail.com`. Puede agregar o quitar correos.
4. Si los avisos llegan a Spam en Gmail, márquelos como «No es spam» la primera vez.

## 7. Google Analytics dentro del panel
La página ya mide visitas con la etiqueta de Google **GTM-MD4CSZKP** (propiedad G-1LQ9440MGT). Para ver las cifras en el panel:
1. En Google Analytics → **Administrar** → **Detalles de la propiedad**, copie el **ID de la propiedad** (solo números) y póngalo en `ga4 → property_id`.
2. En **Google Cloud Console** (console.cloud.google.com), con la misma cuenta de Google:
   - Cree un proyecto «Kuky» (o use uno existente).
   - **APIs y servicios → Biblioteca**: active **Google Analytics Data API** y **Google Search Console API**.
   - **IAM y administración → Cuentas de servicio → Crear cuenta de servicio** con el nombre `panel-kuky`. No necesita roles.
   - Entre a la cuenta → **Claves → Agregar clave → JSON**. Se descarga un archivo.
3. Suba ese archivo a `/home/SU_USUARIO/` con el nombre `ga4-kuky.json` (fuera de public_html) y revise la ruta en `ga4 → credenciales`.
4. En Google Analytics → **Administrar → Administración de acceso a la propiedad → +** agregue el correo de la cuenta de servicio (termina en `iam.gserviceaccount.com`) con rol **Lector**.
   Si Analytics responde que «no coincide con una cuenta de Google», dé el permiso desde la página de la API `properties.accessBindings.create` (botón «Try this method», rol `predefinedRoles/viewer`).

## 8. Search Console (palabras clave reales)
La propiedad de dominio `somoskuky.com` ya está verificada.
Search Console → **Configuración → Usuarios y permisos → Agregar usuario** con el correo de la cuenta de servicio, permiso **Completo** o **Restringido**.
En `kuky-config.php` ya viene `search_console => 'sc-domain:somoskuky.com'`.

## 9. Apuntar el dominio al hosting
Solo si somoskuky.com todavía no muestra la página del hosting:
- Si el dominio usa los nameservers de BanaHosting, no hay que hacer nada.
- Si el DNS está en otro lugar (Cloudflare u otro), cambie:
  - registro **A** `@` → la Shared IP del paso 1
  - registro **A** o **CNAME** `www` → la misma IP (o `somoskuky.com`)
  - deje `mail` sin proxy (nube gris en Cloudflare).
- Luego, en cPanel → **SSL/TLS Status**, ejecute **AutoSSL** para el candado. Si usa Cloudflare, ponga SSL en «Full».

## 10. Crear el primer usuario del panel
Abra **https://somoskuky.com/admin/**. La primera vez aparece «Crear el administrador»:
1. Escriba la `clave_instalacion` del paso 5.
2. Ponga su nombre, usuario y contraseña (mínimo 10 caracteres, con letras y números).
3. Listo: entra al panel, y los 3 artículos del blog quedan cargados.
Después puede crear más usuarios en **Ajustes → Usuarios**: «Administrador» lo puede todo; «Editor de contenido» cambia la página y el blog, pero no maneja usuarios.

## 11. Revisión final
- https://somoskuky.com/ se ve igual que la de Vercel.
- https://somoskuky.com/blog/ muestra los artículos con el mismo encabezado y pie de la página.
- https://somoskuky.com/sitemap.xml lista la página y los artículos. Envíelo en Search Console → **Sitemaps**.
- https://somoskuky.com/privado/ debe responder «Forbidden» (está protegido).
- Deje una reseña de prueba en la página: debe aparecer en **Clientes → Reseñas** y llegar por correo.

---

### Qué se cambia desde el panel
| Menú | Qué cambia |
|---|---|
| Editar sobre la página | Toque cualquier texto, foto o video sobre la página misma |
| Textos, fotos y videos | Todo lo editable, ordenado por secciones |
| Precios y combos | Precio de cada congelado, combos de cada momento Kuky y valor del domicilio |
| Horarios de las sedes | Apertura y cierre de lunes a sábado y domingo, o «Cerrado». La página calcula sola si cada sede está abierta |
| WhatsApp y contacto | El número de WhatsApp de toda la página y del blog, el correo e Instagram |
| Historial de cambios | Ver y deshacer cualquier cambio |
| Reseñas | Lo que escriben los clientes, con promedio de estrellas, NPS y descarga a Excel |
| Blog | Escribir, programar y publicar artículos con revisión SEO |
| Google Analytics / Palabras clave | Visitas, clics a WhatsApp y a la tienda, y búsquedas en Google |
| Próximamente (bloqueados) | Control de ingreso de personal y Visibilidad de ventas, para activar más adelante |

### Videos
Para que la página cargue rápido, suba videos MP4 de menos de 8 MB, horizontales y sin sonido (la página los reproduce en silencio). El límite del panel es 60 MB.

### Si algo sale mal
- «Falta el archivo de configuración»: `kuky-config.php` no está en `/home/SU_USUARIO/` o tiene otro nombre.
- Error al entrar al panel o página en blanco: revise los datos de la base en `kuky-config.php` (nombre y usuario con prefijo).
- No llegan los correos de reseñas: revise el paso 6 (`activo` en `true`, servidor y contraseña del buzón). Las reseñas igual quedan guardadas en el panel.
- Si la base de datos falla, la página sigue mostrándose con su contenido original.
