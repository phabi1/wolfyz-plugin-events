export type PaymentMethodType =
	| 'credit_card'
	| 'credit_card_x'
	| 'bank_transfer'
	| 'check';

/** Payment method offered for the event (configured in the club app). */
export type PaymentMethod = {
	id: string;
	title: string;
	type: PaymentMethodType;
	/** credit_card_x: number of installments, the first one paid now. */
	installments?: number;
};
