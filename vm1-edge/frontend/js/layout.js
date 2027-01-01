const Layout = {
    init() {
        this.markCurrentPage();
        this.bindThemeToggle();
        this.bindMenuToggle();
        this.bindLogout();

        Api.loadSession()
            .done(() => this.showUser(Api.user))
            .fail(() => this.showUser(null));
    },

    markCurrentPage() {
        const path = window.location.pathname.replace(/\.html$/, '').replace(/\/index$/, '/');
        $('.nav-links a').each(function () {
            if ($(this).attr('href') === path) {
                $(this).attr('aria-current', 'page');
            }
        });
    },

    bindThemeToggle() {
        const $root = $(document.documentElement);
        const $button = $('#theme-toggle');

        const updateLabel = () => {
            const dark = $root.attr('data-theme') === 'dark';
            $button.attr('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
            $button.find('.theme-icon').text(dark ? '☀' : '☾');
        };

        $button.on('click', () => {
            const next = $root.attr('data-theme') === 'dark' ? 'light' : 'dark';
            $root.attr('data-theme', next);
            localStorage.setItem('apexlive-theme', next);
            updateLabel();
        });

        updateLabel();
    },

    bindMenuToggle() {
        $('.nav-toggle').on('click', function () {
            const open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', String(open));
            $('#site-nav').toggleClass('is-open', open);
        });
    },

    bindLogout() {
        $('#logout').on('click', () => {
            Api.post('/auth/logout').always(() => {
                window.location.href = '/';
            });
        });
    },

    showUser(user) {
        $('[data-guest]').prop('hidden', Boolean(user));
        $('[data-user]').prop('hidden', !user);
        $('.nav-user').text(user ? user.username : '');
        this.addAdminLink(user);
    },

    addAdminLink(user) {
        if (!user || (user.role !== 'admin' && user.role !== 'steward')) {
            return;
        }

        const href = user.role === 'admin' ? '/admin' : '/admin-races';
        const $link = $('<a>').attr('href', href).text('Admin');
        if (window.location.pathname.startsWith('/admin')) {
            $link.attr('aria-current', 'page');
        }
        $('.nav-links').append($('<li>').append($link));
    }
};

$(function () {
    Layout.init();
});