=== Idealabs Snowdrift ===
Contributors: idealabscl
Tags: snow, christmas, holidays, snowfall, winter
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Light snow that falls and slowly piles up on your headings, menu, images and buttons. Lightweight and never in the way.

== Description ==

Idealabs Snowdrift brings a gentle snowfall to your website. The flakes **land and pile up** on top of your headings, menu items, images and buttons, building little drifts of snow. Some flakes drift past everything and keep falling.

* Snow piles up on headings (H1, H2, H3), the main menu, images and buttons.
* Hover an element to shake its snow off.
* Turns itself on and off between two dates that repeat every year (default: December 1 to January 6).
* Test mode: only logged-in administrators see it, so you can try it before your visitors do.
* Translation-ready. The control panel can be shown in English or in your site language.

= Lightweight and safe =

* One transparent canvas that ignores clicks and taps: links, forms and scrolling keep working.
* Does not change your layout or your HTML. No jQuery, no external requests, no tracking.
* Starts after the page has finished loading, so it never delays your content.
* Pauses in hidden tabs. Phones get fewer flakes and 30 frames per second.
* Respects the "reduce motion" setting of your visitors' devices.
* Not loaded in the dashboard or inside the Elementor editor.
* Empties the page cache of LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache and SiteGround Optimizer when you save, so your visitors see the change right away.

= Idealabs Snowdrift Pro =

The free version shows light snow with a low build-up. The optional [Pro add-on](https://apps.idealabs.cl/snowdrift) adds little, medium or lots of snow, a Santa hat on your logo, a string of blinking lights across the top of the page, a little tree with presents on the footer, a little snowplow tractor that clears the snow along the bottom of the screen, and more settings. It is a separate plugin sold at apps.idealabs.cl; this free plugin works fully on its own, with no time limit.

== Installation ==

1. Install the plugin from Plugins > Add New, or upload the zip file.
2. Activate it.
3. Open **Idealabs Snowdrift** in your dashboard menu to choose the dates or turn on test mode.

== Frequently Asked Questions ==

= Which WordPress, PHP and browser versions does it support? =

* WordPress 5.0 or newer, tested up to WordPress 7.1.
* PHP 7.0 or newer, including PHP 8.0 to 8.5.
* Modern browsers: Chrome and Edge 79+, Firefox 55+, Safari 12+ (iPhone and iPad with iOS 12+). In older browsers the snow may not appear or may look incomplete; the website keeps working normally.

= Will it slow down my website? =

No. The script is about 5 KB gzipped, starts after your page has loaded, and draws on a single canvas. On a typical page each frame takes well under one millisecond.

= Can visitors still click links and fill in forms? =

Yes. The snow layer ignores all clicks and taps.

= Some visitors do not see the snow. Why? =

If a device has "reduce motion" turned on (an accessibility setting), the snow does not fall, out of respect for people who find animations uncomfortable.

= How do I keep snow off a specific element? =

Add the CSS class `let-it-snow-off` to that element (or to any of its parents).

= I saved my settings but visitors still see the old version =

The plugin empties the cache of the most common caching plugins when you save. If you use another cache or a CDN, empty it manually.

== Screenshots ==

1. Light snow falling and piling up on the site title, headings, buttons and menu.
2. The control panel: on/off switch, test mode, panel language and season dates.

== Changelog ==

= 1.0.0 =
* First release on WordPress.org.
