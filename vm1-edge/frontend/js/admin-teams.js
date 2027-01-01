const TeamAdmin = {
    teams: [],
    riderCounts: {},
    editing: null,

    init() {
        this.$table = $('#team-rows');
        this.$dialog = $('#team-dialog');
        this.$form = $('#team-form');
        this.$message = $('#page-message');

        $('#add-team').on('click', () => this.openForm(null));
        $('#team-cancel').on('click', () => this.closeForm());
        $('#color').on('input', () => $('#color-value').text($('#color').val().toUpperCase()));
        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.save();
        });
        this.$table.on('click', '[data-action]', (event) => {
            const $button = $(event.currentTarget);
            const team = this.find($button.closest('tr').data('id'));
            if ($button.data('action') === 'edit') {
                this.openForm(team);
            } else {
                this.remove(team);
            }
        });

        this.load();
    },

    load() {
        $.when(Api.get('/teams'), Api.get('/admin/riders'))
            .done((teamsResponse, ridersResponse) => {
                this.teams = teamsResponse[0].data;
                this.riderCounts = {};
                ridersResponse[0].data.forEach((rider) => {
                    this.riderCounts[rider.team.id] = (this.riderCounts[rider.team.id] || 0) + 1;
                });
                this.renderTable();
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    },

    find(id) {
        return this.teams.find((team) => team.id === Number(id));
    },

    renderTable() {
        this.$table.empty();
        if (this.teams.length === 0) {
            this.$table.append($('<tr>').append($('<td>').attr('colspan', 5).addClass('muted').text('No teams yet.')));
            return;
        }

        this.teams.forEach((team) => {
            const riders = this.riderCounts[team.id] || 0;
            this.$table.append(
                $('<tr>').attr('data-id', team.id).append(
                    $('<td>').append($('<span>').addClass('rider-number').css('background', team.color).attr('aria-hidden', 'true').text(' ')),
                    $('<th>').attr('scope', 'row').text(team.name),
                    $('<td>').text(team.maker),
                    $('<td>').text(riders),
                    $('<td>').append(
                        $('<div>').addClass('row-actions').append(
                            $('<button>').attr({ type: 'button', 'data-action': 'edit' }).addClass('btn btn-outline btn-small').text('Edit'),
                            $('<button>').attr({ type: 'button', 'data-action': 'delete' }).addClass('btn btn-danger btn-small').text('Delete')
                        )
                    )
                )
            );
        });
    },

    openForm(team) {
        this.editing = team;
        Form.clearErrors(this.$form);
        this.$form[0].reset();

        $('#team-dialog-title').text(team ? 'Edit ' + team.name : 'Add a team');
        $('#team-submit').text(team ? 'Save changes' : 'Add team');
        $('#name').val(team ? team.name : '');
        $('#maker').val(team ? team.maker : '');
        $('#color').val(team ? team.color.toLowerCase() : '#e10600');
        $('#color-value').text($('#color').val().toUpperCase());

        this.$dialog[0].showModal();
        $('#name').trigger('focus');
    },

    closeForm() {
        this.$dialog[0].close();
        this.editing = null;
    },

    save() {
        const values = Form.values(this.$form);
        values.name = $.trim(values.name);
        values.maker = $.trim(values.maker);

        const errors = Form.validate(this.$form, []);
        if (!errors.name && values.name.length < 2) {
            errors.name = 'Use at least 2 characters.';
        }
        if (!errors.maker && values.maker.length < 2) {
            errors.maker = 'Use at least 2 characters.';
        }
        const duplicate = this.teams.find((team) => team.name.toLowerCase() === values.name.toLowerCase() && (!this.editing || team.id !== this.editing.id));
        if (!errors.name && duplicate) {
            errors.name = 'A team with this name already exists.';
        }
        if (!$.isEmptyObject(errors)) {
            Form.showErrors(this.$form, errors);
            return;
        }

        Form.clearErrors(this.$form);
        Form.setBusy(this.$form, true);

        const request = this.editing
            ? Api.put('/admin/teams/' + this.editing.id, values)
            : Api.post('/admin/teams', values);

        request
            .done((response) => {
                const saved = response.data;
                const index = this.teams.findIndex((team) => team.id === saved.id);
                if (index === -1) {
                    this.teams.push(saved);
                } else {
                    this.teams[index] = saved;
                }
                this.teams.sort((a, b) => a.name.localeCompare(b.name));
                this.renderTable();
                this.closeForm();
                AdminPage.showMessage(this.$message, saved.name + ' was saved.', false);
            })
            .fail((xhr) => {
                Form.showErrors(this.$form, Api.errorDetails(xhr));
                Form.showMessage(this.$form, Api.errorMessage(xhr), 'error');
            })
            .always(() => Form.setBusy(this.$form, false));
    },

    remove(team) {
        if (!window.confirm('Delete ' + team.name + '? This cannot be undone.')) {
            return;
        }

        Api.remove('/admin/teams/' + team.id)
            .done(() => {
                this.teams = this.teams.filter((item) => item.id !== team.id);
                this.renderTable();
                AdminPage.showMessage(this.$message, team.name + ' was deleted.', false);
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    }
};

$(function () {
    AdminPage.ready(AdminPage.ADMIN, () => TeamAdmin.init());
});