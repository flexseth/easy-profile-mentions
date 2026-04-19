<?php
/**
 * Comment support for @mentions.
 *
 * Parses `@username` in submitted comment content and rewrites matches into
 * profile links using the same `.epm-mention` class as block-editor mentions.
 *
 * @package EasyProfileMentions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert @username tokens in comment text to profile links.
 *
 * Runs on display so raw comment text stays intact in the database.
 *
 * @param string $comment_text The comment HTML.
 * @return string
 */
function epm_filter_comment_text_for_mentions( $comment_text ) {
	if ( ! is_string( $comment_text ) || '' === $comment_text || false === strpos( $comment_text, '@' ) ) {
		return $comment_text;
	}

	return preg_replace_callback(
		'/(^|[\s(>])@([A-Za-z0-9._\-]{1,60})/u',
		'epm_replace_mention_token',
		$comment_text
	);
}
add_filter( 'comment_text', 'epm_filter_comment_text_for_mentions', 20 );

/**
 * Wrap the comment textarea with Interactivity API directives.
 *
 * Replaces the `comment` field HTML so the dropdown can be anchored to it.
 *
 * @param array<string,mixed> $defaults Comment form defaults.
 * @return array<string,mixed>
 */
function epm_wrap_comment_field( $defaults ) {
	$context = wp_json_encode(
		array(
			'isOpen'        => false,
			'results'       => array(),
			'selectedIndex' => 0,
		)
	);

	$defaults['comment_field'] = sprintf(
		'<p class="comment-form-comment">
			<label for="comment">%1$s</label>
			<span
				data-wp-interactive="epm/mentions"
				data-wp-context=\'%2$s\'
				class="epm-comment-wrapper"
				style="position:relative;display:block;"
			>
				<textarea
					id="comment"
					name="comment"
					cols="45"
					rows="8"
					maxlength="65525"
					required
					data-wp-on--input="actions.onInput"
					data-wp-on--keydown="actions.onKeydown"
				></textarea>
				<ul
					class="epm-mention-dropdown"
					data-wp-show="state.isOpen"
					role="listbox"
					aria-label="%3$s"
				></ul>
			</span>
		</p>',
		esc_html__( 'Comment', 'easy-profile-mentions' ),
		esc_attr( $context ),
		esc_attr__( 'Mention suggestions', 'easy-profile-mentions' )
	);

	return $defaults;
}
add_filter( 'comment_form_defaults', 'epm_wrap_comment_field' );

/**
 * Callback for preg_replace_callback: replace a single @username token.
 *
 * @param array<int,string> $matches Regex match groups.
 * @return string
 */
function epm_replace_mention_token( $matches ) {
	$prefix = $matches[1];
	$slug   = $matches[2];

	$user = get_user_by( 'slug', $slug );

	if ( ! $user instanceof WP_User ) {
		$user = get_user_by( 'login', $slug );
	}

	if ( ! $user instanceof WP_User ) {
		return $matches[0];
	}

	$url  = epm_get_profile_url( (int) $user->ID );
	$name = $user->display_name ? $user->display_name : $user->user_login;

	if ( empty( $url ) ) {
		return $matches[0];
	}

	return sprintf(
		'%1$s<a class="epm-mention" href="%2$s" data-user-id="%3$d">@%4$s</a>',
		$prefix,
		esc_url( $url ),
		(int) $user->ID,
		esc_html( $name )
	);
}

/**
 * Allow our anchor + class + data attribute in comments.
 *
 * @param array<string,array<string,bool>> $allowed Allowed HTML.
 * @param string                           $context Context.
 * @return array<string,array<string,bool>>
 */
function epm_allow_mention_in_comment_kses( $allowed, $context ) {
	if ( 'pre_comment_content' !== $context && 'post' !== $context ) {
		return $allowed;
	}

	if ( ! isset( $allowed['a'] ) || ! is_array( $allowed['a'] ) ) {
		$allowed['a'] = array();
	}

	$allowed['a']['class']        = true;
	$allowed['a']['href']         = true;
	$allowed['a']['data-user-id'] = true;

	return $allowed;
}
add_filter( 'wp_kses_allowed_html', 'epm_allow_mention_in_comment_kses', 10, 2 );
