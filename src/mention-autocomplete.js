/**
 * The `epm/mention` rich-text format.
 *
 * Registers an autocompleter that triggers on `@` and inserts an <a>
 * element with the `.epm-mention` class linking to the user's profile.
 *
 * @package EasyProfileMentions
 */

import { __ } from '@wordpress/i18n';
import { applyFormat } from '@wordpress/rich-text';
import { Autocomplete } from '@wordpress/components';
import { useState, useEffect, useRef } from '@wordpress/element';
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';

const FORMAT_NAME = 'epm/mention';

/**
 * Debounce helper.
 *
 * @param {Function} fn    Function to debounce.
 * @param {number}   delay Delay in ms.
 * @return {Function} Debounced function.
 */
function debounce( fn, delay ) {
	let timer;
	return ( ...args ) => {
		window.clearTimeout( timer );
		timer = window.setTimeout( () => fn( ...args ), delay );
	};
}

/**
 * Fetch matching users from the REST API.
 *
 * @param {string} search Search term.
 * @return {Promise<Array>} User rows.
 */
async function fetchUsers( search ) {
	const data = window.epmData || {};

	if ( ! data.restUrl ) {
		return [];
	}

	const url = `${ data.restUrl }?search=${ encodeURIComponent( search ) }&per_page=8`;

	try {
		const response = await window.fetch( url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': data.nonce || '',
				Accept: 'application/json',
			},
		} );

		if ( ! response.ok ) {
			return [];
		}

		const json = await response.json();
		return Array.isArray( json ) ? json : [];
	} catch ( err ) {
		return [];
	}
}

/**
 * React hook that returns an up-to-date options list for the current search.
 *
 * @param {string} search Search term.
 * @return {Array} Option list.
 */
function useUserOptions( search ) {
	const [ options, setOptions ] = useState( [] );
	const latestSearch = useRef( search );

	useEffect( () => {
		latestSearch.current = search;

		const run = debounce( async ( term ) => {
			const users = await fetchUsers( term );
			if ( latestSearch.current === term ) {
				setOptions( users );
			}
		}, 200 );

		run( search );
	}, [ search ] );

	return options;
}

/**
 * Build the autocompleter configuration object.
 *
 * @param {Function} onSelect Callback receiving the chosen user.
 * @return {Object} Autocompleter config.
 */
function buildAutocompleter( onSelect ) {
	return {
		name: 'epm-mentions',
		triggerPrefix: '@',
		options: async ( search ) => {
			return await fetchUsers( search || '' );
		},
		getOptionLabel: ( user ) => [
			user.avatar
				? // eslint-disable-next-line react/react-in-jsx-scope
				  <img
						key="avatar"
						src={ user.avatar }
						alt=""
						width="20"
						height="20"
						style={ {
							borderRadius: '50%',
							marginRight: '8px',
							verticalAlign: 'middle',
						} }
				  />
				: null,
			// eslint-disable-next-line react/react-in-jsx-scope
			<span key="name">
				{ user.displayName }
				<span
					style={ {
						color: 'var(--wp-admin-theme-color-darker-20, #757575)',
						marginLeft: '6px',
						fontSize: '0.9em',
					} }
				>
					@{ user.slug || user.login }
				</span>
			</span>,
		],
		getOptionKeywords: ( user ) => [
			user.displayName || '',
			user.slug || '',
			user.login || '',
		],
		getOptionCompletion: ( user ) => {
			onSelect( user );
			return {
				action: 'replace',
				value: '',
			};
		},
	};
}

/**
 * Rich-text format definition for `epm/mention`.
 */
const mentionFormat = {
	name: FORMAT_NAME,
	title: __( 'Profile Mention', 'easy-profile-mentions' ),
	tagName: 'a',
	className: 'epm-mention',
	attributes: {
		href: 'href',
		dataUserId: 'data-user-id',
	},
	edit() {
		return null;
	},
};

/**
 * Higher-order component that adds a mention autocompleter to every RichText.
 */
const withMentionAutocomplete = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		// Only augment blocks that use RichText-style content.
		// We attach via the RichText autocompleters filter below, so this HoC
		// is a no-op placeholder kept for future hook expansion.
		// eslint-disable-next-line react/react-in-jsx-scope
		return <BlockEdit { ...props } />;
	},
	'withEpmMentionAutocomplete'
);

addFilter(
	'editor.BlockEdit',
	'epm/mention/with-autocomplete',
	withMentionAutocomplete
);

/**
 * Register the autocompleter on all RichText components.
 *
 * The `editor.Autocomplete.completers` filter receives the default completer
 * list (user mention, block inserter, etc.) and returns an augmented array.
 */
addFilter(
	'editor.Autocomplete.completers',
	'epm/mention/completer',
	( completers, blockName ) => {
		// Avoid duplicating in blocks that already ship a user autocompleter.
		if ( blockName === 'core/comment-content' ) {
			return completers;
		}

		const completer = {
			name: 'epm-mentions',
			triggerPrefix: '@',
			options: async ( search ) => {
				return await fetchUsers( search || '' );
			},
			getOptionLabel: ( user ) => {
				const React = window.wp.element;
				return React.createElement(
					'span',
					{
						style: {
							display: 'inline-flex',
							alignItems: 'center',
							gap: '8px',
						},
					},
					user.avatar
						? React.createElement( 'img', {
								src: user.avatar,
								alt: '',
								width: 20,
								height: 20,
								style: { borderRadius: '50%' },
						  } )
						: null,
					React.createElement( 'span', null, user.displayName ),
					React.createElement(
						'span',
						{
							style: {
								color: '#757575',
								fontSize: '0.9em',
							},
						},
						'@' + ( user.slug || user.login )
					)
				);
			},
			getOptionKeywords: ( user ) => [
				user.displayName || '',
				user.slug || '',
				user.login || '',
			],
			getOptionCompletion: ( user ) => {
				const label = '@' + ( user.displayName || user.slug || user.login );

				return {
					action: 'insert-at-caret',
					value: {
						type: 'a',
						props: {
							className: 'epm-mention',
							href: user.profileUrl,
							'data-user-id': String( user.id ),
							children: label,
						},
					},
				};
			},
		};

		return [ ...completers, completer ];
	}
);

// Expose helpers (unused by default) to satisfy linters / future use.
export { buildAutocompleter, useUserOptions, applyFormat, Autocomplete };

export default mentionFormat;
