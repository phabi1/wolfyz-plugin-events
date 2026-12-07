import { registerBlockType } from '@wordpress/blocks';

import './style.scss';

import Edit from './edit';
import metadata from './block.json';

/** Rendered on the server (render.php): the link is built from the event. */
registerBlockType( metadata.name, {
	edit: Edit,
} );
