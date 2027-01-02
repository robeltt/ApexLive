const StandingsPage = {
    init() {
        $.when(Api.get('/standings/riders'), Api.get('/standings/predictors'), Api.loadSession())
            .done((ridersResponse, predictorsResponse) => {
                this.renderRiders(ridersResponse[0].data);
                this.renderPredictors(predictorsResponse[0].data, Api.user);
                $('#standings').prop('hidden', false);
                $('#page-status').prop('hidden', true);
            })
            .fail((xhr) => $('#page-status').text(Api.errorMessage(xhr)));
    },

    renderRiders(riders) {
        const $body = $('#rider-rows').empty();
        $('#season-note').prop('hidden', riders.some((rider) => rider.races > 0));

        riders.forEach((rider) => {
            $body.append(
                $('<tr>').toggleClass('is-podium', rider.position !== null && rider.position <= 3).append(
                    $('<td>').addClass('pos').text(rider.position || '—'),
                    $('<th>').attr('scope', 'row').append(
                        $('<span>').addClass('rider-inline').append(
                            $('<span>').addClass('rider-number').css('--team-color', rider.team_color).text(rider.number),
                            $('<a>').attr('href', '/rider?id=' + rider.rider_id).text(rider.rider_name)
                        )
                    ),
                    $('<td>').text(rider.team_name),
                    $('<td>').text(rider.races),
                    $('<td>').text(rider.wins),
                    $('<td>').text(rider.podiums),
                    $('<td>').addClass('points').text(rider.points)
                )
            );
        });
    },

    renderPredictors(predictors, user) {
        const $body = $('#predictor-rows').empty();
        if (predictors.length === 0) {
            $body.append($('<tr>').append($('<td>').attr('colspan', 4).addClass('muted').text('No predictions have been scored yet. Points are added when a race finishes.')));
        }

        predictors.forEach((predictor) => {
            const mine = user !== null && predictor.username === user.username;
            const $name = $('<th>').attr('scope', 'row').text(predictor.username);
            if (mine) {
                $name.append(' ', $('<span>').addClass('badge').text('You'));
            }
            $body.append(
                $('<tr>').toggleClass('is-podium', predictor.position <= 3).toggleClass('is-me', mine).append(
                    $('<td>').addClass('pos').text(predictor.position),
                    $name,
                    $('<td>').text(predictor.predictions),
                    $('<td>').addClass('points').text(predictor.points)
                )
            );
        });
    }
};

$(function () {
    StandingsPage.init();
});
