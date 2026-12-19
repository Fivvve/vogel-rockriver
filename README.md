# Rock River Outfitters

Final project for CMS 2 by Travis Vogel. Built for Rock River Outfitters, a small kayak and canoe rental shop in Oregon, Illinois.

Live site: https://vps31405.cubepath.net/
REST API trip page: https://vps31405.cubepath.net/vogel-app/

## What I built

- `themes/rockriver/` - Twenty Twenty-Five child theme with `theme.json` colors and fonts (Bitter and Manrope), custom templates, header/footer parts, 3 block patterns, and the `night-paddle` dark style variation.
- `plugins/rockriver-core/` - Site plugin that registers the `trip` post type, `difficulty` taxonomy, and 9 custom fields with block bindings and distance sorting. Also adds the `[rockriver_trips]` and `[rockriver_group_form]` shortcodes with enqueued CSS/JS and escaped output.
- `vogel-app/` - Standalone HTML/CSS/JS trip finder that loads and filters live trips from the WordPress REST API.
- `migration-log.md` and `launch-checklist.md` - Notes from moving the site to the server and checking it before launch.

## Install

1. Install WordPress (PHP 8.3+) with the Twenty Twenty-Five parent theme.
2. Drop `themes/rockriver` into `wp-content/themes/` and activate it.
3. Drop `plugins/rockriver-core` into `wp-content/plugins/` and activate it.
4. Put `vogel-app` in the WordPress root folder so it loads at `/vogel-app/`.
5. Save Settings > Permalinks (or run `wp rewrite flush --hard`) so `/trips/` works.
6. Install UpdraftPlus, Two Factor and WP Super Cache, and put `[rockriver_trips]` on Rentals and `[rockriver_group_form]` on Groups.
