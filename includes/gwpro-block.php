<?php
/**
 * Gutenberg block registration for Global Weather Pro.
 *
 * Registers two server-rendered blocks that work in the block editor, Full Site
 * Editing (FSE) templates, and anywhere blocks are allowed:
 *   - gwpro/header-widget  ("Global Weather Pro Header")  -> blocks/header/block.json
 *   - gwpro/sidebar-widget ("Global Weather Pro Sidebar") -> blocks/sidebar/block.json
 *
 * Both reuse the exact same output pipeline as the classic widgets and
 * shortcodes, so there is one source of truth for the markup, the enqueued
 * scripts, and the weather data that gets localized.
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Collects the optional per-block overrides from block attributes.
 *
 * Empty values are skipped so the block falls back to the global plugin
 * settings by default.
 *
 * @param array $attributes Block attributes from the editor.
 * @return array Sanitized overrides.
 */
function gwpro_get_block_overrides( $attributes ) {
    $attributes = is_array( $attributes ) ? $attributes : array();
    $overrides  = array();

    if ( ! empty( $attributes['location'] ) ) {
        $overrides['location'] = sanitize_text_field( $attributes['location'] );
    }

    if ( ! empty( $attributes['themeMode'] ) && in_array( $attributes['themeMode'], array( 'dark-mode', 'light-mode' ), true ) ) {
        $overrides['themeMode'] = $attributes['themeMode'];
    }

    return $overrides;
}

/**
 * Wraps block output with the block wrapper attributes so editor-supplied
 * classes (custom class names, etc.) are honored on the front end.
 *
 * @param string $output     Widget markup.
 * @param array  $attributes Block attributes (for the anchor).
 * @return string
 */
function gwpro_wrap_block_output( $output, $attributes = array() ) {
    if ( function_exists( 'get_block_wrapper_attributes' ) ) {
        // Alignment, margin and padding come from block supports and are added
        // by get_block_wrapper_attributes(). The HTML anchor is passed in as the
        // wrapper id so "Advanced > HTML anchor" works for this dynamic block.
        $extra = array( 'class' => 'gwpro-weather-block' );
        if ( ! empty( $attributes['anchor'] ) ) {
            $extra['id'] = sanitize_html_class( $attributes['anchor'] );
        }
        $wrapper_attributes = get_block_wrapper_attributes( $extra );
        return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $output );
    }

    return '<div class="gwpro-weather-block">' . $output . '</div>';
}

/**
 * Render callback for the HEADER block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function gwpro_render_header_block( $attributes = array() ) {
    return gwpro_wrap_block_output(
        gwpro_get_header_widget_output( gwpro_get_block_overrides( $attributes ) ),
        $attributes
    );
}

/**
 * Render callback for the SIDEBAR block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function gwpro_render_sidebar_block( $attributes = array() ) {
    return gwpro_wrap_block_output(
        gwpro_get_sidebar_widget_output( gwpro_get_block_overrides( $attributes ) ),
        $attributes
    );
}

/**
 * Registers the editor script and both blocks.
 *
 * The editor script is registered manually so its WordPress package
 * dependencies are explicit and no build step is needed. Each block.json
 * references it by the "gwpro-blocks" handle, so WordPress enqueues it on
 * every block-editor screen.
 */
function gwpro_register_blocks() {

    // Bail if the installed WordPress version is too old for the Block API.
    if ( ! function_exists( 'register_block_type' ) ) {
        return;
    }

    // Editor-only styling for the server-rendered preview (see blocks.js).
    wp_register_style(
        'gwpro-editor-preview',
        GWPRO_PLUGIN_URL . 'css/editor-preview.css',
        array(),
        filemtime( GWPRO_PLUGIN_PATH . 'css/editor-preview.css' )
    );

    wp_register_script(
        'gwpro-blocks',
        GWPRO_PLUGIN_URL . 'js/blocks.js',
        array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
        filemtime( GWPRO_PLUGIN_PATH . 'js/blocks.js' ),
        true
    );

    // Make the block's strings translatable in the editor.
    if ( function_exists( 'wp_set_script_translations' ) ) {
        wp_set_script_translations( 'gwpro-blocks', 'global-weather-pro' );
    }

    register_block_type( GWPRO_PLUGIN_PATH . 'blocks/header', array(
        'render_callback' => 'gwpro_render_header_block',
    ) );

    register_block_type( GWPRO_PLUGIN_PATH . 'blocks/sidebar', array(
        'render_callback' => 'gwpro_render_sidebar_block',
    ) );
}
add_action( 'init', 'gwpro_register_blocks' );
