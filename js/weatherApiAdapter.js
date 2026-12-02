/**
 * Global Weather Pro - WeatherAPI Adapter
 * --------------------------------------------------
 * The widgets in this plugin were originally written against the Weatherbit
 * response shape (flat `data[]` arrays, numeric `weather.code`, Weatherbit icon
 * strings, UNIX `sunrise_ts`/`sunset_ts`, etc.).
 *
 * The backend now returns WeatherAPI (weatherapi.com) responses. Rather than
 * rewrite every field access scattered across the widgets, this adapter
 * normalizes a WeatherAPI payload back into the Weatherbit-shaped objects the
 * rest of the code already expects. This keeps the conversion centralized and
 * the rendering / icon / unit-toggle logic untouched.
 *
 * Loaded before headerGlobals.js and sidebarGlobals.js, so every function here
 * is available globally to both widgets and the forecast modules.
 */

/* ------------------------------------------------------------------------ */
/* Translation and locale helpers.                                           */
/*                                                                           */
/* `gwproI18n` is localized from PHP (gwpro_get_js_i18n()), so every string  */
/* goes through the plugin's text domain. The English fallbacks keep the     */
/* widgets working if the object is ever missing.                            */
/* ------------------------------------------------------------------------ */

function gwproI18nData() {
  return typeof gwproI18n !== "undefined" && gwproI18n ? gwproI18n : {}
}

/** Translated string, raw (for textContent / attributes set via DOM APIs). */
function gwproT(key, fallback) {
  const strings = gwproI18nData().strings || {}
  const value = strings[key]
  return typeof value === "string" && value !== "" ? value : fallback
}

/** Translated string, HTML-escaped (for template literals fed to innerHTML). */
function gwproTe(key, fallback) {
  return gwproEscapeHtml(gwproT(key, fallback))
}

/** Minimal sprintf for %s / %d and positional %1$s placeholders. */
function gwproSprintf(format, ...args) {
  let next = 0
  return String(format).replace(/%(?:(\d+)\$)?([sd])/g, (match, position, type) => {
    const value = args[position ? Number(position) - 1 : next++]
    if (value === undefined) return ""
    return type === "d" ? String(Math.round(Number(value))) : String(value)
  })
}

/** Site locale as a BCP 47 tag, e.g. "de-DE". */
function gwproLocale() {
  const locale = gwproI18nData().locale
  try {
    if (locale && Intl.DateTimeFormat.supportedLocalesOf([locale]).length) return locale
  } catch (error) {
    /* fall through */
  }
  return "en-US"
}

/**
 * Short weekday names for today and the following days, in the site locale.
 * Returns { day1, day2, ... } to match the shape gwproGetDates() has always used.
 */
function gwproWeekdayNames(count) {
  const formatter = new Intl.DateTimeFormat(gwproLocale(), { weekday: "short" })
  const today = new Date()
  const names = {}
  for (let i = 0; i < count; i++) {
    const d = new Date(today)
    d.setDate(today.getDate() + i)
    names[`day${i + 1}`] = formatter.format(d)
  }
  return names
}

/**
 * Re-format an internal "7:05 PM" clock string for display in the site
 * locale ("19:05" in de-DE, "7:05 PM" in en-US). The widgets keep the en-US
 * form internally because several helpers parse it; only display goes
 * through here. Unparseable input is returned unchanged.
 */
function gwproLocalizeClock(standardTime) {
  const match = /^\s*(\d{1,2}):(\d{2})(?::\d{2})?\s*([AP]M)\s*$/i.exec(String(standardTime || ""))
  if (!match) return standardTime
  let hours = Number(match[1]) % 12
  if (match[3].toUpperCase() === "PM") hours += 12
  const minutes = Number(match[2])
  try {
    return new Intl.DateTimeFormat(gwproLocale(), {
      hour: "numeric",
      minute: "2-digit",
      timeZone: "UTC",
    }).format(new Date(Date.UTC(2000, 0, 1, hours, minutes)))
  } catch (error) {
    return standardTime
  }
}

// WeatherAPI condition code -> { d: daytime svg, n: nighttime svg } from the
// bundled weather-icons set. Each WeatherAPI code (1000-1282) is mapped to the
// closest available SVG the plugin already ships. Some assets (e.g. dust,
// extreme) are not day/night specific and reuse the same file for both.
const GWPRO_CONDITION_ICON_MAP = {
  1000: { d: "clear-day.svg", n: "clear-night.svg" }, // Sunny / Clear
  1003: { d: "overcast-day.svg", n: "overcast-night.svg" }, // Partly cloudy
  1006: { d: "overcast-day.svg", n: "overcast-night.svg" }, // Cloudy
  1009: { d: "extreme.svg", n: "extreme.svg" }, // Overcast
  1030: { d: "overcast-day-fog.svg", n: "overcast-night-fog.svg" }, // Mist
  1135: { d: "overcast-day-fog.svg", n: "overcast-night-fog.svg" }, // Fog
  1147: { d: "overcast-day-fog.svg", n: "overcast-night-fog.svg" }, // Freezing fog
  1063: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Patchy rain possible
  1150: { d: "overcast-day-drizzle.svg", n: "overcast-night-drizzle.svg" }, // Patchy light drizzle
  1153: { d: "overcast-day-drizzle.svg", n: "overcast-night-drizzle.svg" }, // Light drizzle
  1168: { d: "extreme-day-drizzle.svg", n: "extreme-night-drizzle.svg" }, // Freezing drizzle
  1171: { d: "extreme-day-drizzle.svg", n: "extreme-night-drizzle.svg" }, // Heavy freezing drizzle
  1180: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Patchy light rain
  1183: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Light rain
  1186: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Moderate rain at times
  1189: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Moderate rain
  1192: { d: "extreme-day-rain.svg", n: "extreme-night-rain.svg" }, // Heavy rain at times
  1195: { d: "extreme-day-rain.svg", n: "extreme-night-rain.svg" }, // Heavy rain
  1198: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Light freezing rain
  1201: { d: "extreme-day-sleet.svg", n: "extreme-night-sleet.svg" }, // Moderate or heavy freezing rain
  1204: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Light sleet
  1207: { d: "extreme-day-sleet.svg", n: "extreme-night-sleet.svg" }, // Moderate or heavy sleet
  1210: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Patchy light snow
  1213: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Light snow
  1216: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Patchy moderate snow
  1219: { d: "extreme-day-snow.svg", n: "extreme-night-snow.svg" }, // Moderate snow
  1222: { d: "extreme-day-snow.svg", n: "extreme-night-snow.svg" }, // Patchy heavy snow
  1225: { d: "extreme-day-snow.svg", n: "extreme-night-snow.svg" }, // Heavy snow
  1237: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Ice pellets
  1240: { d: "overcast-day-rain.svg", n: "overcast-night-rain.svg" }, // Light rain shower
  1243: { d: "extreme-day-rain.svg", n: "extreme-night-rain.svg" }, // Moderate or heavy rain shower
  1246: { d: "extreme-day-rain.svg", n: "extreme-night-rain.svg" }, // Torrential rain shower
  1249: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Light sleet showers
  1252: { d: "extreme-day-sleet.svg", n: "extreme-night-sleet.svg" }, // Moderate or heavy sleet showers
  1255: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Light snow showers
  1258: { d: "extreme-day-snow.svg", n: "extreme-night-snow.svg" }, // Moderate or heavy snow showers
  1261: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Light showers of ice pellets
  1264: { d: "extreme-day-sleet.svg", n: "extreme-night-sleet.svg" }, // Moderate or heavy showers of ice pellets
  1066: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Patchy snow possible
  1069: { d: "overcast-day-sleet.svg", n: "overcast-night-sleet.svg" }, // Patchy sleet possible
  1072: { d: "extreme-day-drizzle.svg", n: "extreme-night-drizzle.svg" }, // Patchy freezing drizzle possible
  1087: { d: "thunderstorms-day-overcast.svg", n: "thunderstorms-night-overcast.svg" }, // Thundery outbreaks possible
  1114: { d: "overcast-day-snow.svg", n: "overcast-night-snow.svg" }, // Blowing snow
  1117: { d: "extreme-day-snow.svg", n: "extreme-night-snow.svg" }, // Blizzard
  1273: { d: "thunderstorms-day-rain.svg", n: "thunderstorms-night-rain.svg" }, // Patchy light rain with thunder
  1276: { d: "thunderstorms-day-extreme-rain.svg", n: "thunderstorms-night-extreme-rain.svg" }, // Moderate or heavy rain with thunder
  1279: { d: "thunderstorms-day-overcast.svg", n: "thunderstorms-night-overcast.svg" }, // Patchy light snow with thunder
  1282: { d: "thunderstorms-day-extreme-rain.svg", n: "thunderstorms-night-extreme-rain.svg" }, // Moderate or heavy snow with thunder
}

/**
 * URL of the bundled SVG for a WeatherAPI condition code.
 *
 * The hourly and 7-day strips used WeatherAPI's hosted PNGs, which made every
 * visitor's browser contact cdn.weatherapi.com. They now use the same bundled
 * SVG set as the sidebar, so the widgets load nothing from a weather service.
 * Returns "" when the plugin URL is unknown (callers then omit the icon).
 */
function gwproBundledIconUrl(code, isDay) {
  const base = gwproI18nData().iconBaseUrl
  if (!base) return ""
  const entry = GWPRO_CONDITION_ICON_MAP[code] || { d: "extreme.svg", n: "extreme.svg" }
  return gwproIconUrl(base + (isDay === 0 || isDay === "0" || isDay === false ? entry.n : entry.d))
}

/**
 * Icon handling now uses WeatherAPI's native condition codes (1000-1282) and
 * its hosted icon assets:
 *
 *   - weather.code  = the raw WeatherAPI condition code. The header (.mp4) and
 *     sidebar (.svg) "current condition" icon switches in the widgets key off
 *     this WeatherAPI code directly (see setConditionIconHeader / Sidebar).
 *   - weather.icon  = a fully qualified WeatherAPI CDN icon URL. The small
 *     hourly / 7-day forecast <img> tags use this URL as-is.
 *
 * WeatherAPI returns its icon as a protocol-relative URL, e.g.
 * "//cdn.weatherapi.com/weather/64x64/day/116.png". gwproIconUrl() normalizes
 * it to an absolute https URL. The day/night variant is already encoded in the
 * path WeatherAPI provides, so no extra day/night logic is needed here.
 */
function gwproIconUrl(rawIcon) {
  if (!rawIcon) return ""

  var url = String(rawIcon).trim()
  if (url.indexOf("//") === 0) url = "https:" + url

  // These URLs are written straight into an <img src> attribute, so only a
  // well-formed absolute http(s) URL is ever allowed through. Anything else -
  // a "javascript:" or "data:" scheme, or a value containing a quote, a space
  // or an angle bracket that could break out of the attribute - is dropped
  // rather than escaped. Callers must treat "" as "no icon" and omit the
  // attribute entirely (src="" makes the browser re-request the page).
  if (!/^https?:\/\/[^\s"'<>]+$/.test(url)) return ""

  return url
}

/**
 * Escape a value for interpolation into HTML.
 *
 * Every widget builds its markup as a template literal and assigns it with
 * innerHTML, so any upstream string - alert titles and descriptions, the
 * geocoded place name, the condition text - has to be escaped on the way in.
 * The alert text in particular is third-party content the site owner never
 * writes or reviews, and it is the one field long enough to hide markup in.
 *
 * Escapes the five characters that matter in both element text and
 * double- or single-quoted attribute values. `&` must be replaced first, or
 * the entities produced by the later replacements would be double-escaped.
 *
 * null and undefined become "" rather than the strings "null"/"undefined".
 */
function gwproEscapeHtml(value) {
  if (value === null || value === undefined) return ""

  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;")
}

/**
 * NWS and WeatherAPI alert descriptions arrive hard-wrapped to roughly 68
 * columns, the width of the teletype-era products they are still generated
 * for. Rendering them with `white-space: pre-line` honours those breaks, so a
 * sentence that ended one column short leaves its last word stranded on a line
 * of its own once the text is shown in a modal several times wider.
 *
 * This rejoins the wrapped lines inside each paragraph while keeping the
 * breaks that carry meaning: blank lines separate paragraphs, and a line
 * opening with a bullet starts one of the "* WHAT..." / "* WHERE..." sections
 * these products use.
 *
 * Run this before gwproEscapeHtml(), not after, so the escaping still sees the
 * raw text. null and undefined become "".
 */
function gwproUnwrapAlertText(value) {
  if (value === null || value === undefined) return ""

  return String(value)
    .replace(/\r\n?/g, "\n")
    .split(/\n[ \t]*\n+/)
    .map(block =>
      block
        .split("\n")
        .reduce((lines, line) => {
          const trimmed = line.trim()
          if (!lines.length || /^[*\u2022-]\s/.test(trimmed)) lines.push(trimmed)
          else if (trimmed) lines[lines.length - 1] += " " + trimmed
          return lines
        }, [])
        .join("\n")
        .trim(),
    )
    .filter(Boolean)
    .join("\n\n")
    .replace(/[ \t]{2,}/g, " ")
}

/**
 * US EPA Air Quality Index (WeatherAPI `air_quality["us-epa-index"]`, 1-6).
 * Returns the tier label, risk description and the color coding for the badge.
 *
 *   1 Good                            - Minimal or no risk
 *   2 Moderate                        - Acceptable for most people
 *   3 Unhealthy for Sensitive Groups  - Sensitive people should take precautions
 *   4 Unhealthy                       - Health effects become more likely for everyone
 *   5 Very Unhealthy                  - Health alert
 *   6 Hazardous                       - Emergency conditions
 */
function gwproEpaAqiInfo(epaIndex) {
  var idx = parseInt(epaIndex, 10)
  var tiers = {
    1: { label: gwproT("aqiGood", "Good"), risk: gwproT("aqiRiskGood", "Minimal or no risk"), bg: "#299501", fg: "white" },
    2: { label: gwproT("aqiModerate", "Moderate"), risk: gwproT("aqiRiskModerate", "Acceptable for most people"), bg: "#F7E400", fg: "black" },
    3: { label: gwproT("aqiSensitive", "Sensitive"), risk: gwproT("aqiRiskSensitive", "Unhealthy for Sensitive Groups \u2013 sensitive people should take precautions"), bg: "#F85900", fg: "white" },
    4: { label: gwproT("aqiUnhealthy", "Unhealthy"), risk: gwproT("aqiRiskUnhealthy", "Health effects become more likely for everyone"), bg: "#D8001D", fg: "white" },
    5: { label: gwproT("aqiVeryUnhealthy", "V. Unhealthy"), risk: gwproT("aqiRiskVeryUnhealthy", "Very Unhealthy \u2013 health alert"), bg: "#6B49C8", fg: "white" },
    6: { label: gwproT("aqiHazardous", "Hazardous"), risk: gwproT("aqiRiskHazardous", "Emergency conditions"), bg: "#7E0023", fg: "white" },
  }
  var tier = tiers[idx]
  if (!tier) {
    return { index: null, label: "--", risk: gwproT("aqiNoData", "No AQI data"), bg: "transparent", fg: "inherit" }
  }
  return { index: idx, label: tier.label, risk: tier.risk, bg: tier.bg, fg: tier.fg }
}

/**
 * Render the small color-coded AQI badge used in the hourly / 7-day tab strips.
 */

function gwproAqiBadgeHtml(epaIndex) {
  var info = gwproEpaAqiInfo(epaIndex)
  var sizing = "font-size:0.7em;padding:0.1em 0.3em;border-radius:0.4em;white-space:nowrap;"

  if (info.index === null) {
    return '<span class="tabcontent-aqi" style="' + sizing + '">--</span>'
  }
  // Screen-reader text is real (visually hidden) text rather than an
  // aria-label, which is not permitted on a plain <span>.
  var srText = gwproSprintf(gwproT("aqiLabel", "Air quality index %1$d, %2$s"), info.index, info.label)
  return (
    '<span class="tabcontent-aqi" style="' + sizing +
    "background-color:" + info.bg + ";color:" + info.fg +
    ';" title="' + gwproEscapeHtml("AQI " + info.index + " \u2013 " + info.risk) + '">' +
    '<span aria-hidden="true">' + gwproEscapeHtml(info.label) + "</span>" +
    '<span class="sr-only">' + gwproEscapeHtml(srText) + "</span>" +
    "</span>"
  )
}

/**
 * Convert a WeatherAPI astro time ("06:32 AM") on a given date ("2024-01-15")
 * into a UNIX timestamp (seconds).
 *
 * The timestamp is built in the browser's local time zone so that the existing
 * `gwproConvertUnixTimestampToAmpm()` helper (which also renders in browser-local
 * time) reproduces the exact same clock value regardless of the viewer's time
 * zone. This avoids the drift that a raw UTC timestamp would introduce.
 */
function gwproAstroToTs(dateStr, ampmStr) {
  try {
    var timeParts = ampmStr.trim().split(" ")
    var hm = timeParts[0].split(":")
    var hours = parseInt(hm[0], 10)
    var minutes = parseInt(hm[1], 10)
    var period = (timeParts[1] || "").toUpperCase()

    if (period === "PM" && hours !== 12) hours += 12
    if (period === "AM" && hours === 12) hours = 0

    var ymd = dateStr.split("-")
    var localDate = new Date(
      parseInt(ymd[0], 10),
      parseInt(ymd[1], 10) - 1,
      parseInt(ymd[2], 10),
      hours,
      minutes,
      0,
    )
    return Math.floor(localDate.getTime() / 1000)
  } catch (error) {
    console.error("gwproAstroToTs error:", error.message)
    return 0
  }
}

/**
 * Current clock time AT THE FORECAST LOCATION, from the live browser clock
 * projected into the location's IANA zone.
 *
 * Both widgets previously took "now" from `new Date()` on the visitor's device
 * and compared it against the LOCATION's sunrise/sunset. That is only correct
 * when the visitor happens to share the location's time zone; for everyone else
 * the widget's idea of day and night was off by the offset between them.
 *
 * hourlyForecast.js already solves this for the hourly strip via tz_id; this is
 * the same technique, shared so the header and sidebar can use it too.
 */
function gwproLocationNowParts(tzId) {
  var now = new Date()

  if (tzId) {
    try {
      var parts = new Intl.DateTimeFormat("en-CA", {
        timeZone: tzId,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        hourCycle: "h23", // 00-23, avoids a "24" for midnight
      }).formatToParts(now)

      var map = {}
      parts.forEach(function (p) {
        map[p.type] = p.value
      })

      if (map.hour && map.minute) {
        return {
          hour: parseInt(map.hour, 10),
          minute: parseInt(map.minute, 10),
          // "YYYY-MM-DD HH", matching the hourly timestamp_local prefix.
          hourPrefix:
            map.year && map.month && map.day
              ? map.year + "-" + map.month + "-" + map.day + " " + map.hour
              : null,
        }
      }
    } catch (error) {
      console.error("gwproLocationNowParts Intl error:", error.message)
    }
  }

  // No tz_id or no Intl: the visitor's own clock is the only thing left.
  return { hour: now.getHours(), minute: now.getMinutes(), hourPrefix: null }
}

// "8:51 PM" at the forecast location.
function gwproLocationNowStandard(tzId) {
  var p = gwproLocationNowParts(tzId)
  var period = p.hour >= 12 ? "PM" : "AM"
  var hour12 = p.hour % 12 || 12
  return hour12 + ":" + String(p.minute).padStart(2, "0") + " " + period
}

/**
 * "HHMM" integer (e.g. 2025) for a UNIX timestamp built by gwproAstroToTs().
 *
 * gwproAstroToTs() deliberately constructs its timestamps in the browser's own
 * zone so that reading them back with getHours()/getMinutes() reproduces the
 * location's clock time exactly, whatever zone the viewer is in.
 */
function gwproHhmmFromAstroTs(ts) {
  if (!ts) return null
  var d = new Date(ts * 1000)
  if (isNaN(d.getTime())) return null
  return d.getHours() * 100 + d.getMinutes()
}

/**
 * Is it currently daytime at the forecast location?
 *
 * Primary signal is WeatherAPI's own `is_day` flag, read from the HOURLY
 * forecast entry for the location's current hour - NOT from `current.is_day`.
 * That distinction is the whole point: `current.is_day` is a snapshot of the
 * sky when the response was generated, and the plugin serves that response from
 * a transient with a one-hour freshness window, so it stays stuck on 1 for up
 * to an hour after sunset. The hourly array carries a separate is_day per
 * forecast hour, so it stays correct however old the cached payload is.
 *
 * The flag is only hour-granular, though, and WeatherAPI does not document how
 * it labels the hour that sunset falls inside - a 20:00 bucket with sunset at
 * 20:25 could reasonably be flagged either way. That single hour is exactly
 * when a wrong answer is most visible, so inside it we decide from the day's
 * astro sunrise/sunset instead, which is accurate to the minute. Every other
 * hour of the day is unambiguous and uses the API flag directly.
 *
 * Returns true, false, or null when neither source is usable - callers fall
 * back to their own sunrise/sunset comparison in that case.
 */
function gwproIsDaytime(hourlyPayload, dailyPayload, tzId) {
  var parts = gwproLocationNowParts(tzId)

  // Without tz_id, gwproLocationNowParts() has fallen back to the viewer's
  // clock, which tells us nothing about the location. Let the caller decide.
  if (!parts.hourPrefix) return null

  var nowHhmm = parts.hour * 100 + parts.minute
  var today = dailyPayload && dailyPayload.data ? dailyPayload.data[0] : null
  var sunrise = today ? gwproHhmmFromAstroTs(today.sunrise_ts) : null
  var sunset = today ? gwproHhmmFromAstroTs(today.sunset_ts) : null

  // Inside the sunrise hour or the sunset hour: resolve to the minute.
  if (sunrise !== null && Math.floor(sunrise / 100) === parts.hour) {
    return nowHhmm >= sunrise
  }
  if (sunset !== null && Math.floor(sunset / 100) === parts.hour) {
    return nowHhmm < sunset
  }

  // Every other hour: WeatherAPI's own flag for that hour.
  var data = hourlyPayload && hourlyPayload.data
  if (Array.isArray(data)) {
    for (var i = 0; i < data.length; i++) {
      var ts = data[i] && data[i].timestamp_local
      if (ts && ts.slice(0, 13) === parts.hourPrefix) {
        var flag = data[i].is_day
        if (flag === 1 || flag === 0) return flag === 1
        break
      }
    }
  }

  // No hourly flag, but astro times are known: straight comparison.
  if (sunrise !== null && sunset !== null) {
    return nowHhmm >= sunrise && nowHhmm < sunset
  }

  return null
}

/**
 * Re-derive the condition wording against the location's own clock.
 *
 * WeatherAPI chooses between the day and night wording for a condition from
 * `is_day` at the moment the response was generated, and the plugin serves the
 * `current` block from a transient with a one-hour freshness window. A response
 * fetched shortly before sunset therefore keeps describing the sky as "Sunny"
 * for up to an hour after dark, every evening.
 *
 * Per WeatherAPI's published condition list, 1000 is the only code whose day
 * and night wording differ ("Sunny" / "Clear"); 1003, 1006, 1009 and the rest
 * use one label for both. So correcting 1000 is sufficient and safe.
 */
function gwproConditionText(code, apiText, isDaytime) {
  if (Number(code) === 1000) {
    return isDaytime ? "Sunny" : "Clear"
  }
  return apiText
}

// Pick the imperial or metric value depending on the requested unit system.
function gwproUnitValue(unit, imperialValue, metricValue) {
  return unit === "M" ? metricValue : imperialValue
}

/**
 * Build the "current conditions" object (formerly the Weatherbit minutely
 * payload) from a WeatherAPI forecast response's `current` + `location` blocks.
 * Returns { data: [ {...} ], minutely: [ { timestamp_local } ] }.
 */
function gwproBuildCurrent(forecastResp, unit) {
  var current = forecastResp && forecastResp.current ? forecastResp.current : {}
  var location = forecastResp && forecastResp.location ? forecastResp.location : {}
  var condition = current.condition || {}
  // last_updated is "YYYY-MM-DD HH:MM"; append seconds so the widgets'
  // slice(-8, -3) / regex time parsing keeps matching "HH:MM".
  var timestampLocal = (current.last_updated || "") + ":00"

  return {
    data: [
      {
        temp: gwproUnitValue(unit, current.temp_f, current.temp_c),
        app_temp: gwproUnitValue(unit, current.feelslike_f, current.feelslike_c),
        gust: gwproUnitValue(unit, current.gust_mph, current.gust_kph),
        wind_spd: gwproUnitValue(unit, current.wind_mph, current.wind_kph),
        clouds: current.cloud,
        // Snapshot of WeatherAPI's day/night flag at fetch time. Kept for
        // reference only - see gwproIsDaytime() for why it is not used to
        // decide day or night.
        is_day: current.is_day,
        vis: gwproUnitValue(unit, current.vis_miles, current.vis_km),
        precip: gwproUnitValue(unit, current.precip_in, current.precip_mm),
        rh: current.humidity,
        uv: current.uv,
        weather: {
          code: condition.code,
          description: condition.text,
          icon: gwproBundledIconUrl(condition.code, current.is_day),
        },
      },
    ],
    // tz_id (e.g. "America/Denver") lets the widgets compute the location's
    // current hour from the live browser clock instead of the cached
    // last_updated timestamp, which can be up to an hour stale (the hourly
    // response is cached server-side for HOUR_IN_SECONDS). localtime is kept
    // as a secondary fallback.
    minutely: [
      {
        timestamp_local: timestampLocal,
        tz_id: location.tz_id || "",
        localtime: location.localtime || "",
      },
    ],
  }
}

/**
 * Build the daily forecast object from a WeatherAPI forecast response.
 * Returns { data: [ {...per day...} ] } in Weatherbit field names.
 */
function gwproBuildDaily(forecastResp, unit) {
  var days =
    forecastResp && forecastResp.forecast && forecastResp.forecast.forecastday
      ? forecastResp.forecast.forecastday
      : []

  var data = days.map(function (fd) {
    var day = fd.day || {}
    var astro = fd.astro || {}
    var condition = day.condition || {}

    return {
      valid_date: fd.date,
      ts: fd.date_epoch,
      high_temp: gwproUnitValue(unit, day.maxtemp_f, day.maxtemp_c),
      low_temp: gwproUnitValue(unit, day.mintemp_f, day.mintemp_c),
      temp: gwproUnitValue(unit, day.avgtemp_f, day.avgtemp_c),
      pop: day.daily_chance_of_rain,
      precip: gwproUnitValue(unit, day.totalprecip_in, day.totalprecip_mm),
      snow: day.totalsnow_cm,
      vis: gwproUnitValue(unit, day.avgvis_miles, day.avgvis_km),
      rh: day.avghumidity,
      uv: day.uv,
      // WeatherAPI exposes max sustained wind, not a gust, at the daily level,
      // so the key says maxwind (mapped from maxwind_mph / maxwind_kph).
      maxwind_spd: gwproUnitValue(unit, day.maxwind_mph, day.maxwind_kph),
      // US EPA AQI (1-6). Present only when the backend requests aqi=yes.
      aqi: day.air_quality ? day.air_quality["us-epa-index"] : null,
      sunrise_ts: gwproAstroToTs(fd.date, astro.sunrise),
      sunset_ts: gwproAstroToTs(fd.date, astro.sunset),
      weather: {
        code: condition.code,
        description: condition.text,
        icon: gwproBundledIconUrl(condition.code, 1),
      },
    }
  })

  return { data: data }
}

/**
 * Build the hourly forecast object from a WeatherAPI forecast response by
 * flattening every forecastday's `hour[]` array into a single Weatherbit-style
 * `data[]` list.
 */
function gwproBuildHourly(forecastResp, unit) {
  var days =
    forecastResp && forecastResp.forecast && forecastResp.forecast.forecastday
      ? forecastResp.forecast.forecastday
      : []

  var data = []
  days.forEach(function (fd) {
    var hours = fd.hour || []
    hours.forEach(function (h) {
      var condition = h.condition || {}
      data.push({
        // h.time is "YYYY-MM-DD HH:MM"; append seconds for the widgets' parsers.
        timestamp_local: (h.time || "") + ":00",
        temp: gwproUnitValue(unit, h.temp_f, h.temp_c),
        app_temp: gwproUnitValue(unit, h.feelslike_f, h.feelslike_c),
        pop: h.chance_of_rain,
        precip: gwproUnitValue(unit, h.precip_in, h.precip_mm),
        snow: h.snow_cm,
        rh: h.humidity,
        clouds: h.cloud,
        vis: gwproUnitValue(unit, h.vis_miles, h.vis_km),
        uv: h.uv,
        wind_spd: gwproUnitValue(unit, h.wind_mph, h.wind_kph),
        wind_gust_spd: gwproUnitValue(unit, h.gust_mph, h.gust_kph),
        // US EPA AQI (1-6). Present only when the backend requests aqi=yes.
        aqi: h.air_quality ? h.air_quality["us-epa-index"] : null,
        // WeatherAPI's own day/night determination for THIS hour (1 or 0).
        // Unlike current.is_day it is a per-hour forecast value, so it does not
        // go stale as the cached response ages.
        is_day: h.is_day,
        weather: {
          code: condition.code,
          description: condition.text,
          icon: gwproBundledIconUrl(condition.code, h.is_day),
        },
      })
    })
  })

  return { data: data }
}

/**
 * Normalize a WeatherAPI alerts response into the array shape the widgets
 * expect: { alerts: [ { title, description } ] }.
 * WeatherAPI nests alerts under `alerts.alert` (an array of richer objects).
 */
function gwproBuildAlerts(alertsResp) {
  var list =
    alertsResp && alertsResp.alerts && Array.isArray(alertsResp.alerts.alert)
      ? alertsResp.alerts.alert
      : []

  return {
    alerts: list.map(function (a) {
      return {
        title: a.headline || a.event || "Weather Alert",
        description: a.desc || a.instruction || a.event || "",
      }
    }),
  }
}

/**
 * Shrink-wraps a wrapped heading's box to its widest rendered line.
 *
 * CSS max-width caps where text wraps, but the element's box stays at the
 * full cap width even when every line breaks earlier — leaving invisible
 * empty space that pushes flex siblings (the weather parameter columns)
 * to the right. This measures the actual line boxes after render and pins
 * the element's width to the widest one, so adjacent columns sit flush
 * against the visible text in every font.
 *
 * Re-fits after web fonts finish loading (font swap changes line widths)
 * and on window resize (debounced).
 *
 * @param {string} selector CSS selector for the heading element.
 */
function gwproFitLocationWidth(selector) {
  const el = document.querySelector(selector)
  if (!el) return

  const fit = () => {
    // Reset so the measurement reflects the CSS cap, not a previous fit.
    el.style.width = ""
    const range = document.createRange()
    range.selectNodeContents(el)
    const rects = Array.from(range.getClientRects())
    if (!rects.length) return
    const widest = Math.max(...rects.map((r) => r.width))
    if (widest > 0) el.style.width = Math.ceil(widest) + "px"
  }

  fit()

  // Google Fonts load async with font-display: swap; line widths change
  // when the real font replaces the fallback, so measure again then.
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(fit)
  }

  window.addEventListener("resize", () => {
    clearTimeout(el._gwproFitTimer)
    el._gwproFitTimer = setTimeout(fit, 150)
  })
}

/* ------------------------------------------------------------------------ */
/* Accessibility helpers shared by the header and sidebar widgets.           */
/* ------------------------------------------------------------------------ */

/**
 * Select one tab in a WAI-ARIA tablist: updates aria-selected, the roving
 * tabindex, the legacy `.active` class, and shows only that tab's panel.
 * Scoped to the tab's own tablist, so the 7-day and hourly sets no longer
 * reset each other.
 */
function gwproSelectTab(tab, moveFocus) {
  const tablist = tab && tab.closest('[role="tablist"]')
  if (!tablist) return

  tablist.querySelectorAll('[role="tab"]').forEach((t) => {
    const selected = t === tab
    t.setAttribute("aria-selected", String(selected))
    t.tabIndex = selected ? 0 : -1
    t.classList.toggle("active", selected)

    const panel = document.getElementById(t.getAttribute("aria-controls"))
    if (panel) {
      panel.classList.toggle("active", selected)
      panel.style.display = selected ? "block" : "none"
    }
  })

  if (moveFocus) tab.focus()
}

/**
 * Wire up keyboard support (Arrow keys, Home, End) and panel semantics for a
 * tablist, per the WAI-ARIA Authoring Practices tabs pattern.
 */
function gwproInitTablist(tablist) {
  if (!tablist || tablist.dataset.gwproTabsReady) return
  tablist.dataset.gwproTabsReady = "true"

  const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'))

  tabs.forEach((tab) => {
    const selected = tab.getAttribute("aria-selected") === "true"
    tab.tabIndex = selected ? 0 : -1

    const panel = document.getElementById(tab.getAttribute("aria-controls"))
    if (panel) {
      panel.setAttribute("role", "tabpanel")
      panel.setAttribute("aria-labelledby", tab.id)
      // Panels hold no focusable content, so make them reachable by Tab.
      panel.tabIndex = 0
    }
  })

  tablist.addEventListener("keydown", (e) => {
    const current = e.target.closest('[role="tab"]')
    if (!current) return
    const i = tabs.indexOf(current)
    let next = null

    switch (e.key) {
      case "ArrowRight":
      case "ArrowDown":
        next = tabs[(i + 1) % tabs.length]
        break
      case "ArrowLeft":
      case "ArrowUp":
        next = tabs[(i - 1 + tabs.length) % tabs.length]
        break
      case "Home":
        next = tabs[0]
        break
      case "End":
        next = tabs[tabs.length - 1]
        break
      default:
        return
    }

    e.preventDefault()
    gwproSelectTab(next, true)
  })
}

/**
 * Turn an alert trigger button and a native <dialog> into an accessible modal.
 * showModal() gives focus containment, Escape to close and an inert page for
 * free; focus is returned to the trigger on close.
 */
function gwproInitAlertDialog(trigger, dialog) {
  if (!trigger || !dialog) return

  const closeButton = dialog.querySelector(".modal-close-class")
  const native = typeof dialog.showModal === "function"

  const open = () => {
    if (native) {
      if (!dialog.open) dialog.showModal()
    } else {
      dialog.setAttribute("open", "")
      if (closeButton) closeButton.focus()
    }
    dialog.classList.add("active")
    trigger.setAttribute("aria-expanded", "true")
  }

  const onClosed = () => {
    dialog.classList.remove("active")
    trigger.setAttribute("aria-expanded", "false")
    trigger.focus()
  }

  const close = () => {
    if (native) {
      if (dialog.open) dialog.close() // fires "close" -> onClosed
    } else {
      dialog.removeAttribute("open")
      onClosed()
    }
  }

  trigger.addEventListener("click", open)
  if (closeButton) closeButton.addEventListener("click", close)
  dialog.addEventListener("close", onClosed)

  // A click on the dimmed area outside .modal-content lands on the dialog itself.
  dialog.addEventListener("click", (e) => {
    if (e.target === dialog) close()
  })

  if (!native) {
    dialog.addEventListener("keydown", (e) => {
      if (e.key === "Escape") close()
    })
  }
}

/**
 * Loading and pause/play for the looping condition video (WCAG 2.2.2 Pause,
 * Stop, Hide).
 *
 * - The video file is not requested until the widget is within 200px of the
 *   viewport, and it pauses while scrolled out of view. Until then its poster
 *   still is shown.
 * - Visitors who ask their device for reduced motion, or have a data saver
 *   on, start paused on the poster; the video downloads only if they press
 *   play.
 * - If the browser refuses to autoplay (e.g. iOS Low Power Mode) the button
 *   switches to "play" so the visitor can start it.
 * - If the video cannot be played (e.g. the file is missing), it is replaced
 *   by its static poster image and the button is removed.
 *
 * The button's aria-pressed reflects the visitor's choice, not whether the
 * video happens to be paused because it is off screen.
 */
function gwproInitMotionToggle(video, button) {
  if (!video || !button) return
  if (video.tagName !== "VIDEO") {
    gwproInitConditionImage(video, button)
    return
  }

  // muted + playsinline are what allow autoplay on phones.
  video.muted = true
  video.defaultMuted = true
  video.playsInline = true

  const reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)")
  const saveData = Boolean(navigator.connection && navigator.connection.saveData)
  let userPaused = Boolean((reduce && reduce.matches) || saveData)

  const setPressed = (paused) => button.setAttribute("aria-pressed", String(paused))

  const play = () => {
    if (!video.getAttribute("src") && video.dataset.gwproSrc) video.src = video.dataset.gwproSrc
    const attempt = video.play()
    if (!attempt || typeof attempt.catch !== "function") return
    attempt.catch((error) => {
      // AbortError: interrupted by a pause or re-render; not a failure.
      if (!video.isConnected || (error && error.name === "AbortError")) return
      userPaused = true
      setPressed(true)
    })
  }

  video.addEventListener("error", () => {
    if (!video.getAttribute("src") || !video.isConnected) return
    const fallback = video.dataset.gwproFallback || video.poster
    console.warn(`[gwpro] Could not play ${video.dataset.gwproSrc}; showing ${fallback || "nothing"} instead.`)
    if (!fallback) {
      button.remove()
      return
    }
    const img = document.createElement("img")
    img.id = video.id
    img.className = video.dataset.gwproFallbackKind === "animated" ? "gwpro-condition-animated" : "gwpro-condition-still"
    img.src = fallback
    img.alt = video.dataset.gwproAlt || ""
    img.width = video.width
    img.height = video.height
    img.decoding = "async"
    video.replaceWith(img)
    // A fresh button drops the video's click handler before the image takes over.
    const freshButton = button.cloneNode(true)
    button.replaceWith(freshButton)
    gwproInitConditionImage(img, freshButton)
  })

  setPressed(userPaused)

  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        // The widget re-renders by replacing its HTML; stop watching old copies.
        if (!video.isConnected) {
          observer.disconnect()
          return
        }
        if (entries[entries.length - 1].isIntersecting) {
          if (!userPaused) play()
        } else if (!video.paused) {
          video.pause()
        }
      },
      { rootMargin: "200px 0px" },
    )
    observer.observe(video)
  } else if (!userPaused) {
    play()
  }

  button.addEventListener("click", () => {
    userPaused = !userPaused
    setPressed(userPaused)
    if (userPaused) {
      video.pause()
    } else {
      play()
    }
  })
}

/**
 * Condition artwork shown as an image instead of a video: either a static
 * WebP (class gwpro-condition-still, no pause button) or a legacy animated
 * WebP (class gwpro-condition-animated, with pause button).
 *
 * If the image fails to load and data-gwpro-fallback names another image
 * (static -> animated WebP), that one is tried next.
 */
function gwproInitConditionImage(img, button) {
  if (!img) return

  const setup = () => {
    const animated = img.classList.contains("gwpro-condition-animated")
    if (!button) return
    if (!animated) {
      button.hidden = true
      return
    }
    button.hidden = false
    gwproInitAnimatedImageToggle(img, button)
  }

  img.addEventListener("error", function onError() {
    let next = img.dataset.gwproFallback
    let kind = img.dataset.gwproFallbackKind
    // A static image with no named fallback (e.g. swapped in after a video
    // failed) falls back to the animated WebP of the same name.
    if (!next && img.classList.contains("gwpro-condition-still")) {
      next = (img.currentSrc || img.src).replace("/static-posters/", "/webp-animations/")
      kind = "animated"
    }
    if (!next || next === img.src) return
    img.removeEventListener("error", onError)
    delete img.dataset.gwproFallback
    if (kind === "animated") {
      img.classList.remove("gwpro-condition-still")
      img.classList.add("gwpro-condition-animated")
    }
    img.src = next
    setup()
  })

  setup()
}

/**
 * Freeze or resume an animated WebP. Browsers cannot pause an animated image
 * directly, so the current frame is painted to a canvas and swapped in.
 * Returns false when the image cannot be frozen (e.g. served cross-origin from
 * a CDN, which taints the canvas).
 */
function gwproSetAnimationPaused(img, paused) {
  if (!img) return false

  if (paused) {
    if (!img.naturalWidth) return false
    if (!img.dataset.gwproAnimatedSrc) img.dataset.gwproAnimatedSrc = img.currentSrc || img.src
    try {
      const canvas = document.createElement("canvas")
      canvas.width = img.naturalWidth
      canvas.height = img.naturalHeight
      canvas.getContext("2d").drawImage(img, 0, 0)
      img.src = canvas.toDataURL("image/png")
      return true
    } catch (error) {
      return false
    }
  }

  if (img.dataset.gwproAnimatedSrc) img.src = img.dataset.gwproAnimatedSrc
  return true
}

/**
 * Pause/play for a legacy animated WebP (WCAG 2.2.2). Starts paused when the
 * visitor has asked the OS for reduced motion.
 */
function gwproInitAnimatedImageToggle(img, button) {
  if (!img || !button || button.dataset.gwproBound === "true") return
  button.dataset.gwproBound = "true"

  const apply = (paused) => {
    if (gwproSetAnimationPaused(img, paused)) {
      button.setAttribute("aria-pressed", String(paused))
    } else if (paused) {
      // Could not freeze this image; hide the control rather than lie about it.
      button.hidden = true
    }
  }

  button.setAttribute("aria-pressed", "false")

  const reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)")
  const onReady = () => {
    if (reduce && reduce.matches) apply(true)
  }

  if (img.complete && img.naturalWidth) onReady()
  else img.addEventListener("load", onReady, { once: true })

  button.addEventListener("click", () => {
    apply(button.getAttribute("aria-pressed") !== "true")
  })
}
