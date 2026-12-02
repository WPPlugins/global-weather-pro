<?php
/*
Plugin Name: Global Weather Pro: Weather Widget for WP
Plugin URI: https://globalweatherpro.com/
Description: A free WordPress weather widget plugin: forecasts, severe weather alerts and AI-generated animations in a header widget, sidebar widget or Gutenberg block.
Version: 2.16.0
Requires at least: 6.6
Requires PHP: 7.4
Author: Allen Floyd
Author URI: https://globalweatherpro.com/
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Text Domain: global-weather-pro
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Define constants for plugin URL and path
define( 'GWPRO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GWPRO_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'GWPRO_VERSION', '2.16.0' );

// Register styles and scripts
//
// Runs on wp_enqueue_scripts, and is also called directly by the widget render
// functions. Block themes render templates and template parts BEFORE wp_head(),
// i.e. before wp_enqueue_scripts fires; without registering first,
// wp_localize_script() would silently drop the `gwpro` data for an unregistered
// handle and the widget scripts would throw "gwpro is not defined".
function gwpro_register_assets() {
    static $registered = false;
    if ( $registered ) {
        return;
    }
    $registered = true;

    // Register all scripts. Actual enqueuing will happen conditionally.
    // Shared WeatherAPI -> Weatherbit adapter. Must load before any globals/widget
    // script so the gwproBuild* helpers are available when the widgets initialize.
    wp_register_script('gwpro-weatherapi-adapter-js', GWPRO_PLUGIN_URL . 'js/weatherApiAdapter.js', array(), filemtime(GWPRO_PLUGIN_PATH . 'js/weatherApiAdapter.js'), true);
    wp_register_script('gwpro-header-globals-js', GWPRO_PLUGIN_URL . 'js/headerGlobals.js', array('gwpro-weatherapi-adapter-js'), filemtime(GWPRO_PLUGIN_PATH . 'js/headerGlobals.js'), true);
    wp_register_script('gwpro-hourly-forecast-js', GWPRO_PLUGIN_URL . 'js/hourlyForecast.js', array('gwpro-header-globals-js'), filemtime(GWPRO_PLUGIN_PATH . 'js/hourlyForecast.js'), true);
    wp_register_script('gwpro-seven-day-forecast-js', GWPRO_PLUGIN_URL . 'js/sevenDayForecast.js', array('gwpro-header-globals-js'), filemtime(GWPRO_PLUGIN_PATH . 'js/sevenDayForecast.js'), true);
    wp_register_script('gwpro-header-widget-js', GWPRO_PLUGIN_URL . 'js/headerWidget.js', array('gwpro-header-globals-js', 'gwpro-hourly-forecast-js', 'gwpro-seven-day-forecast-js'), filemtime(GWPRO_PLUGIN_PATH . 'js/headerWidget.js'), true);
    
    $sidebar_globals_path = GWPRO_PLUGIN_PATH . 'js/sidebarGlobals.js';
    $sidebar_widget_path = GWPRO_PLUGIN_PATH . 'js/sidebarWidget.js';
    $sidebar_dependencies = array();

    if (file_exists($sidebar_globals_path)) {
        wp_register_script('gwpro-sidebar-globals-js', GWPRO_PLUGIN_URL . 'js/sidebarGlobals.js', array('gwpro-weatherapi-adapter-js'), filemtime($sidebar_globals_path), true);
        $sidebar_dependencies[] = 'gwpro-sidebar-globals-js';
    }

    if (file_exists($sidebar_widget_path)) {
        wp_register_script('gwpro-sidebar-widget-js', GWPRO_PLUGIN_URL . 'js/sidebarWidget.js', $sidebar_dependencies, filemtime($sidebar_widget_path), true);
    }
    
    // Styles are only REGISTERED here. They are enqueued by
    // gwpro_enqueue_widget_styles(), which runs either because a sidebar widget
    // is active on this request or because a widget/shortcode/block actually
    // rendered. Previously these were enqueued unconditionally, which loaded the
    // stylesheet and a Google Font on every page of the site.

    // 1. Get the saved font setting (sanitized against the whitelist in includes/gwpro-fonts.php).
    $saved_font = gwpro_sanitize_font_family( get_option('gwpro_font_family_settings', "'Roboto', sans-serif") );

    // 2. Get the map of Google Fonts from the centralized font options (includes/gwpro-fonts.php).
    $google_fonts_map = gwpro_get_google_fonts_map();

    $dependencies = array();
    // 3. Register the selected font - from this server if it has been
    // self-hosted via the settings-page download tool, falling back to Google's
    // CDN only until that tool has been run.
    if (isset($google_fonts_map[$saved_font])) {
        $font_label     = gwpro_get_font_label($saved_font);
        $local_css_path = $font_label ? gwpro_get_fonts_dir() . gwpro_font_slug($font_label) . '/font-face.css' : '';

        if ($local_css_path && file_exists($local_css_path)) {
            wp_register_style(
                'gwpro-google-font',
                gwpro_get_fonts_url() . gwpro_font_slug($font_label) . '/font-face.css',
                array(),
                filemtime($local_css_path)
            );
        } else {
            $font_family_param = $google_fonts_map[$saved_font];
            $font_url = "https://fonts.googleapis.com/css2?family={$font_family_param}&display=swap";
            wp_register_style('gwpro-google-font', $font_url, array(), null);
        }
        $dependencies[] = 'gwpro-google-font';
    }

    // 4. Register the main stylesheet, making it dependent on the Google Font.
    wp_register_style('gwpro-main-styles', GWPRO_PLUGIN_URL . 'css/main-styles.css', $dependencies, file_exists(GWPRO_PLUGIN_PATH . 'css/main-styles.css') ? filemtime(GWPRO_PLUGIN_PATH . 'css/main-styles.css') : false);

    // 4b. Alert dialog + per-theme widget stylesheets. These used to be
    // injected as <link> tags by the widget scripts after the page loaded,
    // which flashed an unstyled widget first. They are now enqueued by PHP
    // (see gwpro_enqueue_theme_styles()) and each depends on the main sheet so
    // the cascade order is unchanged.
    $gwpro_styles = array(
        'gwpro-alert-styles'         => 'css/alert-icon-styles.css',
        'gwpro-header-dark-theme'    => 'css/gwpro-dark-theme.css',
        'gwpro-header-light-theme'   => 'css/gwpro-light-theme.css',
        'gwpro-sidebar-dark-theme'   => 'css/sidebar-dark-mode.css',
        'gwpro-sidebar-light-theme'  => 'css/sidebar-light-mode.css',
    );
    foreach ($gwpro_styles as $handle => $rel_path) {
        wp_register_style($handle, GWPRO_PLUGIN_URL . $rel_path, array('gwpro-main-styles'), filemtime(GWPRO_PLUGIN_PATH . $rel_path));
    }

    // 4c. Translatable interface strings and the site locale for the widget
    // scripts. Attached to the shared adapter, which both widgets depend on.
    wp_localize_script('gwpro-weatherapi-adapter-js', 'gwproI18n', gwpro_get_js_i18n());

    // 5. Sidebar widgets render inside wp_head-adjacent output on many themes,
    // so if one is active we enqueue now rather than waiting for render.
    $is_widget_active = is_active_widget(false, false, 'gwpro_header_weather_widget', true)
        || is_active_widget(false, false, 'gwpro_sidebar_weather_widget', true);

    if ($is_widget_active) {
        gwpro_enqueue_widget_styles();
    }

    // Classic widgets print after wp_head, so their theme stylesheet would
    // otherwise land in the footer. Enqueue it now when we can tell in advance.
    if (is_active_widget(false, false, 'gwpro_header_weather_widget', true)) {
        gwpro_enqueue_theme_styles('header', get_option('gwpro_theme_mode_select', 'dark-mode'));
    }
    if (is_active_widget(false, false, 'gwpro_sidebar_weather_widget', true)) {
        gwpro_enqueue_theme_styles('sidebar', get_option('gwpro_theme_mode_select_sidebar', 'dark-mode'));
    }

    // Same for a block or shortcode in the current post's content (classic
    // themes render post content after wp_head as well).
    $post = is_singular() ? get_post() : null;
    if ($post && ! empty($post->post_content)) {
        $content = $post->post_content;
        $header_default  = get_option('gwpro_theme_mode_select', 'dark-mode');
        $sidebar_default = get_option('gwpro_theme_mode_select_sidebar', 'dark-mode');

        // A block can override the theme mode, so read its own attribute.
        $parsed             = has_blocks($content) ? parse_blocks($content) : array();
        $header_block_mode  = gwpro_find_block_theme_mode($parsed, 'gwpro/header-widget');
        $sidebar_block_mode = gwpro_find_block_theme_mode($parsed, 'gwpro/sidebar-widget');

        if (null !== $header_block_mode || has_shortcode($content, 'gwpro_header_weather')) {
            gwpro_enqueue_widget_styles();
            gwpro_enqueue_theme_styles('header', $header_block_mode ? $header_block_mode : $header_default);
        }
        if (null !== $sidebar_block_mode || has_shortcode($content, 'gwpro_sidebar_weather') || has_shortcode($content, 'gwpro_global_weather_pro')) {
            gwpro_enqueue_widget_styles();
            gwpro_enqueue_theme_styles('sidebar', $sidebar_block_mode ? $sidebar_block_mode : $sidebar_default);
        }
    }
}

/**
 * Finds a Global Weather Pro block in parsed content (including nested
 * blocks) and returns its themeMode override.
 *
 * @param array  $blocks     Output of parse_blocks().
 * @param string $block_name Block name to look for.
 * @return string|null Null when the block is absent, '' when present without an override.
 */
function gwpro_find_block_theme_mode($blocks, $block_name) {
    foreach ((array) $blocks as $block) {
        if (isset($block['blockName']) && $block_name === $block['blockName']) {
            return isset($block['attrs']['themeMode']) ? (string) $block['attrs']['themeMode'] : '';
        }
        if (! empty($block['innerBlocks'])) {
            $found = gwpro_find_block_theme_mode($block['innerBlocks'], $block_name);
            if (null !== $found) {
                return $found;
            }
        }
    }
    return null;
}

/**
 * Enqueues the alert stylesheet and the light or dark stylesheet for one widget.
 *
 * Mirrors the choice the widget scripts used to make: "light-mode" selects the
 * light sheet, anything else falls back to dark.
 *
 * @param string $widget     'header' or 'sidebar'.
 * @param string $theme_mode Theme mode setting or block override.
 */
function gwpro_enqueue_theme_styles($widget, $theme_mode) {
    $variant = ('light-mode' === $theme_mode) ? 'light' : 'dark';
    $handle  = 'gwpro-' . ('sidebar' === $widget ? 'sidebar' : 'header') . '-' . $variant . '-theme';

    if (wp_style_is($handle, 'registered')) {
        wp_enqueue_style('gwpro-alert-styles');
        wp_enqueue_style($handle);
    }
}

/**
 * Site locale as a BCP 47 tag for Intl in the browser (en_US -> en-US).
 *
 * @return string
 */
function gwpro_get_js_locale() {
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    // Drop any variant suffix such as de_DE_formal, which Intl does not accept.
    $parts = explode('_', $locale);
    $tag   = $parts[0] . (isset($parts[1]) ? '-' . $parts[1] : '');
    return preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,4})?$/', $tag) ? $tag : 'en-US';
}

/**
 * Interface strings for the widget scripts, translatable through the
 * plugin's text domain on translate.wordpress.org.
 *
 * @return array
 */
function gwpro_get_js_i18n() {
    return array(
        'locale'      => gwpro_get_js_locale(),
        // Bundled condition icons for the forecast strips (see
        // gwproBundledIconUrl() in js/weatherApiAdapter.js).
        'iconBaseUrl' => GWPRO_PLUGIN_URL . 'images/icons/weather-icons/production/svg/',
        'strings'     => array(
            // Current conditions.
            'updated'            => __( 'Updated', 'global-weather-pro' ),
            'currentTemperature' => __( 'Current temperature', 'global-weather-pro' ),
            'unitGroup'          => __( 'Temperature unit', 'global-weather-pro' ),
            'fahrenheit'         => __( 'Fahrenheit', 'global-weather-pro' ),
            'celsius'            => __( 'Celsius', 'global-weather-pro' ),
            'rainChance'         => __( 'Rain Chance', 'global-weather-pro' ),
            'gusts'              => __( 'Gusts Now', 'global-weather-pro' ),
            'gustsTab'           => _x( 'Gusts', 'hourly forecast tab label', 'global-weather-pro' ),
            'uvNow'              => __( 'UV Now', 'global-weather-pro' ),
            'sunrise'            => __( 'Sunrise', 'global-weather-pro' ),
            'sunset'             => __( 'Sunset', 'global-weather-pro' ),
            'low'                => __( 'Low', 'global-weather-pro' ),
            'high'               => __( 'High', 'global-weather-pro' ),
            'precipitation'      => __( 'Precipitation', 'global-weather-pro' ),
            'visibility'         => __( 'Visibility', 'global-weather-pro' ),
            'humidity'           => __( 'Humidity', 'global-weather-pro' ),
            'cloudCover'         => __( 'Cloud Cover', 'global-weather-pro' ),
            'temperature'        => __( 'Temperature', 'global-weather-pro' ),
            'wind'               => __( 'Wind', 'global-weather-pro' ),
            'uvIndex'            => __( 'UV Index', 'global-weather-pro' ),
            'aqi'                => _x( 'AQI', 'air quality index, short tab label', 'global-weather-pro' ),
            'pauseAnimation'     => __( 'Pause weather animation', 'global-weather-pro' ),

            // UV risk levels.
            'uvLow'              => __( 'low', 'global-weather-pro' ),
            'uvModerate'         => __( 'moderate', 'global-weather-pro' ),
            'uvHigh'             => __( 'high', 'global-weather-pro' ),
            'uvVeryHigh'         => __( 'very high', 'global-weather-pro' ),
            'uvExtreme'          => __( 'extreme', 'global-weather-pro' ),

            // Forecast strips.
            'sevenDay'           => _x( '7 Day', 'forecast toggle button', 'global-weather-pro' ),
            'hourly'             => _x( 'Hourly', 'forecast toggle button', 'global-weather-pro' ),
            'showSevenDay'       => __( 'Show 7-day forecast', 'global-weather-pro' ),
            'showHourly'         => __( 'Show hourly forecast', 'global-weather-pro' ),
            'sevenDayRegion'     => __( '7-day forecast', 'global-weather-pro' ),
            'hourlyRegion'       => __( 'Hourly forecast', 'global-weather-pro' ),
            'sevenDayTabs'       => __( '7-day forecast data categories', 'global-weather-pro' ),
            'hourlyTabs'         => __( 'Hourly forecast data categories', 'global-weather-pro' ),
            'showForecast'       => __( 'Show forecast', 'global-weather-pro' ),
            'hideForecast'       => __( 'Hide forecast', 'global-weather-pro' ),

            // Alerts.
            /* translators: used when exactly one weather alert is active. */
            'alertsOne'          => __( '1 active weather alert. View details', 'global-weather-pro' ),
            /* translators: %d: number of active weather alerts (2 or more). */
            'alertsMany'         => __( '%d active weather alerts. View details', 'global-weather-pro' ),
            /* translators: %s: location name. */
            'alertsTitle'        => __( 'Weather alerts for %s', 'global-weather-pro' ),
            'closeAlerts'        => __( 'Close weather alerts', 'global-weather-pro' ),

            // Air quality badge.
            'aqiGood'            => __( 'Good', 'global-weather-pro' ),
            'aqiModerate'        => __( 'Moderate', 'global-weather-pro' ),
            'aqiSensitive'       => __( 'Sensitive', 'global-weather-pro' ),
            'aqiUnhealthy'       => __( 'Unhealthy', 'global-weather-pro' ),
            'aqiVeryUnhealthy'   => _x( 'V. Unhealthy', 'short AQI badge label for Very Unhealthy', 'global-weather-pro' ),
            'aqiHazardous'       => __( 'Hazardous', 'global-weather-pro' ),
            'aqiRiskGood'        => __( 'Minimal or no risk', 'global-weather-pro' ),
            'aqiRiskModerate'    => __( 'Acceptable for most people', 'global-weather-pro' ),
            'aqiRiskSensitive'   => __( 'Unhealthy for Sensitive Groups – sensitive people should take precautions', 'global-weather-pro' ),
            'aqiRiskUnhealthy'   => __( 'Health effects become more likely for everyone', 'global-weather-pro' ),
            'aqiRiskVeryUnhealthy' => __( 'Very Unhealthy – health alert', 'global-weather-pro' ),
            'aqiRiskHazardous'   => __( 'Emergency conditions', 'global-weather-pro' ),
            'aqiNoData'          => __( 'No AQI data', 'global-weather-pro' ),
            /* translators: 1: AQI tier number (1-6), 2: tier name. */
            'aqiLabel'           => __( 'Air quality index %1$d, %2$s', 'global-weather-pro' ),

            // Status messages.
            'setLocation'        => __( 'Set a location to see weather.', 'global-weather-pro' ),
            'loadError'          => __( 'Could not load weather data.', 'global-weather-pro' ),
        ),
    );
}

/**
 * Enqueues the widget stylesheet and the inline font rule.
 *
 * Called from the widget/shortcode/block output functions so that the CSS and
 * the Google Font request only happen on pages that actually show a widget.
 * Safe to call multiple times per request.
 */
function gwpro_enqueue_widget_styles() {
    static $done = false;
    if ($done) {
        return;
    }

    // If the styles were never registered (e.g. an admin-side render), there is
    // nothing to enqueue. Checked before marking done so a later call can still
    // enqueue once registration has happened.
    if (!wp_style_is('gwpro-main-styles', 'registered')) {
        return;
    }
    $done = true;

    wp_enqueue_style('gwpro-main-styles');

    $saved_font = gwpro_sanitize_font_family( get_option('gwpro_font_family_settings', "'Roboto', sans-serif") );

    wp_add_inline_style(
        'gwpro-main-styles',
        gwpro_get_font_inline_css($saved_font, gwpro_get_font_size('header'), gwpro_get_font_size('sidebar'))
    );
}

/**
 * Builds the inline rule that applies the chosen font to every element of
 * both widgets.
 *
 * The font must be set on each descendant, not only on the widget root.
 * Inherited values carry no specificity and !important does not travel down
 * with them, so a root-only rule loses to ANY theme rule that names a
 * descendant directly (`h3 { font-family: … }` from a theme's heading-font
 * setting, `button, input { … }` from its body-font setting, a page
 * builder's `.kit h3`, and so on). Whether the plugin font "worked" then
 * depended on each site's theme settings rather than on the plugin.
 *
 * Each scope is an ID so the rule outranks theme selectors by specificity as
 * well as by !important. The alert dialogs are listed separately because the
 * header script moves its dialog to <body>, outside the widget container,
 * where it would otherwise inherit the theme's body font.
 *
 * The base font size works differently: every size in the widget
 * stylesheets is relative to the --gwpro-font-size custom property, which
 * is set here once per widget (and its alert dialog). Custom properties
 * inherit and nothing else on a site sets this one, so no per-element rule
 * is needed. Nothing is printed for a widget left at the default size, so
 * those widgets render exactly as before.
 *
 * @param string $font         Sanitized font-family value from the whitelist.
 * @param int    $header_size  Header widget base font size in pixels.
 * @param int    $sidebar_size Sidebar widget base font size in pixels.
 * @return string CSS.
 */
function gwpro_get_font_inline_css($font, $header_size = 16, $sidebar_size = 16) {
    $scopes = array(
        '#weather-widget-container-header',
        '#weather-widget-container-sidebar',
        '#gwpro-alert-dialog-header',
        '#gwpro-alert-dialog-sidebar',
    );

    $selectors = array();
    foreach ($scopes as $scope) {
        $selectors[] = $scope;
        $selectors[] = $scope . ' *';
    }

    $css = implode(",\n", $selectors) . " {\n    font-family: {$font} !important;\n}\n";

    $default = gwpro_get_font_size_range()['default'];
    $sizes   = array(
        'header'  => gwpro_sanitize_font_size($header_size),
        'sidebar' => gwpro_sanitize_font_size($sidebar_size),
    );
    foreach ($sizes as $widget => $size) {
        if ($size !== $default) {
            $css .= "#weather-widget-container-{$widget},\n#gwpro-alert-dialog-{$widget} {\n    --gwpro-font-size: {$size}px;\n}\n";
        }
    }

    return $css;
}

add_action('wp_enqueue_scripts', 'gwpro_register_assets', 5);

// Include required files
require_once GWPRO_PLUGIN_PATH . 'includes/gwpro-weather-api.php';
require_once GWPRO_PLUGIN_PATH . 'includes/gwpro-summary.php';
require_once GWPRO_PLUGIN_PATH . 'includes/gwpro-block.php';
require_once GWPRO_PLUGIN_PATH . 'includes/gwpro-fonts.php';

// Enqueue admin scripts and styles
function gwpro_enqueue_admin_scripts($hook) {
    if ($hook != 'settings_page_global-weather-pro') {
        return;
    }

    wp_enqueue_script('gwpro-admin-settings-js', GWPRO_PLUGIN_URL . 'js/adminSettings.js', array(), filemtime(GWPRO_PLUGIN_PATH . 'js/adminSettings.js'), true );
    wp_enqueue_style('gwpro-admin-styles-css', GWPRO_PLUGIN_URL . 'css/admin-styles.css', array(), filemtime(GWPRO_PLUGIN_PATH . 'css/admin-styles.css') );
    
    wp_enqueue_script('gwpro-header-widget-js');
    wp_enqueue_script('gwpro-hourly-forecast-js');
    wp_enqueue_script('gwpro-seven-day-forecast-js');
    
    $settings_data = array(
        'pluginUrl'  => GWPRO_PLUGIN_URL,
        'location'   => get_option('gwpro_location', ''),
        'themeMode'  => get_option('gwpro_theme_mode_select', 'dark-mode'),
        'themeModeSidebar' => get_option('gwpro_theme_mode_select_sidebar', 'dark-mode'),
        'fontFamily' => get_option('gwpro_font_family_settings', "'Roboto', sans-serif"),
        'animations' => gwpro_get_condition_assets()['animations'],
        'stills'     => gwpro_get_condition_assets()['stills'],
    );
    
    handle_get_weather_data_and_localize('gwpro-header-widget-js', $settings_data);
    wp_localize_script('gwpro-admin-settings-js', 'gwpro', array('settings' => $settings_data));
}
add_action('admin_enqueue_scripts', 'gwpro_enqueue_admin_scripts');


// --- REFACTORED WIDGET AND SHORTCODE LOGIC ---

/**
 * Renders the HEADER widget markup directly to output.
 *
 * Prints a labelled container holding a plain-text summary of the forecast,
 * which the widget script replaces with the full widget. All runtime data is
 * passed to the front end through wp_localize_script().
 *
 * @param array $overrides Optional per-instance overrides (e.g. location, themeMode)
 *                         supplied by the Gutenberg block. Empty values are ignored
 *                         so the global settings remain the default.
 */
/**
 * Which condition artwork files exist on disk, by condition name
 * (e.g. "clear-sky-day").
 *
 * The header widget looks in three folders under images/condition-images/,
 * in this order:
 *   1. ai-animations/<name>.mp4     looping video
 *   2. static-posters/<name>.webp   still image (also the video's poster)
 *   3. webp-animations/<name>.webp  legacy animated WebP
 * The first two are listed here so the browser never requests a file that is
 * not there; webp-animations is the last resort and is not listed. Read once
 * per request.
 *
 * @return array{animations: string[], stills: string[]}
 */
function gwpro_get_condition_assets() {
    static $assets = null;
    if ( null !== $assets ) {
        return $assets;
    }

    $list = static function ( $pattern, $extension ) {
        $names = array();
        $files = glob( GWPRO_PLUGIN_PATH . 'images/condition-images/' . $pattern );
        if ( $files ) {
            foreach ( $files as $file ) {
                $names[] = basename( $file, $extension );
            }
            sort( $names );
        }
        return $names;
    };

    $assets = array(
        'animations' => $list( 'ai-animations/*.mp4', '.mp4' ),
        'stills'     => $list( 'static-posters/*.webp', '.webp' ),
    );
    return $assets;
}

function gwpro_render_header_widget( $overrides = array() ) {

    // Make sure the handles exist before enqueueing/localizing (see gwpro_register_assets()).
    gwpro_register_assets();

    gwpro_enqueue_widget_styles();

    wp_enqueue_script('gwpro-header-widget-js');
    wp_enqueue_script('gwpro-hourly-forecast-js');
    wp_enqueue_script('gwpro-seven-day-forecast-js');

    $settings_data = array(
        'pluginUrl'  => GWPRO_PLUGIN_URL,
        'location'   => get_option('gwpro_location', ''),
        'themeMode'  => get_option('gwpro_theme_mode_select', 'dark-mode'),
        'fontFamily' => get_option('gwpro_font_family_settings', "'Roboto', sans-serif"),
        'animations' => gwpro_get_condition_assets()['animations'],
        'stills'     => gwpro_get_condition_assets()['stills'],
    );

    // Apply non-empty per-instance overrides from the block.
    if ( ! empty( $overrides['location'] ) ) {
        $settings_data['location'] = $overrides['location'];
    }
    if ( ! empty( $overrides['themeMode'] ) ) {
        $settings_data['themeMode'] = $overrides['themeMode'];
    }

    gwpro_enqueue_theme_styles('header', $settings_data['themeMode']);

    $localized = handle_get_weather_data_and_localize('gwpro-header-widget-js', $settings_data);

    // Printed after the data is loaded so the section can carry a plain-text
    // summary of it for crawlers and no-JS visitors (includes/gwpro-summary.php).
    // The widget script replaces the section's contents when it runs.
    gwpro_print_widget_section( 'header', __( 'Weather forecast', 'global-weather-pro' ), $localized );
}

/**
 * Returns the HEADER widget output as a string.
 *
 * Used by the shortcode and the Gutenberg block render callback, both of which
 * must return markup rather than echo it. Widgets should call
 * gwpro_render_header_widget() directly instead.
 *
 * @param array $overrides Optional per-instance overrides.
 * @return string
 */
function gwpro_get_header_widget_output( $overrides = array() ) {
    ob_start();
    gwpro_render_header_widget( $overrides );
    return ob_get_clean();
}

/**
 * Renders the SIDEBAR widget markup directly to output.
 *
 * Prints a labelled container holding a plain-text summary of the forecast,
 * which the widget script replaces with the full widget. All runtime data is
 * passed to the front end through wp_localize_script().
 *
 * @param array $overrides Optional per-instance overrides (e.g. location, themeMode)
 *                         supplied by the Gutenberg block. Empty values are ignored
 *                         so the global settings remain the default.
 */
function gwpro_render_sidebar_widget( $overrides = array() ) {

    // Make sure the handles exist before enqueueing/localizing (see gwpro_register_assets()).
    gwpro_register_assets();

    gwpro_enqueue_widget_styles();

    wp_enqueue_script('gwpro-sidebar-widget-js');

    $settings_data = array(
        'pluginUrl'  => GWPRO_PLUGIN_URL,
        'location'   => get_option('gwpro_location', ''),
        'themeMode'  => get_option('gwpro_theme_mode_select', 'dark-mode'),
        'themeModeSidebar' => get_option('gwpro_theme_mode_select_sidebar', 'dark-mode'),
        'fontFamily' => get_option('gwpro_font_family_settings', "'Roboto', sans-serif"),
    );

    // Apply non-empty per-instance overrides from the block.
    if ( ! empty( $overrides['location'] ) ) {
        $settings_data['location'] = $overrides['location'];
    }
    if ( ! empty( $overrides['themeMode'] ) ) {
        // Sidebar JS reads the sidebar-specific theme key; set both for safety.
        $settings_data['themeMode']        = $overrides['themeMode'];
        $settings_data['themeModeSidebar'] = $overrides['themeMode'];
    }

    gwpro_enqueue_theme_styles('sidebar', $settings_data['themeModeSidebar']);

    $localized = handle_get_weather_data_and_localize('gwpro-sidebar-widget-js', $settings_data);

    // See gwpro_render_header_widget().
    gwpro_print_widget_section( 'sidebar', __( 'Current weather', 'global-weather-pro' ), $localized );
}

/**
 * Returns the SIDEBAR widget output as a string.
 *
 * Used by the shortcode and the Gutenberg block render callback, both of which
 * must return markup rather than echo it. Widgets should call
 * gwpro_render_sidebar_widget() directly instead.
 *
 * @param array $overrides Optional per-instance overrides.
 * @return string
 */
function gwpro_get_sidebar_widget_output( $overrides = array() ) {
    ob_start();
    gwpro_render_sidebar_widget( $overrides );
    return ob_get_clean();
}


// Define the Header Widget class
class GWPro_Header_Weather_Widget extends WP_Widget {
   public function __construct() {
       parent::__construct(
           'gwpro_header_weather_widget', // Unique ID
           esc_html__('Global Weather Pro Header', 'global-weather-pro'),
           array( 'description' => esc_html__('Displays the main header weather widget.', 'global-weather-pro') )
       );
   }

   public function widget( $args, $instance ) {
       echo wp_kses_post($args['before_widget']);
       gwpro_render_header_widget();
       echo wp_kses_post($args['after_widget']);
   }
}

// Define the Sidebar Widget class
class GWPro_Sidebar_Weather_Widget extends WP_Widget {
   public function __construct() {
       parent::__construct(
           'gwpro_sidebar_weather_widget', // Unique ID
           esc_html__('Global Weather Pro Sidebar', 'global-weather-pro'),
           array( 'description' => esc_html__('Displays the sidebar weather widget.', 'global-weather-pro') )
       );
   }

   public function widget( $args, $instance ) {
       echo wp_kses_post($args['before_widget']);
       gwpro_render_sidebar_widget();
       echo wp_kses_post($args['after_widget']);
   }
}


// Register both widgets
function gwpro_register_widgets() {
   register_widget( 'GWPro_Header_Weather_Widget' );
   register_widget( 'GWPro_Sidebar_Weather_Widget' );
}
add_action( 'widgets_init', 'gwpro_register_widgets' );

// --- NEW: Separate Shortcodes for Each Widget ---

/**
 * NEW: Shortcode function specifically for the HEADER widget.
 */
function gwpro_header_shortcode() {
    return gwpro_get_header_widget_output();
}
add_shortcode('gwpro_header_weather', 'gwpro_header_shortcode');

/**
 * NEW: Shortcode function specifically for the SIDEBAR widget.
 */
function gwpro_sidebar_shortcode() {
    return gwpro_get_sidebar_widget_output();
}
add_shortcode('gwpro_sidebar_weather', 'gwpro_sidebar_shortcode');

// ALIAS: Keep the old shortcode for backward compatibility, pointing to the sidebar widget.
add_shortcode('gwpro_global_weather_pro', 'gwpro_sidebar_shortcode');


// --- Admin Settings Page (Updated for Two Shortcodes) ---

function gwpro_add_settings_link($links) {
    $settings_link = '<a href="options-general.php?page=global-weather-pro">' . esc_html__('Settings', 'global-weather-pro') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'gwpro_add_settings_link');

function gwpro_register_settings_page() {
    add_options_page(
        esc_html__('Global Weather Pro Settings', 'global-weather-pro'),
        esc_html__('Global Weather Pro', 'global-weather-pro'),
        'manage_options',
        'global-weather-pro',
        'gwpro_settings_page_html'
    );
}
add_action('admin_menu', 'gwpro_register_settings_page');

function gwpro_settings_page_html() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="gwpro-settings-page">
      <!-- Header Banner -->
      <div class="gwpro-header-banner">
        <div class="gwpro-header-glow"></div>
        <h1 aria-level="1">
          <span class="gwpro-logo-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z" fill="currentColor"/>
            </svg>
          </span>
          <?php echo esc_html(get_admin_page_title()); ?>
        </h1>
        <span class="gwpro-version-badge">v<?php echo esc_html(GWPRO_VERSION); ?></span>
      </div>

      <div class="gwpro-settings-body">
        <!-- Main Settings Column -->
        <div class="gwpro-main-col">
          <form method="post" action="options.php">
              <?php
              settings_fields('gwpro_settings_group');
              do_settings_sections('gwpro_settings_group');
              ?>

              <!-- Location Card -->
              <div class="gwpro-card" role="region" aria-label="<?php esc_attr_e( 'Location Input', 'global-weather-pro' ); ?>">
                <div class="gwpro-card-header">
                  <span class="gwpro-card-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" fill="currentColor"/></svg>
                  </span>
                  <h2><?php esc_html_e( 'Location', 'global-weather-pro' ); ?></h2>
                </div>
                <p class="gwpro-card-desc"><?php esc_html_e( 'Provide the GPS location (city, state, country) for weather data.', 'global-weather-pro' ); ?></p>
                <input type="text" name="gwpro_location" id="gwpro-location" value="<?php echo esc_attr(get_option('gwpro_location', '')); ?>" placeholder="<?php esc_attr_e( 'e.g., Champ de Mars, 5 Avenue Anatole France, 75007 Paris, France', 'global-weather-pro' ); ?>" aria-required="false">
              </div>

              <?php
                  $gwpro_key_from_constant = defined('GWPRO_WEATHERAPI_KEY') && '' !== trim((string) GWPRO_WEATHERAPI_KEY);
                  $gwpro_key_error         = get_option('gwpro_weatherapi_key_error');
              ?>

              <!-- Weather Data Source Card -->
              <div class="gwpro-card" role="region" aria-labelledby="gwpro-data-source-label">
                <div class="gwpro-card-header">
                  <span class="gwpro-card-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v4h4v-4h2v-4H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" fill="currentColor"/></svg>
                  </span>
                  <h2 id="gwpro-data-source-label"><?php esc_html_e( 'Your Own WeatherAPI Key', 'global-weather-pro' ); ?> <span class="gwpro-optional"><?php esc_html_e( '(optional)', 'global-weather-pro' ); ?></span></h2>
                </div>
                <p class="gwpro-card-desc" id="gwpro-weatherapi-key-desc">
                  <?php
                  printf(
                      /* translators: %s: link to WeatherAPI.com sign-up page. */
                      esc_html__( 'Not required. Without a key, the widgets get their weather from the Global Weather Pro service, free of charge. With your own key from %s, this site requests forecasts and alerts from WeatherAPI directly. The key stays on your server and is never sent to visitors\' browsers. Free WeatherAPI plans include a 3-day forecast, so the 7-day strip will show 3 days.', 'global-weather-pro' ),
                      '<a href="https://www.weatherapi.com/signup.aspx" target="_blank" rel="noopener noreferrer">WeatherAPI.com<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'global-weather-pro' ) . '</span></a>'
                  );
                  ?>
                </p>

                <?php if (is_array($gwpro_key_error) && !empty($gwpro_key_error['message']) && gwpro_get_weatherapi_key() !== '') : ?>
                  <div class="notice notice-warning inline"><p>
                    <?php echo esc_html($gwpro_key_error['message']); ?>
                    <?php esc_html_e('Forecasts that were already cached keep displaying until they expire.', 'global-weather-pro'); ?>
                  </p></div>
                <?php endif; ?>

                <?php if ($gwpro_key_from_constant) : ?>
                  <p><strong><?php esc_html_e('A key is set with the GWPRO_WEATHERAPI_KEY constant in wp-config.php.', 'global-weather-pro'); ?></strong>
                  <?php esc_html_e('Remove the constant to manage the key here instead.', 'global-weather-pro'); ?></p>
                <?php else : ?>
                  <div class="gwpro-field-group">
                  <label for="gwpro-weatherapi-key"><?php esc_html_e( 'WeatherAPI Key', 'global-weather-pro' ); ?></label>
                  <input type="password" name="gwpro_weatherapi_key" id="gwpro-weatherapi-key" value="<?php echo esc_attr(get_option('gwpro_weatherapi_key', '')); ?>" autocomplete="off" spellcheck="false" aria-describedby="gwpro-weatherapi-key-desc gwpro-weatherapi-key-help">
                  <p class="description" id="gwpro-weatherapi-key-help">
                    <?php esc_html_e('The key is checked with WeatherAPI when you save. Clear the field and save to go back to the Global Weather Pro service. To keep the key out of the database, define GWPRO_WEATHERAPI_KEY in wp-config.php instead.', 'global-weather-pro'); ?>
                  </p>
                  </div>
                <?php endif; ?>
              </div>

              <?php 
                  $saved_theme_mode = get_option('gwpro_theme_mode_select', 'dark-mode'); 
                  $saved_theme_mode_sidebar = get_option('gwpro_theme_mode_select_sidebar', 'dark-mode');
                  $saved_font = get_option('gwpro_font_family_settings', "'Roboto', sans-serif");
                  $saved_font_size_header  = gwpro_get_font_size('header');
                  $saved_font_size_sidebar = gwpro_get_font_size('sidebar');
              ?>

              <!-- Appearance Card -->
              <div class="gwpro-card" role="group" aria-labelledby="theme-selection-label">
                <div class="gwpro-card-header">
                  <span class="gwpro-card-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9c.83 0 1.5-.67 1.5-1.5 0-.39-.15-.74-.39-1.01-.23-.26-.38-.61-.38-1 0-.83.67-1.5 1.5-1.5H16c2.76 0 5-2.24 5-5 0-4.42-4.03-8-9-8zm-5.5 9c-.83 0-1.5-.67-1.5-1.5S5.67 9 6.5 9 8 9.67 8 10.5 7.33 12 6.5 12zm3-4C8.67 8 8 7.33 8 6.5S8.67 5 9.5 5s1.5.67 1.5 1.5S10.33 8 9.5 8zm5 0c-.83 0-1.5-.67-1.5-1.5S13.67 5 14.5 5s1.5.67 1.5 1.5S15.33 8 14.5 8zm3 4c-.83 0-1.5-.67-1.5-1.5S16.67 9 17.5 9s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" fill="currentColor"/></svg>
                  </span>
                  <h2 id="theme-selection-label"><?php esc_html_e( 'Appearance', 'global-weather-pro' ); ?></h2>
                </div>
                <p class="gwpro-card-desc"><?php esc_html_e( 'Choose between Dark Mode and Light Mode themes for your weather widgets.', 'global-weather-pro' ); ?></p>
                <fieldset>
                  <legend class="sr-only"><?php esc_html_e( 'Widget Themes', 'global-weather-pro' ); ?></legend>
                  <div class="gwpro-theme-grid">
                    <div class="gwpro-field-group" role="group" aria-label="<?php esc_attr_e( 'Header Widget Theme', 'global-weather-pro' ); ?>">
                      <label for="gwpro-theme-mode-select" id="header-theme-label"><?php esc_html_e( 'Header Widget Theme', 'global-weather-pro' ); ?></label>
                      <select name="gwpro_theme_mode_select" id="gwpro-theme-mode-select" aria-labelledby="header-theme-label" aria-describedby="header-theme-desc">
                        <option value="dark-mode" <?php selected($saved_theme_mode, 'dark-mode'); ?>><?php esc_html_e( 'Dark Mode', 'global-weather-pro' ); ?></option>
                        <option value="light-mode" <?php selected($saved_theme_mode, 'light-mode'); ?>><?php esc_html_e( 'Light Mode', 'global-weather-pro' ); ?></option>
                      </select>
                      <span id="header-theme-desc" class="sr-only"><?php esc_html_e( 'Select the color theme for the header weather widget', 'global-weather-pro' ); ?></span>
                    </div>
                    <div class="gwpro-field-group" role="group" aria-label="<?php esc_attr_e( 'Sidebar Widget Theme', 'global-weather-pro' ); ?>">
                      <label for="gwpro-theme-mode-select-sidebar" id="sidebar-theme-label"><?php esc_html_e( 'Sidebar Widget Theme', 'global-weather-pro' ); ?></label>
                      <select name="gwpro_theme_mode_select_sidebar" id="gwpro-theme-mode-select-sidebar" aria-labelledby="sidebar-theme-label" aria-describedby="sidebar-theme-desc">
                        <option value="dark-mode" <?php selected($saved_theme_mode_sidebar, 'dark-mode'); ?>><?php esc_html_e( 'Dark Mode', 'global-weather-pro' ); ?></option>
                        <option value="light-mode" <?php selected($saved_theme_mode_sidebar, 'light-mode'); ?>><?php esc_html_e( 'Light Mode', 'global-weather-pro' ); ?></option>
                      </select>
                      <span id="sidebar-theme-desc" class="sr-only"><?php esc_html_e( 'Select the color theme for the sidebar weather widget', 'global-weather-pro' ); ?></span>
                    </div>
                  </div>
                </fieldset>
              </div>
              
              <!-- Typography Card -->
              <div class="gwpro-card" role="group" aria-labelledby="font-selection-label">
                <div class="gwpro-card-header">
                  <span class="gwpro-card-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9.93 13.5h4.14L12 7.98 9.93 13.5zM20 2H4c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-4.05 16.5l-1.14-3H9.17l-1.12 3H5.96l5.11-13h1.86l5.11 13h-2.09z" fill="currentColor"/></svg>
                  </span>
                  <h2 id="font-selection-label"><?php esc_html_e( 'Typography', 'global-weather-pro' ); ?></h2>
                </div>
                <fieldset>
                    <legend class="sr-only"><?php esc_html_e( 'Typography', 'global-weather-pro' ); ?></legend>
                    <div class="gwpro-field-group" role="group" aria-label="<?php esc_attr_e( 'Font Family', 'global-weather-pro' ); ?>">
                      <label for="gwpro-font-family-select"><?php esc_html_e( 'Font Family', 'global-weather-pro' ); ?></label>
                      <?php gwpro_render_font_field( $saved_font ); ?>
                    </div>
                </fieldset>
                <fieldset class="gwpro-font-size-fieldset">
                  <legend class="sr-only"><?php esc_html_e( 'Font Size', 'global-weather-pro' ); ?></legend>
                  <div class="gwpro-theme-grid">
                    <div class="gwpro-field-group">
                      <label for="gwpro-font-size-header"><?php esc_html_e( 'Header Widget Font Size', 'global-weather-pro' ); ?></label>
                      <?php gwpro_render_font_size_select( 'gwpro_font_size_header', 'gwpro-font-size-header', $saved_font_size_header, 'gwpro-font-size-desc' ); ?>
                    </div>
                    <div class="gwpro-field-group">
                      <label for="gwpro-font-size-sidebar"><?php esc_html_e( 'Sidebar Widget Font Size', 'global-weather-pro' ); ?></label>
                      <?php gwpro_render_font_size_select( 'gwpro_font_size_sidebar', 'gwpro-font-size-sidebar', $saved_font_size_sidebar, 'gwpro-font-size-desc' ); ?>
                    </div>
                  </div>
                  <p class="description" id="gwpro-font-size-desc">
                    <?php esc_html_e( 'The base text size for each widget. All of the widget\'s text, including its alert window, scales with it and keeps its proportions; images and icons keep their size. 16px is the size the widgets were designed at.', 'global-weather-pro' ); ?>
                  </p>
                </fieldset>
              </div>

              <?php submit_button( __( 'Save Changes', 'global-weather-pro' ), 'primary gwpro-save-btn', 'submit', true ); ?>

              <!-- Shortcode Card -->
              <div class="gwpro-card" role="region" aria-label="<?php esc_attr_e( 'Shortcode Information', 'global-weather-pro' ); ?>">
                <div class="gwpro-card-header">
                  <span class="gwpro-card-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9.4 16.6L4.8 12l4.6-4.6L8 6l-6 6 6 6 1.4-1.4zm5.2 0l4.6-4.6-4.6-4.6L16 6l6 6-6 6-1.4-1.4z" fill="currentColor"/></svg>
                  </span>
                  <h2><?php esc_html_e( 'Shortcodes', 'global-weather-pro' ); ?></h2>
                </div>
                <p class="gwpro-card-desc"><?php esc_html_e( 'Use these shortcodes to embed weather widgets anywhere on your site.', 'global-weather-pro' ); ?></p>
                
                <div class="gwpro-shortcode-row">
                  <label for="gwpro-shortcode-sidebar"><?php esc_html_e( 'Sidebar Widget', 'global-weather-pro' ); ?></label>
                  <div class="gwpro-shortcode-input-group">
                      <input type="text" id="gwpro-shortcode-sidebar" value="[gwpro_sidebar_weather]" readonly aria-readonly="true">
                      <button type="button" id="gwpro-copy-sidebar-btn" class="button gwpro-copy-btn"><?php esc_html_e( 'Copy', 'global-weather-pro' ); ?></button>
                  </div>
                </div>

                <div class="gwpro-shortcode-row">
                  <label for="gwpro-shortcode-header"><?php esc_html_e( 'Header Widget', 'global-weather-pro' ); ?></label>
                  <div class="gwpro-shortcode-input-group">
                      <input type="text" id="gwpro-shortcode-header" value="[gwpro_header_weather]" readonly aria-readonly="true">
                      <button type="button" id="gwpro-copy-header-btn" class="button gwpro-copy-btn"><?php esc_html_e( 'Copy', 'global-weather-pro' ); ?></button>
                  </div>
                </div>
              </div>
          </form>
        </div>

        <!-- Sidebar Column -->
        <?php
          $review_image_url = GWPRO_PLUGIN_URL . 'images/icons/review.jpeg';
          $support_image_url = GWPRO_PLUGIN_URL . 'images/icons/support.jpeg';
        ?>
        <aside class="gwpro-sidebar-col" role="complementary" aria-label="<?php esc_attr_e( 'Plugin Actions', 'global-weather-pro' ); ?>">
          <div class="gwpro-sidebar-card">
            <img class="gwpro-sidebar-img" src="<?php echo esc_url($review_image_url); ?>" alt="<?php esc_attr_e( 'Add Your Review', 'global-weather-pro' ); ?>">
            <h3><?php esc_html_e( 'Enjoying the plugin?', 'global-weather-pro' ); ?></h3>
            <p><?php esc_html_e( 'Your review helps us grow and improve.', 'global-weather-pro' ); ?></p>
            <a href="https://wordpress.org/support/plugin/global-weather-pro/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="gwpro-action-btn gwpro-review-btn">
              <span class="dashicons dashicons-star-filled" aria-hidden="true"></span> <?php esc_html_e( 'Leave a Review', 'global-weather-pro' ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'global-weather-pro' ); ?></span>
            </a>
          </div>
          <div class="gwpro-sidebar-card">
            <img class="gwpro-sidebar-img" src="<?php echo esc_url($support_image_url); ?>" alt="<?php esc_attr_e( 'Create Support Topic', 'global-weather-pro' ); ?>">
            <h3><?php esc_html_e( 'Need help?', 'global-weather-pro' ); ?></h3>
            <p><?php esc_html_e( 'Open a support topic and we will assist you.', 'global-weather-pro' ); ?></p>
            <a href="https://wordpress.org/support/plugin/global-weather-pro/" target="_blank" rel="noopener noreferrer" class="gwpro-action-btn gwpro-support-btn">
              <span class="dashicons dashicons-sos" aria-hidden="true"></span> <?php esc_html_e( 'Get Support', 'global-weather-pro' ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'global-weather-pro' ); ?></span>
            </a>
          </div>
        </aside>
      </div>
    </div>
    <?php
}

/**
 * Sanitizes a widget theme mode value.
 *
 * The theme mode selects offer exactly two choices, so anything else is
 * rejected and falls back to the plugin default.
 *
 * @param string $value Raw value submitted from the settings form.
 * @return string Either 'dark-mode' or 'light-mode'.
 */
function gwpro_sanitize_theme_mode( $value ) {
    $value = sanitize_text_field( $value );
    return in_array( $value, array( 'dark-mode', 'light-mode' ), true ) ? $value : 'dark-mode';
}

/**
 * Sanitizes the optional WeatherAPI key and checks it with WeatherAPI before
 * saving. A key WeatherAPI rejects is not saved; the previous value is kept
 * and the reason is shown on the settings screen.
 *
 * @param string $value Raw value submitted from the settings form.
 * @return string
 */
function gwpro_sanitize_weatherapi_key( $value ) {
    // WordPress runs this callback twice when the option is first created,
    // so each submitted value is only checked once per request.
    static $checked = array();

    $value = preg_replace( '/[^A-Za-z0-9]/', '', (string) $value );
    $old   = (string) get_option( 'gwpro_weatherapi_key', '' );

    if ( '' === $value || $value === $old ) {
        return $value;
    }

    if ( ! array_key_exists( $value, $checked ) ) {
        $checked[ $value ] = gwpro_validate_weatherapi_key( $value );

        if ( is_wp_error( $checked[ $value ] ) ) {
            add_settings_error(
                'gwpro_weatherapi_key',
                'gwpro_weatherapi_key_rejected',
                sprintf(
                    /* translators: %s: reason WeatherAPI gave for rejecting the key. */
                    __( 'The WeatherAPI key was not saved: %s', 'global-weather-pro' ),
                    $checked[ $value ]->get_error_message()
                ),
                'error'
            );
        }
    }

    return is_wp_error( $checked[ $value ] ) ? $old : $value;
}

function gwpro_register_settings() {
    register_setting('gwpro_settings_group', 'gwpro_location', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
    ]);
    register_setting('gwpro_settings_group', 'gwpro_weatherapi_key', [
        'type'              => 'string',
        'sanitize_callback' => 'gwpro_sanitize_weatherapi_key',
        'default'           => '',
        'show_in_rest'      => false,
    ]);
    register_setting('gwpro_settings_group', 'gwpro_theme_mode_select', [
        'type'              => 'string',
        'sanitize_callback' => 'gwpro_sanitize_theme_mode',
        'default'           => 'dark-mode',
    ]);
    register_setting('gwpro_settings_group', 'gwpro_theme_mode_select_sidebar', [
        'type'              => 'string',
        'sanitize_callback' => 'gwpro_sanitize_theme_mode',
        'default'           => 'dark-mode',
    ]);
    register_setting('gwpro_settings_group', 'gwpro_font_family_settings', [
        'type'              => 'string',
        'sanitize_callback' => 'gwpro_sanitize_font_family',
        'default'           => "'Roboto', sans-serif",
    ]); // <-- Font setting is registered, whitelisted against includes/gwpro-fonts.php
    register_setting('gwpro_settings_group', 'gwpro_font_size_header', [
        'type'              => 'integer',
        'sanitize_callback' => 'gwpro_sanitize_font_size',
        'default'           => gwpro_get_font_size_range()['default'],
    ]);
    register_setting('gwpro_settings_group', 'gwpro_font_size_sidebar', [
        'type'              => 'integer',
        'sanitize_callback' => 'gwpro_sanitize_font_size',
        'default'           => gwpro_get_font_size_range()['default'],
    ]);
}
add_action('admin_init', 'gwpro_register_settings');

// Runs only once on plugin activation to store the activation date.
function gwpro_plugin_activation_for_review() {
    // Always reset the activation date on fresh activation to handle reinstalls properly.
    // This ensures users who delete and reinstall the plugin get the full 7-day grace period.
    update_option( 'gwpro_activation_date', time() );
    
    // Clear any previous review notice states so reinstalled users start fresh.
    delete_option( 'gwpro_review_notice_dismissed' );
    delete_option( 'gwpro_review_notice_delayed_until' );

    // A reinstall should show the getting started notice again.
    delete_option( 'gwpro_onboarding_dismissed' );
    delete_option( 'gwpro_setup_notice_dismissed' ); // Pre-2.11 name of the same choice.
}
register_activation_hook( __FILE__, 'gwpro_plugin_activation_for_review' );

/**
 * Removes every scheduled event the plugin owns.
 *
 * Used on deactivation and uninstall, so WP-Cron never keeps firing a hook
 * that nothing handles any more.
 */
function gwpro_clear_scheduled_events() {
    wp_clear_scheduled_hook( 'gwpro_warm_cache_event' );
    // One-off refresh events carry (slug, location) arguments, so they are
    // cleared individually.
    if ( function_exists( '_get_cron_array' ) ) {
        foreach ( (array) _get_cron_array() as $timestamp => $hooks ) {
            if ( isset( $hooks['gwpro_refresh_endpoint'] ) ) {
                foreach ( $hooks['gwpro_refresh_endpoint'] as $event ) {
                    wp_unschedule_event( $timestamp, 'gwpro_refresh_endpoint', $event['args'] );
                }
            }
        }
    }
}
register_deactivation_hook( __FILE__, 'gwpro_clear_scheduled_events' );

/**
 * Deletes the plugin's cached forecasts, failure markers and locks.
 *
 * Transients are keyed by a hash of the location, so they are removed by
 * prefix rather than by name. With a persistent object cache the entries
 * expire on their own (their hard TTL is at most a few days).
 */
function gwpro_delete_cached_data() {
    global $wpdb;
    $wpdb->query(
        "DELETE FROM {$wpdb->options}
         WHERE option_name LIKE '\\_transient\\_gwpro\\_%'
            OR option_name LIKE '\\_transient\\_timeout\\_gwpro\\_%'"
    );
    if ( function_exists( 'wp_cache_flush_group' ) ) {
        wp_cache_flush_group( 'transient' );
    }
}

/**
 * Cleans up all plugin options when the plugin is deleted.
 * This ensures a fresh start if the user reinstalls the plugin.
 */
function gwpro_plugin_uninstall() {
    delete_option( 'gwpro_activation_date' );
    delete_option( 'gwpro_review_notice_dismissed' );
    delete_option( 'gwpro_review_notice_delayed_until' );
    delete_option( 'gwpro_setup_notice_dismissed' );
    delete_option( 'gwpro_onboarding_dismissed' );
    delete_option( 'gwpro_location' );
    delete_option( 'gwpro_geocode_store' );
    delete_option( 'gwpro_weatherapi_key' );
    delete_option( 'gwpro_weatherapi_key_error' );
    delete_option( 'gwpro_theme_mode_select' );
    delete_option( 'gwpro_theme_mode_select_sidebar' );
    delete_option( 'gwpro_font_family_settings' );
    delete_option( 'gwpro_font_size_header' );
    delete_option( 'gwpro_font_size_sidebar' );
    delete_option( 'gwpro_fonts_last_downloaded' );
    delete_option( 'gwpro_fonts_download_failures' );
    delete_option( 'gwpro_fonts_migrated' );

    gwpro_delete_self_hosted_fonts();
    gwpro_delete_cached_data();
    gwpro_clear_scheduled_events();
}

/**
 * Removes the self-hosted font files from the uploads directory on uninstall.
 *
 * Self-hosted fonts can run to several megabytes, and leaving them behind after
 * the plugin is deleted would orphan them permanently. Guarded so it can only
 * ever remove this plugin's own folder inside the uploads directory.
 */
function gwpro_delete_self_hosted_fonts() {
    $uploads = wp_upload_dir();

    if ( empty( $uploads['basedir'] ) ) {
        return;
    }

    $basedir = trailingslashit( $uploads['basedir'] );
    $target  = $basedir . 'global-weather-pro/';

    // Refuse to touch anything that is not the expected path inside uploads.
    if ( 0 !== strpos( $target, $basedir ) || $target === $basedir || ! is_dir( $target ) ) {
        return;
    }

    if ( ! function_exists( 'WP_Filesystem' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    WP_Filesystem();
    global $wp_filesystem;

    if ( $wp_filesystem ) {
        $wp_filesystem->delete( $target, true );
    }
}
register_uninstall_hook( __FILE__, 'gwpro_plugin_uninstall' );

/**
 * Fallback: If the plugin was already active before the review system was added,
 * the activation hook never fires and gwpro_activation_date is never set.
 * This ensures the date gets set on the next admin page load for existing installs.
 */
function gwpro_maybe_set_activation_date() {
    if ( ! get_option( 'gwpro_activation_date' ) ) {
        add_option( 'gwpro_activation_date', time() );
    }
}
add_action( 'admin_init', 'gwpro_maybe_set_activation_date' );

/**
 * Handles the "Maybe Later" (delay) action for the review notice.
 * This will hide the notice for 7 days.
 */
function gwpro_delay_review_notice_handler() {
    if ( isset( $_GET['gwpro_delay_notice'] ) && wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'gwpro_delay_notice_nonce' ) ) {
        // Delay the notice for 7 days from now.
        $delay_until = time() + ( 7 * DAY_IN_SECONDS ); 
        // $delay_until = time() + 10; // TEMP: 1 minute for testing purposes. Change to 7 days in production.
        update_option( 'gwpro_review_notice_delayed_until', $delay_until );
        
        // Redirect back to remove the query string and prevent duplicate processing.
        wp_safe_redirect( remove_query_arg( array( 'gwpro_delay_notice', '_wpnonce' ) ) );
        exit;
    }
}
add_action( 'admin_init', 'gwpro_delay_review_notice_handler' );


/**
 * Handles the permanent dismissal of the review notice.
 */
function gwpro_dismiss_review_notice_handler() {
    if ( isset( $_GET['gwpro_dismiss_notice'] ) && wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'gwpro_dismiss_notice_nonce' ) ) {
        update_option( 'gwpro_review_notice_dismissed', true );
        
        // Redirect back to remove the query string and prevent duplicate processing.
        wp_safe_redirect( remove_query_arg( array( 'gwpro_dismiss_notice', '_wpnonce' ) ) );
        exit;
    }
}
add_action( 'admin_init', 'gwpro_dismiss_review_notice_handler' );

// ============================================================================
// Shared helpers for the admin notice cards
// ============================================================================

/**
 * Condition artwork base name for a WeatherAPI condition code.
 *
 * Mirrors GWPRO_HEADER_ICON_MAP in js/headerWidget.js so the admin notices
 * show the same artwork the header widget would. Keep the two in sync.
 *
 * @param int $code WeatherAPI condition code.
 * @return string Base name without the -day / -night suffix.
 */
function gwpro_condition_base_name( $code ) {
    static $map = array(
        1000 => 'clear-sky',
        1003 => 'partly-cloudy',
        1006 => 'cloudy',
        1009 => 'overcast',
        1012 => 'haze',
        1015 => 'dust-haze',
        1018 => 'blowing-dust',
        1021 => 'dust-storm',
        1024 => 'sandstorm',
        1027 => 'severe-sandstorm',
        1030 => 'mist',
        1033 => 'smoke',
        1036 => 'smoky-haze',
        1039 => 'smog',
        1042 => 'severe-smog',
        1045 => 'saharan-dust',
        1048 => 'sand-dust',
        1063 => 'patchy-rain-possible',
        1066 => 'patchy-snow-possible',
        1069 => 'patchy-sleet-possible',
        1072 => 'patchy-freezing-drizzle-possible',
        1087 => 'thundery-outbreaks-possible',
        1114 => 'blowing-snow',
        1117 => 'blizzard',
        1135 => 'fog',
        1147 => 'freezing-fog',
        1150 => 'patchy-light-drizzle',
        1153 => 'light-drizzle',
        1168 => 'freezing-drizzle',
        1171 => 'heavy-freezing-drizzle',
        1180 => 'patchy-light-rain',
        1183 => 'light-rain',
        1186 => 'moderate-rain-at-times',
        1189 => 'moderate-rain',
        1192 => 'heavy-rain-at-times',
        1195 => 'heavy-rain',
        1198 => 'light-freezing-rain',
        1201 => 'moderate-or-heavy-freezing-rain',
        1204 => 'light-sleet',
        1207 => 'moderate-or-heavy-sleet',
        1210 => 'patchy-light-snow',
        1213 => 'light-snow',
        1216 => 'patchy-moderate-snow',
        1219 => 'moderate-snow',
        1222 => 'patchy-heavy-snow',
        1225 => 'heavy-snow',
        1237 => 'ice-pellets',
        1240 => 'light-rain-shower',
        1243 => 'moderate-or-heavy-rain-shower',
        1246 => 'torrential-rain-shower',
        1249 => 'light-sleet-showers',
        1252 => 'moderate-or-heavy-sleet-showers',
        1255 => 'light-snow-showers',
        1258 => 'heavy-snow-shower',
        1261 => 'light-showers-of-ice-pellets',
        1264 => 'moderate-or-heavy-showers-of-ice-pellets',
        1273 => 'patchy-light-rain-with-thunder',
        1276 => 'moderate-or-heavy-rain-with-thunder',
        1279 => 'patchy-light-snow-with-thunder',
        1282 => 'moderate-or-heavy-snow-with-thunder',
    );

    $code = (int) $code;
    return isset( $map[ $code ] ) ? $map[ $code ] : 'unknown-precipitation';
}

/**
 * Current conditions at the saved location, for the admin notices.
 *
 * Reads only what the widgets have already cached. An admin notice must never
 * make a weather request of its own, so this returns null when nothing is
 * cached yet (for example, right after the location is first saved) and the
 * notices fall back to their generic artwork.
 *
 * @return array|null {
 *     @type string $place     Place name.
 *     @type int    $temp_f    Temperature in Fahrenheit.
 *     @type int    $temp_c    Temperature in Celsius.
 *     @type string $condition Condition text from the weather service.
 *     @type string $artwork   Condition artwork name, e.g. "clear-sky-day".
 *     @type bool   $is_recent Whether the reading is under two hours old.
 * }
 */
function gwpro_get_notice_weather() {
    static $result = false;
    if ( false !== $result ) {
        return $result;
    }
    $result = null;

    $location = trim( (string) get_option( 'gwpro_location', '' ) );
    if ( '' === $location || ! function_exists( 'gwpro_transient_key' ) ) {
        return $result;
    }

    $cached  = get_transient( gwpro_transient_key( 'hourly', $location ) );
    // The dashboard never triggers a refresh on its own, so queue one when
    // the reading has gone stale. Runs in the background via WP-Cron.
    if ( is_array( $cached ) && isset( $cached['fetched'] ) && function_exists( 'gwpro_schedule_refresh' ) ) {
        $endpoints = gwpro_get_api_endpoints();
        if ( ( time() - (int) $cached['fetched'] ) >= $endpoints['hourly']['soft_ttl']
            && ! gwpro_endpoint_in_backoff( 'hourly', $location ) ) {
            gwpro_schedule_refresh( 'hourly', $location );
        }
    }
    $current = is_array( $cached ) && isset( $cached['data']['current'] ) && is_array( $cached['data']['current'] )
        ? $cached['data']['current']
        : null;

    if ( ! $current || ! isset( $current['temp_f'], $current['temp_c'] ) ) {
        return $result;
    }

    $place = isset( $cached['data']['location']['name'] ) ? trim( (string) $cached['data']['location']['name'] ) : '';
    if ( '' === $place ) {
        $place = $location;
    }

    $code   = isset( $current['condition']['code'] ) ? (int) $current['condition']['code'] : 0;
    $is_day = ! isset( $current['is_day'] ) || (int) $current['is_day'];

    $result = array(
        'place'     => $place,
        'temp_f'    => (int) round( (float) $current['temp_f'] ),
        'temp_c'    => (int) round( (float) $current['temp_c'] ),
        'condition' => isset( $current['condition']['text'] ) ? trim( (string) $current['condition']['text'] ) : '',
        'artwork'   => gwpro_condition_base_name( $code ) . ( $is_day ? '-day' : '-night' ),
        'is_recent' => isset( $cached['fetched'] ) && ( time() - (int) $cached['fetched'] ) < 2 * HOUR_IN_SECONDS,
    );

    return $result;
}

/**
 * Artwork for the admin notice cards.
 *
 * Uses the same three folders as the header widget (see
 * gwpro_get_condition_assets()), falling back to the clear-sky artwork when
 * the requested condition has none yet.
 *
 * @param string $artwork Condition artwork name, e.g. "clear-sky-day".
 * @return array {
 *     @type string $video    Looping MP4, or ''.
 *     @type string $still    Still image (the video's poster), or ''.
 *     @type string $animated Legacy animated WebP, only when there is neither a video nor a still, or ''.
 * }
 */
function gwpro_get_notice_media( $artwork = 'clear-sky-day' ) {
    $dir = 'images/condition-images/';

    foreach ( array_unique( array( sanitize_file_name( $artwork ), 'clear-sky-day' ) ) as $name ) {
        $video    = $dir . 'ai-animations/' . $name . '.mp4';
        $still    = $dir . 'static-posters/' . $name . '.webp';
        $animated = $dir . 'webp-animations/' . $name . '.webp';

        $media = array(
            'video'    => file_exists( GWPRO_PLUGIN_PATH . $video ) ? GWPRO_PLUGIN_URL . $video : '',
            'still'    => file_exists( GWPRO_PLUGIN_PATH . $still ) ? GWPRO_PLUGIN_URL . $still : '',
            'animated' => '',
        );

        if ( ! $media['video'] && ! $media['still'] && file_exists( GWPRO_PLUGIN_PATH . $animated ) ) {
            $media['animated'] = GWPRO_PLUGIN_URL . $animated;

            // The legacy WebPs are small (about 100 x 100), so they are shown
            // at their own size rather than stretched across the panel.
            $size = function_exists( 'getimagesize' ) ? @getimagesize( GWPRO_PLUGIN_PATH . $animated ) : false;
            if ( $size && $size[0] && $size[1] ) {
                $media['animated_width']  = (int) $size[0];
                $media['animated_height'] = (int) $size[1];
            }
        }

        if ( $media['video'] || $media['still'] || $media['animated'] ) {
            return $media;
        }
    }

    return array( 'video' => '', 'still' => '', 'animated' => '' );
}

/**
 * Prints the artwork layers of a notice card's media panel.
 *
 * The still is the panel's CSS background (set by the caller through a
 * custom property), the video sits over it and is started by the notice
 * script, and a legacy animated WebP is used only when there is nothing else.
 * Unlike the video, the WebP is not stretched to fill the panel: it keeps its
 * own size and sits centred between the badge and the weather readout.
 *
 * @param array  $media  Result of gwpro_get_notice_media().
 * @param string $prefix Class prefix: "gwpro-ob" or "gwpro-rn".
 */
function gwpro_print_notice_media_layers( $media, $prefix ) {
    if ( $media['video'] ) {
        printf(
            '<video class="%1$s__video" muted loop playsinline disablepictureinpicture disableremoteplayback preload="none" aria-hidden="true"%2$s><source src="%3$s" type="video/mp4"></video>',
            esc_attr( $prefix ),
            $media['still'] ? ' poster="' . esc_url( $media['still'] ) . '"' : '',
            esc_url( $media['video'] )
        );
    } elseif ( $media['animated'] ) {
        // Shown at its own size, centred in the panel (see __icon in the CSS),
        // so the low-resolution image is never stretched.
        $size = '';
        if ( ! empty( $media['animated_width'] ) && ! empty( $media['animated_height'] ) ) {
            $size = sprintf( ' width="%d" height="%d"', $media['animated_width'], $media['animated_height'] );
        }
        printf(
            '<img class="%1$s__icon" src="%2$s" alt=""%3$s decoding="async">',
            esc_attr( $prefix ),
            esc_url( $media['animated'] ),
            $size
        );
    }
}

/**
 * Prints the weather readout shown over a notice card's artwork.
 *
 * @param array|null $weather Result of gwpro_get_notice_weather().
 * @param string     $prefix  Class prefix: "gwpro-ob" or "gwpro-rn".
 */
function gwpro_print_notice_readout( $weather, $prefix ) {
    if ( ! $weather ) {
        return;
    }
    ?>
    <div class="<?php echo esc_attr( $prefix ); ?>__readout">
        <p class="<?php echo esc_attr( $prefix ); ?>__temp">
            <?php
            /* translators: %s: temperature in degrees Fahrenheit. */
            echo esc_html( sprintf( __( '%s°F', 'global-weather-pro' ), number_format_i18n( $weather['temp_f'] ) ) );
            ?>
            <span class="<?php echo esc_attr( $prefix ); ?>__temp-alt">
                <?php
                /* translators: %s: temperature in degrees Celsius. */
                echo esc_html( sprintf( __( '%s°C', 'global-weather-pro' ), number_format_i18n( $weather['temp_c'] ) ) );
                ?>
            </span>
        </p>
        <?php if ( '' !== $weather['condition'] ) : ?>
            <p class="<?php echo esc_attr( $prefix ); ?>__condition"><?php echo esc_html( $weather['condition'] ); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Badge text for the weather readout: "Right now in Paris", or "Last reported
 * in Paris" when the cached reading is more than two hours old.
 *
 * @param array $weather Result of gwpro_get_notice_weather().
 * @return string
 */
function gwpro_notice_readout_label( $weather ) {
    return $weather['is_recent']
        /* translators: %s: place name, e.g. "Paris". */
        ? sprintf( __( 'Right now in %s', 'global-weather-pro' ), $weather['place'] )
        /* translators: %s: place name, e.g. "Paris". */
        : sprintf( __( 'Last reported in %s', 'global-weather-pro' ), $weather['place'] );
}

// ============================================================================
// Getting started notice
// ============================================================================

/**
 * Handles dismissal of the getting started notice (no-JavaScript path).
 */
function gwpro_dismiss_onboarding_notice_handler() {
    if ( isset( $_GET['gwpro_dismiss_onboarding'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'gwpro_dismiss_onboarding_nonce' ) ) {
        if ( current_user_can( 'manage_options' ) ) {
            update_option( 'gwpro_onboarding_dismissed', true );
        }

        // Redirect back to remove the query string.
        wp_safe_redirect( remove_query_arg( array( 'gwpro_dismiss_onboarding', '_wpnonce' ) ) );
        exit;
    }
}
add_action( 'admin_init', 'gwpro_dismiss_onboarding_notice_handler' );

/**
 * Whether the getting started notice is still in play, on any screen.
 *
 * True for users who can manage options until it is dismissed. It retires
 * itself 7 days after activation (the review prompt takes over then), but
 * only once a location is saved: without one the widgets cannot show local
 * weather, so it stays until that first step is done.
 *
 * Testing: add  define( 'GWPRO_FORCE_ONBOARDING_NOTICE', true );  to
 * wp-config.php to show the notice to administrators on every admin screen
 * except the plugin's settings, ignoring dismissal and the 7-day limit.
 * Remove it when done.
 *
 * @return bool
 */
function gwpro_onboarding_is_active() {
    static $result = null;
    if ( null !== $result ) {
        return $result;
    }
    $result = false;

    if ( ! current_user_can( 'manage_options' ) ) {
        return $result;
    }

    if ( defined( 'GWPRO_FORCE_ONBOARDING_NOTICE' ) && GWPRO_FORCE_ONBOARDING_NOTICE ) {
        $result = true;
        return $result;
    }

    // gwpro_setup_notice_dismissed is the pre-2.11 "set your location" notice;
    // anyone who dismissed that has already said no to this one.
    if ( get_option( 'gwpro_onboarding_dismissed' ) || get_option( 'gwpro_setup_notice_dismissed' ) ) {
        return $result;
    }

    $has_location    = '' !== trim( (string) get_option( 'gwpro_location', '' ) );
    $activation_date = (int) get_option( 'gwpro_activation_date' );
    if ( $has_location && $activation_date && ( time() - $activation_date > 7 * DAY_IN_SECONDS ) ) {
        update_option( 'gwpro_onboarding_dismissed', true );
        return $result;
    }

    $result = true;
    return $result;
}

/**
 * Decides whether the getting started notice should print on this request:
 * while it is active, on every admin screen except the plugin's own settings
 * page, which already covers everything the notice points to.
 *
 * @return bool
 */
function gwpro_should_show_onboarding_notice() {
    if ( ! gwpro_onboarding_is_active() ) {
        return false;
    }

    // Only where a site owner looks right after installing: the Dashboard and
    // the Plugins screen. It used to follow them onto every admin screen,
    // including the post list, Media, Users and Comments.
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    return $screen && in_array( $screen->id, gwpro_notice_screens( 'onboarding' ), true );
}

/**
 * Admin screens on which the plugin's notice cards may appear.
 *
 * @param string $notice 'onboarding' or 'review'.
 * @return string[] Screen ids.
 */
function gwpro_notice_screens( $notice ) {
    $screens = array( 'dashboard', 'plugins' );
    if ( 'review' === $notice ) {
        $screens[] = 'settings_page_global-weather-pro';
    }
    return (array) apply_filters( 'gwpro_notice_screens', $screens, $notice );
}

/**
 * Enqueues the getting started notice's stylesheet and script, only when it shows.
 */
function gwpro_enqueue_onboarding_notice_assets() {
    if ( ! gwpro_should_show_onboarding_notice() ) {
        return;
    }

    wp_enqueue_style(
        'gwpro-onboarding-notice',
        GWPRO_PLUGIN_URL . 'css/onboarding-notice.css',
        array(),
        filemtime( GWPRO_PLUGIN_PATH . 'css/onboarding-notice.css' )
    );

    wp_enqueue_script(
        'gwpro-onboarding-notice',
        GWPRO_PLUGIN_URL . 'js/onboardingNotice.js',
        array( 'wp-a11y' ),
        filemtime( GWPRO_PLUGIN_PATH . 'js/onboardingNotice.js' ),
        true
    );

    wp_localize_script( 'gwpro-onboarding-notice', 'gwproOnboardingNotice', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'gwpro_onboarding_notice_ajax' ),
        'i18n'    => array(
            'copied'     => __( 'Shortcode copied to the clipboard.', 'global-weather-pro' ),
            'copyFailed' => __( 'Could not copy automatically. Select the shortcode and copy it.', 'global-weather-pro' ),
            'copiedBtn'  => __( 'Copied', 'global-weather-pro' ),
            'dismissed'  => __( 'Getting started notice dismissed.', 'global-weather-pro' ),
            'pauseVideo' => __( 'Pause weather animation', 'global-weather-pro' ),
        ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'gwpro_enqueue_onboarding_notice_assets' );

/**
 * AJAX endpoint so dismissing the getting started notice (close button or
 * Dismiss) is remembered without reloading the page.
 */
function gwpro_ajax_dismiss_onboarding() {
    check_ajax_referer( 'gwpro_onboarding_notice_ajax', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( null, 403 );
    }

    update_option( 'gwpro_onboarding_dismissed', true );
    wp_send_json_success();
}
add_action( 'wp_ajax_gwpro_dismiss_onboarding', 'gwpro_ajax_dismiss_onboarding' );

/**
 * Displays the getting started notice.
 *
 * Same card style as the review prompt. The left panel shows the weather at
 * the saved location over the matching condition animation, so a new user
 * sees the artwork the header widget uses before placing it. Until a location
 * is saved it shows a generic clear-sky scene and the first step asks for one.
 * The placement step adapts to the active theme: block themes have no Widgets
 * screen, so they are pointed at the blocks and the Site Editor instead.
 */
function gwpro_display_onboarding_notice() {
    if ( ! gwpro_should_show_onboarding_notice() ) {
        return;
    }

    $location     = trim( (string) get_option( 'gwpro_location', '' ) );
    $has_location = '' !== $location;
    $dismiss_url  = wp_nonce_url( add_query_arg( 'gwpro_dismiss_onboarding', 'true' ), 'gwpro_dismiss_onboarding_nonce', '_wpnonce' );
    $settings_url = admin_url( 'options-general.php?page=global-weather-pro' );
    $block_theme  = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
    $place_url    = $block_theme ? admin_url( 'site-editor.php' ) : admin_url( 'widgets.php' );
    $place_label  = $block_theme ? __( 'Open the Site Editor', 'global-weather-pro' ) : __( 'Add to a widget area', 'global-weather-pro' );
    $shortcodes   = array(
        'header'  => array(
            'code'  => '[gwpro_header_weather]',
            'label' => __( 'Header', 'global-weather-pro' ),
        ),
        'sidebar' => array(
            'code'  => '[gwpro_sidebar_weather]',
            'label' => __( 'Sidebar', 'global-weather-pro' ),
        ),
    );

    $weather     = gwpro_get_notice_weather();
    $media       = gwpro_get_notice_media( $weather ? $weather['artwork'] : 'clear-sky-day' );
    $media_style = $media['still'] ? '--gwpro-ob-still:url(' . esc_url( $media['still'] ) . ');' : '';

    if ( $weather ) {
        $badge = gwpro_notice_readout_label( $weather );
    } elseif ( $has_location ) {
        $badge = __( 'Forecast preview', 'global-weather-pro' );
    } else {
        $badge = __( 'Preview', 'global-weather-pro' );
    }

    ?>
    <div class="notice gwpro-onboarding-notice" id="gwpro-onboarding-notice" role="region" aria-labelledby="gwpro-onboarding-title">
        <figure class="gwpro-ob__media" style="<?php echo esc_attr( $media_style ); ?>">
            <?php gwpro_print_notice_media_layers( $media, 'gwpro-ob' ); ?>
            <span class="gwpro-ob__badge"><?php echo esc_html( $badge ); ?></span>
            <?php if ( $weather ) : ?>
                <?php gwpro_print_notice_readout( $weather, 'gwpro-ob' ); ?>
            <?php else : ?>
                <figcaption class="gwpro-ob__caption">
                    <?php
                    if ( $has_location ) {
                        esc_html_e( 'Your local conditions appear here after the widget loads for the first time.', 'global-weather-pro' );
                    } else {
                        esc_html_e( 'Live forecasts, severe weather alerts and AI weather animations for any place on Earth.', 'global-weather-pro' );
                    }
                    ?>
                </figcaption>
            <?php endif; ?>
        </figure>

        <div class="gwpro-ob__content">
            <p class="gwpro-ob__eyebrow"><?php esc_html_e( 'Global Weather Pro', 'global-weather-pro' ); ?></p>
            <h2 class="gwpro-ob__title" id="gwpro-onboarding-title">
                <?php
                if ( $has_location ) {
                    esc_html_e( 'Your weather widgets are ready to go', 'global-weather-pro' );
                } else {
                    esc_html_e( 'Set a location and your forecast goes live', 'global-weather-pro' );
                }
                ?>
            </h2>

            <ol class="gwpro-ob__steps">
                <li class="<?php echo $has_location ? 'is-done' : ''; ?>">
                    <span class="gwpro-ob__step-title">
                        <?php
                        if ( $has_location ) {
                            esc_html_e( 'Location set', 'global-weather-pro' );
                            echo ' <span class="screen-reader-text">' . esc_html__( '(done)', 'global-weather-pro' ) . '</span>';
                        } else {
                            esc_html_e( 'Set your location', 'global-weather-pro' );
                        }
                        ?>
                    </span>
                    <span class="gwpro-ob__step-text">
                        <?php
                        if ( $has_location ) {
                            printf(
                                /* translators: %s: the saved location. */
                                esc_html__( 'Showing weather for %s.', 'global-weather-pro' ),
                                '<strong>' . esc_html( $location ) . '</strong>'
                            );
                        } else {
                            esc_html_e( 'Enter a city, address or landmark in Settings. Until then, the widgets show a "Set a location" message instead of a forecast.', 'global-weather-pro' );
                        }
                        ?>
                    </span>
                </li>
                <li>
                    <span class="gwpro-ob__step-title">
                        <?php
                        if ( $block_theme ) {
                            esc_html_e( 'Add a Global Weather Pro block', 'global-weather-pro' );
                        } else {
                            esc_html_e( 'Add the weather to your site', 'global-weather-pro' );
                        }
                        ?>
                    </span>
                    <span class="gwpro-ob__step-text">
                        <?php
                        if ( $block_theme ) {
                            esc_html_e( 'Search for "Global Weather Pro" in the block inserter, on any page or in a Site Editor template. Or paste a shortcode:', 'global-weather-pro' );
                        } else {
                            esc_html_e( 'Drag "Global Weather Pro Header" or "Global Weather Pro Sidebar" into a widget area, add the block to any page, or paste a shortcode:', 'global-weather-pro' );
                        }
                        ?>
                    </span>
                    <span class="gwpro-ob__codes">
                        <?php foreach ( $shortcodes as $key => $shortcode ) : ?>
                            <span class="gwpro-ob__code-row">
                                <span class="gwpro-ob__code-label" id="gwpro-ob-code-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $shortcode['label'] ); ?></span>
                                <code class="gwpro-ob__code"><?php echo esc_html( $shortcode['code'] ); ?></code>
                                <button type="button" class="gwpro-ob__copy" data-gwpro-copy="<?php echo esc_attr( $shortcode['code'] ); ?>" aria-describedby="gwpro-ob-code-label-<?php echo esc_attr( $key ); ?>" hidden>
                                    <span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
                                    <span class="gwpro-ob__copy-label"><?php esc_html_e( 'Copy', 'global-weather-pro' ); ?></span>
                                    <span class="screen-reader-text"><?php esc_html_e( 'shortcode', 'global-weather-pro' ); ?></span>
                                </button>
                            </span>
                        <?php endforeach; ?>
                    </span>
                </li>
                <li>
                    <span class="gwpro-ob__step-title"><?php esc_html_e( 'Make it yours', 'global-weather-pro' ); ?></span>
                    <span class="gwpro-ob__step-text"><?php esc_html_e( 'Choose light or dark mode for each widget and pick a font in Settings. You can also add your own WeatherAPI key there (optional).', 'global-weather-pro' ); ?></span>
                </li>
            </ol>

            <div class="gwpro-ob__actions">
                <?php if ( $has_location ) : ?>
                    <a href="<?php echo esc_url( $place_url ); ?>" class="gwpro-ob__btn gwpro-ob__btn--primary"><?php echo esc_html( $place_label ); ?></a>
                    <a href="<?php echo esc_url( $settings_url ); ?>" class="gwpro-ob__btn gwpro-ob__btn--secondary"><?php esc_html_e( 'Go to Settings', 'global-weather-pro' ); ?></a>
                <?php else : ?>
                    <a href="<?php echo esc_url( $settings_url . '#gwpro-location' ); ?>" class="gwpro-ob__btn gwpro-ob__btn--primary"><?php esc_html_e( 'Set your location', 'global-weather-pro' ); ?></a>
                    <a href="<?php echo esc_url( $place_url ); ?>" class="gwpro-ob__btn gwpro-ob__btn--secondary"><?php echo esc_html( $place_label ); ?></a>
                <?php endif; ?>
                <a href="<?php echo esc_url( $dismiss_url ); ?>" class="gwpro-ob__btn gwpro-ob__btn--tertiary" data-gwpro-dismiss>
                    <?php esc_html_e( 'Dismiss', 'global-weather-pro' ); ?>
                </a>
            </div>
        </div>

        <a href="<?php echo esc_url( $dismiss_url ); ?>" class="gwpro-ob__close" data-gwpro-dismiss>
            <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
            <span class="screen-reader-text"><?php esc_html_e( 'Dismiss getting started notice', 'global-weather-pro' ); ?></span>
        </a>
    </div>
    <?php
}
add_action( 'admin_notices', 'gwpro_display_onboarding_notice' );

/**
 * Decides whether the review notice should appear on this request.
 *
 * Shared by the stylesheet enqueue and the notice renderer so the CSS/JS only
 * load on requests that actually print the notice.
 *
 * Testing: add  define( 'GWPRO_FORCE_REVIEW_NOTICE', true );  to wp-config.php
 * to show the notice to administrators immediately, ignoring the 7-day wait
 * and any earlier "Maybe later" / "I already did" choice. Remove it when done.
 *
 * @return bool
 */
function gwpro_should_show_review_notice() {
    static $result = null;
    if ( null !== $result ) {
        return $result;
    }
    $result = false;

    if ( ! current_user_can( 'install_plugins' ) ) {
        return $result;
    }

    if ( defined( 'GWPRO_FORCE_REVIEW_NOTICE' ) && GWPRO_FORCE_REVIEW_NOTICE ) {
        $result = true;
        return $result;
    }

    // One card at a time: while the getting started notice is still in play
    // (for example, no location has been saved yet), the review can wait.
    if ( gwpro_onboarding_is_active() ) {
        return $result;
    }

    if ( get_option( 'gwpro_review_notice_dismissed' ) ) {
        return $result;
    }

    $delayed_until = (int) get_option( 'gwpro_review_notice_delayed_until' );
    if ( $delayed_until && time() < $delayed_until ) {
        return $result;
    }
    // The delay period has passed, so clear it rather than let it linger.
    if ( $delayed_until ) {
        delete_option( 'gwpro_review_notice_delayed_until' );
    }

    $review_delay    = 7 * DAY_IN_SECONDS;
    $activation_date = (int) get_option( 'gwpro_activation_date' );
    if ( ! $activation_date || ( time() - $activation_date < $review_delay ) ) {
        return $result;
    }

    // Dashboard, Plugins and the plugin's own settings screen only.
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || ! in_array( $screen->id, gwpro_notice_screens( 'review' ), true ) ) {
        return $result;
    }

    $result = true;
    return $result;
}

/**
 * Enqueues the review notice's stylesheet and script, only when it will show.
 */
function gwpro_enqueue_review_notice_assets() {
    if ( ! gwpro_should_show_review_notice() ) {
        return;
    }

    wp_enqueue_style(
        'gwpro-review-notice',
        GWPRO_PLUGIN_URL . 'css/review-notice.css',
        array(),
        filemtime( GWPRO_PLUGIN_PATH . 'css/review-notice.css' )
    );

    wp_enqueue_script(
        'gwpro-review-notice',
        GWPRO_PLUGIN_URL . 'js/reviewNotice.js',
        array( 'wp-a11y' ),
        filemtime( GWPRO_PLUGIN_PATH . 'js/reviewNotice.js' ),
        true
    );

    wp_localize_script( 'gwpro-review-notice', 'gwproReviewNotice', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'gwpro_review_notice_ajax' ),
        'i18n'    => array(
            'thanks'  => __( 'Thank you! The review page opened in a new tab.', 'global-weather-pro' ),
            'later'   => __( 'Got it. We will ask again in a week.', 'global-weather-pro' ),
            'done'    => __( 'Thanks for your support! We will not ask again.', 'global-weather-pro' ),
            'dismissed' => __( 'Review request dismissed. We will not ask again.', 'global-weather-pro' ),
            'pauseVideo' => __( 'Pause weather animation', 'global-weather-pro' ),
        ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'gwpro_enqueue_review_notice_assets' );

/**
 * AJAX endpoint for the review notice buttons, so snoozing or dismissing does
 * not reload the page. The link-based handlers above remain as the no-JS path.
 */
function gwpro_ajax_review_notice() {
    check_ajax_referer( 'gwpro_review_notice_ajax', 'nonce' );

    if ( ! current_user_can( 'install_plugins' ) ) {
        wp_send_json_error( null, 403 );
    }

    $choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';

    if ( 'later' === $choice ) {
        update_option( 'gwpro_review_notice_delayed_until', time() + 7 * DAY_IN_SECONDS );
    } elseif ( in_array( $choice, array( 'review', 'done', 'dismiss' ), true ) ) {
        update_option( 'gwpro_review_notice_dismissed', true );
    } else {
        wp_send_json_error( null, 400 );
    }

    wp_send_json_success();
}
add_action( 'wp_ajax_gwpro_review_notice', 'gwpro_ajax_review_notice' );

/**
 * Displays the admin notice to ask for a review.
 *
 * Same card as the getting started notice: the condition animation fills the
 * left panel with the weather at the site's own location over it (or a
 * clear-sky scene when nothing is cached yet), copy and actions on the right.
 * Every action is a real link, so the notice still works with JavaScript off;
 * js/reviewNotice.js upgrades the links to background requests.
 */
function gwpro_display_review_admin_notice() {
    if ( ! gwpro_should_show_review_notice() ) {
        return;
    }

    $dismiss_url = wp_nonce_url( add_query_arg( 'gwpro_dismiss_notice', 'true' ), 'gwpro_dismiss_notice_nonce', '_wpnonce' );
    $delay_url   = wp_nonce_url( add_query_arg( 'gwpro_delay_notice', 'true' ), 'gwpro_delay_notice_nonce', '_wpnonce' );
    $review_url  = 'https://wordpress.org/support/plugin/global-weather-pro/reviews/#new-post';

    // The still is the panel background; js/reviewNotice.js starts the video
    // over it. Admins who have asked their OS for reduced motion, or who have
    // JavaScript off, see the still only.
    $weather     = gwpro_get_notice_weather();
    $media       = gwpro_get_notice_media( $weather ? $weather['artwork'] : 'clear-sky-day' );
    $media_style = $media['still'] ? '--gwpro-rn-still:url(' . esc_url( $media['still'] ) . ');' : '';

    ?>
    <div class="notice gwpro-review-notice" id="gwpro-review-notice" role="region" aria-labelledby="gwpro-review-title">
        <figure class="gwpro-rn__media" style="<?php echo esc_attr( $media_style ); ?>">
            <?php gwpro_print_notice_media_layers( $media, 'gwpro-rn' ); ?>
            <?php if ( $weather ) : ?>
                <span class="gwpro-rn__badge"><?php echo esc_html( gwpro_notice_readout_label( $weather ) ); ?></span>
                <?php gwpro_print_notice_readout( $weather, 'gwpro-rn' ); ?>
            <?php else : ?>
                <figcaption class="gwpro-rn__caption"><?php esc_html_e( 'Clear skies ahead.', 'global-weather-pro' ); ?></figcaption>
            <?php endif; ?>
        </figure>

        <div class="gwpro-rn__content">
            <p class="gwpro-rn__eyebrow"><?php esc_html_e( 'Global Weather Pro', 'global-weather-pro' ); ?></p>
            <h2 class="gwpro-rn__title" id="gwpro-review-title"><?php esc_html_e( 'How is your forecast looking?', 'global-weather-pro' ); ?></h2>
            <p class="gwpro-rn__text">
                <?php esc_html_e( 'You have been running Global Weather Pro for a week now. If it has earned a spot on your site, a short review on WordPress.org helps other site owners find it.', 'global-weather-pro' ); ?>
            </p>

            <div class="gwpro-rn__actions">
                <a href="<?php echo esc_url( $review_url ); ?>" class="gwpro-rn__btn gwpro-rn__btn--primary" data-gwpro-choice="review" target="_blank" rel="noopener noreferrer">
                    <span class="gwpro-rn__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                    <?php esc_html_e( 'Leave a review', 'global-weather-pro' ); ?>
                    <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'global-weather-pro' ); ?></span>
                </a>
                <a href="<?php echo esc_url( $delay_url ); ?>" class="gwpro-rn__btn gwpro-rn__btn--secondary" data-gwpro-choice="later">
                    <?php esc_html_e( 'Maybe later', 'global-weather-pro' ); ?>
                </a>
                <a href="<?php echo esc_url( $dismiss_url ); ?>" class="gwpro-rn__btn gwpro-rn__btn--tertiary" data-gwpro-choice="done">
                    <?php esc_html_e( 'I already did', 'global-weather-pro' ); ?>
                </a>
            </div>
        </div>

        <?php // The X dismisses for good; "Maybe later" is the snooze. ?>
        <a href="<?php echo esc_url( $dismiss_url ); ?>" class="gwpro-rn__close" data-gwpro-choice="dismiss">
            <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
            <span class="screen-reader-text"><?php esc_html_e( 'Dismiss review request', 'global-weather-pro' ); ?></span>
        </a>
    </div>
    <?php
}
add_action( 'admin_notices', 'gwpro_display_review_admin_notice' );
