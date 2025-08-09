<?php
/**
 * Login/Register popup template
 *
 * @package ceit-scr
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="login-register-popup" style="display:none;" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php echo esc_attr__('Authentication dialog', 'ceit-scr'); ?>">
    <div class="popup_content_login">
        <button type="button" class="close-popup" aria-label="<?php echo esc_attr__('Close', 'ceit-scr'); ?>" title="<?php echo esc_attr__('Close', 'ceit-scr'); ?>">×</button>
        
        <div class="tabs" role="tablist" aria-label="<?php echo esc_attr__('Authentication tabs', 'ceit-scr'); ?>">
            <button id="login-tab-btn" class="tab-link active" data-target="login-tab" role="tab" aria-controls="login-tab" aria-selected="true" tabindex="0"><?php _e('Sign in', 'ceit-scr'); ?></button>
            <button id="register-tab-btn" class="tab-link" data-target="register-tab" role="tab" aria-controls="register-tab" aria-selected="false" tabindex="-1"><?php _e('Register', 'ceit-scr'); ?></button>
        </div>
        
        <div class="tab-content active" id="login-tab" role="tabpanel" aria-labelledby="login-tab-btn" aria-hidden="false">
            <form id="custom-login-form" class="custom-login-form" novalidate>
                <div class="login-error-message" role="alert" aria-live="polite" aria-atomic="true">
                    <span class="message-text"></span>
                </div>
                <label class="custom-login-form-label" for="login_username">
                    <?php _e('Your phone or email', 'ceit-scr'); ?>:
                </label>
                <input type="text" name="username" id="login_username" autocomplete="username" required class="custom-login-form-input" placeholder="<?php _e('Enter email, phone or username', 'ceit-scr'); ?>">
                
                <label class="custom-login-form-label" for="login_password">
                    <?php _e('Password', 'ceit-scr'); ?>:
                </label>
                <input type="password" name="password" id="login_password" autocomplete="current-password" required class="custom-login-form-input" placeholder="<?php _e('Enter password', 'ceit-scr'); ?>">
                
                <label class="custom-login-form-label checkbox-label" for="login_remember">
                    <input type="checkbox" name="remember" id="login_remember" class="custom-login-form-checkbox">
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
        
        <div class="tab-content" id="register-tab" role="tabpanel" aria-labelledby="register-tab-btn" aria-hidden="true">
            <form id="custom-register-form" class="custom-register-form" novalidate>
                <div class="register-error-message" role="alert" aria-live="polite" aria-atomic="true">
                    <span class="message-text"></span>
                </div>
                <label class="custom-register-form-label" for="register_phone">
                    <?php _e('Phone number', 'ceit-scr'); ?>:
                </label>
                <input type="tel" name="phone" id="register_phone" autocomplete="tel" required class="custom-register-form-input phone-mask" placeholder="+38 (0XX) XXX-XX-XXX">
                
                <label class="custom-register-form-label" for="register_email">
                    <?php _e('Email', 'ceit-scr'); ?>:
                </label>
                <input type="email" name="email" id="register_email" autocomplete="email" required class="custom-register-form-input" placeholder="<?php _e('Enter email', 'ceit-scr'); ?>">
                
                <label class="custom-register-form-label" for="password1">
                    <?php _e('Password', 'ceit-scr'); ?>:
                </label>
                <input type="password" name="password1" id="password1" autocomplete="new-password" required class="custom-register-form-input" placeholder="<?php _e('Minimum 6 characters', 'ceit-scr'); ?>">
                
                <label class="custom-register-form-label" for="password2">
                    <?php _e('Confirm password', 'ceit-scr'); ?>:
                </label>
                <input type="password" name="password2" id="password2" autocomplete="new-password" required class="custom-register-form-input" placeholder="<?php _e('Repeat password', 'ceit-scr'); ?>">
                
                <input type="submit" value="<?php _e('Register', 'ceit-scr'); ?>" class="custom-register-form-submit">
            </form>
        </div>
    </div>
</div>