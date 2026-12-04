<?php
/**
 * Plugin Name: Place Reviews for WordPress
 * Description: Displays reviews from Google Places with author attribution and a link to Google Maps.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: John McDonald
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

function place_reviews_get_place( $place_id, $key ) {
    // Reuse the response for multiple shortcodes in this request only.
    static $places = array();

    if ( ! array_key_exists( $place_id, $places ) ) {
        $response = wp_remote_get(
            'https://places.googleapis.com/v1/places/' . rawurlencode( $place_id ),
            array(
                'timeout'     => 4,
                'redirection' => 0,
                'headers'     => array(
                    'X-Goog-Api-Key'   => $key,
                    'X-Goog-FieldMask' => 'displayName,rating,reviews,googleMapsUri,attributions',
                ),
            )
        );

        $places[ $place_id ] = array();
        if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $place = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( is_array( $place ) ) {
                $places[ $place_id ] = $place;
            }
        }
    }

    return $places[ $place_id ];
}

function place_reviews_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'limit' => 3 ), $atts, 'place_reviews' );
    $limit = max( 1, min( 5, (int) $atts['limit'] ) );
    $place_id = defined( 'PLACE_REVIEWS_PLACE_ID' ) ? trim( PLACE_REVIEWS_PLACE_ID ) : '';
    $key = defined( 'PLACE_REVIEWS_API_KEY' ) ? trim( PLACE_REVIEWS_API_KEY ) : '';

    if ( ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $place_id ) ) {
        return '';
    }

    $maps_url = add_query_arg(
        array( 'api' => '1', 'query' => 'Google Maps', 'query_place_id' => $place_id ),
        'https://www.google.com/maps/search/'
    );

    if ( '' !== $key && ! headers_sent() ) {
        nocache_headers();
    }

    $place = '' !== $key ? place_reviews_get_place( $place_id, $key ) : array();
    $maps_url = $place['googleMapsUri'] ?? $maps_url;
    $reviews = array_slice( $place['reviews'] ?? array(), 0, $limit );

    ob_start();
    ?>
    <div class="place-reviews" style="border:1px solid #aaa;padding:1rem">
        <?php if ( ! empty( $place['displayName']['text'] ) ) : ?>
            <h2><?php echo esc_html( $place['displayName']['text'] ); ?></h2>
        <?php endif; ?>
        <?php if ( isset( $place['rating'] ) ) : ?>
            <p><strong><?php echo esc_html( $place['rating'] ); ?>/5</strong> overall rating</p>
        <?php endif; ?>
        <?php if ( $reviews ) : ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr));gap:1rem">
                <?php foreach ( $reviews as $review ) : ?>
                    <?php
                    $author = $review['authorAttribution']['displayName'] ?? '';
                    $profile = esc_url( $review['authorAttribution']['uri'] ?? '', array( 'https' ) );
                    $photo = esc_url( $review['authorAttribution']['photoUri'] ?? '', array( 'https' ) );
                    if ( '' === $author ) {
                        continue;
                    }
                    ?>
                    <article style="border:1px solid #aaa;padding:1rem">
                        <?php if ( $photo ) : ?>
                            <img src="<?php echo $photo; ?>" alt="" loading="lazy" width="40" height="40">
                        <?php endif; ?>
                        <strong>
                            <?php if ( $profile ) : ?>
                                <a href="<?php echo $profile; ?>"><?php echo esc_html( $author ); ?></a>
                            <?php else : ?>
                                <?php echo esc_html( $author ); ?>
                            <?php endif; ?>
                        </strong>
                        <p><?php echo esc_html( $review['rating'] ?? '' ); ?>/5</p>
                        <p><?php echo nl2br( esc_html( $review['text']['text'] ?? '' ) ); ?></p>
                        <?php if ( ! empty( $review['googleMapsUri'] ) ) : ?>
                            <a href="<?php echo esc_url( $review['googleMapsUri'] ); ?>">Read this review</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php foreach ( $place['attributions'] ?? array() as $attribution ) : ?>
            <p><?php if ( ! empty( $attribution['providerUri'] ) ) : ?>
                <a href="<?php echo esc_url( $attribution['providerUri'] ); ?>"><?php echo esc_html( $attribution['provider'] ?? '' ); ?></a>
            <?php else : ?>
                <?php echo esc_html( $attribution['provider'] ?? '' ); ?>
            <?php endif; ?></p>
        <?php endforeach; ?>
        <p style="display:flex;flex-wrap:wrap;align-items:center;gap:.75rem;margin-bottom:0">
            <span translate="no" style="background:#fff;color:#5e5e5e;font:400 14px Roboto,sans-serif;letter-spacing:normal;white-space:nowrap;padding:.25rem">Google Maps</span>
            <a href="<?php echo esc_url( $maps_url ); ?>">View reviews</a>
        </p>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'place_reviews', 'place_reviews_shortcode' );
if ( ! shortcode_exists( 'rry_google_reviews' ) ) {
    add_shortcode( 'rry_google_reviews', 'place_reviews_shortcode' );
}
