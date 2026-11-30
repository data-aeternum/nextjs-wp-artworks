# nextjs-wp-artworks: CS55.13 Assignment 13

Clone of my Assignment 12 app ([nextjs-wp-rest](https://github.com/data-aeternum/nextjs-wp-rest)).
The home page and dynamic route now render an **Artwork** custom post type whose
custom fields come from a **custom SQL query** in my WordPress child theme.

- WordPress site (Pantheon): https://dev-full-stack-project-awesome.pantheonsite.io/
- Custom endpoint: https://dev-full-stack-project-awesome.pantheonsite.io/wp-json/twentytwentyfive-child/v1/artworks
  (append an ID, e.g. `/artworks/15`, for a single artwork)
- Custom post type `artwork`, registered in the child theme's `functions.php`
- Secure Custom Fields field group "Artwork Details": `artist`, `year_created`, `medium`, `museum`, `description`
- The endpoint's callback uses the global `$wpdb` object to `INNER JOIN` `wp_posts` with
  `wp_postmeta` on post ID, then `GROUP BY` + `MAX(CASE ...)` turns each field's meta row
  into its own column, giving one JSON object per artwork
- Child theme source: `wordpress/twentytwentyfive-child/` (`style.css` + `functions.php`)
- Data layer: `lib/data.js` uses the Node `got` module (`getAllIds`, `getSortedList`, `getData`)
- Pages: `pages/index.js` (artwork list, oldest first) and `pages/[id].js` (one artwork per dynamic route)

```bash
npm install
npm run dev
```
