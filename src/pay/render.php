<?php
/**
 * Payment page of an event registration: link given after registering and in
 * "Mes inscriptions" (?event_id=&checkout_id=&token=). Everything goes
 * through the API, authorized by the token of the registration.
 *
 * The payment method is chosen with a POST form (with a nonce): opening the
 * link (or a link preview) never starts a payment.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$eventId = absint($_GET['event_id'] ?? 0);
$checkoutId = absint($_GET['checkout_id'] ?? 0);
$token = sanitize_text_field(wp_unslash($_GET['token'] ?? ''));

$message = function (string $text, string $class = '') {
	printf(
		'<div %s><p class="%s">%s</p></div>',
		get_block_wrapper_attributes(),
		esc_attr($class),
		esc_html($text)
	);
};

if (!$eventId || !$checkoutId || $token === '') {
	$message(__('Lien de paiement invalide.', 'wolf-events'));
	return;
}

$useCaseBus = \Wolf\Core\Plugin::getContainer()->get('wolf.use-case.bus');
$params = ['event_id' => $eventId, 'checkout_id' => $checkoutId, 'token' => $token];
$nonceAction = 'wolf_events_pay_' . $checkoutId;
$error = null;

// Payment method chosen: start the payment and send the payer to it.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['wolf_events_payment_method'])) {
	if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), $nonceAction)) {
		$error = __('La page a expiré, veuillez réessayer.', 'wolf-events');
	} else {
		try {
			$res = $useCaseBus->execute('wolf-events.checkout_payment', $params + [
				'payment_method' => sanitize_text_field(wp_unslash($_POST['wolf_events_payment_method'])),
			]);
		} catch (\Throwable $e) {
			error_log('[wolf-events] Payment page: ' . $e->getMessage());
			$res = ['error' => 'failed'];
		}

		$redirectUrl = $res['redirect_url'] ?? null;
		if (is_string($redirectUrl) && $redirectUrl !== '') {
			// The block renders inside the page: headers are usually already sent.
			if (!headers_sent()) {
				wp_redirect($redirectUrl);
				exit;
			}
			?>
			<div <?php echo get_block_wrapper_attributes(); ?>>
				<p>
					<?php esc_html_e('Redirection vers le paiement...', 'wolf-events'); ?>
					<a href="<?php echo esc_url($redirectUrl); ?>"><?php esc_html_e('Cliquez ici si rien ne se passe.', 'wolf-events'); ?></a>
				</p>
				<script>window.location.href = <?php echo wp_json_encode($redirectUrl); ?>;</script>
			</div>
			<?php
			return;
		}

		$error = match ($res['error'] ?? null) {
			'invalid_payment_method' => __('Ce moyen de paiement n\'est plus proposé, veuillez en choisir un autre.', 'wolf-events'),
			default => __('Le paiement n\'a pas pu être lancé. Veuillez réessayer.', 'wolf-events'),
		};
	}
}

try {
	$res = $useCaseBus->execute('wolf-events.checkout_payment', $params);
} catch (\Throwable $e) {
	error_log('[wolf-events] Payment page: ' . $e->getMessage());
	$res = ['error' => 'failed'];
}

if (($res['error'] ?? null) === 'not_found') {
	$message(__('Lien de paiement invalide.', 'wolf-events'));
	return;
}
if (!empty($res['error'])) {
	$message(__('La page de paiement n\'est pas disponible pour le moment. Veuillez réessayer plus tard.', 'wolf-events'));
	return;
}

$status = $res['status'] ?? null;
if ($status === 'paid') {
	$message(__('Cette inscription est déjà payée. Merci !', 'wolf-events'));
	return;
}
if ($status !== 'pending' || (int) ($res['amount'] ?? 0) <= 0) {
	$message(__('Cette inscription n\'est plus à payer.', 'wolf-events'));
	return;
}

$formatDate = fn ($timestamp) => wp_date(get_option('date_format'), (int) $timestamp);
$event = $res['event'] ?? [];
$dates = '';
if (!empty($event['event_start'])) {
	$start = $formatDate($event['event_start']);
	$end = !empty($event['event_end']) ? $formatDate($event['event_end']) : $start;
	/* translators: 1: start date, 2: end date */
	$dates = $start === $end ? $start : sprintf(__('du %1$s au %2$s', 'wolf-events'), $start, $end);
}
$amount = (int) $res['amount'];
$formatAmount = fn (int $cents) => number_format_i18n($cents / 100, 2) . ' €';

$describe = function (array $method) use ($amount, $formatAmount): string {
	switch ($method['type'] ?? '') {
		case 'credit_card':
			return __('Paiement en ligne par carte bancaire.', 'wolf-events');
		case 'credit_card_x':
			$count = max((int) ($method['installments'] ?? 1), 1);
			if ($count === 1) {
				return __('Paiement en ligne par carte bancaire.', 'wolf-events');
			}
			$first = $amount - intdiv($amount, $count) * ($count - 1);
			/* translators: 1: number of installments, 2: first installment amount */
			return sprintf(__('Paiement en ligne par carte bancaire en %1$d fois (%2$s aujourd\'hui).', 'wolf-events'), $count, $formatAmount($first));
		case 'bank_transfer':
			return __('Les instructions de virement vous seront indiquées.', 'wolf-events');
		case 'check':
			return __('Les instructions pour envoyer votre chèque vous seront indiquées.', 'wolf-events');
	}
	return '';
};

// Events without payment methods are paid by credit card (HelloAsso).
$methods = $res['payment_methods'] ?? [];
if ($methods === []) {
	$methods = [['id' => '', 'title' => __('Carte bancaire', 'wolf-events'), 'type' => 'credit_card']];
}
?>

<div <?php echo get_block_wrapper_attributes(); ?>>
	<section class="we-pay__summary">
		<h3><?php echo esc_html($event['title'] ?? __('Événement', 'wolf-events')); ?></h3>
		<?php if ($dates !== '') { ?>
			<p class="we-pay__dates"><?php echo esc_html($dates); ?></p>
		<?php } ?>
		<?php if (!empty($res['participants'])) { ?>
			<ul>
				<?php foreach ($res['participants'] as $participant) { ?>
					<li>
						<?php echo esc_html(trim(($participant['firstname'] ?? '') . ' ' . ($participant['lastname'] ?? ''))); ?>
						<?php if (!empty($participant['ticket'])) { ?>
							— <?php echo esc_html($participant['ticket']); ?>
						<?php } ?>
					</li>
				<?php } ?>
			</ul>
		<?php } ?>
		<p class="we-pay__amount">
			<?php esc_html_e('Montant à payer :', 'wolf-events'); ?>
			<strong><?php echo esc_html($formatAmount($amount)); ?></strong>
		</p>
		<p class="we-pay__reference">
			<?php
			/* translators: %s: registration reference */
			echo esc_html(sprintf(__('Référence : %s', 'wolf-events'), $res['reference'] ?? ''));
			?>
		</p>
	</section>

	<?php if ($error !== null) { ?>
		<p class="we-pay__error"><?php echo esc_html($error); ?></p>
	<?php } ?>

	<form method="post">
		<fieldset class="we-pay__methods">
			<legend><?php esc_html_e('Choisissez votre moyen de paiement :', 'wolf-events'); ?></legend>
			<?php foreach ($methods as $method) { ?>
				<label class="we-pay__method">
					<input
						type="radio"
						name="wolf_events_payment_method"
						value="<?php echo esc_attr($method['id']); ?>"
						required
						<?php checked(count($methods) === 1); ?>
					/>
					<span>
						<strong><?php echo esc_html($method['title']); ?></strong>
						<small><?php echo esc_html($describe($method)); ?></small>
					</span>
				</label>
			<?php } ?>
		</fieldset>
		<?php wp_nonce_field($nonceAction); ?>
		<button type="submit" class="wp-element-button"><?php esc_html_e('Payer', 'wolf-events'); ?></button>
	</form>
</div>
