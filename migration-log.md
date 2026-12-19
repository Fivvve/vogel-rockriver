# Migration Log

Moved Rock River Outfitters from `http://vogel-rockriver.local` (LocalWP) to `https://vps31405.cubepath.net/` (Ubuntu 24.04, Apache, PHP 8.3, MariaDB, IP `144.225.147.38`) on Dec 18, 2026.

## Method

I backed up the local site first with UpdraftPlus and a SQL dump, then moved it using SFTP and WP-CLI. On the server I set up Apache, PHP 8.3, MariaDB and WP-CLI, uploaded the WordPress files into `/var/www/vogel-rockriver`, updated `wp-config.php` for the live database, and imported the SQL file with `wp db import`. Then I ran `wp search-replace` with `--skip-columns=guid --dry-run` first, ran the real replace, flushed permalinks, deleted Query Monitor, updated the remaining plugins, shuffled salts, and changed all the WordPress passwords.

## Dry-run output

```bash
wp search-replace 'http://vogel-rockriver.local' 'http://144.225.147.38' --skip-columns=guid --dry-run --report-changed-only
```

![wp search-replace dry run](screenshots/dry-run-search-replace.png)

## Issues I hit and fixed

- `btctvogel` didn't have `sudo` at first and the server had no LAMP stack yet. Got sudo added and installed Apache, PHP 8.3, MariaDB and WP-CLI.
- LocalWP's MySQL runs on port `10018` instead of `3306`, so `wp db export` failed locally. Exported with `mysqldump -h 127.0.0.1 -P 10018` instead.
- Four buttons in my child theme `.html` templates still had hardcoded `http://vogel-rockriver.local` links since `wp search-replace` only touches the database. Switched them to relative paths (`/trips/`, `/news/`, `/groups/`).
- WP Super Cache still had my Windows `D:\` path in `wp-config.php` and `wp-cache-config.php`, and served stale cached HTML after I fixed the templates. Updated the paths to `/var/www/vogel-rockriver/` and wiped the cache folder.
- `theme.json` pointed to `Manrope-VariableFont_wght.woff2` in the child theme, which caused a 404. Copied the font file over from Twenty Twenty-Five.
- Two image thumbnails on the Home page returned 404 (`1024x485` and `1024x683`) because resizing them in Lab 6 changed them to `1024x484` and `1024x682`. Updated those filenames with `wp search-replace` and cleared the cache.
- Updated `admin_email` off `.local`, and changed `vogel-app/app.js` to use a relative `../wp-json/wp/v2/` URL.

## Adding HTTPS on a real launch

For a real client domain like `rockriveroutfitters.com`, I'd point the domain's DNS `A` records to the server IP, add the domain to the Apache virtual host, and run `sudo certbot --apache -d rockriveroutfitters.com -d www.rockriveroutfitters.com --redirect` to get a free Let's Encrypt cert with automatic renewals and a 301 redirect from HTTP. After testing `certbot renew --dry-run`, I'd run `wp search-replace` from `http://` to `https://` (`--skip-columns=guid`), clear the cache, and check the browser console for mixed-content warnings. I also went ahead and ran Certbot on `vps31405.cubepath.net` here so the live site loads cleanly over HTTPS with zero console or mixed-content errors.
