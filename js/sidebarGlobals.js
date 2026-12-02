class SidebarGlobals{
  constructor(){
    this.defaultLocation = "Truth or Consequences, New Mexico, United States of America";
    this.preferredLocation
    this.conditionText
    this.currentDatesDay1
    this.lastUpdated
    this.localTime
    this.localTimeMilitary
    this.localTimeStandard
    this.sunrise
    this.sunset
    this.kphconstant = 1.60934

    // Wind speed in km/h=Wind speed in m/s×3.6
    this.METERS_PER_SECOND = 3.6
    
    this.cisactive = false
    this.fisactive = false 
    
    this.alertsWeatherData;
    this.geocodeData
    this.dailyDataMetric
    this.dailyDataImperial
    
    this.minutelyDataMetric
    this.minutelyDataImperial

    this.currentConditionIcon
    this.themeMode = 'sidebar-dark-mode';
    this.themeSelected = 'dark-mode-demo-sidebar';
    
  }
}
