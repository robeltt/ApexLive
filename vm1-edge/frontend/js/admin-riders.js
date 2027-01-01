const RiderAdmin = {
    MAX_PHOTO_BYTES: 2 * 1024 * 1024,
    PHOTO_TYPES: ['image/jpeg', 'image/png', 'image/webp'],
    NAME_PATTERN: /^[\p{L}][\p{L} '\-]{0,39}$/u,
    riders: [],
    teams: [],
    editing: null,

    init() {
        this.$table = $('#rider-rows');
        this.$dialog = $('#rider-dialog');
        this.$form = $('#rider-form');
        this.$message = $('#page-message');

        $('#add-rider').on('click', () => this.openForm(null));
        $('#rider-search, #team-filter, #show-inactive').on('input change', () => this.renderTable());
        $('#rider-cancel').on('click', () => this.closeForm());
        this.$form.on('submit', (event) => {
            event.preventDefault();
            this.save();
        });
        $('#base_pace').on('input', () => this.updatePaceOutput());
        $('#photo-upload').on('click', () => this.uploadPhoto());
        $('#photo-remove').on('click', () => this.removePhoto());
        this.$table.on('click', '[data-action]', (event) => {
            const $button = $(event.currentTarget);
            const rider = this.find($button.closest('tr').data('id'));
            if ($button.data('action') === 'edit') {
                this.openForm(rider);
            } else {
                this.remove(rider);
            }
        });

        this.load();
    },

    load() {
        $.when(Api.get('/admin/riders'), Api.get('/teams'))
            .done((ridersResponse, teamsResponse) => {
                this.riders = ridersResponse[0].data;
                this.teams = teamsResponse[0].data;
                this.fillTeamSelects();
                this.renderTable();
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    },

    find(id) {
        return this.riders.find((rider) => rider.id === Number(id));
    },

    fillTeamSelects() {
        const $filter = $('#team-filter');
        const $select = $('#team_id');
        $filter.find('option:not(:first)').remove();
        $select.find('option:not(:first)').remove();
        this.teams.forEach((team) => {
            $filter.append($('<option>').val(team.id).text(team.name));
            $select.append($('<option>').val(team.id).text(team.name + ' (' + team.maker + ')'));
        });
    },

    filteredRiders() {
        const text = $.trim($('#rider-search').val()).toLowerCase();
        const teamId = Number($('#team-filter').val());
        const showInactive = $('#show-inactive').is(':checked');

        return this.riders.filter((rider) => {
            if (!showInactive && !rider.is_active) {
                return false;
            }
            if (teamId && rider.team.id !== teamId) {
                return false;
            }
            return text === '' || rider.full_name.toLowerCase().includes(text) || String(rider.number) === text;
        });
    },

    renderTable() {
        const riders = this.filteredRiders();
        this.$table.empty();
        $('#rider-count').text(riders.length + ' of ' + this.riders.length);

        if (riders.length === 0) {
            this.$table.append($('<tr>').append($('<td>').attr('colspan', 7).addClass('muted').text('No riders match these filters.')));
            return;
        }

        riders.forEach((rider) => {
            const $photo = rider.photo_url
                ? $(document.createElement('img')).addClass('rider-thumb').attr({ src: rider.photo_url, alt: '' })
                : $('<span>').addClass('rider-thumb').attr('aria-hidden', 'true');

            this.$table.append(
                $('<tr>').attr('data-id', rider.id).toggleClass('is-inactive', !rider.is_active).append(
                    $('<td>').append($photo),
                    $('<td>').append(AdminPage.numberBadge(rider.number, rider.team.color)),
                    $('<th>').attr('scope', 'row').text(rider.full_name),
                    $('<td>').text(rider.team.name),
                    $('<td>').text(rider.nationality),
                    $('<td>').append(
                        $('<span>').addClass('badge').addClass(rider.is_active ? 'badge-success' : 'badge-danger').text(rider.is_active ? 'Active' : 'Inactive')
                    ),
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

    openForm(rider) {
        this.editing = rider;
        Form.clearErrors(this.$form);
        this.$form[0].reset();

        $('#rider-dialog-title').text(rider ? 'Edit ' + rider.full_name : 'Add a rider');
        $('#rider-submit').text(rider ? 'Save changes' : 'Add rider');

        if (rider) {
            $('#number').val(rider.number);
            $('#first_name').val(rider.first_name);
            $('#last_name').val(rider.last_name);
            $('#team_id').val(rider.team.id);
            $('#nationality').val(rider.nationality);
            $('#birth_date').val(rider.birth_date || '');
            $('#base_pace').val(rider.base_pace);
            $('#is_active').prop('checked', rider.is_active);
        } else {
            $('#base_pace').val(101.5);
            $('#is_active').prop('checked', true);
        }

        this.updatePaceOutput();
        this.showPhotoSection();
        this.$dialog[0].showModal();
        $('#number').trigger('focus');
    },

    closeForm() {
        this.$dialog[0].close();
        this.editing = null;
    },

    updatePaceOutput() {
        const seconds = Number($('#base_pace').val());
        const minutes = Math.floor(seconds / 60);
        const rest = (seconds - minutes * 60).toFixed(3).padStart(6, '0');
        $('#base_pace_output').text(minutes + ':' + rest);
    },

    formValues() {
        const values = Form.values(this.$form);
        return {
            number: values.number,
            first_name: $.trim(values.first_name),
            last_name: $.trim(values.last_name),
            team_id: values.team_id,
            nationality: $.trim(values.nationality).toUpperCase(),
            birth_date: values.birth_date,
            base_pace: values.base_pace,
            is_active: $('#is_active').is(':checked')
        };
    },

    validate(values) {
        const errors = Form.validate(this.$form, []);
        const number = Number(values.number);

        if (!errors.number && (!Number.isInteger(number) || number < 1 || number > 99)) {
            errors.number = 'Must be a whole number from 1 to 99.';
        }
        ['first_name', 'last_name'].forEach((field) => {
            if (!errors[field] && !this.NAME_PATTERN.test(values[field])) {
                errors[field] = 'Use letters, spaces, apostrophes or hyphens.';
            }
        });
        if (!errors.nationality && !/^[A-Z]{2}$/.test(values.nationality)) {
            errors.nationality = 'Must be a 2-letter country code like IT.';
        }
        const taken = this.riders.find((rider) => rider.number === number && (!this.editing || rider.id !== this.editing.id));
        if (!errors.number && taken) {
            errors.number = 'Number ' + number + ' is already used by ' + taken.full_name + '.';
        }

        return errors;
    },

    save() {
        const values = this.formValues();
        const errors = this.validate(values);
        if (!$.isEmptyObject(errors)) {
            Form.showErrors(this.$form, errors);
            return;
        }

        Form.clearErrors(this.$form);
        Form.setBusy(this.$form, true);

        const request = this.editing
            ? Api.put('/admin/riders/' + this.editing.id, values)
            : Api.post('/admin/riders', values);

        request
            .done((response) => {
                const saved = response.data;
                const wasNew = !this.editing;
                this.store(saved);
                this.renderTable();
                if (wasNew) {
                    this.openForm(saved);
                    Form.showMessage(this.$form, 'Rider added. You can upload a photo now.', 'success');
                } else {
                    this.closeForm();
                    AdminPage.showMessage(this.$message, saved.full_name + ' was saved.', false);
                }
            })
            .fail((xhr) => {
                Form.showErrors(this.$form, Api.errorDetails(xhr));
                Form.showMessage(this.$form, Api.errorMessage(xhr), 'error');
            })
            .always(() => Form.setBusy(this.$form, false));
    },

    store(rider) {
        const index = this.riders.findIndex((item) => item.id === rider.id);
        if (index === -1) {
            this.riders.push(rider);
        } else {
            this.riders[index] = rider;
        }
        this.riders.sort((a, b) => a.number - b.number);
        if (this.editing && this.editing.id === rider.id) {
            this.editing = rider;
        }
    },

    remove(rider) {
        if (!window.confirm('Delete ' + rider.full_name + '? This cannot be undone.')) {
            return;
        }

        Api.remove('/admin/riders/' + rider.id)
            .done(() => {
                this.riders = this.riders.filter((item) => item.id !== rider.id);
                this.renderTable();
                AdminPage.showMessage(this.$message, rider.full_name + ' was deleted.', false);
            })
            .fail((xhr) => {
                if (Api.errorDetails(xhr).action === 'deactivate' && rider.is_active) {
                    if (window.confirm(Api.errorMessage(xhr) + '\n\nDeactivate ' + rider.full_name + ' now?')) {
                        this.deactivate(rider);
                    }
                    return;
                }
                AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true);
            });
    },

    deactivate(rider) {
        const values = {
            number: rider.number,
            first_name: rider.first_name,
            last_name: rider.last_name,
            team_id: rider.team.id,
            nationality: rider.nationality,
            birth_date: rider.birth_date || '',
            base_pace: rider.base_pace,
            is_active: false
        };

        Api.put('/admin/riders/' + rider.id, values)
            .done((response) => {
                this.store(response.data);
                this.renderTable();
                AdminPage.showMessage(this.$message, rider.full_name + ' is now inactive and hidden from fans.', false);
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    },

    showPhotoSection() {
        const rider = this.editing;
        $('#photo-section').prop('hidden', !rider);
        $('#photo-progress').prop('hidden', true).val(0);
        $('#photo-error').text('');
        $('#photo').val('');
        if (!rider) {
            return;
        }
        $('#photo-preview').attr('src', rider.photo_url || '').prop('hidden', !rider.photo_url);
        $('#photo-empty').prop('hidden', Boolean(rider.photo_url));
        $('#photo-remove').prop('hidden', !rider.photo_url);
    },

    uploadPhoto() {
        const file = $('#photo')[0].files[0];
        const $error = $('#photo-error').text('');

        if (!file) {
            $error.text('Choose an image first.');
            return;
        }
        if (!this.PHOTO_TYPES.includes(file.type)) {
            $error.text('Only JPG, PNG or WebP images are allowed.');
            return;
        }
        if (file.size > this.MAX_PHOTO_BYTES) {
            $error.text('The image must be 2 MB or smaller.');
            return;
        }

        const data = new FormData();
        data.append('photo', file);
        const $progress = $('#photo-progress').val(0).prop('hidden', false);
        $('#photo-upload').prop('disabled', true);

        Api.upload('/admin/riders/' + this.editing.id + '/photo', data, (percent) => $progress.val(percent))
            .done((response) => {
                this.store(response.data);
                this.renderTable();
                this.showPhotoSection();
                Form.showMessage(this.$form, 'Photo uploaded.', 'success');
            })
            .fail((xhr) => {
                $progress.prop('hidden', true);
                $error.text(Api.errorDetails(xhr).photo || Api.errorMessage(xhr));
            })
            .always(() => $('#photo-upload').prop('disabled', false));
    },

    removePhoto() {
        if (!window.confirm('Remove this photo?')) {
            return;
        }
        Api.remove('/admin/riders/' + this.editing.id + '/photo')
            .done((response) => {
                this.store(response.data);
                this.renderTable();
                this.showPhotoSection();
                Form.showMessage(this.$form, 'Photo removed.', 'success');
            })
            .fail((xhr) => $('#photo-error').text(Api.errorMessage(xhr)));
    }
};

$(function () {
    AdminPage.ready(AdminPage.ADMIN, () => RiderAdmin.init());
});