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
 * Assignments 13 + 14: three custom post types, three custom SQL queries,
 * three custom REST API endpoints
 * ========================================================================== */

/**
 * Step 4: register three custom post types: artwork, artist and museum.
 * Each one has its own Secure Custom Fields (SCF) field group in the admin UI:
 *   artwork: artist, year_created, medium, museum, description
 *   artist:  nationality, birth_year, death_year, movement
 *   museum:  city, country, year_established, collection_focus
 * SCF stores every field value as a row in the wp_postmeta table.
 */
add_action( 'init', 'register_gallery_post_types' );
function register_gallery_post_types() {
	$types = array(
		'artwork' => array( 'Artworks', 'Artwork', 'dashicons-art' ),
		'artist'  => array( 'Artists', 'Artist', 'dashicons-admin-users' ),
		'museum'  => array( 'Museums', 'Museum', 'dashicons-building' ),
	);

	foreach ( $types as $slug => $t ) {
		register_post_type( $slug, array(
			'labels'       => array(
				'name'          => $t[0],
				'singular_name' => $t[1],
				'add_new_item'  => 'Add New ' . $t[1],
				'edit_item'     => 'Edit ' . $t[1],
			),
			'public'       => true,
			'has_archive'  => true,
			'show_in_rest' => true,
			'menu_icon'    => $t[2],
			'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
			'rewrite'      => array( 'slug' => $slug . 's' ),
		) );
	}
}

/**
 * Step 5: register the custom REST API routes, one pair per post type.
 *
 *   /wp-json/twentytwentyfive-child/v1/artworks   (and /artworks/<id>)
 *   /wp-json/twentytwentyfive-child/v1/artists    (and /artists/<id>)
 *   /wp-json/twentytwentyfive-child/v1/museums    (and /museums/<id>)
 */
add_action( 'rest_api_init', function () {
	$routes = array(
		'artworks' => 'get_artworks_via_sql',
		'artists'  => 'get_artists_via_sql',
		'museums'  => 'get_museums_via_sql',
	);

	foreach ( $routes as $route => $callback ) {
		register_rest_route( 'twentytwentyfive-child/v1', $route, array(
			'methods'             => 'GET',
			'callback'            => $callback,
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'twentytwentyfive-child/v1', $route . '/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => $callback,
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array( 'sanitize_callback' => 'absint' ),
			),
		) );
	}
} );

/**
 * Step 6: three callbacks, each with its own custom SQL query through the
 * global $wpdb object.
 *
 * SCF keeps each custom field as its own row in wp_postmeta (post_id, meta_key,
 * meta_value), so every query JOINs wp_posts to wp_postmeta on post ID, uses a
 * WHERE clause to keep only one custom post type (never "post" or "page"), and
 * uses GROUP BY + MAX(CASE ...) to turn the meta rows into one column per field.
 */

// Query 1 of 3: artworks.
function get_artworks_via_sql( $request ) {
	global $wpdb;

	$sql = "
		SELECT
			p.ID,
			p.post_title,
			p.post_name,
			p.post_date,
			p.post_content,
			MAX( CASE WHEN pm.meta_key = 'artist'       THEN pm.meta_value END ) AS artist,
			MAX( CASE WHEN pm.meta_key = 'year_created' THEN pm.meta_value END ) AS year_created,
			MAX( CASE WHEN pm.meta_key = 'medium'       THEN pm.meta_value END ) AS medium,
			MAX( CASE WHEN pm.meta_key = 'museum'       THEN pm.meta_value END ) AS museum,
			MAX( CASE WHEN pm.meta_key = 'description'  THEN pm.meta_value END ) AS description,
			MAX( img.meta_value ) AS image_file
		FROM {$wpdb->posts} AS p
		INNER JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
		-- The featured image: the post's _thumbnail_id meta row holds the ID of an
		-- attachment post, whose _wp_attached_file meta row holds the file path.
		LEFT JOIN {$wpdb->postmeta} AS thumb
			ON thumb.post_id = p.ID AND thumb.meta_key = '_thumbnail_id'
		LEFT JOIN {$wpdb->postmeta} AS img
			ON img.post_id = thumb.meta_value AND img.meta_key = '_wp_attached_file'
		WHERE p.post_type = 'artwork'
			AND p.post_status = 'publish'
	";

	return run_gallery_query( $sql, $request, 'artworks' );
}

// Query 2 of 3: artists.
function get_artists_via_sql( $request ) {
	global $wpdb;

	$sql = "
		SELECT
			p.ID,
			p.post_title,
			p.post_name,
			p.post_date,
			p.post_content,
			MAX( CASE WHEN pm.meta_key = 'nationality' THEN pm.meta_value END ) AS nationality,
			MAX( CASE WHEN pm.meta_key = 'birth_year'  THEN pm.meta_value END ) AS birth_year,
			MAX( CASE WHEN pm.meta_key = 'death_year'  THEN pm.meta_value END ) AS death_year,
			MAX( CASE WHEN pm.meta_key = 'movement'    THEN pm.meta_value END ) AS movement
		FROM {$wpdb->posts} AS p
		INNER JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
		WHERE p.post_type = 'artist'
			AND p.post_status = 'publish'
	";

	return run_gallery_query( $sql, $request, 'artists' );
}

// Query 3 of 3: museums.
function get_museums_via_sql( $request ) {
	global $wpdb;

	$sql = "
		SELECT
			p.ID,
			p.post_title,
			p.post_name,
			p.post_date,
			p.post_content,
			MAX( CASE WHEN pm.meta_key = 'city'             THEN pm.meta_value END ) AS city,
			MAX( CASE WHEN pm.meta_key = 'country'          THEN pm.meta_value END ) AS country,
			MAX( CASE WHEN pm.meta_key = 'year_established' THEN pm.meta_value END ) AS year_established,
			MAX( CASE WHEN pm.meta_key = 'collection_focus' THEN pm.meta_value END ) AS collection_focus
		FROM {$wpdb->posts} AS p
		INNER JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
		WHERE p.post_type = 'museum'
			AND p.post_status = 'publish'
	";

	return run_gallery_query( $sql, $request, 'museums' );
}

/**
 * Shared finish for the three queries: optionally narrow to one ID (passed
 * through $wpdb->prepare() to protect against SQL injection), group the meta
 * rows into one row per post, sort by title, build image URLs, and return JSON.
 */
function run_gallery_query( $sql, $request, $label ) {
	global $wpdb;

	if ( ! empty( $request['id'] ) ) {
		$sql .= $wpdb->prepare( ' AND p.ID = %d', $request['id'] );
	}

	$sql .= ' GROUP BY p.ID, p.post_title, p.post_name, p.post_date, p.post_content ORDER BY p.post_title ASC';

	$results = $wpdb->get_results( $sql, ARRAY_A );

	// Turn a stored image file path into a full https:// URL in the uploads folder.
	$uploads = wp_get_upload_dir();
	foreach ( $results as &$row ) {
		if ( array_key_exists( 'image_file', $row ) ) {
			$row['image_url'] = $row['image_file']
				? set_url_scheme( $uploads['baseurl'], 'https' ) . '/' . $row['image_file']
				: null;
			unset( $row['image_file'] );
		}
	}
	unset( $row );

	if ( empty( $results ) ) {
		return new WP_Error( 'no_' . $label, 'There are no ' . $label . ' to display', array( 'status' => 404 ) );
	}

	return new WP_REST_Response( $results, 200 );
}
