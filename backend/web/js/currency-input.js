/**
 * currency-input.js
 * Logic for handling specialized currency inputs with a standard, robust, and clean behavior.
 * Handles focus synchronization, select-on-focus, typing validation, max caps on blur, and formats on blur.
 */

const CurrencyInput = {
    lastVal: {},

    /**
     * Initializes a currency input field.
     * @param {string|HTMLElement|jQuery} selector - The jQuery selector or element to bind.
     * @param {Object} options - Configuration options (max, onChange).
     */
    init: function(selector, options = {}) {
        const self = this;
        const isString = typeof selector === 'string';

        // Helper to bind events dynamically based on selector type
        const bindEvent = (eventName, handler) => {
            if (isString) {
                $(document).on(eventName, selector, handler);
            } else {
                $(selector).on(eventName, handler);
            }
        };

        // 1. On Focus: Auto-select all text and sync cache
        bindEvent('focus', function() {
            const $input = $(this);
            const id = this.id || selector;
            const cacheKey = typeof id === 'string' ? id : (this.id || 'elem');
            
            // Sync cache with current DOM value on focus to prevent override issues
            self.lastVal[cacheKey] = $input.val() || '';

            setTimeout(() => {
                try {
                    $input[0].setSelectionRange(0, $input.val().length);
                } catch(e) {
                    $input[0].select();
                }
            }, 50);
        });

        // 2. On Input: Allow natural typing and backspacing, only limit decimal places to max 2
        bindEvent('input', function(e) {
            let val = $(this).val() || '';
            const id = this.id || selector;

            // Allow only numbers and a single decimal point
            val = val.replace(/[^0-9.]/g, '');

            // Restrict to only one decimal point
            const parts = val.split('.');
            if (parts.length > 2) {
                val = parts[0] + '.' + parts.slice(1).join('');
            }

            // Limit decimal part to maximum 2 digits while typing (no forced padding!)
            if (parts.length > 1) {
                const integerPart = parts[0];
                const decimalPart = parts[1].substring(0, 2);
                val = integerPart + '.' + decimalPart;
            }

            // Handle lone decimal point (e.g. typing '.' first starts as '0.')
            if (val === '.') {
                val = '0.';
            }

            // Enforce maximum cap in real-time while typing (instantly snaps to max allowed)
            let maxVal = typeof options.max === 'function' ? options.max() : options.max;
            if (maxVal !== undefined) {
                let parsed = parseFloat(val) || 0;
                if (parsed > maxVal) {
                    val = maxVal.toFixed(2);
                }
            }

            $(this).val(val);

            const cacheKey = typeof id === 'string' ? id : (this.id || 'elem');
            self.lastVal[cacheKey] = val;

            if (options.onChange) {
                options.onChange(val);
            }

            // Trigger change event to alert external listeners (such as Yii/POS custom handlers)
            $(this).trigger('change');
        });

        // 3. On Blur: Format the final input to a clean, standardized decimal representation (X.XX) and apply max cap
        bindEvent('blur', function() {
            let val = $(this).val() || '';
            let parsed = parseFloat(val);

            if (isNaN(parsed) || parsed < 0) {
                parsed = 0;
            }

            // Enforce maximum cap if specified (supports static value or dynamic callback function)
            let maxVal = typeof options.max === 'function' ? options.max() : options.max;
            if (maxVal !== undefined && parsed > maxVal) {
                parsed = maxVal;
            }

            const formatted = parsed.toFixed(2);
            $(this).val(formatted);

            const cacheKey = typeof (this.id || selector) === 'string' ? (this.id || selector) : (this.id || 'elem');
            self.lastVal[cacheKey] = formatted;

            if (options.onChange) {
                options.onChange(formatted);
            }
            
            $(this).trigger('change');
        });

        // 4. Initialization: Precargado con formato estándar para elementos existentes
        $(selector).each(function() {
            const id = this.id || selector;
            const cacheKey = typeof id === 'string' ? id : (this.id || 'elem');
            
            let currentVal = $(this).val() || '';
            let parsed = parseFloat(currentVal);
            
            if (isNaN(parsed)) {
                parsed = 0;
            }
            
            const formatted = parsed.toFixed(2);
            $(this).val(formatted);
            self.lastVal[cacheKey] = formatted;
        });
    }
};
