# Rock River Core

Site plugin for Rock River Outfitters, my client for Content Management Systems 2. It holds the custom content and shortcodes so they stay put even if the site changes themes.

## What it registers (Week 4)

- The `trip` post type. It shows up as Trips in the dashboard with a map icon, and the archive uses the `trips` slug.
- The `difficulty` taxonomy for trips, with Beginner, Intermediate and Advanced.
- Nine custom fields on each trip: `launch_site`, `takeout_site`, `distance_miles`, `paddle_time`, `price`, `min_age`, `start_times`, `season` and `is_guided`.
- Block bindings formatting (`block_bindings_source_value`) for price, distance, minimum age and guided labels.
- Archive sorting (`pre_get_posts`) so the Trips archive and difficulty pages list shortest trips first by `distance_miles`.

## Shortcodes and assets (Week 5)

- `[rockriver_trips]` lists published trips as cards sorted by distance, with optional `difficulty` and `limit` attributes and interactive difficulty filter buttons.
- `[rockriver_group_form]` outputs the group outing request form with WordPress nonce verification, input sanitization and a live group-discount note.
- Plugin styles (`assets/rockriver-core.css`) and script (`assets/rockriver-core.js`) are registered on `wp_enqueue_scripts` and only enqueued when a shortcode runs.
- All dynamic values are escaped on output with `esc_html()`, `esc_url()`, `esc_attr()` and `esc_textarea()`.

Made by Travis Vogel for Content Management Systems 2.
