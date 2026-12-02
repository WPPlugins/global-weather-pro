<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Global Weather Pro - server-rendered forecast summary (v2.12.0).
 *
 * The widgets are drawn by JavaScript from weather data that PHP has already
 * fetched, cached and printed into the page (see
 * handle_get_weather_data_and_localize()). Until now the HTML sent by the
 * server held only an empty <section>, so anything that reads a page without
 * running its scripts saw no weather at all: search engine crawlers on their
 * first pass, link preview bots, feed readers, visitors with JavaScript turned
 * off, and everyone during the moment before the scripts run.
 *
 * This file builds a short plain-text summary from that same cached data and
 * prints it inside the widget's <section>. When the widget script runs, it
 * replaces the section's contents with the full widget, exactly as before, so
 * the summary only ever shows when the scripts do not run (or have not run
 * yet). No extra requests are made: the data is the payload the widget was
 * going to receive anyway.
 *
 * The summary card also reserves roughly the height of the finished widget
 * (see "Server-rendered summary" in css/main-styles.css), so the page does not
 * jump when the widget is drawn.
 *
 * Filters:
 *   gwpro_server_rendered_summary (bool)   Return false to print the empty
 *                                          <section> as before.
 *   gwpro_server_rendered_summary_html     Adjust the summary markup.
 *     (string $html, string $widget, array $summary)
 */

/**
 * Countries whose visitors expect Fahrenheit. Everywhere else the summary
 * leads with Celsius. Both units are always shown.
 *
 * @param string $country_code ISO 3166-1 alpha-2 code.
 * @return bool
 */
function gwpro_summary_uses_fahrenheit( $country_code ) {
    $fahrenheit = array( 'US', 'LR', 'MM', 'BS', 'BZ', 'KY', 'PW', 'FM', 'MH', 'PR', 'GU', 'VI', 'AS', 'MP' );
    return '' === $country_code || in_array( strtoupper( $country_code ), $fahrenheit, true );
}

/**
 * Formats a temperature pair, e.g. "72°F (22°C)" or "22°C (72°F)".
 *
 * @param mixed $f                Fahrenheit value.
 * @param mixed $c                Celsius value.
 * @param bool  $fahrenheit_first Which unit leads.
 * @return string Empty string when either value is missing.
 */
function gwpro_summary_temp( $f, $c, $fahrenheit_first ) {
    if ( ! is_numeric( $f ) || ! is_numeric( $c ) ) {
        return '';
    }

    $f = number_format_i18n( round( (float) $f ) ) . '°F';
    $c = number_format_i18n( round( (float) $c ) ) . '°C';

    return $fahrenheit_first ? $f . ' (' . $c . ')' : $c . ' (' . $f . ')';
}

/**
 * Builds the place name the same way the widgets do: the geocoded address
 * without its last part (the country) or any ZIP code, followed by the
 * country code. "Springfield, IL 62701, United States" -> "Springfield, IL, US".
 *
 * @param array $geocode  Geocode data (stored result or forecast fallback).
 * @param array $forecast Hourly forecast response.
 * @return string
 */
function gwpro_summary_place_name( $geocode, $forecast ) {
    $result    = ( is_array( $geocode ) && isset( $geocode['results'][0] ) && is_array( $geocode['results'][0] ) ) ? $geocode['results'][0] : array();
    $formatted = isset( $result['formatted'] ) ? (string) $result['formatted'] : '';
    $code      = isset( $result['country_code'] ) ? strtoupper( (string) $result['country_code'] ) : '';

    $parts = array_slice( explode( ',', $formatted ), 0, -1 );
    $parts = array_map(
        function ( $part ) {
            return trim( preg_replace( '/\s*\d{5}(-\d{4})?$/', '', trim( $part ) ) );
        },
        $parts
    );
    $parts = array_values( array_filter( $parts, 'strlen' ) );

    if ( empty( $parts ) ) {
        // Nothing usable in the geocode result: fall back to the forecast's own place name.
        $name = isset( $forecast['location']['name'] ) ? trim( (string) $forecast['location']['name'] ) : '';
        return $name;
    }

    if ( '' !== $code ) {
        $parts[] = $code;
    }

    return implode( ', ', $parts );
}

/**
 * Returns the forecast location's time zone, falling back to the site's.
 *
 * @param array $forecast Hourly forecast response.
 * @return DateTimeZone
 */
function gwpro_summary_timezone( $forecast ) {
    $tz_id = isset( $forecast['location']['tz_id'] ) ? (string) $forecast['location']['tz_id'] : '';

    if ( '' !== $tz_id ) {
        try {
            return new DateTimeZone( $tz_id );
        } catch ( Exception $e ) {
            // Unknown identifier: use the site's time zone below.
        }
    }

    return wp_timezone();
}

/**
 * Whether it is currently daytime at the forecast location.
 *
 * The cached `current` block keeps the day/night flag from when it was
 * fetched, so it is checked against today's sunrise and sunset instead, the
 * same way the widgets decide (see gwproIsDaytime() in weatherApiAdapter.js).
 *
 * @param array        $forecast Hourly forecast response.
 * @param DateTimeZone $tz       Location time zone.
 * @return bool
 */
function gwpro_summary_is_daytime( $forecast, $tz ) {
    $now   = new DateTimeImmutable( 'now', $tz );
    $today = $now->format( 'Y-m-d' );
    $days  = isset( $forecast['forecast']['forecastday'] ) && is_array( $forecast['forecast']['forecastday'] ) ? $forecast['forecast']['forecastday'] : array();

    foreach ( $days as $day ) {
        if ( ! isset( $day['date'] ) || $today !== $day['date'] ) {
            continue;
        }

        $sunrise = isset( $day['astro']['sunrise'] ) ? DateTimeImmutable::createFromFormat( 'Y-m-d h:i A', $today . ' ' . $day['astro']['sunrise'], $tz ) : false;
        $sunset  = isset( $day['astro']['sunset'] ) ? DateTimeImmutable::createFromFormat( 'Y-m-d h:i A', $today . ' ' . $day['astro']['sunset'], $tz ) : false;

        if ( $sunrise && $sunset ) {
            return $now >= $sunrise && $now <= $sunset;
        }
    }

    // No usable sunrise/sunset for today: use the snapshot flag.
    return ! empty( $forecast['current']['is_day'] );
}

/**
 * Collects everything the summary shows from the localized widget payload.
 *
 * @param array $weather The `weather` array passed to the widget script.
 * @return array|null Null when there is not enough data for a summary.
 */
function gwpro_get_weather_summary( $weather ) {
    if ( ! is_array( $weather ) ) {
        return null;
    }

    $hourly  = isset( $weather['hourlyWeatherData'] ) && is_array( $weather['hourlyWeatherData'] ) ? $weather['hourlyWeatherData'] : array();
    $daily   = isset( $weather['dailyWeatherData'] ) && is_array( $weather['dailyWeatherData'] ) ? $weather['dailyWeatherData'] : array();
    $geocode = isset( $weather['geocodeData'] ) ? $weather['geocodeData'] : array();
    $current = isset( $hourly['current'] ) && is_array( $hourly['current'] ) ? $hourly['current'] : array();

    if ( ! isset( $current['temp_f'], $current['temp_c'] ) ) {
        return null;
    }

    $tz           = gwpro_summary_timezone( $hourly );
    $country_code = isset( $geocode['results'][0]['country_code'] ) ? (string) $geocode['results'][0]['country_code'] : '';
    $f_first      = gwpro_summary_uses_fahrenheit( $country_code );

    // Condition wording, corrected for night the same way the widgets do it.
    $code      = isset( $current['condition']['code'] ) ? (int) $current['condition']['code'] : 0;
    $condition = isset( $current['condition']['text'] ) ? trim( (string) $current['condition']['text'] ) : '';
    if ( 1000 === $code ) {
        $condition = gwpro_summary_is_daytime( $hourly, $tz ) ? __( 'Sunny', 'global-weather-pro' ) : __( 'Clear', 'global-weather-pro' );
    }

    // When the reading was taken, in the location's own time zone.
    $updated = null;
    if ( ! empty( $current['last_updated'] ) ) {
        $parsed = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', (string) $current['last_updated'], $tz );
        if ( $parsed ) {
            $updated = $parsed;
        }
    }

    // Daily outlook: today plus the next two days.
    $days     = array();
    $forecast = isset( $daily['forecast']['forecastday'] ) && is_array( $daily['forecast']['forecastday'] ) ? $daily['forecast']['forecastday'] : array();
    $now      = new DateTimeImmutable( 'now', $tz );
    $today    = $now->format( 'Y-m-d' );
    $tomorrow = $now->modify( '+1 day' )->format( 'Y-m-d' );

    foreach ( $forecast as $fd ) {
        if ( count( $days ) >= 3 ) {
            break;
        }
        if ( empty( $fd['date'] ) || $fd['date'] < $today || ! isset( $fd['day'] ) ) {
            continue; // Skip days that have already passed in a cached response.
        }

        $date = DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $fd['date'], $tz );
        if ( ! $date ) {
            continue;
        }

        $day = $fd['day'];
        if ( $fd['date'] === $today ) {
            $label = __( 'Today', 'global-weather-pro' );
        } elseif ( $fd['date'] === $tomorrow ) {
            $label = __( 'Tomorrow', 'global-weather-pro' );
        } else {
            $label = wp_date( 'l', $date->setTime( 12, 0 )->getTimestamp(), $tz );
        }

        $days[] = array(
            'label'     => $label,
            'high'      => gwpro_summary_temp( isset( $day['maxtemp_f'] ) ? $day['maxtemp_f'] : null, isset( $day['maxtemp_c'] ) ? $day['maxtemp_c'] : null, $f_first ),
            'low'       => gwpro_summary_temp( isset( $day['mintemp_f'] ) ? $day['mintemp_f'] : null, isset( $day['mintemp_c'] ) ? $day['mintemp_c'] : null, $f_first ),
            'rain'      => isset( $day['daily_chance_of_rain'] ) && is_numeric( $day['daily_chance_of_rain'] ) ? (int) $day['daily_chance_of_rain'] : null,
            'condition' => isset( $day['condition']['text'] ) ? trim( (string) $day['condition']['text'] ) : '',
        );
    }

    // Active alerts: distinct event names only ("Wind Advisory", "Flood Watch").
    $alerts = array();
    $list   = isset( $weather['alertsWeatherData']['alerts']['alert'] ) && is_array( $weather['alertsWeatherData']['alerts']['alert'] ) ? $weather['alertsWeatherData']['alerts']['alert'] : array();
    foreach ( $list as $alert ) {
        $name = '';
        if ( ! empty( $alert['event'] ) ) {
            $name = trim( (string) $alert['event'] );
        } elseif ( ! empty( $alert['headline'] ) ) {
            $name = trim( (string) $alert['headline'] );
        }
        if ( '' !== $name && ! in_array( $name, $alerts, true ) ) {
            $alerts[] = $name;
        }
    }

    return array(
        'place'      => gwpro_summary_place_name( $geocode, $hourly ),
        'temp'       => gwpro_summary_temp( $current['temp_f'], $current['temp_c'], $f_first ),
        'feels_like' => gwpro_summary_temp( isset( $current['feelslike_f'] ) ? $current['feelslike_f'] : null, isset( $current['feelslike_c'] ) ? $current['feelslike_c'] : null, $f_first ),
        'condition'  => $condition,
        'humidity'   => isset( $current['humidity'] ) && is_numeric( $current['humidity'] ) ? (int) $current['humidity'] : null,
        'updated'    => $updated,
        'days'       => $days,
        'alerts'     => $alerts,
    );
}

/**
 * Renders the summary markup for one widget.
 *
 * The outer element reuses the widget's own card class, so the summary picks
 * up the active light or dark theme, the selected font, and the same margins
 * as the finished widget.
 *
 * @param string     $widget     'header' or 'sidebar'.
 * @param array|null $summary    Output of gwpro_get_weather_summary().
 * @param string     $theme_mode 'light-mode' or 'dark-mode' (used for alert text contrast).
 * @return string
 */
function gwpro_render_weather_summary( $widget, $summary, $theme_mode = 'dark-mode' ) {
    if ( empty( $summary ) || '' === $summary['temp'] ) {
        return '';
    }

    $is_header = ( 'header' === $widget );
    $card      = $is_header ? 'weather-widget-header' : 'weather-widget-sidebar';
    $variant   = ( 'light-mode' === $theme_mode ) ? 'light' : 'dark';

    ob_start();
    ?>
    <div class="<?php echo esc_attr( $card ); ?> gwpro-summary gwpro-summary--<?php echo esc_attr( $widget ); ?> gwpro-summary--<?php echo esc_attr( $variant ); ?>">
        <div class="gwpro-summary-body">
            <?php if ( '' !== $summary['place'] ) : ?>
                <h3 class="gwpro-summary-place"><?php
                    /* translators: %s: place name, e.g. "Springfield, IL, US". */
                    echo esc_html( sprintf( __( 'Weather in %s', 'global-weather-pro' ), $summary['place'] ) );
                ?></h3>
            <?php endif; ?>

            <p class="gwpro-summary-now">
                <span class="gwpro-summary-temp"><?php echo esc_html( $summary['temp'] ); ?></span>
                <?php if ( '' !== $summary['condition'] ) : ?>
                    <span class="gwpro-summary-condition"><?php echo esc_html( $summary['condition'] ); ?></span>
                <?php endif; ?>
            </p>

            <?php
            $details = array();
            if ( '' !== $summary['feels_like'] ) {
                /* translators: %s: temperature, e.g. "70°F (21°C)". */
                $details[] = sprintf( __( 'Feels like %s', 'global-weather-pro' ), $summary['feels_like'] );
            }
            if ( $is_header && null !== $summary['humidity'] ) {
                /* translators: %d: relative humidity percentage. */
                $details[] = sprintf( __( 'Humidity %d%%', 'global-weather-pro' ), $summary['humidity'] );
            }
            if ( ! empty( $details ) ) :
                ?>
                <p class="gwpro-summary-details"><?php echo esc_html( implode( ' · ', $details ) ); ?></p>
            <?php endif; ?>

            <?php if ( ! empty( $summary['alerts'] ) ) : ?>
                <p class="gwpro-summary-alerts"><?php
                    echo esc_html( sprintf(
                        /* translators: %s: comma-separated alert names, e.g. "Wind Advisory, Flood Watch". */
                        _n( 'Active weather alert: %s', 'Active weather alerts: %s', count( $summary['alerts'] ), 'global-weather-pro' ),
                        implode( ', ', $summary['alerts'] )
                    ) );
                ?></p>
            <?php endif; ?>

            <?php
            // The header shows a three-day outlook; the compact sidebar shows today only.
            $days = $is_header ? $summary['days'] : array_slice( $summary['days'], 0, 1 );
            if ( ! empty( $days ) ) :
                ?>
                <ul class="gwpro-summary-days">
                    <?php foreach ( $days as $day ) : ?>
                        <li>
                            <span class="gwpro-summary-day"><?php echo esc_html( $day['label'] ); ?></span>
                            <span><?php
                                $line = array();
                                if ( $is_header && '' !== $day['condition'] ) {
                                    $line[] = $day['condition'];
                                }
                                if ( '' !== $day['high'] ) {
                                    /* translators: %s: temperature. */
                                    $line[] = sprintf( __( 'High %s', 'global-weather-pro' ), $day['high'] );
                                }
                                if ( '' !== $day['low'] ) {
                                    /* translators: %s: temperature. */
                                    $line[] = sprintf( __( 'Low %s', 'global-weather-pro' ), $day['low'] );
                                }
                                if ( null !== $day['rain'] ) {
                                    /* translators: %d: chance of rain as a percentage. */
                                    $line[] = sprintf( __( '%d%% chance of rain', 'global-weather-pro' ), $day['rain'] );
                                }
                                echo esc_html( implode( ', ', $line ) );
                            ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ( $summary['updated'] instanceof DateTimeImmutable ) : ?>
                <p class="gwpro-summary-updated"><?php
                    $time = sprintf(
                        '<time datetime="%s">%s</time>',
                        esc_attr( $summary['updated']->format( DATE_W3C ) ),
                        esc_html( wp_date( get_option( 'time_format', 'g:i a' ), $summary['updated']->getTimestamp(), $summary['updated']->getTimezone() ) )
                    );
                    /* translators: %s: local time of the reading, e.g. "11:30 am". */
                    printf( esc_html__( 'Updated %s', 'global-weather-pro' ), $time ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $time is escaped above.
                ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
    // Drop the template's indentation between tags; it only adds page weight.
    $html = trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );

    return (string) apply_filters( 'gwpro_server_rendered_summary_html', $html, $widget, $summary );
}

/**
 * Prints a widget's <section> with the server-rendered summary inside it.
 *
 * @param string $widget     'header' or 'sidebar'.
 * @param string $aria_label Accessible name for the section.
 * @param array  $localized  The array handed to the widget script (see
 *                           handle_get_weather_data_and_localize()).
 */
function gwpro_print_widget_section( $widget, $aria_label, $localized ) {
    $inner = '';

    $enabled = (bool) apply_filters( 'gwpro_server_rendered_summary', true, $widget );
    if ( $enabled && is_array( $localized ) && empty( $localized['error'] ) && empty( $localized['unconfigured'] ) && ! empty( $localized['weather'] ) ) {
        // Same theme choice as gwpro_enqueue_theme_styles(): the sidebar has its own setting.
        $settings   = isset( $localized['settings'] ) && is_array( $localized['settings'] ) ? $localized['settings'] : array();
        $theme_key  = ( 'sidebar' === $widget ) ? 'themeModeSidebar' : 'themeMode';
        $theme_mode = isset( $settings[ $theme_key ] ) ? (string) $settings[ $theme_key ] : 'dark-mode';

        $inner = gwpro_render_weather_summary( $widget, gwpro_get_weather_summary( $localized['weather'] ), $theme_mode );
    }

    printf(
        '<section id="weather-widget-container-%1$s" class="weather-widget-container" aria-label="%2$s">%3$s</section>',
        esc_attr( $widget ),
        esc_attr( $aria_label ),
        $inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped in gwpro_render_weather_summary().
    );
}
