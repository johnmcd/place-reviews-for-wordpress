# Place Reviews for WordPress

Display a Google Maps rating and review cards with a WordPress shortcode. The plugin supports one place per site and preserves the order of reviews returned by Google.

## Install

1. Copy the `place-reviews-for-wordpress` folder into `wp-content/plugins/` or upload the plugin ZIP via **Plugins → Add New Plugin → Upload Plugin**.
2. In Google Cloud, enable **Places API (New)** for a project with billing enabled. Restrict the key to Places API (New) and, where supported by your host, to your server's outbound IP. Set a quota appropriate for your traffic.
3. Add these settings to `wp-config.php` above the line that loads WordPress. Keep this file and your key out of Git.

   ```php
   define( 'PLACE_REVIEWS_API_KEY', 'YOUR_SERVER_API_KEY' );
   define( 'PLACE_REVIEWS_PLACE_ID', 'YOUR_GOOGLE_PLACE_ID' );
   ```

4. Activate **Place Reviews for WordPress** and add a Shortcode block with `[place_reviews limit="3"]`.
5. Exclude pages containing the shortcode from full-page caches and CDN caching. Visit the page and verify the business name, rating, author attribution, and Google Maps link.

## Behavior

- `limit` accepts 1–5, with a default of 3. Google selects the reviews available to display.
- Each uncached page request rendering the shortcode can make one billable Place Details request. The plugin holds the result in memory for that request and does not store reviews in WordPress or on disk.
- A missing key or failed response falls back to a Google Maps link when a place ID is configured.
- The legacy shortcode `[rry_google_reviews]` also works after switching plugins. Reconfigure the place ID and key and retire any cron job that ran the original plugin's refresh script.
- Requires WordPress 6.0+ and PHP 7.4+. Review Google’s requirements for attribution, privacy policy, and terms before deploying.

[Places API documentation](https://developers.google.com/maps/documentation/places/web-service/place-details) · [Google Maps attribution and policies](https://developers.google.com/maps/documentation/places/web-service/policies)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
