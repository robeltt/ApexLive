const ProfilePage = {
    ROLES: { user: 'Fan', steward: 'Steward', admin: 'Admin' },

    init() {
        Api.loadSession()
            .done(() => {
                if (!Api.user) {
                    window.location.replace('/login');
                    return;
                }
                this.render(Api.user);
                this.bindForms();
                $(window).on('hashchange', () => this.showView(true));
                this.showView(false);
            })
            .fail((xhr) => $('#page-status').text(Api.errorMessage(xhr)));
    },

    render(user) {
        const since = new Date(user.created_at.replace(' ', 'T') + 'Z');
        $('#account-username').text(user.username);
        $('#account-email').text(user.email);
        $('#account-role').text(this.ROLES[user.role]);
        $('#account-since')
            .attr('datetime', since.toISOString())
            .text(since.toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' }));
        $('#page-status').text('Your account details.');
        $('#profile').prop('hidden', false);
    },

    showView(moveFocus) {
        const name = window.location.hash.slice(1);
        const view = ['email', 'password'].includes(name) ? name : 'details';

        $('#details-view, #email-view, #password-view').prop('hidden', true);
        $('#' + view + '-view').prop('hidden', false);

        if (view !== 'details') {
            const $form = $('#' + view + '-form');
            $form[0].reset();
            Form.clearErrors($form);
            $('#profile-message').prop('hidden', true);
            if (moveFocus) {
                $form.find('input').first().trigger('focus');
            }
        }
    },

    finish(text) {
        $('#profile-message').text(text).prop('hidden', false);
        window.location.hash = '';
    },

    bindForms() {
        this.bind($('#email-form'), ['email'], (values) => Api.put('/auth/email', {
            email: $.trim(values.email),
            current_password: values.current_password
        }), (response) => {
            this.render(response.data.user);
            this.finish('Your email address is changed.');
        });

        this.bind($('#password-form'), [], (values) => Api.put('/auth/password', {
            current_password: values.current_password,
            new_password: values.new_password
        }), () => this.finish('Your password is changed.'));
    },

    passwordErrors(values) {
        const errors = {};
        if (values.new_password && !Rules.password.pattern.test(values.new_password)) {
            errors.new_password = Rules.password.message;
        }
        if (values.new_password_confirm && values.new_password_confirm !== values.new_password) {
            errors.new_password_confirm = 'The passwords do not match.';
        }
        return errors;
    },

    bind($form, rules, send, succeed) {
        $form.on('submit', (event) => {
            event.preventDefault();
            const values = Form.values($form);
            const errors = Object.assign(Form.validate($form, rules), this.passwordErrors(values));
            if (!$.isEmptyObject(errors)) {
                Form.showErrors($form, errors);
                return;
            }

            Form.clearErrors($form);
            Form.setBusy($form, true);
            send(values)
                .done(succeed)
                .fail((xhr) => {
                    if (xhr.status === 401) {
                        window.location.href = '/login';
                        return;
                    }
                    $form.find('[name="current_password"]').val('');
                    Form.showErrors($form, Api.errorDetails(xhr));
                    Form.showMessage($form, Api.errorMessage(xhr), 'error');
                })
                .always(() => Form.setBusy($form, false));
        });
    }
};

$(function () {
    ProfilePage.init();
});
