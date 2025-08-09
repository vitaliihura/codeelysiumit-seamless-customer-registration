<?php
declare(strict_types=1);
/*
Plugin Name: CEIT-SCR: Seamless Customer Registration (for WP + WooCommerce)
Plugin URI: https://github.com/vitaliihura/codeelysiumit-seamless-customer-registration
Update URI: https://github.com/vitalihura/codeelysiumit-seamless-checkout-registration
Description: Adds custom registration and login for WordPress and WooCommerce: pop-up and shortcode auth forms, plus optional user registration during checkout. Uses the core WP user system, supports localization (i18n), accessibility best practices, and SEO-friendly markup. Requires WooCommerce.
Version: 1.0.0
Requires at least: 6.5
Requires PHP: 8.0
Author: Vitalii Hura
Author URI: https://www.linkedin.com/in/vitaliihura/
Text Domain: ceit-scr
Domain Path: /languages
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

// Security: prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('CEIT_SCR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CEIT_SCR_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CEIT_SCR_VERSION', '1.0.0');

/**
 * Main plugin class.
 *
 * Responsibilities
 * - Load text domain (i18n)
 * - Register hooks and shortcodes
 * - Enqueue frontend assets conditionally
 * - Render authentication popup container for guests
 * - Handle AJAX: login, register, logout, field validation
 * - Extend WooCommerce checkout with optional customer registration
 *
 * Accessibility/SEO
 * - Uses ARIA semantics and live regions for status messaging
 * - Escapes dynamic content and attributes
 */
class CEIT_SCR_Plugin {
    
    public function __construct() {
        add_action('init', array($this, 'ceit_scr_init'));
        $this->ceit_scr_init_hooks();
    }

    /**
     * Initialize plugin localization.
     *
     * @return void
     */
    public function ceit_scr_init() {
        load_plugin_textdomain('ceit-scr', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Register WordPress and WooCommerce hooks.
     *
     * @return void
     */
    public function ceit_scr_init_hooks() {
        add_action('wp_enqueue_scripts', array($this, 'ceit_scr_enqueue_scripts'));
        add_action('wp_footer', array($this, 'ceit_scr_output_popup'));
        add_shortcode('ceit_scr_login_button', array($this, 'ceit_scr_login_button_shortcode'));
        add_shortcode('ceitscr_auth_form', array($this, 'ceit_scr_auth_form_shortcode'));
        add_action('wp_ajax_nopriv_ceit_scr_register', array($this, 'ceit_scr_ajax_register'));
        add_action('wp_ajax_ceit_scr_register', array($this, 'ceit_scr_ajax_register'));
        add_action('wp_ajax_nopriv_ceit_scr_login', array($this, 'ceit_scr_ajax_login'));
        add_action('wp_ajax_ceit_scr_login', array($this, 'ceit_scr_ajax_login'));
        add_action('wp_ajax_ceit_scr_logout', array($this, 'ceit_scr_ajax_logout'));
        add_action('wp_ajax_nopriv_ceit_scr_logout', array($this, 'ceit_scr_ajax_logout'));
        
        // Filter is required here to actually modify the checkout fields array
        add_filter('woocommerce_checkout_fields', array($this, 'ceit_scr_custom_checkout_fields'));
        add_filter('woocommerce_checkout_fields', array($this, 'ceit_scr_modify_checkout_fields'), 25);
        
        // WooCommerce validation and post-process hooks.
        add_action('woocommerce_checkout_process', array($this, 'ceit_scr_validate_checkout_fields'));
        add_action('woocommerce_checkout_order_processed', array($this, 'ceit_scr_process_checkout_registration'), 10, 3);
        
        // AJAX field validation hooks.
        add_action('wp_ajax_ceit_scr_validate_fields', array($this, 'ceit_scr_ajax_validate_fields'));
        add_action('wp_ajax_nopriv_ceit_scr_validate_fields', array($this, 'ceit_scr_ajax_validate_fields'));
    }

    /**
     * Output popup container in footer for guests.
     *
     * @return void
     */
    public function ceit_scr_output_popup() {
        if (!is_user_logged_in()) {
            if (!did_action('ceit_scr_popup_output')) {
                include plugin_dir_path(__FILE__) . 'templates/login-register-popup.php';
                do_action('ceit_scr_popup_output');
            }
        }
    }
    
    /**
     * Enqueue styles and scripts only when needed.
     *
     * Conditions
     * - Checkout or My Account pages
     * - Any singular page with the plugin shortcodes
     * - Any page for unauthenticated users (popup available site-wide)
     *
     * @return void
     */
    public function ceit_scr_enqueue_scripts() {
        // Enqueue assets only where needed
        $should_enqueue = false;
        
        if (function_exists('is_checkout') && is_checkout()) {
            $should_enqueue = true;
        }
        if (!$should_enqueue && function_exists('is_account_page') && is_account_page()) {
            $should_enqueue = true;
        }
        // For guests on any page (popup injected via footer)
        if (!$should_enqueue && !is_user_logged_in()) {
            $should_enqueue = true;
        }
        
        // Detect shortcodes on the page
        if (!$should_enqueue && is_singular()) {
            $post = get_post();
            if ($post instanceof WP_Post) {
                if (has_shortcode($post->post_content, 'ceitscr_auth_form') || has_shortcode($post->post_content, 'ceit_scr_login_button')) {
                    $should_enqueue = true;
                }
            }
        }
        
        if (!$should_enqueue) {
            return;
        }
        
        // Styles
        wp_enqueue_style(
            'ceit_scr_auth_forms',
            CEIT_SCR_PLUGIN_URL . 'assets/css/auth-forms.css',
            array(),
            CEIT_SCR_VERSION
        );

        // Scripts
        wp_enqueue_script(
            'ceit_scr_plugin_imask',
            CEIT_SCR_PLUGIN_URL . 'assets/js/plugin.imask.js',
            array('jquery'),
            CEIT_SCR_VERSION,
            true
        );
        
        // Main auth forms script
        wp_enqueue_script(
            'ceit_scr_auth_forms',
            CEIT_SCR_PLUGIN_URL . 'assets/js/auth-forms.js',
            array('jquery', 'ceit_scr_plugin_imask'),
            CEIT_SCR_VERSION,
            true
        );
        
        // Localize strings for JS (i18n)
        wp_localize_script('ceit_scr_auth_forms', 'ceit_scr_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ceit_scr_nonce'),
            'strings' => array(
                'login_success' => __('✅ Sign-in successful! Welcome back!', 'ceit-scr'),
                'register_success' => __('✅ Registration successful! Welcome!', 'ceit-scr'),
                'error' => __('❌ Error', 'ceit-scr'),
                'fill_all_fields' => __('❌ Please fill in all required fields.', 'ceit-scr'),
                'user_not_found' => __('❌ No user found with those credentials. Check your input.', 'ceit-scr'),
                'wrong_password' => __('❌ Incorrect password. Please try again.', 'ceit-scr'),
                'email_exists' => __('❌ A user with this email already exists. Try another email or sign in.', 'ceit-scr'),
                'phone_exists' => __('❌ A user with this phone number already exists. Try signing in or use another number.', 'ceit-scr'),
                'passwords_not_match' => __('❌ Passwords do not match. Please check your entry.', 'ceit-scr'),
                'password_too_short' => __('❌ Password must be at least 6 characters long for security.', 'ceit-scr'),
                'invalid_email' => __('❌ Please enter a valid email address.', 'ceit-scr'),
                'invalid_phone' => __('❌ Please enter a valid phone number.', 'ceit-scr'),
                'invalid_phone_format' => __('❌ The phone number must be in the format +38 (0XX) XXX-XX-XXX', 'ceit-scr'),
                'copy_success' => __('✅ Copied!', 'ceit-scr'),
                'copy_error' => __('❌ Copy error', 'ceit-scr'),
                'optional' => __('(optional)', 'ceit-scr'),
                'required' => __('required', 'ceit-scr')
            )
        ));
    }
    
    /**
     * Shortcode: login button linking to My Account.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML anchor or empty string if the user is logged in.
     */
    public function ceit_scr_login_button_shortcode($atts) {
        if (!$this->ceit_scr_is_plugin_active()) {
            error_log('CEIT Auth Plugin: Attempt to call ceitscr_login_button when plugin inactive');
            return '';
        }
        
        $atts = shortcode_atts(array(
            'text' => __('Sign in', 'ceit-scr'),
            'class' => 'ceitscr-login-btn'
        ), $atts);
        
        if (is_user_logged_in()) {
            return '';
        }
        
        return sprintf(
            '<a href="%s" class="%s" aria-label="%s" rel="nofollow">%s</a>',
            esc_url(get_home_url().'/my-account/'),
            esc_attr($atts['class']),
            esc_attr__('Open the My Account page to sign in', 'ceit-scr'),
            esc_html($atts['text'])
        );
    }
    
    /**
     * Shortcode: render login/register form with accessibility enhancements.
     *
     * @param array $atts Display options.
     * @return string Rendered HTML or a logged-in message.
     */
    public function ceit_scr_auth_form_shortcode($atts) {
        if (!$this->ceit_scr_is_plugin_active()) {
            error_log('CEIT Auth Plugin: Attempt to call ceitscr_auth_form when plugin inactive');
            return '';
        }
        
        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            return sprintf(
                '<div class="ceitscr-auth-form-logged-in">
                    <p>%s, %s</p>
                    <a href="%s" class="ceitscr-account-link" aria-label="%s">%s</a>
                    <a href="%s" class="ceitscr-logout-link" aria-label="%s">%s</a>
                </div>',
                __('Welcome', 'ceit-scr'),
                esc_html($current_user->display_name),
                esc_url(home_url('/my-account/')),
                esc_attr__('Open My Account page', 'ceit-scr'),
                __('My account', 'ceit-scr'),
                esc_url(wp_logout_url()),
                esc_attr__('Log out', 'ceit-scr'),
                __('Log out', 'ceit-scr')
            );
        }
        
        $atts = shortcode_atts(array(
            'show_tabs' => 'true',
            'default_tab' => 'login', // login or register
            'class' => 'ceitscr-auth-form'
        ), $atts);
        
        // Generate unique IDs for tabs (for accessibility)
        $unique_id = uniqid('ceitscr_');
        $login_tab_id = 'login-tab-' . $unique_id;
        $register_tab_id = 'register-tab-' . $unique_id;
        $login_btn_id = 'login-tab-btn-' . $unique_id;
        $register_btn_id = 'register-tab-btn-' . $unique_id;
        $is_login_default = ($atts['default_tab'] === 'login');
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($atts['class']); ?>">
            <?php if ($atts['show_tabs'] === 'true'): ?>
                <div class="tabs" role="tablist" aria-label="<?php echo esc_attr__('Authentication tabs', 'ceit-scr'); ?>">
                    <button id="<?php echo esc_attr($login_btn_id); ?>" class="tab-link <?php echo $is_login_default ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $is_login_default ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($login_tab_id); ?>" tabindex="<?php echo $is_login_default ? '0' : '-1'; ?>" data-target="<?php echo esc_attr($login_tab_id); ?>"><?php _e('Sign in', 'ceit-scr'); ?></button>
                    <button id="<?php echo esc_attr($register_btn_id); ?>" class="tab-link <?php echo !$is_login_default ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo !$is_login_default ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($register_tab_id); ?>" tabindex="<?php echo !$is_login_default ? '0' : '-1'; ?>" data-target="<?php echo esc_attr($register_tab_id); ?>"><?php _e('Register', 'ceit-scr'); ?></button>
                </div>
            <?php endif; ?>
            
            <div class="tab-content <?php echo $is_login_default ? 'active' : ''; ?>" id="<?php echo esc_attr($login_tab_id); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr($login_btn_id); ?>" aria-hidden="<?php echo $is_login_default ? 'false' : 'true'; ?>">
                <form id="custom-login-form-<?php echo esc_attr($unique_id); ?>" class="custom-login-form" novalidate>
                    <div class="login-error-message" role="alert" aria-live="polite" aria-atomic="true">
                        <span class="message-text"></span>
                    </div>
                    <label class="custom-login-form-label" for="login_username_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Your phone or email', 'ceit-scr'); ?>:
                    </label>
                    <input type="text" name="username" id="login_username_<?php echo esc_attr($unique_id); ?>" autocomplete="username" required class="custom-login-form-input" placeholder="<?php _e('Enter email, phone or username', 'ceit-scr'); ?>">

                    <label class="custom-login-form-label" for="login_password_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Password', 'ceit-scr'); ?>:
                    </label>
                    <input type="password" name="password" id="login_password_<?php echo esc_attr($unique_id); ?>" autocomplete="current-password" required class="custom-login-form-input" placeholder="<?php _e('Enter password', 'ceit-scr'); ?>">

                    <label class="custom-login-form-label checkbox-label" for="login_remember_<?php echo esc_attr($unique_id); ?>">
                        <input type="checkbox" name="remember" id="login_remember_<?php echo esc_attr($unique_id); ?>" class="custom-login-form-checkbox">
                        <span><?php _e('Remember me', 'ceit-scr'); ?></span>
                    </label>
                    <input type="submit" value="<?php _e('Sign in', 'ceit-scr'); ?>" class="custom-login-form-submit">
                    <div class="forgot-password-link">
                        <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" target="_blank" rel="noopener noreferrer">
                            <?php _e('Forgot password?', 'ceit-scr'); ?>
                        </a>
                    </div>
                </form>
            </div>
            
            <div class="tab-content <?php echo !$is_login_default ? 'active' : ''; ?>" id="<?php echo esc_attr($register_tab_id); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr($register_btn_id); ?>" aria-hidden="<?php echo !$is_login_default ? 'false' : 'true'; ?>">
                <form id="custom-register-form-<?php echo esc_attr($unique_id); ?>" class="custom-register-form" novalidate>
                    <div class="register-error-message" role="alert" aria-live="polite" aria-atomic="true">
                        <span class="message-text"></span>
                    </div>
                    <label class="custom-register-form-label" for="register_phone_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Phone number', 'ceit-scr'); ?>:
                    </label>
                    <input type="tel" name="phone" id="register_phone_<?php echo esc_attr($unique_id); ?>" autocomplete="tel" required class="custom-register-form-input phone-mask" placeholder="+38 (0XX) XXX-XX-XXX">

                    <label class="custom-register-form-label" for="register_email_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Email', 'ceit-scr'); ?>:
                    </label>
                    <input type="email" name="email" id="register_email_<?php echo esc_attr($unique_id); ?>" autocomplete="email" required class="custom-register-form-input" placeholder="<?php _e('Enter email', 'ceit-scr'); ?>">

                    <label class="custom-register-form-label" for="password1_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Password', 'ceit-scr'); ?>:
                    </label>
                    <input type="password" name="password1" id="password1_<?php echo esc_attr($unique_id); ?>" autocomplete="new-password" required class="custom-register-form-input" placeholder="<?php _e('Minimum 6 characters', 'ceit-scr'); ?>">

                    <label class="custom-register-form-label" for="password2_<?php echo esc_attr($unique_id); ?>">
                        <?php _e('Confirm password', 'ceit-scr'); ?>:
                    </label>
                    <input type="password" name="password2" id="password2_<?php echo esc_attr($unique_id); ?>" autocomplete="new-password" required class="custom-register-form-input" placeholder="<?php _e('Repeat password', 'ceit-scr'); ?>">

                    <input type="submit" value="<?php _e('Register', 'ceit-scr'); ?>" class="custom-register-form-submit">
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * AJAX: Register user.
     *
     * Validates inputs, prevents duplicates, creates the user, stores phone in
     * `billing_phone`, and authenticates the new user.
     *
     * @return void Outputs JSON and exits.
     */
    public function ceit_scr_ajax_register() {
        check_ajax_referer('ceit_scr_nonce', 'nonce');
        
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $password1 = isset($_POST['password1']) ? $_POST['password1'] : '';
        $password2 = isset($_POST['password2']) ? $_POST['password2'] : '';
        
        // Validation
        $errors = array();
        
        // Phone
        if (empty($phone)) {
            $errors[] = __('Please enter a phone number.', 'ceit-scr');
        } else {
            $phone_digits = preg_replace('/\D/', '', $phone);
            if (strlen($phone_digits) !== 12 || substr($phone_digits, 0, 3) !== '380') {
                $errors[] = __('The phone number must be in the format +38 (0XX) XXX-XX-XXX', 'ceit-scr');
            }
        }
        
        // Email
        if (empty($email)) {
            $errors[] = __('Please enter an email address.', 'ceit-scr');
        } elseif (!is_email($email)) {
            $errors[] = __('Please enter a valid email address.', 'ceit-scr');
        }
        
        // Passwords
        if (empty($password1)) {
            $errors[] = __('Please enter a password.', 'ceit-scr');
        } elseif (strlen($password1) < 6) {
            $errors[] = __('Password must be at least 6 characters long for security.', 'ceit-scr');
        }
        
        if (empty($password2)) {
            $errors[] = __('Please confirm the password.', 'ceit-scr');
        } elseif ($password1 !== $password2) {
            $errors[] = __('Passwords do not match. Please check your entry.', 'ceit-scr');
        }
        
        // Existing user checks
        if (!empty($email) && is_email($email) && email_exists($email)) {
            $errors[] = __('A user with this email already exists. Try another email or sign in.', 'ceit-scr');
        }
        
        if (!empty($phone)) {
            $clean_phone = $this->ceit_scr_sanitize_phone_number($phone);
            $users = get_users([
                'meta_key' => 'billing_phone',
                'meta_value' => $clean_phone,
                'number' => 1
            ]);
            
            if (!empty($users)) {
                $errors[] = __('A user with this phone number already exists. Try signing in or use another number.', 'ceit-scr');
            }
        }
        
        // Return aggregated errors
        if (!empty($errors)) {
            wp_send_json_error(array('message' => implode("\n", $errors)));
        }
        
        // Create user
        $username = $clean_phone;
        $user_id = wp_create_user($username, $password1, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error(array('message' => __('❌ User creation error: ', 'ceit-scr') . $user_id->get_error_message()));
        }
        
        // Update meta
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => sprintf(__('User %s', 'ceit-scr'), $clean_phone)
        ));
        
        update_user_meta($user_id, 'billing_phone', $clean_phone);
        
        // Log user in
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);
        
        wp_send_json_success(array(
            'message' => __('✅ Registration successful! Welcome!', 'ceit-scr'),
            'redirect_url' => home_url('/my-account/edit-account/')
        ));
    }
    
    /**
     * AJAX: Login user.
     *
     * Accepts email, phone (several formats), or username as the identifier.
     *
     * @return void Outputs JSON and exits.
     */
    public function ceit_scr_ajax_login() {
        check_ajax_referer('ceit_scr_nonce', 'nonce');
        
        $username = sanitize_text_field($_POST['username']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember']) ? filter_var($_POST['remember'], FILTER_VALIDATE_BOOLEAN) : false;
        
        if (empty($username) || empty($password)) {
            wp_send_json_error(array('message' => __('❌ Please fill in all fields to sign in.', 'ceit-scr')));
        }
        
        // Find by email, phone or username
        $user = null;
        
        // Try email first
        if (is_email($username)) {
            $user = get_user_by('email', $username);
        }
        
        // Then try phone
        if (!$user) {
            $phone = $this->ceit_scr_sanitize_phone_number($username);
            if (strlen($phone) >= 9) {
                // Build variants of provided phone
                $phone_variants = array();
                
                // Normalized variant
                $phone_variants[] = $phone;
                
                // Variants without country code
                if (strlen($phone) === 12 && substr($phone, 0, 3) === '380') {
                    $phone_variants[] = substr($phone, 3); // 0990000002
                    $phone_variants[] = '0' . substr($phone, 3); // 00990000002
                }
                
                // Variants with alternative prefixes
                if (strlen($phone) === 9) {
                    $phone_variants[] = '380' . $phone; // 380990000002
                    $phone_variants[] = '80' . $phone; // 80990000002
                }
                
                // Original digits if different
                $original_clean = preg_replace('/[^0-9]/', '', $username);
                if ($original_clean !== $phone) {
                    $phone_variants[] = $original_clean;
                }
                

                
                // Search by all variants
                foreach ($phone_variants as $variant) {
                    $users = get_users([
                        'meta_key' => 'billing_phone',
                        'meta_value' => $variant,
                        'number' => 1
                    ]);
                    if (!empty($users)) {
                        $user = $users[0];
                        break;
                    }
                }
            }
        }
        
        // Fallback: username
        if (!$user) {
            $user = get_user_by('login', $username);
        }
        
        // Last resort: username equals normalized phone
        if (!$user) {
            $phone = $this->ceit_scr_sanitize_phone_number($username);
            if (strlen($phone) >= 9) {
                $user = get_user_by('login', $phone);
            }
        }
        
        if (!$user) {
            wp_send_json_error(array('message' => __('❌ No user found with those credentials. Check your email, phone, or username.', 'ceit-scr')));
        }
        
        // Verify password
        if (!wp_check_password($password, $user->user_pass, $user->ID)) {
            wp_send_json_error(array('message' => __('❌ Incorrect password. Please try again.', 'ceit-scr')));
        }
        
        // Log user in
        wp_set_current_user($user->ID, $user->user_login);
        wp_set_auth_cookie($user->ID, (bool) $remember);
        
        wp_send_json_success(array(
            'message' => __('✅ Sign-in successful! Welcome back!', 'ceit-scr'),
            'redirect_url' => home_url('/my-account/edit-account/')
        ));
    }
    
    /**
     * AJAX: Logout user.
     *
     * @return void Outputs JSON and exits.
     */
    public function ceit_scr_ajax_logout() {
        check_ajax_referer('ceit_scr_nonce', 'nonce');
        
        wp_logout();
        wp_send_json_success(array(
            'message' => __('✅ You have been logged out. See you soon!', 'ceit-scr'),
            'redirect_url' => home_url()
        ));
    }
    
    /**
     * Normalize phone number to UA variants.
     *
     * Input examples accepted: 099..., 38099..., 8099..., +38 (0XX) ...
     * Output example: 380990000002
     *
     * @param string $phone Raw phone input.
     * @return string Normalized numeric phone string.
     */
    private function ceit_scr_sanitize_phone_number($phone) {
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        // UA formats
        if (strlen($clean_phone) === 12 && substr($clean_phone, 0, 3) === '380') {
            return $clean_phone;
        }
        if (strlen($clean_phone) === 11 && substr($clean_phone, 0, 2) === '80') {
            return '3' . $clean_phone; // 380990000002
        }
        if (strlen($clean_phone) === 10) {
            // If starts with 0 (operator code), remove the leading zero
            if (substr($clean_phone, 0, 1) === '0') {
                return '380' . substr($clean_phone, 1); // 380990000002
            }
            return '380' . $clean_phone; // 380990000002
        }
        if (strlen($clean_phone) === 9) {
            return '380' . $clean_phone; // 380990000002
        }
        
        // Non-UA fallback: return as-is digits
        return $clean_phone;
    }
    
    /**
     * Generate placeholder email from phone.
     *
     * @param string $phone Raw phone input.
     * @return string Placeholder email address.
     */
    private function ceit_scr_generate_placeholder_email($phone) {
        $clean_phone = $this->ceit_scr_sanitize_phone_number($phone);
        return 'user_' . $clean_phone . '@placeholder.rubi.in.ua';
    }
    
    /**
     * WooCommerce: add optional registration fields in Additional Information.
     *
     * @param array $fields Checkout fields array.
     * @return array Modified fields array.
     */
    public function ceit_scr_custom_checkout_fields($fields) {
        if (is_user_logged_in()) {
            return $fields;
        }

        $fields['order']['ceit_scr_register_me'] = array(
            'type' => 'checkbox',
            'label' => __('Register me on the site <span style="display: block; padding: 0 0 0 24px; font-size: 12px;">(view order history, get discounts)</span>', 'ceit-scr'),
            'required' => false,
            'clear' => true,
            'id' => 'ceit_scr_register_me',
        );
        
        $fields['order']['ceit_scr_register_password'] = array(
            'type' => 'password',
            'label' => __('Password', 'ceit-scr'),
            'required' => false,
            'class' => array('ceit_scr_hidden_field'),
            'id' => 'ceit_scr_register_password',
        );
        $fields['order']['ceit_scr_register_password_confirm'] = array(
            'type' => 'password',
            'label' => __('Confirm password', 'ceit-scr'),
            'required' => false,
            'class' => array('ceit_scr_hidden_field'),
            'id' => 'ceit_scr_register_password_confirm',
        );
        return $fields;
    }
    
    /**
     * WooCommerce: modify checkout field requirements.
     *
     * - Keep first/last name requirements (defaults)
     * - Make billing_email optional (validated when registering)
     *
     * @param array $fields Checkout fields array.
     * @return array Modified fields array.
     */
    public function ceit_scr_modify_checkout_fields($fields) {
        if (is_user_logged_in()) {
            return $fields;
        }
        
        // Make billing_email optional
        if (isset($fields['billing']['billing_email'])) {
            $fields['billing']['billing_email']['required'] = false;
            $fields['billing']['billing_email']['label'] = __('Email', 'ceit-scr');
        }
        
        // billing_phone remains required by WooCommerce
        
        return $fields;
    }
    
    /**
     * WooCommerce: server-side validation for optional registration during checkout.
     *
     * @return void Adds notices on error.
     */
    public function ceit_scr_validate_checkout_fields() {
        // Phone validation (required)
        $billing_phone = isset($_POST['billing_phone']) ? sanitize_text_field($_POST['billing_phone']) : '';
        if (empty($billing_phone)) {
            wc_add_notice(__('Please enter a phone number.', 'ceit-scr'), 'error');
        } else {
            $phone_digits = preg_replace('/\D/', '', $billing_phone);
            
            if (strlen($phone_digits) !== 12 || substr($phone_digits, 0, 3) !== '380') {
                wc_add_notice(__('The phone number must be in the format +38 (0XX) XXX-XX-XXX', 'ceit-scr'), 'error');
            } else {
                $cleaned_input = preg_replace('/[^0-9()+\-\s]/', '', $billing_phone);
                
                // Minimal visual length for +38 (0XX) XXX-XX-XXX
                if (strlen($cleaned_input) < 18) {
                    wc_add_notice(__('Please enter a full phone number in the format +38 (0XX) XXX-XX-XXX', 'ceit-scr'), 'error');
                }
            }
        }
        
        // Only validate registration fields if checkbox selected
        if (!isset($_POST['ceit_scr_register_me']) || !$_POST['ceit_scr_register_me']) {
            return;
        }
        
        // Email (billing_email field)
        $email = isset($_POST['billing_email']) ? sanitize_email($_POST['billing_email']) : '';
        if (empty($email)) {
            wc_add_notice(__('Please enter an email address for registration.', 'ceit-scr'), 'error');
        } elseif (!is_email($email)) {
            wc_add_notice(__('Please enter a valid email address for registration.', 'ceit-scr'), 'error');
        }
        
        // Passwords (same policy as popup)
        $pass = isset($_POST['ceit_scr_register_password']) ? $_POST['ceit_scr_register_password'] : '';
        $pass_confirm = isset($_POST['ceit_scr_register_password_confirm']) ? $_POST['ceit_scr_register_password_confirm'] : '';
        
        if (empty($pass)) {
            wc_add_notice(__('Please enter a password for registration.', 'ceit-scr'), 'error');
        } elseif (strlen($pass) < 6) {
            wc_add_notice(__('Password must be at least 6 characters long for security.', 'ceit-scr'), 'error');
        }
        
        if (empty($pass_confirm)) {
            wc_add_notice(__('Please confirm the password for registration.', 'ceit-scr'), 'error');
        } elseif ($pass !== $pass_confirm) {
            wc_add_notice(__('Passwords do not match. Please check your entry.', 'ceit-scr'), 'error');
        }
        
        // Existing by email
        if (!empty($email) && is_email($email)) {
            if (email_exists($email)) {
                wc_add_notice(__('A user with this email already exists. Try signing in or use another email.', 'ceit-scr'), 'error');
            }
        }
        
        // Existing by phone
        if (!empty($billing_phone)) {
            $clean_phone = $this->ceit_scr_sanitize_phone_number($billing_phone);
            $users = get_users([
                'meta_key' => 'billing_phone',
                'meta_value' => $clean_phone,
                'number' => 1
            ]);
            
            if (!empty($users)) {
                wc_add_notice(__('A user with this phone number already exists. Try signing in or use another number.', 'ceit-scr'), 'error');
            }
        }
    }
    
    /**
     * AJAX: Field-level validation for popup.
     *
     * @return void Outputs JSON and exits.
     */
    public function ceit_scr_ajax_validate_fields() {
        check_ajax_referer('ceit_scr_nonce', 'nonce');
        
        $action = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : '';
        $errors = array();
        
        if ($action === 'login') {
            $username = isset($_POST['username']) ? sanitize_text_field($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if (empty($username)) {
                $errors[] = __('Please enter email, phone or username.', 'ceit-scr');
            }
            
            if (empty($password)) {
                $errors[] = __('Please enter a password.', 'ceit-scr');
            }
            
        } elseif ($action === 'register') {
            $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
            $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
            $password1 = isset($_POST['password1']) ? $_POST['password1'] : '';
            $password2 = isset($_POST['password2']) ? $_POST['password2'] : '';
            
            // Phone
            if (empty($phone)) {
                $errors[] = __('Please enter a phone number.', 'ceit-scr');
            } else {
                $phone_digits = preg_replace('/\D/', '', $phone);
                if (strlen($phone_digits) !== 12 || substr($phone_digits, 0, 3) !== '380') {
                    $errors[] = __('The phone number must be in the format +38 (0XX) XXX-XX-XXX', 'ceit-scr');
                }
            }
            
            // Email
            if (empty($email)) {
                $errors[] = __('Please enter an email address.', 'ceit-scr');
            } elseif (!is_email($email)) {
                $errors[] = __('Please enter a valid email address.', 'ceit-scr');
            }
            
            // Passwords
            if (empty($password1)) {
                $errors[] = __('Please enter a password.', 'ceit-scr');
            } elseif (strlen($password1) < 6) {
                $errors[] = __('Password must be at least 6 characters long.', 'ceit-scr');
            }
            
            if (empty($password2)) {
                $errors[] = __('Please confirm the password.', 'ceit-scr');
            } elseif ($password1 !== $password2) {
                $errors[] = __('Passwords do not match.', 'ceit-scr');
            }
            
            // Existing users
            if (!empty($email) && is_email($email) && email_exists($email)) {
                $errors[] = __('A user with this email already exists. Try another email or sign in.', 'ceit-scr');
            }
            
            if (!empty($phone)) {
                $clean_phone = $this->ceit_scr_sanitize_phone_number($phone);
                $users = get_users([
                    'meta_key' => 'billing_phone',
                    'meta_value' => $clean_phone,
                    'number' => 1
                ]);
                
                if (!empty($users)) {
                    $errors[] = __('A user with this phone number already exists. Try signing in or use another number.', 'ceit-scr');
                }
            }
        }
        
        if (!empty($errors)) {
            wp_send_json_error(array('errors' => $errors));
        } else {
            wp_send_json_success(array('message' => __('Validation passed successfully.', 'ceit-scr')));
        }
    }
    

    
    /**
     * WooCommerce: process user creation on checkout when opted-in.
     *
     * - Generates placeholder email from phone if email is missing
     * - Prevents duplicates by email/phone
     * - Requires user-defined password at checkout (no random passwords)
     *
     * @param int          $order_id    Order ID.
     * @param array|string $posted_data Raw posted data.
     * @param WC_Order     $order       Order object.
     * @return void
     */
    public function ceit_scr_process_checkout_registration($order_id, $posted_data, $order) {
        if (is_user_logged_in()) {
            return;
        }
        
        if (isset($_POST['ceit_scr_register_me']) && $_POST['ceit_scr_register_me']) {
            $billing_email = isset($_POST['billing_email']) ? sanitize_email($_POST['billing_email']) : '';
            $billing_phone = isset($_POST['billing_phone']) ? sanitize_text_field($_POST['billing_phone']) : '';
            
            // If email is missing, generate placeholder from phone
            if (empty($billing_email) && !empty($billing_phone)) {
                $billing_email = $this->ceit_scr_generate_placeholder_email($billing_phone);
            } elseif (empty($billing_email)) {
                return; // Cannot create a user without email
            }
            
            // Existing by email
            if (email_exists($billing_email)) {
                return; // Already exists
            }
            
            $clean_phone = $this->ceit_scr_sanitize_phone_number($billing_phone);
            $users = get_users([
                'meta_key' => 'billing_phone',
                'meta_value' => $clean_phone,
                'number' => 1
            ]);
            
            if (!empty($users)) {
                return; // Phone already in use
            }
            
            // Require the password provided at checkout
            $pass = isset($_POST['ceit_scr_register_password']) ? (string) $_POST['ceit_scr_register_password'] : '';
            $pass_confirm = isset($_POST['ceit_scr_register_password_confirm']) ? (string) $_POST['ceit_scr_register_password_confirm'] : '';
            if (empty($pass) || strlen($pass) < 6 || $pass !== $pass_confirm) {
                // Safety: do not create a user with random password
                return;
            }
            $password = $pass;
            
            // Create user
            $username = $clean_phone;
            $user_id = wp_create_user($username, $password, $billing_email);
            
            if (is_wp_error($user_id)) {
                return; // Failed to create user
            }
            
            // Update profile meta
            wp_update_user(array(
                'ID' => $user_id,
                'display_name' => sprintf(__('User %s', 'ceit-scr'), $clean_phone)
            ));
            
            update_user_meta($user_id, 'billing_phone', $clean_phone);
            
            // Log user in
            wp_set_current_user($user_id);
            wp_set_auth_cookie($user_id);
            
            // Link order to new user
            $order->set_customer_id($user_id);
            $order->save();
        }
    }
    
    /**
     * Check if plugin is active.
     *
     * @return bool True if active.
     */
    private function ceit_scr_is_plugin_active() {
        // is_plugin_active may be unavailable on the front end
        if (!function_exists('is_plugin_active')) {
            $plugin_file = ABSPATH . 'wp-admin/includes/plugin.php';
            if (file_exists($plugin_file)) {
                require_once $plugin_file;
            }
        }

        if (function_exists('is_plugin_active')) {
            return is_plugin_active('codeelysiumit-seamless-customer-registration/codeelysiumit-seamless-customer-registration.php');
        }

        // Fallback: if unknown, treat as active since code runs
        return true;
    }
}

// Bootstrap plugin
new CEIT_SCR_Plugin();
