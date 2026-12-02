let headerGlobalsInstance

function gwproToggleSevenDayHourly(targetId) {
  const hoursHtmlDiv = document.querySelector("#gwpro-hours-html-div")
  const daysHtmlDiv = document.querySelector("#gwpro-days-html-div")
  const hourlyTabs = document.querySelector("#gwpro-hourly-tabs")
  const sevenDayTabs = document.querySelector("#gwpro-seven-day-tabs")
  if (!daysHtmlDiv || !hoursHtmlDiv || !hourlyTabs || !sevenDayTabs) return

  const showingSevenDay = targetId === "gwpro-seven-day-button" || targetId === "gwpro-seven-day-button-hourly"

  // Keep the visitor's data category (Temperature, Rain Chance, Wind ...) when
  // they switch between the 7-day and hourly views, instead of resetting to
  // Temperature. Both tablists list the same categories in the same order, so
  // the selected tab's position in the view being left picks the matching tab
  // in the view being shown. Reading it from the DOM (rather than tracking
  // clicks) also covers tabs chosen with the arrow keys.
  const fromTabs = showingSevenDay ? hourlyTabs : sevenDayTabs
  const toTabs = showingSevenDay ? sevenDayTabs : hourlyTabs
  const selectedIndex = gwproSelectedTabIndex(fromTabs)

  // Handle switching to 7-day view (from either button)
  if (showingSevenDay) {
    hoursHtmlDiv.style.display = "none"
    daysHtmlDiv.style.display = "block"
    hourlyTabs.style.display = "none"
    sevenDayTabs.style.display = "block"
  }

  // Handle switching to hourly view (from either button)
  if (!showingSevenDay) {
    hoursHtmlDiv.style.display = "block"
    daysHtmlDiv.style.display = "none"
    hourlyTabs.style.display = "flex"
    sevenDayTabs.style.display = "none"
  }

  const toTabList = Array.from(toTabs.querySelectorAll('[role="tab"]'))
  gwproSelectTab(toTabList[selectedIndex] || toTabList[0])

  // Both halves of the segmented control stay on screen; selection is carried
  // by aria-pressed, which drives both the pill styling and the screen-reader
  // state. Each panel has its own pair, so update all four.
  gwproSetForecastToggleState(showingSevenDay)
}

/**
 * Mark the forecast segmented control. `sevenDayActive` true means the 7-day
 * view is on screen, so the "7 Day" halves are the pressed ones.
 */
function gwproSetForecastToggleState(sevenDayActive) {
  const pairs = [
    ["#gwpro-seven-day-button", "#gwpro-hourly-button"],
    ["#gwpro-seven-day-button-hourly", "#gwpro-hourly-button-hourly"],
  ]

  pairs.forEach(([sevenDaySelector, hourlySelector]) => {
    const sevenDayEl = document.querySelector(sevenDaySelector)
    const hourlyEl = document.querySelector(hourlySelector)
    if (sevenDayEl) sevenDayEl.setAttribute("aria-pressed", String(sevenDayActive))
    if (hourlyEl) hourlyEl.setAttribute("aria-pressed", String(!sevenDayActive))
  })
}

/**
 * Position (0-based) of the selected tab inside a forecast region's tablist.
 * Falls back to 0 (Temperature) when nothing is marked selected.
 */
function gwproSelectedTabIndex(region) {
  const tabs = Array.from(region.querySelectorAll('[role="tab"]'))
  const index = tabs.findIndex((t) => t.getAttribute("aria-selected") === "true")
  return index === -1 ? 0 : index
}

function gwproHandleToggleButtonClick(e) {
  gwproToggleSevenDayHourly(e.currentTarget.id)
}

/**
 * Mark the temperature unit segmented control. `unit` is "fahrenheit" or
 * "celsius". Styling hangs off aria-pressed so the visible selection and the
 * accessible selection are the same piece of state.
 */
function gwproSetUnitToggleState(unit) {
  const fahrenheitEl = document.querySelector("#click-fahrenheit-header")
  const celsiusEl = document.querySelector("#click-celsius-header")
  const fahrenheitActive = unit === "fahrenheit"
  if (fahrenheitEl) {
    fahrenheitEl.setAttribute("aria-pressed", String(fahrenheitActive))
    fahrenheitEl.style.color = ""
  }
  if (celsiusEl) {
    celsiusEl.setAttribute("aria-pressed", String(!fahrenheitActive))
    celsiusEl.style.color = ""
  }
}

function gwproFindUvLevel() {
  // Round the raw UV value so it can be displayed and bucketed reliably
  const rawUv = headerGlobalsInstance.minutelyDataImperial?.data?.[0]?.uv
  const uv = Math.round(Number(rawUv))
  const uvValue = Number.isFinite(uv) ? uv : "--"
  let uvLevel
  let uvLevelBackgroundColor
  let uvColor

  switch (true) {
    case uv >= 0 && uv <= 2:
      uvLevel = gwproT("uvLow", "low")
      uvLevelBackgroundColor = "#299501"
      uvColor = "white"
      break
    case uv >= 3 && uv <= 5:
      uvLevel = gwproT("uvModerate", "moderate")
      uvLevelBackgroundColor = "#F7E400"
      uvColor = "black"
      break
    case uv >= 6 && uv <= 7:
      uvLevel = gwproT("uvHigh", "high")
      uvLevelBackgroundColor = "#F85900"
      uvColor = "white"
      break
    case uv >= 8 && uv <= 10:
      uvLevel = gwproT("uvVeryHigh", "very high")
      uvLevelBackgroundColor = "#D8001D"
      uvColor = "white"
      break
    case uv >= 11:
      uvLevel = gwproT("uvExtreme", "extreme")
      uvLevelBackgroundColor = "#6B49C8"
      uvColor = "white"
      break
  }

  return { uvValue, uvLevel, uvLevelBackgroundColor, uvColor }
}

function gwproConvertUnixTimestampToAmpm(unixTimestamp) {
  // JavaScript's Date object expects milliseconds, so multiply by 1000
  const date = new Date(unixTimestamp * 1000)

  // Use toLocaleTimeString to get the time in the local timezone,
  // with options for 12-hour format (AM/PM), 2-digit hours/minutes/seconds.
  const options = {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    hour12: true, // This ensures AM/PM format
  }

  // The 'en-US' locale is commonly used for standard AM/PM display.
  // You can change 'en-US' to another locale if you need different formatting rules
  // (e.g., 'en-GB' for 24-hour format by default, or other languages).
  return date.toLocaleTimeString("en-US", options)
}

function formatSunriseSunsetHeader() {
  // placeholder for sunrise sunset
  const regexSunriseSunset = /\d{2}:\d{2}/
  const regexTime = /\d+:\d{2}/

  try {
    let strSunrise = headerGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunrise_ts
    let strSunset = headerGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunset_ts
    const strTime = headerGlobalsInstance?.localTimeMilitary

    strSunrise = gwproConvertUnixTimestampToAmpm(strSunrise)
    strSunset = gwproConvertUnixTimestampToAmpm(strSunset)

    headerGlobalsInstance.sunrise = strSunrise.match(regexSunriseSunset)[0].replace(":", "")
    headerGlobalsInstance.sunset = strSunset.match(regexSunriseSunset)[0].replace(":", "")
    headerGlobalsInstance.localTime = strTime.match(regexTime)[0].replace(":", "")
    headerGlobalsInstance.localTime = Number.parseInt(headerGlobalsInstance.localTime)

    headerGlobalsInstance.sunrise = Number.parseInt(headerGlobalsInstance?.sunrise)
    headerGlobalsInstance.sunset = Number.parseInt(headerGlobalsInstance?.sunset) + 1200
  } catch (error) {
    console.error(error.message)
  }
}

function gwproChooseThemeModeHeader(defaultThemeMode) {
  const settings = typeof gwproHeader !== "undefined" ? gwproHeader?.settings : undefined
  headerGlobalsInstance.themeMode = settings?.themeMode || defaultThemeMode
}

function militaryToStandardHeader(time) {
  try {
    // Split the input string into hours and minutes
    let [hours, minutes] = time.split(":")

    // Convert hours to number
    hours = Number.parseInt(hours)

    // Determine the period (AM/PM)
    const period = hours >= 12 ? "PM" : "AM"

    // Convert hours from 24-hour format to 12-hour format
    hours = hours % 12
    hours = hours ? hours : 12 // If hours is 0, set it to 12

    // Return the formatted time
    return `${hours}:${minutes.toString().padStart(2, "0")} ${period}`
  } catch (error) {
    console.error(`Error in militaryToStandardHeader function: ${error.message}`)
    return "Invalid Time"
  }
}

function standardToMilitaryHeader(time) {
  // Split the input string into time and period (AM/PM)
  const [timePart, period] = time.split(" ")
  let [hours, minutes] = timePart.split(":")

  // Convert hours to number
  hours = Number.parseInt(hours)

  // Convert hours from 12-hour format to 24-hour format
  if (period === "PM" && hours !== 12) {
    hours += 12
  }
  if (period === "AM" && hours === 12) {
    hours = 0
  }

  // Pad hours with leading zero if necessary
  hours = hours.toString().padStart(2, "0")
  // Return the formatted time
  return `${hours}:${minutes}`
}

function gwproGetDates() {
  // Short weekday names for today and the next six days, in the site's
  // language (was a fixed English Sun-Sat list). Only day1-day7 are used: day1
  // by the "Updated <day>" line and day1-day7 by the 7-day strip.
  return gwproWeekdayNames(7)
}

function gwproOpenTab(evt, tabName) {
  evt.preventDefault()
  // aria-selected, roving tabindex and the panel are all updated together,
  // and only within the clicked tab's own tablist.
  gwproSelectTab(evt.currentTarget)
}

function parseHtmlCodeHeader() {
  // Declare parseHtmlCodeHeader() scoped function variables
  const weatherWidgetContainerHeader = document.querySelector("#weather-widget-container-header")
  const currentDates = gwproGetDates()

  // "Now" is the current time AT THE FORECAST LOCATION. This previously read
  // the visitor's device clock, which meant isDayHeader() compared the
  // visitor's wall time against the location's sunrise and sunset - correct
  // only for visitors who happen to share the location's time zone.
  const gwproTzId = headerGlobalsInstance.minutelyDataImperial?.minutely?.[0]?.tz_id
  const lastUpdatedStandard = gwproLocationNowStandard(gwproTzId)
  headerGlobalsInstance.localTimeMilitary = standardToMilitaryHeader(lastUpdatedStandard)

  function generateWeatherHTML(currentDates) {
    const currentGustImperial = headerGlobalsInstance.minutelyDataImperial?.data?.[0]?.gust
    const currentGustMetric = headerGlobalsInstance.minutelyDataMetric?.data?.[0]?.gust

    // parse location format (remove zipcode)
    let fullFormatted = headerGlobalsInstance?.geocodeData?.results?.[0]?.formatted
    let countryCode = headerGlobalsInstance?.geocodeData?.results?.[0]?.country_code
    countryCode = countryCode.toUpperCase()
    // Split by comma, remove last part (country), and strip zipcodes from each part
    let parts = fullFormatted?.split(',')?.slice(0, -1)
    parts = parts?.map(part => part.trim().replace(/\s*\d{5}(-\d{4})?$/, '').trim()).filter(Boolean)
    let formatted = parts?.join(', ') + `, ${countryCode}`

    headerGlobalsInstance.currentCode = headerGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.code

    // The cached `current` block carries whatever wording WeatherAPI chose when
    // the response was fetched, so after sunset it can still read "Sunny".
    // Re-derive it against the location's own clock. Populate sunrise/sunset
    // first: isDayHeader() reads the values formatSunriseSunsetHeader() sets.
    formatSunriseSunsetHeader()
    const currentCondition = gwproConditionText(
      headerGlobalsInstance.currentCode,
      headerGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.description,
      isDayHeader(),
    )
    const conditionIcon = setConditionIconHeader(headerGlobalsInstance.currentCode)

    function alertModalHtmlHeader() {
      const alerts = headerGlobalsInstance?.alertsWeatherData?.alerts
      // Return an empty string if there are no alerts
      if (!alerts || alerts.length === 0) {
        return ""
      }

      const alertCountLabel = gwproEscapeHtml(
        alerts.length === 1
          ? gwproT("alertsOne", "1 active weather alert. View details")
          : gwproSprintf(gwproT("alertsMany", "%d active weather alerts. View details"), alerts.length),
      )

      // Use .map() to generate the HTML for each individual alert item
      const allAlertItemsHtml = alerts
        .map(
          (alert) => `
        <div class="gwpro-alert-item">
            <h3 class="gwpro-alert-title">${gwproEscapeHtml(alert.title)}</h3>
            <p class="gwpro-alert-description">${gwproEscapeHtml(gwproUnwrapAlertText(alert.description))}</p>
        </div>
    `,
        )
        .join("") // Combine all alert item strings into one block

      // Construct the full modal HTML with ONE gwpro-modal-body wrapping all the alert items
      const modalHtml = `
        <button type="button" class="alert-icon-class" id="alert-icon-id-header"
                aria-haspopup="dialog" aria-expanded="false" aria-controls="gwpro-alert-dialog-header">
            <span aria-hidden="true">&#9888;</span>
            <span class="sr-only">${alertCountLabel}</span>
        </button>
        <dialog class="modal-overlay alert-modal gwpro-alert-dialog" id="gwpro-alert-dialog-header" aria-labelledby="gwpro-alert-dialog-title-header">
            <div class="modal-content">
                <h2 class="sr-only" id="gwpro-alert-dialog-title-header">${gwproEscapeHtml(gwproSprintf(gwproT("alertsTitle", "Weather alerts for %s"), formatted))}</h2>
                <button type="button" class="modal-close-class" id="modal-close-id-header" aria-label="${gwproTe("closeAlerts", "Close weather alerts")}">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="gwpro-modal-body" tabindex="0">
                    ${allAlertItemsHtml}
                </div>
            </div>
        </dialog>
    `

      return modalHtml
    }

    const daysHTML = gwproForecastSevenDay(currentDates)
    const hoursHTML = gwproForecastHourly()

    return `
    <article class="weather-widget-header gwpro-mobile-collapsed" aria-labelledby="header-weather-location">
      <div class="flex-row flex-row1">
        <div class="flex-col custom-flex-col1">
          <h3 class="weather-city" id="header-weather-location">${gwproEscapeHtml(formatted)}</h3>
          <div class="div-last-updated">
            <p class="weather-date color-dynamic-data">
              <span id="gwpro-label-last-updated">${gwproTe("updated", "Updated")}</span>
              <time id="gwpro-translate-current-dates-day1">${gwproEscapeHtml(currentDates.day1)}</time>, <time id="gwpro-last-updated" class="last-updated-class-selector">${gwproEscapeHtml(gwproLocalizeClock(lastUpdatedStandard))}</time>
            </p>
          </div>
          
          <div class="flex-row custom-row" role="group" aria-label="${gwproTe("currentTemperature", "Current temperature")}">
            <div class="gwpro-condition-media">
              ${conditionIcon.kind === "video" ? `
              <video id="gwpro-current-condition-icon" class="gwpro-condition-video" data-gwpro-src="${gwproEscapeHtml(conditionIcon.src)}" data-gwpro-alt="${gwproEscapeHtml(currentCondition)}" data-gwpro-fallback="${gwproEscapeHtml(conditionIcon.fallback)}" data-gwpro-fallback-kind="${conditionIcon.fallbackKind}"${conditionIcon.poster ? ` poster="${gwproEscapeHtml(conditionIcon.poster)}"` : ""} width="192" height="108" muted loop playsinline disablepictureinpicture disableremoteplayback preload="none" aria-hidden="true"></video>` : `
              <img id="gwpro-current-condition-icon" class="gwpro-condition-${conditionIcon.kind}" src="${gwproEscapeHtml(conditionIcon.src)}" alt="${gwproEscapeHtml(currentCondition)}"${conditionIcon.fallback ? ` data-gwpro-fallback="${gwproEscapeHtml(conditionIcon.fallback)}" data-gwpro-fallback-kind="${conditionIcon.fallbackKind}"` : ""} width="192" height="108" decoding="async">`}
              <button type="button" class="gwpro-motion-toggle" id="gwpro-motion-toggle-header" aria-pressed="false" aria-label="${gwproTe("pauseAnimation", "Pause weather animation")}"${conditionIcon.kind === "still" ? " hidden" : ""}>
                <svg class="gwpro-icon-pause" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                <svg class="gwpro-icon-play" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
              </button>
            </div>
            <div class="temp-value">
              <span id="current-tempc-header">${Math.round(headerGlobalsInstance.minutelyDataMetric?.data?.[0]?.temp)}&deg;<span class="sr-only">C</span></span>
              <span id="current-tempf-header">${Math.round(headerGlobalsInstance.minutelyDataImperial?.data?.[0]?.temp)}&deg;<span class="sr-only">F</span></span>
            </div>
            <div class="unit-toggle-wrapper" role="group" aria-label="${gwproTe("unitGroup", "Temperature unit")}">
              <button type="button" class="no-select unit-toggle-btn" id="click-fahrenheit-header" data-role="unit-toggle" aria-label="${gwproTe("fahrenheit", "Fahrenheit")}" aria-pressed="true">F</button>
              <button type="button" class="no-select unit-toggle-btn" id="click-celsius-header" data-role="unit-toggle" aria-label="${gwproTe("celsius", "Celsius")}" aria-pressed="false">C</button>
            </div>
            
          </div>  
          <div class="label-condition-description-container">
            <p id='label-condition-description' class="color-condition">${gwproEscapeHtml(currentCondition)}</p>
          </div>
        </div>

        <div class="flex-col custom-flex-col2">
           <div class="rain-chance-div">
             <span id="gwpro-label-rain-chance" class="rainchance">${gwproTe("rainChance", "Rain Chance")}</span> <span class="color-dynamic-data">${headerGlobalsInstance.dailyDataImperial?.data?.[0]?.pop}%</span></div>
           <div class="wind-gust-div">
             <span id="gwpro-label-gusts" class="wind">${gwproTe("gusts", "Gusts Now")}</span>
             <span class="color-dynamic-data" id="gwpro-header-gust-mph">${Math.round(currentGustImperial)} mph</span>
             <span class="color-dynamic-data" id="gwpro-header-gust-kph">${Math.round(currentGustMetric)} km/h</span>
           </div>
           <div class="uv-div">
             <span id="gwpro-label-uvindex" class="uvindex">${gwproTe("uvNow", "UV Now")}</span> <span id="gwpro-uv-div-span" class="color-dynamic-data"></span>
           </div>
           <div class="sunrise-div">
             <span id="gwpro-label-sunrise" class="sunrise">${gwproTe("sunrise", "Sunrise")}</span> <span id="sunrise-military-standard-header" class="color-dynamic-data"></span>
           </div>
           <div class="low-div">
             <span id="gwpro-label-low" class="temp-low">${gwproTe("low", "Low")}</span>
             <span class="color-dynamic-data" id="gwpro-mintemp-f">${Math.round(headerGlobalsInstance.dailyDataImperial?.data?.[0]?.low_temp)}&deg;F</span>
             <span class="color-dynamic-data" id="gwpro-mintemp-c">${Math.round(headerGlobalsInstance.dailyDataMetric?.data?.[0]?.low_temp)}&deg;C</span>
           </div>
        </div>
    
        <div class="flex-col custom-flex-col3">
           <div class="precip-div">
             <span id="gwpro-label-precip" class="precipitation">${gwproTe("precipitation", "Precipitation")}</span>
             <span class="color-dynamic-data" id="gwpro-totalprecip-in">${headerGlobalsInstance.dailyDataImperial?.data?.[0]?.precip.toFixed(2)} in</span>
             <span class="color-dynamic-data" id="gwpro-totalprecip-mm">${headerGlobalsInstance.dailyDataMetric?.data?.[0]?.precip.toFixed(2)} mm</span>
           </div>
           <div class="vis-div">
             <span id="gwpro-label-vis" class="visibility">${gwproTe("visibility", "Visibility")}</span>
             <span class="color-dynamic-data" id="gwpro-avgvis-miles">${headerGlobalsInstance.dailyDataImperial?.data?.[0]?.vis} mi</span>
             <span class="color-dynamic-data" id="gwpro-avgvis-km">${headerGlobalsInstance.dailyDataMetric?.data?.[0]?.vis} km</span>
           </div>
           <div class="humid-div">
             <span id="gwpro-label-humid" class="humidity">${gwproTe("humidity", "Humidity")}</span>
             <span class="color-dynamic-data">${headerGlobalsInstance.dailyDataImperial?.data?.[0]?.rh}%</span>
           </div>
           <div class="sunset-div">
             <span id="gwpro-label-sunset" class="sunset">${gwproTe("sunset", "Sunset")}</span> <span class="color-dynamic-data" id="sunset-military-standard-header"></span>
           </div>
           <div class="high-div">
             <span id="gwpro-label-high" class="temp-high">${gwproTe("high", "High")}</span>
             <span class="color-dynamic-data" id="gwpro-maxtemp-f">${Math.round(headerGlobalsInstance.dailyDataImperial?.data?.[0]?.high_temp)}&deg;F</span>
             <span class="color-dynamic-data" id="gwpro-maxtemp-c">${Math.round(headerGlobalsInstance.dailyDataMetric?.data?.[0]?.high_temp)}&deg;C</span>
           </div>
           

        </div>

      <!-- end flex-row -->
      </div>

      <!-- Phone-only disclosure. Hidden above 600px by CSS. -->
      <div class="gwpro-mobile-expand-row">
        <button type="button" class="gwpro-mobile-expand" id="gwpro-mobile-expand-header"
                aria-expanded="false" aria-controls="gwpro-seven-day-tabs gwpro-hourly-tabs">
          <span class="gwpro-mobile-expand-label">${gwproTe("showForecast", "Show forecast")}</span>
          <span class="gwpro-mobile-expand-chevron" aria-hidden="true">&#9662;</span>
        </button>
      </div>

      <div id="gwpro-seven-day-tabs" role="region" aria-label="${gwproTe("sevenDayRegion", "7-day forecast")}">

        <div class="tab-wrapper">
          <!-- Tab links -->
          <div class="tab no-select" role="tablist" aria-label="${gwproTe("sevenDayTabs", "7-day forecast data categories")}">
            <button type="button" id="gwpro-tablinks-temp" class="tablinks active" onclick="gwproOpenTab(event, 'gwproTab1')" role="tab" aria-controls="gwproTab1" aria-selected="true">${gwproTe("temperature", "Temperature")}</button>
            <button type="button" id="gwpro-tablinks-rainchance" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab2')" role="tab" aria-controls="gwproTab2" aria-selected="false">${gwproTe("rainChance", "Rain Chance")}</button>
            <button type="button" id="gwpro-tablinks-precip" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab3')" role="tab" aria-controls="gwproTab3" aria-selected="false">${gwproTe("precipitation", "Precipitation")}</button>
            <button type="button" id="gwpro-tablinks-wind" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab4')" role="tab" aria-controls="gwproTab4" aria-selected="false">${gwproTe("wind", "Wind")}</button>
            <button type="button" id="gwpro-tablinks-humid" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab5')" role="tab" aria-controls="gwproTab5" aria-selected="false">${gwproTe("humidity", "Humidity")}</button>
            <button type="button" id="gwpro-tablinks-vis" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab6')" role="tab" aria-controls="gwproTab6" aria-selected="false">${gwproTe("visibility", "Visibility")}</button>
            <button type="button" id="gwpro-tablinks-uvindex" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab7')" role="tab" aria-controls="gwproTab7" aria-selected="false">${gwproTe("uvIndex", "UV Index")}</button>
            <button type="button" id="gwpro-tablinks-aqi" class="tablinks" onclick="gwproOpenTab(event, 'gwproTab8')" role="tab" aria-controls="gwproTab8" aria-selected="false">${gwproTe("aqi", "AQI")}</button>
          </div>
          <div class="forecast-toggle-row">
            <button type="button" id="gwpro-seven-day-button" class="forecast-toggle-btn" onclick="gwproHandleToggleButtonClick(event)" aria-label="${gwproTe("showSevenDay", "Show 7-day forecast")}" aria-pressed="true">${gwproTe("sevenDay", "7 Day")}</button>
            <button type="button" id="gwpro-hourly-button" class="forecast-toggle-btn" onclick="gwproHandleToggleButtonClick(event)" aria-label="${gwproTe("showHourly", "Show hourly forecast")}" aria-pressed="false">${gwproTe("hourly", "Hourly")}</button>
          </div>
        </div>

        <!-- Tab content -->
        <div id="gwpro-days-html-div">${daysHTML}</div>

      </div>


     
      <div id="gwpro-hourly-tabs" role="region" aria-label="${gwproTe("hourlyRegion", "Hourly forecast")}">
        <div class="tab-wrapper">
          <!-- Tab links -->
          <div class="tab no-select" role="tablist" aria-label="${gwproTe("hourlyTabs", "Hourly forecast data categories")}">
            <button type="button" id="gwpro-tablinks-temp-hourly" class="tablinks active" onclick="gwproOpenTab(event, 'gwproHourlyTab1')" role="tab" aria-controls="gwproHourlyTab1" aria-selected="true">${gwproTe("temperature", "Temperature")}</button>
            <button type="button" id="gwpro-tablinks-rainchance-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab2')" role="tab" aria-controls="gwproHourlyTab2" aria-selected="false">${gwproTe("rainChance", "Rain Chance")}</button>
            <button type="button" id="gwpro-tablinks-precip-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab3')" role="tab" aria-controls="gwproHourlyTab3" aria-selected="false">${gwproTe("precipitation", "Precipitation")}</button>
            <button type="button" id="gwpro-tablinks-wind-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab4')" role="tab" aria-controls="gwproHourlyTab4" aria-selected="false">${gwproTe("gustsTab", "Gusts")}</button>
            <button type="button" id="gwpro-tablinks-humid-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab5')" role="tab" aria-controls="gwproHourlyTab5" aria-selected="false">${gwproTe("humidity", "Humidity")}</button>
            <button type="button" id="gwpro-tablinks-vis-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab6')" role="tab" aria-controls="gwproHourlyTab6" aria-selected="false">${gwproTe("visibility", "Visibility")}</button>
            <button type="button" id="gwpro-tablinks-uvindex-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab7')" role="tab" aria-controls="gwproHourlyTab7" aria-selected="false">${gwproTe("uvIndex", "UV Index")}</button>
            <button type="button" id="gwpro-tablinks-aqi-hourly" class="tablinks" onclick="gwproOpenTab(event, 'gwproHourlyTab8')" role="tab" aria-controls="gwproHourlyTab8" aria-selected="false">${gwproTe("aqi", "AQI")}</button>
          </div>
          <div class="forecast-toggle-row">
            <button type="button" id="gwpro-seven-day-button-hourly" class="forecast-toggle-btn" onclick="gwproHandleToggleButtonClick(event)" aria-label="${gwproTe("showSevenDay", "Show 7-day forecast")}" aria-pressed="false">${gwproTe("sevenDay", "7 Day")}</button>
            <button type="button" id="gwpro-hourly-button-hourly" class="forecast-toggle-btn" onclick="gwproHandleToggleButtonClick(event)" aria-label="${gwproTe("showHourly", "Show hourly forecast")}" aria-pressed="true">${gwproTe("hourly", "Hourly")}</button>
          </div>
        </div>
        <!-- Tab content -->
        <div id="gwpro-hours-html-div" class="flex-row">
          <div>${hoursHTML}</div>
        </div>
      </div>

      <!-- Alert icon placed under hourly forecast -->
      <div class="alert-container">
        ${alertModalHtmlHeader()}
      </div>
    </article>

  `

    // end generateWeatherHTML() for "header"
  }

  // add html elements to DOM
  if (weatherWidgetContainerHeader) weatherWidgetContainerHeader.innerHTML = generateWeatherHTML(currentDates)

  initMobileDisclosureHeader()

  // Shrink-wrap the location heading's box to its widest wrapped line so
  // the parameter columns to its right sit flush against the visible text.
  gwproFitLocationWidth("#header-weather-location")
  
  // move alert modal to inside the body
  const modal = document.querySelector("#gwpro-alert-dialog-header")
  if (modal) document.body.appendChild(modal)

  // Keyboard + ARIA state for both forecast tablists.
  document
    .querySelectorAll('#weather-widget-container-header [role="tablist"]')
    .forEach((tablist) => gwproInitTablist(tablist))

  // Lazy loading, pause/play and reduced-motion handling for the condition
  // video or animated WebP (a static image gets no pause button).
  gwproInitMotionToggle(
    document.querySelector("#gwpro-current-condition-icon"),
    document.querySelector("#gwpro-motion-toggle-header"),
  )

  const alertIconSetActive = document.querySelector("#alert-icon-id-header")
  if (alertIconSetActive && headerGlobalsInstance?.alertsWeatherData?.alerts[0]?.title) {
    alertIconSetActive.classList.add("active")
  }

  const { uvValue, uvLevel, uvLevelBackgroundColor, uvColor } = gwproFindUvLevel()
  const uvDivSpanIdSelector = document.querySelector("#gwpro-uv-div-span")
  if (uvDivSpanIdSelector) {
    // Display the risk-level word, color coded by risk level
    uvDivSpanIdSelector.textContent = uvLevel || ""
    uvDivSpanIdSelector.style.backgroundColor = uvLevelBackgroundColor
    uvDivSpanIdSelector.style.color = uvColor
    if (uvLevel) {
      uvDivSpanIdSelector.title = `UV ${uvValue} \u2013 ${uvLevel}`
      // Give screen readers the number as well as the risk word, as real
      // text (aria-label is not allowed on a plain <span>).
      const uvSr = document.createElement("span")
      uvSr.className = "sr-only"
      uvSr.textContent = `${uvValue}, `
      uvDivSpanIdSelector.prepend(uvSr)
    }
  }

  // The light/dark stylesheet and the alert stylesheet are enqueued by PHP
  // (gwpro_enqueue_theme_styles()), so they are in place before first paint.

  // set defaults
  const sunriseMilitaryStandard = document.querySelector("#sunrise-military-standard-header")
  const sunsetMilitaryStandard = document.querySelector("#sunset-military-standard-header")
  const clickFahrenheitHeader = document.querySelector("#click-fahrenheit-header")
  const clickCelsiusHeader = document.querySelector("#click-celsius-header")
  const currentTempC = document.querySelector("#current-tempc-header")
  const currentTempF = document.querySelector("#current-tempf-header")
  const headerGustMph = document.querySelector("#gwpro-header-gust-mph")
  const headerGustKph = document.querySelector("#gwpro-header-gust-kph")
  const maxtempF = document.querySelector("#gwpro-maxtemp-f")
  const maxtempC = document.querySelector("#gwpro-maxtemp-c")
  const mintempF = document.querySelector("#gwpro-mintemp-f")
  const mintempC = document.querySelector("#gwpro-mintemp-c")
  const totalPrecipIn = document.querySelector("#gwpro-totalprecip-in")
  const totalPrecipMm = document.querySelector("#gwpro-totalprecip-mm")
  const avgvisMiles = document.querySelector("#gwpro-avgvis-miles")
  const avgvisKm = document.querySelector("#gwpro-avgvis-km")
  const tabContentTempCs = Array.from(document.querySelectorAll(".tabcontent-tempc"))
  const tabContentTempFs = Array.from(document.querySelectorAll(".tabcontent-tempf"))
  const tabContentPrecipInches = Array.from(document.querySelectorAll(".tabcontent-precipinches"))
  const tabContentPrecipMm = Array.from(document.querySelectorAll(".tabcontent-precipmm"))
  // Hourly tab shows gusts, 7-day tab shows max sustained wind; one unit toggle covers both.
  const tabContentWindMph = Array.from(document.querySelectorAll(".tabcontent-gustmph, .tabcontent-maxwindmph"))
  const tabContentWindKph = Array.from(document.querySelectorAll(".tabcontent-gustkph, .tabcontent-maxwindkph"))
  const tabContentAvgIsMiles = Array.from(document.querySelectorAll(".tabcontent-avgvismiles"))
  const tabContentAvgVisKm = Array.from(document.querySelectorAll(".tabcontent-avgviskm"))

  tabContentTempCs.forEach((tempc) => (tempc.style.display = "none"))
  tabContentPrecipMm.forEach((precip) => (precip.style.display = "none"))
  tabContentWindKph.forEach((wind) => (wind.style.display = "none"))
  tabContentAvgVisKm.forEach((avgvis) => (avgvis.style.display = "none"))

  // standard vs metric
  if (headerGustKph) headerGustKph.style.display = "none"
  if (maxtempC) maxtempC.style.display = "none"
  if (mintempC) mintempC.style.display = "none"
  if (totalPrecipMm) totalPrecipMm.style.display = "none"
  if (avgvisKm) avgvisKm.style.display = "none"
  if (currentTempC) currentTempC.style.display = "none"
  
  // Imperial is what renders first, so seed the toggle state to match. This
  // used to be a pair of inline text colours, which (a) gave the active unit
  // no affordance beyond a slightly brighter grey and (b) left `fisactive`
  // false while Fahrenheit was in fact on screen.
  gwproSetUnitToggleState("fahrenheit")
  headerGlobalsInstance.fisactive = true
  headerGlobalsInstance.cisactive = false

  // The 7-day panel is the default view, so press the matching half.
  gwproSetForecastToggleState(true)

  // convert hour and minutes to military time e.g., 19:17 then convert it to AM PM time so that the
  // militaryToStandardHeader(time) function will be able to convert it to 7:17 PM properly
  // set sunrise and sunset to military time
  const todaysSunriseMilitary = standardToMilitaryHeader(
    gwproConvertUnixTimestampToAmpm(headerGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunrise_ts),
  )
  const todaysSunsetMilitary = standardToMilitaryHeader(
    gwproConvertUnixTimestampToAmpm(headerGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunset_ts),
  )

  // set the default for sunrise and sunset to standard time
  const todaysSunriseStandard = militaryToStandardHeader(todaysSunriseMilitary)
  const todaysSunsetStandard = militaryToStandardHeader(todaysSunsetMilitary)

  if (sunriseMilitaryStandard) sunriseMilitaryStandard.textContent = gwproLocalizeClock(todaysSunriseStandard)
  if (sunsetMilitaryStandard) sunsetMilitaryStandard.textContent = gwproLocalizeClock(todaysSunsetStandard)

  function attachEventListenersHeader() {
    // Opens only this widget's dialog. The old handler opened every
    // `.alert-modal` on the page, so a page with both widgets showed two.
    gwproInitAlertDialog(
      document.querySelector("#alert-icon-id-header"),
      document.querySelector("#gwpro-alert-dialog-header"),
    )

    // ✅ Delegated handler that survives DOM swaps by translation
    const container = document.querySelector("#weather-widget-container-header")
    if (container) {
      container.addEventListener("click", (e) => {
        const el = e.target.closest('[data-role="unit-toggle"]')
        if (!el) return
        e.preventDefault()
        clickfc(el.id)
      })
    }
  }

  attachEventListenersHeader()

  function clickfc(target_id) {
    if (target_id === "click-celsius-header") {
      if (!headerGlobalsInstance?.cisactive) {
        // Switch to Celsius
        currentTempF.style.display = "none"
        currentTempC.style.display = "inline-block"
        gwproSetUnitToggleState("celsius")

        // celsius vs fahrenheit
        headerGustKph.style.display = "inline-block"
        headerGustMph.style.display = "none"
        maxtempC.style.display = "inline-block"
        maxtempF.style.display = "none"
        mintempC.style.display = "inline-block"
        mintempF.style.display = "none"
        tabContentTempFs.forEach((tempf) => {
          if (tempf) tempf.style.display = "none"
        })
        tabContentTempCs.forEach((tempc) => {
          if (tempc) tempc.style.display = "inline-block"
        })
        tabContentPrecipMm.forEach((tempf) => {
          if (tempf) tempf.style.display = "inline-block"
        })
        tabContentPrecipInches.forEach((tempc) => {
          if (tempc) tempc.style.display = "none"
        })
        tabContentWindMph.forEach((wind) => {
          if (wind) wind.style.display = "none"
        })
        tabContentWindKph.forEach((wind) => {
          if (wind) wind.style.display = "inline-block"
        })
        tabContentAvgIsMiles.forEach((avgvis) => {
          if (avgvis) avgvis.style.display = "none"
        })
        tabContentAvgVisKm.forEach((avgvis) => {
          if (avgvis) avgvis.style.display = "inline-block"
        })

        totalPrecipMm.style.display = "inline-block"
        totalPrecipIn.style.display = "none"
        avgvisKm.style.display = "inline-block"
        avgvisMiles.style.display = "none"

        // Set active states
        headerGlobalsInstance.cisactive = true
        headerGlobalsInstance.fisactive = false
      }
    } else if (target_id === "click-fahrenheit-header") {
      if (!headerGlobalsInstance?.fisactive) {
        // Switch to Fahrenheit
        currentTempC.style.display = "none"
        currentTempF.style.display = "inline-block"
        gwproSetUnitToggleState("fahrenheit")

        headerGustKph.style.display = "none"
        headerGustMph.style.display = "inline-block"
        maxtempC.style.display = "none"
        maxtempF.style.display = "inline-block"
        mintempC.style.display = "none"
        mintempF.style.display = "inline-block"
        tabContentTempCs.forEach((tempc) => (tempc.style.display = "none"))
        tabContentTempFs.forEach((tempf) => (tempf.style.display = "inline-block"))
        tabContentPrecipMm.forEach((tempf) => (tempf.style.display = "none"))
        tabContentPrecipInches.forEach((tempc) => (tempc.style.display = "inline-block"))
        tabContentWindMph.forEach((wind) => (wind.style.display = "inline-block"))
        tabContentWindKph.forEach((wind) => (wind.style.display = "none"))
        tabContentAvgIsMiles.forEach((avgvis) => (avgvis.style.display = "inline-block"))
        tabContentAvgVisKm.forEach((avgvis) => (avgvis.style.display = "none"))
        totalPrecipMm.style.display = "none"
        totalPrecipIn.style.display = "inline-block"
        avgvisKm.style.display = "none"
        avgvisMiles.style.display = "inline-block"

        // Set active states
        headerGlobalsInstance.fisactive = true
        headerGlobalsInstance.cisactive = false
      }
    }
  }

  return {
    clickfc: clickfc,
  }
  // end parseHtmlCodeHeader()
}

async function fetchForecastHeader() {
  try {
    // No location has been configured yet. This is a setup state, not a
    // failure, so it gets its own neutral message rather than an error.
    if (typeof gwproHeader !== "undefined" && gwproHeader.unconfigured) {
      const container = document.querySelector("#weather-widget-container-header")
      if (container)
        container.innerHTML = `<div class="weather-widget-header"><p class="gwpro-setup-message">${gwproTe("setLocation", "Set a location to see weather.")}</p></div>`
      return
    }

    if (typeof gwproHeader === "undefined" || gwproHeader.error) {
      console.error(typeof gwproHeader === 'undefined'
        ? 'Global Weather Pro: the gwproHeader data object was never defined. A script optimization or caching plugin may be delaying or reordering inline scripts.'
        : 'Global Weather Pro: the server reported a weather data error. Enable WP_DEBUG_LOG and check wp-content/debug.log for the reason.')
      const container = document.querySelector("#weather-widget-container-header")
      if (container)
        container.innerHTML = `<div class="weather-widget-header"><p class="gwpro-setup-message">${gwproTe("loadError", "Could not load weather data.")}</p></div>`
      return
    }

    // The backend now returns WeatherAPI responses. Normalize them into the
    // Weatherbit-shaped objects the rest of the widget expects (see
    // weatherApiAdapter.js). Current conditions come from the `current` block
    // of the hourly forecast response since WeatherAPI has no minutely feed.
    const gwproHourlyResp = (gwproHeader.weather.hourlyWeatherData || gwproHeader.weather.hourlyWeatherDataImperial)
    const gwproDailyResp = (gwproHeader.weather.dailyWeatherData || gwproHeader.weather.dailyWeatherDataImperial)

    headerGlobalsInstance.alertsWeatherData = gwproBuildAlerts(gwproHeader.weather.alertsWeatherData)
    headerGlobalsInstance.geocodeData = gwproHeader.weather.geocodeData
    headerGlobalsInstance.dailyDataImperial = gwproBuildDaily(gwproDailyResp, "I")
    headerGlobalsInstance.dailyDataMetric = gwproBuildDaily(gwproDailyResp, "M")
    headerGlobalsInstance.hourlyDataImperial = gwproBuildHourly(gwproHourlyResp, "I")
    headerGlobalsInstance.hourlyDataMetric = gwproBuildHourly(gwproHourlyResp, "M")
    headerGlobalsInstance.minutelyDataImperial = gwproBuildCurrent(gwproHourlyResp, "I")
    headerGlobalsInstance.minutelyDataMetric = gwproBuildCurrent(gwproHourlyResp, "M")

    parseHtmlCodeHeader()
    formatSunriseSunsetHeader()
  } catch (error) {
    console.error(`Failed to process weather data: ${error}`)
  }
}

/**
 * Mobile disclosure for the header widget.
 *
 * The widget used to be removed entirely on phones via a navigator.userAgent
 * test, which hid the animated condition art from the majority of visitors
 * (and threw a TypeError on any mobile page that had no header container).
 * Instead the widget now renders everywhere and collapses to a summary card
 * below 600px: location, condition animation, temperature and condition text
 * stay visible, and the forecast strips are behind this toggle. The two
 * parameter columns are hidden outright at phone width by CSS, so this control
 * governs the forecast only.
 *
 * The collapse is purely presentational - every rule that acts on
 * `.gwpro-mobile-collapsed` lives inside the phone media query, so the class is
 * inert on tablet and desktop and the existing layout is untouched there.
 */
function initMobileDisclosureHeader() {
  const article = document.querySelector("#weather-widget-container-header .weather-widget-header")
  const button = document.querySelector("#gwpro-mobile-expand-header")
  if (!article || !button) return

  const label = button.querySelector(".gwpro-mobile-expand-label")

  button.addEventListener("click", () => {
    const isCollapsed = article.classList.toggle("gwpro-mobile-collapsed")
    button.setAttribute("aria-expanded", isCollapsed ? "false" : "true")
    if (label) {
      label.textContent = isCollapsed ? gwproT("showForecast", "Show forecast") : gwproT("hideForecast", "Hide forecast")
    }
  })
}

function isDayHeader() {
  // Preferred: WeatherAPI's own is_day flag for the location's current hour.
  const tzId = headerGlobalsInstance?.minutelyDataImperial?.minutely?.[0]?.tz_id
  const apiIsDay = gwproIsDaytime(
    headerGlobalsInstance?.hourlyDataImperial,
    headerGlobalsInstance?.dailyDataImperial,
    tzId,
  )
  if (apiIsDay !== null) return apiIsDay

  // Fallback only: compare the location's clock against its sunrise/sunset.
  // Reached when the hourly payload is missing or has no entry for this hour.
  return (
    headerGlobalsInstance.localTime >= headerGlobalsInstance?.sunrise &&
    headerGlobalsInstance?.localTime <= headerGlobalsInstance?.sunset
  )
}

// WeatherAPI condition code -> condition base name (day/night suffix appended
// at runtime). Each WeatherAPI code (1000-1282) is mapped to the closest
// available condition asset that the plugin already ships.
//
// Condition artwork is looked up in three folders under
// images/condition-images/, in this order, using the same file name:
//   1. ai-animations/clear-sky-day.mp4     muted looping video (the static
//                                          image below, if any, is its poster)
//   2. static-posters/clear-sky-day.webp   single still image
//   3. webp-animations/clear-sky-day.webp  legacy animated WebP, used until
//                                          the condition has a video
// PHP lists which MP4s and static images exist (gwproHeader.settings.animations and
// gwproHeader.settings.stills, see gwpro_get_condition_assets()), so the browser
// never requests a missing file. New files dropped into either folder are
// picked up automatically, with no code change.
const GWPRO_HEADER_ICON_MAP = {
  1000: "clear-sky", // Sunny / Clear
  1003: "partly-cloudy", // Partly cloudy
  1006: "cloudy", // Cloudy
  1009: "overcast", // Overcast
  1012: "haze", // Haze
  1015: "dust-haze", // Dust haze
  1018: "blowing-dust", // Blowing dust
  1021: "dust-storm", // Dust storm
  1024: "sandstorm", // Sand storm
  1027: "severe-sandstorm", // Severe Sand storm
  1030: "mist", // Mist
  1033: "smoke", // Smoky
  1036: "smoky-haze", // Smoky Haze
  1039: "smog", // Smog
  1042: "severe-smog", // Severe smog
  1045: "saharan-dust", // Saharan dust
  1048: "sand-dust", // Dust
  1063: "patchy-rain-possible", // Patchy rain possible
  1066: "patchy-snow-possible", // Patchy snow possible
  1069: "patchy-sleet-possible", // Patchy sleet possible
  1072: "patchy-freezing-drizzle-possible", // Patchy freezing drizzle possible
  1087: "thundery-outbreaks-possible", // Thundery outbreaks possible
  1114: "blowing-snow", // Blowing snow
  1117: "blizzard", // Blizzard
  1135: "fog", // Fog
  1147: "freezing-fog", // Freezing fog
  1150: "patchy-light-drizzle", // Patchy light drizzle
  1153: "light-drizzle", // Light drizzle
  1168: "freezing-drizzle", // Freezing drizzle
  1171: "heavy-freezing-drizzle", // Heavy freezing drizzle
  1180: "patchy-light-rain", // Patchy light rain
  1183: "light-rain", // Light rain
  1186: "moderate-rain-at-times", // Moderate rain at times
  1189: "moderate-rain", // Moderate rain
  1192: "heavy-rain-at-times", // Heavy rain at times
  1195: "heavy-rain", // Heavy rain
  1198: "light-freezing-rain", // Light freezing rain
  1201: "moderate-or-heavy-freezing-rain", // Moderate or heavy freezing rain
  1204: "light-sleet", // Light sleet
  1207: "moderate-or-heavy-sleet", // Moderate or heavy sleet
  1210: "patchy-light-snow", // Patchy light snow
  1213: "light-snow", // Light snow
  1216: "patchy-moderate-snow", // Patchy moderate snow
  1219: "moderate-snow", // Moderate snow
  1222: "patchy-heavy-snow", // Patchy heavy snow
  1225: "heavy-snow", // Heavy snow
  1237: "ice-pellets", // Ice pellets
  1240: "light-rain-shower", // Light rain shower
  1243: "moderate-or-heavy-rain-shower", // Moderate or heavy rain shower
  1246: "torrential-rain-shower", // Torrential rain shower
  1249: "light-sleet-showers", // Light sleet showers
  1252: "moderate-or-heavy-sleet-showers", // Moderate or heavy sleet showers
  1255: "light-snow-showers", // Light snow showers
  1258: "heavy-snow-shower", // Moderate or heavy snow showers
  1261: "light-showers-of-ice-pellets", // Light showers of ice pellets
  1264: "moderate-or-heavy-showers-of-ice-pellets", // Moderate or heavy showers of ice pellets
  1273: "patchy-light-rain-with-thunder", // Patchy light rain with thunder
  1276: "moderate-or-heavy-rain-with-thunder", // Moderate or heavy rain with thunder
  1279: "patchy-light-snow-with-thunder", // Patchy light snow with thunder
  1282: "moderate-or-heavy-snow-with-thunder", // Moderate or heavy snow with thunder
}

/**
 * Picks the artwork for the current condition (see the folder order above).
 *
 * Returns { kind, src, poster, fallback, fallbackKind }:
 *   kind      "video" | "still" | "animated"
 *   fallback  what to show if `src` fails to load ("" when nothing is left)
 */
function setConditionIconHeader(code) {
  formatSunriseSunsetHeader()
  const suffix = isDayHeader() ? "day" : "night"

  //const suffix = 'day'
  //code=1003

  const base = GWPRO_HEADER_ICON_MAP[code] || "unknown-precipitation"
  const name = `${base}-${suffix}`
  const dir = `${gwproHeader.settings.pluginUrl}images/condition-images/`
  const video = `${dir}ai-animations/${name}.mp4`
  const still = `${dir}static-posters/${name}.webp`
  const animated = `${dir}webp-animations/${name}.webp`

  const videos = gwproHeader.settings.animations
  const stills = gwproHeader.settings.stills

  // No lists (e.g. an old cached page): try each in order and fall back on
  // load errors instead.
  if (!Array.isArray(videos) || !Array.isArray(stills)) {
    return { kind: "video", src: video, poster: still, fallback: still, fallbackKind: "still" }
  }

  const hasStill = stills.includes(name)

  if (videos.includes(name)) {
    return {
      kind: "video",
      src: video,
      poster: hasStill ? still : "",
      fallback: hasStill ? still : animated,
      fallbackKind: hasStill ? "still" : "animated",
    }
  }

  if (hasStill) {
    return { kind: "still", src: still, poster: "", fallback: animated, fallbackKind: "animated" }
  }

  return { kind: "animated", src: animated, poster: "", fallback: "", fallbackKind: "" }

  // end setConditionIconHeader() function
}

document.addEventListener("DOMContentLoaded", () => {
  headerGlobalsInstance = new HeaderGlobals()
  gwproChooseThemeModeHeader(headerGlobalsInstance?.themeMode)
  fetchForecastHeader()
})
