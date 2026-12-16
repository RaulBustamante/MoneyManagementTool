---
type: dev-environment
project: solvencia
updated: 2026-12-10
---

# Entorno local

Cómo está armado el entorno de desarrollo de Solvencia en Windows, cómo comprobarlo y cómo recuperarlo. Es "tipo producción": mismas versiones y reglas que el servidor donde importa, y nada expuesto a la red. Decisión: D-14 en [ARCHITECTURE.md](plan/ARCHITECTURE.md).

## Versiones

| Pieza | Versión | Dónde | Nota |
|---|---|---|---|
| PHP | 8.4.28, NTS x64 | `C:\php84` | `php.ini` de producción con los ajustes de abajo |
| Composer | 2.11 | `C:\php84\composer.phar` (`composer.bat` y `composer` para Git Bash) | Usa siempre el PHP de la misma carpeta |
| Node.js | 26.15 LTS, con npm 11 | `C:\node26` | LTS activo, con soporte hasta abril de 2029 |
| Base de datos | MariaDB 10.4.32 del XAMPP del dueño | `C:\xampp\mysql` | El servidor usa MySQL 8.0: el CI corre las pruebas contra MySQL 8.0 y 8.4 antes de cada despliegue |
| gitleaks | 8.30.1 | `C:\tools\gitleaks` | Revisión de secretos antes de cada commit (D-13, NFR-11) |

- `C:\php84`, `C:\node26`, `%APPDATA%\npm` y `C:\tools\gitleaks` están en el PATH del usuario. Después de instalar hay que reiniciar VS Code y las terminales para que lo tomen.
- Cada descarga se verificó contra el SHA-256 oficial de su sitio (windows.php.net, nodejs.org, getcomposer.org y curl.se).
- El PHP 8.2 propio de XAMPP no se tocó ni está en el PATH.

## PHP: ajustes sobre `php.ini-production`

`C:\php84\php.ini` es `php.ini-production` sin cambios, más este bloque al final (en un ajuste repetido gana el último):

```ini
[PHP]
extension_dir = "C:\php84\ext"
expose_php = Off
memory_limit = 512M
error_reporting = E_ALL & ~E_DEPRECATED
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = "C:\php84\logs\php-errors.log"
upload_max_filesize = 10M
post_max_size = 12M
realpath_cache_size = 4096K
realpath_cache_ttl = 600

extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=sodium
extension=zip
zend_extension=opcache

[Date]
date.timezone = UTC

[curl]
curl.cainfo = "C:\php84\extras\ssl\cacert.pem"

[openssl]
openssl.cafile = "C:\php84\extras\ssl\cacert.pem"

[opcache]
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.save_comments = 1
opcache.validate_timestamps = 1
opcache.revalidate_freq = 0
```

- **Los errores no se muestran, se registran**, también en la consola, como en el servidor. Para ver el detalle de un error de sintaxis: `php -d display_errors=stderr -l archivo.php`. El registro está en `C:\php84\logs\php-errors.log`.
- **OPcache revisa los archivos en cada petición** para que un cambio se vea al instante. En el servidor esa revisión se apaga (`validate_timestamps = 0`).
- **El servidor trabaja en UTC**; la app convierte a la zona del usuario.
- **PHP en Windows no lee los certificados del sistema.** `cacert.pem` es el paquete de Mozilla publicado en curl.se y conviene renovarlo cada pocos meses; sin él fallan las llamadas HTTPS (avisos push, Composer).

## Base de datos

- **Bases:** `solvencia` y `solvencia_test`, con `utf8mb4` y `utf8mb4_unicode_ci`.
- **Cuenta:** `solvencia`, solo para `localhost`, `127.0.0.1` y `::1`. Tiene todos los permisos sobre esas dos bases y ningún permiso global. La contraseña vive en el gestor de secretos del dueño, nunca en git.
- **`my.ini` de XAMPP:** solo se cambiaron dos líneas de `[mysqld]`, y el original quedó respaldado junto a él:
  - `bind-address="127.0.0.1"`: la base no escucha en la red.
  - `max_allowed_packet=64M`: el mismo valor que el MySQL del servidor.
- **Conexión de Laravel:** en local, `DB_CONNECTION=mariadb`; en producción, `mysql`. Las migraciones no usan nada propio de un solo motor.

### Arrancar y detener

Desde el **panel de XAMPP** (Start y Stop de MySQL). El panel detiene MySQL cerrando el proceso, e InnoDB recupera al siguiente arranque todo lo que ya estaba confirmado; se comprobó el 10-dic.

Si se pide un apagado ordenado (`mysqladmin shutdown`), hay que esperar a que termine y no forzarlo. En el visor de eventos de Windows (Aplicación, origen MariaDB) se ve en qué va.

### Si MySQL no arranca o aparece "log sequence number ... is in the future"

La base local solo tiene datos sintéticos, así que se reconstruye en minutos en lugar de repararse:

1. Con MySQL detenido, renombra `C:\xampp\mysql\data` (no lo borres) y copia `C:\xampp\mysql\backup` con el nombre `data`. Es la base de fábrica de XAMPP.
2. Arranca MySQL y vuelve a crear las bases y la cuenta con la contraseña del gestor de secretos:

   ```sql
   CREATE DATABASE solvencia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE solvencia_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'solvencia'@'localhost' IDENTIFIED BY '...';
   CREATE USER 'solvencia'@'127.0.0.1' IDENTIFIED BY '...';
   CREATE USER 'solvencia'@'::1' IDENTIFIED BY '...';
   -- In GRANT, "_" is a wildcard: escape it so only solvencia_test matches.
   GRANT ALL PRIVILEGES ON `solvencia`.* TO 'solvencia'@'localhost', 'solvencia'@'127.0.0.1', 'solvencia'@'::1';
   GRANT ALL PRIVILEGES ON `solvencia\_test`.* TO 'solvencia'@'localhost', 'solvencia'@'127.0.0.1', 'solvencia'@'::1';
   ```

3. Corre las migraciones con datos de ejemplo (`php artisan migrate --seed`, cuando exista `api/`).

## Trabajar en el repo

Una vez por clon, para que el hook de secretos corra antes de cada commit:

```bash
git config core.hooksPath .githooks
```

El hook bloquea el commit si gitleaks encuentra un posible secreto o si hay hojas de cálculo, CSV, PDF, volcados o archivos `.env` en lo que se va a subir. La única excepción es el manual (`app/public/manual-solvencia.pdf`), que se imprime de la guía y no lleva datos personales.

| Para | En `api/` | En `app/` |
|---|---|---|
| Instalar | `composer install` y copiar `.env.example` a `.env` con la contraseña del gestor de secretos | `npm install` |
| Levantar | `php artisan migrate` y `php artisan serve` | `npm run dev` → http://localhost:5173 (pasa las llamadas a la API por un proxy, como en producción, que sirve ambos desde un solo dominio) |
| Probar | `php vendor/bin/pest` (con MySQL arriba; sin MySQL: `DB_CONNECTION=sqlite DB_DATABASE=:memory: php vendor/bin/pest`) y `php vendor/bin/pint --test` | `npm test`, `npm run lint` y `npm run build` |

## Comprobar el entorno

| Comando | Debe decir |
|---|---|
| `php -v` | PHP 8.4.28 (cli) … NTS |
| `php --ini` | `Loaded Configuration File: C:\php84\php.ini` |
| `php -m` | Incluye curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium, zip y Zend OPcache |
| `composer -V` | Composer 2.11 con PHP 8.4.28 |
| `node -v` y `npm -v` | v26.15.0 y 11.x |
| `php artisan db:show` (en `api/`) | MariaDB 10.4.32, base `solvencia` |

El 10-dic se probó de punta a punta con un Laravel 13 de prueba: creó sus tablas en `solvencia_test`, corrió `optimize` y dejó la base vacía.
