const PredictionBox = {
    FIELDS: ['p1_rider_id', 'p2_rider_id', 'p3_rider_id'],
    PLACES: ['1st', '2nd', '3rd'],
    race: null,
    entries: [],
    prediction: null,

    init() {
        this.$form = $('#prediction-form');

        $(document).on('race:loaded', (event, race, entries) => this.load(race, entries));
        this.$form.on('change', 'select', () => this.syncOptions());
        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.submit();
        });
    },

    load(race, entries) {
        this.race = race;
        this.entries = entries;
        if (race.status === 'cancelled') {
            return;
        }

        Api.loadSession().done(() => {
            if (!Api.user) {
                this.renderGuest();
                return;
            }
            Api.get('/me/predictions')
                .done((response) => {
                    this.prediction = response.data.find((prediction) => prediction.race.id === race.id) || null;
                    this.render();
                })
                .fail((xhr) => this.showNote(Api.errorMessage(xhr)));
        });
    },

    showNote(text) {
        $('#prediction-note').text(text).prop('hidden', false);
        $('#prediction-block').prop('hidden', false);
    },

    renderGuest() {
        if (this.race.status !== 'scheduled') {
            return;
        }
        $('#prediction-note').empty().append(
            $('<a>').attr('href', '/login').text('Log in'),
            document.createTextNode(' to predict the podium and earn points.')
        ).prop('hidden', false);
        $('#prediction-block').prop('hidden', false);
    },

    render() {
        if (this.race.status === 'scheduled') {
            this.renderForm();
        } else if (this.prediction) {
            this.renderPicks();
        } else {
            this.showNote('You did not make a prediction for this race.');
        }
        $('#prediction-block').prop('hidden', false);
    },

    renderForm() {
        if (this.entries.length < 3) {
            this.showNote('Predictions open when at least three riders are on the grid.');
            return;
        }

        this.FIELDS.forEach((field, index) => {
            const $select = $('#' + field).empty().append($('<option>').val('').text('Choose a rider'));
            this.entries.forEach((entry) => {
                $select.append($('<option>').val(entry.rider_id).text('#' + entry.number + ' ' + entry.rider_name));
            });

            const saved = this.prediction ? this.prediction.picks[index].rider_id : null;
            $select.val(this.entries.some((entry) => entry.rider_id === saved) ? String(saved) : '');
        });

        this.syncOptions();
        this.showSaved();
        this.$form.prop('hidden', false);

        if (this.prediction && this.FIELDS.some((field) => $('#' + field).val() === '')) {
            Form.showMessage(this.$form, 'A rider you picked is no longer in this race. Choose another one.', 'error');
        }
    },

    showSaved() {
        $('#prediction-badge').text('Saved').addClass('badge-success').prop('hidden', !this.prediction);
        $('#prediction-save').text(this.prediction ? 'Update prediction' : 'Save prediction');
    },

    syncOptions() {
        const chosen = this.FIELDS.map((field) => $('#' + field).val());
        this.FIELDS.forEach((field, index) => {
            $('#' + field + ' option').each(function () {
                const value = $(this).val();
                $(this).prop('disabled', value !== '' && chosen.some((other, place) => place !== index && other === value));
            });
        });
    },

    validate() {
        const errors = Form.validate(this.$form, []);
        const seen = [];
        this.FIELDS.forEach((field) => {
            const value = $('#' + field).val();
            if (!value) {
                errors[field] = 'Choose a rider.';
            } else if (seen.includes(value)) {
                errors[field] = 'Choose a different rider for each place.';
            } else {
                seen.push(value);
            }
        });
        return errors;
    },

    submit() {
        const $form = this.$form;
        const errors = this.validate();
        if (!$.isEmptyObject(errors)) {
            Form.showErrors($form, errors);
            return;
        }

        const payload = {};
        this.FIELDS.forEach((field) => {
            payload[field] = Number($('#' + field).val());
        });

        Form.clearErrors($form);
        Form.setBusy($form, true);

        Api.put('/races/' + this.race.id + '/prediction', payload)
            .done((response) => {
                this.prediction = response.data;
                this.showSaved();
                Form.showMessage($form, 'Your prediction is saved. Good luck!', 'success');
                Form.setBusy($form, false);
            })
            .fail((xhr) => {
                Form.showErrors($form, Api.errorDetails(xhr));
                Form.showMessage($form, Api.errorMessage(xhr), 'error');
                Form.setBusy($form, false);
                if (xhr.status === 409) {
                    $form.find('select, button').prop('disabled', true);
                }
            });
    },

    verdict(pick) {
        const entry = this.entries.find((item) => item.rider_id === pick.rider_id);
        if (entry && entry.final_pos === pick.position) {
            return { text: 'Exact', style: 'badge-success' };
        }
        if (entry && entry.final_pos !== null && entry.final_pos <= 3) {
            return { text: 'On the podium', style: '' };
        }
        return { text: 'Missed', style: 'badge-danger' };
    },

    renderPicks() {
        const finished = this.race.status === 'finished';
        const points = this.prediction.points_awarded;
        const $list = $('#prediction-picks').empty();

        this.prediction.picks.forEach((pick, index) => {
            const $item = $('<li>').addClass('pick-item').append(
                $('<span>').addClass('pick-place').text(this.PLACES[index]),
                $('<span>').addClass('rider-inline').append(
                    $('<span>').addClass('rider-number').css('--team-color', pick.team_color).text(pick.number),
                    $('<a>').attr('href', '/rider?id=' + pick.rider_id).text(pick.rider_name)
                )
            );
            if (finished) {
                const verdict = this.verdict(pick);
                $item.append($('<span>').addClass('badge').addClass(verdict.style).text(verdict.text));
            }
            $list.append($item);
        });

        $('#prediction-badge')
            .text(points !== null ? points + ' points' : 'Locked')
            .toggleClass('badge-success', points !== null)
            .prop('hidden', false);
        $list.prop('hidden', false);
    }
};

$(function () {
    PredictionBox.init();
});
