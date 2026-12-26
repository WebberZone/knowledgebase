<?php
/**
 * Recent Knowledge Base articles widget.
 *
 * @package WebberZone\Knowledge_Base
 */

namespace WebberZone\Knowledge_Base\Widgets;

use WebberZone\Knowledge_Base\Frontend\Article_List;

defined( 'WPINC' ) || die;

/**
 * Displays the recent article list, or a popular list in its subclass.
 */
class Recent_Articles_Widget extends \WP_Widget {

	/**
	 * Whether to use Top 10's popularity ranking.
	 *
	 * @var bool
	 */
	protected const POPULAR = false;

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			static::POPULAR ? 'widget_wzkb_popular_articles' : 'widget_wzkb_recent_articles',
			static::POPULAR ? __( 'Knowledge Base: Popular Articles', 'knowledgebase' ) : __( 'Knowledge Base: Recent Articles', 'knowledgebase' ),
			array( 'customize_selective_refresh' => true )
		);
	}

	/**
	 * Render widget settings.
	 *
	 * @param array $instance Saved settings.
	 */
	public function form( $instance ) {
		?>
		<?php if ( static::POPULAR && ! class_exists( '\Top_Ten_Query' ) ) : ?>
			<p><?php esc_html_e( 'Activate Top 10 to display Popular Articles.', 'knowledgebase' ); ?></p>
		<?php endif; ?>
		<p>
			<label>
				<?php esc_html_e( 'Title (optional)', 'knowledgebase' ); ?>
				<input class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $instance['title'] ?? '' ); ?>">
			</label>
		</p>
		<p>
			<label>
				<?php esc_html_e( 'Number of articles', 'knowledgebase' ); ?>
				<input type="number" min="1" max="20" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( (string) ( $instance['limit'] ?? 5 ) ); ?>">
			</label>
		</p>
		<p>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_excerpt' ) ); ?>" value="1" <?php checked( ! empty( $instance['show_excerpt'] ) ); ?>>
				<?php esc_html_e( 'Show excerpts', 'knowledgebase' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Sanitize submitted widget settings.
	 *
	 * @param array $new_instance Submitted settings.
	 * @param array $old_instance Previous settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'        => sanitize_text_field( $new_instance['title'] ?? '' ),
			'limit'        => Article_List::limit( (int) ( $new_instance['limit'] ?? 5 ) ),
			'show_excerpt' => ! empty( $new_instance['show_excerpt'] ),
		);
	}

	/**
	 * Render the widget.
	 *
	 * @param array $args     Theme wrappers.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		$list = Article_List::render( static::POPULAR, (int) ( $instance['limit'] ?? 5 ), ! empty( $instance['show_excerpt'] ) );
		if ( '' === $list['html'] ) {
			return;
		}

		$title = '' !== ( $instance['title'] ?? '' ) ? $instance['title'] : $list['title'];
		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php. */
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme wrapper.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme wrappers.
		}
		echo $list['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by Article_List.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme wrapper.
	}
}
