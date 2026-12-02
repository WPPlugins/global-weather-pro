<?php
/**
 * Global Weather Pro — Font Settings
 *
 * Centralized font data for the Typography setting, cloned from the
 * "Verse of the Day Widget for WP" font system. All font-related lookups
 * (settings select, sanitization whitelist, Google Fonts enqueueing) read
 * from gwpro_get_font_options() so the list only ever needs updating in
 * one place (DRY compliance).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Returns an array of available font options with their CSS values and Google Font URLs.
 * Centralizes font data for DRY compliance.
 *
 * @return array Associative array of font options grouped by category
 */
function gwpro_get_font_options() {
    return [
        'sans-serif' => [
            "'Roboto', sans-serif"          => ['label' => 'Roboto', 'google' => 'Roboto:wght@400;700'],
            "'Open Sans', sans-serif"       => ['label' => 'Open Sans', 'google' => 'Open+Sans:wght@400;700'],
            "'Inter', sans-serif"           => ['label' => 'Inter', 'google' => 'Inter:wght@400;700'],
            "'Lato', sans-serif"            => ['label' => 'Lato', 'google' => 'Lato:wght@400;700'],
            "'Source Sans Pro', sans-serif" => ['label' => 'Source Sans Pro', 'google' => 'Source+Sans+Pro:wght@400;700'],
            "'Raleway', sans-serif"         => ['label' => 'Raleway', 'google' => 'Raleway:wght@400;700'],
            "'Montserrat', sans-serif"      => ['label' => 'Montserrat', 'google' => 'Montserrat:wght@400;700'],
            "'Nunito', sans-serif"          => ['label' => 'Nunito', 'google' => 'Nunito:wght@400;700'],
        ],
        'serif' => [
            "'EB Garamond', serif"          => ['label' => 'EB Garamond', 'google' => 'EB+Garamond:wght@400;700'],
            "'Merriweather', serif"         => ['label' => 'Merriweather', 'google' => 'Merriweather:wght@400;700'],
            "'Playfair Display', serif"     => ['label' => 'Playfair Display', 'google' => 'Playfair+Display:wght@400;700'],
            "'Lora', serif"                 => ['label' => 'Lora', 'google' => 'Lora:wght@400;700'],
            "'Crimson Text', serif"         => ['label' => 'Crimson Text', 'google' => 'Crimson+Text:wght@400;700'],
        ],
        'monospace' => [
            "'Roboto Mono', monospace"      => ['label' => 'Roboto Mono', 'google' => 'Roboto+Mono:wght@400;700'],
            "'Source Code Pro', monospace"  => ['label' => 'Source Code Pro', 'google' => 'Source+Code+Pro:wght@400;700'],
            "'Fira Code', monospace"        => ['label' => 'Fira Code', 'google' => 'Fira+Code:wght@400;700'],
        ],
        'display' => [
            "'Poppins', sans-serif"         => ['label' => 'Poppins', 'google' => 'Poppins:wght@400;700'],
            "'Quicksand', sans-serif"       => ['label' => 'Quicksand', 'google' => 'Quicksand:wght@400;700'],
        ],
    ];
}

/**
 * Returns a flat map of font CSS values to Google Font URL parameters.
 * Used for enqueueing the correct Google Font stylesheet.
 *
 * @return array Associative array of font CSS value => Google Font URL parameter
 */
function gwpro_get_google_fonts_map() {
    $font_options     = gwpro_get_font_options();
    $google_fonts_map = [];

    foreach ( $font_options as $fonts ) {
        foreach ( $fonts as $css_value => $font_data ) {
            $google_fonts_map[ $css_value ] = $font_data['google'];
        }
    }

    return $google_fonts_map;
}

/**
 * Sanitizes the font family setting value against the whitelist of
 * available fonts. Unknown values fall back to the plugin default.
 *
 * @param string $value The value to sanitize.
 * @return string The sanitized value or default.
 */
function gwpro_sanitize_font_family( $value ) {
    $google_fonts_map = gwpro_get_google_fonts_map();
    $value            = sanitize_text_field( $value );
    return array_key_exists( $value, $google_fonts_map ) ? $value : "'Roboto', sans-serif";
}

/**
 * Renders the grouped <option> list for the Typography select on the
 * settings page. Categories render as <optgroup> sections.
 *
 * @param string $saved_font The currently saved font CSS value.
 */
function gwpro_render_font_select_options( $saved_font ) {
    $font_options = gwpro_get_font_options();
    $group_labels = [
        'sans-serif' => __( 'Sans-Serif', 'global-weather-pro' ),
        'serif'      => __( 'Serif', 'global-weather-pro' ),
        'monospace'  => __( 'Monospace', 'global-weather-pro' ),
        'display'    => __( 'Display', 'global-weather-pro' ),
    ];

    foreach ( $font_options as $group => $fonts ) : ?>
        <optgroup label="<?php echo esc_attr( $group_labels[ $group ] ); ?>">
            <?php foreach ( $fonts as $css_value => $font_data ) : ?>
                <option value="<?php echo esc_attr( $css_value ); ?>" <?php selected( $saved_font, $css_value ); ?>><?php echo esc_html( $font_data['label'] ); ?></option>
            <?php endforeach; ?>
        </optgroup>
    <?php endforeach;
}

// ============================================================================
// Font Size
// ============================================================================
//
// Each widget has its own base text size, in pixels. Every font size inside
// the widgets is set relative to that base (em units), so changing it scales
// all of a widget's text together - location name, temperature, labels,
// forecast strips and the alert window - while keeping their proportions.
// Images, video and icons keep their size.
//
// The base reaches the stylesheets as the --gwpro-font-size custom property
// (see gwpro_get_font_inline_css()); each stylesheet falls back to 16px, the
// size the widgets were designed at, when the property is not set.

/**
 * Allowed range and default for the widget base font size, in pixels.
 *
 * @return array{min: int, max: int, default: int}
 */
function gwpro_get_font_size_range() {
    return array(
        'min'     => 12,
        'max'     => 24,
        'default' => 16,
    );
}

/**
 * Sanitizes a widget base font size: a whole number of pixels within the
 * allowed range. Anything that is not a number falls back to the default;
 * numbers outside the range are clamped to the nearest end of it.
 *
 * @param mixed $value Raw value submitted from the settings form.
 * @return int
 */
function gwpro_sanitize_font_size( $value ) {
    $range = gwpro_get_font_size_range();

    if ( ! is_numeric( $value ) ) {
        return $range['default'];
    }

    return (int) min( $range['max'], max( $range['min'], round( (float) $value ) ) );
}

/**
 * The saved base font size for one widget, in pixels.
 *
 * @param string $widget 'header' or 'sidebar'.
 * @return int
 */
function gwpro_get_font_size( $widget ) {
    $range  = gwpro_get_font_size_range();
    $option = ( 'sidebar' === $widget ) ? 'gwpro_font_size_sidebar' : 'gwpro_font_size_header';

    return gwpro_sanitize_font_size( get_option( $option, $range['default'] ) );
}

/**
 * Renders a font size <select> for the settings page.
 *
 * @param string $name        Option name (also the field's name attribute).
 * @param string $id          Element id.
 * @param int    $saved_size  Currently saved size in pixels.
 * @param string $describedby Id of the element describing the field.
 */
function gwpro_render_font_size_select( $name, $id, $saved_size, $describedby ) {
    $range = gwpro_get_font_size_range();
    ?>
    <select name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>" aria-describedby="<?php echo esc_attr( $describedby ); ?>">
        <?php for ( $size = $range['min']; $size <= $range['max']; $size++ ) : ?>
            <option value="<?php echo esc_attr( $size ); ?>" <?php selected( (int) $saved_size, $size ); ?>><?php
                echo esc_html(
                    $size === $range['default']
                        /* translators: %d: font size in pixels. */
                        ? sprintf( __( '%dpx (default)', 'global-weather-pro' ), $size )
                        /* translators: %d: font size in pixels. */
                        : sprintf( __( '%dpx', 'global-weather-pro' ), $size )
                );
            ?></option>
        <?php endfor; ?>
    </select>
    <?php
}

// ============================================================================
// Google Fonts Self-Hosting
// ============================================================================
//
// By default this plugin loads its selected font from fonts.googleapis.com,
// which means every visitor's browser makes a request to Google (and Google
// may log their IP address) just to render the widget. This section adds a
// one-click admin tool that downloads the actual font files to this server,
// so once run, visitor browsers never contact Google at all. It runs on the
// live WordPress server (which has internet access) rather than requiring
// the site owner to manually locate and download each font file themselves.

// Downloaded font files live in the WordPress uploads directory, NOT inside the
// plugin folder. WordPress deletes and recreates a plugin's directory on every
// update, so fonts stored in the plugin were silently wiped each time the
// plugin updated — and the site quietly resumed loading them from Google's CDN,
// undoing the privacy choice the site owner had deliberately made. The uploads
// directory survives plugin updates, so a font downloaded once stays downloaded.
//
// These are functions rather than constants because wp_upload_dir() should not
// be called this early in the load order.

/**
 * Absolute filesystem path to the self-hosted fonts directory (with trailing slash).
 *
 * @return string
 */
function gwpro_get_fonts_dir() {
    $uploads = wp_upload_dir();
    return trailingslashit( $uploads['basedir'] ) . 'global-weather-pro/fonts/';
}

/**
 * Public URL to the self-hosted fonts directory (with trailing slash).
 *
 * @return string
 */
function gwpro_get_fonts_url() {
    $uploads = wp_upload_dir();
    return trailingslashit( $uploads['baseurl'] ) . 'global-weather-pro/fonts/';
}

/**
 * The pre-2.7.2 location, kept only so existing files can be migrated out of it.
 *
 * @return string
 */
function gwpro_get_legacy_fonts_dir() {
    return GWPRO_PLUGIN_PATH . 'fonts/';
}

/**
 * Creates the fonts directory if needed and drops in an index.php so the
 * directory cannot be browsed.
 *
 * @return bool True if the directory exists and is usable.
 */
function gwpro_ensure_fonts_dir() {
    $dir = gwpro_get_fonts_dir();

    if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
        return false;
    }

    $index = $dir . 'index.php';
    if ( ! file_exists( $index ) ) {
        // Best effort — a missing index.php is not a reason to fail the download.
        @file_put_contents( $index, "<?php\n// Silence is golden.\n" );
    }

    return true;
}

/**
 * One-time migration of fonts downloaded by an older version into the uploads
 * directory.
 *
 * In the normal update path the plugin folder (and everything downloaded into
 * it) has already been deleted by WordPress, so there is nothing to move and
 * the fonts simply need downloading again. This exists for installs updated by
 * other means — an FTP overwrite, for instance — where the old files survive.
 */
function gwpro_migrate_legacy_fonts() {
    if ( get_option( 'gwpro_fonts_migrated' ) ) {
        return;
    }

    $legacy = gwpro_get_legacy_fonts_dir();
    $target = gwpro_get_fonts_dir();

    if ( ! is_dir( $legacy ) ) {
        update_option( 'gwpro_fonts_migrated', 1 );
        return;
    }

    if ( ! function_exists( 'WP_Filesystem' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    WP_Filesystem();
    global $wp_filesystem;

    if ( ! $wp_filesystem || ! gwpro_ensure_fonts_dir() ) {
        return; // Try again on a later admin request.
    }

    foreach ( (array) glob( $legacy . '*', GLOB_ONLYDIR ) as $family_dir ) {
        $slug = basename( $family_dir );

        // Only move directories that actually hold a generated stylesheet.
        if ( ! file_exists( trailingslashit( $family_dir ) . 'font-face.css' ) ) {
            continue;
        }

        if ( ! is_dir( $target . $slug ) ) {
            $wp_filesystem->mkdir( $target . $slug, FS_CHMOD_DIR );
        }

        foreach ( (array) glob( trailingslashit( $family_dir ) . '*' ) as $file ) {
            $wp_filesystem->copy( $file, $target . $slug . '/' . basename( $file ), true, FS_CHMOD_FILE );
        }

        // The stored @font-face rules point at the old plugin URL, so rebuild
        // them against the new location rather than copying a stale stylesheet.
        gwpro_rewrite_font_face_urls( $target . $slug . '/font-face.css', $slug, $wp_filesystem );
    }

    update_option( 'gwpro_fonts_migrated', 1 );
}
add_action( 'admin_init', 'gwpro_migrate_legacy_fonts' );

/**
 * Repoints the src: url() values in a migrated font-face.css at the new
 * uploads-based font URL.
 *
 * @param string             $css_path   Absolute path to the stylesheet.
 * @param string             $slug       Font family slug (its directory name).
 * @param WP_Filesystem_Base $filesystem Initialized WP_Filesystem instance.
 */
function gwpro_rewrite_font_face_urls( $css_path, $slug, $filesystem ) {
    if ( ! file_exists( $css_path ) ) {
        return;
    }

    $css = $filesystem->get_contents( $css_path );
    if ( false === $css ) {
        return;
    }

    $new_base = gwpro_get_fonts_url() . $slug . '/';

    $css = preg_replace_callback(
        '/url\(\s*[\'"]?([^)\'"]+)[\'"]?\s*\)/i',
        function ( $matches ) use ( $new_base ) {
            return "url('" . $new_base . basename( $matches[1] ) . "')";
        },
        $css
    );

    $filesystem->put_contents( $css_path, $css, FS_CHMOD_FILE );
}

/**
 * Maps a font's CSS value to its actual license.
 *
 * Roboto and Roboto Mono are licensed under the Apache License, Version 2.0.
 * Every other font in this plugin's list is licensed under the SIL Open Font
 * License, Version 1.1. Both licenses permit free self-hosting; a copy of
 * the applicable license is saved alongside each font's files once
 * downloaded, since the files then live on the site owner's own server
 * rather than Google's.
 *
 * @return array CSS value => license slug ('apache-2.0' or 'ofl-1.1').
 */
function gwpro_get_font_license_map() {
    return [
        "'Roboto', sans-serif"     => 'apache-2.0',
        "'Roboto Mono', monospace" => 'apache-2.0',
    ];
}

/**
 * Returns the plain-text license notice for a given font.
 *
 * @param string $css_value The font's CSS value (key from gwpro_get_font_options()).
 * @return string License notice text.
 */
function gwpro_get_font_license_text( $css_value ) {
    $map     = gwpro_get_font_license_map();
    $license = isset( $map[ $css_value ] ) ? $map[ $css_value ] : 'ofl-1.1';

    if ( 'apache-2.0' === $license ) {
        return "This font is distributed under the Apache License, Version 2.0.\n"
            . "A copy of the License is available at:\nhttp://www.apache.org/licenses/LICENSE-2.0\n"
            . "This file was downloaded and self-hosted by the Global Weather Pro plugin.\n";
    }

    return "This font is distributed under the SIL Open Font License, Version 1.1.\n"
        . "This license, and its accompanying FAQ, are available at:\nhttps://scripts.sil.org/OFL\n"
        . "This file was downloaded and self-hosted by the Global Weather Pro plugin.\n";
}

/**
 * Returns a filesystem/URL-safe slug for a font family, used as its
 * subdirectory name under the plugin's fonts/ folder.
 *
 * @param string $label Human-readable font label (e.g. "Open Sans").
 * @return string Slug (e.g. "open-sans").
 */
function gwpro_font_slug( $label ) {
    return sanitize_title( $label );
}

/**
 * Returns the human-readable label for a font CSS value, or null.
 *
 * @param string $css_value The font's CSS value.
 * @return string|null
 */
function gwpro_get_font_label( $css_value ) {
    foreach ( gwpro_get_font_options() as $fonts ) {
        if ( isset( $fonts[ $css_value ] ) ) {
            return $fonts[ $css_value ]['label'];
        }
    }
    return null;
}

/**
 * Checks whether a given font has already been downloaded and self-hosted.
 *
 * @param string $css_value The font's CSS value.
 * @return bool
 */
function gwpro_font_is_self_hosted( $css_value ) {
    $label = gwpro_get_font_label( $css_value );
    return $label && file_exists( gwpro_get_fonts_dir() . gwpro_font_slug( $label ) . '/font-face.css' );
}

/**
 * Downloads a single Google Font family's woff2 files to this server and
 * writes a local @font-face stylesheet plus a license file alongside them.
 *
 * @param string             $css_value  The font's CSS value.
 * @param array              $font_data  Font data (label + google param) from gwpro_get_font_options().
 * @param WP_Filesystem_Base $filesystem Initialized WP_Filesystem instance.
 * @return array { 'success' => bool, 'error' => string (if failed) }
 */
function gwpro_download_single_google_font( $css_value, $font_data, $filesystem ) {
    $slug     = gwpro_font_slug( $font_data['label'] );
    $font_dir = gwpro_get_fonts_dir() . $slug . '/';

    if ( ! $filesystem->is_dir( $font_dir ) ) {
        $filesystem->mkdir( $font_dir, FS_CHMOD_DIR );
    }

    // A modern desktop User-Agent is required — Google's CSS2 API serves
    // different font formats depending on the requesting browser, and we
    // need the woff2 URLs specifically.
    $css_url = "https://fonts.googleapis.com/css2?family={$font_data['google']}&display=swap";

    $response = wp_remote_get(
        $css_url,
        [
            'timeout' => 15,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            ],
        ]
    );

    if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
        return [ 'success' => false, 'error' => 'Could not reach the Google Fonts CSS API.' ];
    }

    $css_body = wp_remote_retrieve_body( $response );

    preg_match_all(
        '/@font-face\s*\{[^}]*font-style:\s*(normal|italic)[^}]*font-weight:\s*(\d+)[^}]*src:\s*url\(([^)]+)\)\s*format\(\'woff2\'\)[^}]*\}/i',
        $css_body,
        $matches,
        PREG_SET_ORDER
    );

    if ( empty( $matches ) ) {
        return [ 'success' => false, 'error' => 'No woff2 font files were found in the Google Fonts response.' ];
    }

    $local_faces = [];

    foreach ( $matches as $match ) {
        $style      = $match[1];
        $weight     = $match[2];
        $remote_url = trim( $match[3], "'\" " );
        $filename   = "{$slug}-{$weight}-{$style}.woff2";
        $local_path = $font_dir . $filename;

        $file_response = wp_remote_get( $remote_url, [ 'timeout' => 15 ] );

        if ( is_wp_error( $file_response ) || 200 !== wp_remote_retrieve_response_code( $file_response ) ) {
            continue; // Skip this weight/style, but keep the others.
        }

        $filesystem->put_contents( $local_path, wp_remote_retrieve_body( $file_response ), FS_CHMOD_FILE );
        $local_faces[] = [ 'weight' => $weight, 'style' => $style, 'filename' => $filename ];
    }

    if ( empty( $local_faces ) ) {
        return [ 'success' => false, 'error' => 'Font files failed to download.' ];
    }

    $font_family_name = $font_data['label'];
    $face_css         = '';

    foreach ( $local_faces as $face ) {
        $face_css .= "@font-face {\n";
        $face_css .= "  font-family: '{$font_family_name}';\n";
        $face_css .= "  font-style: {$face['style']};\n";
        $face_css .= "  font-weight: {$face['weight']};\n";
        $face_css .= "  font-display: swap;\n";
        $face_css .= "  src: url('" . gwpro_get_fonts_url() . $slug . '/' . $face['filename'] . "') format('woff2');\n";
        $face_css .= "}\n";
    }

    $filesystem->put_contents( $font_dir . 'font-face.css', $face_css, FS_CHMOD_FILE );
    $filesystem->put_contents( $font_dir . 'LICENSE.txt', gwpro_get_font_license_text( $css_value ), FS_CHMOD_FILE );

    return [ 'success' => true ];
}

/**
 * Downloads and self-hosts every font in gwpro_get_font_options().
 * Triggered by the "Download & Self-Host All Fonts" button on the settings page.
 *
 * @return array CSS value => result array from gwpro_download_single_google_font().
 */
function gwpro_download_all_google_fonts() {
    if ( ! function_exists( 'WP_Filesystem' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    WP_Filesystem();
    global $wp_filesystem;

    if ( ! gwpro_ensure_fonts_dir() ) {
        return [];
    }

    $results      = [];
    $font_options = gwpro_get_font_options();

    foreach ( $font_options as $fonts ) {
        foreach ( $fonts as $css_value => $font_data ) {
            $results[ $css_value ] = gwpro_download_single_google_font( $css_value, $font_data, $wp_filesystem );
        }
    }

    update_option( 'gwpro_fonts_last_downloaded', time() );

    return $results;
}

/**
 * Handles the "Download & Self-Host All Fonts" button click.
 */
function gwpro_handle_font_download_request() {
    if ( ! isset( $_GET['gwpro_download_fonts'] ) ) {
        return;
    }

    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'gwpro_download_fonts_nonce' ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'global-weather-pro' ) );
    }

    $results  = gwpro_download_all_google_fonts();
    $failures = array_filter(
        $results,
        function ( $result ) {
            return empty( $result['success'] );
        }
    );

    update_option( 'gwpro_fonts_download_failures', count( $failures ) );

    wp_safe_redirect(
        add_query_arg(
            'gwpro_fonts_downloaded',
            ( 0 === count( $failures ) ) ? 'success' : 'partial',
            remove_query_arg( [ 'gwpro_download_fonts', '_wpnonce' ] )
        )
    );
    exit;
}
add_action( 'admin_init', 'gwpro_handle_font_download_request' );

/**
 * Displays an admin notice reporting the result of a font download attempt.
 */
function gwpro_display_font_download_notice() {
    if ( ! isset( $_GET['gwpro_fonts_downloaded'] ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $status = sanitize_key( $_GET['gwpro_fonts_downloaded'] );

    if ( 'success' === $status ) {
        echo '<div class="notice notice-success is-dismissible"><p>'
            . esc_html__( 'All fonts were downloaded and are now self-hosted. Visitor browsers will no longer contact Google Fonts.', 'global-weather-pro' )
            . '</p></div>';
    } elseif ( 'partial' === $status ) {
        $failures = get_option( 'gwpro_fonts_download_failures', 0 );
        echo '<div class="notice notice-warning is-dismissible"><p>' . sprintf(
            /* translators: %d: number of fonts that failed to download */
            esc_html__( 'Fonts were downloaded, but %d font(s) could not be fetched and will continue loading from Google Fonts. You can try again below.', 'global-weather-pro' ),
            (int) $failures
        ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'gwpro_display_font_download_notice' );

/**
 * Renders the complete Typography field: the grouped font select and the
 * self-hosting status line with the download tool.
 *
 * @param string $saved_font The currently saved font CSS value.
 */
function gwpro_render_font_field( $saved_font ) {
    // Count how many font families are already self-hosted, for the status line below.
    $total_families  = 0;
    $hosted_families = 0;
    foreach ( gwpro_get_font_options() as $fonts ) {
        foreach ( $fonts as $font_data ) {
            $total_families++;
            if ( file_exists( gwpro_get_fonts_dir() . gwpro_font_slug( $font_data['label'] ) . '/font-face.css' ) ) {
                $hosted_families++;
            }
        }
    }

    $download_url = wp_nonce_url( add_query_arg( 'gwpro_download_fonts', 'true' ), 'gwpro_download_fonts_nonce', '_wpnonce' );
    ?>
    <select name="gwpro_font_family_settings" id="gwpro-font-family-select">
        <?php gwpro_render_font_select_options( $saved_font ); ?>
    </select>

    <div class="gwpro-font-hosting-status">
        <?php if ( $total_families > 0 && $hosted_families === $total_families ) : ?>
            <p>
                <span class="dashicons dashicons-yes-alt" style="color:#2ecc71;"></span>
                <?php esc_html_e( 'All fonts are self-hosted on your server. Visitor browsers never contact Google Fonts.', 'global-weather-pro' ); ?>
            </p>
        <?php else : ?>
            <p>
                <?php
                printf(
                    /* translators: 1: number of fonts already self-hosted, 2: total number of fonts */
                    esc_html__( '%1$d of %2$d fonts are self-hosted. The rest still load from Google Fonts until downloaded.', 'global-weather-pro' ),
                    (int) $hosted_families,
                    (int) $total_families
                );
                ?>
            </p>
            <a href="<?php echo esc_url( $download_url ); ?>" class="button button-secondary">
                <?php esc_html_e( 'Download & Self-Host All Fonts', 'global-weather-pro' ); ?>
            </a>
            <p class="description">
                <?php esc_html_e( 'Fetches every font file directly to this server (Apache-2.0 / SIL OFL-1.1 licensed, both permit self-hosting) so visitor browsers never contact Google Fonts.', 'global-weather-pro' ); ?>
            </p>
        <?php endif; ?>
    </div>
    <?php
}
