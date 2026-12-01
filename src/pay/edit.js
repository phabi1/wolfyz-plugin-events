import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';

/** Rendered on the server (render.php): placeholder in the editor. */
export default function Edit() {
	return (
		<div { ...useBlockProps() }>
			<p>
				{ __(
					"Paiement d'une inscription à un événement : affiché à partir du lien de paiement de l'inscription.",
					'wolf-events'
				) }
			</p>
		</div>
	);
}
