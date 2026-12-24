<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Call-to-action widget: a heading, a short text and a button, all as real
 * text. Replaces image banners such as "Não perca nada", which screen readers
 * and search engines cannot read.
 */
class UF_CTA_Widget extends WP_Widget
{
	public function __construct()
	{
		parent::__construct(
			'uf_cta_widget',
			__('UF: Chamada com botão', 'underfloripa'),
			['description' => __('Título, texto curto e um botão (por exemplo, para o grupo do WhatsApp).', 'underfloripa')]
		);
	}

	private function uf_defaults()
	{
		return [
			'title'       => 'Não perca nada',
			'text'        => 'Entre no grupo do Under Floripa no WhatsApp e receba as novidades, resenhas e a agenda de shows.',
			'button_text' => 'Entrar no grupo',
			'button_url'  => 'https://chat.whatsapp.com/CB1CGgIEaNLJiRMeeG9AHJ',
			'new_tab'     => 1,
		];
	}

	public function widget($args, $instance)
	{
		$instance = wp_parse_args((array) $instance, $this->uf_defaults());

		if ('' === $instance['button_url'] || '' === $instance['button_text']) {
			return;
		}

		$new_tab = ! empty($instance['new_tab']);

		echo $args['before_widget'];
		?>
		<div class="uf-cta">
			<?php if ('' !== $instance['title']) : ?>
				<h3 class="uf-cta__title"><?php echo esc_html($instance['title']); ?></h3>
			<?php endif; ?>
			<?php if ('' !== $instance['text']) : ?>
				<p class="uf-cta__text"><?php echo esc_html($instance['text']); ?></p>
			<?php endif; ?>
			<a class="button uf-cta__button"
				href="<?php echo esc_url($instance['button_url']); ?>"
				<?php if ($new_tab) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
				<?php echo esc_html($instance['button_text']); ?>
				<?php if ($new_tab) : ?><span class="visually-hidden">(abre em nova aba)</span><?php endif; ?>
			</a>
		</div>
		<?php
		echo $args['after_widget'];
	}

	public function form($instance)
	{
		$instance = wp_parse_args((array) $instance, $this->uf_defaults());

		$fields = [
			'title'       => __('Título', 'underfloripa'),
			'button_text' => __('Texto do botão', 'underfloripa'),
			'button_url'  => __('Link do botão', 'underfloripa'),
		];
		foreach ($fields as $key => $label) : ?>
			<p>
				<label for="<?php echo esc_attr($this->get_field_id($key)); ?>"><?php echo esc_html($label); ?></label>
				<input class="widefat"
					type="<?php echo 'button_url' === $key ? 'url' : 'text'; ?>"
					id="<?php echo esc_attr($this->get_field_id($key)); ?>"
					name="<?php echo esc_attr($this->get_field_name($key)); ?>"
					value="<?php echo esc_attr($instance[$key]); ?>">
			</p>
			<?php if ('title' === $key) : ?>
				<p>
					<label for="<?php echo esc_attr($this->get_field_id('text')); ?>"><?php esc_html_e('Texto', 'underfloripa'); ?></label>
					<textarea class="widefat" rows="3"
						id="<?php echo esc_attr($this->get_field_id('text')); ?>"
						name="<?php echo esc_attr($this->get_field_name('text')); ?>"><?php echo esc_textarea($instance['text']); ?></textarea>
				</p>
			<?php endif; ?>
		<?php endforeach; ?>
		<p>
			<input type="checkbox"
				id="<?php echo esc_attr($this->get_field_id('new_tab')); ?>"
				name="<?php echo esc_attr($this->get_field_name('new_tab')); ?>"
				value="1" <?php checked(! empty($instance['new_tab'])); ?>>
			<label for="<?php echo esc_attr($this->get_field_id('new_tab')); ?>"><?php esc_html_e('Abrir o link em nova aba', 'underfloripa'); ?></label>
		</p>
		<?php
	}

	public function update($new_instance, $old_instance)
	{
		return [
			'title'       => sanitize_text_field($new_instance['title'] ?? ''),
			'text'        => sanitize_textarea_field($new_instance['text'] ?? ''),
			'button_text' => sanitize_text_field($new_instance['button_text'] ?? ''),
			'button_url'  => esc_url_raw($new_instance['button_url'] ?? ''),
			'new_tab'     => empty($new_instance['new_tab']) ? 0 : 1,
		];
	}
}

function uf_register_cta_widget()
{
	register_widget('UF_CTA_Widget');
}
add_action('widgets_init', 'uf_register_cta_widget');
