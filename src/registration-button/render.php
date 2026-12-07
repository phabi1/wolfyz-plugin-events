<?php
/**
 * Button to the registration form of the chosen event. The link is built
 * when rendering: registration page + ?event_id=.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

if (!defined('ABSPATH')) {
	exit;
}

$url = \Wolf\Events\RegistrationLink::url((int) ($attributes['eventId'] ?? 0));

if ($url === null) {
	// Nothing for the visitors; a hint for the editors.
	if (current_user_can('edit_posts')) {
		printf(
			'<div %s><p>%s</p></div>',
			get_block_wrapper_attributes(),
			esc_html__('Bouton d\'inscription : aucun événement choisi ou page d\'inscription introuvable.', 'wolf-events')
		);
	}
	return;
}

$label = trim((string) ($attributes['label'] ?? ''));
$label = $label !== '' ? wp_kses($label, ['strong' => [], 'em' => [], 'b' => [], 'i' => []]) : esc_html__('S\'inscrire', 'wolf-events');
?>
<div <?php echo get_block_wrapper_attributes(['class' => 'wp-block-button']); ?>>
	<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url($url); ?>"><?php echo $label; ?></a>
</div>
