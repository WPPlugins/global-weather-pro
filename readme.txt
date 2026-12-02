=== Global Weather Pro: Weather Widget for WP ===
Contributors: alfloyd
Donate link: https://globalweatherpro.com/
Tags: weather-widget, weather, ai, forecast, weather-forecast
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.16.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Free WordPress weather widget plugin: forecasts, severe weather alerts and AI animations in a header widget, sidebar widget or Gutenberg block.

== Description ==

Global Weather Pro is a free WordPress weather widget plugin that displays accurate weather forecasts and critical severe weather alerts for any location in the world. It gives you three ways to put weather on your WordPress site: a comprehensive header widget, a compact sidebar widget, and a native Weather Widget block for the block editor and Full Site Editing themes. Effortlessly display current weather conditions, detailed 7-day forecasts, air quality, and severe weather alerts to keep your visitors informed and engaged.

The plugin also ships stunning AI-generated animations for all 60+ WeatherAPI weather conditions, each one playing as a smooth looping video in the header widget. Make the widgets your own with 18 professional typefaces and an adjustable text size for each widget, and self-host every one of them with a single click for a fully Google-free, privacy-friendly setup.

All weather data and alerts are sourced from WeatherAPI, a well-known and trusted weather provider, ensuring reliable and professional-grade forecasts you can count on. Global Weather Pro handles all API communications through our dedicated service, meaning you get reliable data from top providers like WeatherAPI without needing to sign up for, manage, or pay for your own weather API key.

Check out the live demos to see both widgets in action: [Sidebar Demo](https://globalweatherpro.com/sidebar-demo/)
[Header Demo](https://globalweatherpro.com/header-demo/)

**Features:**

- **Critical Weather Alerts:** Keep your audience safe and informed with timely notifications for severe weather events, sourced directly from WeatherAPI. Alerts are prominently displayed within the widget to ensure maximum visibility.
- **No API Keys Needed:** Instantly set up and deliver weather forecasts without any third-party signups or costs. Global Weather Pro handles all API communications through our dedicated service.
- **Block Editor & Full Site Editing Ready:** A native "Weather Widget" block works in the block editor, in Full Site Editing templates, and anywhere else blocks are allowed. The block is server-rendered and shares the exact same output pipeline as the classic widgets and shortcodes, so the weather block, the widget, and the shortcode all produce identical results.
- **Per-Block Location & Theme Overrides:** Each Weather Widget block can override the site-wide location and color theme, so you can show local weather for a different city on a different page or template without touching the global settings. Blocks with no override simply inherit your saved settings.
- **Responsive on Every Screen:** Both widgets adapt to the space they are given. On phones the header widget reflows into a single-column card that opens collapsed, so the current conditions are visible immediately and the full parameter readout and forecast strips are one tap away.
- **Dual Widget Design:** Comes with two specialized widgets, one designed for prominent header placement and another optimized for sidebars, ensuring a perfect fit for your theme's layout.
- **Professional Dark & Light Themes:** Choose between a rich, innovative Dark Mode featuring a slate-based palette with frosted glass effects and cyan accents, or a clean, polished Light Mode, both designed for a modern weather app aesthetic.
- **AI-Generated Animations:** Every one of the 60+ weather conditions has its own AI-generated animation in the header of the weather widget, creating a beautiful user experience. Every animation plays as a small, muted, looping video that loads only when the widget is in view, with a pause button for visitors who prefer stillness.
- **SEO-Friendly, Crawlable Forecast Text:** Each widget is delivered with a plain-text summary of the forecast already in the page's HTML: the place name, current temperature and conditions, the outlook for the next few days, and when the reading was taken. Search engine crawlers, link previews, and visitors with JavaScript turned off can all read the local weather without running any scripts. The full interactive widget replaces the summary as soon as the page loads.
- **No Layout Shift (Core Web Vitals):** The summary reserves the space the finished widget will take up, on desktops, tablets and phones, so the page does not jump when the weather appears. Cumulative Layout Shift (CLS) is one of Google's Core Web Vitals, and a weather widget that pushes your content down as it loads counts against it.
- **No Weather API Calls From Visitors' Browsers:** Forecasts are fetched and cached on your server in the background and arrive with the page itself. Visitors' browsers never contact a weather service: the forecast arrives with the page and the condition icons ship with the plugin, so nothing slows the page down while it loads and no visitor data is sent to a weather provider. (The widget font loads from Google Fonts until you self-host it with one click in Settings; see Privacy-First Font Self-Hosting below.)
- **Accessibility Compliant (WCAG):** Built with comprehensive ARIA attributes, semantic HTML, keyboard navigation support, and reduced motion preferences for an inclusive experience for all users.
- **Detailed Hourly & Daily Forecasts:** Provide a true, 24-hour, hour-by-hour forecast and a 7-day forecast. Display key metrics like temperature, chance of rain, humidity, UV index, air quality, and more.
- **Shortcode Support:** Includes separate, reliable shortcodes for both the header and sidebar widgets ([gwpro_header_weather] and [gwpro_sidebar_weather]) for easy embedding anywhere on your site.
- **Flexible Placement (Blocks, Widgets & Shortcodes):** Seamlessly add weather to your header, footer, or sidebar using the block editor, the classic Widgets screen, or a shortcode in any post or page.
- **Font Customization:** Personalize the widget's appearance by choosing from 18 professional Google Fonts organized into Sans-Serif, Serif, Monospace, and Display categories, including Roboto, Open Sans, Inter, Montserrat, EB Garamond, Merriweather, Playfair Display, Roboto Mono, Poppins, and more. The widget layout stays pixel-consistent no matter which font you choose.
- **Adjustable Font Size:** Set the text size of the header and sidebar widgets separately, from 12px to 24px. Every piece of text in the widget, including its severe weather alert window, scales together and keeps its proportions, so you can make the weather easier to read or fit it into a tighter space.
- **Privacy-First Font Self-Hosting:** Prefer not to link your site to Google's Font API? One click on the settings page downloads all 18 font families directly to your own server (each with its license file included), so visitor browsers never contact Google Fonts. Any font not yet downloaded automatically falls back to Google's CDN, so nothing ever breaks.

Whether you run a WordPress blog, a business website, or a community portal, Global Weather Pro makes it easy to share up-to-date local weather with your audience.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/global-weather-pro`, or install the plugin through the WordPress plugin screen.
2. Activate the plugin through the 'Plugins' menu.
3. Go to Settings > Global Weather Pro and save the location you want the weather widget to display.
4. Add the weather widget to your site using whichever method suits your theme:
   * **Block editor or Full Site Editing theme:** Edit any post, page, or template, click the block inserter, search for "Weather Widget," and place the block. In the block sidebar you can choose the header or sidebar layout and, optionally, override the location and color theme for that block only.
   * **Classic theme:** Navigate to "Appearance" > "Widgets" and add either the "Global Weather Pro Header" or "Global Weather Pro Sidebar" widget to your desired widget area.
   * **Shortcode:** Use [gwpro_header_weather] to display the header widget, or [gwpro_sidebar_weather] to display the sidebar widget, anywhere shortcodes are accepted.

== Frequently Asked Questions ==

= Can I change the font and text size of the weather widget? =

Yes. In Settings > Global Weather Pro, the Typography card lets you choose from 18 professional fonts in Sans-Serif, Serif, Monospace and Display styles, and set the text size of the header and sidebar widgets separately, from 12px to 24px (16px is the default). All of a widget's text, including its severe weather alert window, scales together and keeps its proportions, while the weather animations and icons keep their size. The selected font is applied to every part of both widgets, so your WordPress theme's own fonts never override it.

= Can I load the fonts without contacting Google? =

Yes. Click "Download & Self-Host All Fonts" in the Typography card and all 18 font families are saved to your own server, each with its license file. After that, visitors' browsers never contact Google Fonts, which helps with privacy rules such as the GDPR. Any font not yet downloaded loads from Google Fonts in the meantime, so the widget always displays correctly.

= How do I add a weather widget to my WordPress site? =
There are three ways, and all of them produce the same widget.

Block editor or Full Site Editing theme: open any post, page, or site template, click the block inserter, and search for "Weather Widget." Choose the header or sidebar layout in the block settings sidebar.

Classic theme: navigate to "Appearance" > "Widgets" in your WordPress admin panel and add either the "Global Weather Pro Header" or "Global Weather Pro Sidebar" widget to your desired location, such as your header, footer, or sidebar.

Shortcode: embed the widgets directly into your posts and pages using [gwpro_header_weather] for the header widget or [gwpro_sidebar_weather] for the sidebar widget. Note that the original shortcode, [gwpro_global_weather_pro], now functions as an alias for the sidebar widget shortcode for backward compatibility, so any existing instances of the old shortcode continue to work without issue.

= Does this weather widget work with Gutenberg and block themes? =
Yes. Global Weather Pro registers a native "Weather Widget" block that works in the block editor, inside Full Site Editing templates and template parts, and anywhere else blocks are allowed. The block is server-rendered and reuses the same output pipeline as the classic widgets and the shortcodes, so there is one source of truth for the markup, the scripts, and the weather data.

This matters on a block theme, because block themes have no "Appearance" > "Widgets" screen at all. On those themes, use the block (or a shortcode block) rather than the classic Widgets screen.

= Can I show weather for more than one location on the same site? =
Yes, using the block. Each Weather Widget block can set its own location, which overrides the location saved in the plugin settings for that block only. A block with no location set simply inherits your global setting. The same applies to the dark and light color themes, so a block placed in a dark page template can differ from the site-wide default.

The classic widgets and the shortcodes always use the location saved under Settings > Global Weather Pro.

= Do I need a weather API key? =
No. Global Weather Pro routes all API communication through our own dedicated service, so you never have to sign up for, manage, renew, or pay for a weather API key of your own. Install the plugin, save a location, and the forecasts and severe weather alerts start working immediately.

If you would rather use your own key, you can. Enter a key from WeatherAPI.com under Settings > Global Weather Pro, or define `GWPRO_WEATHERAPI_KEY` in wp-config.php, and your site will request forecasts and alerts from WeatherAPI directly. The key stays on your server and is never sent to visitors' browsers. Free WeatherAPI plans include a 3-day forecast, so the 7-day strip shows 3 days on a free key.

= Does Global Weather Pro use AI to generate the forecasts? =
No, and the distinction matters. Global Weather Pro uses artificial intelligence for its visual layer only. Every one of the 60+ weather conditions reported by WeatherAPI (condition codes 1000-1282) has its own AI-generated animation, displayed in the header of the weather widget so the animation always matches the reported condition, including day and night variants. Every condition's animation plays as a looping video.

= Does Global Weather Pro use AI to generate the forecasts? =
No, and the distinction matters. Global Weather Pro uses artificial intelligence for its visual layer only. Every one of the 60+ weather conditions reported by WeatherAPI (condition codes 1000-1282) has its own AI-generated animation, displayed in the header of the weather widget so the animation always matches the reported condition, including day and night variants. A growing number of conditions have been upgraded to looping video; the rest use animated images until their videos are ready.

The forecasts, air quality readings, and severe weather alerts themselves are not AI-generated or AI-predicted. They come directly from WeatherAPI, a professional meteorological data provider. Your visitors see AI-created artwork paired with real, trusted weather data.

= Do the AI weather animations slow down my site? =
No. All AI-generated animation files are bundled with the plugin and served from your own site, so displaying them requires no third-party image service, no AI API key, and no per-request AI costs. Nothing is generated on the fly at page load. The artificial intelligence work was done in advance, so the animations add no latency. Each animation is a small, muted video that is downloaded only when the widget is close to being scrolled into view and pauses while out of view. Visitors who have asked their device for reduced motion, or turned on a data saver, see a still image instead unless they press play.

= How does the widget display severe weather alerts? =
Severe weather alerts are sourced from WeatherAPI and displayed prominently inside the widget so visitors see them immediately. Alerts appear alongside current conditions in the header widget, the sidebar widget, and the block, and no configuration is required. Alerts for the widget's location surface automatically whenever the provider issues them.

= Is Global Weather Pro good for SEO? =
Global Weather Pro is built not to hurt your SEO, and to give search engines real content to read. Each widget's forecast is included in the page's HTML as plain text (location, current conditions, and a short outlook), so crawlers can read it without running JavaScript. The space for the widget is reserved while the page loads, so it does not cause layout shift, which is one of Google's Core Web Vitals. The forecast data is cached on your server and sent with the page, so the widget makes no weather API requests from your visitors' browsers.

= Does this weather widget work with my WordPress theme? =
Global Weather Pro is designed to work with most WordPress themes, classic and block-based alike. If you experience any issues, please create a topic on our official WordPress support forum so our team and the community can assist you: [Official Plugin Support Page](https://wordpress.org/support/plugin/global-weather-pro/)

== Screenshots ==

1. The WordPress weather widget in the site header, desktop view, dark mode theme.
2. The compact sidebar weather widget on mobile, dark mode theme.
3. The weather widget embedded in a page via shortcode, mobile view, light mode theme.
4. The admin settings page for entering a custom weather location.
5. Shortcode section of the settings page with one-click copy buttons.

== Upgrade Notice ==

= 2.16.0 =
Fixes the hourly Gusts tab showing "Gusts Now" instead of "Gusts". Recommended for everyone using the header widget.

= 2.15.1 =
Wind speeds in km/h now come straight from the forecast. If your custom CSS targets the header widget's gust ids or the hourly Gusts tab classes, see the changelog for the new names.

= 2.15.0 =
Fixes the header widget being cut off in normal page columns, stops widget styles from affecting your theme, makes pages with a widget much lighter, and shows notices on fewer screens. Recommended for everyone.

= 2.7.15 =
Fix release. The Global Weather Pro Header and Sidebar blocks now appear in the block inserter and load their weather data correctly in block theme templates. Recommended for anyone using the block editor or a block theme.

= 2.7.13 =
Documentation release. The Weather Widget block for the block editor and Full Site Editing themes, which has shipped since 2.7.0, is now documented in the installation instructions and FAQ. No code changes; upgrading is optional.

== Changelog ==

For the complete version history (all releases), see the readme.txt revision log: [https://plugins.trac.wordpress.org/log/global-weather-pro/trunk/readme.txt](https://plugins.trac.wordpress.org/log/global-weather-pro/trunk/readme.txt)

= 2.16.0 - 2026-12-02 =
* **Fix: The Hourly Gusts Tab Said "Gusts Now".** The hourly Gusts tab used the same label as the header widget's current gust reading, so it showed "Gusts Now" instead of "Gusts". It now reads "Gusts" again. The current gust label in the header and sidebar widgets is unchanged.
* **Translations:** The hourly Gusts tab now has its own translatable string, "Gusts" (context: hourly forecast tab label). Translations of the current gust label no longer change the tab.

= 2.15.1 - 2026-11-24 =
* **Fix: Wind Speeds in km/h Now Come Straight From the Forecast.** The current gusts, the hourly Gusts tab and the 7-day Wind tab worked out their km/h values by converting the mph reading. They now show the km/h values WeatherAPI provides, the same way temperature, precipitation and visibility already did. Most readings look the same; a few may differ by 1 km/h because of rounding.
* **Fix: The 7-Day Wind Tab Now Says "km/h".** It was the only place in the widgets that showed "kph".
* **Change: The Header Widget's Current Gust Label Now Reads "Gust Now".** It matches the "UV Now" label beside it and makes clear the reading is the current gust, not the forecast shown in the hourly Gusts tab. The hourly Gusts tab and the sidebar widget's Gusts label are unchanged. "Gust Now" is a new translatable string.
* **Developer: Wind and Gust Names Now Match What They Show.** Several element names said "max wind" or "wind speed" while showing gusts. If your theme or custom CSS targets any of these, update the selectors:
  * Header widget current gusts: `#gwpro-maxwind-mph` and `#gwpro-maxwind-kph` are now `#gwpro-header-gust-mph` and `#gwpro-header-gust-kph`.
  * Header widget gusts label: `#gwpro-label-wind-speed` is now `#gwpro-label-gusts`.
  * Hourly Gusts tab values: `.tabcontent-maxwindmph` and `.tabcontent-maxwindkph` are now `.tabcontent-gustmph` and `.tabcontent-gustkph`. The 7-day Wind tab, which shows maximum sustained wind, keeps the `.tabcontent-maxwind*` classes.
  * The 7-day data key `wind_gust_spd` is now `maxwind_spd`, because WeatherAPI provides maximum sustained wind, not gusts, for each day. The hourly key `wind_gust_spd` still holds gusts.

= 2.15.0 - 2026-11-05 =
* **Fix: The Header Widget Now Fits a Normal Page Column.** In a typical post or page column (about 600-700px wide, such as Twenty Twenty-Five's default), the Visibility, UV Index and AQI tabs were cut off, the Wind tab sat behind the 7 Day button, and the last day of the 7-day forecast was clipped. In narrower cards the eight tabs now sit in two rows of four, the 7 Day / Hourly buttons move to their own line, and the seven days share the width. Wide placements look exactly as before.
* **Fix: Widget Styles No Longer Affect Your Theme.** About 270 style rules used common class names such as `.modal-overlay`, `.modal-content` and `.flex-row`. On pages showing a widget, a theme or plugin using the same names could have its popup hidden or its boxes restyled. Every rule now applies only inside the widgets and their alert window. Element ids and script functions with common names (for example `openTab` and `formatDate`) now carry a `gwpro` prefix too, so they cannot collide with your theme's.
* **Fix: Header and Sidebar Widgets on the Same Page Showed the Same Location.** Both widgets stored their data in one shared variable, so the second one on a page replaced the first; a header block set to its own location showed the sidebar's location instead. Each widget now keeps its own data.
* **Improvement: Much Lighter Pages.** Each forecast was printed into the page twice, along with fields the widgets never use (including 168 hourly readings inside the 7-day forecast). Each forecast is now printed once, trimmed to what is displayed. In testing, a page with the header widget went from about 440 KB of HTML to about 95 KB.
* **Improvement: A Slow Weather Service Can No Longer Stall a Page for 15 Seconds.** When no forecast was saved yet and the weather service stopped answering, three requests waited 5 seconds each, one after another. They now share a single 5-second limit, and once one fails the others are skipped for that page view.
* **Improvement: No More Requests to a Weather Service From Visitors' Browsers.** The hourly and 7-day forecast icons were loaded from WeatherAPI's servers. They now use the icon set bundled with the plugin, the same one the sidebar widget uses.
* **New: Live Preview in the Block Editor.** The header and sidebar blocks now show the current forecast for their location in the editor instead of a grey placeholder.
* **Changed (Admin): Quieter Notices.** The getting started card now appears only on the Dashboard and Plugins screens, and is about 40% shorter. The review request appears only on the Dashboard, Plugins and the plugin's settings screen, and its close button now dismisses it for good; use "Maybe later" to be asked again in a week.
* **Fix: Clean Deactivation and Removal.** Deactivating the plugin now stops its scheduled background refresh, and deleting the plugin also removes its saved forecasts.
* **Accessibility: Settings Screen Contrast.** Links, buttons and help text on the dark settings screen now meet the WCAG 4.5:1 contrast ratio. All text on the settings screen can now be translated.
* **Fix: Dashboard Card Artwork for Freezing Drizzle.** The dashboard cards showed the freezing rain animation for freezing drizzle conditions; they now match the header widget.

For older releases, see [changelog.txt](https://plugins.svn.wordpress.org/global-weather-pro/trunk/changelog.txt).

== Third-Party Services ==

**Global Weather Pro API**

- Fetches weather data.

- No personal data collected.

- Accessed at:

  - [https://www.pointforecaster.com/api/geocodedata](https://www.pointforecaster.com/api/geocodedata)
  - [https://www.pointforecaster.com/api/alerts](https://www.pointforecaster.com/api/alerts)
  - [https://www.pointforecaster.com/api/forecasthourly](https://www.pointforecaster.com/api/forecasthourly)
  - [https://www.pointforecaster.com/api/forecastdaily](https://www.pointforecaster.com/api/forecastdaily)

- Privacy Policy: [https://globalweatherpro.com/gwpro-privacy-policy](https://globalweatherpro.com/gwpro-privacy-policy)

**WeatherAPI**

- Provides weather forecasts and alerts.
- Location data (entered by site owner) sent; no personal data collected.
- Accessed at:
  - [https://api.weatherapi.com/v1/alerts.json](https://api.weatherapi.com/v1/alerts.json)
  - [https://api.weatherapi.com/v1/forecast.json](https://api.weatherapi.com/v1/forecast.json)
- By default, the Global Weather Pro service above makes these requests. If the site owner enters their own WeatherAPI key, the site's server sends them to WeatherAPI directly, including that key and the location (or its coordinates).
- Terms of Service: [https://www.weatherapi.com/terms.aspx](https://www.weatherapi.com/terms.aspx)
- Privacy Policy: [https://www.weatherapi.com/privacy.aspx](https://www.weatherapi.com/privacy.aspx)

**Geoapify API**

- Provides geolocation services.
- No personal data collected.
- Accessed at: [https://api.geoapify.com/v1/geocode/search](https://api.geoapify.com/v1/geocode/search)
- Privacy Policy: [https://www.geoapify.com/privacy-policy/](https://www.geoapify.com/privacy-policy/)

**Google Fonts API**
- This service is used to load and display the custom font selected in the widget settings, but only for fonts that have not yet been self-hosted. Once a font is downloaded via Settings > "Download & Self-Host All Fonts," it is served entirely from your own server and visitor browsers never contact Google.
- **Personal Data**: When a font loads from Google's CDN, Google may collect data such as visitor IP addresses in order to serve the font files. Self-hosted fonts send no visitor data to Google.
- **Access**: Visitor browsers access https://fonts.googleapis.com (stylesheet) and https://fonts.gstatic.com (font files) only while a selected font is not self-hosted. When the site owner runs the one-click download tool, these same two endpoints are contacted once, server-side by your WordPress site, never by your visitors, to fetch the font files.
- **Privacy Policy**: Refer to Google's privacy policy here: https://policies.google.com/privacy.

== Third-Party Fonts & Licenses ==

This plugin offers 18 Google Fonts as font-family options. When downloaded via Settings > "Download & Self-Host All Fonts," the actual font files are saved to this plugin's own /uploads/ directory (one subfolder per font, each including a LICENSE.txt). Both licenses below permit free use, modification, and self-hosted redistribution:

* **Apache License, Version 2.0** (Roboto, Roboto Mono) — http://www.apache.org/licenses/LICENSE-2.0
* **SIL Open Font License, Version 1.1** (Open Sans, Inter, Lato, Source Sans Pro, Raleway, Montserrat, Nunito, EB Garamond, Merriweather, Playfair Display, Lora, Crimson Text, Source Code Pro, Fira Code, Poppins, Quicksand) — https://scripts.sil.org/OFL

Until a given font is self-hosted, it is instead loaded live from Google Fonts under the same license terms; see "Google Fonts API" under Third-Party Services above for that data flow.
