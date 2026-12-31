const Api = {
    csrf: null,
    user: null,
    session: null,

    request(method, path, data) {
        return $.ajax({
            method: method,
            url: '/api' + path,
            dataType: 'json',
            contentType: data ? 'application/json' : undefined,
            data: data ? JSON.stringify(data) : undefined,
            headers: this.csrf ? { 'X-CSRF-Token': this.csrf } : {}
        }).done((response) => {
            if (response && response.data && response.data.csrf) {
                this.csrf = response.data.csrf;
            }
        });
    },

    get(path) {
        return this.request('GET', path);
    },

    post(path, data) {
        return this.request('POST', path, data);
    },

    loadSession() {
        if (!this.session) {
            this.session = this.get('/auth/me').done((response) => {
                this.user = response.data.user;
            });
        }
        return this.session;
    },

    errorMessage(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.error) {
            return xhr.responseJSON.error.message;
        }
        return 'The server could not be reached. Please try again.';
    },

    errorDetails(xhr) {
        if (xhr.responseJSON && xhr.responseJSON.error && xhr.responseJSON.error.details) {
            return xhr.responseJSON.error.details;
        }
        return {};
    }
};