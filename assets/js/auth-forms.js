jQuery(document).ready(function ($) {
    'use strict';

    // Open popup on click
    $('.login-links, .account-link').on('click', function (e) {
        e.preventDefault();
        ceit_scr_open_popup();
    });

    // State
    let popup = null;

    /**
     * Initialize popup structure and bind events
     */
    function initPopup() {
        if ($('.login-register-popup').length === 0) {
            return false;
        }
        popup = $('.login-register-popup');
        initEventHandlers();
        return true;
    }

    /**
     * Register event handlers (popup, shortcode, checkout helpers)
     */
    function initEventHandlers() {
        // Close popup
        $(document).on('click', '.close-popup', closePopup);
        $(document).on('click', '.login-register-popup', function (e) {
            if (e.target === this) closePopup();
        });

        // Tabs: popup
        $(document).on('click', '.login-register-popup .tab-link', function () {
            const $btn = $(this);
            const target = $btn.data('target');
            switchTab(target, '.login-register-popup', $btn);
        });

        // Tabs: shortcode
        $(document).on('click', '.ceitscr-auth-form .tab-link', function () {
            const $btn = $(this);
            const target = $btn.data('target');
            switchTab(target, '.ceitscr-auth-form', $btn);
        });

        // Forms: popup
        $(document).on('submit', '.login-register-popup #custom-login-form', handleLoginSubmit);
        $(document).on('submit', '.login-register-popup #custom-register-form', handleRegisterSubmit);

        // Forms: shortcode
        $(document).on('submit', '.ceitscr-auth-form .custom-login-form', handleLoginSubmit);
        $(document).on('submit', '.ceitscr-auth-form .custom-register-form', handleRegisterSubmit);

        // Close on Escape
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && popup && popup.hasClass('active')) closePopup();
        });

        // WooCommerce Checkout: toggle registration fields
        initCheckoutRegistrationToggle();
    }

    /**
     * Public: Open popup (creates on first call)
     */
    window.ceit_scr_open_popup = function () {
        if (!popup || popup.length === 0) {
            if (!initPopup()) return;
        }
        popup = $('.login-register-popup');
        popup.attr('aria-hidden', 'false').show().addClass('active');
        $('body').css('overflow', 'hidden');
        // Focus first input for accessibility
        const $first = popup.find('#custom-login-form input[autocomplete="username"]').first();
        if ($first.length) $first.trigger('focus');
    };

    /**
     * Close popup and restore body scroll
     */
    function closePopup() {
        if (!popup) return;
        popup.removeClass('active').attr('aria-hidden', 'true');
        setTimeout(() => {
            popup.hide();
            $('body').css('overflow', '');
        }, 300);
    }

    /**
     * Switch tabs and update ARIA state
     * @param {string} target - panel id
     * @param {string} container - root selector
     * @param {jQuery} $btn - clicked button (optional)
     */
    function switchTab(target, container, $btn) {
        const $container = $(container);
        const $tabs = $container.find('.tab-link');
        const $panels = $container.find('.tab-content');

        $tabs.removeClass('active').attr('aria-selected', 'false').attr('tabindex', '-1');
        $panels.removeClass('active').attr('aria-hidden', 'true');

        const $activeBtn = $btn || $container.find(`.tab-link[data-target="${target}"]`).first();
        const $activePanel = $container.find('#' + target);

        $activeBtn.addClass('active').attr('aria-selected', 'true').attr('tabindex', '0');
        $activePanel.addClass('active').attr('aria-hidden', 'false');

        // Clear messages when switching
        $container.find('.login-error-message, .register-error-message').removeClass('show error success').hide().find('.message-text').text('');

        // Move focus to first field of active panel
        const $firstInput = $activePanel.find('input, button, select, textarea, a[href]').filter(':visible').first();
        if ($firstInput.length) $firstInput.trigger('focus');
    }

    /**
     * WooCommerce Checkout: show/hide custom registration fields (no hardcoded text)
     */
    function initCheckoutRegistrationToggle() {
        const updateVisibility = function () {
            const $checkbox = jQuery('#ceit_scr_register_me');
            const $passwordWrap = jQuery('#ceit_scr_register_password_field');
            const $passwordConfirmWrap = jQuery('#ceit_scr_register_password_confirm_field');
            const $wrappers = $passwordWrap.add($passwordConfirmWrap);
            const $inputs = jQuery('#ceit_scr_register_password, #ceit_scr_register_password_confirm');
            const $emailWrapper = jQuery('#billing_email_field');
            const $emailInput = jQuery('#billing_email');
            const $emailLabel = $emailWrapper.find('label');

            if (!$checkbox.length || !$wrappers.length) return;

            if ($checkbox.is(':checked')) {
                // Show wrappers and make inputs required client-side
                $wrappers.stop(true, true).slideDown(150).css('display', 'block');
                $inputs.attr('required', 'required');

                // Make email required and add WC required classes with localized text
                if ($emailInput.length) {
                    $emailInput.attr('required', 'required');
                    $emailWrapper.addClass('validate-required');
                    // Extract plain label text (without children) and strip trailing spaces/nbsp
                    const labelTextOnly = (function () {
                        const $clone = $emailLabel.clone();
                        $clone.children().remove();
                        return ($clone.text() || '').replace(/[\s\u00A0]+$/, '');
                    })();
                    $emailLabel.empty().text(labelTextOnly);
                    const titleRequired = (window.ceit_scr_ajax && ceit_scr_ajax.strings && ceit_scr_ajax.strings.required) ? ceit_scr_ajax.strings.required : 'required';
                    // Append space + star right after the word, then a space + note
                    $emailLabel.append(' <span class="ceit-required-note">(' + titleRequired + ')</span>');
                    $emailLabel.append(' <abbr class="required" title="' + titleRequired + '">*</abbr>');
                }
            } else {
                // Hide wrappers and reset inputs
                $wrappers.stop(true, true).slideUp(150, function () { jQuery(this).css('display', 'none'); });
                $inputs.removeAttr('required').val('');

                // Revert email to optional with localized text
                if ($emailInput.length) {
                    $emailInput.removeAttr('required');
                    $emailWrapper.removeClass('validate-required');
                    const optionalText = (window.ceit_scr_ajax && ceit_scr_ajax.strings && ceit_scr_ajax.strings.optional) ? ceit_scr_ajax.strings.optional : '(optional)';
                    // Extract plain label text and rebuild
                    const labelTextOnly = (function () {
                        const $clone = $emailLabel.clone();
                        $clone.children().remove();
                        return ($clone.text() || '').replace(/[\s\u00A0]+$/, '');
                    })();
                    $emailLabel.empty().text(labelTextOnly);
                    $emailLabel.append(' <span class="optional">' + optionalText + '</span>');
                }
            }
        };

        // Delegate change handler
        jQuery(document).on('change', '#ceit_scr_register_me', updateVisibility);
        // Run on load and when checkout refreshes
        updateVisibility();
        jQuery(document.body).on('updated_checkout', updateVisibility);
    }

    /**
     * AJAX validate fields (login/register)
     * @returns Promise<boolean|string[]>
     */
    function validateFields(formData, actionType) {
        return new Promise((resolve, reject) => {
            const validationData = {
                action: 'ceit_scr_validate_fields',
                nonce: ceit_scr_ajax.nonce,
                action_type: actionType,
                ...formData
            };

            $.post(ceit_scr_ajax.ajax_url, validationData)
                .done(function (response) {
                    if (response.success) {
                        resolve(true);
                    } else {
                        resolve(response.data.errors || [response.data.message]);
                    }
                })
                .fail(function () {
                    reject([ceit_scr_ajax.strings.error]);
                });
        });
    }

    /**
     * Handle login submit
     */
    async function handleLoginSubmit(e) {
        e.preventDefault();
        const form = $(e.target);
        const errorMessage = findMessageElement(form, 'login');
        const submitBtn = form.find('.custom-login-form-submit');

        const formData = {
            username: form.find('input[name="username"]').val(),
            password: form.find('input[name="password"]').val(),
            remember: form.find('input[name="remember"]').is(':checked')
        };

        if (!formData.username || !formData.password) {
            showError(errorMessage, ceit_scr_ajax.strings.fill_all_fields);
            return;
        }

        try {
            const validationErrors = await validateFields(formData, 'login');
            if (validationErrors !== true) {
                showError(errorMessage, Array.isArray(validationErrors) ? validationErrors.join('\n') : validationErrors);
                return;
            }
        } catch (error) {
            showError(errorMessage, error.join('\n'));
            return;
        }

        // Submit
        form.addClass('loading').attr('aria-busy', 'true');
        submitBtn.data('orig-html', submitBtn.html());
        submitBtn.prop('disabled', true).html('<span class="loading-spinner" aria-hidden="true"></span>');

        $.post(ceit_scr_ajax.ajax_url, {
            action: 'ceit_scr_login',
            nonce: ceit_scr_ajax.nonce,
            ...formData
        })
            .done(function (response) {
                if (response.success) {
                    showSuccess(errorMessage, response.data.message);
                    setTimeout(() => { window.location.href = response.data.redirect_url; }, 1000);
                } else {
                    showError(errorMessage, response.data.message);
                }
            })
            .fail(function () {
                showError(errorMessage, ceit_scr_ajax.strings.error);
            })
            .always(function () {
                form.removeClass('loading').removeAttr('aria-busy');
                submitBtn.prop('disabled', false).html(submitBtn.data('orig-html') || '');
            });
    }

    /**
     * Handle register submit
     */
    async function handleRegisterSubmit(e) {
        e.preventDefault();

        const form = $(e.target);
        // Trigger phone validation on blur
        const phoneInput = form.find('input.phone-mask');
        if (phoneInput.length) {
            const el = phoneInput.get(0);
            if (el && typeof el.dispatchEvent === 'function') { try { el.dispatchEvent(new Event('blur')); } catch (err) {} }
        }
        const errorMessage = findMessageElement(form, 'register');
        const submitBtn = form.find('.custom-register-form-submit');

        const formData = {
            phone: form.find('input[name="phone"]').val(),
            email: form.find('input[name="email"]').val(),
            password1: form.find('input[name="password1"]').val(),
            password2: form.find('input[name="password2"]').val()
        };

        if (!formData.phone || !formData.email || !formData.password1 || !formData.password2) {
            showError(errorMessage, ceit_scr_ajax.strings.fill_all_fields);
            return;
        }

        try {
            const validationErrors = await validateFields(formData, 'register');
            if (validationErrors !== true) {
                showError(errorMessage, Array.isArray(validationErrors) ? validationErrors.join('\n') : validationErrors);
                return;
            }
        } catch (error) {
            showError(errorMessage, error.join('\n'));
            return;
        }

        // Submit
        form.addClass('loading').attr('aria-busy', 'true');
        submitBtn.data('orig-html', submitBtn.html());
        submitBtn.prop('disabled', true).html('<span class="loading-spinner" aria-hidden="true"></span>');

        $.post(ceit_scr_ajax.ajax_url, {
            action: 'ceit_scr_register',
            nonce: ceit_scr_ajax.nonce,
            ...formData
        })
            .done(function (response) {
                if (response.success) {
                    showSuccess(errorMessage, response.data.message);
                    setTimeout(() => { window.location.href = response.data.redirect_url; }, 1000);
                } else {
                    showError(errorMessage, response.data.message);
                }
            })
            .fail(function () {
                showError(errorMessage, ceit_scr_ajax.strings.error);
            })
            .always(function () {
                form.removeClass('loading').removeAttr('aria-busy');
                submitBtn.prop('disabled', false).html(submitBtn.data('orig-html') || '');
            });
    }

    /**
     * Find or create the message element for a form
     */
    function findMessageElement(formElement, messageType) {
        let element = formElement.find(`.${messageType}-error-message`);
        if (element.length === 0) {
            const container = formElement.closest('.login-register-popup, .ceitscr-auth-form');
            if (container) element = $(container).find(`.${messageType}-error-message`);
        }
        if (element.length === 0) {
            const formId = formElement.attr('id');
            element = $(`#${formId} .${messageType}-error-message`);
        }
        if (element.length === 0) {
            const container = formElement.closest('.login-register-popup, .ceitscr-auth-form');
            if (container) element = $(container).find(`.${messageType}-error-message`);
        }
        return element;
    }

    /**
     * Show error message (ARIA live region)
     */
    function showError(element, message) {
        if (element && element.length) {
            const messageText = element.find('.message-text');
            if (messageText.length === 0) element.append('<span class="message-text"></span>');
            const plain = (Array.isArray(message) ? message.join('\n') : String(message)).replace(/<[^>]*>?/gm, '');
            element.find('.message-text').text(plain);
            element.removeClass('success').addClass('error show').css({
                'display': 'block',
                'background': '#ffebee',
                'color': '#c62828',
                'border-left-color': '#c62828',
                'padding': '12px 15px',
                'border-radius': '6px',
                'margin-bottom': '15px',
                'font-weight': '500',
                'border-left': '4px solid #c62828',
                'box-shadow': '0 2px 4px rgba(0,0,0,0.1)'
            });
            setTimeout(() => { element.removeClass('show'); }, 5000);
        }
    }

    /**
     * Show success message (ARIA live region)
     */
    function showSuccess(element, message) {
        if (element && element.length) {
            const messageText = element.find('.message-text');
            if (messageText.length === 0) element.append('<span class="message-text"></span>');
            element.find('.message-text').text(message);
            element.removeClass('error').addClass('success show').css({
                'display': 'block',
                'background': '#e8f5e8',
                'color': '#2e7d32',
                'border-left-color': '#2e7d32',
                'padding': '12px 15px',
                'border-radius': '6px',
                'margin-bottom': '15px',
                'font-weight': '500',
                'border-left': '4px solid #2e7d32',
                'box-shadow': '0 2px 4px rgba(0,0,0,0.1)'
            });
            setTimeout(() => { element.removeClass('show'); }, 3000);
        }
    }

    // Initialize popup on page load
    initPopup();

    // Phone mask/validation for all phone inputs (checkout + plugin forms)
    function ceit_initPhoneMask() {
        if (typeof IMask === 'undefined') {
            return; // IMask not available; skip
        }

        // Target all plugin phone inputs and WooCommerce billing phone
        const inputs = Array.from(document.querySelectorAll('input.phone-mask, #billing_phone'));
        if (!inputs.length) {
            return;
        }

        inputs.forEach((mobile_input) => {
            // Ensure consistent class
            if (!mobile_input.classList.contains('phone-mask')) {
                mobile_input.classList.add('phone-mask');
            }

            // Prevent double init
            if (mobile_input.dataset.ceitImaskInit === '1') {
                return;
            }
            mobile_input.dataset.ceitImaskInit = '1';

            let isBlurInput = false;

            const maskOptions = {
                mask: '+{38} (000) 000-00-00',
                lazy: false,
            };
            const mask = IMask(mobile_input, maskOptions);

            // Normalize pasted values
            mobile_input.addEventListener('paste', (event) => {
                event.preventDefault();
                const pasteData = (event.clipboardData || window.clipboardData).getData('text');
                const cleaned = pasteData.replace(/\D/g, '');
                let formattedNumber = cleaned;
                if (cleaned.startsWith('380')) {
                    formattedNumber = '+38' + cleaned.slice(2);
                } else if (cleaned.startsWith('0')) {
                    formattedNumber = '+38' + cleaned;
                } else if (!cleaned.startsWith('38')) {
                    formattedNumber = '+38' + cleaned;
                }
                mask.value = formattedNumber;
                validatePhoneNumber();
            });

            const isPhoneNumberValid = () => {
                const unmaskedValue = mask.unmaskedValue;
                return unmaskedValue.startsWith('380') && unmaskedValue.length === 12 && unmaskedValue[2] === '0';
            };

            const validatePhoneNumber = () => {
                // Visual state on input
                if (isPhoneNumberValid()) {
                    mobile_input.classList.remove('incomplete-phone');
                    mobile_input.classList.add('complete-phone');
                } else {
                    mobile_input.classList.remove('complete-phone');
                    if (isBlurInput) {
                        mobile_input.classList.add('incomplete-phone');
                    } else {
                        mobile_input.classList.remove('incomplete-phone');
                    }
                }

                // Woo wrapper handling if present
                const fieldWrapper = mobile_input.closest('p.form-row') || mobile_input.closest('.custom-register-form-label') || mobile_input.parentElement;

                // Remove any prior custom notices next to this input (all occurrences)
                const nodesToRemove = [];
                if (fieldWrapper) {
                    nodesToRemove.push(...fieldWrapper.querySelectorAll('.phone-validate'));
                }
                if (mobile_input.parentElement) {
                    nodesToRemove.push(...mobile_input.parentElement.querySelectorAll('.phone-validate'));
                }
                if (mobile_input.nextElementSibling && mobile_input.nextElementSibling.classList && mobile_input.nextElementSibling.classList.contains('phone-validate')) {
                    nodesToRemove.push(mobile_input.nextElementSibling);
                }
                // Deduplicate and remove
                Array.from(new Set(nodesToRemove)).forEach(function(node){ node.remove(); });

                // Append validation message (if invalid after blur)
                if (!isPhoneNumberValid() && isBlurInput) {
                    const isWooRow = !!(fieldWrapper && fieldWrapper.classList && fieldWrapper.classList.contains('form-row'));
                    const msgId = (mobile_input.id || 'ceit_phone') + '_error';
                    const msg = document.createElement('div');
                    msg.className = 'phone-validate';
                    msg.id = msgId;
                    // Visuals are handled via CSS (.phone-validate)
                    msg.setAttribute('role', 'status');
                    msg.setAttribute('aria-live', 'polite');
                    msg.textContent = (ceit_scr_ajax && ceit_scr_ajax.strings && ceit_scr_ajax.strings.invalid_phone_format)
                        ? ceit_scr_ajax.strings.invalid_phone_format
                        : 'The phone number must be in the format +38 (0XX) XXX-XX-XXX';
                    if (isWooRow) {
                        const wrapperForMsg = (fieldWrapper.querySelector('.woocommerce-input-wrapper') || fieldWrapper);
                        wrapperForMsg.appendChild(msg);
                    } else {
                        mobile_input.insertAdjacentElement('afterend', msg);
                    }
                    mobile_input.setAttribute('aria-invalid', 'true');
                    mobile_input.setAttribute('aria-describedby', msgId);
                } else {
                    mobile_input.removeAttribute('aria-invalid');
                    mobile_input.removeAttribute('aria-describedby');
                }

                // Toggle Woo classes only if it's a checkout row
                if (fieldWrapper && fieldWrapper.classList.contains('form-row')) {
                    fieldWrapper.classList.toggle('woocommerce-validated', isPhoneNumberValid());
                    if (isBlurInput) {
                        fieldWrapper.classList.toggle('woocommerce-invalid', !isPhoneNumberValid());
                    } else {
                        fieldWrapper.classList.remove('woocommerce-invalid');
                    }
                }

                // Avoid triggering native tooltip (no reportValidity)
            };

            mobile_input.addEventListener('input', validatePhoneNumber);
            mobile_input.addEventListener('change', validatePhoneNumber);
            mobile_input.addEventListener('blur', () => {
                isBlurInput = true;
                validatePhoneNumber();
            });

            // Initial state
            validatePhoneNumber();
        });
    }

    // Initialize on load and after checkout fragments update
    ceit_initPhoneMask();
    jQuery(document.body).on('updated_checkout', function () {
        ceit_initPhoneMask();
    });

    // Email validation for all email inputs (checkout + plugin forms)
    function ceit_initEmailValidation() {
        const inputs = Array.from(document.querySelectorAll('#billing_email, .custom-register-form input[name="email"]'));
        if (!inputs.length) return;

        inputs.forEach((email_input) => {
            // Ensure consistent class for styling hooks if needed
            if (!email_input.classList.contains('email-validate-input')) {
                email_input.classList.add('email-validate-input');
            }

            // Prevent double init
            if (email_input.dataset.ceitEmailInit === '1') return;
            email_input.dataset.ceitEmailInit = '1';

            let isBlur = false;

            const isEmailValid = () => {
                const value = (email_input.value || '').trim();
                if (!value) return false;
                // Basic RFC5322-inspired check, not overly strict
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
                return re.test(value);
            };

            const validateEmail = () => {
                // Visual state on input
                if (isEmailValid()) {
                    email_input.classList.remove('incomplete-email');
                    email_input.classList.add('complete-email');
                } else {
                    email_input.classList.remove('complete-email');
                    if (isBlur) {
                        email_input.classList.add('incomplete-email');
                    } else {
                        email_input.classList.remove('incomplete-email');
                    }
                }

                // Determine wrapper: WooCommerce form-row, custom label wrapper, or parent
                const fieldWrapper = email_input.closest('p.form-row') || email_input.closest('.custom-register-form-label') || email_input.parentElement;

                // Remove prior custom notices
                const nodesToRemove = [];
                if (fieldWrapper) nodesToRemove.push(...fieldWrapper.querySelectorAll('.email-validate-msg'));
                if (email_input.parentElement) nodesToRemove.push(...email_input.parentElement.querySelectorAll('.email-validate-msg'));
                if (email_input.nextElementSibling && email_input.nextElementSibling.classList && email_input.nextElementSibling.classList.contains('email-validate-msg')) {
                    nodesToRemove.push(email_input.nextElementSibling);
                }
                Array.from(new Set(nodesToRemove)).forEach(function (node) { node.remove(); });

                // Append validation message near the field (no native tooltip)
                if (!isEmailValid() && isBlur) {
                    const isWooRow = !!(fieldWrapper && fieldWrapper.classList && fieldWrapper.classList.contains('form-row'));
                    const msgId = (email_input.id || 'ceit_email') + '_error';
                    const msg = document.createElement('div');
                    msg.className = 'email-validate-msg';
                    msg.id = msgId;
                    // Visuals are handled via CSS (.email-validate-msg)
                    msg.setAttribute('role', 'status');
                    msg.setAttribute('aria-live', 'polite');
                    msg.textContent = (ceit_scr_ajax && ceit_scr_ajax.strings && ceit_scr_ajax.strings.invalid_email)
                        ? ceit_scr_ajax.strings.invalid_email
                        : 'Please enter a valid email address.';
                    if (isWooRow) {
                        const wrapperForMsg = (fieldWrapper.querySelector('.woocommerce-input-wrapper') || fieldWrapper);
                        wrapperForMsg.appendChild(msg);
                    } else {
                        email_input.insertAdjacentElement('afterend', msg);
                    }
                    email_input.setAttribute('aria-invalid', 'true');
                    email_input.setAttribute('aria-describedby', msgId);
                } else {
                    email_input.removeAttribute('aria-invalid');
                    email_input.removeAttribute('aria-describedby');
                }

                // Toggle Woo classes only if it's a checkout row
                if (fieldWrapper && fieldWrapper.classList.contains('form-row')) {
                    fieldWrapper.classList.toggle('woocommerce-validated', isEmailValid());
                    if (isBlur) {
                        fieldWrapper.classList.toggle('woocommerce-invalid', !isEmailValid());
                    } else {
                        fieldWrapper.classList.remove('woocommerce-invalid');
                    }
                }

                // Avoid native tooltip (no reportValidity)
            };

            email_input.addEventListener('input', validateEmail);
            email_input.addEventListener('change', validateEmail);
            email_input.addEventListener('blur', () => { isBlur = true; validateEmail(); });

            // Initial state
            validateEmail();
        });
    }

    // Initialize email validation and re-run on checkout refresh
    ceit_initEmailValidation();
    jQuery(document.body).on('updated_checkout', function () {
        ceit_initEmailValidation();
    });

    // Ensure wrapper gets invalid state on checkout errors if phone invalid
    jQuery(document.body).off('checkout_error.ceitPhone').on('checkout_error.ceitPhone', function () {
        const $billingPhone = jQuery('#billing_phone');
        const $billingPhoneField = jQuery('p#billing_phone_field');
        if ($billingPhone.length && $billingPhoneField.length) {
            const value = ($billingPhone.val() || '').replace(/\D/g, '');
            const isValid = value.startsWith('380') && value.length === 12 && value[2] === '0';
            if (!isValid) {
                $billingPhoneField.removeClass('woocommerce-validated').addClass('woocommerce-invalid');
            }
        }
    });
});