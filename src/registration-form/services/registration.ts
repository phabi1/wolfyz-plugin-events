import type { PaymentMethod } from '../models/payment-method';
import type { TicketField } from '../models/ticket-field';

type EventRegistrationInfo = {
	event: {
		id: number;
		title: string;
		event_start: number;
		event_end: number;
		registration_start?: number;
		registration_end?: number;
		participant_max: number;
		participant_nb: number;
	};
	tickets: {
		id: number;
		title: string;
		amount: number;
		member_only: boolean;
		fields: TicketField[];
		participant_max: number;
		participant_nb: number;
	}[];
	payment_methods?: PaymentMethod[];
};

type EventRegistrationRequest = {
	contact: {
		firstname: string;
		lastname: string;
		email: string;
		phone: string;
	};
	message: string;
	payment_method?: string;
	participants: {
		firstname: string;
		lastname: string;
		birthdate: string;
		ticket_id: number;
		fields: Record< string, any >;
	}[];
};

type EventRegistrationResponse = {
	success: boolean;
	payment_url?: string;
	/** Payment page of the registration, to pay later. */
	pay_url?: string | null;
	errors: string[];
};

type MemberExistsResponse = {
	exists: boolean;
	id?: number | null;
	member?: Record< string, any > | null;
	suggestions?: any[];
};

let nonce: string | null = null;

export function setNonce( value: string ) {
	nonce = value;
}

const endpoint = '/wp-json/wolf-events/v1/events';

export async function getRegistration(
	eventId: number
): Promise< EventRegistrationInfo > {
	const response = await fetch( `${ endpoint }/${ eventId }/registration`, {
		method: 'GET',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': nonce || '',
		},
	} );

	const data = response.json();
	return data;
}

export async function registerToEvent(
	eventId: number,
	payload: EventRegistrationRequest
): Promise< EventRegistrationResponse > {
	const response = await fetch( `${ endpoint }/${ eventId }/register`, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': nonce || '',
		},
		body: JSON.stringify( payload ),
	} );

	const data = await response.json();

	if ( ! response.ok ) {
		throw new RegistrationError( data?.message || 'registration_error' );
	}

	return data;
}

/** Registration refused by the server (message to show to the user). */
export class RegistrationError extends Error {}

export async function checkMemberExists(
	eventId: number,
	payload: { firstname: string; lastname: string; birthdate: string }
): Promise< MemberExistsResponse > {
	const query = new URLSearchParams( {
		firstname: payload.firstname,
		lastname: payload.lastname,
		birthdate: payload.birthdate,
	} );

	const response = await fetch(
		`${ endpoint }/${ eventId }/check-member?${ query.toString() }`,
		{
			method: 'GET',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': nonce || '',
			},
		}
	);

	const data = await response.json();

	if ( ! response.ok ) {
		throw new Error( data?.message || 'member_check_failed' );
	}

	return data;
}
