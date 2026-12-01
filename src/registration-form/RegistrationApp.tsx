import { __ } from '@wordpress/i18n';
import { useEffect } from 'react';
import { ContactStep } from './components/steps/ContactStep';
import { ParticipantsStep } from './components/steps/ParticipantsStep';
import { SummaryStep } from './components/steps/SummaryStep';
import { TicketSelectionStep } from './components/steps/TicketSelectionStep';
import { Step } from './components/ui/stepper/Step';
import { Stepper } from './components/ui/stepper/Stepper';
import { TEXT_DOMAIN } from './constants';
import { useRegistrationStore } from './store';

export function RegistrationApp( { eventId }: { eventId: string } ) {
	const loading = useRegistrationStore( ( state ) => state.loading );
	const event = useRegistrationStore( ( state ) => state.event );
	const submitted = useRegistrationStore( ( state ) => state.submitted );
	const paymentUrl = useRegistrationStore( ( state ) => state.paymentUrl );
	const setSubmitted = useRegistrationStore( ( state ) => state.setSubmitted );
	const init = useRegistrationStore( ( state ) => state.init );

	useEffect( () => {
		init( +eventId );
	}, [ eventId ] );

	// Back from the payment page, the browser may restore this page as it
	// was (redirecting): show the summary again so that the visitor can pay.
	useEffect( () => {
		const onPageShow = ( event: PageTransitionEvent ) => {
			if ( event.persisted && useRegistrationStore.getState().paymentUrl ) {
				setSubmitted( false );
			}
		};
		window.addEventListener( 'pageshow', onPageShow );
		return () => window.removeEventListener( 'pageshow', onPageShow );
	}, [] );

	if ( loading ) {
		return <p>{ __( 'Loading...', TEXT_DOMAIN ) }</p>;
	}

	if ( ! event ) {
		return <p>{ __( 'Event not found', TEXT_DOMAIN ) }</p>;
	}

	const now = Date.now() / 1000;
	if ( event.registration_start && now < event.registration_start ) {
		return <p>{ __( 'Registration has not started yet', TEXT_DOMAIN ) }</p>;
	}
	if ( event.registration_end && now > event.registration_end ) {
		return <p>{ __( 'Registration has ended', TEXT_DOMAIN ) }</p>;
	}

	if ( submitted && paymentUrl ) {
		return (
			<p className="we-registration-confirmation">
				{ __( 'Redirection vers le paiement...', TEXT_DOMAIN ) }{ ' ' }
				<a href={ paymentUrl }>
					{ __( 'Cliquez ici si rien ne se passe.', TEXT_DOMAIN ) }
				</a>
			</p>
		);
	}

	// Without a payment page (free registration), the visitor stays here.
	if ( submitted ) {
		return (
			<p className="we-registration-confirmation">
				{ __(
					'Votre inscription est enregistree. Merci !',
					TEXT_DOMAIN
				) }
			</p>
		);
	}

	return (
		<>
			<div>{ event.title }</div>
			<Stepper>
				<Step label={ __( 'Tickets', TEXT_DOMAIN ) }>
					<TicketSelectionStep />
				</Step>
				<Step label={ __( 'Participants', TEXT_DOMAIN ) }>
					<ParticipantsStep />
				</Step>
				<Step label={ __( 'Contact', TEXT_DOMAIN ) }>
					<ContactStep />
				</Step>
				<Step label={ __( 'Summary', TEXT_DOMAIN ) }>
					<SummaryStep />
				</Step>
			</Stepper>
		</>
	);
}
