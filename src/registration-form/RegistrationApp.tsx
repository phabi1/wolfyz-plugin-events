import { __ } from '@wordpress/i18n';
import { useEffect } from 'react';
import { ContactStep } from './components/steps/ContactStep';
import { ParticipantsStep } from './components/steps/ParticipantsStep';
import { SummaryStep } from './components/steps/SummaryStep';
import { TicketSelectionStep } from './components/steps/TicketSelectionStep';
import { Loader } from './components/ui/Loader';
import { Step } from './components/ui/stepper/Step';
import { Stepper } from './components/ui/stepper/Stepper';
import { TEXT_DOMAIN } from './constants';
import { useRegistrationStore } from './store';

export function RegistrationApp( { eventId }: { eventId: string } ) {
	const loading = useRegistrationStore( ( state ) => state.loading );
	const event = useRegistrationStore( ( state ) => state.event );
	const submitted = useRegistrationStore( ( state ) => state.submitted );
	const paymentUrl = useRegistrationStore( ( state ) => state.paymentUrl );
	const payUrl = useRegistrationStore( ( state ) => state.payUrl );
	const paymentLeft = useRegistrationStore( ( state ) => state.paymentLeft );
	const setSubmitted = useRegistrationStore( ( state ) => state.setSubmitted );
	const setPaymentLeft = useRegistrationStore(
		( state ) => state.setPaymentLeft
	);
	const init = useRegistrationStore( ( state ) => state.init );

	useEffect( () => {
		init( +eventId );
	}, [ eventId ] );

	// Back from the payment page, the browser may restore this page as it
	// was (redirecting). The registration exists: offer its payment page
	// (registering again would create a second one); without it, show the
	// summary again.
	useEffect( () => {
		const onPageShow = ( event: PageTransitionEvent ) => {
			const state = useRegistrationStore.getState();
			if ( ! event.persisted || ! state.paymentUrl ) {
				return;
			}
			if ( state.payUrl ) {
				setPaymentLeft( true );
			} else {
				setSubmitted( false );
			}
		};
		window.addEventListener( 'pageshow', onPageShow );
		return () => window.removeEventListener( 'pageshow', onPageShow );
	}, [] );

	if ( loading ) {
		return <Loader />;
	}

	if ( ! event ) {
		return <p>{ __( 'Évènement introuvable.', TEXT_DOMAIN ) }</p>;
	}

	const now = Date.now() / 1000;
	if ( event.registration_start && now < event.registration_start ) {
		return <p>{ __( 'Les inscriptions ne sont pas encore ouvertes.', TEXT_DOMAIN ) }</p>;
	}
	if ( event.registration_end && now > event.registration_end ) {
		return <p>{ __( 'Les inscriptions sont closes.', TEXT_DOMAIN ) }</p>;
	}

	if ( submitted && paymentLeft && payUrl ) {
		return (
			<div className="we-registration-confirmation">
				<p>
					{ __(
						"Votre inscription est enregistree, mais le paiement n'est pas termine.",
						TEXT_DOMAIN
					) }
				</p>
				<a className="wp-element-button" href={ payUrl }>
					{ __( 'Payer mon inscription', TEXT_DOMAIN ) }
				</a>
			</div>
		);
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

	// The page title already shows the event title (RegistrationPageTitle).
	return (
		<>
			<Stepper>
				<Step label={ __( 'Billets', TEXT_DOMAIN ) }>
					<TicketSelectionStep />
				</Step>
				<Step label={ __( 'Participants', TEXT_DOMAIN ) }>
					<ParticipantsStep />
				</Step>
				<Step label={ __( 'Contact', TEXT_DOMAIN ) }>
					<ContactStep />
				</Step>
				<Step label={ __( 'Récapitulatif', TEXT_DOMAIN ) }>
					<SummaryStep />
				</Step>
			</Stepper>
		</>
	);
}
