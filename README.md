# IkasFabrika · Eskariak

Aplicación web para gestionar las **eskariak** (peticiones de trabajo) entre los departamentos (*sailak*) de la fábrica simulada de ratones: Mekatronika, Robotika, Diseinua, Mekanika e Informatika.

Toda la interfaz está en euskera. Este README está en castellano para el equipo de desarrollo.

## Qué hace

| Función | Detalle |
|---|---|
| **Ataria** | Portal de entrada: elegir entre Eskariak y el panel KPI (enlace configurable con `KPI_URL`). |
| **Eskariak** | Lista con filtros (nire sailari / nik bidaliak / guztiak, por egoera, búsqueda) y vista **Taula** (Kanban). |
| **Eskari berria** | Título, descripción, saila responsable, estazioa, lehentasuna, fechas, dependencias y **eranskinak** (arrastrar y soltar). |
| **Fitxa** | Descripción, eranskinak con vista previa de imágenes, **oharrak** con adjuntos, historial de actividad, cambio de **egoera** y **aurrerapena**. |
| **Plangintza** | Diagrama de **Gantt** de 4/6/10 semanas, agrupado por saila o por estazioa, con línea de hoy, retrasos y dependencias. |
| **Administrazioa** | Alta/edición/desactivación de usuarios y gestión de estazioak. No hay registro público. |

### Reglas de negocio (las de la maqueta aprobada)

- Cada usuario pertenece a **un saila**. Los administradores pueden no tener saila.
- Cualquier usuario con sesión puede **ver** todas las eskariak.
- Un usuario crea eskariak **para otro saila** (no para el suyo).
- Solo el **saila responsable** cambia la egoera y el aurrerapena:
  `Zain → Hasita → Amaituta`, `Hasita ⇄ Blokeatuta` (bloquear exige nota), `Amaituta → Hasita` (reabrir).
- El **saila solicitante** puede **ezeztatu** (cancelar) mientras está en `Zain`, y editar los datos mientras está en `Zain`.
- Oharrak y adjuntos: solo el saila solicitante y el responsable.
- Lehentasunak: Baxua, Normala, Altua, Premiazkoa.

## Decisiones técnicas

- **Laravel 13 + Blade, sin framework de JavaScript.** Todo se renderiza en servidor (también el Gantt), así que funciona sin JS; el JS (`resources/js/app.js`) solo mejora: arrastrar ficheros, vista previa, confirmaciones. Menos dependencias = menos mantenimiento para un equipo de clase.
- **Lógica en un servicio** (`app/Services/EskariaZerbitzua.php`) y **permisos en una Policy** (`app/Policies/EskariaPolicy.php`). Los controladores solo validan y delegan. Los estados son un `enum` con sus transiciones (`app/Enums/Egoera.php`).
- **Historial unificado**: tabla `jarduerak` (creación, cambios de egoera, aurrerapena, oharrak, ediciones). Así la fitxa muestra una sola línea temporal.
- **Ficheros fuera de la base de datos y fuera de `public/`**: se guardan en `storage/app/private` con nombre aleatorio y se sirven por un controlador que exige sesión. Solo JPEG/PNG/GIF/WebP se muestran en línea; el resto se descarga como `application/octet-stream` con `nosniff`. SVG no se admite (puede contener scripts). Límite: 10 MB por fichero, 10 ficheros (configurable en `config/eskariak.php`).
- **Seguridad**: login con límite de intentos, sesiones cifradas, cookies `Secure` en producción, CSRF, validación con Form Requests, cabeceras CSP (scripts solo con nonce), `X-Frame-Options`, HSTS, HTTPS forzado en producción. Fuentes tipográficas servidas desde el propio servidor (sin CDNs externos).
- **Datos reales vs. de prueba**: el seeder por defecto solo crea los 5 sailak reales. Las **estazioak** no se siembran porque el plan de la línea aún no es definitivo: se gestionan desde Administrazioa. Hay un seeder de **datos de prueba** (`ProbaDatuakSeeder`) claramente marcado con `PROBA`, que se niega a ejecutarse en producción.

## Modelo de datos

```
sailak (id, kodea, izena)
users (id, name, email, password, saila_id → sailak, rola [kidea|admin], aktibo, azken_saioa)
estazioak (id, izena, ordena, aktibo)
eskariak (id, izenburua, deskribapena, eskatzaile_saila_id, arduradun_saila_id, sortzailea_id,
          estazioa_id, egoera, lehentasuna 1-4, hasiera_data, muga_data, aurrerapena 0-100, itxiera_data)
eskari_mendekotasunak (eskaria_id, aurrekoa_id)          -- dependencias para el Gantt
jarduerak (id, eskaria_id, user_id, mota, egoera_aurrekoa, egoera_berria, aurrerapena, testua)
eranskinak (id, eskaria_id, jarduera_id?, user_id, jatorrizko_izena, bidea, mime, tamaina)
```

El esquema es **provisional**: se cambia con nuevas migraciones en `database/migrations`.

## Puesta en marcha con Docker (recomendado)

Servicios: `web` (nginx con HTTPS), `app` (PHP-FPM 8.3), `db` (MariaDB 11.4) y `phpmyadmin`.
La base de datos no expone puertos; phpMyAdmin solo escucha en `127.0.0.1`.

```bash
git clone https://github.com/aimar881/ikasfabrika-eskariak.git
cd ikasfabrika-eskariak

cp .env.example .env
# Editar .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://<servidor>,
# SESSION_SECURE_COOKIE=true y contraseñas fuertes en DB_PASSWORD y DB_ROOT_PASSWORD.

# Clave de la aplicación (pegar el resultado en APP_KEY del .env)
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show

# Certificado HTTPS (autofirmado; sustituir por el del centro cuando exista)
scripts/sortu-ziurtagiria.sh eskariak.ikastetxea.eus

docker compose up -d --build

# Primer administrador
docker compose exec app php artisan eskariak:erabiltzailea --admin
```

Al arrancar, el contenedor `app` cachea la configuración, ejecuta las migraciones y crea los 5 sailak (desactivable con `AUTO_MIGRATE=false`). Después, el administrador da de alta al resto de usuarios desde **Administrazioa**.

### Puertos (conflicto con XAMPP, Apache, IIS…)

Por defecto `web` usa los puertos **80** y **443** del equipo. Si ya están ocupados (típico en Windows con XAMPP/Apache o IIS), `docker compose up` falla con *port is already allocated*. Cambia los puertos en `.env`:

```dotenv
HTTP_PORT=8080
HTTPS_PORT=8443
APP_URL=https://localhost:8443
```

y vuelve a arrancar con `docker compose up -d`. La redirección de HTTP a HTTPS usa automáticamente `HTTPS_PORT`, así que `http://localhost:8080` lleva a `https://localhost:8443`. El navegador avisará del certificado autofirmado: es normal en local.

### Windows

- Usa **Docker Desktop** (con WSL 2) y ejecuta los comandos en **Git Bash** o en WSL.
- `scripts/sortu-ziurtagiria.sh` funciona en Git Bash (desactiva la conversión de rutas de MSYS). Si no tienes `openssl`, ejecútalo dentro de WSL.

### phpMyAdmin

Solo accesible desde el propio servidor. Desde tu equipo, con un túnel SSH:

```bash
ssh -L 8081:127.0.0.1:8081 usuario@servidor
# y abrir http://localhost:8081  (usuario y contraseña de DB_USERNAME / DB_PASSWORD)
```

### Actualizar

```bash
git pull
docker compose up -d --build
```

## Despliegue en Proxmox (VM detrás del firewall)

1. VM Debian/Ubuntu con Docker Engine y el plugin Compose.
2. Clonar el repositorio y seguir los pasos de Docker.
3. **Firewall del centro**: abrir hacia fuera solo **443** (y 80, que redirige a 443) hacia esta VM. No exponer 3306 ni 8081.
4. **Certificado**: copiar el certificado y la clave del centro en `docker/nginx/certs/eskariak.crt` y `eskariak.key` y reiniciar `web`.
5. Si hay un proxy inverso delante, añadir su IP a `TRUSTED_PROXIES` para que Laravel vea la IP real y el HTTPS.
6. **Copias de seguridad** (que deben entrar en las copias de Proxmox):
   - Volumen `eskariak_dbdata` (MariaDB), o mejor un volcado diario:
     `docker compose exec db sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" --single-transaction eskariak' > eskariak-$(date +%F).sql`
   - Volumen `eskariak_storage` (eranskinak, en `storage/app/private`).
   - El fichero `.env` (contiene `APP_KEY`: sin ella no se pueden descifrar las sesiones).

## Desarrollo local (sin Docker)

Requisitos: PHP 8.3 con `pdo_sqlite`, `intl`; Composer; Node 22.

```bash
composer install && npm install
cp .env.example .env
# En .env: DB_CONNECTION=sqlite y comentar DB_HOST/DB_DATABASE (usa database/database.sqlite)
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=ProbaDatuakSeeder   # datos de PRUEBA (opcional)
composer run dev                                  # servidor + Vite
```

Usuarios de prueba: `admin@proba.test`, `mekatronika@proba.test`, `robotika@proba.test`… contraseña `proba-pasahitza-1`.

## Tests y calidad

```bash
php artisan test        # 44 tests: login, permisos por saila, transiciones de egoera, ficheros, admin, Gantt
vendor/bin/pint         # estilo de código
```

GitHub Actions ejecuta los tests, Pint y un arranque completo con Docker Compose en cada PR.

## Estructura

```
app/Enums            Egoera, Lehentasuna, Rola, JardueraMota
app/Models           Saila, User, Eskaria, Jarduera, Eranskina, Estazioa
app/Policies         EskariaPolicy (quién puede hacer qué)
app/Services         EskariaZerbitzua (lógica), Gantt (cálculos del diagrama)
app/Http             Controladores, Form Requests y middleware (cabeceras de seguridad, usuario activo, admin)
resources/views      Vistas Blade (componentes en views/components)
lang/eu              Mensajes de validación y autenticación en euskera
docker/              Dockerfile, nginx y PHP
```

## Pendiente / próximas fases

- Notificaciones (correo) al saila responsable cuando llega una eskari nueva.
- Lista definitiva de estazioak (cuando se cierre el plan de la línea).
- Integración del portal con la aplicación KPI.
