# Rock River Outfitters Trips App

Standalone HTML/CSS/JavaScript page for displaying and filtering Rock River Outfitters `trip` custom post type entries from the WordPress REST API (`/wp-json/wp/v2/trip` and `/wp-json/wp/v2/difficulty`).

## Features
- Displays trip featured images, titles, prices, distances, paddle times, and seasons using `textContent`
- Filters trips by `difficulty` taxonomy with active button state
- Live keyword search via `&search=` with empty-state handling
- Responsive grid (1 column on mobile, 2 on tablet, 3 on desktop) styled with the Rock River Outfitters brand palette
