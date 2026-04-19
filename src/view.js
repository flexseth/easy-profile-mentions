/**
 * Front-end Interactivity API store for @mention autocomplete in comment forms.
 *
 * Powered by the WordPress Interactivity API. Handles:
 * - Detecting `@` trigger in the comment textarea
 * - Fetching matching users via the EPM REST endpoint
 * - Showing a dropdown and inserting the chosen mention
 *
 * @package EasyProfileMentions
 */

import { store, getContext, getElement } from '@wordpress/interactivity';

const TRIGGER = '@';
const SEARCH_MIN_LENGTH = 1;
const DEBOUNCE_MS = 200;

let debounceTimer = null;

/**
 * Extract the current @-mention query from a textarea.
 *
 * Returns null if the cursor is not inside an @… token.
 *
 * @param {HTMLTextAreaElement|HTMLInputElement} el
 * @return {{ query: string, start: number }|null}
 */
function getMentionQuery( el ) {
	const value = el.value;
	const cursor = el.selectionStart;

	// Walk backwards to find an `@` that starts a mention.
	let i = cursor - 1;
	while ( i >= 0 ) {
		const ch = value[ i ];
		if ( ch === TRIGGER ) {
			const query = value.slice( i + 1, cursor );
			// Allow letters, numbers, dots, underscores, hyphens.
			if ( /^[\w.\-]*$/.test( query ) ) {
				return { query, start: i };
			}
			return null;
		}
		// Stop if we hit whitespace or a line break.
		if ( /[\s\n\r]/.test( ch ) ) {
			return null;
		}
		i--;
	}
	return null;
}

/**
 * Insert a mention into a textarea, replacing the @… token.
 *
 * @param {HTMLTextAreaElement} el
 * @param {number} atStart  Index of the `@` character.
 * @param {string} mentionText  Full mention text (e.g. `@Display Name`).
 */
function insertMentionText( el, atStart, mentionText ) {
	const before = el.value.slice( 0, atStart );
	const after = el.value.slice( el.selectionStart );
	el.value = before + mentionText + ' ' + after;
	const newCursor = ( before + mentionText + ' ' ).length;
	el.setSelectionRange( newCursor, newCursor );
	el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
}

store( 'epm/mentions', {
	state: {
		get isOpen() {
			return getContext().isOpen;
		},
		get results() {
			return getContext().results;
		},
		get selectedIndex() {
			return getContext().selectedIndex;
		},
	},
	actions: {
		/**
		 * Fired on every keystroke in the textarea.
		 */
		onInput() {
			const context = getContext();
			const { ref } = getElement();

			const match = getMentionQuery( ref );

			if ( ! match ) {
				context.isOpen = false;
				context.results = [];
				return;
			}

			const { query } = match;

			if ( query.length < SEARCH_MIN_LENGTH ) {
				context.isOpen = false;
				context.results = [];
				return;
			}

			// Debounce the REST call.
			if ( debounceTimer ) {
				window.clearTimeout( debounceTimer );
			}

			debounceTimer = window.setTimeout( async () => {
				const data = window.epmData || {};

				if ( ! data.restUrl ) {
					return;
				}

				try {
					const response = await window.fetch(
						`${ data.restUrl }?search=${ encodeURIComponent( query ) }&per_page=8`,
						{
							credentials: 'same-origin',
							headers: {
								'X-WP-Nonce': data.nonce || '',
								Accept: 'application/json',
							},
						}
					);

					if ( ! response.ok ) {
						context.isOpen = false;
						return;
					}

					const users = await response.json();
					context.results = Array.isArray( users ) ? users : [];
					context.isOpen = context.results.length > 0;
					context.selectedIndex = 0;
				} catch ( _e ) {
					context.isOpen = false;
				}
			}, DEBOUNCE_MS );
		},

		/**
		 * Keyboard navigation: ArrowUp / ArrowDown / Enter / Escape.
		 *
		 * @param {KeyboardEvent} event
		 */
		onKeydown( event ) {
			const context = getContext();

			if ( ! context.isOpen ) {
				return;
			}

			const { key } = event;

			if ( key === 'Escape' ) {
				context.isOpen = false;
				return;
			}

			if ( key === 'ArrowDown' ) {
				event.preventDefault();
				context.selectedIndex =
					( context.selectedIndex + 1 ) % context.results.length;
				return;
			}

			if ( key === 'ArrowUp' ) {
				event.preventDefault();
				context.selectedIndex =
					( context.selectedIndex - 1 + context.results.length ) %
					context.results.length;
				return;
			}

			if ( key === 'Enter' || key === 'Tab' ) {
				const user = context.results[ context.selectedIndex ];
				if ( user ) {
					event.preventDefault();
					store( 'epm/mentions' ).actions.selectUser( user );
				}
			}
		},

		/**
		 * Click handler for a dropdown item.
		 *
		 * @param {Object} user User data object from REST.
		 */
		selectUser( user ) {
			const context = getContext();
			const { ref } = getElement();

			// Find the textarea within this interactive region.
			const textarea =
				ref.tagName === 'TEXTAREA'
					? ref
					: ref.closest( '[data-wp-interactive]' )?.querySelector( 'textarea' );

			if ( textarea ) {
				const match = getMentionQuery( textarea );
				if ( match ) {
					const mention =
						'@' + ( user.displayName || user.slug || user.login );
					insertMentionText( textarea, match.start, mention );
				}
			}

			context.isOpen = false;
			context.results = [];
			context.selectedIndex = 0;
		},

		/**
		 * Wrapper used by data-wp-on--click on list items.
		 * Index is passed via context.
		 */
		selectByIndex() {
			const context = getContext();
			const user = context.results[ context.selectedIndex ];
			if ( user ) {
				store( 'epm/mentions' ).actions.selectUser( user );
			}
		},
	},
} );
