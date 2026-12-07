import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	Spinner,
	Notice,
} from '@wordpress/components';
import { dateI18n, getSettings } from '@wordpress/date';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useMemo, useState } from '@wordpress/element';

/** Events of the API, upcoming first (soonest first), then past ones. */
function sortEvents( events ) {
	const now = Date.now() / 1000;
	const isPast = ( event ) =>
		( event.event_end ?? event.event_start ?? Infinity ) < now;
	const upcoming = events
		.filter( ( event ) => ! isPast( event ) )
		.sort(
			( a, b ) =>
				( a.event_start ?? Infinity ) - ( b.event_start ?? Infinity )
		);
	const past = events
		.filter( isPast )
		.sort( ( a, b ) => ( b.event_start ?? 0 ) - ( a.event_start ?? 0 ) );

	return [ ...upcoming, ...past ].map( ( event ) => ( {
		...event,
		past: isPast( event ),
	} ) );
}

function optionLabel( event ) {
	let label = event.title;
	if ( event.event_start ) {
		label +=
			' — ' +
			dateI18n(
				getSettings().formats.date,
				new Date( event.event_start * 1000 )
			);
	}
	if ( event.past ) {
		label += ' ' + __( '(passé)', 'wolf-events' );
	}
	return label;
}

export default function Edit( { attributes, setAttributes } ) {
	const { eventId, label } = attributes;
	const [ events, setEvents ] = useState( null );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		apiFetch( { path: '/wolf-events/v1/events' } )
			.then( ( res ) => setEvents( sortEvents( res ?? [] ) ) )
			.catch( ( e ) =>
				setError(
					e?.message ??
						__(
							'La liste des événements est indisponible.',
							'wolf-events'
						)
				)
			);
	}, [] );

	const options = useMemo( () => {
		const list = ( events ?? [] ).map( ( event ) => ( {
			value: String( event.id ),
			label: optionLabel( event ),
		} ) );
		// Event no longer returned by the API: keep it selectable.
		if ( eventId && events && ! list.some( ( o ) => o.value === String( eventId ) ) ) {
			list.unshift( {
				value: String( eventId ),
				/* translators: %d: event ID */
				label: __( 'Événement #', 'wolf-events' ) + eventId,
			} );
		}
		return [
			{ value: '', label: __( '— Choisir un événement —', 'wolf-events' ) },
			...list,
		];
	}, [ events, eventId ] );

	const selected = events?.find( ( event ) => event.id === eventId );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Paramètres', 'wolf-events' ) }>
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					{ ! events && ! error ? (
						<Spinner />
					) : (
						<SelectControl
							label={ __( 'Événement', 'wolf-events' ) }
							value={ eventId ? String( eventId ) : '' }
							options={ options }
							onChange={ ( value ) =>
								setAttributes( {
									eventId: value
										? parseInt( value, 10 )
										: undefined,
								} )
							}
							__nextHasNoMarginBottom
						/>
					) }
					<TextControl
						label={ __( 'Libellé du bouton', 'wolf-events' ) }
						value={ label ?? '' }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps( { className: 'wp-block-button' } ) }>
				<RichText
					tagName="span"
					className="wp-block-button__link wp-element-button"
					value={ label }
					onChange={ ( value ) => setAttributes( { label: value } ) }
					placeholder={ __( "S'inscrire", 'wolf-events' ) }
					allowedFormats={ [ 'core/bold', 'core/italic' ] }
					withoutInteractiveFormatting
				/>
				<p className="wolf-events-registration-button__help">
					{ eventId
						? __( 'Inscription à : ', 'wolf-events' ) +
						  ( selected?.title ?? '#' + eventId )
						: __(
								'Choisissez un événement dans le panneau latéral.',
								'wolf-events'
						  ) }
				</p>
			</div>
		</>
	);
}
