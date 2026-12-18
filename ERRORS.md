# ERRORS

## 2026-12-18 – Setting up a local WordPress + WooCommerce test site in this cloud session
**Didn't work:**
- Downloading WordPress or plugin zips from codeload.github.com (blocked for repos not attached to the session).
- wordpress.org downloads (host not allowed).
- `composer install` as root (post-install script aborts).
- Activating WooCommerce built from source (missing `includes/react-admin/feature-config.php`).

**Worked:**
- `git clone --depth 1` of public repos through the git proxy: WordPress/WordPress at tag 6.7.1, WordPress/sqlite-database-integration (plugin is in `packages/plugin-sqlite-database-integration`, copy with `cp -rL`), woocommerce/woocommerce at tag 9.5.1.
- `COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev` in `plugins/woocommerce`.
- `php bin/generate-feature-config.php`.
- WP-CLI phar from GitHub releases with `--allow-root`.
- `php -S 127.0.0.1:8099`, with Playwright launched using `--no-proxy-server`.

**Note for next time:** WooCommerce frontend JS/CSS isn't built this way (404s), so the PHP cart and checkout redirect can be tested, but not the look of the checkout page. Product data can be copied from the live Store API (`/wp-json/wc/store/v1/products?category=ID&per_page=100`).
