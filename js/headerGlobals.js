class HeaderGlobals{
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
    this.currentCode = 200

    // Wind speed in km/h=Wind speed in m/s×3.6
    this.METERS_PER_SECOND = 3.6
    this.KPH_CONSTANT = 1.60934
    
    this.cisactive = false
    this.fisactive = false 
    
    this.alertsWeatherData
    this.geocodeData
    this.outlookData
    this.dailyDataMetric
    this.dailyDataImperial
    this.hourlyDataMetric
    this.hourlyDataImperial
    this.minutelyDataMetric
    this.minutelyDataImperial

    this.currentConditionIcon
    this.themeMode = 'glossy-black';
    this.themeSelected = 'glossy-black-demo'

    this.standardTimes = []
    
  }
}
