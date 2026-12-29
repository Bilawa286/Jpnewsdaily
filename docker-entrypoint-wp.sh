#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-80}"
WP_PATH="/var/www/html"

echo "[jpnewsdaily] Booting WordPress on port ${PORT}..."

# 1. Configure Apache to bind 0.0.0.0:${PORT} (required for Render)
cat > /etc/apache2/ports.conf <<EOF
Listen 0.0.0.0:${PORT}
EOF

cat > /etc/apache2/sites-available/000-default.conf <<EOF
<VirtualHost *:${PORT}>
    ServerAdmin webmaster@localhost
    DocumentRoot ${WP_PATH}

    <Directory ${WP_PATH}>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex index.php index.html
    </Directory>

    ErrorLog ${APACHE_LOG_DIR:-/var/log/apache2}/error.log
    CustomLog ${APACHE_LOG_DIR:-/var/log/apache2}/access.log combined
</VirtualHost>
EOF

# 2. Ensure WordPress core files exist in /var/www/html
if [ ! -f "${WP_PATH}/wp-includes/version.php" ]; then
    echo "[jpnewsdaily] Copying WordPress core files..."
    cp -a /usr/src/wordpress/. "${WP_PATH}/"
fi

# Sync pre-installed Japanese language files
mkdir -p "${WP_PATH}/wp-content/languages"
if [ -d "/usr/src/wordpress/wp-content/languages" ]; then
    cp -rn /usr/src/wordpress/wp-content/languages/. "${WP_PATH}/wp-content/languages/" 2>/dev/null || true
fi

# Sync custom jpnewsdaily theme (keeps theme up to date on every deploy)
mkdir -p "${WP_PATH}/wp-content/themes" "${WP_PATH}/wp-content/plugins" "${WP_PATH}/wp-content/uploads"
rm -rf "${WP_PATH}/wp-content/themes/jpnewsdaily"
cp -a /usr/src/jpnewsdaily-theme "${WP_PATH}/wp-content/themes/jpnewsdaily"

# Sync SQLite Database Integration plugin
if [ -d "/usr/src/sqlite-database-integration" ]; then
    rm -rf "${WP_PATH}/wp-content/plugins/sqlite-database-integration"
    cp -a /usr/src/sqlite-database-integration "${WP_PATH}/wp-content/plugins/sqlite-database-integration"
fi

# Sync Yoast SEO plugin (keeps plugin files up to date on every deploy)
if [ -d "/usr/src/wordpress-seo" ]; then
    rm -rf "${WP_PATH}/wp-content/plugins/wordpress-seo"
    cp -a /usr/src/wordpress-seo "${WP_PATH}/wp-content/plugins/wordpress-seo"
fi

# Sync lightweight full-page cache drop-in & invalidation mu-plugin
mkdir -p "${WP_PATH}/wp-content/mu-plugins" /tmp/jpnd-page-cache
if [ -f "/usr/src/jpnd-cache/advanced-cache.php" ]; then
    cp -a /usr/src/jpnd-cache/advanced-cache.php "${WP_PATH}/wp-content/advanced-cache.php"
fi
if [ -f "/usr/src/jpnd-cache/jpnd-page-cache.php" ]; then
    cp -a /usr/src/jpnd-cache/jpnd-page-cache.php "${WP_PATH}/wp-content/mu-plugins/jpnd-page-cache.php"
fi
chown -R www-data:www-data /tmp/jpnd-page-cache

# Sync bundled media uploads without overwriting newer files
if [ -d "/usr/src/jpnd-uploads" ]; then
    cp -rn /usr/src/jpnd-uploads/. "${WP_PATH}/wp-content/uploads/" 2>/dev/null || true
fi

# 3. Generate persistent WordPress security salts if not present
SALTS_FILE="${WP_PATH}/wp-content/.wp-salts.php"
if [ ! -f "${SALTS_FILE}" ]; then
    gen_key() {
        head -c 48 /dev/urandom | base64 | tr -d '\n/+=' | head -c 64
    }
    cat > "${SALTS_FILE}" <<EOF
<?php
define( 'AUTH_KEY',         '$(gen_key)' );
define( 'SECURE_AUTH_KEY',  '$(gen_key)' );
define( 'LOGGED_IN_KEY',    '$(gen_key)' );
define( 'NONCE_KEY',        '$(gen_key)' );
define( 'AUTH_SALT',        '$(gen_key)' );
define( 'SECURE_AUTH_SALT', '$(gen_key)' );
define( 'LOGGED_IN_SALT',   '$(gen_key)' );
define( 'NONCE_SALT',       '$(gen_key)' );
EOF
fi

# 4. Database strategy: External MySQL/MariaDB if WORDPRESS_DB_HOST is set, else SQLite
if [ -n "${WORDPRESS_DB_HOST:-}" ]; then
    echo "[jpnewsdaily] Using external MySQL/MariaDB database: ${WORDPRESS_DB_HOST}"
    rm -f "${WP_PATH}/wp-content/db.php"
else
    echo "[jpnewsdaily] WORDPRESS_DB_HOST not set -> Enabling built-in SQLite database."
    mkdir -p "${WP_PATH}/wp-content/database"
    sed \
        -e "s|{SQLITE_IMPLEMENTATION_FOLDER_PATH}|${WP_PATH}/wp-content/plugins/sqlite-database-integration|g" \
        -e "s|{SQLITE_PLUGIN}|sqlite-database-integration/load.php|g" \
        "${WP_PATH}/wp-content/plugins/sqlite-database-integration/db.copy" \
        > "${WP_PATH}/wp-content/db.php"
fi

# 5. Write environment-aware wp-config.php (respects WP_HOME, WP_SITEURL, RENDER_EXTERNAL_URL, HTTPS proxy, MySQL/SQLite)
cat > "${WP_PATH}/wp-config.php" <<'WPCONFIG'
<?php
/**
 * JP News Daily - Environment-Aware WordPress Configuration
 */

// Trust Render / reverse-proxy HTTPS headers
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && strpos( $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https' ) !== false ) {
    $_SERVER['HTTPS'] = 'on';
}
if ( isset( $_SERVER['HTTP_X_FORWARDED_HOST'] ) && ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_X_FORWARDED_HOST'];
}

// Dynamic Site URL resolution: WP_HOME / WP_SITEURL -> RENDER_EXTERNAL_URL -> Current Request Host
$env_home    = rtrim( (string) getenv( 'WP_HOME' ), '/' );
$env_siteurl = rtrim( (string) getenv( 'WP_SITEURL' ), '/' );
$render_url  = rtrim( (string) getenv( 'RENDER_EXTERNAL_URL' ), '/' );

if ( $env_home !== '' ) {
    define( 'WP_HOME', $env_home );
} elseif ( $render_url !== '' ) {
    define( 'WP_HOME', $render_url );
} elseif ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
    $scheme = ( ! empty( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] !== 'off' ) ? 'https' : 'http';
    define( 'WP_HOME', $scheme . '://' . $_SERVER['HTTP_HOST'] );
}

if ( $env_siteurl !== '' ) {
    define( 'WP_SITEURL', $env_siteurl );
} elseif ( defined( 'WP_HOME' ) ) {
    define( 'WP_SITEURL', WP_HOME );
}

// Database settings (MySQL/MariaDB when WORDPRESS_DB_HOST is provided, otherwise SQLite drop-in)
$db_host = (string) getenv( 'WORDPRESS_DB_HOST' );
define( 'DB_NAME',     getenv( 'WORDPRESS_DB_NAME' ) ?: 'jpnewsdaily' );
define( 'DB_USER',     getenv( 'WORDPRESS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) ?: '' );
define( 'DB_HOST',     $db_host !== '' ? $db_host : 'localhost' );
define( 'DB_CHARSET',  'utf8mb4' );
define( 'DB_COLLATE',  getenv( 'WORDPRESS_DB_COLLATE' ) ?: ( $db_host !== '' ? 'utf8mb4_unicode_ci' : '' ) );
define( 'WP_CACHE',    true );

// SQLite storage directory (used when wp-content/db.php drop-in is active)
define( 'DB_DIR', __DIR__ . '/wp-content/database/' );
define( 'DB_FILE', '.ht.sqlite' );
define( 'DB_PATH', __DIR__ . '/wp-content/database/.ht.sqlite' );

// Optional TLS for cloud MySQL providers (TiDB Cloud, Aiven, PlanetScale)
$db_ssl = strtolower( (string) getenv( 'WORDPRESS_DB_SSL' ) );
if ( $db_host !== '' && in_array( $db_ssl, array( '1', 'true', 'yes', 'on' ), true ) ) {
    define( 'MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL );
}

// Security keys & salts
if ( file_exists( __DIR__ . '/wp-content/.wp-salts.php' ) ) {
    require_once __DIR__ . '/wp-content/.wp-salts.php';
}

$table_prefix = getenv( 'WORDPRESS_TABLE_PREFIX' ) ?: 'wp_';

// Japanese locale & direct filesystem access for plugin/theme installs
define( 'WPLANG', 'ja' );
define( 'FS_METHOD', 'direct' );
define( 'WP_DEBUG', false );

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
WPCONFIG

# 6. Ensure standard WordPress .htaccess for pretty permalinks
cat > "${WP_PATH}/.htaccess" <<'HTACCESS'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HTACCESS

# 7. Auto-install WordPress & seed Japanese news content on first boot (idempotent)
SITE_URL="${WP_HOME:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"
SITE_URL="${SITE_URL%/}"
ADMIN_USER="${WP_ADMIN_USER:-admin}"
ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@jpnewsdaily.com}"
if [ -n "${WP_ADMIN_PASSWORD:-}" ]; then
    ADMIN_PASS="${WP_ADMIN_PASSWORD}"
else
    # No password in the image. Generate one for this boot only.
    ADMIN_PASS="$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 16)"
    if [ "${#ADMIN_PASS}" -ne 16 ]; then
        echo "[jpnewsdaily] ERROR: Could not generate a random admin password." >&2
        exit 1
    fi
    echo "[jpnewsdaily] WP_ADMIN_PASSWORD is unset. Generated a random admin password for this boot."
    echo "[jpnewsdaily] Set WP_ADMIN_PASSWORD in Render Environment Variables. The random password is applied only if WordPress is installed on this boot, and it is not printed in the logs."
fi

if ! wp core is-installed --allow-root --path="${WP_PATH}" >/dev/null 2>&1; then
    echo "[jpnewsdaily] First boot detected -> Installing WordPress (${SITE_URL})..."
    wp core install \
        --allow-root \
        --path="${WP_PATH}" \
        --url="${SITE_URL}" \
        --title="JPニュースデイリー" \
        --admin_user="${ADMIN_USER}" \
        --admin_password="${ADMIN_PASS}" \
        --admin_email="${ADMIN_EMAIL}" \
        --skip-email

    # Activate Japanese language pack
    wp language core activate ja --allow-root --path="${WP_PATH}" >/dev/null 2>&1 \
        || wp language core install ja --activate --allow-root --path="${WP_PATH}" >/dev/null 2>&1 \
        || true

    # Configure Japanese locale, JST timezone, date formats, and permalinks
    wp option update WPLANG "ja" --allow-root --path="${WP_PATH}" || true
    wp option update timezone_string "Asia/Tokyo" --allow-root --path="${WP_PATH}"
    wp option update date_format "Y年n月j日" --allow-root --path="${WP_PATH}"
    wp option update time_format "H:i" --allow-root --path="${WP_PATH}"
    wp option update blogdescription "日本の最新ニュースをリアルタイムでお届けする総合ニュースポータル" --allow-root --path="${WP_PATH}"
    wp option update default_comment_status "open" --allow-root --path="${WP_PATH}"
    wp option update comment_moderation "0" --allow-root --path="${WP_PATH}"
    wp option update comment_previously_approved "0" --allow-root --path="${WP_PATH}"
    wp option update permalink_structure "/%postname%/" --allow-root --path="${WP_PATH}"

    # Activate custom Japanese news theme
    wp theme activate jpnewsdaily --allow-root --path="${WP_PATH}"

    # Seed realistic Japanese categories, 14 news articles with featured images, and reader comments
    echo "[jpnewsdaily] Seeding Japanese categories, news articles, and comments..."
    wp eval-file /usr/local/bin/seed-content.php --allow-root --path="${WP_PATH}"

    # Flush permalinks
    wp rewrite flush --hard --allow-root --path="${WP_PATH}" || true
    echo "[jpnewsdaily] Setup complete! Admin user: ${ADMIN_USER}"
else
    echo "[jpnewsdaily] WordPress already installed."
fi

# Keep WordPress home/siteurl options aligned with env on every boot
if [ -n "${WP_HOME:-}" ]; then
    WP_HOME_NORMALIZED="${WP_HOME%/}"
    echo "[jpnewsdaily] Updating WordPress home option to ${WP_HOME_NORMALIZED}"
    wp option update home "${WP_HOME_NORMALIZED}" --allow-root --path="${WP_PATH}" || true
fi
if [ -n "${WP_SITEURL:-}" ]; then
    WP_SITEURL_NORMALIZED="${WP_SITEURL%/}"
    echo "[jpnewsdaily] Updating WordPress siteurl option to ${WP_SITEURL_NORMALIZED}"
    wp option update siteurl "${WP_SITEURL_NORMALIZED}" --allow-root --path="${WP_PATH}" || true
elif [ -n "${WP_HOME:-}" ]; then
    wp option update siteurl "${WP_HOME%/}" --allow-root --path="${WP_PATH}" || true
fi

# When the canonical custom domain is active, rewrite leftover Render host URLs only if needed
if [ "${WP_HOME%/}" = "https://jpnewsdaily.com" ] && [ "${WP_FORCE_SEARCH_REPLACE:-0}" = "1" ]; then
    echo "[jpnewsdaily] Rewriting leftover onrender.com URLs to https://jpnewsdaily.com..."
    wp search-replace 'https://jpnewsdaily.onrender.com' 'https://jpnewsdaily.com' --all-tables --precise --allow-root --path="${WP_PATH}" || true
    wp search-replace 'http://jpnewsdaily.onrender.com' 'https://jpnewsdaily.com' --all-tables --precise --allow-root --path="${WP_PATH}" || true
fi

# Activate Yoast SEO idempotently, then flush rewrite rules
wp plugin activate wordpress-seo --allow-root --path="${WP_PATH}" || true
wp rewrite flush --hard --allow-root --path="${WP_PATH}" || true

# 8. Fix ownership so Apache (www-data) can write uploads, SQLite DB, and plugins/themes
chown -R www-data:www-data "${WP_PATH}/wp-content" "${WP_PATH}/.htaccess"

echo "[jpnewsdaily] Starting Apache on 0.0.0.0:${PORT}..."
exec "$@"
