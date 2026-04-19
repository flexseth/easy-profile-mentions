<?php
/**
 * Integrations with BuddyPress and bbPress for profile URL resolution.
 *
 * @package EasyProfileMentions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get the correct profile URL for a user based on active integrations.
 *
 * Priority: BuddyPress > bbPress > WordPress author archive.
 *
 * @param int $user_id User ID.
 * @return string Profile URL, or empty string if the user cannot be resolved.
 */
function epm_get_profile_url( $user_id ) {
	$user_id = (int) $user_id;

	if ( $user_id <= 0 ) {
		return '';
	}

	$url = '';

	// BuddyPress.
	if ( function_exists( 'bp_core_get_user_domain' ) ) {
		$bp_url = bp_core_get_user_domain( $user_id );

		if ( is_string( $bp_url ) && '' !== $bp_url ) {
			$url = $bp_url;
		}
	}

	// bbPress.
	if ( '' === $url && function_exists( 'bbp_get_user_profile_url' ) ) {
		$bbp_url = bbp_get_user_profile_url( $user_id );

		if ( is_string( $bbp_url ) && '' !== $bbp_url ) {
			$url = $bbp_url;
		}
	}

	// WordPress fallback: author archive.
	if ( '' === $url ) {
		$author_url = get_author_posts_url( $user_id );

		if ( is_string( $author_url ) && '' !== $author_url ) {
			$url = $author_url;
		}
	}

	/**
	 * Filter the resolved profile URL for a user.
	 *
	 * @param string $url     The URL.
	 * @param int    $user_id The user ID.
	 */
	return apply_filters( 'epm_profile_url', $url, $user_id );
}
