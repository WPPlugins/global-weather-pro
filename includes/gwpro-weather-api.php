<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Global Weather Pro - weather data layer.
 *
 * Caching strategy (v2.6.6):
 *
 * Page rendering must never wait on pointforecaster.com. Every endpoint is
 * therefore served from a transient using a "stale-while-revalidate" model:
 *
 *   - Each transient stores { data, fetched } and is kept alive far longer
 *     than its freshness window (the "hard" TTL below).
 *   - If the cached copy is younger than its soft TTL, it is returned as-is.
 *   - If it is older, the stale copy is returned IMMEDIATELY and a one-off
 *     WP-Cron event is scheduled to refresh it in the background.
 *   - Only a completely cold cache performs a blocking request, and that
 *     request uses a short timeout so a slow upstream cannot stall the page.
 *   - Failures are negatively cached, so an upstream outage cannot cause a
 *     fresh round of requests on every single page view.
 *
 * Geocoding (v2.8.1):
 *
 * The geocode result for a location string never changes, so it is looked up
 * once, when the site owner saves the location, and stored permanently in the
 * `gwpro_geocode_store` option. Page loads never make a blocking geocode
 * request. Until a stored result exists (a lookup that failed at save time, a
 * per-block location override, or a site upgrading from an older version),
 * the place name is taken from the `location` block of the hourly forecast
 * response and a lookup is retried in the background. A geocode failure can
 * therefore no longer stop the forecast from rendering.
 */

/**
 * Endpoint definitions. Keyed by slug so scheduled cron events pass a slug
 * rather than a URL (nothing user-supplied ever becomes a fetch target).
 *
 * soft_ttl - how long a response is considered fresh.
 * required - a key that must exist in the decoded JSON for it to be valid.
 */
function gwpro_get_api_endpoints() {
    return array(
        'alerts' => array(
            'path'     => 'alerts',
            'required' => 'alerts',
            // Was MINUTE_IN_SECONDS, which meant a live request roughly every
            // 60 seconds forever on any site with traffic.
            'soft_ttl' => 15 * MINUTE_IN_SECONDS,
            'aqi'      => false,
        ),
        'hourly' => array(
            'path'     => 'forecasthourly',
            'required' => 'forecast',
            'soft_ttl' => 15 * MINUTE_IN_SECONDS,   // was HOUR_IN_SECONDS
            'aqi'      => true,
        ),
        'daily' => array(
            'path'     => 'forecastdaily',
            'required' => 'forecast',
            'soft_ttl' => HOUR_IN_SECONDS,
            'aqi'      => true,
        ),
        'geocode' => array(
            'path'     => 'geocodedata',
            'required' => 'results',
            // Not used on the page-load path any more: geocode results are
            // kept permanently in the gwpro_geocode_store option instead of a
            // transient (see gwpro_get_geocode_data()).
            'soft_ttl' => WEEK_IN_SECONDS,
            'aqi'      => false,
        ),
    );
}

/**
 * Base URL for the data service. Filterable so site owners can point the
 * plugin at their own proxy.
 */
function gwpro_get_api_base_url() {
    return apply_filters( 'gwpro_api_base_url', 'https://www.pointforecaster.com/api/' );
}

/**
 * The site owner's own WeatherAPI key, if they supplied one.
 *
 * A GWPRO_WEATHERAPI_KEY constant in wp-config.php takes precedence over the
 * settings field, so the key can be kept out of the database entirely.
 *
 * @return string Empty when no key is configured.
 */
function gwpro_get_weatherapi_key() {
    if ( defined( 'GWPRO_WEATHERAPI_KEY' ) && '' !== trim( (string) GWPRO_WEATHERAPI_KEY ) ) {
        return trim( (string) GWPRO_WEATHERAPI_KEY );
    }

    return trim( (string) get_option( 'gwpro_weatherapi_key', '' ) );
}

/**
 * The `q` value sent to WeatherAPI. Coordinates from the stored place-name
 * lookup are used when available, because WeatherAPI matches city names but
 * not landmarks or campuses such as "University of Florida".
 */
function gwpro_weatherapi_query( $location ) {
    $geocode = gwpro_get_stored_geocode( $location );
    $first   = is_array( $geocode ) && isset( $geocode['results'][0] ) ? $geocode['results'][0] : array();

    if ( isset( $first['lat'], $first['lon'] ) && is_numeric( $first['lat'] ) && is_numeric( $first['lon'] ) ) {
        return round( (float) $first['lat'], 4 ) . ',' . round( (float) $first['lon'], 4 );
    }

    return (string) $location;
}

/**
 * Builds a direct WeatherAPI request URL when the site owner has their own
 * key. Returns null for everything else, which then goes through the Global
 * Weather Pro service as before. The place-name lookup always uses the
 * service: it runs only when the location is saved, so it costs nothing on
 * page loads.
 *
 * The responses are WeatherAPI's own, which is the same shape the service
 * passes through, so the widget scripts need no changes.
 *
 * @return string|null
 */
function gwpro_get_direct_request_url( $slug, $location ) {
    $key = gwpro_get_weatherapi_key();
    if ( '' === $key ) {
        return null;
    }

    $base = 'https://api.weatherapi.com/v1/';
    $q    = gwpro_weatherapi_query( $location );

    switch ( $slug ) {
        case 'hourly':
            // The hourly strip shows the next 24 hours, which crosses midnight.
            $days = (int) apply_filters( 'gwpro_weatherapi_days', 2, $slug );
            return add_query_arg( array( 'key' => $key, 'q' => $q, 'days' => $days, 'aqi' => 'yes', 'alerts' => 'no' ), $base . 'forecast.json' );

        case 'daily':
            // Free WeatherAPI plans return at most 3 days; the 7-day strip
            // shows however many days come back.
            $days = (int) apply_filters( 'gwpro_weatherapi_days', 7, $slug );
            return add_query_arg( array( 'key' => $key, 'q' => $q, 'days' => $days, 'aqi' => 'yes', 'alerts' => 'no' ), $base . 'forecast.json' );

        case 'alerts':
            return add_query_arg( array( 'key' => $key, 'q' => $q ), $base . 'alerts.json' );
    }

    return null;
}

/**
 * Records (or clears) a problem with the site owner's WeatherAPI key, so the
 * settings screen can explain why forecasts stopped instead of failing silently.
 */
function gwpro_set_weatherapi_key_error( $message ) {
    if ( '' === $message ) {
        delete_option( 'gwpro_weatherapi_key_error' );
        return;
    }

    update_option( 'gwpro_weatherapi_key_error', array( 'message' => $message, 'time' => time() ), false );
}

/**
 * Turns a WeatherAPI error response into a plain-language message, or ''
 * when the error is not about the key itself.
 *
 * Codes: https://www.weatherapi.com/docs/#intro-error-codes
 */
function gwpro_describe_weatherapi_key_error( $response_body ) {
    $decoded = json_decode( (string) $response_body, true );
    $code    = isset( $decoded['error']['code'] ) ? (int) $decoded['error']['code'] : 0;

    switch ( $code ) {
        case 1002:
        case 2006:
            return __( 'WeatherAPI did not accept the API key. Check that it was copied correctly.', 'global-weather-pro' );
        case 2007:
            return __( 'The WeatherAPI key has used up its monthly call quota.', 'global-weather-pro' );
        case 2008:
            return __( 'The WeatherAPI key has been disabled by WeatherAPI.', 'global-weather-pro' );
        case 2009:
            return __( 'The WeatherAPI plan for this key does not include this data.', 'global-weather-pro' );
    }

    return '';
}

/**
 * Checks a key with one small request before it is saved.
 *
 * @return true|WP_Error True when the key works, or when WeatherAPI could not
 *                       be reached (the key is then saved unverified).
 */
function gwpro_validate_weatherapi_key( $key ) {
    $response = wp_remote_get(
        add_query_arg( array( 'key' => $key, 'q' => 'London' ), 'https://api.weatherapi.com/v1/current.json' ),
        array( 'timeout' => 10 )
    );

    if ( is_wp_error( $response ) ) {
        return true;
    }

    if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
        return true;
    }

    $message = gwpro_describe_weatherapi_key_error( wp_remote_retrieve_body( $response ) );

    return new WP_Error( 'gwpro_bad_key', '' !== $message ? $message : __( 'WeatherAPI rejected the API key.', 'global-weather-pro' ) );
}

/**
 * How long a blocking (cold-cache) request may take. Kept short deliberately:
 * this is the only path that can delay a page render.
 */
function gwpro_get_request_timeout() {
    return (int) apply_filters( 'gwpro_request_timeout', 5 );
}

/**
 * Shared time budget for every blocking request made while one page renders.
 *
 * A cold cache needs up to three endpoints (alerts, hourly, daily). They used
 * to run one after another with 5 seconds each, so a hanging upstream could
 * hold a visitor's page for 15 seconds. Now the requests share one budget
 * (gwpro_request_timeout, 5 seconds by default), and once a request fails at
 * the network level the rest of this page view stops asking: the upstream is
 * almost certainly down for all of them.
 *
 * @param string $action 'remaining' (seconds left, 0 when spent), 'start',
 *                       'trip' (network failure seen) or 'reset' (tests).
 * @return int
 */
function gwpro_request_budget( $action = 'remaining' ) {
    static $deadline = null;
    static $tripped  = false;

    switch ( $action ) {
        case 'reset':
            $deadline = null;
            $tripped  = false;
            return 0;
        case 'trip':
            $tripped = true;
            return 0;
        case 'tripped':
            return $tripped ? 1 : 0;
        case 'start':
            if ( null === $deadline ) {
                $deadline = microtime( true ) + max( 1, gwpro_get_request_timeout() );
            }
            return 0;
    }

    if ( $tripped ) {
        return 0;
    }
    if ( null === $deadline ) {
        return max( 1, gwpro_get_request_timeout() );
    }
    $left = $deadline - microtime( true );
    return $left > 0 ? (int) ceil( $left ) : 0;
}

/**
 * Timeout for requests nobody is waiting on: WP-Cron refreshes and the
 * lookup made when the site owner saves a location. A slow upstream can be
 * given much longer here without delaying any visitor's page.
 */
function gwpro_get_background_timeout() {
    return (int) apply_filters( 'gwpro_background_request_timeout', 20 );
}

/**
 * Transient key for a given endpoint + location.
 */
function gwpro_transient_key( $slug, $location ) {
    return 'gwpro_v3_' . $slug . '_' . md5( (string) $location );
}

/**
 * Performs the actual HTTP request and stores the result.
 *
 * @param string   $slug     Endpoint slug from gwpro_get_api_endpoints().
 * @param string   $location Location string.
 * @param int|null $timeout  Request timeout in seconds. Null uses the short
 *                           page-load timeout.
 * @return array|WP_Error Decoded response body, or WP_Error on failure.
 */
function gwpro_fetch_endpoint( $slug, $location, $timeout = null ) {
    $endpoints = gwpro_get_api_endpoints();
    if ( ! isset( $endpoints[ $slug ] ) ) {
        return new WP_Error( 'gwpro_bad_endpoint', 'Unknown endpoint slug.' );
    }

    $config    = $endpoints[ $slug ];
    $query     = array( 'location' => $location );
    if ( ! empty( $config['aqi'] ) ) {
        $query['aqi'] = 'yes';
    }

    $direct_url  = gwpro_get_direct_request_url( $slug, $location );
    $is_direct   = null !== $direct_url;
    $request_url = $is_direct ? $direct_url : add_query_arg( $query, gwpro_get_api_base_url() . $config['path'] . '/' );

    // Says which source failed in the log. Never the URL itself: with a
    // site owner's key, the URL contains that key.
    $source = $is_direct ? ' (WeatherAPI, own key)' : '';

    // Page-load requests (no explicit timeout) draw on the shared budget.
    $is_page_load = null === $timeout;
    if ( $is_page_load ) {
        gwpro_request_budget( 'start' );
        $timeout = gwpro_request_budget( 'remaining' );
        if ( $timeout < 1 ) {
            // The upstream already failed at the network level on this page
            // view: back this endpoint off too, so the next visitor is not
            // made to wait on it either. (A budget merely used up by slow but
            // successful requests is not a failure, so it is not backed off.)
            if ( gwpro_request_budget( 'tripped' ) ) {
                gwpro_mark_endpoint_failed( $slug, $location );
            }
            return new WP_Error( 'api_budget', 'Skipped: the weather data service did not answer in time for this page.' );
        }
    }

    $response = wp_remote_get( $request_url, array(
        'timeout' => (int) $timeout,
    ) );

    if ( is_wp_error( $response ) ) {
        if ( $is_page_load ) {
            gwpro_request_budget( 'trip' );
        }
        gwpro_log_failure( $slug . $source, $location, str_replace( $request_url, '[request URL]', $response->get_error_message() ) );
        gwpro_mark_endpoint_failed( $slug, $location );
        return new WP_Error(
            'api_network_error',
            'Could not connect to the weather data service.',
            $response->get_error_message()
        );
    }

    $response_code = wp_remote_retrieve_response_code( $response );
    $response_body = wp_remote_retrieve_body( $response );

    if ( 200 !== $response_code || empty( $response_body ) ) {
        // Alerts are excluded: free plans may not include them, and the
        // widget already treats missing alerts as "no active alerts".
        if ( $is_direct && 'alerts' !== $slug ) {
            $key_problem = gwpro_describe_weatherapi_key_error( $response_body );
            if ( '' !== $key_problem ) {
                gwpro_set_weatherapi_key_error( $key_problem );
            }
        }
        gwpro_log_failure( $slug . $source, $location, 'HTTP ' . $response_code . ( empty( $response_body ) ? ' with an empty body' : ': ' . substr( $response_body, 0, 300 ) ) );
        gwpro_mark_endpoint_failed( $slug, $location );
        return new WP_Error(
            'api_error',
            'The weather data service returned an error (HTTP ' . $response_code . ').',
            $response_body
        );
    }

    $weather_data = json_decode( $response_body, true );

    if ( is_null( $weather_data ) || ! isset( $weather_data[ $config['required'] ] ) ) {
        gwpro_log_failure( $slug . $source, $location, 'response had no "' . $config['required'] . '" key: ' . substr( $response_body, 0, 300 ) );
        gwpro_mark_endpoint_failed( $slug, $location );
        return new WP_Error(
            'invalid_data',
            'The weather data service response format was invalid.',
            $response_body
        );
    }

    // An empty result list means the service could not place the location.
    // Storing it would leave the widgets with no place name at all.
    if ( 'geocode' === $slug && empty( $weather_data['results'][0] ) ) {
        gwpro_log_failure( $slug, $location, 'no matching place was found' );
        gwpro_mark_endpoint_failed( $slug, $location );
        return new WP_Error( 'gwpro_geocode_no_match', 'The location could not be found.' );
    }

    // Geocode results never go stale, so they are kept in an option rather
    // than a transient that can expire or be evicted by an object cache flush.
    if ( 'geocode' === $slug ) {
        gwpro_store_geocode( $location, $weather_data );
        delete_transient( gwpro_failure_key( $slug, $location ) );
        return $weather_data;
    }

    // A working request clears any earlier warning about the key.
    if ( $is_direct && get_option( 'gwpro_weatherapi_key_error' ) ) {
        gwpro_set_weatherapi_key_error( '' );
    }

    // Store the payload with its fetch time. The hard TTL is much longer than
    // the soft TTL so that stale-but-usable data survives an upstream outage.
    $hard_ttl = max( $config['soft_ttl'] * 12, DAY_IN_SECONDS );

    set_transient(
        gwpro_transient_key( $slug, $location ),
        array(
            'data'    => $weather_data,
            'fetched' => time(),
        ),
        $hard_ttl
    );

    // A success clears any outstanding failure backoff.
    delete_transient( gwpro_failure_key( $slug, $location ) );

    return $weather_data;
}

/**
 * Writes the reason a request failed to debug.log when WP_DEBUG_LOG is on.
 *
 * Every failure path below previously returned a WP_Error that nothing ever
 * read, so "Could not load weather data." gave no clue whether the upstream
 * timed out, returned an HTTP error, or sent an unexpected body.
 */
function gwpro_log_failure( $slug, $location, $reason ) {
    if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        error_log( sprintf( '[Global Weather Pro] %s request for "%s" failed: %s', $slug, $location, $reason ) );
    }
}

/**
 * Negative-cache key.
 */
function gwpro_failure_key( $slug, $location ) {
    return 'gwpro_fail_' . $slug . '_' . md5( (string) $location );
}

/**
 * Records a failed request so the next few page views do not retry.
 */
function gwpro_mark_endpoint_failed( $slug, $location ) {
    $backoff = (int) apply_filters( 'gwpro_failure_backoff', 5 * MINUTE_IN_SECONDS );
    set_transient( gwpro_failure_key( $slug, $location ), 1, $backoff );
}

/**
 * True when this endpoint failed recently and should not be retried yet.
 */
function gwpro_endpoint_in_backoff( $slug, $location ) {
    return (bool) get_transient( gwpro_failure_key( $slug, $location ) );
}

/**
 * Queues a background refresh, guarded so concurrent page views do not
 * schedule a stampede of duplicate events.
 */
function gwpro_schedule_refresh( $slug, $location ) {
    $lock_key = 'gwpro_lock_' . $slug . '_' . md5( (string) $location );

    if ( get_transient( $lock_key ) ) {
        return;
    }

    // Lock for long enough that the cron event has time to run.
    set_transient( $lock_key, 1, 5 * MINUTE_IN_SECONDS );

    $args = array( $slug, $location );

    if ( ! wp_next_scheduled( 'gwpro_refresh_endpoint', $args ) ) {
        wp_schedule_single_event( time() + 1, 'gwpro_refresh_endpoint', $args );
    }
}

/**
 * Cron callback: refreshes one endpoint out of band.
 */
function gwpro_do_scheduled_refresh( $slug, $location ) {
    $endpoints = gwpro_get_api_endpoints();
    if ( ! isset( $endpoints[ $slug ] ) ) {
        return;
    }

    gwpro_fetch_endpoint( $slug, $location, gwpro_get_background_timeout() );
    delete_transient( 'gwpro_lock_' . $slug . '_' . md5( (string) $location ) );
}
add_action( 'gwpro_refresh_endpoint', 'gwpro_do_scheduled_refresh', 10, 2 );

/**
 * Returns weather data for one endpoint, never blocking on a warm cache.
 *
 * @return array|WP_Error
 */
function gwpro_get_endpoint_data( $slug, $location ) {
    // Memoize per request so two widgets on one page share a single lookup.
    static $memo = array();

    $memo_key = $slug . '|' . $location;
    if ( isset( $memo[ $memo_key ] ) ) {
        return $memo[ $memo_key ];
    }

    $endpoints = gwpro_get_api_endpoints();
    if ( ! isset( $endpoints[ $slug ] ) ) {
        return new WP_Error( 'gwpro_bad_endpoint', 'Unknown endpoint slug.' );
    }

    $config = $endpoints[ $slug ];
    $cached = get_transient( gwpro_transient_key( $slug, $location ) );

    if ( is_array( $cached ) && isset( $cached['data'], $cached['fetched'] ) ) {
        $age = time() - (int) $cached['fetched'];

        // Stale but usable: serve it now, refresh in the background.
        if ( $age >= $config['soft_ttl'] && ! gwpro_endpoint_in_backoff( $slug, $location ) ) {
            gwpro_schedule_refresh( $slug, $location );
        }

        $memo[ $memo_key ] = $cached['data'];
        return $memo[ $memo_key ];
    }

    // Cold cache and the upstream is known to be failing: do not stall the page.
    if ( gwpro_endpoint_in_backoff( $slug, $location ) ) {
        $memo[ $memo_key ] = new WP_Error( 'api_backoff', 'Weather data is temporarily unavailable.' );
        return $memo[ $memo_key ];
    }

    // Genuinely cold cache. This is the only blocking path.
    $memo[ $memo_key ] = gwpro_fetch_endpoint( $slug, $location );
    return $memo[ $memo_key ];
}

/**
 * Most entries the geocode store keeps. Each distinct location (the saved
 * one plus any per-block overrides) uses one; the oldest is dropped first.
 */
function gwpro_geocode_store_limit() {
    return (int) apply_filters( 'gwpro_geocode_store_limit', 20 );
}

/**
 * Saves a successful geocode result for a location.
 */
function gwpro_store_geocode( $location, $data ) {
    $store = get_option( 'gwpro_geocode_store', array() );
    if ( ! is_array( $store ) ) {
        $store = array();
    }

    $key = md5( (string) $location );
    unset( $store[ $key ] ); // Re-adding moves it to the end (newest).
    $store[ $key ] = array(
        'location' => (string) $location,
        'data'     => $data,
        'fetched'  => time(),
    );

    while ( count( $store ) > max( 1, gwpro_geocode_store_limit() ) ) {
        array_shift( $store );
    }

    // Not autoloaded: it is only needed on pages that show a widget.
    update_option( 'gwpro_geocode_store', $store, false );
}

/**
 * Returns the stored geocode result for a location, or null.
 */
function gwpro_get_stored_geocode( $location ) {
    $store = get_option( 'gwpro_geocode_store', array() );
    $key   = md5( (string) $location );

    if ( is_array( $store ) && isset( $store[ $key ]['data'] ) ) {
        return $store[ $key ]['data'];
    }

    // Sites upgrading from 2.8.0 or earlier may still hold a geocode result
    // in the old transient. Move it into the store instead of looking it up again.
    $legacy = get_transient( gwpro_transient_key( 'geocode', $location ) );
    if ( is_array( $legacy ) && ! empty( $legacy['data']['results'][0] ) ) {
        gwpro_store_geocode( $location, $legacy['data'] );
        delete_transient( gwpro_transient_key( 'geocode', $location ) );
        return $legacy['data'];
    }

    return null;
}

/**
 * Removes a location's stored geocode result.
 */
function gwpro_forget_geocode( $location ) {
    $store = get_option( 'gwpro_geocode_store', array() );
    $key   = md5( (string) $location );

    if ( is_array( $store ) && isset( $store[ $key ] ) ) {
        unset( $store[ $key ] );
        update_option( 'gwpro_geocode_store', $store, false );
    }
}

/**
 * Two-letter codes for the country names WeatherAPI returns, used only for the
 * fallback place name. Countries not listed show their full name instead.
 */
function gwpro_country_name_to_code( $country ) {
    $codes = array(
        'United States of America' => 'US',
        'USA'                      => 'US',
        'United States'            => 'US',
        'Canada'                   => 'CA',
        'Mexico'                   => 'MX',
        'United Kingdom'           => 'GB',
        'Ireland'                  => 'IE',
        'Australia'                => 'AU',
        'New Zealand'              => 'NZ',
        'Germany'                  => 'DE',
        'France'                   => 'FR',
        'Spain'                    => 'ES',
        'Portugal'                 => 'PT',
        'Italy'                    => 'IT',
        'Netherlands'              => 'NL',
        'Belgium'                  => 'BE',
        'Switzerland'              => 'CH',
        'Austria'                  => 'AT',
        'Sweden'                   => 'SE',
        'Norway'                   => 'NO',
        'Denmark'                  => 'DK',
        'Finland'                  => 'FI',
        'Poland'                   => 'PL',
        'Greece'                   => 'GR',
        'Turkey'                   => 'TR',
        'India'                    => 'IN',
        'Pakistan'                 => 'PK',
        'China'                    => 'CN',
        'Japan'                    => 'JP',
        'South Korea'              => 'KR',
        'Philippines'              => 'PH',
        'Indonesia'                => 'ID',
        'Singapore'                => 'SG',
        'Brazil'                   => 'BR',
        'Argentina'                => 'AR',
        'Colombia'                 => 'CO',
        'Chile'                    => 'CL',
        'South Africa'             => 'ZA',
        'Nigeria'                  => 'NG',
        'Kenya'                    => 'KE',
        'Egypt'                    => 'EG',
        'Jamaica'                  => 'JM',
        'Puerto Rico'              => 'PR',
    );

    $country = trim( (string) $country );
    return isset( $codes[ $country ] ) ? $codes[ $country ] : $country;
}

/**
 * Builds a geocode-shaped result from the `location` block of a WeatherAPI
 * forecast response, so the widgets can show a place name without a lookup.
 *
 * Produces the same fields the widget scripts read: results[0].formatted
 * (whose last comma-separated part is replaced by country_code on display),
 * country_code, state and state_code.
 */
function gwpro_build_fallback_geocode( $location, $forecast ) {
    $loc     = ( is_array( $forecast ) && isset( $forecast['location'] ) && is_array( $forecast['location'] ) ) ? $forecast['location'] : array();
    $name    = isset( $loc['name'] ) ? trim( (string) $loc['name'] ) : '';
    $region  = isset( $loc['region'] ) ? trim( (string) $loc['region'] ) : '';
    $country = isset( $loc['country'] ) ? trim( (string) $loc['country'] ) : '';

    if ( '' === $name ) {
        $name = (string) $location;
    }

    $parts = array_values( array_filter( array( $name, $region, $country ), 'strlen' ) );
    // The widgets drop the last part and append the country code, so make sure
    // there is always a final part for them to drop.
    if ( '' === $country ) {
        $parts[] = '';
    }

    return array(
        'results' => array(
            array(
                'formatted'    => implode( ', ', $parts ),
                'country_code' => '' === $country ? '' : gwpro_country_name_to_code( $country ),
                'state'        => $region,
                'state_code'   => $region,
            ),
        ),
        'gwpro_fallback' => true,
    );
}

/**
 * Returns geocode data for a location without ever blocking the page.
 *
 * @param string         $location Location string.
 * @param array|WP_Error $forecast Hourly forecast response, used for the fallback.
 * @return array|WP_Error
 */
function gwpro_get_geocode_data( $location, $forecast ) {
    $stored = gwpro_get_stored_geocode( $location );
    if ( null !== $stored ) {
        return $stored;
    }

    // No stored result yet: look it up in the background (rate limited by the
    // same lock and failure backoff as the other endpoints) and show the place
    // name from the forecast in the meantime.
    if ( ! gwpro_endpoint_in_backoff( 'geocode', $location ) ) {
        gwpro_schedule_refresh( 'geocode', $location );
    }

    if ( is_wp_error( $forecast ) ) {
        return $forecast;
    }

    return gwpro_build_fallback_geocode( $location, $forecast );
}

/**
 * Field whitelist for the forecast data printed into the page.
 *
 * WeatherAPI responses carry far more than the widgets read (radiation,
 * dew point, pressure, every pollutant...), and the 7-day response also holds
 * 168 hourly objects nobody displays. Everything the widget scripts
 * (js/weatherApiAdapter.js) and the server summary (includes/gwpro-summary.php)
 * read is kept; the rest is dropped before the data goes into the page.
 *
 * @return array
 */
function gwpro_forecast_whitelist() {
    // The icon URL is not needed: the widgets use bundled SVGs.
    $condition = array( 'code', 'text' );
    return array(
        'current' => array( 'temp_f', 'temp_c', 'feelslike_f', 'feelslike_c', 'gust_mph', 'gust_kph', 'wind_mph', 'wind_kph',
            'cloud', 'is_day', 'vis_miles', 'vis_km', 'precip_in', 'precip_mm', 'humidity', 'uv', 'last_updated', 'last_updated_epoch' ),
        'day'     => array( 'maxtemp_f', 'maxtemp_c', 'mintemp_f', 'mintemp_c', 'avgtemp_f', 'avgtemp_c', 'daily_chance_of_rain',
            'totalprecip_in', 'totalprecip_mm', 'totalsnow_cm', 'avgvis_miles', 'avgvis_km', 'avghumidity', 'uv', 'maxwind_mph', 'maxwind_kph' ),
        'hour'    => array( 'time', 'time_epoch', 'temp_f', 'temp_c', 'feelslike_f', 'feelslike_c', 'chance_of_rain', 'precip_in',
            'precip_mm', 'snow_cm', 'humidity', 'cloud', 'vis_miles', 'vis_km', 'uv', 'wind_mph', 'wind_kph', 'gust_mph', 'gust_kph', 'is_day' ),
        'astro'     => array( 'sunrise', 'sunset' ),
        'condition' => $condition,
    );
}

/**
 * Keeps only the whitelisted keys of one array, plus a trimmed condition and
 * the US EPA air quality index when present.
 */
function gwpro_pick_fields( $item, $keys ) {
    if ( ! is_array( $item ) ) {
        return $item;
    }
    $out = array_intersect_key( $item, array_flip( $keys ) );
    if ( isset( $item['condition'] ) && is_array( $item['condition'] ) ) {
        $out['condition'] = array_intersect_key( $item['condition'], array_flip( gwpro_forecast_whitelist()['condition'] ) );
    }
    if ( isset( $item['air_quality']['us-epa-index'] ) ) {
        $out['air_quality'] = array( 'us-epa-index' => $item['air_quality']['us-epa-index'] );
    }
    return $out;
}

/**
 * Trims a WeatherAPI forecast response to what the widgets use.
 *
 * @param array|WP_Error $forecast   Forecast response.
 * @param bool           $keep_hours Whether the hourly arrays are needed
 *                                   (true for the hourly response, false for
 *                                   the 7-day one).
 * @return array|WP_Error
 */
function gwpro_trim_forecast( $forecast, $keep_hours ) {
    if ( ! is_array( $forecast ) ) {
        return $forecast;
    }
    $w   = gwpro_forecast_whitelist();
    $out = array();

    if ( isset( $forecast['location'] ) ) {
        $out['location'] = $forecast['location'];
    }
    if ( isset( $forecast['current'] ) ) {
        $out['current'] = gwpro_pick_fields( $forecast['current'], $w['current'] );
    }

    $days = isset( $forecast['forecast']['forecastday'] ) && is_array( $forecast['forecast']['forecastday'] ) ? $forecast['forecast']['forecastday'] : array();
    $out['forecast'] = array( 'forecastday' => array() );
    foreach ( $days as $fd ) {
        $day = array(
            'date'       => isset( $fd['date'] ) ? $fd['date'] : '',
            'date_epoch' => isset( $fd['date_epoch'] ) ? $fd['date_epoch'] : 0,
            'day'        => gwpro_pick_fields( isset( $fd['day'] ) ? $fd['day'] : array(), $w['day'] ),
            'astro'      => array_intersect_key( isset( $fd['astro'] ) && is_array( $fd['astro'] ) ? $fd['astro'] : array(), array_flip( $w['astro'] ) ),
        );
        if ( $keep_hours ) {
            $day['hour'] = array();
            foreach ( isset( $fd['hour'] ) && is_array( $fd['hour'] ) ? $fd['hour'] : array() as $h ) {
                $day['hour'][] = gwpro_pick_fields( $h, $w['hour'] );
            }
        }
        $out['forecast']['forecastday'][] = $day;
    }

    return (array) apply_filters( 'gwpro_trimmed_forecast', $out, $forecast, $keep_hours );
}

/**
 * Global JavaScript variable that carries one widget's data.
 *
 * Each widget gets its own, so a header and a sidebar on the same page (or a
 * block with its own location override) no longer overwrite each other's
 * `var gwpro`.
 */
function gwpro_js_object_name( $script_handle ) {
    if ( 'gwpro-sidebar-widget-js' === $script_handle ) {
        return 'gwproSidebar';
    }
    if ( 'gwpro-header-widget-js' === $script_handle ) {
        return 'gwproHeader';
    }
    return 'gwpro';
}

/**
 * Fetches weather data and localizes it along with settings for a script.
 *
 * @param string $script_handle The handle of the script to localize.
 * @param array  $settings      Settings data (location, themeMode, pluginUrl...).
 * @return array The data handed to the script, so the caller can also render
 *               a server-side summary of it (see includes/gwpro-summary.php).
 */
function handle_get_weather_data_and_localize( $script_handle, $settings = array() ) {
    $gwpro_location = isset( $settings['location'] ) ? trim( (string) $settings['location'] ) : '';

    // No location configured yet. Do not invent one and do not call the API:
    // the widget renders a neutral "set a location" prompt instead of showing
    // a real place the site owner never chose.
    if ( '' === $gwpro_location ) {
        $unconfigured = array(
            'weather'      => false,
            'settings'     => $settings,
            'error'        => false,
            'unconfigured' => true,
        );
        wp_localize_script( $script_handle, gwpro_js_object_name( $script_handle ), $unconfigured );
        return $unconfigured;
    }

    // NOTE: WeatherAPI returns both metric and imperial values in one response,
    // so there is no separate request per unit system. The Imperial/Metric keys
    // below are kept for backward compatibility with the front-end JS and point
    // at the same payload.
    $alertsWeatherData = gwpro_get_endpoint_data( 'alerts', $gwpro_location );
    $hourlyWeatherData = gwpro_get_endpoint_data( 'hourly', $gwpro_location );
    $dailyWeatherData  = gwpro_get_endpoint_data( 'daily', $gwpro_location );
    $geocodeData       = gwpro_get_geocode_data( $gwpro_location, $hourlyWeatherData );

    // Alerts are non-essential: a site with no active alerts should still show
    // a working forecast, so an alerts failure degrades to "no alerts".
    if ( is_wp_error( $alertsWeatherData ) ) {
        $alertsWeatherData = array( 'alerts' => array() );
    }

    // Geocode data can no longer fail on its own: without a stored result it
    // falls back to the forecast's place name, and it is only an error when the
    // hourly forecast it falls back to is an error as well.
    $has_error = is_wp_error( $hourlyWeatherData )
        || is_wp_error( $dailyWeatherData )
        || is_wp_error( $geocodeData );

    // The weather data is printed into the page itself, so a page cache stores
    // whatever state the data was in when the page was generated. Without this,
    // one failed request can leave a cached "Could not load weather data." page
    // being served long after the upstream has recovered.
    if ( $has_error ) {
        gwpro_prevent_page_caching();
    }

    // Each forecast is printed once (WeatherAPI responses hold both unit
    // systems), trimmed to the fields the widgets read.
    $data_to_localize = array(
        'unconfigured' => false,
        'weather'  => $has_error ? false : array(
            'alertsWeatherData' => $alertsWeatherData,
            'hourlyWeatherData' => gwpro_trim_forecast( $hourlyWeatherData, true ),
            'dailyWeatherData'  => gwpro_trim_forecast( $dailyWeatherData, false ),
            'geocodeData'       => $geocodeData,
        ),
        'settings' => $settings,
        'error'    => $has_error,
    );

    wp_localize_script( $script_handle, gwpro_js_object_name( $script_handle ), $data_to_localize );

    return $data_to_localize;
}

/**
 * Asks page caching plugins not to store the current page.
 *
 * DONOTCACHEPAGE is honored by WP Super Cache, W3 Total Cache, WP Rocket,
 * LiteSpeed Cache and most others; LiteSpeed and WP Fastest Cache also get
 * their own hooks. Headers are only sent if output has not started yet.
 */
function gwpro_prevent_page_caching() {
    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }

    do_action( 'litespeed_control_set_nocache', 'Global Weather Pro: weather data unavailable' );

    if ( ! headers_sent() ) {
        nocache_headers();
    }
}

function gwpro_warm_cache() {
    $location = trim( (string) get_option( 'gwpro_location', '' ) );

    // Nothing to warm until the site owner has chosen a location.
    if ( '' === $location ) {
        return;
    }

    $endpoints = gwpro_get_api_endpoints();

    foreach ( $endpoints as $slug => $config ) {
        // A stored geocode result never needs refreshing.
        if ( 'geocode' === $slug ) {
            if ( null === gwpro_get_stored_geocode( $location ) ) {
                gwpro_fetch_endpoint( $slug, $location, gwpro_get_background_timeout() );
            }
            continue;
        }

        // Skip anything still inside its freshness window, so the 15-minute
        // schedule only refetches what has actually gone stale.
        $cached = get_transient( gwpro_transient_key( $slug, $location ) );
        if ( is_array( $cached ) && isset( $cached['fetched'] )
            && ( time() - (int) $cached['fetched'] ) < $config['soft_ttl'] ) {
            continue;
        }

        // Nobody is waiting on this request, so it can afford a longer timeout.
        gwpro_fetch_endpoint( $slug, $location, gwpro_get_background_timeout() );
    }
}
add_action( 'gwpro_warm_cache_event', 'gwpro_warm_cache' );

add_filter( 'cron_schedules', 'gwpro_add_cron_interval' );
function gwpro_add_cron_interval( $schedules ) {
    $schedules['gwpro_15min'] = array(
        'interval' => 15 * MINUTE_IN_SECONDS,
        'display'  => __( 'Every 15 minutes', 'global-weather-pro' ),
    );
    return $schedules;
}

/**
 * Registers the recurring warm-up. Safe to call on every load. Sites that
 * still have the old hourly schedule are moved to the 15-minute one.
 */
function gwpro_maybe_schedule_warm_cache() {
    if ( 'gwpro_15min' !== wp_get_schedule( 'gwpro_warm_cache_event' ) ) {
        wp_clear_scheduled_hook( 'gwpro_warm_cache_event' );
        wp_schedule_event( time() + 60, 'gwpro_15min', 'gwpro_warm_cache_event' );
    }
}
add_action( 'init', 'gwpro_maybe_schedule_warm_cache' );

/**
 * Clears cached responses when the location changes, so a new location is not
 * masked by stale data for the old one.
 */
function gwpro_flush_location_cache( $old_value, $new_value ) {
    if ( $old_value === $new_value ) {
        return;
    }

    foreach ( array_keys( gwpro_get_api_endpoints() ) as $slug ) {
        delete_transient( gwpro_transient_key( $slug, $old_value ) );
        delete_transient( gwpro_failure_key( $slug, $old_value ) );
        delete_transient( gwpro_transient_key( $slug, $new_value ) );
        delete_transient( gwpro_failure_key( $slug, $new_value ) );
    }

    // The old location's place name is no longer needed. The new location's
    // is kept if it was already stored, since it cannot have changed.
    if ( '' !== trim( (string) $old_value ) ) {
        gwpro_forget_geocode( $old_value );
    }

    // Populate the new location immediately, in the admin request where the
    // owner is already waiting, rather than in a visitor's page view. This is
    // where the geocode lookup happens, with the longer background timeout.
    gwpro_warm_cache();

    gwpro_report_geocode_result( $new_value );
}
add_action( 'update_option_gwpro_location', 'gwpro_flush_location_cache', 10, 2 );

/**
 * The very first save of a location creates the option rather than updating
 * it, which fires add_option_* instead of update_option_*. Without this the
 * first location a site owner ever saved was not looked up or warmed at all.
 */
function gwpro_location_added( $option, $value ) {
    gwpro_flush_location_cache( '', $value );
}
add_action( 'add_option_gwpro_location', 'gwpro_location_added', 10, 2 );

/**
 * Tells the site owner, on the settings screen, if the place name lookup
 * failed when they saved. The forecast still works in that case.
 */
function gwpro_report_geocode_result( $location ) {
    $location = trim( (string) $location );
    if ( '' === $location || null !== gwpro_get_stored_geocode( $location ) || ! function_exists( 'add_settings_error' ) ) {
        return;
    }

    add_settings_error(
        'gwpro_location',
        'gwpro_geocode_failed',
        __( 'Location saved. The place name lookup did not respond in time, so the widgets will use the place name from the forecast for now and retry the lookup in the background.', 'global-weather-pro' ),
        'warning'
    );
}

/**
 * Adding, changing or removing the WeatherAPI key switches where forecasts
 * come from, so cached forecasts are refreshed straight away rather than when
 * they next go stale. The stored place name is kept: it does not depend on
 * the data source.
 */
function gwpro_weatherapi_key_changed( $old_value = '', $new_value = '' ) {
    if ( func_num_args() >= 2 && $old_value === $new_value ) {
        return;
    }

    gwpro_set_weatherapi_key_error( '' );

    $location = trim( (string) get_option( 'gwpro_location', '' ) );
    if ( '' === $location ) {
        return;
    }

    foreach ( array_keys( gwpro_get_api_endpoints() ) as $slug ) {
        if ( 'geocode' === $slug ) {
            continue;
        }
        delete_transient( gwpro_transient_key( $slug, $location ) );
        delete_transient( gwpro_failure_key( $slug, $location ) );
    }

    gwpro_warm_cache();
}
add_action( 'update_option_gwpro_weatherapi_key', 'gwpro_weatherapi_key_changed', 10, 2 );
add_action( 'add_option_gwpro_weatherapi_key', function () { gwpro_weatherapi_key_changed(); } );
add_action( 'delete_option_gwpro_weatherapi_key', function () { gwpro_weatherapi_key_changed(); } );
