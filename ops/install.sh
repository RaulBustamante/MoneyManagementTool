#!/usr/bin/env bash
# Solvencia · first-time server setup (D-10). Run once as root:  bash ops/install.sh <domain>
# Idempotent: running it again keeps existing users, database, .env and certificate.
# Identities: solvencia-deploy owns the code and the builds and cannot read api/.env;
# solvencia runs the app (PHP-FPM, artisan, scheduler) and cannot modify the code.
set -euo pipefail

main() {
  local DOMAIN=${1:?usage: install.sh <domain>}
  local APP=/var/www/solvencia
  local REPO=https://github.com/RaulBustamante/MoneyManagementTool.git
  local OPS="$APP/ops"
  umask 022
  cd /

  # 1. Users and directories.
  id solvencia >/dev/null 2>&1 || useradd --system --home-dir /var/lib/solvencia --create-home --shell /usr/sbin/nologin solvencia
  id solvencia-deploy >/dev/null 2>&1 || useradd --system --home-dir /var/lib/solvencia-deploy --create-home --shell /usr/sbin/nologin solvencia-deploy
  install -d -o solvencia -g solvencia -m 750 /var/lib/solvencia/tmp /var/log/solvencia
  install -d -o root -g root -m 700 /var/log/solvencia-root /var/backups/solvencia
  install -d -o root -g root -m 755 /etc/solvencia /var/www/letsencrypt-solvencia
  printf 'DOMAIN=%s\n' "$DOMAIN" > /etc/solvencia/site.conf

  # 2. Code.
  if [ ! -d "$APP/.git" ]; then
    install -d -o solvencia-deploy -g solvencia-deploy -m 755 "$APP"
    sudo -u solvencia-deploy -H git clone --quiet "$REPO" "$APP"
  fi
  chgrp solvencia "$APP/api" && chmod 750 "$APP/api"
  chown -R solvencia:solvencia "$APP/api/storage" "$APP/api/bootstrap/cache"
  chmod -R u+rwX,g+rX,o-rwx "$APP/api/storage" "$APP/api/bootstrap/cache"

  # 3. Database: its own user with rights only on its own schema (D-10), reached through the local socket.
  if [ ! -s "$APP/api/.env" ]; then
    local db_password; db_password=$(openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c 32)
    mysql --defaults-file=/etc/mysql/debian.cnf <<SQL
CREATE DATABASE IF NOT EXISTS solvencia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'solvencia'@'localhost' IDENTIFIED BY '${db_password}';
ALTER USER 'solvencia'@'localhost' IDENTIFIED BY '${db_password}';
GRANT ALL PRIVILEGES ON solvencia.* TO 'solvencia'@'localhost';
FLUSH PRIVILEGES;
SQL
    # 4. Production environment, readable only by the app user (D-07).
    install -o solvencia -g solvencia -m 600 /dev/null "$APP/api/.env"
    sed -e "s#^APP_ENV=.*#APP_ENV=production#" \
        -e "s#^APP_DEBUG=.*#APP_DEBUG=false#" \
        -e "s#^APP_URL=.*#APP_URL=https://${DOMAIN}#" \
        -e "s#^LOG_LEVEL=.*#LOG_LEVEL=warning#" \
        -e "s#^DB_CONNECTION=.*#DB_CONNECTION=mysql#" \
        -e "s#^DB_HOST=.*#DB_HOST=localhost#" \
        -e "s#^DB_PASSWORD=.*#DB_PASSWORD=${db_password}#" \
        -e "s#^QUEUE_CONNECTION=.*#QUEUE_CONNECTION=sync#" \
        -e "s#^MAIL_MAILER=.*#MAIL_MAILER=array#" \
        -e "s#^SANCTUM_STATEFUL_DOMAINS=.*#SANCTUM_STATEFUL_DOMAINS=${DOMAIN}#" \
        -e "s#^FRONTEND_URL=.*#FRONTEND_URL=https://${DOMAIN}#" \
        "$APP/api/.env.example" > "$APP/api/.env"
    unset db_password
  fi

  # 5. Dedicated PHP-FPM master, like the other apps on this server.
  install -o root -g root -m 644 "$OPS/php-fpm.conf" /etc/solvencia/php-fpm.conf
  install -o root -g root -m 644 "$OPS/solvencia-php-fpm.service" /etc/systemd/system/solvencia-php-fpm.service
  systemctl daemon-reload
  systemctl enable --now solvencia-php-fpm

  # 6. Site: HTTP first for the certificate, then HTTPS.
  install -o root -g root -m 644 "$OPS/nginx-fastcgi.conf" /etc/nginx/snippets/solvencia-fastcgi.conf
  local site=/etc/nginx/sites-available/${DOMAIN}.conf
  if [ ! -s "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]; then
    sed -n '/# BEGIN HTTP/,/# END HTTP/p' "$OPS/nginx-site.conf" | sed "s/__DOMAIN__/${DOMAIN}/g" > "$site"
    ln -sfn "$site" "/etc/nginx/sites-enabled/${DOMAIN}.conf"
    nginx -t && systemctl reload nginx
    certbot certonly --webroot -w /var/www/letsencrypt-solvencia -d "$DOMAIN" --non-interactive --agree-tos --keep-until-expiring
  fi
  sed "s/__DOMAIN__/${DOMAIN}/g" "$OPS/nginx-site.conf" > "$site"
  ln -sfn "$site" "/etc/nginx/sites-enabled/${DOMAIN}.conf"
  nginx -t && systemctl reload nginx

  # 7. Scripts and schedule, installed as root-owned copies (the repo is writable by solvencia-deploy).
  install -o root -g root -m 700 "$OPS/deploy.sh" /usr/local/sbin/solvencia-deploy
  install -o root -g root -m 700 "$OPS/backup.sh" /usr/local/sbin/solvencia-backup
  install -o root -g root -m 644 "$OPS/cron" /etc/cron.d/solvencia

  # 8. Application key (once), then the first release.
  if ! grep -q '^APP_KEY=base64:' "$APP/api/.env"; then
    (cd "$APP/api" && sudo -u solvencia-deploy -H php8.4 /usr/local/bin/composer install --no-dev --no-scripts --optimize-autoloader --no-interaction --quiet)
    sudo -u solvencia -H bash -c "cd '$APP/api' && php8.4 artisan key:generate --force --no-interaction" > /dev/null
  fi
  /usr/local/sbin/solvencia-deploy
}

main "$@"
