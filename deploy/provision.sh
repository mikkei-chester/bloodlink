#!/usr/bin/env bash
#
# BloodLink: one-time server setup for a fresh Ubuntu 24.04 VPS.
#
# Run as root, once:      sudo bash provision.sh
# Safe to run again: every step checks what is already there and skips or repairs it.
# It never drops a database, never overwrites an existing .env, and never replaces an
# nginx site that certbot has already edited.
#
# What it sets up: a non-root deploy user, swap, ufw, fail2ban, unattended upgrades,
# SSH key-only login, PHP 8.3-FPM, Composer, Node 22, MySQL 8 (database + user),
# nginx, Supervisor (queue worker), cron (scheduler + nightly backup), the app checkout.
#
# See docs/DEPLOYMENT.md for the full walk-through.

set -euo pipefail

# ----------------------------------------------------------------------------
# Settings: edit these before running.
# ----------------------------------------------------------------------------

# The address people will type. No domain? Use your server's IP with dashes and
# .sslip.io, e.g. 203.0.113.10 -> 203-0-113-10.sslip.io (Let's Encrypt works with it).
DOMAIN="${DOMAIN:-203-0-113-10.sslip.io}"

# Email Let's Encrypt uses for expiry warnings. Leave empty to skip HTTPS for now
# and run certbot by hand later (docs/DEPLOYMENT.md, step 8).
CERTBOT_EMAIL="${CERTBOT_EMAIL:-}"

APP_DIR="${APP_DIR:-/var/www/bloodlink}"
DEPLOY_USER="${DEPLOY_USER:-deploy}"

# HTTPS works for a public repository. For a private one use the SSH address
# (git@github.com:you/bloodlink.git) and add the key this script prints as a
# read-only Deploy key on GitHub, then run the script again.
REPO_URL="${REPO_URL:-https://github.com/mikkei-chester/bloodlink.git}"
REPO_BRANCH="${REPO_BRANCH:-main}"

DB_NAME="${DB_NAME:-bloodlink}"
DB_USER="${DB_USER:-bloodlink}"
# Leave empty to generate one. It is printed once and kept in /root/.bloodlink-db-password.
# If you set it yourself, use letters and digits only (it goes into SQL, sed and .env).
DB_PASSWORD="${DB_PASSWORD:-}"

# Swap for 1-2 GB droplets (composer and the Vite build need the headroom).
SWAP_SIZE="${SWAP_SIZE:-2G}"

PHP_VERSION="8.3"
NODE_MAJOR="22"   # Vite 8 needs Node ^20.19 or >=22.12.

# ----------------------------------------------------------------------------

log()  { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
warn() { printf '\n\033[1;33m!!  %s\033[0m\n' "$*"; }

if [[ $EUID -ne 0 ]]; then
    echo "Run this as root: sudo bash $0" >&2
    exit 1
fi

if ! grep -q 'VERSION_ID="24.04"' /etc/os-release; then
    warn "This script was written for Ubuntu 24.04. Continuing anyway."
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
export DEBIAN_FRONTEND=noninteractive
cd /   # commands run as the deploy user below must not start in root's home

# ----------------------------------------------------------------------------
log "System packages"
# ----------------------------------------------------------------------------
apt-get update -y
apt-get upgrade -y
apt-get install -y \
    ca-certificates curl gnupg git unzip acl ufw fail2ban python3-systemd \
    unattended-upgrades supervisor nginx mysql-server \
    certbot python3-certbot-nginx \
    "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-common" \
    "php${PHP_VERSION}-mysql" "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" \
    "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-bcmath" \
    "php${PHP_VERSION}-intl" "php${PHP_VERSION}-gd" "php${PHP_VERSION}-opcache" \
    "php${PHP_VERSION}-readline"
# fileinfo, ctype, tokenizer, pdo and dom come with php8.3-common / php8.3-xml.

# ----------------------------------------------------------------------------
log "Swap (${SWAP_SIZE})"
# ----------------------------------------------------------------------------
if swapon --show | grep -q .; then
    echo "Swap already on, skipping."
else
    fallocate -l "$SWAP_SIZE" /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
cat > /etc/sysctl.d/99-bloodlink.conf <<'EOF'
vm.swappiness=10
EOF
sysctl --system >/dev/null

# ----------------------------------------------------------------------------
log "Deploy user: ${DEPLOY_USER}"
# ----------------------------------------------------------------------------
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
usermod -aG www-data "$DEPLOY_USER"

DEPLOY_HOME="$(getent passwd "$DEPLOY_USER" | cut -d: -f6)"
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$DEPLOY_HOME/.ssh"

# Let the deploy user log in with the same key(s) you used for root.
if [[ -s /root/.ssh/authorized_keys ]]; then
    touch "$DEPLOY_HOME/.ssh/authorized_keys"
    while IFS= read -r key; do
        [[ -z "$key" ]] && continue
        grep -qxF "$key" "$DEPLOY_HOME/.ssh/authorized_keys" || echo "$key" >> "$DEPLOY_HOME/.ssh/authorized_keys"
    done < /root/.ssh/authorized_keys
    chown "$DEPLOY_USER:$DEPLOY_USER" "$DEPLOY_HOME/.ssh/authorized_keys"
    chmod 600 "$DEPLOY_HOME/.ssh/authorized_keys"
fi

# A key the server uses to pull the code (needed only for a private repository).
if [[ ! -f "$DEPLOY_HOME/.ssh/id_ed25519" ]]; then
    sudo -u "$DEPLOY_USER" ssh-keygen -t ed25519 -N "" -C "bloodlink-deploy@${DOMAIN}" -f "$DEPLOY_HOME/.ssh/id_ed25519" >/dev/null
fi
sudo -H -u "$DEPLOY_USER" bash -c 'ssh-keyscan -t ed25519 github.com >> ~/.ssh/known_hosts 2>/dev/null; sort -u -o ~/.ssh/known_hosts ~/.ssh/known_hosts'

# ----------------------------------------------------------------------------
log "SSH: keys only"
# ----------------------------------------------------------------------------
# Named 00-* so it wins over the 50-cloud-init.conf some images ship (sshd keeps the first value it reads).
if [[ -s "$DEPLOY_HOME/.ssh/authorized_keys" ]]; then
    cat > /etc/ssh/sshd_config.d/00-bloodlink.conf <<'EOF'
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin prohibit-password
EOF
    sshd -t
    systemctl reload ssh || systemctl reload sshd || true
else
    warn "No SSH key found in /root/.ssh/authorized_keys, so password login was left ON to avoid locking you out. Add your key and run this again."
fi

# The deploy user may (re)start the queue worker and reload PHP during deploys, nothing else.
cat > /etc/sudoers.d/bloodlink-deploy <<EOF
${DEPLOY_USER} ALL=(root) NOPASSWD: /usr/bin/supervisorctl start bloodlink-worker\\:*, /usr/bin/supervisorctl restart bloodlink-worker\\:*, /usr/bin/supervisorctl status bloodlink-worker\\:*, /usr/bin/systemctl reload php${PHP_VERSION}-fpm
EOF
chmod 440 /etc/sudoers.d/bloodlink-deploy
visudo -cf /etc/sudoers.d/bloodlink-deploy

# ----------------------------------------------------------------------------
log "Firewall (22, 80, 443)"
# ----------------------------------------------------------------------------
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

# ----------------------------------------------------------------------------
log "fail2ban and unattended upgrades"
# ----------------------------------------------------------------------------
cat > /etc/fail2ban/jail.d/bloodlink.local <<'EOF'
[sshd]
enabled  = true
backend  = systemd
maxretry = 5
findtime = 10m
bantime  = 1h
EOF
systemctl enable --now fail2ban
systemctl restart fail2ban

cat > /etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
APT::Periodic::AutocleanInterval "7";
EOF
systemctl enable --now unattended-upgrades

# ----------------------------------------------------------------------------
log "PHP ${PHP_VERSION} settings"
# ----------------------------------------------------------------------------
# The largest upload the app accepts is 5 MB (max:5120 on ID, donor card, request and
# organization documents). PHP's limit sits a little above it so a too-big file gets
# Laravel's friendly message instead of a bare upload failure. nginx allows 8 MB.
for sapi in fpm cli; do
    cat > "/etc/php/${PHP_VERSION}/${sapi}/conf.d/99-bloodlink.ini" <<'EOF'
upload_max_filesize = 6M
post_max_size = 8M
memory_limit = 256M
expose_php = Off
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
EOF
done
# The app stores dates in UTC (config/app.php) and shows them in Asia/Manila; keep PHP on UTC.
echo 'date.timezone = UTC' >> "/etc/php/${PHP_VERSION}/fpm/conf.d/99-bloodlink.ini"
echo 'date.timezone = UTC' >> "/etc/php/${PHP_VERSION}/cli/conf.d/99-bloodlink.ini"
systemctl enable "php${PHP_VERSION}-fpm"
systemctl restart "php${PHP_VERSION}-fpm"

# ----------------------------------------------------------------------------
log "Composer"
# ----------------------------------------------------------------------------
if ! command -v composer >/dev/null 2>&1; then
    EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
    if [[ "$EXPECTED" != "$ACTUAL" ]]; then
        rm -f /tmp/composer-setup.php
        echo "Composer installer checksum did not match; stopping." >&2
        exit 1
    fi
    php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
else
    composer self-update --2 --quiet || true
fi

# ----------------------------------------------------------------------------
log "Node.js ${NODE_MAJOR}"
# ----------------------------------------------------------------------------
if ! command -v node >/dev/null 2>&1 || [[ "$(node -p 'process.versions.node.split(".")[0]')" -lt "$NODE_MAJOR" ]]; then
    install -d -m 755 /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
        | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
    echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_${NODE_MAJOR}.x nodistro main" \
        > /etc/apt/sources.list.d/nodesource.list
    apt-get update -y
    apt-get install -y nodejs
fi

# ----------------------------------------------------------------------------
log "MySQL: database ${DB_NAME}, user ${DB_USER}"
# ----------------------------------------------------------------------------
# Small-server tuning: performance_schema alone costs ~200 MB of RAM.
cat > /etc/mysql/mysql.conf.d/99-bloodlink.cnf <<'EOF'
[mysqld]
performance_schema = OFF
max_connections = 50
# 128M suits a 1 GB server; raise to 256M-512M on 2 GB.
innodb_buffer_pool_size = 128M
EOF
systemctl enable mysql
systemctl restart mysql

DB_PASSWORD_FILE=/root/.bloodlink-db-password
NEW_PASSWORD=0
if [[ -z "$DB_PASSWORD" && -s "$DB_PASSWORD_FILE" ]]; then
    DB_PASSWORD="$(cat "$DB_PASSWORD_FILE")"
elif [[ -z "$DB_PASSWORD" ]]; then
    DB_PASSWORD="$(openssl rand -base64 33 | tr -d '/+=' | cut -c1-32)"
    NEW_PASSWORD=1
fi
umask 077
printf '%s' "$DB_PASSWORD" > "$DB_PASSWORD_FILE"
umask 022

# Root uses socket authentication on Ubuntu, so `mysql` as root needs no password.
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

# ----------------------------------------------------------------------------
log "Application checkout: ${APP_DIR}"
# ----------------------------------------------------------------------------
install -d -m 755 "$(dirname "$APP_DIR")"
if [[ ! -d "$APP_DIR/.git" ]]; then
    install -d -m 2775 -o "$DEPLOY_USER" -g www-data "$APP_DIR"
    if ! sudo -H -u "$DEPLOY_USER" git clone --branch "$REPO_BRANCH" "$REPO_URL" "$APP_DIR"; then
        warn "Could not clone ${REPO_URL}."
        echo "If the repository is private, add this key on GitHub (repo Settings > Deploy keys, read-only),"
        echo "set REPO_URL to the git@github.com:... address, and run this script again:"
        echo
        cat "$DEPLOY_HOME/.ssh/id_ed25519.pub"
        exit 1
    fi
fi

chown -R "$DEPLOY_USER:www-data" "$APP_DIR"
# Code: the deploy user writes, PHP (www-data) reads.
find "$APP_DIR" -path "$APP_DIR/.git" -prune -o -path "$APP_DIR/node_modules" -prune -o -path "$APP_DIR/vendor" -prune \
    -o -type d -exec chmod 2755 {} +
# storage and bootstrap/cache: both PHP (web, worker, cron as www-data) and the deploy user
# (artisan during deploys) create files here. Default ACLs keep new files writable for both,
# so laravel.log made by one never locks out the other.
install -d -o "$DEPLOY_USER" -g www-data "$APP_DIR/storage/app/private" "$APP_DIR/storage/logs" \
    "$APP_DIR/storage/framework/cache/data" "$APP_DIR/storage/framework/sessions" "$APP_DIR/storage/framework/views" \
    "$APP_DIR/bootstrap/cache"
for dir in "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"; do
    chmod -R ug+rwX "$dir"
    setfacl -R  -m "u:www-data:rwX,u:${DEPLOY_USER}:rwX" "$dir"
    setfacl -dR -m "u:www-data:rwX,u:${DEPLOY_USER}:rwX" "$dir"
done
# Uploaded ID cards and licences: nobody else on the box may read them.
chmod -R o-rwx "$APP_DIR/storage"

if [[ ! -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env.production.example" "$APP_DIR/.env"
    sed -i \
        -e "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" \
        -e "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" \
        -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=\"${DB_PASSWORD}\"|" \
        "$APP_DIR/.env"
    echo "Created ${APP_DIR}/.env from .env.production.example (database and APP_URL filled in)."
else
    echo ".env already exists, left untouched."
fi
chown "$DEPLOY_USER:www-data" "$APP_DIR/.env"
chmod 640 "$APP_DIR/.env"

# ----------------------------------------------------------------------------
log "nginx"
# ----------------------------------------------------------------------------
SITE=/etc/nginx/sites-available/bloodlink
if [[ -f "$SITE" ]] && grep -q 'managed by Certbot' "$SITE"; then
    echo "nginx site already has HTTPS from certbot, left untouched."
else
    sed -e "s|__DOMAIN__|${DOMAIN}|g" -e "s|__APP_DIR__|${APP_DIR}|g" -e "s|__PHP_VERSION__|${PHP_VERSION}|g" \
        "$SCRIPT_DIR/nginx/bloodlink.conf" > "$SITE"
fi
ln -sfn "$SITE" /etc/nginx/sites-enabled/bloodlink
rm -f /etc/nginx/sites-enabled/default
sed -i 's/^\s*#\?\s*server_tokens .*/\tserver_tokens off;/' /etc/nginx/nginx.conf
nginx -t
systemctl enable nginx
systemctl reload nginx

# ----------------------------------------------------------------------------
log "Queue worker (Supervisor)"
# ----------------------------------------------------------------------------
sed -e "s|/var/www/bloodlink|${APP_DIR}|g" "$SCRIPT_DIR/supervisor/bloodlink-worker.conf" \
    > /etc/supervisor/conf.d/bloodlink-worker.conf
systemctl enable supervisor
systemctl start supervisor
supervisorctl reread
supervisorctl update
# The worker only starts doing useful work after the first deploy (vendor/ and APP_KEY).

# ----------------------------------------------------------------------------
log "Scheduler and nightly backup (cron)"
# ----------------------------------------------------------------------------
# The backup runs as root, so it is copied to a root-owned place rather than run from the
# checkout (which the deploy user can edit).
install -m 750 -o root -g root "$SCRIPT_DIR/backup.sh" /usr/local/sbin/bloodlink-backup
install -d -m 700 /var/backups/bloodlink
sed -e "s|/var/www/bloodlink|${APP_DIR}|g" "$SCRIPT_DIR/cron/bloodlink" > /etc/cron.d/bloodlink
chmod 644 /etc/cron.d/bloodlink
chown root:root /etc/cron.d/bloodlink

# ----------------------------------------------------------------------------
log "HTTPS"
# ----------------------------------------------------------------------------
if [[ -n "$CERTBOT_EMAIL" ]]; then
    if certbot --nginx --non-interactive --agree-tos --redirect -m "$CERTBOT_EMAIL" -d "$DOMAIN"; then
        echo "Certificate installed; renewal runs automatically (systemctl list-timers | grep certbot)."
    else
        warn "certbot failed. Check that ${DOMAIN} points at this server, then run:"
        echo "  certbot --nginx --redirect -m you@example.com -d ${DOMAIN}"
    fi
else
    echo "CERTBOT_EMAIL is empty, skipped. When ${DOMAIN} points here, run:"
    echo "  certbot --nginx --redirect -m you@example.com -d ${DOMAIN}"
fi

# ----------------------------------------------------------------------------
log "Done"
# ----------------------------------------------------------------------------
if [[ "$NEW_PASSWORD" == 1 ]]; then
    echo "Generated MySQL password for ${DB_USER} (shown once; also in ${DB_PASSWORD_FILE}, root-only):"
    echo
    echo "    ${DB_PASSWORD}"
    echo
fi
cat <<EOF
Next, as ${DEPLOY_USER} (ssh ${DEPLOY_USER}@your-server):

  1. Edit ${APP_DIR}/.env: MAIL_* settings and MAIL_FROM_ADDRESS.
  2. bash ${APP_DIR}/deploy/deploy.sh      (first run also generates APP_KEY)
  3. Register your account in the browser, then:
       cd ${APP_DIR} && php artisan bloodlink:make-admin you@example.com

Deploy key for a private repository (GitHub > Settings > Deploy keys):
$(cat "$DEPLOY_HOME/.ssh/id_ed25519.pub")
EOF
