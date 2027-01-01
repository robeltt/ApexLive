const UserAdmin = {
    ROLE_LABELS: { user: 'Fan', steward: 'Steward', admin: 'Admin' },
    FAILED_WARNING: 5,
    users: [],
    me: null,
    searchTimer: null,
    request: null,

    init(me) {
        this.me = me;
        this.$table = $('#user-rows');
        this.$message = $('#page-message');

        $('#user-search').on('input', () => {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.load(), 300);
        });
        $('#role-filter').on('change', () => this.load());

        this.$table.on('change', '[data-action="role"]', (event) => {
            const $select = $(event.currentTarget);
            this.changeRole(this.find($select.closest('tr').data('id')), $select);
        });
        this.$table.on('click', 'button[data-action]', (event) => {
            const $button = $(event.currentTarget);
            const user = this.find($button.closest('tr').data('id'));
            if ($button.data('action') === 'toggle') {
                this.toggleActive(user);
            } else {
                this.remove(user);
            }
        });

        this.load();
    },

    load() {
        const params = {};
        const text = $.trim($('#user-search').val());
        const role = $('#role-filter').val();
        if (text !== '') {
            params.q = text;
        }
        if (role !== '') {
            params.role = role;
        }

        if (this.request) {
            this.request.abort();
        }
        this.request = Api.get('/admin/users' + ($.isEmptyObject(params) ? '' : '?' + $.param(params)))
            .done((response) => {
                this.users = response.data;
                this.renderTable();
            })
            .fail((xhr) => {
                if (xhr.statusText !== 'abort') {
                    AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true);
                }
            });
    },

    find(id) {
        return this.users.find((user) => user.id === Number(id));
    },

    replace(saved) {
        const index = this.users.findIndex((user) => user.id === saved.id);
        this.users[index] = saved;
        this.renderTable();
    },

    renderTable() {
        this.$table.empty();
        $('#user-count').text(this.users.length);

        if (this.users.length === 0) {
            this.$table.append($('<tr>').append($('<td>').attr('colspan', 6).addClass('muted').text('No users match this search.')));
            return;
        }

        this.users.forEach((user) => {
            const self = user.id === this.me.id;
            const $role = $('<select>').attr({ 'data-action': 'role', 'aria-label': 'Role of ' + user.username }).prop('disabled', self);
            $.each(this.ROLE_LABELS, (value, label) => $role.append($('<option>').val(value).text(label)));
            $role.val(user.role);

            const $name = $('<th>').attr('scope', 'row').append($('<span>').text(user.username));
            if (self) {
                $name.append(' ', $('<span>').addClass('badge').text('You'));
            }
            if (!user.is_active) {
                $name.append(' ', $('<span>').addClass('badge badge-danger').text('Disabled'));
            }
            $name.append($('<span>').addClass('user-email').text(user.email));

            const $actions = $('<div>').addClass('row-actions');
            if (!self) {
                $actions.append(
                    $('<button>').attr({ type: 'button', 'data-action': 'toggle' }).addClass('btn btn-outline btn-small').text(user.is_active ? 'Disable' : 'Enable'),
                    $('<button>').attr({ type: 'button', 'data-action': 'delete' }).addClass('btn btn-danger btn-small').text('Delete')
                );
            }

            this.$table.append(
                $('<tr>').attr('data-id', user.id).toggleClass('is-inactive', !user.is_active).append(
                    $name,
                    $('<td>').append($role),
                    $('<td>').append(this.lastLogin(user.last_login)),
                    $('<td>').append(this.failedLogins(user.failed_logins)),
                    $('<td>').append($('<time>').attr('datetime', user.created_at.slice(0, 10)).text(user.created_at.slice(0, 10))),
                    $('<td>').append($actions)
                )
            );
        });
    },

    lastLogin(iso) {
        if (!iso) {
            return $('<span>').addClass('muted').text('Never');
        }
        return $('<time>').attr({ datetime: iso, title: AdminPage.formatDateTime(iso) }).text(AdminPage.relativeTime(iso));
    },

    failedLogins(count) {
        if (count === 0) {
            return $('<span>').addClass('muted').text('0');
        }
        return $('<span>').addClass('badge').toggleClass('badge-danger', count >= this.FAILED_WARNING).text(count);
    },

    changeRole(user, $select) {
        const role = $select.val();
        if (!window.confirm('Make ' + user.username + ' a ' + this.ROLE_LABELS[role].toLowerCase() + '?')) {
            $select.val(user.role);
            return;
        }

        $select.prop('disabled', true);
        Api.patch('/admin/users/' + user.id, { role: role })
            .done((response) => {
                this.replace(response.data);
                AdminPage.showMessage(this.$message, user.username + ' is now a ' + this.ROLE_LABELS[role].toLowerCase() + '.', false);
            })
            .fail((xhr) => {
                $select.val(user.role).prop('disabled', false);
                AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true);
            });
    },

    toggleActive(user) {
        const active = !user.is_active;
        if (!active && !window.confirm('Disable ' + user.username + '? They are logged out and cannot log in until you enable them again.')) {
            return;
        }

        Api.patch('/admin/users/' + user.id, { is_active: active })
            .done((response) => {
                this.replace(response.data);
                AdminPage.showMessage(this.$message, user.username + (active ? ' was enabled.' : ' was disabled.'), false);
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    },

    remove(user) {
        if (!window.confirm('Delete ' + user.username + '? This cannot be undone.')) {
            return;
        }

        Api.remove('/admin/users/' + user.id)
            .done(() => {
                this.users = this.users.filter((item) => item.id !== user.id);
                this.renderTable();
                AdminPage.showMessage(this.$message, user.username + ' was deleted.', false);
            })
            .fail((xhr) => AdminPage.showMessage(this.$message, Api.errorMessage(xhr), true));
    }
};

$(function () {
    AdminPage.ready(AdminPage.ADMIN, (me) => UserAdmin.init(me));
});
