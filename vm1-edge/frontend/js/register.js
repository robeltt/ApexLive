const RegisterPage = {
    init() {
        this.$form = $('#register-form');

        Api.loadSession().done(() => {
            if (Api.user) {
                window.location.replace('/dashboard');
            }
        });

        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.submit();
        });
    },

    submit() {
        const $form = this.$form;
        const values = Form.values($form);
        const errors = Form.validate($form, ['username', 'email', 'password']);

        if (!errors.password_confirm && values.password_confirm !== values.password) {
            errors.password_confirm = 'The passwords do not match.';
        }
        if (!$.isEmptyObject(errors)) {
            Form.showErrors($form, errors);
            return;
        }

        Form.clearErrors($form);
        Form.setBusy($form, true);

        Api.loadSession().always(() => {
            Api.post('/auth/register', {
                username: $.trim(values.username),
                email: $.trim(values.email),
                password: values.password
            })
                .done(() => {
                    Form.showMessage($form, 'Account created! Taking you to your dashboard…', 'success');
                    setTimeout(() => {
                        window.location.href = '/dashboard';
                    }, 1200);
                })
                .fail((xhr) => {
                    Form.showErrors($form, Api.errorDetails(xhr));
                    Form.showMessage($form, Api.errorMessage(xhr), 'error');
                    Form.setBusy($form, false);
                });
        });
    }
};

$(function () {
    RegisterPage.init();
});
