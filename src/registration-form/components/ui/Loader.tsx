import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { TEXT_DOMAIN } from '../../constants';

const MESSAGES = [
	__( 'On lace les rollers…', TEXT_DOMAIN ),
	__( 'Échauffement des chevilles…', TEXT_DOMAIN ),
	__( 'On vérifie les freins…', TEXT_DOMAIN ),
	__( 'La meute se met en place…', TEXT_DOMAIN ),
	__( 'Préparation des billets…', TEXT_DOMAIN ),
];

const STEPS = 6;

/** A paw print centred on 0,0, toes up (the trail goes left to right). */
function Paw() {
	return (
		<>
			<path d="M0 1c3.6 0 7.4 3.4 8.6 7.2 1 3.2-.8 6-3.8 6-1.9 0-3.1-1.1-4.8-1.1s-2.9 1.1-4.8 1.1c-3 0-4.8-2.8-3.8-6C-7.4 4.4-3.6 1 0 1z" />
			<ellipse cx="-8.6" cy="-4.2" rx="3.1" ry="4" transform="rotate(-28 -8.6 -4.2)" />
			<ellipse cx="-3.3" cy="-9.4" rx="3.2" ry="4.3" transform="rotate(-8 -3.3 -9.4)" />
			<ellipse cx="3.3" cy="-9.4" rx="3.2" ry="4.3" transform="rotate(8 3.3 -9.4)" />
			<ellipse cx="8.6" cy="-4.2" rx="3.1" ry="4" transform="rotate(28 8.6 -4.2)" />
		</>
	);
}

/**
 * Loading state of the form: wolf paw prints crossing the scene one step
 * at a time (the pack is on its way), with a message changing every 1.6s.
 * Prints shown still with reduced motion.
 */
export function Loader( { messages = MESSAGES }: { messages?: string[] } ) {
	const [ index, setIndex ] = useState( 0 );

	useEffect( () => {
		const timer = window.setInterval(
			() => setIndex( ( current ) => ( current + 1 ) % messages.length ),
			1600
		);
		return () => window.clearInterval( timer );
	}, [ messages.length ] );

	return (
		<div className="we-loader" role="status" aria-live="polite">
			<svg className="we-loader__trail" viewBox="0 0 240 70" width="240" height="70" aria-hidden="true">
				{ Array.from( { length: STEPS }, ( _, step ) => (
					<g
						key={ step }
						className="we-loader__paw"
						style={ { animationDelay: `${ step * 0.25 }s` } }
						transform={ `translate(${ 22 + step * 39 } ${ step % 2 ? 48 : 22 }) rotate(${ step % 2 ? 14 : -14 })` }
					>
						<Paw />
					</g>
				) ) }
			</svg>
			<p className="we-loader__message">{ messages[ index ] }</p>
		</div>
	);
}
