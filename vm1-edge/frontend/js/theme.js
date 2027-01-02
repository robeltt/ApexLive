(function () {
    const root = document.documentElement;
    const saved = localStorage.getItem('apexlive-theme');
    const prefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;
    root.setAttribute('data-theme', saved || (prefersLight ? 'light' : 'dark'));

    const wide = window.matchMedia('(min-width: 1101px)').matches;
    const admin = window.location.pathname.startsWith('/admin');
    const closed = localStorage.getItem('apexlive-nav') === 'closed';
    root.setAttribute('data-nav', wide && !admin && !closed ? 'open' : 'closed');
})();
