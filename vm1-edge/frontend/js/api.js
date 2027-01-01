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

    put(path, data) {
        return this.request('PUT', path, data);
    },

    patch(path, data) {
        return this.request('PATCH', path, data);
    },

    remove(path) {
        return this.request('DELETE', path);
    },

    upload(path, formData, onProgress) {
        return $.ajax({
            method: 'POST',
            url: '/api' + path,
            dataType: 'json',
            data: formData,
            processData: false,
            contentType: false,
            headers: this.csrf ? { 'X-CSRF-Token': this.csrf } : {},
            xhr: () => {
                const xhr = new XMLHttpRequest();
                xhr.upload.addEventListener('progress', (event) => {
                    if (event.lengthComputable && onProgress) {
                        onProgress(Math.round((event.loaded / event.total) * 100));
                    }
                });
                return xhr;
            }
        });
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