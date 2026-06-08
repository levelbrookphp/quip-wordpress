# Quip (WordPress) — single-container FrankenPHP image.
# kamal-proxy terminates TLS and forwards plain HTTP to :80 inside the container.
#
# Strategy: bake the full WordPress install + plugin activation + seeded DB into
# the image at build time (via wp-cli during the build). Runtime entrypoint only
# needs to re-seed if the SQLite volume is fresh and ensure write perms.
# This is far more reliable than a long online-install at first boot.

FROM dunglas/frankenphp:1-php8.4

# Extensions WordPress + SQLite integration need.
RUN install-php-extensions pdo_sqlite opcache intl zip gd exif

# wp-cli (downloaded at build time — no PHP version dependency on the host).
RUN curl -sL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
        -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

# sqlite3 binary for diagnostics.
RUN apt-get update -qq && apt-get install -y --no-install-recommends sqlite3 && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# ── Copy the pre-built WP tree ────────────────────────────────────────────────
# We copy the full webroot (WordPress core + plugins + our theme), the database
# directory (with the baked-in SQLite), and the entrypoint.
COPY webroot/ ./webroot/
COPY database/ ./database/
COPY docker/Caddyfile    /etc/frankenphp/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/quip-entrypoint
RUN chmod +x /usr/local/bin/quip-entrypoint

# Pre-create writable dirs and set permissions.
RUN mkdir -p database \
    && chmod -R 775 database webroot/wp-content \
    && chown -R www-data:www-data database webroot/wp-content 2>/dev/null || true

# Listen on plain HTTP :80 (TLS is handled upstream by kamal-proxy).
ENV SERVER_NAME=:80
# WordPress URL — override at runtime via deploy.yml env.
ENV WP_HOME=https://wordpress.levelbrook.com

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/quip-entrypoint"]
