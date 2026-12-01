import { __, sprintf } from '@wordpress/i18n';
import { useMemo, useState } from 'react';
import { useForm } from 'react-hook-form';
import { TEXT_DOMAIN } from '../../constants';
import { formatPrice, getTicketById } from '../../helpers.ts';
import type { PaymentMethod } from '../../models/payment-method';
import {
	RegistrationError,
	registerToEvent,
} from '../../services/registration';
import { useRegistrationStore } from '../../store';
import { Button } from '../ui/Button';
import { Participant } from './summary/Participant.tsx';
import { DetailItem, Details } from '../ui/Details.tsx';

export function SummaryStep() {
	const id = useRegistrationStore( ( state ) => state.id );
	const tickets = useRegistrationStore( ( state ) => state.tickets );
	const participants = useRegistrationStore(
		( state ) => state.participants
	);
	const contact = useRegistrationStore( ( state ) => state.contact );
	const paymentMethods = useRegistrationStore(
		( state ) => state.paymentMethods
	);
	const setSubmitted = useRegistrationStore(
		( state ) => state.setSubmitted
	);
	const [ submitError, setSubmitError ] = useState( '' );
	const [ isSubmitting, setIsSubmitting ] = useState( false );
	const {
		handleSubmit,
		register,
		formState: { errors, isValid },
	} = useForm( {
		mode: 'onChange',
		defaultValues: {
			confirm: false,
			payment_method:
				paymentMethods.length === 1 ? paymentMethods[ 0 ].id : '',
		},
	} );

	const total = useMemo(
		() =>
			tickets.reduce( ( amount, ticketLine ) => {
				const ticket = getTicketById( tickets, ticketLine.id );
				if ( ! ticket ) {
					return amount;
				}
				return amount + ( ticket.amount || 0 ) * ticketLine.quantity;
			}, 0 ),
		[ tickets ]
	);

	// No choice for a free registration or an event without configured methods.
	const choosePayment = total > 0 && paymentMethods.length > 0;

	const submitSummary = handleSubmit( async ( values ) => {
		if ( ! id ) {
			setSubmitError( __( 'Evenement invalide.', TEXT_DOMAIN ) );
			return;
		}

		setSubmitError( '' );
		setIsSubmitting( true );

		const payload = {
			contact: {
				firstname: contact.firstname,
				lastname: contact.lastname,
				email: contact.email,
				phone: contact.phone,
			},
			message: contact.message,
			payment_method: choosePayment ? values.payment_method : undefined,
			participants: participants.map( ( participant ) => ( {
				firstname: participant.firstname,
				lastname: participant.lastname,
				birthdate: participant.birthdate,
				ticket_id: participant.ticket_id,
				fields: participant.fields,
			} ) ),
		};

		try {
			const data = await registerToEvent( id, payload );

			setSubmitted(
				true,
				data?.payment_url || null,
				data?.pay_url || null
			);

			if ( data?.payment_url ) {
				window.location.assign( data.payment_url );
			}
		} catch ( error ) {
			setSubmitError(
				error instanceof RegistrationError
					? error.message
					: __( 'Erreur reseau. Veuillez reessayer.', TEXT_DOMAIN )
			);
		} finally {
			setIsSubmitting( false );
		}
	} );

	return (
		<form onSubmit={ submitSummary }>
			<h3>{ __( 'Resume et verification', TEXT_DOMAIN ) }</h3>
			<p>
				{ __(
					'Verifiez les informations avant validation finale.',
					TEXT_DOMAIN
				) }
			</p>

			<section className="we-registration-summary-participants">
				<h4>{ __( 'Participants', TEXT_DOMAIN ) }</h4>
				<div className="summary-participant-list">
					{ participants.map( ( participant, index ) => {
						const ticket = getTicketById(
							tickets,
							participant.ticket_id
						);
						return ticket ? (
							<Participant
								key={ index }
								participant={ participant }
								ticket={ ticket }
							/>
						) : null;
					} ) }
				</div>
			</section>
			<section className="we-registration-summary-contact">
				<h4>{ __( 'Contact', TEXT_DOMAIN ) }</h4>
				<div className="ui-card">
					<Details>
						<DetailItem label="Nom">
							{ contact.firstname } { contact.lastname }
						</DetailItem>
					</Details>
					<Details cols={ 2 }>
						<DetailItem label="Email">{ contact.email }</DetailItem>
						<DetailItem label="Téléphone">
							{ contact.phone }
						</DetailItem>
					</Details>
					{ contact.message && (
						<Details>
							<DetailItem label="Message">
								{ contact.message }
							</DetailItem>
						</Details>
					) }
				</div>
			</section>

			<section className="we-registration-summary-total">
				<span>{ __( 'Total', TEXT_DOMAIN ) }</span>
				<strong>{ formatPrice( total ) }</strong>
			</section>

			{ choosePayment && (
				<section className="we-registration-summary-payment">
					<h4>{ __( 'Moyen de paiement', TEXT_DOMAIN ) }</h4>
					{ paymentMethods.map( ( method ) => (
						<label
							key={ method.id }
							className="we-registration-summary-payment-option"
						>
							<input
								type="radio"
								value={ method.id }
								{ ...register( 'payment_method', {
									required: true,
								} ) }
							/>
							<span>
								<strong>{ method.title }</strong>
								<small>{ describePayment( method, total ) }</small>
							</span>
						</label>
					) ) }
					{ errors.payment_method && (
						<p className="we-registration-summary-error">
							{ __(
								'Veuillez choisir un moyen de paiement.',
								TEXT_DOMAIN
							) }
						</p>
					) }
				</section>
			) }

			<div className="we-registration-summary-checkbox-line">
				<input
					id="summary-confirm"
					type="checkbox"
					{ ...register( 'confirm', { required: true } ) }
				/>
				<label htmlFor="summary-confirm">
					{ __(
						'Je confirme que les informations sont correctes.',
						TEXT_DOMAIN
					) }
				</label>
			</div>

			{ errors.confirm && (
				<p className="we-registration-summary-error">
					{ __(
						'Veuillez confirmer les informations avant validation.',
						TEXT_DOMAIN
					) }
				</p>
			) }

			{ submitError && (
				<p className="we-registration-summary-error">{ submitError }</p>
			) }
			<div>
				<Button type="submit" disabled={ ! isValid || isSubmitting }>
					{ isSubmitting
						? __( 'Validation...', TEXT_DOMAIN )
						: __( 'Valider', TEXT_DOMAIN ) }
				</Button>
			</div>
		</form>
	);
}

/** Short explanation of what happens after the registration. */
function describePayment( method: PaymentMethod, total: number ): string {
	switch ( method.type ) {
		case 'credit_card':
			return __( 'Paiement en ligne par carte bancaire.', TEXT_DOMAIN );
		case 'credit_card_x': {
			const count = Math.max( method.installments || 1, 1 );
			if ( count === 1 ) {
				return __( 'Paiement en ligne par carte bancaire.', TEXT_DOMAIN );
			}
			const first = total - Math.floor( total / count ) * ( count - 1 );
			return sprintf(
				/* translators: 1: number of installments, 2: first installment amount. */
				__(
					'Paiement en ligne par carte bancaire en %1$d fois (%2$s aujourd\'hui).',
					TEXT_DOMAIN
				),
				count,
				formatPrice( first )
			);
		}
		case 'bank_transfer':
			return __(
				'Les instructions de virement vous seront indiquees apres validation.',
				TEXT_DOMAIN
			);
		case 'check':
			return __(
				'Les instructions pour envoyer votre cheque vous seront indiquees apres validation.',
				TEXT_DOMAIN
			);
		default:
			return '';
	}
}
