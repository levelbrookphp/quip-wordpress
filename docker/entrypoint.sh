#!/bin/sh
set -e
cd /app

# ── Ensure the SQLite volume is writable ──────────────────────────────────────
# On first deploy the named volume is empty — wp-config.php uses /app/database/.
mkdir -p database
chmod -R 777 database 2>/dev/null || true

# ── Re-seed if the database is fresh (volume was wiped / first deploy) ────────
DB_FILE="database/quip.sqlite3"
if [ ! -f "$DB_FILE" ] || [ "$(sqlite3 "$DB_FILE" 'SELECT COUNT(*) FROM wp_quips;' 2>/dev/null || echo 0)" = "0" ]; then
    echo "[entrypoint] Fresh database — running WP install + seed via wp-cli..."
    wp --path=/app/webroot --allow-root core install \
        --url="${WP_HOME:-https://wordpress.levelbrook.com}" \
        --title="Quip on WordPress" \
        --admin_user="quip_admin" \
        --admin_password="$(cat /dev/urandom | tr -dc 'A-Za-z0-9!@#$%' | head -c 24 || true)" \
        --admin_email="levelbrookteam@gmail.com" \
        --skip-email 2>/dev/null || true

    wp --path=/app/webroot --allow-root plugin activate sqlite-database-integration 2>/dev/null || true
    wp --path=/app/webroot --allow-root plugin activate quip-board 2>/dev/null || true
    wp --path=/app/webroot --allow-root theme activate quip-theme 2>/dev/null || true

    # Flush rewrites so /quips/ID routes work.
    wp --path=/app/webroot --allow-root rewrite flush 2>/dev/null || true
    echo "[entrypoint] Seed complete."
else
    echo "[entrypoint] Database exists — skipping install."
    # Still update the siteurl/home in case WP_HOME changed (e.g. staging vs prod).
    wp --path=/app/webroot --allow-root option update siteurl "${WP_HOME:-https://wordpress.levelbrook.com}" 2>/dev/null || true
    wp --path=/app/webroot --allow-root option update home    "${WP_HOME:-https://wordpress.levelbrook.com}" 2>/dev/null || true
fi

# ── Ensure wp-content is writable ─────────────────────────────────────────────
chmod -R 775 /app/webroot/wp-content 2>/dev/null || true

exec frankenphp run --config /etc/frankenphp/Caddyfile
