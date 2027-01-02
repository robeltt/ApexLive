const RacePage = {
    STATUS_LABELS: { scheduled: 'Upcoming', live: 'Live', finished: 'Finished', cancelled: 'Cancelled' },
    race: null,
    entries: [],
    timer: null,
    REFRESH_MS: 3000,

    init() {
        const id = Number(new URLSearchParams(window.location.search).get('id'));
        if (!Number.isInteger(id) || id < 1) {
            this.showStatus('This race does not exist.');
            return;
        }

        Api.get('/races/' + id)
            .done((response) => {
                this.race = response.data.race;
                this.entries = response.data.entries;
                this.render();
                $(document).trigger('race:loaded', [this.race, this.entries]);
            })
            .fail((xhr) => this.showStatus(xhr.status === 404 || xhr.status === 400 ? 'This race does not exist.' : Api.errorMessage(xhr)));
    },

    showStatus(text) {
        $('#page-status').text(text).prop('hidden', false);
    },

    formatLap(seconds) {
        if (seconds === null || seconds === undefined) {
            return '—';
        }
        const minutes = Math.floor(seconds / 60);
        const rest = (seconds - minutes * 60).toFixed(3).padStart(6, '0');
        return minutes + ':' + rest;
    },

    riderCell(entry) {
        return $('<th>').attr('scope', 'row').append(
            $('<span>').addClass('rider-inline').append(
                $('<span>').addClass('rider-number').css('--team-color', entry.team_color).text(entry.number),
                $('<a>').attr('href', '/rider?id=' + entry.rider_id).text(entry.rider_name)
            )
        );
    },

    render() {
        const race = this.race;
        const start = new Date(race.scheduled_at);
        document.title = race.name + ' · ApexLive';

        const badgeClass = { live: 'badge-live', finished: 'badge-success', cancelled: 'badge-danger' }[race.status] || '';
        $('#race-status').empty().append($('<span>').addClass('badge').addClass(badgeClass).text(this.STATUS_LABELS[race.status]));
        $('#race-date').attr('datetime', race.scheduled_at).text(start.toLocaleString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
        $('#race-name').text(race.name);
        $('#race-track').text(race.track);
        $('#race-laps').text(race.laps);
        $('#race-riders').text(race.entry_count);

        if (race.status === 'scheduled') {
            $('#countdown-box').prop('hidden', false);
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        } else if (race.status === 'live') {
            $('#race-notice').text('This race is running right now. The results appear here when it finishes.').prop('hidden', false);
        } else if (race.status === 'cancelled') {
            $('#race-notice').text('This race was cancelled.').prop('hidden', false);
        }

        if (race.status === 'finished') {
            this.renderResults();
        } else {
            this.renderGrid();
        }

        if (race.status === 'scheduled' || race.status === 'live') {
            this.watchStatus();
        }

        $('#page-status').prop('hidden', true);
        $('#race-card, #race-details').prop('hidden', false);
    },

    watchStatus() {
        setTimeout(() => {
            Api.get('/races/' + this.race.id)
                .done((response) => {
                    if (response.data.race.status === this.race.status) {
                        this.watchStatus();
                    } else {
                        window.location.reload();
                    }
                })
                .fail(() => this.watchStatus());
        }, this.REFRESH_MS);
    },

    tick() {
        const seconds = Math.max(0, Math.floor((new Date(this.race.scheduled_at).getTime() - Date.now()) / 1000));
        if (seconds === 0) {
            clearInterval(this.timer);
            $('#race-countdown').text('Starting now');
            return;
        }
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const rest = seconds % 60;
        const parts = [];
        if (days > 0) {
            parts.push(days + 'd');
        }
        parts.push(hours + 'h', String(minutes).padStart(2, '0') + 'm', String(rest).padStart(2, '0') + 's');
        $('#race-countdown').text(parts.join(' '));
    },

    renderGrid() {
        const $body = $('#grid-rows').empty();
        if (this.entries.length === 0) {
            $body.append($('<tr>').append($('<td>').attr('colspan', 3).addClass('muted').text('The grid has not been set yet.')));
        }
        this.entries.forEach((entry) => {
            $body.append(
                $('<tr>').append(
                    $('<td>').text(entry.grid_pos ? 'P' + entry.grid_pos : '—'),
                    this.riderCell(entry),
                    $('<td>').text(entry.team_name)
                )
            );
        });
        $('#grid-block').prop('hidden', false);
    },

    renderResults() {
        const $body = $('#result-rows').empty();
        const winnerTime = this.entries.length ? this.entries[0].total_time : null;
        const laps = this.entries.map((entry) => entry.best_lap).filter((lap) => lap !== null);
        const fastest = laps.length ? Math.min(...laps) : null;

        this.entries.forEach((entry) => {
            let time = '—';
            if (entry.total_time !== null) {
                time = entry.final_pos === 1 || winnerTime === null ? this.formatLap(entry.total_time) : '+' + (entry.total_time - winnerTime).toFixed(3);
            }
            const isFastest = fastest !== null && entry.best_lap === fastest;

            $body.append(
                $('<tr>').toggleClass('is-podium', entry.final_pos !== null && entry.final_pos <= 3).append(
                    $('<td>').addClass('pos').text(entry.final_pos ? entry.final_pos : 'DNF'),
                    this.riderCell(entry),
                    $('<td>').text(entry.team_name),
                    $('<td>').text(entry.grid_pos ? 'P' + entry.grid_pos : '—'),
                    $('<td>').text(time),
                    $('<td>').toggleClass('is-best', isFastest).text(this.formatLap(entry.best_lap) + (isFastest ? ' ⚡' : '')),
                    $('<td>').text(entry.points)
                )
            );
        });

        $('#fastest-note').text(fastest !== null ? 'Fastest lap: ' + this.formatLap(fastest) + ' (marked with ⚡).' : '');
        $('#print-link').attr('href', '/api/races/' + this.race.id + '/results/print');
        $('#results-block').prop('hidden', false);
    }
};

$(function () {
    RacePage.init();
});
