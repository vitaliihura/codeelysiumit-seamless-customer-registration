=== CEIT-SCR: Seamless Customer Registration (for WP + WooCommerce) ===
Contributors: vitaliihura
Tags: woocommerce, registration, login, checkout, popup, shortcode, authentication
Requires at least: 6.5
Tested up to: 6.5
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds modern, accessible login and registration UX for WordPress and WooCommerce: popup login/register, shortcodes, and optional account creation during checkout.

== Description ==

CEIT‑SCR enhances the default WooCommerce account flows with:

* Popup login/register dialog for guests on any page
* Shortcodes to embed the auth UI anywhere
* Optional account creation directly on the checkout page
* Internationalization (Text Domain: `ceit-scr`) and accessibility best practices

Works with the core WordPress user system. No custom tables.

== Installation ==

1. Upload the plugin folder `codeelysiumit-seamless-customer-registration` to `wp-content/plugins/`.
2. Activate the plugin through the “Plugins” screen.
3. Ensure WooCommerce is installed and active.

== Frequently Asked Questions ==

= How do I open the popup from my theme? =

Call `ceit_scr_open_popup()` (provided by the plugin’s JS) from any click handler.

= What shortcodes are available? =

* `[ceit_scr_login_button text="Sign in" class="ceitscr-login-btn"]` — prints a button that links to My Account (hidden for logged‑in users).
* `[ceitscr_auth_form show_tabs="true" default_tab="login" class="ceitscr-auth-form"]` — renders the tabbed login/register UI.

= Can users log in with phone number? =

Yes. Users can sign in using email, phone (UA formats are normalized), or username.

= Does it support translations? =

Yes. Text domain: `ceit-scr`. Place translation files in the `/languages` directory.

== Screenshots ==

1. Popup login/register dialog

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release.


