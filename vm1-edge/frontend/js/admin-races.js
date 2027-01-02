const RaceAdmin = {
    STATUS_LABELS: { scheduled: 'Scheduled', live: 'Live', finished: 'Finished', cancelled: 'Cancelled' },
    races: [],
    riders: [],
    editing: null,
    REFRESH_MS: 3000,
    SLOW_REFRESH_MS: 60000,
    refreshTimer: null,
    grid: [],

    init() {
        this.$table = $('#race-rows');
        this.$message = $('#page-message');
        this.$dialog = $('#race-dialog');
        this.$form = $('#race-form');
        this.$gridList = $('#grid-list');

        $('#add-race').on('click', () => this.openForm(null));
        $('#status-filter').on('change', () => this.renderTable());
        $('#race-cancel').on('click', () => this.$dialog[0].close());
        $('#view-close').on('click', () => $('#view-dialog')[0].close());
        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.save();
        });

        $('#grid-add').on('click', () => this.addToGrid(Number($('#grid-rider').val())));
        $('#grid-fill').on('click', () => this.fillGrid());
        $('#grid-shuffle').on('click', () => this.shuffleGrid());
        $('#grid-clear').on('click', () => {
            this.grid = [];
            this.renderGrid();
        });
        this.$gridList.on('click', '[data-move]', (event) => {
            const $button = $(event.currentTarget);
            this.moveEntry($button.closest('li').index(), $button.data('move'));
        });

        this.$table.on('click', '[data-action]', (event) => {
            const $button = $(event.currentTarget);
            const race = this.find($button.closest('tr').data('id'));
            const action = $button.data('action');
            if (action === 'edit') {
                this.openForm(race);
            } else if (action === 'view') {
                this.viewGrid(race);
            } else if (action === 'start') {
                this.start(race, $button);
            } else if (action === 'abort') {
                this.abort(race, $button);
            } else if (action === 'reset') {
                this.reset(race, $button);
            } else if (action === 'delete') {
                this.remove(race);
            }
        });

        this.load();
    },

    load() {
        $.when(Api.get('/admin/races'), Api.get('/riders'), Api.get('/tracks'))
            .done((racesResponse, ridersResponse, tracksResponse) => {
                this.races = racesResponse[0].data;
                this.riders = ridersResponse[0].data;
                this.fillTrackList(tracksResponse[0].data);
                this.renderTable();
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    },

    find(id) {
        return this.races.find((race) => race.id === Number(id));
    },

    storeRace(saved) {
        this.races = this.races.filter((race) => race.id !== saved.id).concat([saved]);
        this.races.sort((a, b) => b.scheduled_at.localeCompare(a.scheduled_at));
        this.renderTable();
    },

    fillTrackList(tracks) {
        $('#track').append(tracks.map((track) => $('<option>').val(track.name).text(track.name + ' (' + (track.length / 1000).toFixed(1) + ' km)')));
    },

    statusBadge(status) {
        const classes = { live: 'badge-live', finished: 'badge-success', cancelled: 'badge-danger' };
        return $('<span>').addClass('badge').addClass(classes[status] || '').text(this.STATUS_LABELS[status] || status);
    },

    renderTable() {
        const status = $('#status-filter').val();
        const races = this.races.filter((race) => status === '' || race.status === status);
        this.$table.empty();
        $('#race-count').text(races.length + ' of ' + this.races.length);

        this.watchRaces();

        if (races.length === 0) {
            this.$table.append($('<tr>').append($('<td>').attr('colspan', 7).addClass('muted').text('No races match this filter.')));
            return;
        }

        races.forEach((race) => {
            const $actions = $('<div>').addClass('row-actions');

            if (race.status === 'live') {
                $actions.append($('<a>').attr('href', '/race?id=' + race.id).addClass('btn btn-small').text('Watch live'));
            }
            if (race.status === 'scheduled') {
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'start' }).addClass('btn btn-small').text('Start now'));
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'edit' }).addClass('btn btn-outline btn-small').text('Edit'));
            } else {
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'view' }).addClass('btn btn-outline btn-small').text('View grid'));
            }
            if (race.status === 'live') {
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'abort' }).addClass('btn btn-danger btn-small').text('Abort'));
            }
            if (race.status === 'finished') {
                $actions.append($('<a>').attr('href', '/race?id=' + race.id).addClass('btn btn-small').text('Results'));
                $actions.append($('<a>').attr({ href: '/api/admin/races/' + race.id + '/results.csv', download: '' }).addClass('btn btn-outline btn-small').text('Results CSV'));
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'reset' }).addClass('btn btn-outline btn-small').text('Reset'));
            }
            if (race.status !== 'live') {
                $actions.append($('<button>').attr({ type: 'button', 'data-action': 'delete' }).addClass('btn btn-danger btn-small').text('Delete'));
            }

            this.$table.append(
                $('<tr>').attr('data-id', race.id).append(
                    $('<th>').attr('scope', 'row').text(race.name),
                    $('<td>').text(race.track),
                    $('<td>').text(race.laps),
                    $('<td>').append(
                        $('<time>').attr('datetime', race.scheduled_at).text(AdminPage.formatDateTime(race.scheduled_at))
                    ),
                    $('<td>').append(this.statusBadge(race.status)),
                    $('<td>').text(race.entry_count + (race.entry_count === 1 ? ' rider' : ' riders')),
                    $('<td>').append($actions)
                )
            );
        });
    },

    watchRaces() {
        clearTimeout(this.refreshTimer);
        const isLive = this.races.some((race) => race.status === 'live');
        const waits = this.races
            .filter((race) => race.status === 'scheduled')
            .map((race) => new Date(race.scheduled_at).getTime() - Date.now())
            .filter((wait) => wait > -this.SLOW_REFRESH_MS);
        const wait = isLive ? this.REFRESH_MS : Math.min(this.SLOW_REFRESH_MS, ...waits);
        this.refreshTimer = setTimeout(() => this.refresh(), Math.max(this.REFRESH_MS, wait));
    },

    refresh() {
        const before = this.races;
        Api.get('/admin/races')
            .done((response) => {
                if (this.races !== before) {
                    this.watchRaces();
                    return;
                }
                this.races = response.data;
                this.races.forEach((race) => this.announce(race, before.find((old) => old.id === race.id)));
                this.renderTable();
            })
            .fail(() => this.watchRaces());
    },

    announce(race, old) {
        if (!old || old.status === race.status) {
            return;
        }
        if (race.status === 'live') {
            AdminPage.showMessage(this.$message, race.name + ' has started.', false);
        } else if (race.status === 'finished') {
            AdminPage.showMessage(this.$message, race.name + ' has finished. The results and points are saved.', false);
        }
    },

    toLocalInput(date) {
        const pad = (value) => String(value).padStart(2, '0');
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate())
            + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    },

    entryFromApi(entry) {
        return {
            rider_id: entry.rider_id,
            number: entry.number,
            name: entry.rider_name,
            team: entry.team_name,
            color: entry.team_color,
            final_pos: entry.final_pos
        };
    },

    riderEntry(rider) {
        return { rider_id: rider.id, number: rider.number, name: rider.full_name, team: rider.team.name, color: rider.team.color, final_pos: null };
    },

    sortedEntries(entries) {
        return entries
            .slice()
            .sort((a, b) => (a.grid_pos || 99) - (b.grid_pos || 99))
            .map((entry) => this.entryFromApi(entry));
    },

    openForm(race) {
        this.editing = race;
        this.grid = [];
        Form.clearErrors(this.$form);
        this.$form[0].reset();

        $('#race-dialog-title').text(race ? 'Edit ' + race.name : 'Add a race');
        $('#race-submit').text(race ? 'Save changes' : 'Add race');
        $('#scheduled_at').attr('min', this.toLocalInput(new Date()));
        $('#scheduled_at-hint').text('In your local time (' + Intl.DateTimeFormat().resolvedOptions().timeZone + '). It is stored in UTC.');

        if (race) {
            $('#name').val(race.name);
            $('#track').val(race.track);
            if ($('#track').val() === null) {
                $('#track').val('');
            }
            $('#laps').val(race.laps);
            $('#scheduled_at').val(this.toLocalInput(new Date(race.scheduled_at)));
            this.$gridList.empty().append($('<li>').addClass('muted').text('Loading…'));
            Api.get('/admin/races/' + race.id)
                .done((response) => {
                    this.grid = this.sortedEntries(response.data.entries);
                    this.renderGrid();
                })
                .fail((xhr) => Form.showMessage(this.$form, Api.errorMessage(xhr), 'error'));
        } else {
            const start = new Date(Date.now() + 24 * 60 * 60 * 1000);
            start.setHours(14, 0, 0, 0);
            $('#laps').val(10);
            $('#scheduled_at').val(this.toLocalInput(start));
            this.renderGrid();
        }

        this.$dialog[0].showModal();
        $('#name').trigger('focus');
    },

    renderGrid() {
        this.$gridList.empty();
        $('#entries-error').text('');

        if (this.grid.length === 0) {
            this.$gridList.append($('<li>').addClass('muted').text('No riders on the grid yet.'));
        }

        this.grid.forEach((entry, index) => {
            this.$gridList.append(
                $('<li>').append(
                    $('<span>').addClass('grid-pos').text('P' + (index + 1)),
                    AdminPage.numberBadge(entry.number, entry.color),
                    $('<span>').addClass('grow').text(entry.name + ' · ' + entry.team),
                    $('<button>').attr({ type: 'button', 'data-move': 'up', 'aria-label': 'Move ' + entry.name + ' up' }).addClass('btn btn-outline btn-small').text('↑').prop('disabled', index === 0),
                    $('<button>').attr({ type: 'button', 'data-move': 'down', 'aria-label': 'Move ' + entry.name + ' down' }).addClass('btn btn-outline btn-small').text('↓').prop('disabled', index === this.grid.length - 1),
                    $('<button>').attr({ type: 'button', 'data-move': 'remove', 'aria-label': 'Remove ' + entry.name }).addClass('btn btn-danger btn-small').text('✕')
                )
            );
        });

        const used = this.grid.map((entry) => entry.rider_id);
        const $select = $('#grid-rider');
        $select.find('option:not(:first)').remove();
        this.riders
            .filter((rider) => !used.includes(rider.id))
            .forEach((rider) => $select.append($('<option>').val(rider.id).text('#' + rider.number + ' ' + rider.full_name + ' (' + rider.team.name + ')')));
        $('#grid-add, #grid-fill').prop('disabled', $select.find('option').length === 1);
        $('#grid-shuffle').prop('disabled', this.grid.length < 2);
        $('#grid-clear').prop('disabled', this.grid.length === 0);
    },

    addToGrid(riderId) {
        const rider = this.riders.find((item) => item.id === riderId);
        if (rider) {
            this.grid.push(this.riderEntry(rider));
            this.renderGrid();
        }
    },

    fillGrid() {
        const used = this.grid.map((entry) => entry.rider_id);
        this.riders
            .filter((rider) => !used.includes(rider.id))
            .forEach((rider) => this.grid.push(this.riderEntry(rider)));
        this.renderGrid();
    },

    shuffleGrid() {
        for (let index = this.grid.length - 1; index > 0; index--) {
            const other = Math.floor(Math.random() * (index + 1));
            [this.grid[index], this.grid[other]] = [this.grid[other], this.grid[index]];
        }
        this.renderGrid();
    },

    moveEntry(index, direction) {
        if (direction === 'remove') {
            this.grid.splice(index, 1);
        } else {
            const target = direction === 'up' ? index - 1 : index + 1;
            [this.grid[index], this.grid[target]] = [this.grid[target], this.grid[index]];
        }
        this.renderGrid();
    },

    validate(values, start) {
        const errors = Form.validate(this.$form, []);
        const laps = Number(values.laps);

        if (!errors.name && values.name.length < 3) {
            errors.name = 'Use at least 3 characters.';
        }
        if (!errors.laps && (!Number.isInteger(laps) || laps < 1 || laps > 50)) {
            errors.laps = 'Must be a whole number from 1 to 50.';
        }
        if (!errors.scheduled_at && Number.isNaN(start.getTime())) {
            errors.scheduled_at = 'Choose a date and time.';
        } else if (!errors.scheduled_at && start.getTime() <= Date.now()) {
            errors.scheduled_at = 'The start time must be in the future.';
        }
        if (this.grid.length < 2) {
            errors.entries = 'Put at least 2 riders on the grid.';
        }

        return errors;
    },

    save() {
        const values = Form.values(this.$form);
        values.name = $.trim(values.name);
        values.track = $.trim(values.track);
        const start = new Date(values.scheduled_at);

        const errors = this.validate(values, start);
        if (!$.isEmptyObject(errors)) {
            Form.showErrors(this.$form, errors);
            return;
        }

        const details = { name: values.name, track: values.track, laps: Number(values.laps), scheduled_at: start.toISOString() };
        const entries = this.grid.map((entry, index) => ({ rider_id: entry.rider_id, grid_pos: index + 1 }));
        const creating = !this.editing;

        Form.clearErrors(this.$form);
        Form.setBusy(this.$form, true);

        const request = creating
            ? Api.post('/admin/races', details)
            : Api.put('/admin/races/' + this.editing.id, details);

        request
            .done((response) => {
                const race = response.data;
                this.editing = race;
                this.storeRace(race);

                Api.put('/admin/races/' + race.id + '/entries', { entries: entries })
                    .done((gridResponse) => {
                        this.storeRace(gridResponse.data.race);
                        this.$dialog[0].close();
                        AdminPage.showMessage(this.$message, race.name + ' was saved with ' + entries.length + ' riders on the grid.', false);
                    })
                    .fail((xhr) => {
                        $('#race-dialog-title').text('Edit ' + race.name);
                        $('#race-submit').text('Save changes');
                        Form.showMessage(this.$form, 'The race details were saved, but the grid was not: ' + Api.errorMessage(xhr), 'error');
                    })
                    .always(() => Form.setBusy(this.$form, false));
            })
            .fail((xhr) => {
                if (creating) {
                    this.editing = null;
                }
                Form.showErrors(this.$form, Api.errorDetails(xhr));
                Form.showMessage(this.$form, Api.errorMessage(xhr), 'error');
                Form.setBusy(this.$form, false);
            });
    },

    viewGrid(race) {
        const $list = $('#view-list');
        $('#view-dialog-title').text(race.name + ' · grid');
        $('#view-info').text('This race is ' + this.STATUS_LABELS[race.status].toLowerCase() + ', so the grid can no longer be changed.');
        $list.empty().append($('<li>').addClass('muted').text('Loading…'));
        $('#view-dialog')[0].showModal();

        Api.get('/admin/races/' + race.id)
            .done((response) => {
                const entries = this.sortedEntries(response.data.entries);
                $list.empty();
                if (entries.length === 0) {
                    $list.append($('<li>').addClass('muted').text('No riders were on the grid.'));
                }
                entries.forEach((entry, index) => {
                    const $item = $('<li>').append(
                        $('<span>').addClass('grid-pos').text('P' + (index + 1)),
                        AdminPage.numberBadge(entry.number, entry.color),
                        $('<span>').addClass('grow').text(entry.name + ' · ' + entry.team)
                    );
                    if (entry.final_pos) {
                        $item.append($('<span>').addClass('badge').text('Finished P' + entry.final_pos));
                    }
                    $list.append($item);
                });
            })
            .fail((xhr) => {
                $list.empty().append($('<li>').addClass('muted').text(Api.errorMessage(xhr)));
            });
    },

    start(race, $button) {
        if (!window.confirm('Start ' + race.name + ' now? Predictions close as soon as it starts.')) {
            return;
        }
        this.control(race, 'start-now', race.name + ' is live.', $button);
    },

    abort(race, $button) {
        if (!window.confirm('Abort ' + race.name + '? Its laps are deleted and it is scheduled again, one hour from now.')) {
            return;
        }
        this.control(race, 'abort', race.name + ' was aborted and is scheduled again, one hour from now.', $button);
    },

    reset(race, $button) {
        if (!window.confirm('Reset ' + race.name + '? Its results, laps and points are deleted and it is scheduled again, one hour from now. The grid and the predictions stay.')) {
            return;
        }
        this.control(race, 'reset', race.name + ' was reset and is scheduled again, one hour from now.', $button);
    },

    control(race, action, message, $button) {
        $button.prop('disabled', true);

        Api.post('/admin/races/' + race.id + '/' + action, {})
            .done((response) => {
                this.storeRace(response.data);
                AdminPage.showMessage(this.$message, message, false);
            })
            .fail((xhr) => {
                $button.prop('disabled', false);
                AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true);
            });
    },

    remove(race) {
        if (!window.confirm('Delete ' + race.name + '? Its grid and results are deleted too.')) {
            return;
        }

        Api.remove('/admin/races/' + race.id)
            .done(() => {
                this.races = this.races.filter((item) => item.id !== race.id);
                this.renderTable();
                AdminPage.showMessage(this.$message, race.name + ' was deleted.', false);
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    }
};

$(function () {
    AdminPage.ready(AdminPage.STAFF, () => RaceAdmin.init());
});
