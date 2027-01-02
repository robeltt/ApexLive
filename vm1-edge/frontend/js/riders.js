const RidersPage = {
    STORAGE_KEY: 'apexlive-rider-filters',
    riders: [],
    favourites: [],
    user: null,
    timer: null,
    request: null,

    init() {
        this.$grid = $('#rider-grid');
        this.$count = $('#rider-count');
        this.$message = $('#page-message');

        $('#rider-filters').on('submit', (event) => {
            event.preventDefault();
            this.filtersChanged();
        });
        $('#rider-search').on('input', () => {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.filtersChanged(), 300);
        });
        $('#team-filter').on('change', () => this.filtersChanged());
        $('#only-favourites').on('change', () => this.render());
        this.$grid.on('click', '.fav-button', (event) => {
            this.toggleFavourite(Number($(event.currentTarget).closest('.rider-card').data('id')));
        });
        $(window).on('pageshow', (event) => {
            if (event.originalEvent.persisted && this.user) {
                this.refreshFavourites();
            }
        });

        $.when(Api.get('/teams'), Api.loadSession())
            .done((teamsResponse) => {
                this.user = Api.user;
                teamsResponse[0].data.forEach((team) => {
                    $('#team-filter').append($('<option>').val(team.id).text(team.name));
                });
                this.restoreFilters();
                $('#favourites-filter').prop('hidden', !this.user);
                if (this.user) {
                    Api.get('/me/favourites').done((response) => {
                        this.favourites = response.data;
                        this.load();
                    });
                } else {
                    this.load();
                }
            })
            .fail((xhr) => this.showError(Api.errorMessage(xhr)));
    },

    currentFilters() {
        return {
            q: $.trim($('#rider-search').val()),
            team: $('#team-filter').val()
        };
    },

    restoreFilters() {
        const url = new URLSearchParams(window.location.search);
        let saved = {};
        try {
            saved = JSON.parse(sessionStorage.getItem(this.STORAGE_KEY)) || {};
        } catch (error) {
            saved = {};
        }

        const q = url.has('q') ? url.get('q') : (saved.q || '');
        const team = url.has('team') ? url.get('team') : (saved.team || '');
        $('#rider-search').val(q);
        if ($('#team-filter option[value="' + team + '"]').length) {
            $('#team-filter').val(team);
        }
    },

    filtersChanged() {
        const filters = this.currentFilters();
        sessionStorage.setItem(this.STORAGE_KEY, JSON.stringify(filters));

        const params = new URLSearchParams();
        if (filters.q !== '') {
            params.set('q', filters.q);
        }
        if (filters.team !== '') {
            params.set('team', filters.team);
        }
        const query = params.toString();
        history.replaceState(null, '', '/riders' + (query ? '?' + query : ''));

        this.load();
    },

    load() {
        const filters = this.currentFilters();
        const params = {};
        if (filters.q !== '') {
            params.q = filters.q;
        }
        if (filters.team !== '') {
            params.team = filters.team;
        }

        if (this.request) {
            this.request.abort();
        }
        this.request = Api.get('/riders' + ($.isEmptyObject(params) ? '' : '?' + $.param(params)))
            .done((response) => {
                this.riders = response.data;
                this.render();
            })
            .fail((xhr) => {
                if (xhr.statusText !== 'abort') {
                    this.showError(Api.errorMessage(xhr));
                }
            });
    },

    refreshFavourites() {
        Api.get('/me/favourites').done((response) => {
            this.favourites = response.data;
            this.render();
        });
    },

    isFavourite(id) {
        return this.favourites.includes(id);
    },

    render() {
        const onlyFavourites = $('#only-favourites').is(':checked');
        const riders = this.riders.filter((rider) => !onlyFavourites || this.isFavourite(rider.id));

        this.$grid.empty();
        this.$count.text(riders.length === 1 ? '1 rider' : riders.length + ' riders');

        if (riders.length === 0) {
            this.$grid.append($('<p>').addClass('status-message').text(onlyFavourites ? 'You have no favourites that match these filters.' : 'No riders match these filters.'));
            return;
        }

        riders.forEach((rider) => this.$grid.append(this.card(rider)));
    },

    card(rider) {
        const favourite = this.isFavourite(rider.id);
        const $photo = $('<div>').addClass('rider-photo');
        if (rider.photo_url) {
            $photo.append($(document.createElement('img')).attr({ src: rider.photo_url, alt: rider.full_name, width: 400, height: 400, loading: 'lazy' }));
        } else {
            $photo.attr('aria-hidden', 'true').text(rider.number);
        }

        return $('<article>')
            .addClass('rider-card')
            .toggleClass('is-favourite', favourite)
            .attr('data-id', rider.id)
            .css('--team-color', rider.team.color)
            .append(
                $photo,
                $('<button>')
                    .attr({
                        type: 'button',
                        'aria-pressed': String(favourite),
                        'aria-label': (favourite ? 'Remove ' : 'Add ') + rider.full_name + (favourite ? ' from favourites' : ' to favourites')
                    })
                    .addClass('fav-button')
                    .text(favourite ? '♥' : '♡'),
                $('<div>').addClass('rider-card-body').append(
                    $('<h3>').append(
                        $('<span>').addClass('rider-number').text(rider.number),
                        $('<a>').attr('href', '/rider?id=' + rider.id).text(rider.full_name)
                    ),
                    $('<p>').addClass('rider-meta').append(
                        $('<span>').text(rider.team.name),
                        $('<span>').addClass('rider-flag').attr('title', 'Nationality').text(rider.nationality)
                    )
                )
            );
    },

    toggleFavourite(id) {
        if (!this.user) {
            window.location.href = '/login';
            return;
        }

        const adding = !this.isFavourite(id);
        const request = adding
            ? Api.post('/me/favourites', { rider_id: id })
            : Api.remove('/me/favourites/' + id);

        this.favourites = adding ? this.favourites.concat(id) : this.favourites.filter((riderId) => riderId !== id);
        this.render();

        request.fail((xhr) => {
            this.favourites = adding ? this.favourites.filter((riderId) => riderId !== id) : this.favourites.concat(id);
            this.render();
            this.showError(Api.errorMessage(xhr));
        });
    },

    showError(text) {
        this.$message.text(text).addClass('is-error').prop('hidden', false);
    }
};

$(function () {
    RidersPage.init();
});
