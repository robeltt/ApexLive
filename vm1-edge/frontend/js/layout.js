const Layout = {
    ROLE_KEY: 'apexlive-role',
    NAV_KEY: 'apexlive-nav',

    ICONS: {
        menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
        home: '<path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z"/>',
        dashboard: '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="11" width="8" height="10" rx="1"/><rect x="3" y="14" width="8" height="7" rx="1"/>',
        riders: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        races: '<path d="M5 21V4h13l-3 4 3 4H5"/>',
        standings: '<path d="M4 21v-7h5v7M9 21V6h6v15M15 21V11h5v10"/>',
        admin: '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        settings: '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        logout: '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
        light: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M5 19l1.4-1.4M17.6 6.4L19 5"/>',
        dark: '<path d="M20 14A8 8 0 1 1 10 4a6.5 6.5 0 0 0 10 10z"/>'
    },

    LINKS: [
        { href: '/', text: 'Home', icon: 'home' },
        { href: '/dashboard', text: 'Dashboard', icon: 'dashboard', show: 'user' },
        { href: '/riders', text: 'Riders', icon: 'riders', detail: '/rider' },
        { href: '/races', text: 'Races', icon: 'races', detail: '/race' },
        { href: '/standings', text: 'Standings', icon: 'standings' }
    ],

    NOTICE: 'This is a university project. Races, lap times and results are simulated. ApexLive is not connected to MotoGP, the teams or the riders. Names belong to their owners.',

    ROLES: { user: 'Fan', steward: 'Steward', admin: 'Admin' },

    init() {
        this.path = window.location.pathname.replace(/\.html$/, '').replace(/\/index$/, '/');
        this.buildMenu();
        this.buildAccount();
        this.buildFooter();
        this.bindTheme();
        this.bindToggle();
        this.showRole(sessionStorage.getItem(this.ROLE_KEY));

        Api.loadSession()
            .done(() => this.showUser(Api.user))
            .fail(() => this.showUser(null));
    },

    icon(name) {
        const svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + this.ICONS[name] + '</svg>';
        return $('<span>').addClass('nav-icon').attr('aria-hidden', 'true').html(svg);
    },

    fillItem($item, text, icon) {
        return $item.addClass('nav-item').attr('title', text).empty().append(
            this.icon(icon),
            $('<span>').addClass('nav-label').text(text)
        );
    },

    menuLink(link) {
        const $link = this.fillItem($('<a>').attr('href', link.href), link.text, link.icon);
        if (this.path === link.href || this.path === link.detail) {
            $link.attr('aria-current', 'page');
        }
        const $item = $('<li>').append($link);
        if (link.show) {
            $item.attr('data-' + link.show, '');
        }
        return $item;
    },

    buildMenu() {
        const $theme = $('<button>').attr({ type: 'button', id: 'theme-toggle' });

        $('.nav-links').empty().append(this.LINKS.map((link) => this.menuLink(link)));
        $('#theme-toggle').remove();
        $('.nav-auth').empty().append($('<li>').append($theme));
    },

    buildFooter() {
        $('.site-footer .container').empty().append(
            $('<p>').text('© 2027 ApexLive · Live motorcycle racing'),
            $('<p>').addClass('footer-note').text(this.NOTICE + ' ').append($('<a>').attr('href', '/photo-credits').text('Photo credits'))
        );
    },

    buildAccount() {
        const $settings = this.fillItem($('<a>').attr('href', '/profile'), 'Settings', 'settings');
        const $logout = this.fillItem($('<button>').attr({ type: 'button', id: 'logout' }), 'Log out', 'logout');
        if (this.path === '/profile') {
            $settings.attr('aria-current', 'page');
        }

        const $button = $('<button>')
            .addClass('profile-button')
            .attr({ type: 'button', 'aria-label': 'Your account', 'aria-expanded': 'false', 'aria-controls': 'profile-menu', 'data-user': '' })
            .append(this.icon('riders'));
        const $menu = $('<div>').addClass('profile-menu').attr('id', 'profile-menu').prop('hidden', true).append(
            $('<p>').addClass('profile-name'),
            $settings,
            $logout
        );
        const $account = $('<div>').addClass('account').append(
            $('<a>').addClass('btn btn-outline btn-small').attr({ href: '/login', 'data-guest': '' }).text('Log in'),
            $('<a>').addClass('btn btn-small register-link').attr({ href: '/register', 'data-guest': '' }).text('Register'),
            $button,
            $menu
        );
        $('.header-inner').append($account);

        const setOpen = (open) => {
            $menu.prop('hidden', !open);
            $button.attr('aria-expanded', String(open));
        };

        $button.on('click', () => setOpen($menu.prop('hidden')));
        $(document).on('click focusin', (event) => {
            if (!$account[0].contains(event.target)) {
                setOpen(false);
            }
        });
        $account.on('keydown', (event) => {
            if (event.key === 'Escape' && !$menu.prop('hidden')) {
                event.stopPropagation();
                setOpen(false);
                $button.trigger('focus');
            }
        });

        $logout.on('click', () => {
            Api.post('/auth/logout').always(() => {
                sessionStorage.removeItem(this.ROLE_KEY);
                window.location.href = '/';
            });
        });
    },

    bindTheme() {
        const $root = $(document.documentElement);
        const $button = $('#theme-toggle');

        const update = () => {
            const dark = $root.attr('data-theme') === 'dark';
            this.fillItem($button, dark ? 'Light theme' : 'Dark theme', dark ? 'light' : 'dark');
        };

        $button.on('click', () => {
            const next = $root.attr('data-theme') === 'dark' ? 'light' : 'dark';
            $root.attr('data-theme', next);
            localStorage.setItem('apexlive-theme', next);
            update();
        });

        update();
    },

    bindToggle() {
        const wide = window.matchMedia('(min-width: 1101px)');
        const phone = window.matchMedia('(max-width: 760px)');
        const admin = this.path.startsWith('/admin');
        const $root = $(document.documentElement);
        const $toggle = $('.nav-toggle').empty().append(this.icon('menu'));
        const isOpen = () => $root.attr('data-nav') === 'open';

        const setOpen = (open) => {
            $root.attr('data-nav', open ? 'open' : 'closed');
            $toggle.attr({ 'aria-expanded': String(open), 'aria-label': open ? 'Close menu' : 'Open menu' });
        };
        const reset = () => setOpen(wide.matches && !admin && localStorage.getItem(this.NAV_KEY) !== 'closed');

        $('<div>').addClass('nav-backdrop').appendTo('body').on('click', () => setOpen(false));

        $toggle.on('click', () => {
            setOpen(!isOpen());
            if (wide.matches && !admin) {
                localStorage.setItem(this.NAV_KEY, isOpen() ? 'open' : 'closed');
            }
        });
        $(document).on('keydown', (event) => {
            if (event.key === 'Escape' && isOpen() && !wide.matches) {
                setOpen(false);
                $toggle.trigger('focus');
            }
        });
        $(window).on('pageshow', (event) => {
            if (event.originalEvent.persisted) {
                reset();
            }
        });
        wide.addEventListener('change', reset);
        phone.addEventListener('change', reset);

        setOpen(isOpen());
    },

    showUser(user) {
        if (user) {
            sessionStorage.setItem(this.ROLE_KEY, user.role);
        } else {
            sessionStorage.removeItem(this.ROLE_KEY);
        }
        this.showRole(user ? user.role : null);
        if (user) {
            $('.profile-name').text(user.username).append($('<small>').text(this.ROLES[user.role]));
        }
    },

    showRole(role) {
        $('[data-guest]').prop('hidden', Boolean(role));
        $('[data-user]').prop('hidden', !role);

        $('#admin-link').remove();
        if (role === 'admin' || role === 'steward') {
            const href = role === 'admin' ? '/admin' : '/admin-races';
            const $item = this.menuLink({ href: href, text: 'Admin', icon: 'admin' }).attr('id', 'admin-link');
            if (this.path.startsWith('/admin')) {
                $item.find('a').attr('aria-current', 'page');
            }
            $('.nav-links').append($item);
        }
    }
};

$(function () {
    Layout.init();
});
