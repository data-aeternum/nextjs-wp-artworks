<?php
/**
 * Twenty Twenty-Five Child - functions.php
 *
 * Step 1: load the parent theme stylesheet.
 */
add_action( 'wp_enqueue_scripts', 'enqueue_parent_styles' );
function enqueue_parent_styles() {
	wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
}

/**
 * Step 2: register the custom REST API routes.
 *
 *   /wp-json/twentytwentyfive-child/v1/latest-posts/<category-id>  -> posts in one category
 *   /wp-json/twentytwentyfive-child/v1/latest-posts                -> all published posts
 */
add_action( 'rest_api_init', function () {
	register_rest_route( 'twentytwentyfive-child/v1', 'latest-posts/(?P<category_id>\d+)', array(
		'methods'             => 'GET',
		'callback'            => 'get_latest_posts_by_category',
		'permission_callback' => '__return_true',
		'args'                => array(
			'category_id' => array(
				'validate_callback' => function ( $param ) {
					return is_numeric( $param );
				},
				'sanitize_callback' => 'absint',
			),
		),
	) );

	register_rest_route( 'twentytwentyfive-child/v1', 'latest-posts', array(
		'methods'             => 'GET',
		'callback'            => 'get_latest_posts_by_category',
		'permission_callback' => '__return_true',
	) );
} );

/**
 * Step 3: the callback. Returns an array of posts as JSON, or a 404 error
 * when the category has no posts.
 */
function get_latest_posts_by_category( $request ) {

	$args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);

	if ( ! empty( $request['category_id'] ) ) {
		$args['category'] = $request['category_id'];
	}

	$posts = get_posts( $args );

	if ( empty( $posts ) ) {
		return new WP_Error( 'empty_category', 'There are no posts to display', array( 'status' => 404 ) );
	}

	// Add a few derived fields the Next.js app uses (plain-text excerpt, author name, permalink).
	$data = array();
	foreach ( $posts as $post ) {
		$item               = (array) $post;
		$item['author_name'] = get_the_author_meta( 'display_name', $post->post_author );
		$item['excerpt']     = wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
		$item['permalink']   = get_permalink( $post );
		$item['categories']  = wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) );
		$data[]              = $item;
	}

	$response = new WP_REST_Response( $data );
	$response->set_status( 200 );

	return $response;
}

/* ==========================================================================
 * Assignment 13: custom post type + custom SQL query + custom REST endpoint
 * ========================================================================== */

/**
 * Step 4: register the "artwork" custom post type.
 * Its custom fields (artist, year_created, medium, museum, description)
 * are defined in a Secure Custom Fields (SCF) field group in the admin UI,
 * and SCF stores each field value as a row in the wp_postmeta table.
 */
add_action( 'init', 'register_artwork_post_type' );
function register_artwork_post_type() {
	register_post_type( 'artwork', array(
		'labels'       => array(
			'name'          => 'Artworks',
			'singular_name' => 'Artwork',
			'add_new_item'  => 'Add New Artwork',
			'edit_item'     => 'Edit Artwork',
		),
		'public'       => true,
		'has_archive'  => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-art',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		'rewrite'      => array( 'slug' => 'artworks' ),
	) );
}

/**
 * Step 5: register the custom REST API routes for artworks.
 *
 *   /wp-json/twentytwentyfive-child/v1/artworks        -> all published artworks
 *   /wp-json/twentytwentyfive-child/v1/artworks/<id>   -> one artwork
 */
add_action( 'rest_api_init', function () {
	register_rest_route( 'twentytwentyfive-child/v1', 'artworks', array(
		'methods'             => 'GET',
		'callback'            => 'get_artworks_via_sql',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'twentytwentyfive-child/v1', 'artworks/(?P<id>\d+)', array(
		'methods'             => 'GET',
		'callback'            => 'get_artworks_via_sql',
		'permission_callback' => '__return_true',
		'args'                => array(
			'id' => array( 'sanitize_callback' => 'absint' ),
		),
	) );
} );

/**
 * Step 6: the callback, with a custom SQL query through the global $wpdb object.
 *
 * SCF keeps each custom field as its own row in wp_postmeta (post_id, meta_key,
 * meta_value), so the query JOINs wp_posts to wp_postmeta on post ID, then uses
 * GROUP BY + MAX(CASE ...) to turn those rows into one column per field, giving
 * one row per artwork.
 */
function get_artworks_via_sql( $request ) {
	global $wpdb;

	$sql = "
		SELECT
			p.ID,
			p.post_title,
			p.post_name,
			p.post_date,
			MAX( CASE WHEN pm.meta_key = 'artist'       THEN pm.meta_value END ) AS artist,
			MAX( CASE WHEN pm.meta_key = 'year_created' THEN pm.meta_value END ) AS year_created,
			MAX( CASE WHEN pm.meta_key = 'medium'       THEN pm.meta_value END ) AS medium,
			MAX( CASE WHEN pm.meta_key = 'museum'       THEN pm.meta_value END ) AS museum,
			MAX( CASE WHEN pm.meta_key = 'description'  THEN pm.meta_value END ) AS description
		FROM {$wpdb->posts} AS p
		INNER JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
		WHERE p.post_type = %s
			AND p.post_status = 'publish'
	";
	$params = array( 'artwork' );

	// Optional: narrow to a single artwork when an ID is in the URL.
	if ( ! empty( $request['id'] ) ) {
		$sql     .= ' AND p.ID = %d';
		$params[] = $request['id'];
	}

	$sql .= ' GROUP BY p.ID, p.post_title, p.post_name, p.post_date ORDER BY p.post_title ASC';

	// $wpdb->prepare() escapes the values to protect against SQL injection.
	$results = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

	if ( empty( $results ) ) {
		return new WP_Error( 'no_artworks', 'There are no artworks to display', array( 'status' => 404 ) );
	}

	return new WP_REST_Response( $results, 200 );
}
