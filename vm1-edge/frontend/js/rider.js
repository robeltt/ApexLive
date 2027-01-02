const RiderPage = {
    rider: null,
    results: [],
    favourite: false,
    user: null,
    chart: null,

    init() {
        const id = Number(new URLSearchParams(window.location.search).get('id'));
        if (!Number.isInteger(id) || id < 1) {
            this.showStatus('This rider does not exist.');
            return;
        }

        $('#fav-button').on('click', () => this.toggleFavourite());
        $('#lap-race').on('change', () => this.loadLaps());
        $(window).on('pageshow', (event) => {
            if (event.originalEvent.persisted && this.user && this.rider) {
                this.refreshFavourite();
            }
        });

        $.when(Api.get('/riders/' + id + '/profile'), Api.loadSession())
            .done((profileResponse) => {
                const profile = profileResponse[0].data;
                this.user = Api.user;
                this.rider = profile.rider;
                this.results = profile.results;
                this.renderHero();
                this.renderStats(profile.stats);
                this.renderResults();
                this.renderPersonalBests(profile.personal_bests);
                this.setupLaps();
                if (this.user) {
                    this.refreshFavourite();
                }
            })
            .fail((xhr) => this.showStatus(xhr.status === 404 || xhr.status === 400 ? 'This rider does not exist.' : Api.errorMessage(xhr)));
    },

    refreshFavourite() {
        Api.get('/me/favourites').done((response) => {
            this.favourite = response.data.includes(this.rider.id);
            this.renderFavourite();
        });
    },

    formatLap(seconds) {
        if (seconds === null || seconds === undefined) {
            return '—';
        }
        const minutes = Math.floor(seconds / 60);
        const rest = (seconds - minutes * 60).toFixed(3).padStart(6, '0');
        return minutes + ':' + rest;
    },

    formatDate(iso) {
        return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
    },

    showStatus(text) {
        $('#page-status').text(text).prop('hidden', false);
    },

    renderHero() {
        const rider = this.rider;
        document.title = rider.full_name + ' · ApexLive';

        const $photo = $('#rider-photo').empty();
        if (rider.photo_url) {
            $photo.append($(document.createElement('img')).addClass('photo').attr({ src: rider.photo_url, alt: rider.full_name, width: 400, height: 400 }));
        } else {
            $photo.attr('aria-hidden', 'true').text(rider.number);
        }

        $('#rider-card').css('--team-color', rider.team.color);
        $('#rider-number').text(rider.number);
        $('#rider-team').text(rider.team.name);
        $('#rider-first').text(rider.first_name);
        $('#rider-last').text(rider.last_name);
        $('#rider-nation').text(rider.nationality);
        $('#rider-maker').text(rider.team.maker);
        if (rider.birth_date) {
            $('#rider-born').attr('datetime', rider.birth_date).text(this.formatDate(rider.birth_date));
        } else {
            $('#rider-born').text('—');
        }

        this.renderFavourite();
        $('#page-status').prop('hidden', true);
        $('#rider-card, #rider-details').prop('hidden', false);
    },

    renderFavourite() {
        const name = this.rider.full_name;
        $('#fav-button')
            .attr('aria-pressed', String(this.favourite))
            .attr('aria-label', this.favourite ? 'Remove ' + name + ' from favourites' : 'Add ' + name + ' to favourites')
            .text(this.favourite ? '♥' : '♡');
    },

    renderStats(stats) {
        $('#stat-position').text(stats.position ? 'P' + stats.position : '—');
        $('#stat-points').text(stats.points);
        $('#stat-races').text(stats.races);
        $('#stat-wins').text(stats.wins);
        $('#stat-podiums').text(stats.podiums);
        $('#stat-best').text(this.formatLap(stats.best_lap));
    },

    emptyRow($body, columns, text) {
        $body.append($('<tr>').append($('<td>').attr('colspan', columns).addClass('muted').text(text)));
    },

    renderResults() {
        const $body = $('#result-rows').empty();
        if (this.results.length === 0) {
            this.emptyRow($body, 6, 'No finished races yet.');
            return;
        }

        this.results.forEach((result) => {
            $body.append(
                $('<tr>').append(
                    $('<th>').attr('scope', 'row').append($('<a>').attr('href', '/race?id=' + result.race_id).text(result.race_name)),
                    $('<td>').append($('<time>').attr('datetime', result.scheduled_at).text(this.formatDate(result.scheduled_at))),
                    $('<td>').text(result.grid_pos ? 'P' + result.grid_pos : '—'),
                    $('<td>').text(result.final_pos ? 'P' + result.final_pos : 'DNF'),
                    $('<td>').text(result.points),
                    $('<td>').text(this.formatLap(result.best_lap))
                )
            );
        });
    },

    renderPersonalBests(bests) {
        const $body = $('#pb-rows').empty();
        if (bests.length === 0) {
            this.emptyRow($body, 3, 'No personal bests logged yet.');
            return;
        }

        bests.forEach((best) => {
            $body.append(
                $('<tr>').append(
                    $('<th>').attr('scope', 'row').append($('<a>').attr('href', '/race?id=' + best.race_id).text(best.race_name)),
                    $('<td>').text(best.lap),
                    $('<td>').text(this.formatLap(best.lap_time))
                )
            );
        });
    },

    setupLaps() {
        if (this.results.length === 0) {
            $('#laps-empty').prop('hidden', false);
            return;
        }

        const $select = $('#lap-race').empty();
        this.results.forEach((result) => {
            $select.append($('<option>').val(result.race_id).text(result.race_name + ' · ' + this.formatDate(result.scheduled_at)));
        });
        $('#laps-content').prop('hidden', false);
        this.loadLaps();
    },

    loadLaps() {
        const raceId = $('#lap-race').val();
        const raceName = $('#lap-race option:selected').text();

        Api.get('/riders/' + this.rider.id + '/laps?race=' + encodeURIComponent(raceId))
            .done((response) => {
                this.renderLapTable(response.data, raceName);
                this.renderChart(response.data);
            })
            .fail((xhr) => $('#page-message').text(Api.errorMessage(xhr)).addClass('is-error').prop('hidden', false));
    },

    renderLapTable(laps, raceName) {
        const $body = $('#lap-rows').empty();
        $('#lap-caption').text('Lap times · ' + raceName);
        if (laps.length === 0) {
            this.emptyRow($body, 6, 'No laps were recorded in this race.');
            return;
        }

        laps.forEach((lap) => {
            $body.append(
                $('<tr>').append(
                    $('<th>').attr('scope', 'row').text(lap.lap),
                    $('<td>').toggleClass('is-best', lap.is_personal_best).text(this.formatLap(lap.lap_time) + (lap.is_personal_best ? ' PB' : '')),
                    $('<td>').text(lap.sector1 !== null ? lap.sector1.toFixed(3) : '—'),
                    $('<td>').text(lap.sector2 !== null ? lap.sector2.toFixed(3) : '—'),
                    $('<td>').text(lap.sector3 !== null ? lap.sector3.toFixed(3) : '—'),
                    $('<td>').text(lap.gap_to_best === 0 ? 'Best' : '+' + lap.gap_to_best.toFixed(3))
                )
            );
        });
    },

    renderChart(laps) {
        if (typeof Chart === 'undefined') {
            return;
        }

        const styles = getComputedStyle(document.documentElement);
        const muted = $.trim(styles.getPropertyValue('--text-muted'));
        const grid = $.trim(styles.getPropertyValue('--border'));
        const best = $.trim(styles.getPropertyValue('--success'));
        const color = this.rider.team.color;

        if (this.chart) {
            this.chart.destroy();
        }

        this.chart = new Chart(document.getElementById('lap-chart'), {
            type: 'line',
            data: {
                labels: laps.map((lap) => 'Lap ' + lap.lap),
                datasets: [{
                    label: 'Lap time',
                    data: laps.map((lap) => lap.lap_time),
                    borderColor: color,
                    backgroundColor: color,
                    tension: 0.25,
                    pointRadius: laps.map((lap) => (lap.is_personal_best ? 6 : 3)),
                    pointBackgroundColor: laps.map((lap) => (lap.is_personal_best ? best : color))
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => this.formatLap(context.parsed.y) + (laps[context.dataIndex].is_personal_best ? ' (personal best)' : '')
                        }
                    }
                },
                scales: {
                    x: { ticks: { color: muted }, grid: { color: grid } },
                    y: { ticks: { color: muted, callback: (value) => this.formatLap(value) }, grid: { color: grid } }
                }
            }
        });
    },

    toggleFavourite() {
        if (!this.user) {
            window.location.href = '/login';
            return;
        }

        const adding = !this.favourite;
        const request = adding
            ? Api.post('/me/favourites', { rider_id: this.rider.id })
            : Api.remove('/me/favourites/' + this.rider.id);

        this.favourite = adding;
        this.renderFavourite();

        request.fail((xhr) => {
            this.favourite = !adding;
            this.renderFavourite();
            $('#page-message').text(Api.errorMessage(xhr)).addClass('is-error').prop('hidden', false);
        });
    }
};

$(function () {
    RiderPage.init();
});
