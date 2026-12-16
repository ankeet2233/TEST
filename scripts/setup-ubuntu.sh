#!/usr/bin/env bash
# =============================================================================
# KSL Library Portal – one-step server setup for Ubuntu 22.04 / 24.04 (Debian too)
#
# Installs and configures everything the portal needs:
#   Apache + PHP (mysqli, gd, exif, zip, mbstring), MariaDB,
#   Tesseract OCR (English + Nepali) and poppler-utils (PDF text / previews).
# Then creates or upgrades the database, writes includes/config.local.php,
# builds thumbnails, reads the text of existing scans and schedules the OCR worker.
#
# Usage (from the project folder, as root or with sudo):
#   sudo bash scripts/setup-ubuntu.sh
#
# Options (environment variables):
#   DB_NAME=library        database name
#   DB_USER=ksl_library    MySQL user the site connects as (created if missing)
#   SITE_PORT=80           port Apache serves the site on
#   SERVER_NAME=_          host name for the Apache site (e.g. library.ksl.edu.np)
#   SKIP_APACHE=1          don't touch the Apache configuration
#   ADMIN_USER=admin       first administrator account (asked for if not set)
#
# Safe to run again: it only adds what is missing and backs up the database
# before upgrading it.
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB_NAME="${DB_NAME:-library}"
DB_USER="${DB_USER:-ksl_library}"
SITE_PORT="${SITE_PORT:-80}"
SERVER_NAME="${SERVER_NAME:-_}"
LOCAL_CONFIG="$APP_DIR/includes/config.local.php"

say()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ok()   { printf '   \033[32m✔\033[0m %s\n' "$*"; }
warn() { printf '   \033[33m!\033[0m %s\n' "$*"; }
die()  { printf '\033[31m✖ %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "Run as root: sudo bash scripts/setup-ubuntu.sh"
[ -f "$APP_DIR/index.php" ] && [ -f "$APP_DIR/database/schema.sql" ] || die "Run this from the KSL Library Portal project folder."
[[ "$DB_NAME" =~ ^[A-Za-z0-9_]+$ ]] || die "DB_NAME may only contain letters, numbers and _"
[[ "$DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || die "DB_USER may only contain letters, numbers and _"

svc() {  # svc <name> <start|restart|reload>   (fully detached from our output)
    if command -v systemctl >/dev/null && [ -d /run/systemd/system ]; then
        systemctl enable "$1" </dev/null >/dev/null 2>&1 || true
        systemctl "$2" "$1" </dev/null >/dev/null 2>&1
    else
        service "$1" "$2" </dev/null >/dev/null 2>&1
    fi
}

# -----------------------------------------------------------------------------
say "1/7 Installing packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq \
    apache2 libapache2-mod-php mariadb-server \
    php php-cli php-mysql php-gd php-zip php-mbstring php-xml \
    tesseract-ocr tesseract-ocr-eng tesseract-ocr-nep poppler-utils \
    cron >/dev/null
PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
ok "PHP $PHP_VER, $(apache2 -v | head -1 | cut -d' ' -f3), $(mysqld --version 2>/dev/null | grep -o 'MariaDB' || echo MySQL), $(tesseract --version 2>&1 | head -1)"
php -r 'foreach (["mysqli","gd","exif","zip","fileinfo","mbstring"] as $e) if (!extension_loaded($e)) { fwrite(STDERR, "missing PHP extension $e\n"); exit(1); }' \
    || die "A required PHP extension is missing (see above)."
ok "PHP extensions: mysqli gd exif zip fileinfo mbstring"
tesseract --list-langs 2>/dev/null | grep -qx nep && ok "Tesseract languages: eng + nep" || warn "Nepali OCR language not installed"

# -----------------------------------------------------------------------------
say "2/7 PHP settings for large scans"
for sapi in apache2 cli; do
    dir="/etc/php/$PHP_VER/$sapi/conf.d"
    [ -d "$dir" ] || continue
    cat > "$dir/99-ksl-library.ini" <<INI
; KSL Library Portal
upload_max_filesize = 25M
post_max_size = 110M
max_file_uploads = 30
memory_limit = 512M
max_execution_time = 300
expose_php = Off
session.cookie_httponly = 1
INI
done
ok "upload_max_filesize 25M, post_max_size 110M, memory_limit 512M"

# -----------------------------------------------------------------------------
say "3/7 Database"
mysqladmin ping >/dev/null 2>&1 || svc mariadb start || svc mysql start || true
for i in $(seq 1 20); do mysqladmin ping >/dev/null 2>&1 && break; sleep 1; done
mysqladmin ping >/dev/null 2>&1 || die "MariaDB did not start."
MYSQL=(mysql --default-character-set=utf8mb4)

has_table()  { [ "$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME' AND table_name='$1'")" -gt 0 ]; }
has_column() { [ "$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='$DB_NAME' AND table_name='$1' AND column_name='$2'")" -gt 0 ]; }

if ! has_table uploads; then
    sed -e "s/CREATE DATABASE IF NOT EXISTS library /CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` /" \
        -e "s/^USE library;/USE \`$DB_NAME\`;/" "$APP_DIR/database/schema.sql" | "${MYSQL[@]}"
    ok "Created database '$DB_NAME' from schema.sql"
else
    if ! has_column uploads description || ! has_column registration role; then
        backup="/root/${DB_NAME}-backup-$(date +%Y%m%d-%H%M%S).sql"
        mysqldump --single-transaction "$DB_NAME" > "$backup"
        ok "Backed up the existing database to $backup"
    fi
    if ! has_column uploads description; then
        "${MYSQL[@]}" "$DB_NAME" < "$APP_DIR/database/migrate_existing.sql"
        ok "Applied migrate_existing.sql"
    fi
    if ! has_column registration role; then
        "${MYSQL[@]}" "$DB_NAME" < "$APP_DIR/database/migrate_002_roles_ocr_thumbs.sql"
        ok "Applied migrate_002_roles_ocr_thumbs.sql (existing accounts are now Administrators)"
    fi
    ok "Database '$DB_NAME' is up to date"
fi

# Dedicated database user and the git-ignored local config
if [ -f "$LOCAL_CONFIG" ]; then
    ok "Keeping existing includes/config.local.php"
else
    DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)"
    "${MYSQL[@]}" <<SQL
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
    cat > "$LOCAL_CONFIG" <<PHP
<?php
// Written by scripts/setup-ubuntu.sh on $(date '+%Y-%m-%d %H:%M'). Not in git.
return [
    'db_host' => 'localhost',
    'db_user' => '$DB_USER',
    'db_pass' => '$DB_PASS',
    'db_name' => '$DB_NAME',
    'debug'   => false,
];
PHP
    chown root:www-data "$LOCAL_CONFIG"
    chmod 640 "$LOCAL_CONFIG"
    ok "Created MySQL user '$DB_USER' (data access only) and includes/config.local.php"
fi

# -----------------------------------------------------------------------------
say "4/7 Folders and permissions"
mkdir -p "$APP_DIR/admin/uploads/thumbs"
chown -R www-data:www-data "$APP_DIR/admin/uploads"
find "$APP_DIR/admin/uploads" -type d -exec chmod 755 {} +
find "$APP_DIR/admin/uploads" -type f -exec chmod 644 {} +
ok "admin/uploads is writable by the web server"

# -----------------------------------------------------------------------------
if [ "${SKIP_APACHE:-0}" != "1" ]; then
    say "5/7 Apache"
    a2enmod -q php"$PHP_VER" headers expires rewrite >/dev/null 2>&1 || a2enmod -q headers expires rewrite >/dev/null
    if [ "$SITE_PORT" != "80" ] && ! grep -qE "^Listen $SITE_PORT\$" /etc/apache2/ports.conf; then
        echo "Listen $SITE_PORT" >> /etc/apache2/ports.conf
    fi
    cat > /etc/apache2/sites-available/ksl-library.conf <<APACHE
<VirtualHost *:$SITE_PORT>
    ServerName ${SERVER_NAME/_/localhost}
    DocumentRoot $APP_DIR
    <Directory $APP_DIR>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/ksl-library-error.log
    CustomLog \${APACHE_LOG_DIR}/ksl-library-access.log combined
</VirtualHost>
APACHE
    a2ensite -q ksl-library >/dev/null
    [ "$SITE_PORT" = "80" ] && a2dissite -q 000-default >/dev/null 2>&1 || true
    # www-data must be able to reach the project folder
    d="$APP_DIR"; while [ "$d" != "/" ]; do chmod o+x "$d" 2>/dev/null || true; d="$(dirname "$d")"; done
    apache2ctl configtest 2>&1 | grep -q "Syntax OK" || { apache2ctl configtest; die "Apache configuration error."; }
    if pgrep -x apache2 >/dev/null; then svc apache2 reload >/dev/null; else svc apache2 start >/dev/null; fi
    ok "Site enabled on port $SITE_PORT (DocumentRoot $APP_DIR)"
else
    say "5/7 Apache – skipped (SKIP_APACHE=1)"
fi

# -----------------------------------------------------------------------------
say "6/7 Administrator account"
admins="$("${MYSQL[@]}" -N "$DB_NAME" -e "SELECT COUNT(*) FROM registration WHERE role='admin'")"
if [ "$admins" -gt 0 ]; then
    ok "$admins administrator account(s) already exist"
else
    user="${ADMIN_USER:-}"
    [ -n "$user" ] || read -rp "   Username for the first administrator: " user
    php "$APP_DIR/admin/create_admin.php" "$user"
fi

# -----------------------------------------------------------------------------
say "7/7 Thumbnails, OCR and scheduled OCR worker"
runuser -u www-data -- php "$APP_DIR/admin/tools/regenerate_thumbnails.php" | tail -1
runuser -u www-data -- php "$APP_DIR/admin/tools/ocr_worker.php" | tail -1
cat > /etc/cron.d/ksl-library-ocr <<CRON
# KSL Library Portal: read the text of newly uploaded scans every 10 minutes
*/10 * * * * www-data php $APP_DIR/admin/tools/ocr_worker.php > /dev/null 2>&1
CRON
chmod 644 /etc/cron.d/ksl-library-ocr
svc cron start >/dev/null 2>&1 || true
ok "OCR worker scheduled every 10 minutes (/etc/cron.d/ksl-library-ocr)"

say "Done"
host="$(hostname -I 2>/dev/null | awk '{print $1}')"
port=""; [ "$SITE_PORT" != "80" ] && port=":$SITE_PORT"
echo "   Public site:  http://${host:-localhost}$port/"
echo "   Admin panel:  http://${host:-localhost}$port/admin/"
echo "   For HTTPS run: sudo apt install certbot python3-certbot-apache && sudo certbot --apache"
