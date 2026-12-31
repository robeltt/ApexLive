const Home = {
    init() {
        $(document).on('session:ready', (event, user) => this.showWelcome(user));
        this.loadTeams();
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
                    $('<span>', { text: rider.full_name }),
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