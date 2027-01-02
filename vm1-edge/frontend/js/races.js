const RacesPage = {
    init() {
        Api.get('/races')
            .done((response) => this.render(response.data))
            .fail((xhr) => $('#page-message').text(Api.errorMessage(xhr)).addClass('is-error').prop('hidden', false));
    },

    relative(iso) {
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

    render(races) {
        const live = races.filter((race) => race.status === 'live');
        const upcoming = races.filter((race) => race.status === 'scheduled').reverse();
        const done = races.filter((race) => race.status === 'finished' || race.status === 'cancelled');

        $('#live-block').prop('hidden', live.length === 0);
        this.fill($('#live-list'), live, '');
        this.fill($('#upcoming-list'), upcoming, 'No races are scheduled right now. Check back soon.');
        this.fill($('#results-list'), done, 'No races have finished yet.');
    },

    fill($list, races, emptyText) {
        $list.empty();
        if (races.length === 0 && emptyText) {
            $list.append($('<li>').addClass('status-message').text(emptyText));
        }
        races.forEach((race) => $list.append(this.item(race)));
    },

    item(race) {
        const start = new Date(race.scheduled_at);
        const $side = $('<div>').addClass('race-side');

        if (race.status === 'live') {
            $side.append($('<span>').addClass('badge badge-live').text('Live'));
        } else if (race.status === 'scheduled') {
            $side.append($('<span>').addClass('badge').text(this.relative(race.scheduled_at)));
        } else if (race.status === 'cancelled') {
            $side.append($('<span>').addClass('badge badge-danger').text('Cancelled'));
        } else if (race.winner) {
            $side.append(
                $('<span>').addClass('race-winner').append(
                    $('<span>').addClass('muted').text('Winner '),
                    $('<span>').addClass('rider-number').css('--team-color', race.winner.team_color).text(race.winner.number),
                    $('<span>').text(race.winner.rider_name)
                )
            );
        }

        return $('<li>').addClass('race-item').append(
            $('<time>').addClass('race-date').attr('datetime', race.scheduled_at).append(
                $('<span>').addClass('race-day').text(start.getDate()),
                $('<span>').addClass('race-month').text(start.toLocaleDateString(undefined, { month: 'short' }))
            ),
            $('<div>').addClass('race-main').append(
                $('<h3>').append($('<a>').attr('href', '/race?id=' + race.id).text(race.name)),
                $('<p>').text(race.track + ' · ' + race.laps + ' laps · ' + start.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }))
            ),
            $side
        );
    }
};

$(function () {
    RacesPage.init();
});
