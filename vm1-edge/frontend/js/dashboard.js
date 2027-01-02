const Dashboard = {
    UPCOMING_LIMIT: 5,
    RESULTS_LIMIT: 3,
    timer: null,

    init() {
        Api.loadSession()
            .done(() => {
                if (!Api.user) {
                    window.location.replace('/login');
                    return;
                }
                $('#greeting').text('Welcome back, ' + Api.user.username + '. Everything you follow is here.');
                $('#dashboard').prop('hidden', false);
                this.load();
                $(window).on('pageshow', (event) => {
                    if (event.originalEvent.persisted) {
                        this.load();
                    }
                });
            })
            .fail((xhr) => $('#greeting').text(Api.errorMessage(xhr)));
    },

    fetch(path) {
        return Api.get(path).then(
            (response) => response.data,
            (xhr) => {
                $('#page-message').text(Api.errorMessage(xhr)).addClass('is-error').prop('hidden', false);
                return $.Deferred().resolve([]);
            }
        );
    },

    load() {
        $('#page-message').prop('hidden', true);

        $.when(this.fetch('/races'), this.fetch('/me/predictions')).done((races, predictions) => {
            this.renderRaces(races, predictions);
            this.renderPredictions(predictions);
        });
        $.when(this.fetch('/riders'), this.fetch('/me/favourites')).done((riders, favourites) => {
            this.renderFavourites(riders.filter((rider) => favourites.includes(rider.id)));
        });
    },

    formatDate(iso) {
        return new Date(iso).toLocaleString(undefined, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },

    isFuture(race) {
        return new Date(race.scheduled_at).getTime() > Date.now();
    },

    emptyItem(text, href, linkText) {
        const $item = $('<li>').addClass('status-message').text(text);
        if (href) {
            $item.append(' ', $('<a>').attr('href', href).text(linkText));
        }
        return $item;
    },

    renderRaces(races, predictions) {
        const predicted = predictions.map((prediction) => prediction.race.id);
        const live = races.filter((race) => race.status === 'live');
        const scheduled = races.filter((race) => race.status === 'scheduled').reverse();
        const upcoming = scheduled.filter((race) => this.isFuture(race)).concat(scheduled.filter((race) => !this.isFuture(race)));
        const finished = races.filter((race) => race.status === 'finished');

        this.renderNext(live[0] || upcoming[0] || null, predicted);
        $('#stat-upcoming').text(upcoming.length);

        const $upcoming = $('#upcoming-list').empty();
        if (upcoming.length === 0) {
            $upcoming.append(this.emptyItem('No races are scheduled right now. Check back soon.'));
        }
        upcoming.slice(0, this.UPCOMING_LIMIT).forEach((race) => {
            const done = predicted.includes(race.id);
            const open = race.entry_count >= 3 ? 'No prediction yet' : 'Grid not ready';
            $upcoming.append(this.raceItem(race, $('<span>').addClass('badge').toggleClass('badge-success', done).text(done ? 'Predicted' : open)));
        });

        const $results = $('#results-list').empty();
        if (finished.length === 0) {
            $results.append(this.emptyItem('No races have finished yet.'));
        }
        finished.slice(0, this.RESULTS_LIMIT).forEach((race) => $results.append(this.raceItem(race, this.winner(race))));
    },

    renderNext(race, predicted) {
        clearInterval(this.timer);
        $('#next-race').prop('hidden', !race);
        if (!race) {
            return;
        }

        const live = race.status === 'live';
        let action = 'Open race';
        if (!live && race.entry_count >= 3) {
            action = predicted.includes(race.id) ? 'Change my prediction' : 'Predict the podium';
        }

        $('#next-label').text(live ? 'Live now' : 'Next race').toggleClass('badge-live', live);
        $('#next-date').attr('datetime', race.scheduled_at).text(this.formatDate(race.scheduled_at));
        $('#next-name').text(race.name);
        $('#next-track').text(race.track + ' · ' + race.laps + ' laps · ' + race.entry_count + ' riders');
        $('#next-link').attr('href', '/race?id=' + race.id).text(action);
        $('#next-countdown').prop('hidden', live);

        if (!live) {
            const start = new Date(race.scheduled_at).getTime();
            this.tick(start);
            this.timer = setInterval(() => this.tick(start), 1000);
        }
    },

    tick(start) {
        const seconds = Math.floor((start - Date.now()) / 1000);
        if (seconds <= 0) {
            clearInterval(this.timer);
            $('#next-countdown').text('Waiting to start');
            return;
        }
        const days = Math.floor(seconds / 86400);
        const parts = [
            Math.floor((seconds % 86400) / 3600) + 'h',
            String(Math.floor((seconds % 3600) / 60)).padStart(2, '0') + 'm',
            String(seconds % 60).padStart(2, '0') + 's'
        ];
        $('#next-countdown').text((days > 0 ? days + 'd ' : '') + parts.join(' '));
    },

    winner(race) {
        if (!race.winner) {
            return $();
        }
        return $('<span>').addClass('race-winner').append(
            $('<span>').addClass('muted').text('Winner '),
            $('<span>').addClass('rider-number').css('--team-color', race.winner.team_color).text(race.winner.number),
            $('<span>').text(race.winner.rider_name)
        );
    },

    raceItem(race, $side) {
        const start = new Date(race.scheduled_at);
        return $('<li>').addClass('race-item').append(
            $('<time>').addClass('race-date').attr('datetime', race.scheduled_at).append(
                $('<span>').addClass('race-day').text(start.getDate()),
                $('<span>').addClass('race-month').text(start.toLocaleDateString(undefined, { month: 'short' }))
            ),
            $('<div>').addClass('race-main').append(
                $('<h3>').append($('<a>').attr('href', '/race?id=' + race.id).text(race.name)),
                $('<p>').text(race.track + ' · ' + race.laps + ' laps · ' + start.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }))
            ),
            $('<div>').addClass('race-side').append($side)
        );
    },

    renderFavourites(riders) {
        $('#stat-favourites').text(riders.length);
        const $list = $('#favourite-list').empty();
        if (riders.length === 0) {
            $list.append(this.emptyItem('You have no favourite riders yet.', '/riders', 'Choose some with the heart button'));
        }
        riders.forEach((rider) => {
            $list.append(
                $('<li>').append(
                    $('<a>').addClass('favourite-link').attr('href', '/rider?id=' + rider.id).append(
                        $('<span>').addClass('rider-number').css('--team-color', rider.team.color).text(rider.number),
                        $('<span>').append($('<strong>').text(rider.full_name), $('<small>').text(rider.team.name))
                    )
                )
            );
        });
    },

    pointsText(prediction) {
        if (prediction.points_awarded !== null) {
            return String(prediction.points_awarded);
        }
        return { scheduled: 'Open', live: 'Locked', cancelled: 'Cancelled' }[prediction.race.status] || '—';
    },

    renderPredictions(predictions) {
        const points = predictions.reduce((sum, prediction) => sum + (prediction.points_awarded || 0), 0);
        $('#stat-points').text(points);
        $('#stat-predictions').text(predictions.length);

        const $body = $('#prediction-rows').empty();
        if (predictions.length === 0) {
            $body.append($('<tr>').append($('<td>').attr('colspan', 5).addClass('muted').text('You have not predicted a podium yet. Open an upcoming race to make your first one.')));
        }
        predictions.forEach((prediction) => {
            $body.append(
                $('<tr>').append(
                    $('<th>').attr('scope', 'row').append($('<a>').attr('href', '/race?id=' + prediction.race.id).text(prediction.race.name)),
                    prediction.picks.map((pick) => $('<td>').text('#' + pick.number + ' ' + pick.rider_name)),
                    $('<td>').text(this.pointsText(prediction))
                )
            );
        });
    }
};

$(function () {
    Dashboard.init();
});
