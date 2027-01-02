const Home = {
    LEADERS: 3,
    START_CHECK_MS: 6000,
    timer: null,

    init() {
        Api.loadSession().always(() => this.showWelcome(Api.user));
        this.loadTeams();
        Api.get('/races').done((response) => this.showNextRace(response.data));
        Api.get('/standings/riders').done((response) => this.showLeaders(response.data));
    },

    showNextRace(races) {
        const live = races.find((race) => race.status === 'live');
        const upcoming = races
            .filter((race) => race.status === 'scheduled' && new Date(race.scheduled_at).getTime() > Date.now())
            .reverse();
        const race = live || upcoming[0];
        if (!race) {
            return;
        }

        const start = new Date(race.scheduled_at);
        $('#next-label').text(live ? 'Live now' : 'Next race').toggleClass('badge-live', Boolean(live));
        $('#next-date')
            .attr('datetime', race.scheduled_at)
            .text(start.toLocaleString(undefined, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }));
        $('#next-name').text(race.name);
        $('#next-track').text(race.track + ' · ' + race.laps + ' laps · ' + race.entry_count + ' riders');
        $('#next-link').attr('href', '/race?id=' + race.id).text(live ? 'Watch live' : race.entry_count < 3 ? 'Open race' : 'Predict the podium');
        $('#next-countdown').prop('hidden', Boolean(live));
        $('#season, #next-race').prop('hidden', false);

        if (!live) {
            this.tick(start.getTime());
            this.timer = setInterval(() => this.tick(start.getTime()), 1000);
        }
    },

    tick(start) {
        const seconds = Math.floor((start - Date.now()) / 1000);
        if (seconds <= 0) {
            clearInterval(this.timer);
            $('#next-countdown').text('Starting now');
            setTimeout(() => Api.get('/races').done((response) => this.showNextRace(response.data)), this.START_CHECK_MS);
            return;
        }
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
        const rest = String(seconds % 60).padStart(2, '0');
        $('#next-countdown').text((days > 0 ? days + 'd ' : '') + hours + 'h ' + minutes + 'm ' + rest + 's');
    },

    showLeaders(riders) {
        const leaders = riders.filter((rider) => rider.races > 0).slice(0, this.LEADERS);
        if (leaders.length === 0) {
            return;
        }

        $('#leader-list').empty().append(leaders.map((rider) => $('<li>').append(
            $('<a>').addClass('favourite-link').attr('href', '/rider?id=' + rider.rider_id).append(
                $('<span>').addClass('leader-place').text(rider.position),
                $('<span>').addClass('rider-number').css('--team-color', rider.team_color).text(rider.number),
                $('<span>').append($('<strong>').text(rider.rider_name), $('<small>').text(rider.team_name)),
                $('<span>').addClass('leader-points').text(rider.points + ' pts')
            )
        )));
        $('#season, #leaders').prop('hidden', false);
    },

    showWelcome(user) {
        $('#welcome').text(user ? 'Welcome back, ' + user.username + '!' : '').prop('hidden', !user);
    },

    loadTeams() {
        const $grid = $('#team-grid');

        $.when(Api.get('/teams'), Api.get('/riders'))
            .done((teamsResult, ridersResult) => {
                const teams = teamsResult[0].data;
                const riders = ridersResult[0].data;
                $('#teams-summary').text(teams.length + ' teams, ' + riders.length + ' riders, one championship.');
                $grid.empty();
                $.each(teams, (index, team) => {
                    const teamRiders = riders.filter((rider) => rider.team.id === team.id);
                    $grid.append(this.teamCard(team, teamRiders));
                });
            })
            .fail((xhr) => {
                $grid.empty().append($('<p>', { class: 'status-message', text: Api.errorMessage(xhr) }));
            });
    },

    teamCard(team, riders) {
        const $card = $('<article>', { class: 'team-card' }).css('--team-color', team.color);
        $card.append($('<h3>', { text: team.name }));
        $card.append($('<p>', { class: 'team-maker', text: team.maker }));

        const $list = $('<ul>', { class: 'team-riders' });
        $.each(riders, (index, rider) => {
            $list.append(
                $('<li>').append(
                    $('<span>', { class: 'rider-number', text: rider.number }),
                    $('<a>', { href: '/rider?id=' + rider.id, text: rider.full_name }),
                    $('<span>', { class: 'rider-flag', text: rider.nationality })
                )
            );
        });

        return $card.append($list);
    }
};

$(function () {
    Home.init();
});
