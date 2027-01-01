const AdminPage = {
    STAFF: ['admin', 'steward'],
    ADMIN: ['admin'],

    ready(roles, onReady) {
        Api.loadSession().always(() => {
            const user = Api.user;
            if (!user) {
                window.location.replace('/login');
                return;
            }
            if (!roles.includes(user.role)) {
                if (user.role === 'steward') {
                    window.location.replace('/admin-races');
                    return;
                }
                $('#admin-denied').prop('hidden', false);
                return;
            }

            this.setupSidebar(user);
            $('#admin-app').prop('hidden', false);
            onReady(user);
        });
    },

    setupSidebar(user) {
        $('[data-admin-only]').prop('hidden', user.role !== 'admin');

        const path = window.location.pathname.replace(/\.html$/, '');
        $('.admin-menu a').each(function () {
            if ($(this).attr('href') === path) {
                $(this).attr('aria-current', 'page');
            }
        });
    },

    formatDateTime(iso) {
        if (!iso) {
            return '—';
        }
        return new Date(iso).toLocaleString(undefined, {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    relativeTime(iso) {
        const minutes = Math.round((new Date(iso).getTime() - Date.now()) / 60000);
        const format = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });
        if (Math.abs(minutes) < 60) {
            return format.format(minutes, 'minute');
        }
        const hours = Math.round(minutes / 60);
        if (Math.abs(hours) < 48) {
            return format.format(hours, 'hour');
        }
        return format.format(Math.round(hours / 24), 'day');
    },

    showMessage($element, text, isError) {
        $element
            .text(text)
            .toggleClass('is-error', Boolean(isError))
            .toggleClass('is-success', !isError)
            .prop('hidden', false);
    },

    numberBadge(number, color) {
        return $('<span>').addClass('rider-number').css('background', color).text(number);
    }
};