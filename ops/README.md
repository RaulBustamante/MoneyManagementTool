# Servidor

Cómo se instala, se despliega y se respalda Solvencia en un servidor propio con Ubuntu, nginx, PHP 8.4 y MySQL 8 (D-10, D-12). El dominio no vive en este repo: lo recibe `install.sh` y queda en `/etc/solvencia/site.conf`.

| Archivo | Se instala en | Para qué |
|---|---|---|
| `install.sh` | se corre una vez como root | Usuarios, carpetas, base y usuario de base de datos, `.env` de producción, PHP-FPM, sitio con HTTPS, scripts y cron |
| `deploy.sh` | `/usr/local/sbin/solvencia-deploy` | Despliega `main` desde GitHub; con `--rollback` vuelve al commit y a la PWA anteriores |
| `backup.sh` | `/usr/local/sbin/solvencia-backup` | Respaldo diario de la base, cifrado con llave pública |
| `php-fpm.conf` y `solvencia-php-fpm.service` | `/etc/solvencia/` y systemd | Proceso de PHP propio, con su usuario y `open_basedir` |
| `nginx-site.conf` y `nginx-fastcgi.conf` | `/etc/nginx/` | Sitio con HTTPS, cabeceras de seguridad y límite extra en el inicio de sesión |
| `cron` | `/etc/cron.d/solvencia` | Planificador de Laravel y respaldo diario |

## Dos identidades

- `solvencia-deploy` es dueño del código y de los builds, y no puede leer `api/.env`.
- `solvencia` corre la app (PHP-FPM, artisan y el planificador) y no puede modificar el código.

Root solo ejecuta copias revisadas de los scripts, nunca los del repo.

## Operar

```bash
solvencia-deploy              # desplegar lo último de main
solvencia-deploy --rollback   # volver al despliegue anterior (las migraciones no se deshacen)
solvencia-backup              # respaldar ahora
```

## Respaldos

- Se cifran con la llave pública de `/etc/solvencia/backup-public.asc`. El servidor puede escribirlos, pero no leerlos: la llave privada vive fuera del servidor, en el gestor de secretos del dueño.
- Se guardan 30 días en `/var/backups/solvencia`. La copia fuera del servidor se activa sola cuando existe un remoto de rclone llamado `solvencia-offsite`, creado con el permiso `drive.file`.
- Para restaurar, con la llave privada en otra máquina: `gpg --decrypt solvencia-db-AAAAMMDD-HHMM.sql.gz.gpg | gunzip | mysql <base temporal>`. La prueba de restauración es mensual (TC-035).
