/**
 * Entry point: registers the `epm/mention` rich-text format.
 *
 * @package EasyProfileMentions
 */

import { registerFormatType } from '@wordpress/rich-text';

import mentionFormat from './mention-autocomplete';

import './editor.scss';
import './style.scss';

registerFormatType( mentionFormat.name, mentionFormat );
