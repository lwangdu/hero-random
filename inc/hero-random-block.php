<?php
/**
 * Renders the Random Hero Images block.
 *
 * @package HeroRandom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Include block supports such as custom classes and anchors.
$section_id    = isset( $block['anchor'] ) ? $block['anchor'] : 'hero-' . $block['id'];
$wrapper_attrs = get_block_wrapper_attributes(
	array(
		'class' => 'hero-random-wrapper',
		'id'    => $section_id,
	)
);

// Try each attachment at most once, in random order.
$images = get_field( 'hero_random' );
if ( ! is_array( $images ) || empty( $images ) ) {
	$images = get_field( 'gallery' );
}

$src = '';
if ( is_array( $images ) && ! empty( $images ) ) {
	shuffle( $images );
	foreach ( $images as $choice ) {
		if ( is_array( $choice ) ) {
			$choice = $choice['ID'] ?? 0;
		}

		if ( is_numeric( $choice ) ) {
			$img_id = (int) $choice;
		} elseif ( is_string( $choice ) && '' !== $choice ) {
			$img_id = attachment_url_to_postid( $choice );
		} else {
			continue;
		}

		if ( $img_id <= 0 || ! wp_attachment_is_image( $img_id ) ) {
			continue;
		}

		// Use the same public visibility rules for every visitor, including cached pages.
		$attachment = get_post( $img_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type || '' !== $attachment->post_password ) {
			continue;
		}

		if ( ! in_array( $attachment->post_status, array( 'inherit', 'publish' ), true ) || 'publish' !== get_post_status( $attachment ) ) {
			continue;
		}

		if ( $attachment->post_parent ) {
			$parent = get_post( $attachment->post_parent );
			if ( ! $parent || ! is_post_publicly_viewable( $parent ) || '' !== $parent->post_password ) {
				continue;
			}
		}

		$image = wp_get_attachment_image_src( $img_id, 'large' );
		if ( empty( $image[0] ) ) {
			$image = wp_get_attachment_image_src( $img_id, 'full' );
		}
		if ( ! empty( $image[0] ) ) {
			$src = $image[0];
			break;
		}
	}
}

if ( '' === $src ) {
	if ( $is_preview ) {
		$message = empty( $images ) || ! is_array( $images )
			? __( 'Add some images to your ACF gallery field to see the hero.', 'hero-random' )
			: __( 'No public images found. Check the gallery attachments, their parent pages, and the ACF return format.', 'hero-random' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes wrapper attributes.
		echo '<div ' . $wrapper_attrs . '><p><em>' . esc_html( $message ) . '</em></p></div>';
	}
	return;
}

$alt    = trim( get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
$meta   = wp_get_attachment_metadata( $img_id );
$width  = isset( $meta['width'] ) ? (int) $meta['width'] : null;
$height = isset( $meta['height'] ) ? (int) $meta['height'] : null;

$srcset = wp_get_attachment_image_srcset( $img_id, 'full' );
$sizes  = '(max-width: 600px) 100vw, (max-width: 1200px) 100vw, 100vw';

// Label the section from the first heading, preserving an editor-supplied anchor.
$title_ref_id    = '';
$content_with_id = $content;
if ( ! $is_preview && '' !== trim( $content ) ) {
	$tags = new WP_HTML_Tag_Processor( $content );
	while ( $tags->next_tag() ) {
		if ( ! in_array( $tags->get_tag(), array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' ), true ) ) {
			continue;
		}

		$title_ref_id = $tags->get_attribute( 'id' );
		if ( ! is_string( $title_ref_id ) || '' === trim( $title_ref_id ) ) {
			$title_ref_id = 'hero-title-' . $block['id'];
			$tags->set_attribute( 'id', $title_ref_id );
			$content_with_id = $tags->get_updated_html();
		}
		break;
	}
}

// Prioritize the above-the-fold image.
$attrs = array(
	'class'         => 'hero-image',
	'alt'           => $alt,
	'loading'       => 'eager',
	'decoding'      => 'async',
	'fetchpriority' => 'high',
);

// Ensure dimensions to prevent layout shift when available.
if ( $width && $height ) {
	$attrs['width']  = (string) $width;
	$attrs['height'] = (string) $height;
}

// InnerBlocks template for the heading, subheading, and buttons.
$template       = array(
	array(
		'core/heading',
		array(
			'level'       => 1,
			'placeholder' => __( 'Hero Title', 'hero-random' ),
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => __( 'Hero subheading text goes here', 'hero-random' ),
			'className'   => 'hero-subheading',
		),
	),
	array(
		'core/buttons',
		array(),
		array(
			array(
				'core/button',
				array(
					'placeholder' => __( 'Learn more', 'hero-random' ),
				),
			),
		),
	),
);
$allowed_blocks = array(
	'core/heading',
	'core/paragraph',
	'core/buttons',
);

?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() returns escaped attributes. ?>
<section <?php echo $wrapper_attrs; ?>
	<?php if ( '' !== $title_ref_id ) : ?>
	aria-labelledby="<?php echo esc_attr( $title_ref_id ); ?>"
	<?php endif; ?>>

	<figure class="hero-media">
		<picture>
			<img
				src="<?php echo esc_url( $src ); ?>"
				srcset="<?php echo esc_attr( $srcset ); ?>"
				sizes="<?php echo esc_attr( $sizes ); ?>"
				<?php
				foreach ( $attrs as $k => $v ) {
					printf( '%s="%s" ', esc_attr( $k ), esc_attr( $v ) );
				}
				?>
				style="object-fit: cover;"
			/>
		</picture>
	</figure>

	<div class="hero-overlay">
		<?php if ( $is_preview ) : ?>
			<div class="hero-content">
				<InnerBlocks
					template="<?php echo esc_attr( wp_json_encode( $template ) ); ?>"
					allowedBlocks="<?php echo esc_attr( wp_json_encode( $allowed_blocks ) ); ?>" />
			</div>
		<?php else : ?>
			<?php if ( ! empty( trim( $content ) ) ) : ?>
				<div class="hero-content">
					<?php echo wp_kses_post( $content_with_id ); ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

</section>
