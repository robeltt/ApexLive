const Rules = {
    username: {
        pattern: /^[A-Za-z0-9_]{3,30}$/,
        message: 'Use 3 to 30 letters, digits or underscores.'
    },
    email: {
        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        message: 'Must be a valid email address.'
    },
    password: {
        pattern: /^(?=.*[A-Za-z])(?=.*\d).{8,72}$/,
        message: 'Use 8 to 72 characters with at least one letter and one digit.'
    }
};

const Form = {
    values($form) {
        const values = {};
        $.each($form.serializeArray(), function (index, field) {
            values[field.name] = field.value;
        });
        return values;
    },

    validate($form, ruleNames) {
        const values = this.values($form);
        const errors = {};

        $form.find('[required]').each(function () {
            if ($.trim($(this).val()) === '') {
                errors[this.name] = 'This field is required.';
            }
        });

        $.each(ruleNames, function (index, name) {
            const value = $.trim(values[name] || '');
            if (!errors[name] && value !== '' && !Rules[name].pattern.test(value)) {
                errors[name] = Rules[name].message;
            }
        });

        return errors;
    },

    showErrors($form, errors) {
        this.clearErrors($form);
        $.each(errors, function (name, message) {
            $form.find('[name="' + name + '"]').attr('aria-invalid', 'true');
            $form.find('#' + name + '-error, [data-error="' + name + '"]').text(message);
        });
        $form.find('[aria-invalid="true"]').first().trigger('focus');
    },

    clearErrors($form) {
        $form.find('[aria-invalid]').removeAttr('aria-invalid');
        $form.find('.field-error').text('');
        $form.find('.form-message').text('').removeClass('is-error is-success').prop('hidden', true);
    },

    showMessage($form, message, type) {
        $form.find('.form-message')
            .text(message)
            .removeClass('is-error is-success')
            .addClass(type === 'success' ? 'is-success' : 'is-error')
            .prop('hidden', false);
    },

    setBusy($form, busy) {
        $form.find('[type="submit"]').prop('disabled', busy).toggleClass('is-busy', busy);
    }
};
