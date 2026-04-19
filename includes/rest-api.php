<?php
/**
 * REST API endpoints for user mention lookups.
 *
 * @package EasyProfileMentions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register REST routes under epm/v1.
 *
 * @return void
 */
function epm_register_rest_routes() {
	register_rest_route(
		'epm/v1',
		'/users',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'epm_rest_search_users',
			'permission_callback' => 'epm_rest_permission_check',
			'args'                => array(
				'search'   => array(
					'description'       => __( 'Partial name or login to search for.', 'easy-profile-mentions' ),
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				),
				'per_page' => array(
					'description'       => __( 'Maximum number of results.', 'easy-profile-mentions' ),
					'type'              => 'integer',
					'required'          => false,
					'default'           => 8,
					'minimum'           => 1,
					'maximum'           => 20,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'epm_register_rest_routes' );

/**
 * Permission check for the mention search endpoint.
 *
 * Users must be logged in and able to edit posts, matching the
 * block-editor capability baseline.
 *
 * @return bool|WP_Error True if allowed, WP_Error otherwise.
 */
function epm_rest_permission_check() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error(
			'epm_rest_forbidden',
			__( 'You must be logged in to search for users to mention.', 'easy-profile-mentions' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	// `read` is the baseline capability every registered user has.
	if ( ! current_user_can( 'read' ) ) {
		return new WP_Error(
			'epm_rest_forbidden',
			__( 'You do not have permission to search for users.', 'easy-profile-mentions' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	return true;
}

/**
 * Handle GET /epm/v1/users.
 *
 * @param WP_REST_Request $request The REST request.
 * @return WP_REST_Response
 */
function epm_rest_search_users( WP_REST_Request $request ) {
	$search   = trim( (string) $request->get_param( 'search' ) );
	$per_page = (int) $request->get_param( 'per_page' );

	if ( $per_page <= 0 ) {
		$per_page = 8;
	}

	$cache_key = 'epm_users_' . md5( strtolower( $search ) . '|' . $per_page );
	$cached    = get_transient( $cache_key );

	if ( false !== $cached ) {
		return rest_ensure_response( $cached );
	}

	$args = array(
		'number'  => $per_page,
		'orderby' => 'display_name',
		'order'   => 'ASC',
		'fields'  => array( 'ID', 'user_login', 'display_name', 'user_nicename' ),
	);

	if ( '' !== $search ) {
		$args['search']         = '*' . $search . '*';
		$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name', 'user_email' );
	}

	/**
	 * Filter the WP_User_Query args used for mention lookups.
	 *
	 * @param array  $args   Query args.
	 * @param string $search The search term.
	 */
	$args = apply_filters( 'epm_user_query_args', $args, $search );

	$query   = new WP_User_Query( $args );
	$results = array();

	if ( ! empty( $query->get_results() ) ) {
		foreach ( $query->get_results() as $user ) {
			$results[] = epm_format_user_for_response( $user );
		}
	}

	/**
	 * Filter mention search results before they are returned.
	 *
	 * @param array  $results Array of formatted user objects.
	 * @param string $search  The search term.
	 */
	$results = apply_filters( 'epm_user_search_results', $results, $search );

	set_transient( $cache_key, $results, MINUTE_IN_SECONDS * 5 );

	return rest_ensure_response( $results );
}

/**
 * Format a WP_User for the REST response.
 *
 * @param WP_User $user The user object.
 * @return array<string,mixed>
 */
function epm_format_user_for_response( $user ) {
	$user_id = (int) $user->ID;

	$profile_url = epm_get_profile_url( $user_id );

	$avatar = get_avatar_url(
		$user_id,
		array(
			'size'    => 48,
			'default' => 'mm',
		)
	);

	$data = array(
		'id'          => $user_id,
		'slug'        => $user->user_nicename,
		'login'       => $user->user_login,
		'displayName' => $user->display_name,
		'profileUrl'  => $profile_url,
		'avatar'      => $avatar ? esc_url_raw( $avatar ) : '',
	);

	/**
	 * Filter a single formatted user row.
	 *
	 * @param array   $data The response data.
	 * @param WP_User $user The user.
	 */
	return apply_filters( 'epm_format_user', $data, $user );
}

/**
 * Invalidate cached user search results when users change.
 *
 * @return void
 */
function epm_flush_user_cache() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_epm_users_%' OR option_name LIKE '_transient_timeout_epm_users_%'" );
}
add_action( 'profile_update', 'epm_flush_user_cache' );
add_action( 'user_register', 'epm_flush_user_cache' );
add_action( 'deleted_user', 'epm_flush_user_cache' );
