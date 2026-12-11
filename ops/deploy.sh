#!/usr/bin/env bash
# Solvencia · deploy main from GitHub, with rollback (D-10).
# Installed as a root-owned COPY:  install -o root -g root -m 700 ops/deploy.sh /usr/local/sbin/solvencia-deploy
# Run as root:  solvencia-deploy            deploy the latest main
#               solvencia-deploy --rollback  go back to the previous commit and PWA build (migrations stay)
# Never run ops/deploy.sh from the repo: the repo is writable by solvencia-deploy, and root only runs reviewed copies.
set -euo pipefail

main() {
  umask 022
  local APP=/var/www/solvencia
  local STATE=/var/log/solvencia-root/deploys.log
  local DOMAIN; DOMAIN=$(grep -m1 '^DOMAIN=' /etc/solvencia/site.conf | cut -d= -f2)
  local STAMP; STAMP=$(date -u +%Y%m%d-%H%M%S)
  # Commands run as other users; they need a working directory they can read.
  cd "$APP"
  as_deploy() { sudo -u solvencia-deploy -H "$@"; }
  # umask 027: nothing the app writes (logs, cached config) is readable by other accounts.
  artisan() { sudo -u solvencia -H bash -c 'umask 027; exec php8.4 "$@"' -- "$APP/api/artisan" "$@"; }

  local target build
  if [ "${1:-}" = "--rollback" ]; then
    read -r _ target build _ < <(tail -n 2 "$STATE" | head -n 1)
    [ -n "${target:-}" ] && [ -d "$APP/app/builds/$build" ] || { echo "no previous release to go back to" >&2; return 1; }
    as_deploy git -C "$APP" checkout --quiet --detach "$target"
  else
    as_deploy git -C "$APP" fetch --quiet origin main
    as_deploy git -C "$APP" checkout --quiet --detach origin/main
    target=$(as_deploy git -C "$APP" rev-parse HEAD)
    build=$STAMP
  fi

  # Backend. Composer scripts are skipped: they would run as the code owner; discovery runs as solvencia.
  as_deploy bash -c "cd '$APP/api' && php8.4 /usr/local/bin/composer install --no-dev --no-scripts --optimize-autoloader --no-interaction --quiet"
  sudo -u solvencia rm -f "$APP"/api/bootstrap/cache/{config,routes-v7,events,packages,services}.php
  artisan package:discover --ansi > /dev/null
  [ "${1:-}" = "--rollback" ] || artisan migrate --force
  artisan optimize > /dev/null

  # Frontend: a new build per release; the previous ones stay for rollback.
  if [ "${1:-}" != "--rollback" ]; then
    as_deploy bash -c "cd '$APP/app' && nice -n 15 npm ci --ignore-scripts --no-audit --no-fund --silent"
    as_deploy bash -c "cd '$APP/app' && NODE_OPTIONS=--max-old-space-size=1024 nice -n 15 npm run build --silent -- --outDir 'builds/$build' --emptyOutDir"
    test -f "$APP/app/builds/$build/index.html"
  fi
  as_deploy ln -sfn "builds/$build" "$APP/app/current.tmp"
  as_deploy mv -T "$APP/app/current.tmp" "$APP/app/current"
  # Keep the active build plus the 3 newest older ones.
  as_deploy find "$APP/app/builds" -mindepth 1 -maxdepth 1 -type d ! -name "$build" -printf '%T@ %p\n' \
    | sort -rn | tail -n +4 | cut -d' ' -f2- | as_deploy xargs -r -d '\n' rm -rf --

  # Runtime: reloading the dedicated FPM master also clears its OPcache.
  systemctl reload solvencia-php-fpm

  local failed=0 path code
  for path in / /up; do
    code=$(curl -sS -o /dev/null -w '%{http_code}' "https://${DOMAIN}${path}" || echo 000)
    echo "$code $path"
    [ "$code" = "200" ] || failed=1
  done
  if [ "${1:-}" != "--rollback" ]; then
    echo "$STAMP $target $build" >> "$STATE"
  fi
  echo "release ${build} (${target:0:7})"
  return "$failed"
}

main "$@"
exit
