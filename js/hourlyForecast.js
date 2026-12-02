let hourlyGlobalsInstance

/**
 * Compute the "YYYY-MM-DD HH" prefix for the CURRENT hour at the forecast
 * location, e.g. "2024-01-15 14".
 *
 * IMPORTANT: we do NOT trust the API's cached timestamps for this. The hourly
 * response is cached server-side for up to an hour (transient HOUR_IN_SECONDS),
 * so both `current.last_updated` and `location.localtime` can be stale by up to
 * ~59 minutes. Using them to pick the "current hour" makes the strip start on
 * the wrong hour, which is why the displayed values stopped matching the times.
 *
 * Instead we project the live browser clock (always current) into the
 * location's IANA time zone (`tz_id`, e.g. "America/Denver") with Intl. This is
 * immune to both server-side cache staleness and the viewer's own time zone.
 * We fall back to the cached last_updated/localtime string only if tz_id or Intl
 * is unavailable.
 */
function gwproGetLocationNowHourPrefix() {
  const current = headerGlobalsInstance?.minutelyDataImperial?.minutely?.[0];
  const tzId = current?.tz_id;

  if (tzId) {
    try {
      const parts = new Intl.DateTimeFormat("en-CA", {
        timeZone: tzId,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        hourCycle: "h23", // 00-23, avoids a "24" for midnight
      }).formatToParts(new Date());

      const map = {};
      parts.forEach((p) => {
        map[p.type] = p.value;
      });

      if (map.year && map.month && map.day && map.hour) {
        // "YYYY-MM-DD HH" to match the hourly timestamp_local prefix.
        return `${map.year}-${map.month}-${map.day} ${map.hour}`;
      }
    } catch (error) {
      console.error("gwproGetLocationNowHourPrefix Intl error:", error.message);
    }
  }

  // Fallback: cached location.localtime, then last_updated. Both are
  // "YYYY-MM-DD HH:MM[:SS]" strings; take the first 13 chars for the hour.
  const cached = current?.localtime || current?.timestamp_local;
  return cached ? cached.slice(0, 13) : null;
}

/**
 * Determine the index in the flattened hourly `data[]` array that corresponds
 * to the current hour at the forecast location.
 *
 * The adapter (gwproBuildHourly) flattens every forecastday's hour[] array into
 * a single list that begins at 00:00 of the current local day. To start the
 * strip "from the current hour", we find the first entry whose timestamp is at
 * or after the current hour. Each hourly timestamp_local is
 * "YYYY-MM-DD HH:MM:00", so comparing the "YYYY-MM-DD HH" prefixes
 * lexicographically is safe and time-zone-agnostic.
 */
function gwproFindCurrentHourIndex(data) {
  if (!Array.isArray(data) || data.length === 0) {
    return 0;
  }

  const nowHourPrefix = gwproGetLocationNowHourPrefix();

  if (!nowHourPrefix) {
    return 0;
  }

  // Find the first hour that is at or after the current hour.
  for (let i = 0; i < data.length; i++) {
    const ts = data[i]?.timestamp_local;
    if (ts && ts.slice(0, 13) >= nowHourPrefix) {
      return i;
    }
  }

  // Fallback: if nothing matched (e.g. all data is in the past), start at 0.
  return 0;
}

function gwproParseTime(timestamp) {
  if (!timestamp) {
    return "Invalid Time";
  }

  // Extract the hour portion (e.g., "14" from "...T14:00:00")
  const hour24 = parseInt(timestamp.slice(-8, -6), 10);

  if (isNaN(hour24)) {
    return "Invalid Time";
  }

  // Convert to 12-hour format with AM/PM
  const period = hour24 >= 12 ? "PM" : "AM";
  const standardHour = hour24 % 12 || 12; // Converts 0 to 12 for midnight

  return `${standardHour}:00 ${period}`;
}

function gwproForecastHourly() {
  //console.log(headerGlobalsInstance.hourlyDataImperial.data[0].timestamp_local)
  
  const tabConfigs = [
    {
      id: 'gwproHourlyTab1',
      isActive: true,
      content: (imperial, metric) => `
        <span class="tabcontent-tempf">${Math.round(imperial?.temp)}&deg;F</span>
        <span class="tabcontent-tempc">${Math.round(metric?.temp)}&deg;C</span>
      `
    },
    {
      id: 'gwproHourlyTab2',
      content: (imperial) => `<span class="tabcontent-rainchance">${imperial?.pop}%</span>`
    },
    {
      id: 'gwproHourlyTab3',
      content: (imperial, metric) => `
        <span class="tabcontent-precipinches">${imperial?.precip.toFixed(2)} in</span>
        <span class="tabcontent-precipmm">${metric?.precip.toFixed(2)} mm</span>
      `
    },
    {
      id: 'gwproHourlyTab4',
      content: (imperial, metric) => `
        <span class="tabcontent-gustmph">${Math.round(imperial?.wind_gust_spd)} mph</span>
        <span class="tabcontent-gustkph">${Math.round(metric?.wind_gust_spd)} km/h</span>
      `
    },
    {
      id: 'gwproHourlyTab5',
      content: (imperial) => `<span class="tabcontent-avghumidity">${imperial?.rh}%</span>`
    },
    {
      id: 'gwproHourlyTab6',
      content: (imperial, metric) => `
        <span class="tabcontent-avgvismiles">${imperial?.vis} mi</span>
        <span class="tabcontent-avgviskm">${metric?.vis} km</span>
      `
    },
    {
      id: 'gwproHourlyTab7',
      content: (imperial) => `<span class="tabcontent-uvindex">${imperial?.uv}</span>`
    },
    {
      id: 'gwproHourlyTab8',
      content: (imperial) => gwproAqiBadgeHtml(imperial?.aqi)
    }
  ];

  // Initialize an object to hold the HTML content for each tab
  const tabContents = {};
  tabConfigs.forEach(tab => {
    tabContents[tab.id] = '';
  });

  // Start the hourly strip from the current hour at the location so it always
  // spans the next 24 hours (e.g. 1:00 PM today through 12:00 PM tomorrow).
  const startIndex = gwproFindCurrentHourIndex(headerGlobalsInstance.hourlyDataImperial.data)

  // This loop runs 24 times, starting from the current hour.
  for (let i = 0; i < 24; i++) {
    const dataIndex = startIndex + i;

    // Stop if we run out of forecast data
    if (dataIndex >= headerGlobalsInstance.hourlyDataImperial.data.length) {
      break;
    }

    const hourlyDataImperial = headerGlobalsInstance.hourlyDataImperial.data[dataIndex];
    const hourlyDataMetric = headerGlobalsInstance.hourlyDataMetric.data[dataIndex];
    const hourlyConditionIcon = hourlyDataImperial?.weather?.icon;

    // Directly call the single, simple gwproParseTime function
    const formattedTime = gwproParseTime(hourlyDataImperial?.timestamp_local);

    // gwproIconUrl() returns "" for anything that is not a well-formed absolute
    // http(s) URL, so drop the src attribute entirely rather than emitting
    // src="", which makes the browser re-request the current page.
    const hourlyIconSrc = hourlyConditionIcon
      ? ` src="${gwproEscapeHtml(hourlyConditionIcon)}"`
      : '';

    const hourHTMLHeader = `
      <div>
        <div class="white-text"><span>${gwproEscapeHtml(gwproLocalizeClock(formattedTime))}</span></div>
        <div><img class="resize-icons" alt="${gwproEscapeHtml(hourlyDataImperial?.weather?.description || "")}" width="64" height="64" loading="lazy"${hourlyIconSrc}></div>
        <div class="white-text">
    `;
    const hourHTMLFooter = `</div></div>`;

    // Append the HTML for the current hour to each tab's content
    tabConfigs.forEach(tab => {
      tabContents[tab.id] += `
        ${hourHTMLHeader}
        ${tab.content(hourlyDataImperial, hourlyDataMetric)}
        ${hourHTMLFooter}
      `;
    });
  }

  // Assemble the final HTML from the generated tab contents
  let hoursHTML = '<div class="flex-row hours-html"><div>';
  tabConfigs.forEach(tab => {
    const activeClass = tab.isActive ? 'active' : '';
    hoursHTML += `
      <div id="${tab.id}" class="tabcontent ${activeClass}">
        <div class="scroll-container custom-scroll">
          <div class="flex-tabcontent">
            ${tabContents[tab.id]}
          </div>
        </div>
      </div>
    `;
  });

  // ADD THIS LINE
  hoursHTML += '</div></div>';

  return hoursHTML;

  
// end gwproForecastHourly()
}

window.addEventListener('DOMContentLoaded', () => {
  hourlyGlobalsInstance = new HeaderGlobals();

})
