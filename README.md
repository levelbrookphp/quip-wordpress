# Quip — on WordPress

A tiny public message board — the **same app**, built in six PHP frameworks by
[Levelbrook Consulting](https://consulting.levelbrook.com) to demonstrate PHP
staff-augmentation range.

Live: **https://wordpress.levelbrook.com**  
Compare: **https://consulting.levelbrook.com/php-staff-augmentation/**

---

## What this demonstrates (WordPress idioms)

| Idiom | Where |
|---|---|
| **Custom DB table via `dbDelta`** | `quip-board.php` → `quip_create_table()` |
| **`register_activation_hook`** | Plugin activation creates table, seeds data, flushes rewrites |
| **Shortcode registration** | `[quip_board]` shortcode renders the full board |
| **`wp_nonce_field` / `wp_verify_nonce`** | CSRF protection on the post form |
| **`sanitize_text_field` / `wp_kses`** | Input sanitization |
| **`$wpdb->prepare`** | Parameterized queries — no raw SQL interpolation |
| **Custom query vars + `add_rewrite_rule`** | `/quips/{id}` permalink routing |
| **`template_redirect` hook** | Intercepts custom routes before WP renders a theme |
| **Must-use plugin** | `quip-health.php` handles `/up` health check + session bootstrap |
| **Custom theme** | Minimal classic theme matches the shared family design |
| **SQLite drop-in** | Official `sqlite-database-integration` plugin — no MySQL |
| **`wp_safe_redirect`** | Post-Redirect-Get pattern with session flash |

---

## Stack

- **WordPress 6.8** (core)
- **Plugin:** `quip-board` (custom, in `wp-content/plugins/quip-board/`)
- **Theme:** `quip-theme` (custom, minimal classic theme)
- **DB:** SQLite via `sqlite-database-integration` plugin + `db.php` drop-in
- **Runtime:** FrankenPHP 1 · PHP 8.4 · Caddy
- **Deploy:** Kamal 2 → Hetzner (5.78.108.109), behind kamal-proxy

---

## Local dev

Requires PHP 8+ and the `sqlite3` extension.

```bash
cd quip-wordpress

# The WordPress install + SQLite DB are already baked in the repo.
# Just start the PHP built-in server:
php -S 127.0.0.1:8085 -t webroot webroot/index.php

# Test:
curl http://127.0.0.1:8085/up          # → 200 ok
curl http://127.0.0.1:8085/            # → 200 (quip board)
curl http://127.0.0.1:8085/quips/1     # → 200 (seeded quip)
```

---

## Deploy (Kamal)

```bash
# From the repo root:
export KAMAL_REGISTRY_PASSWORD=localpw123
kamal deploy
```

Kamal builds the image on the Hetzner box (amd64), pushes to the box-local
registry, and starts the container behind kamal-proxy with auto-TLS for
`wordpress.levelbrook.com`.

DNS: add `A wordpress → 5.78.108.109` (DNS-only, no proxy) before deploying.

---

## Architecture notes

- **Install strategy:** baked at build time. WordPress is installed via `wp-cli`
  locally and the resulting SQLite file is committed to the repo (`database/`).
  The Dockerfile copies the entire `webroot/` + `database/` into the image. The
  entrypoint only re-installs if the mounted volume is empty (first deploy).
  This avoids fragile online installs inside a running container.

- **SQLite volume:** Kamal mounts `quip_wordpress_data` at `/app/database` so the
  SQLite file persists across deploys. The image's baked-in DB acts as a seed for
  the first deploy; after that the volume takes over.

- **Routing:** WordPress rewrite rules handle `/quips/(\d+)` → `quip_id` query var
  and `/quips/` → `quip_action=post`. The `template_redirect` hook renders these
  directly without going through the full WP template hierarchy.

- **Sessions for flash:** The must-use plugin starts PHP sessions before WP sends
  any headers. This is the standard WP pattern for stateless flash messages without
  a transients or meta overhead.

---

Built by [Levelbrook Consulting](https://consulting.levelbrook.com) · PHP staff augmentation  
[hire our PHP team →](mailto:levelbrookteam@gmail.com?subject=PHP%20staff%20augmentation)
