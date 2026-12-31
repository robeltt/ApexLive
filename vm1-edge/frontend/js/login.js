const LoginPage = {
    widgetId: null,

    init() {
        this.$form = $('#login-form');

        $(document).on('session:ready', (event, user) => {
            if (user) {
                window.location.replace('/');
            }
        });

        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.submit();
        });
    },

    submit() {
        const $form = this.$form;
        const errors = Form.validate($form, []);

        if (!$.isEmptyObject(errors)) {
            Form.showErrors($form, errors);
            return;
        }

        const values = Form.values($form);
        const payload = {
            username: $.trim(values.username),
            password: values.password,
            remember: values.remember === '1'
        };
        if (this.widgetId !== null) {
            payload.captcha = turnstile.getResponse(this.widgetId) || '';
        }

        Form.clearErrors($form);
        Form.setBusy($form, true);

        Api.loadSession().always(() => {
            Api.post('/auth/login', payload)
                .done(() => {
                    window.location.href = '/';
                })
                .fail((xhr) => {
                    const details = Api.errorDetails(xhr);
                    if (details.captcha) {
                        this.showCaptcha();
                    }
                    $form.find('[name="password"]').val('');
                    Form.showErrors($form, details);
                    Form.showMessage($form, Api.errorMessage(xhr), 'error');
                    Form.setBusy($form, false);
                });
        });
    },

    showCaptcha() {
        if (this.widgetId !== null) {
            turnstile.reset(this.widgetId);
            return;
        }

        Api.get('/auth/captcha').done((response) => {
            this.loadTurnstile().done(() => {
                $('#captcha-box').prop('hidden', false);
                this.widgetId = turnstile.render('#captcha-widget', {
                    sitekey: response.data.site_key,
                    theme: $(document.documentElement).attr('data-theme') === 'light' ? 'light' : 'dark'
                });
            });
        });
    },

    loadTurnstile() {
        return $.ajax({
            url: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
            dataType: 'script',
            cache: true
        });
    }
};

$(function () {
    LoginPage.init();
});