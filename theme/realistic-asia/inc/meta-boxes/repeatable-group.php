<?php
/**
 * Repeatable group meta box.
 *
 * The project ships without ACF Pro, so this is the theme's replacement for a
 * repeater field. It is deliberately ONE implementation reused by every
 * repeating structure in the content model rather than a bespoke UI per type.
 *
 * Four things share this shape, all ordered lists of records:
 *   - Tour itineraries (day title, description, images, meals, accommodation)
 *   - Highlights
 *   - Inclusions and exclusions
 *   - Galleries
 *
 * See the "Nhóm lặp lại trong trang quản trị" section of the design system and
 * the 2026-09-02 no-ACF decision in docs/decisions.md.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Registry of repeatable groups, keyed by meta key.
 *
 * @var array<string,array<string,mixed>>
 */
global $ra_repeatable_groups;
$ra_repeatable_groups = array();

/**
 * Register a repeatable group meta box.
 *
 * @param array<string,mixed> $args {
 *     @type string               $key        Meta key. Namespaced with `ra_` by convention.
 *     @type string               $title      Meta box title.
 *     @type string[]             $post_types Post types to attach to.
 *     @type array<string,array>  $fields     Field definitions, keyed by field name.
 *     @type string               $label_key  Field whose value labels a collapsed row.
 *     @type string               $add_label  Button label for adding a row.
 *     @type string               $context    Meta box context. Default 'normal'.
 * }
 */
function ra_register_repeatable_group( array $args ): void {
	global $ra_repeatable_groups;

	$args = wp_parse_args(
		$args,
		array(
			'key'        => '',
			'title'      => '',
			'post_types' => array(),
			'fields'     => array(),
			'label_key'  => '',
			'add_label'  => __( 'Thêm mục', 'realistic-asia' ),
			'context'    => 'normal',
			'priority'   => 'default',
		)
	);

	if ( '' === $args['key'] || empty( $args['fields'] ) ) {
		return;
	}

	$ra_repeatable_groups[ $args['key'] ] = $args;
}

/**
 * Add the registered meta boxes.
 */
function ra_add_repeatable_meta_boxes(): void {
	global $ra_repeatable_groups;

	foreach ( $ra_repeatable_groups as $key => $group ) {
		foreach ( $group['post_types'] as $post_type ) {
			add_meta_box(
				'ra-group-' . $key,
				$group['title'],
				'ra_render_repeatable_group',
				$post_type,
				$group['context'],
				$group['priority'],
				array( 'key' => $key )
			);
		}
	}
}
add_action( 'add_meta_boxes', 'ra_add_repeatable_meta_boxes' );

/**
 * Render one repeatable group meta box.
 *
 * @param WP_Post              $post     Current post.
 * @param array<string,mixed>  $meta_box Meta box arguments.
 */
function ra_render_repeatable_group( WP_Post $post, array $meta_box ): void {
	global $ra_repeatable_groups;

	$key   = $meta_box['args']['key'];
	$group = $ra_repeatable_groups[ $key ] ?? null;

	if ( ! $group ) {
		return;
	}

	$rows = get_post_meta( $post->ID, $key, true );
	$rows = is_array( $rows ) ? $rows : array();

	wp_nonce_field( 'ra_save_' . $key, 'ra_nonce_' . $key );

	printf(
		'<div class="ra-group" data-ra-group="%s" data-label-key="%s">',
		esc_attr( $key ),
		esc_attr( $group['label_key'] )
	);

	$collapse_by_default = count( $rows ) > 3;

	// Batch-prime attachment posts & postmeta in ONE SQL query instead of N+1 per row.
	$image_keys = array();
	foreach ( $group['fields'] as $fname => $fdef ) {
		if ( 'image' === ( $fdef['type'] ?? '' ) ) {
			$image_keys[] = $fname;
		}
	}
	if ( ! empty( $image_keys ) && ! empty( $rows ) ) {
		$att_ids = array();
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			foreach ( $image_keys as $ik ) {
				$aid = (int) ( $r[ $ik ] ?? 0 );
				if ( $aid > 0 ) {
					$att_ids[] = $aid;
				}
			}
		}
		if ( ! empty( $att_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( array_values( array_unique( $att_ids ) ), false, true );
		}
	}

	echo '<div class="ra-group__rows">';
	foreach ( $rows as $index => $row ) {
		ra_render_repeatable_row( $key, $group, (int) $index, is_array( $row ) ? $row : array(), $collapse_by_default );
	}
	echo '</div>';

	printf(
		'<p class="ra-group__actions"><button type="button" class="button ra-group__add">%s</button></p>',
		esc_html( $group['add_label'] )
	);

	// Announce row additions and removals to assistive technology.
	printf(
		'<p class="screen-reader-text" role="status" aria-live="polite" data-ra-status="%s"></p>',
		esc_attr( $key )
	);

	// Template for new rows. Rendered with an __INDEX__ placeholder the script swaps out.
	echo '<script type="text/html" class="ra-group__template">';
	ra_render_repeatable_row( $key, $group, -1, array(), false );
	echo '</script>';

	echo '</div>';
}

/**
 * Render a single row.
 *
 * @param string              $key       Meta key.
 * @param array<string,mixed> $group     Group definition.
 * @param int                 $index     Row index, or -1 for the JS template.
 * @param array<string,mixed> $row       Stored row values.
 * @param bool                $collapsed Whether the row renders collapsed initially.
 */
function ra_render_repeatable_row( string $key, array $group, int $index, array $row, bool $collapsed = false ): void {
	$position = -1 === $index ? '__INDEX__' : (string) $index;
	$label    = '';

	if ( $group['label_key'] && ! empty( $row[ $group['label_key'] ] ) ) {
		$label = (string) $row[ $group['label_key'] ];
	}

	printf(
		'<div class="ra-group__row%s">',
		$collapsed ? ' is-collapsed' : ''
	);

	echo '<div class="ra-group__row-head">';
	echo '<span class="ra-group__handle" aria-hidden="true">⠿</span>';
	$row_num = -1 === $index ? '' : ( ( $index + 1 ) . '.' );
	printf(
		'<button type="button" class="ra-group__toggle" aria-expanded="%1$s"><span class="ra-group__row-number">%3$s</span> <span class="ra-group__row-label">%2$s</span></button>',
		$collapsed ? 'false' : 'true',
		esc_html( $label ),
		esc_html( $row_num )
	);

	// Text labels, not icon-only buttons, so screen reader users can move rows.
	printf(
		'<span class="ra-group__row-tools">
			<button type="button" class="button-link ra-group__move-up">%1$s</button>
			<button type="button" class="button-link ra-group__move-down">%2$s</button>
			<button type="button" class="button-link ra-group__remove">%3$s</button>
		</span>',
		esc_html__( 'Lên', 'realistic-asia' ),
		esc_html__( 'Xuống', 'realistic-asia' ),
		esc_html__( 'Xóa', 'realistic-asia' )
	);
	echo '</div>';

	echo '<div class="ra-group__row-body">';
	foreach ( $group['fields'] as $field_name => $field ) {
		ra_render_repeatable_field(
			$key,
			$position,
			$field_name,
			$field,
			$row[ $field_name ] ?? '',
			$collapsed
		);
	}
	echo '</div>';

	echo '</div>';
}

/**
 * Render one field inside a row.
 *
 * Every field gets a real label element. Placeholders are never used as labels.
 *
 * @param string              $key        Meta key.
 * @param string              $position   Row index or placeholder.
 * @param string              $field_name Field name.
 * @param array<string,mixed> $field      Field definition.
 * @param mixed               $value      Stored value.
 */
function ra_render_repeatable_field( string $key, string $position, string $field_name, array $field, $value, bool $collapsed = false ): void {
	$type  = $field['type'] ?? 'text';
	$name  = sprintf( '%s[%s][%s]', $key, $position, $field_name );
	$id    = sprintf( 'ra-%s-%s-%s', $key, $position, $field_name );
	$label = $field['label'] ?? $field_name;

	echo '<p class="ra-group__field">';
	printf( '<label for="%s">%s</label>', esc_attr( $id ), esc_html( $label ) );

	switch ( $type ) {
		case 'textarea':
			printf(
				'<textarea id="%s" name="%s" rows="4" class="large-text">%s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( (string) $value )
			);
			break;

		case 'wysiwyg':
			// wp_editor cannot be cloned reliably, so rows use a plain textarea
			// and the theme runs wp_kses_post on output.
			printf(
				'<textarea id="%s" name="%s" rows="8" class="large-text code">%s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( (string) $value )
			);
			break;

		case 'number':
			printf(
				'<input type="number" id="%s" name="%s" value="%s" class="small-text"%s>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				isset( $field['min'] ) ? ' min="' . esc_attr( (string) $field['min'] ) . '"' : ''
			);
			break;

		case 'select':
			$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $options as $opt_value => $opt_label ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( (string) $opt_value ),
					selected( (string) $value, (string) $opt_value, false ),
					esc_html( (string) $opt_label )
				);
			}
			echo '</select>';
			break;

		case 'image':
			$attachment_id = (int) $value;
			printf( '<span class="ra-group__media" data-ra-media="%s">', esc_attr( $id ) );
			printf(
				'<input type="hidden" id="%s" name="%s" value="%s" class="ra-group__media-id">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $attachment_id )
			);
			echo '<span class="ra-group__media-preview">';
			if ( $attachment_id ) {
				$thumb_url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
				if ( is_string( $thumb_url ) && '' !== $thumb_url ) {
					if ( $collapsed ) {
						printf(
							'<img data-lazy-src="%s" alt="" width="150" height="100" decoding="async">',
							esc_url( $thumb_url )
						);
					} else {
						printf(
							'<img src="%s" alt="" width="150" height="100" loading="lazy" decoding="async">',
							esc_url( $thumb_url )
						);
					}
				}
			}
			echo '</span>';
			printf(
				'<button type="button" class="button ra-group__media-select">%s</button> ',
				esc_html__( 'Chọn ảnh', 'realistic-asia' )
			);
			printf(
				'<button type="button" class="button-link ra-group__media-clear">%s</button>',
				esc_html__( 'Bỏ ảnh', 'realistic-asia' )
			);
			echo '</span>';
			break;

		default:
			printf(
				'<input type="text" id="%s" name="%s" value="%s" class="large-text">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $value )
			);
	}

	if ( ! empty( $field['description'] ) ) {
		printf( '<span class="description">%s</span>', esc_html( $field['description'] ) );
	}

	echo '</p>';
}

/**
 * Save all repeatable groups for a post.
 *
 * @param int $post_id Post being saved.
 */
function ra_save_repeatable_groups( int $post_id ): void {
	global $ra_repeatable_groups;

	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$post_type = get_post_type( $post_id );

	foreach ( $ra_repeatable_groups as $key => $group ) {
		if ( ! in_array( $post_type, (array) ( $group['post_types'] ?? array() ), true ) ) {
			continue;
		}

		$nonce = isset( $_POST[ 'ra_nonce_' . $key ] )
			? sanitize_text_field( wp_unslash( $_POST[ 'ra_nonce_' . $key ] ) )
			: '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'ra_save_' . $key ) ) {
			continue;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}

		if ( ! isset( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) ) {
			delete_post_meta( $post_id, $key );
			continue;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
		$submitted = wp_unslash( $_POST[ $key ] );
		$clean     = array();

		foreach ( $submitted as $index => $row ) {
			if ( '__INDEX__' === (string) $index || ! is_array( $row ) ) {
				continue;
			}

			$clean_row = ra_sanitize_repeatable_row( $row, $group['fields'] );

			// Drop rows the editor added but never filled in.
			if ( array_filter( $clean_row, static fn( $v ) => '' !== $v && 0 !== $v ) ) {
				$clean[] = $clean_row;
			}
		}

		if ( $clean ) {
			update_post_meta( $post_id, $key, $clean );
		} else {
			delete_post_meta( $post_id, $key );
		}
	}
}
add_action( 'save_post', 'ra_save_repeatable_groups' );

/**
 * Sanitise one submitted row against its field definitions.
 *
 * There is no plugin doing this for us, so it is explicit and per-type.
 *
 * @param array<string,mixed> $row    Raw row.
 * @param array<string,array> $fields Field definitions.
 * @return array<string,mixed>
 */
function ra_sanitize_repeatable_row( array $row, array $fields ): array {
	$clean = array();

	foreach ( $fields as $field_name => $field ) {
		$raw  = $row[ $field_name ] ?? '';
		$type = $field['type'] ?? 'text';

		switch ( $type ) {
			case 'textarea':
				$clean[ $field_name ] = sanitize_textarea_field( (string) $raw );
				break;

			case 'wysiwyg':
				$clean[ $field_name ] = wp_kses_post( (string) $raw );
				break;

			case 'number':
				$clean[ $field_name ] = '' === $raw ? '' : (int) $raw;
				break;

			case 'select':
				$val     = sanitize_text_field( (string) $raw );
				$options = isset( $field['options'] ) && is_array( $field['options'] )
					? array_map( 'strval', array_keys( $field['options'] ) )
					: array();
				$clean[ $field_name ] = ( ! $options || in_array( $val, $options, true ) )
					? $val
					: ( $options[0] ?? '' );
				break;

			case 'image':
				$clean[ $field_name ] = (int) $raw;
				break;

			case 'url':
				$clean[ $field_name ] = esc_url_raw( (string) $raw );
				break;

			default:
				$clean[ $field_name ] = sanitize_text_field( (string) $raw );
		}
	}

	return $clean;
}

/**
 * Read a repeatable group, always as an array.
 *
 * Templates use this rather than get_post_meta directly, so an empty group is
 * never a string or false.
 *
 * @param string   $key     Meta key.
 * @param int|null $post_id Post ID, or null for the current post.
 * @return array<int,array<string,mixed>>
 */
function ra_get_group( string $key, ?int $post_id = null ): array {
	$post_id = $post_id ?? get_the_ID();

	if ( ! $post_id ) {
		return array();
	}

	$rows = get_post_meta( $post_id, $key, true );

	return is_array( $rows ) ? $rows : array();
}
