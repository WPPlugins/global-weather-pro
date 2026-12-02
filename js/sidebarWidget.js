let sidebarGlobalsInstance

// The condition -> SVG map now lives in weatherApiAdapter.js
// (GWPRO_CONDITION_ICON_MAP), shared with the header's forecast strips.
const GWPRO_SIDEBAR_ICON_MAP = GWPRO_CONDITION_ICON_MAP

function setConditionIconSidebar(code){
  formatSunriseSunsetSidebar()
  const entry = GWPRO_SIDEBAR_ICON_MAP[code] || { d: "extreme.svg", n: "extreme.svg" }
  const conditionIcon = isDaySidebar() ? entry.d : entry.n

  return `${gwproSidebar?.settings?.pluginUrl+'images/icons/weather-icons/production/svg/'+conditionIcon}`

// end setConditionIconSidebar() function
}

function isDaySidebar(){
  // Preferred: WeatherAPI's own is_day flag for the location's current hour.
  const tzId = sidebarGlobalsInstance?.minutelyDataImperial?.minutely?.[0]?.tz_id
  const apiIsDay = gwproIsDaytime(
    sidebarGlobalsInstance?.hourlyDataImperial,
    sidebarGlobalsInstance?.dailyDataImperial,
    tzId,
  )
  if (apiIsDay !== null) return apiIsDay

  // Fallback only: compare the location's clock against its sunrise/sunset.
  // daytime
  return sidebarGlobalsInstance.localTime >= sidebarGlobalsInstance?.sunrise && sidebarGlobalsInstance?.localTime <=sidebarGlobalsInstance?.sunset
 }

function gwproChooseLocation(defaultLocation){
  const settings = typeof gwproSidebar !== 'undefined' ? gwproSidebar?.settings : undefined
  sidebarGlobalsInstance.preferredLocation = settings?.location || defaultLocation
}

function gwproChooseThemeModeSidebar(defaultThemeMode){
  const settings = typeof gwproSidebar !== 'undefined' ? gwproSidebar?.settings : undefined
  sidebarGlobalsInstance.themeMode = settings?.themeModeSidebar || sidebarGlobalsInstance?.themeMode;
}

function gwprocopyShortcode() {
  let shortcodeInput = document.getElementById("gwpro-shortcode");
  shortcodeInput.select();
  shortcodeInput.setSelectionRange(0, 99999); // For mobile devices

  // Copy the text inside the text field
  document.execCommand("copy");

  // Optionally, you can alert the user that the shortcode has been copied
  alert("Shortcode copied: " + shortcodeInput?.value);
} 

function militaryToStandardSidebar(time) {
  try {
    // Split the input string into hours and minutes
    let [hours, minutes] = time.split(':');

    // Convert hours to number
    hours = parseInt(hours);

    // Determine the period (AM/PM)
    let period = hours >= 12 ? 'PM' : 'AM';

    // Convert hours from 24-hour format to 12-hour format
    hours = hours % 12;
    hours = hours ? hours : 12; // If hours is 0, set it to 12

    // Return the formatted time
    return `${hours}:${minutes.toString().padStart(2, '0')} ${period}`;
  } catch (error) {
    console.error(`Error in militaryToStandardSidebar function: ${error.message}`);
    return "Invalid Time";
  }
}

function standardToMilitarySidebar(time) {
  // Split the input string into time and period (AM/PM)
  let [timePart, period] = time.split(' ');
  let [hours, minutes] = timePart.split(':');

  // Convert hours to number
  hours = parseInt(hours);

  // Convert hours from 12-hour format to 24-hour format
  if (period === 'PM' && hours !== 12) {
      hours += 12;
  }
  if (period === 'AM' && hours === 12) {
      hours = 0;
  }

  // Pad hours with leading zero if necessary
  hours = hours.toString().padStart(2, '0');
  // Return the formatted time
  return `${hours}:${minutes}`;
}

function gwproGetDates() {
  // Create a new Date object
  const date = new Date();
  
  // Short weekday names in the site's language (was a fixed English list).
  // headerWidget.js defines a gwproGetDates() too; whichever loads last wins, so
  // both return the same localized day1-day7 names.
  const { day1, day2, day3, day4, day5, day6, day7, day8 } = gwproWeekdayNames(8);
  
  // Log the calculated day names for debugging

  // Create formatted dates for the next 5 days using the helper function `gwproFormatDate`
  const now = gwproFormatDate(date);  // Today's date
  const tomorrow = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 1));
  const thirdDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 2));
  const fourthDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 3));
  const fifthDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 4));
  const sixthDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 5));
  const seventhDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6));
  const eighthDay = gwproFormatDate(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 7));

  // Return all calculated values as an object
  return { now, tomorrow, thirdDay, fourthDay, fifthDay, sixthDay, seventhDay, eighthDay, day1, day2, day3, day4, day5, day6, day7, day8 };

}

// Helper function to format date into YYYY-MM-DD
function gwproFormatDate(date) {
  return date.getFullYear() + '-' + gwproPadToTwoDigits(date.getMonth() + 1) + '-' + gwproPadToTwoDigits(date.getDate());
}

// Helper function to pad numbers with a leading zero
function gwproPadToTwoDigits(number) {
  return number?.toString().padStart(2, '0');
}

function parseHtmlCodeSidebar(){
  // format time parameters
  let lastUpdated_military = formatMilitaryTime()

  // the slice method counts from indices -8 to -4 but doesn't count -4 so add an extra count
  const timestamp_local = sidebarGlobalsInstance.minutelyDataImperial?.minutely?.[0]?.timestamp_local; 
  // Parse the timestamp into a Date object
  let localTimeStamp = new Date(timestamp_local); 
  // Subtract one minute (60,000 milliseconds)
  localTimeStamp.setMinutes(localTimeStamp?.getMinutes() - 1); 
  // Output the adjusted time
  // Display in ISO format
  // Display hours and minutes

  let lastUpdated_standard = sidebarGlobalsInstance.minutelyDataImperial?.minutely?.[0]?.timestamp_local.slice(-8, -3)
  lastUpdated_standard = militaryToStandardSidebar(lastUpdated_standard)
  sidebarGlobalsInstance.localTime = lastUpdated_standard
  
  const weatherWidgetContainerSidebar=document.querySelector('#weather-widget-container-sidebar')
  const currentDates = gwproGetDates()
  let cityStateCountry

  //4855 Shaves Bluff Road, Macclenny, FL 32063 - street, city, statezipcode
  let locationFormatted = sidebarGlobalsInstance.geocodeData?.results?.[0]?.formatted
  let locationStreet = locationFormatted.trim().split(',')[0]
  let locationCity = locationFormatted.trim().split(',')[1]
  let stateCode = sidebarGlobalsInstance.geocodeData?.results?.[0]?.state_code
  let state = sidebarGlobalsInstance.geocodeData?.results?.[0]?.state
  locationFormatted = locationStreet + ',' + locationCity + ', ' + (stateCode || state)

  function formatTime(){
    const regex = /^\d+:\d+$/g
    let localMilitaryTime;

    localMilitaryTime=lastUpdatedStandard?.match(regex)[0].replace(':','')
    // localMilitaryTime='2000'
    let zeroMinutes = localMilitaryTime?.slice(-2)
    // Create a Date object for May 3, 2025, at 20:00 (8 PM)
    if(zeroMinutes=='00'){
      let hourPart = localMilitaryTime?.slice(0,2)
      let minPart;
      let newTime;
      let myDate = new Date(`2025-05-03T${hourPart}:00`);

      // Subtract one minute.  There are 60,000 milliseconds in a minute.(1959)
      myDate = new Date(myDate.getTime() - 60 * 1000);
      hourPart = myDate.getHours()
      minPart = myDate.getMinutes()
      newTime = hourPart.toString()+':'+minPart.toString()
      localMilitaryTime = newTime
    }

    else{
      localMilitaryTime=parseInt(localMilitaryTime)-1
      localMilitaryTime=localMilitaryTime.toString().slice(-2, localMilitaryTime?.length)
      // add append minutes to hours
      localMilitaryTime=lastUpdatedStandard?.slice(0, 3) + localMilitaryTime
    }
   
    // "Now" is the current time AT THE FORECAST LOCATION. This previously read
    // the visitor's device clock, which meant isDaySidebar() compared the
    // visitor's wall time against the location's sunrise and sunset - correct
    // only for visitors who happen to share the location's time zone.
    const gwproTzId = sidebarGlobalsInstance?.minutelyDataImperial?.minutely?.[0]?.tz_id
    lastUpdatedStandard = gwproLocationNowStandard(gwproTzId)
    sidebarGlobalsInstance.localTimeStandard = lastUpdatedStandard;
    sidebarGlobalsInstance.localTimeMilitary = standardToMilitarySidebar(lastUpdatedStandard)
    // sidebarGlobalsInstance.localTimeMilitary = standardToMilitarySidebar('9:18 AM')
  }

  // format time parameters and subtract 1 from minutely forecast
  let lastUpdatedStandard = sidebarGlobalsInstance.minutelyDataImperial?.minutely?.[0]?.timestamp_local.slice(-8, -3)

  formatTime()
  let lastUpdatedMilitary = formatMilitaryTime()

  let currentConditionIcon = sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.icon
  let current_code = sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.code
    
  function generateWeatherHTML() {
    let currentGustImperial = sidebarGlobalsInstance?.minutelyDataImperial?.data?.[0]?.gust
    let currentGustMetric = sidebarGlobalsInstance?.minutelyDataMetric?.data?.[0]?.gust

    // Format location for sidebar display (remove zipcode)
    let fullFormatted = sidebarGlobalsInstance?.geocodeData?.results?.[0]?.formatted
    let countryCode = sidebarGlobalsInstance?.geocodeData?.results?.[0]?.country_code
    countryCode = countryCode.toUpperCase()
    // Split by comma, remove last part (country), and strip zipcodes from each part
    let parts = fullFormatted?.split(',')?.slice(0, -1)
    parts = parts?.map(part => part.trim().replace(/\s*\d{5}(-\d{4})?$/, '').trim()).filter(Boolean)
    let formatted = parts?.join(', ') + `, ${countryCode}`

    // The cached `current` block carries whatever wording WeatherAPI chose when
    // the response was fetched, so after sunset it can still read "Sunny".
    // Re-derive it against the location's own clock. Populate sunrise/sunset
    // first: isDaySidebar() reads the values formatSunriseSunsetSidebar() sets.
    formatSunriseSunsetSidebar()
    const currentCondition = gwproConditionText(
      sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.code,
      sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.description,
      isDaySidebar(),
    )

    // Format one measurement for the sidebar grid. Trailing zeros are dropped
    // (10.0 -> 10), the unit is abbreviated, and a missing reading renders as
    // an em dash instead of "undefined".
    function gwproReadingSidebar(value, decimals, unit) {
      const n = Number(value);
      if (!Number.isFinite(n)) return '&mdash;';
      const gap = (unit === '%' || unit === '\u00b0') ? '' : '&thinsp;';
      return `${Number(n.toFixed(decimals))}${gap}${unit}`;
    }

    function alertModalHtmlSidebar() {
      const alerts = sidebarGlobalsInstance?.alertsWeatherData?.alerts;
      // Return an empty string if there are no alerts
      if (!alerts || alerts.length === 0) {
          return '';
      }
      const alertCountLabel = gwproEscapeHtml(
        alerts.length === 1
          ? gwproT('alertsOne', '1 active weather alert. View details')
          : gwproSprintf(gwproT('alertsMany', '%d active weather alerts. View details'), alerts.length)
      );
      // Use .map() to generate the HTML for each individual alert item
      const allAlertItemsHtml = alerts.map(alert => `
          <div class="gwpro-alert-item">
              <h3 class="gwpro-alert-title">${gwproEscapeHtml(alert.title)}</h3>
              <p class="gwpro-alert-description">${gwproEscapeHtml(gwproUnwrapAlertText(alert.description))}</p>
          </div>
      `).join(''); // Combine all alert item strings into one block

      // Construct the full modal HTML with ONE gwpro-modal-body wrapping all the alert items
      const modalHtml = `
          <button type="button" class="alert-icon-class active" id="alert-icon-id-sidebar"
                  aria-haspopup="dialog" aria-expanded="false" aria-controls="gwpro-alert-dialog-sidebar">
              <span aria-hidden="true">&#9888;</span>
              <span class="sr-only">${alertCountLabel}</span>
          </button>
          <dialog class="modal-overlay alert-modal gwpro-alert-dialog" id="gwpro-alert-dialog-sidebar" aria-labelledby="gwpro-alert-dialog-title-sidebar">
              <div class="modal-content">
                  <h2 class="sr-only" id="gwpro-alert-dialog-title-sidebar">${gwproEscapeHtml(gwproSprintf(gwproT('alertsTitle', 'Weather alerts for %s'), formatted))}</h2>
                  <button type="button" class="modal-close-class" id="modal-close-id-sidebar" aria-label="${gwproTe('closeAlerts', 'Close weather alerts')}">
                      <span aria-hidden="true">&times;</span>
                  </button>
                  <div class="gwpro-modal-body" tabindex="0">
                      ${allAlertItemsHtml}
                  </div>
              </div>
          </dialog>
      `;

      return modalHtml;
    }

    return `
    <div class="weather-widget-sidebar">
      <div class="weather-header-section">
          <h3 class="weather-location">${gwproEscapeHtml(formatted)}</h3>
          <p class="weather-date">${gwproEscapeHtml(gwproLocalizeClock(lastUpdatedStandard))}</p>
          ${alertModalHtmlSidebar()}
      </div>
      <div class="weather-body">
          <div class="weather-current unit-toggle-wrapper">
            <div id="gwpro-weather-icon-div" class="gwpro-weather-icon-div" aria-hidden="true"></div>
            <span class="weather-temperature" id="current-tempc-sidebar">${Math.round(sidebarGlobalsInstance.minutelyDataMetric?.data?.[0]?.temp)}&deg;<span class="sr-only">C</span></span>
            <span class="weather-temperature" id="current-tempf-sidebar">${Math.round(sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.temp)}&deg;<span class="sr-only">F</span></span>
            <span class="gwpro-unit-group" role="group" aria-label="${gwproTe('unitGroup', 'Temperature unit')}"><button type="button" class="weather-temperature" id="click-fahrenheit-sidebar" data-role="unit-toggle" aria-label="${gwproTe('fahrenheit', 'Fahrenheit')}" aria-pressed="true">F</button> <button type="button" class="weather-temperature" id="click-celsius-sidebar" data-role="unit-toggle" aria-label="${gwproTe('celsius', 'Celsius')}" aria-pressed="false">C</button></span>
             
          </div>
          
          <p class="gwpro-weather-condition" id="gwpro-weather-condition">${gwproEscapeHtml(currentCondition)}</p>
      </div>
      <div class="weather-footer">
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('gusts', 'Gusts')}</span>
              <span class="detail-value" id="gwpro-current-gust-kph">${gwproReadingSidebar(currentGustMetric, 0, 'km/h')}</span><span class="detail-value" id="gwpro-current-gust-mph">${gwproReadingSidebar(currentGustImperial, 0, 'mph')}</span>
          </div>
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('cloudCover', 'Cloud Cover')}</span>
              <span class="detail-value" id="gwpro-cloud-cover">${gwproReadingSidebar(sidebarGlobalsInstance?.minutelyDataImperial?.data?.[0]?.clouds, 0, '%')}</span>
          </div>
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('visibility', 'Visibility')}</span>
              <span class="detail-value" id="gwpro-current-vis-miles">${gwproReadingSidebar(sidebarGlobalsInstance?.minutelyDataImperial?.data?.[0]?.vis, 1, 'mi')}</span><span class="detail-value" id="gwpro-current-vis-km">${gwproReadingSidebar(sidebarGlobalsInstance?.minutelyDataMetric?.data?.[0]?.vis, 1, 'km')}</span>
          </div>
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('precipitation', 'Precipitation')}</span>
              <span class="detail-value" id="gwpro-current-precip-inches">${gwproReadingSidebar(sidebarGlobalsInstance?.minutelyDataImperial?.data?.[0]?.precip, 2, 'in')}</span><span class="detail-value" id="gwpro-current-precip-mm">${gwproReadingSidebar(sidebarGlobalsInstance?.minutelyDataMetric?.data?.[0]?.precip, 1, 'mm')}</span>
          </div>
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('sunrise', 'Sunrise')}</span>
              <span class="detail-value" id="sunrise-military-standard-sidebar"></span>
          </div>
          <div class="weather-detail">
              <span class="detail-label">${gwproTe('sunset', 'Sunset')}</span>
              <span class="detail-value" id="sunset-military-standard-sidebar"></span>
          </div>
      </div>

    <!-- end weather-widget-sidebar -->  
    </div>
    
      
      `;
  
  // end generateWeatherHTML() for "sidebar"    
  }

  if(weatherWidgetContainerSidebar) weatherWidgetContainerSidebar.innerHTML = generateWeatherHTML();

  // Shrink-wrap the location heading's box to its widest wrapped line.
  gwproFitLocationWidth(".weather-widget-sidebar .weather-location")

  sidebarGlobalsInstance.currentCode = sidebarGlobalsInstance.minutelyDataImperial?.data?.[0]?.weather?.code
  let conditionIcon = setConditionIconSidebar(sidebarGlobalsInstance?.currentCode)

  const conditionIconIdSelector = document.querySelector('#gwpro-weather-icon-div')
  if(conditionIconIdSelector){
    conditionIconIdSelector.style.backgroundImage = `url(${conditionIcon})`
    // Box size, background-size and position now live in the sidebar stylesheets
    // so the container queries can shrink the icon in narrow sidebars.
  }

  // The light/dark stylesheet and the alert stylesheet are enqueued by PHP
  // (gwpro_enqueue_theme_styles()), so they are in place before first paint.

  // set defaults 
  const currentLastUpdated = document.querySelector('#current-lastupdated')
  const sunriseMilitaryStandard = document.querySelector('#sunrise-military-standard-sidebar')
  const sunsetMilitaryStandard = document.querySelector('#sunset-military-standard-sidebar')
  const clickFahrenheitSidebar = document.querySelector('#click-fahrenheit-sidebar')
  const clickCelsiusSidebar = document.querySelector('#click-celsius-sidebar')
  const currentTempC = document.querySelector('#current-tempc-sidebar')
  const currentTempF = document.querySelector('#current-tempf-sidebar')
  const currentVisKm = document.querySelector('#gwpro-current-vis-km')
  const currentVisMiles = document.querySelector('#gwpro-current-vis-miles')
  const currentPrecipMm = document.querySelector('#gwpro-current-precip-mm')
  const currentPrecipIn = document.querySelector('#gwpro-current-precip-inches')
  const headerGustKph = document.querySelector('#gwpro-header-gust-kph')
  const currentGustKph = document.querySelector('#gwpro-current-gust-kph')
  const currentGustMph = document.querySelector('#gwpro-current-gust-mph')
  const maxtempF = document.querySelector('#gwpro-maxtemp-f')
  const maxtempC = document.querySelector('#gwpro-maxtemp-c')
  const mintempF = document.querySelector('#gwpro-mintemp-f')
  const mintempC = document.querySelector('#gwpro-mintemp-c')
  const totalPrecipin = document.querySelector('#gwpro-totalprecip-in')
  const totalPrecipmm = document.querySelector('#gwpro-totalprecip-mm')
  const avgvisMiles = document.querySelector('#gwpro-avgvis-miles')
  const avgviskm = document.querySelector('#gwpro-avgvis-km')
  const tabcontent_tempcs = Array.from(document.querySelectorAll('.tabcontent-tempc'))
  const tabcontentTempFs = Array.from(document.querySelectorAll('.tabcontent-tempf'))
  const tabcontentPrecipInches = Array.from(document.querySelectorAll('.tabcontent-precipinches'))
  const tabcontentPrecipmm = Array.from(document.querySelectorAll('.tabcontent-precipmm'))
  // Hourly tab shows gusts, 7-day tab shows max sustained wind.
  const tabcontentWindkph = Array.from(document.querySelectorAll('.tabcontent-gustkph, .tabcontent-maxwindkph'))
  const tabcontentAvgVisMiles = Array.from(document.querySelectorAll('.tabcontent-avgvismiles'))
  const tabcontentAvgViskm = Array.from(document.querySelectorAll('.tabcontent-avgviskm'))

  tabcontent_tempcs.forEach(tempc=>tempc.style.display='none')
  tabcontentPrecipmm.forEach(precip=>precip.style.display='none')
  tabcontentWindkph.forEach(wind=>wind.style.display='none')
  tabcontentAvgViskm.forEach(avgvis=>avgvis.style.display='none')
  //days_today.forEach(today=>today.textContent=)

  // standard vs metric 
  if(currentVisKm) currentVisKm.style.display='none'
  if(currentPrecipMm) currentPrecipMm.style.display='none'
  if(currentGustKph) currentGustKph.style.display='none'
  if(headerGustKph) headerGustKph.style.display="none"
  if(maxtempC) maxtempC.style.display="none"
  if(mintempC) mintempC.style.display="none"
  if(totalPrecipmm) totalPrecipmm.style.display="none"
  if(avgviskm) avgviskm.style.display="none"

  if(currentTempC) currentTempC.style.display="none"

  // Active/inactive unit colours now come from the theme stylesheets via
  // [aria-pressed]. The old inline #787878 failed WCAG AA contrast on both
  // themes, and colour was the only cue for which unit was active.
  if (clickFahrenheitSidebar) clickFahrenheitSidebar.setAttribute('aria-pressed', 'true');
  if (clickCelsiusSidebar) clickCelsiusSidebar.setAttribute('aria-pressed', 'false');
  sidebarGlobalsInstance.fisactive = true;
  sidebarGlobalsInstance.cisactive = false;

  // convert hour and minutes to military time e.g., 19:17 then convert it to AM PM time so that the 
  // militaryToStandardSidebar(time) function will be able to convert it to 7:17 PM properly
  // set sunrise and sunset to military time
  let todaysSunriseMilitary = standardToMilitarySidebar(gwproConvertUnixTimestampToAmpm(sidebarGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunrise_ts))
  let todaysSunsetMilitary = standardToMilitarySidebar(gwproConvertUnixTimestampToAmpm(sidebarGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunset_ts))

  let todaysSunriseStandard = militaryToStandardSidebar(todaysSunriseMilitary)
  let todaysSunsetStandard = militaryToStandardSidebar(todaysSunsetMilitary)

  if(sunriseMilitaryStandard) sunriseMilitaryStandard.textContent=gwproLocalizeClock(todaysSunriseStandard)
  if(sunsetMilitaryStandard) sunsetMilitaryStandard.textContent=gwproLocalizeClock(todaysSunsetStandard)

  function attachEventListenersSidebar(){
    // Opens only this widget's dialog (the old handler opened every
    // `.alert-modal` on the page).
    gwproInitAlertDialog(
      document.querySelector('#alert-icon-id-sidebar'),
      document.querySelector('#gwpro-alert-dialog-sidebar')
    );

    const container = document.querySelector('#weather-widget-container-sidebar');
    if (container) {
      container.addEventListener('click', (e) => {
        const el = e.target.closest('[data-role="unit-toggle"]');
        if (!el) return;
        e.preventDefault();
        clickfc(el.id);
      });
    }

  }

  attachEventListenersSidebar();

  function clickfc(target_id) {
    let lastUpdatedIdSelector = document.querySelector('#gwpro-last-updated')
    const parentElement = clickCelsiusSidebar.parentNode;
  
    if (target_id === "click-celsius-sidebar") {
      if (!sidebarGlobalsInstance?.cisactive) {
        // Switch to Celsius
        currentTempF.style.display = "none";
        currentTempC.style.display = "inline-block";

        currentGustMph.style.display = "none"
        currentGustKph.style.display = "inline-block"
        currentVisMiles.style.display = "none"
        currentVisKm.style.display = "inline-block"
        currentPrecipIn.style.display = "none"
        currentPrecipMm.style.display = "inline-block"

        clickCelsiusSidebar.setAttribute('aria-pressed', 'true');
        clickFahrenheitSidebar.setAttribute('aria-pressed', 'false');
        // Move the Fahrenheit button after the Celsius button
        parentElement.insertBefore(clickFahrenheitSidebar, clickCelsiusSidebar?.nextSibling);
    
        // Set active states
        sidebarGlobalsInstance.cisactive = true;
        sidebarGlobalsInstance.fisactive = false;
      }
    } else if (target_id === "click-fahrenheit-sidebar") {
      if (!sidebarGlobalsInstance?.fisactive) {  
        // Switch to Fahrenheit
        currentTempC.style.display = "none";
        currentTempF.style.display = "inline-block";

        currentGustMph.style.display = "inline-block"
        currentGustKph.style.display = "none"
        currentVisKm.style.display = "none"
        currentVisMiles.style.display = "inline-block"
        currentPrecipMm.style.display = "none"
        currentPrecipIn.style.display = "inline-block"

        clickFahrenheitSidebar.setAttribute('aria-pressed', 'true');
        clickCelsiusSidebar.setAttribute('aria-pressed', 'false');
  
        // Move the Celsius button after the Fahrenheit button
        parentElement.insertBefore(clickCelsiusSidebar, clickFahrenheitSidebar?.nextSibling);
  
        // Set active states
        sidebarGlobalsInstance.fisactive = true;
        sidebarGlobalsInstance.cisactive = false;
      }
    }
  }

  function formatMilitaryTime(){
    const regexLastUpdated=/\d{2}:\d{2}/

    let lastUpdatedLocal=""

    try{
      let strStandard = sidebarGlobalsInstance?.minutelyDataImperial?.minutely?.[0].timestamp_local

      lastUpdatedLocal=strStandard.match(regexLastUpdated)[0].replace(":",'')
      return lastUpdatedLocal
    }

    catch (error) {
        console.error(error.message);

    }
  }

// end parseHtmlCodeSidebar()
}

async function fetchForecastSidebar() {
  try{
    // No location has been configured yet. This is a setup state, not a
    // failure, so it gets its own neutral message rather than an error.
    if(typeof gwproSidebar !== 'undefined' && gwproSidebar.unconfigured) {
      const container = document.querySelector('#weather-widget-container-sidebar');
      if(container) container.innerHTML = `<div class="weather-widget-sidebar"><p class="gwpro-setup-message">${gwproTe('setLocation', 'Set a location to see weather.')}</p></div>`;
      return;
    }

    if(typeof gwproSidebar === 'undefined' || gwproSidebar.error) {
      console.error(typeof gwproSidebar === 'undefined'
        ? 'Global Weather Pro: the gwproSidebar data object was never defined. A script optimization or caching plugin may be delaying or reordering inline scripts.'
        : 'Global Weather Pro: the server reported a weather data error. Enable WP_DEBUG_LOG and check wp-content/debug.log for the reason.');
      // Was '#weather-widget-container-footer', which does not exist in
      // the sidebar container markup, so this message never rendered.
      const container = document.querySelector('#weather-widget-container-sidebar');
      if(container) container.innerHTML = `<div class="weather-widget-sidebar"><p class="gwpro-setup-message">${gwproTe('loadError', 'Could not load weather data.')}</p></div>`;
      return;
    }

    // The backend now returns WeatherAPI responses. Normalize them into the
    // Weatherbit-shaped objects the rest of the widget expects (see
    // weatherApiAdapter.js). Current conditions come from the `current` block
    // of the hourly forecast response since WeatherAPI has no minutely feed.
    const gwproHourlyResp = (gwproSidebar.weather.hourlyWeatherData || gwproSidebar.weather.hourlyWeatherDataImperial);
    const gwproDailyResp = (gwproSidebar.weather.dailyWeatherData || gwproSidebar.weather.dailyWeatherDataImperial);

    sidebarGlobalsInstance.alertsWeatherData = gwproBuildAlerts(gwproSidebar.weather.alertsWeatherData);
    sidebarGlobalsInstance.geocodeData = gwproSidebar.weather.geocodeData;
    sidebarGlobalsInstance.dailyDataImperial = gwproBuildDaily(gwproDailyResp, "I");
    sidebarGlobalsInstance.dailyDataMetric = gwproBuildDaily(gwproDailyResp, "M");
    sidebarGlobalsInstance.hourlyDataImperial = gwproBuildHourly(gwproHourlyResp, "I");
    sidebarGlobalsInstance.hourlyDataMetric = gwproBuildHourly(gwproHourlyResp, "M");
    sidebarGlobalsInstance.minutelyDataImperial = gwproBuildCurrent(gwproHourlyResp, "I");
    sidebarGlobalsInstance.minutelyDataMetric = gwproBuildCurrent(gwproHourlyResp, "M");
    
    parseHtmlCodeSidebar();
    formatSunriseSunsetSidebar();
  }
  catch(error){
    console.error(`Failed to process weather data: ${error}`);
  }
}

function gwproConvertUnixTimestampToAmpm(unixTimestamp) {
  // JavaScript's Date object expects milliseconds, so multiply by 1000
  const date = new Date(unixTimestamp * 1000);

  // Use toLocaleTimeString to get the time in the local timezone,
  // with options for 12-hour format (AM/PM), 2-digit hours/minutes/seconds.
  const options = {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hour12: true // This ensures AM/PM format
  };

  // The 'en-US' locale is commonly used for standard AM/PM display.
  // You can change 'en-US' to another locale if you need different formatting rules
  // (e.g., 'en-GB' for 24-hour format by default, or other languages).
  return date.toLocaleTimeString('en-US', options);
}

function formatSunriseSunsetSidebar(){
  const regexSunriseSunset=/\d{2}:\d{2}/
  const regexTime=/\d+:\d{2}/

  try{
    let strSunrise = sidebarGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunrise_ts
    let strSunset = sidebarGlobalsInstance?.dailyDataImperial?.data?.[0]?.sunset_ts
    let strTime = sidebarGlobalsInstance?.localTimeMilitary

    strSunrise = gwproConvertUnixTimestampToAmpm(strSunrise)
    strSunset = gwproConvertUnixTimestampToAmpm(strSunset)

    sidebarGlobalsInstance.sunrise=strSunrise?.match(regexSunriseSunset)?.[0].replace(":",'')
    sidebarGlobalsInstance.sunset=strSunset?.match(regexSunriseSunset)?.[0].replace(":",'')
    sidebarGlobalsInstance.localTime=strTime?.match(regexTime)?.[0].replace(":",'')
    sidebarGlobalsInstance.localTime=parseInt(sidebarGlobalsInstance?.localTime)

    sidebarGlobalsInstance.sunrise=parseInt(sidebarGlobalsInstance?.sunrise)
    sidebarGlobalsInstance.sunset=parseInt(sidebarGlobalsInstance?.sunset)+1200
  }

  catch (error) {
      console.error(error.message);

  }
 
}
  
document.addEventListener('DOMContentLoaded', function() {
  sidebarGlobalsInstance = new SidebarGlobals()

  gwproChooseLocation(sidebarGlobalsInstance?.defaultLocation)
  gwproChooseThemeModeSidebar(sidebarGlobalsInstance?.themeMode)
  fetchForecastSidebar()
})
