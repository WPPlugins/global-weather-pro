function gwproForecastSevenDay(currentDates) {
    const tabConfigs = [
      {
        id: 'gwproTab1',
        isActive: true,
        content: (imperial, metric) => `
          <span class="tabcontent-tempf">${Math.round(imperial?.low_temp)}&deg;/${Math.round(imperial?.high_temp)}&deg;F</span>
          <span class="tabcontent-tempc">${Math.round(metric?.low_temp)}&deg;/${Math.round(metric?.high_temp)}&deg;C</span>
        `
      },
      {
        id: 'gwproTab2',
        content: (imperial) => `<span class="tabcontent-rainchance">${imperial?.pop}%</span>`
      },
      {
        id: 'gwproTab3',
        content: (imperial, metric) => `
          <span class="tabcontent-precipinches">${imperial?.precip.toFixed(2)} in</span>
          <span class="tabcontent-precipmm">${metric?.precip.toFixed(2)} mm</span>
        `
      },
      {
        id: 'gwproTab4',
        content: (imperial, metric) => `
          <span class="tabcontent-maxwindmph">${Math.round(imperial?.maxwind_spd)} mph</span>
          <span class="tabcontent-maxwindkph">${Math.round(metric?.maxwind_spd)} km/h</span>
        `
      },
      {
        id: 'gwproTab5',
        content: (imperial) => `<span class="tabcontent-avghumidity">${imperial?.rh}%</span>`
      },
      {
        id: 'gwproTab6',
        content: (imperial, metric) => `
          <span class="tabcontent-avgvismiles">${imperial?.vis} mi</span>
          <span class="tabcontent-avgviskm">${metric?.vis} km</span>
        `
      },
      {
        id: 'gwproTab7',
        content: (imperial) => `<span class="tabcontent-uvindex">${imperial?.uv}</span>`
      },
      {
        id: 'gwproTab8',
        content: (imperial) => gwproAqiBadgeHtml(imperial?.aqi)
      }
    ];

    // Initialize an object to hold the HTML content for each tab
    const tabContents = {};
    tabConfigs.forEach(tab => {
      tabContents[tab.id] = '';
    });

    // Build up to 7 days, but only as many as the data contains. A free
    // WeatherAPI key returns 3 days, and columns for missing days would
    // otherwise render as "undefined" with no icon.
    const dayCount = Math.min(7, headerGlobalsInstance.dailyDataImperial?.data?.length || 0);
    for (let i = 0; i < dayCount; i++) {
      const dayDataImperial = headerGlobalsInstance.dailyDataImperial?.data?.[i];
      const dayDataMetric = headerGlobalsInstance.dailyDataMetric?.data?.[i];
      const dailyConditionIcon = dayDataImperial?.weather?.icon;
      const dayName = currentDates[`day${i + 1}`];

      // See hourlyForecast.js: "" means "no usable icon URL", so omit the
      // attribute instead of rendering src="".
      const dailyIconSrc = dailyConditionIcon
        ? ` src="${gwproEscapeHtml(dailyConditionIcon)}"`
        : '';

      const dayHTMLHeader = `
  
        <div>
          <div class="white-text"><span class="curdates-day${i + 1}">${gwproEscapeHtml(dayName)}</span></div>
          <div><img class="resize-icons" alt="${gwproEscapeHtml(dayDataImperial?.weather?.description || "")}" width="64" height="64" loading="lazy"${dailyIconSrc}></div>
          <div class="white-text">
      `;
      const dayHTMLFooter = `</div></div>`;

      // Append the HTML for the current day to each tab's content
      tabConfigs.forEach(tab => {
        tabContents[tab.id] += `
          ${dayHTMLHeader}
          ${tab.content(dayDataImperial, dayDataMetric)}
          ${dayHTMLFooter}
        `;
      });
    }

    // Assemble the final HTML from the generated tab contents
    let daysHTML = '<div class="flex-row"><div>';
    tabConfigs.forEach(tab => {
      const activeClass = tab.isActive ? 'active' : '';
      daysHTML += `
        <div id="${tab.id}" class="tabcontent ${activeClass}">
          <div class="flex-tabcontent">
            ${tabContents[tab.id]}
          </div>
        </div>
      `;
    });

   // ADD THIS LINE
   daysHTML += '</div></div>'; 

   return daysHTML;

// end gwproForecastSevenDay()
}
