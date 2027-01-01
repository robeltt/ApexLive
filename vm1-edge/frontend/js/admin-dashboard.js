const Dashboard = {
    COUNTERS: [
        { key: 'users', label: 'Users' },
        { key: 'active_riders', label: 'Active riders', total: 'riders' },
        { key: 'teams', label: 'Teams' },
        { key: 'finished_races', label: 'Finished races', total: 'races' },
        { key: 'predictions', label: 'Predictions' }
    ],

    load() {
        Api.get('/admin/stats')
            .done((response) => this.render(response.data))
            .fail((xhr) => {
                AdminPage.showMessage($('#dashboard-message'), Api.errorMessage(xhr), true);
            });
    },

    render(stats) {
        this.renderCounters(stats.counters);
        this.renderNextRace(stats.next_race);
        this.renderLiveRace(stats.live_race);
        this.renderLastWinner(stats.last_winner);
        this.renderFailedLogins(stats.failed_logins);
    },

    renderCounters(counters) {
        const $list = $('#counters').empty();
        this.COUNTERS.forEach((counter) => {
            const $value = $('<p>').addClass('stat-value').text(counters[counter.key]);
            if (counter.total) {
                $value.append($('<span>').addClass('stat-total').text(' / ' + counters[counter.total]));
            }
            $list.append(
                $('<li>').addClass('stat-card').append(
                    $('<p>').addClass('stat-label').text(counter.label),
                    $value
                )
            );
        });
    },

    renderNextRace(race) {
        const $body = $('#next-race').empty();
        if (!race) {
            $body.append($('<p>').addClass('muted').text('No race is scheduled.'));
            return;
        }
        $body.append(
            $('<p>').addClass('panel-title').text(race.name),
            $('<p>').text(race.track + ' · ' + race.laps + ' laps · ' + race.entries + (Number(race.entries) === 1 ? ' rider' : ' riders') + ' on the grid'),
            $('<p>').addClass('muted').text(AdminPage.formatDateTime(race.scheduled_at) + ' (' + AdminPage.relativeTime(race.scheduled_at) + ')')
        );
    },

    renderLiveRace(race) {
        const $body = $('#live-race').empty();
        if (!race) {
            $body.append($('<p>').addClass('muted').text('No race is live right now.'));
            return;
        }
        $body.append(
            $('<p>').append($('<span>').addClass('badge badge-live').text('LIVE')),
            $('<p>').addClass('panel-title').text(race.name),
            $('<p>').text(race.track + ' · lap ' + race.current_lap + ' of ' + race.laps)
        );
    },

    renderLastWinner(winner) {
        const $body = $('#last-winner').empty();
        if (!winner) {
            $body.append($('<p>').addClass('muted').text('No race has finished yet.'));
            return;
        }
        $body.append(
            $('<p>').addClass('winner').append(
                AdminPage.numberBadge(winner.number, winner.team_color),
                $('<span>').addClass('panel-title').text(winner.rider_name)
            ),
            $('<p>').text(winner.team_name),
            $('<p>').addClass('muted').text(winner.race_name + ' · ' + AdminPage.formatDateTime(winner.finished_at))
        );
    },

    renderFailedLogins(failed) {
        $('#failed-count').text(failed.last_24h);
        const $rows = $('#failed-logins tbody').empty();
        if (failed.recent.length === 0) {
            $rows.append($('<tr>').append($('<td>').attr('colspan', 3).addClass('muted').text('No failed logins.')));
            return;
        }
        failed.recent.forEach((attempt) => {
            $rows.append(
                $('<tr>').append(
                    $('<td>').text(attempt.username),
                    $('<td>').text(attempt.ip),
                    $('<td>').text(AdminPage.formatDateTime(attempt.attempted_at))
                )
            );
        });
    }
};

$(function () {
    AdminPage.ready(AdminPage.ADMIN, () => Dashboard.load());
});