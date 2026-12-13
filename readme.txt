=== Popplate ===
Contributors: abbaszaidii
Tags: popup, elementor, modal, form, template
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Template popups for Elementor Free: open any Saved Template, such as a MetForm contact form, in a popup on click or on page load.

== Description ==

Elementor Free has Saved Templates, but no popup builder. **Popplate** fills that gap: design a form or any content once as a Saved Template, then open it in a popup from any button, link, image or menu item.

**How it works**

1. Build your content in *Templates > Saved Templates* (for example a Section with a MetForm contact form) and style it in Elementor.
2. Go to *Popplate > Add New*, give the popup a name and pick the template.
3. Set any button link to `#popup-yourname`, or use the *Popplate Button* widget, and the popup opens on click. Or let it open by itself after a few seconds.

**Included in the free version**

* Unlimited popups from Elementor Saved Templates, each with its own settings
* **Smart loading**: each page loads only the popups it can open, so pages stay light
* Open from a `#popup-name` link, the *Popplate Button* Elementor widget, a CSS class (`popplate-open-name`) or a page URL
* Open by itself after a delay, on the whole site or on chosen pages
* Show once per visit, once every N days, or every time (no cookies)
* See how many times each popup was opened (stored on your own site, nothing personal)
* Close the popup after a MetForm, Contact Form 7 or WPForms form is sent
* Border radius, desktop padding, box background and max width
* Close button size, icon size, icon color and background color
* Backdrop color and opacity
* Fade animation
* Close on backdrop click and Escape key
* Responsive layout and keyboard-friendly focus handling
* Live preview in the settings page
* `[popplate_template id="123"]` shortcode for any Saved Template

**Popplate Pro** adds per-popup width, Duplicate, mobile padding, close button shape, position and hover colors, backdrop blur, zoom and slide animations, shadow control and top/center position. Coming soon in Pro: form-send counts and conversion rates per popup and per button, exit intent, scroll and inactivity triggers. See https://abbaszaidii.com/popplate

Elementor is a trademark of Elementor Ltd. Popplate is an independent plugin and is not affiliated with Elementor Ltd.

== Installation ==

1. Install and activate Elementor.
2. Upload the plugin through *Plugins > Add New > Upload Plugin*, or install it from the plugin directory, then activate it.
3. Go to *Popplate > Popups* and add your popups. Design settings are under *Popplate > Settings*.

== Frequently Asked Questions ==

= Does it need Elementor Pro? =
No. It works with Elementor Free and its Saved Templates.

= Does it work with MetForm? =
Yes. Add a MetForm widget to a Saved Template and open that template as a popup. Form notification emails are set on the MetForm form itself.

= How do I open a popup? =
Set any link to `#popup-name`, use the *Popplate Button* widget, add the CSS class `popplate-open-name` to a widget, or open it from a URL ending in `#popup-name`. A popup can also open by itself: edit the popup and choose *Opens: By itself*.

= Popups do not appear after changing settings =
Clear your caching plugin and, in Elementor, run *Tools > Regenerate CSS & Data*.

= How many popups can I add? =
As many as you like. Popplate loads a popup only on pages that link to it (or where it opens by itself), so many popups do not slow your pages.

= My popup does not open from a link in an email or a widget =
Popplate loads a popup only on pages where it can see a link to it (page content, Elementor header and footer, menus). For links it cannot see, such as yoursite.com/any-page/#popup-name in an email, edit the popup and turn on *Where > Load on every page*.

= Are the view counts exact? =
They are a good guide, not an audit. Counts are daily totals stored in your own database, with no cookies and nothing personal, so they cannot tell repeat visitors apart.

= I updated from 1.0 — where are my popups? =
Under *Popplate > Popups*. They are moved over automatically, with the same names, so every existing `#popup-name` link keeps working.

= Is it safe? Does it upload files or run code? =
No. Popplate does not upload or write files, and does not run shell commands or evaluate code. It reads form data only on its own admin screens, after nonce and permission checks. All input is sanitized and all output is escaped.

= Does it collect any data or contact external servers? =
It counts popup opens and form sends as daily totals in your own database: no cookies, no IP addresses, nothing personal. The free version does not connect to any external service.

== Screenshots ==

1. Popplate settings page with live preview
2. A MetForm contact form opened in a popup
3. Close button and backdrop controls

== Changelog ==

= 1.1.2 =
* Passes the WordPress.org Plugin Check with no errors.
* Safer database queries; now requires WordPress 6.5 or later.

= 1.1.1 =
* Tested with WordPress 7.2.

= 1.1.0 =
* New: each popup is its own item under the new Popplate menu, with a list and an edit screen. Existing popups move over automatically and their links keep working.
* New: smart loading. Pages load only the popups they can open (a page with one popup button no longer loads every popup).
* New: popups can open by themselves after a delay, on the whole site or on chosen pages, with once-per-visit or once-every-N-days limits.
* New: Popplate Button widget for Elementor, with a list of your popups.
* New: views per popup (last 7 and 30 days).
* New: close the popup after a MetForm, Contact Form 7 or WPForms form is sent.
* Links ignore capital letters (#Popup-Donate opens #popup-donate).
* Settings moved to Popplate > Settings.

= 1.0.6 =
* Fix: a template containing its own shortcode no longer crashes the page.
* Fix: keyboard focus stays inside the open popup.
* Fix: full-URL menu links to the same page (ending in #popup-name) now open the popup.
* Fix: sliders and entrance animations inside a popup now display correctly.
* Fix: popup names with underscores or non-English letters, and duplicate names.
* Fix: selecting text and releasing over the backdrop no longer closes the popup.
* The settings page warns about deleted templates and hides the Elementor Site Kit.
* All text is now translatable.

= 1.0.5 =
* Code quality fixes found by Plugin Check.

= 1.0.4 =
* Maintenance release.

= 1.0.3 =
* Maintenance release.

= 1.0.2 =
* The settings page is now organized in tabs and remembers the last tab you used.

= 1.0.1 =
* Add as many popups as you need with the new Add popup and Remove buttons.
* Security hardening: password-protected templates are never shown, name length limit, index.php in every folder.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.2 =
Code-quality release for the WordPress.org Plugin Check. Requires WordPress 6.5 or later.

= 1.1.1 =
Tested with WordPress 7.2. No code changes.

= 1.1.0 =
Popups move to the new Popplate menu automatically. Pages load only the popups they use, and popups can now open by themselves.

= 1.0.6 =
Bug fixes for keyboard focus, menu links, sliders inside popups and a possible endless loop. Recommended for all users.

= 1.0.5 =
Code quality fixes.

= 1.0.4 =
Maintenance release.

= 1.0.3 =
Maintenance release.

= 1.0.2 =
Tabbed settings page.

= 1.0.1 =
Adds unlimited popups in the settings page and security hardening.

= 1.0.0 =
First release.
