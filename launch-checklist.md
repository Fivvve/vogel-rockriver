# Launch Checklist

Site: https://vps31405.cubepath.net/

- [x] PASS - Pre-migration UpdraftPlus backup and SQL export saved outside LocalWP.
- [x] PASS - Site files and database migrated to `/var/www/vogel-rockriver`.
- [x] PASS - `wp search-replace` ran with `--skip-columns=guid --dry-run` first (43 replacements), then real run.
- [x] PASS - Settings > General `siteurl` and `home` both match `https://vps31405.cubepath.net`.
- [x] FIXED - Removed 4 hardcoded `.local` links in theme templates and cleared WP Super Cache; 0 `.local` links left in page source.
- [x] PASS - Flushed permalinks (`wp rewrite flush --hard`); all pages and `/trips/` routes return 200.
- [x] FIXED - Checked 6 pages in Chrome console; fixed 2 stale thumbnail 404s on Home (`1024x484` and `1024x682`), now 0 console errors.
- [x] FIXED - Added missing `Manrope` woff2 font to child theme and exported the 3 Rock River block patterns into `patterns/`.
- [x] PASS - `trip` CPT, `difficulty` taxonomy, custom fields, bindings and shortest-first sorting all work live.
- [x] PASS - `[rockriver_trips]` (Rentals) and `[rockriver_group_form]` (Groups) render with enqueued CSS/JS and escaped output.
- [x] FIXED - Updated `/vogel-app/` API URL to be relative; loads all 6 live trips and filters by difficulty with 0 errors.
- [x] FIXED - Changed all 4 WordPress user passwords to unique live passwords and kept 2FA on for `vogel-admin`.
- [x] FIXED - `DISALLOW_FILE_EDIT` on, `WP_DEBUG` off, `WP_ENVIRONMENT_TYPE` set to `production`, salts shuffled, deleted `ipsum` theme and `query-monitor`, updated plugins, removed "coming soon" text.
- [x] FIXED - Fixed WP Super Cache Linux paths, turned on PHP 8.3 OPcache, upgraded from PHP 8.2 locally to PHP 8.3.6 live.
- [x] PASS - Enabled Let's Encrypt HTTPS with Certbot on `https://vps31405.cubepath.net` (301 redirect, `certbot renew --dry-run` passed, 0 mixed-content warnings). Custom-domain HTTPS plan is in `migration-log.md`.
