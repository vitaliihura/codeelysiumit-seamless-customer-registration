## CEIT-SCR: Seamless Customer Registration (for WP + WooCommerce)

Adds modern, accessible login and registration UX for WordPress and WooCommerce:
- Popup login/register dialog available globally for guests
- Shortcodes to place forms anywhere
- Optional customer registration directly on the WooCommerce checkout
- i18n-ready (Text Domain: `ceit-scr`), A11y-friendly, SEO-safe markup

### Requirements
- WordPress 6.5+
- PHP 8.0+
- WooCommerce (latest)

### Installation
1. Upload the plugin folder `codeelysiumit-seamless-customer-registration` to `wp-content/plugins/`.
2. Activate the plugin in the WordPress admin.
3. Ensure WooCommerce is active.

### Usage
- Popup: call `ceit_scr_open_popup()` from any click handler to open the dialog.
- Shortcodes:
  - Login button:
    ```
    [ceit_scr_login_button text="Sign in" class="ceitscr-login-btn"]
    ```
  - Authentication form (tabs UI):
    ```
    [ceitscr_auth_form show_tabs="true" default_tab="login" class="ceitscr-auth-form"]
    ```

### WooCommerce Checkout Integration
- Adds an opt-in checkbox “Register me on the site …” under Additional Information.
- When checked, password and confirm password fields appear and email becomes required.
- On successful order submission, a customer account is created and the order is assigned to the new user.

### AJAX Endpoints
- `ceit_scr_validate_fields` — pre-validation for login/register (expects `action_type` = `login`|`register`).
- `ceit_scr_login` — login by email, phone, or username.
- `ceit_scr_register` — register with phone, email, and password.
- `ceit_scr_logout` — logout for the current user.

### Hooks
- Action: `ceit_scr_popup_output` — fired after the popup HTML is printed in the footer.
- Filters: `woocommerce_checkout_fields` — fields are added and adjusted for opt‑in registration.

### Internationalization
- Text domain: `ceit-scr`
- Domain path: `/languages`

### Accessibility
- Semantic roles, ARIA attributes, focus management, and live regions are used for better UX.

### Security
- Nonces for all AJAX actions, sanitized inputs, and escaped outputs.

### License
- License: GPLv2 or later
- License URI: https://www.gnu.org/licenses/gpl-2.0.html

### Changelog
- 1.0.0 — Initial release


