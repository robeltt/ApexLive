function TrackPath(points) {
    this.points = points.concat([points[0]]);
    this.lengths = [0];
    for (let index = 1; index < this.points.length; index++) {
        const from = this.points[index - 1];
        const to = this.points[index];
        const east = (to[1] - from[1]) * Math.cos(from[0] * Math.PI / 180);
        this.lengths.push(this.lengths[index - 1] + Math.hypot(to[0] - from[0], east));
    }
}

TrackPath.prototype.at = function (progress) {
    const target = (progress - Math.floor(progress)) * this.lengths[this.lengths.length - 1];
    let low = 0;
    let high = this.lengths.length - 1;
    while (high - low > 1) {
        const middle = (low + high) >> 1;
        if (this.lengths[middle] <= target) {
            low = middle;
        } else {
            high = middle;
        }
    }
    const share = (target - this.lengths[low]) / (this.lengths[high] - this.lengths[low] || 1);
    const from = this.points[low];
    const to = this.points[high];
    return [from[0] + (to[0] - from[0]) * share, from[1] + (to[1] - from[1]) * share];
};

function RiderMarker(rider, path, map) {
    const element = $('<span>').css('--team-color', rider.team_color).text(rider.number)[0];
    this.path = path;
    this.map = map;
    this.distance = null;
    this.classes = {};
    this.marker = L.marker(path.at(0), {
        icon: L.divIcon({ className: 'live-marker', html: element, iconSize: [26, 26] }),
        title: rider.rider_name,
        keyboard: false
    });
}

RiderMarker.MOVE_MS = 550;

RiderMarker.prototype.moveTo = function (distance, now) {
    if (this.distance === null || distance < this.distance) {
        this.distance = distance;
        this.marker.addTo(this.map);
        Object.keys(this.classes).forEach((name) => this.toggle(name, this.classes[name]));
    }
    this.from = this.distance;
    this.to = distance;
    this.startedAt = now;
};

RiderMarker.prototype.draw = function (now) {
    if (this.distance === null) {
        return;
    }
    const share = Math.min(1, (now - this.startedAt) / RiderMarker.MOVE_MS);
    this.distance = this.from + (this.to - this.from) * share;
    this.marker.setLatLng(this.path.at(this.distance));
};

RiderMarker.prototype.setPosition = function (position) {
    this.marker.setZIndexOffset((100 - position) * 1000);
};

RiderMarker.prototype.toggle = function (name, isOn) {
    this.classes[name] = isOn;
    $(this.marker.getElement()).toggleClass(name, isOn);
};

const LiveRace = {
    RANKING_MS: 500,
    EVENT_MS: 1500,
    EVENT_VISIBLE_MS: 4000,
    TILES: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    CREDIT: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    race: null,
    riders: {},
    order: '',
    followed: null,
    nextEvent: null,

    init() {
        $(document).on('race:loaded', (event, race) => {
            if (race.status === 'live') {
                this.load(race);
            }
        });
        $('#live-rows').on('click', 'button', (event) => this.follow($(event.currentTarget).closest('tr').data('id')));
    },

    load(race) {
        this.race = race;
        $('#live-block').prop('hidden', false);

        Api.loadSession().done(() => {
            if (!Api.user) {
                $('#live-note').empty().append(
                    $('<a>').attr('href', '/login').text('Log in'),
                    document.createTextNode(' to watch the riders on the map.')
                ).prop('hidden', false);
                return;
            }
            $.when(Api.get('/live'), Api.get('/me/favourites'))
                .done((liveResponse, favouritesResponse) => {
                    const live = liveResponse[0].data;
                    if (live.race && live.race.id === race.id) {
                        this.show(live, favouritesResponse[0].data);
                    }
                })
                .fail((xhr) => this.showNote(Api.errorMessage(xhr)));
        });
    },

    showNote(text) {
        $('#live-note').text(text).prop('hidden', false);
    },

    showState(text, isLive) {
        $('#live-state').text(text).toggleClass('badge-live', isLive).prop('hidden', false);
    },

    show(live, favourites) {
        $.fx.off = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.speed = new SpeedPanel();
        $('#live-view').prop('hidden', false);
        if (live.track && window.L) {
            this.buildMap(live.track.points);
        } else {
            $('#live-map').prop('hidden', true);
            $('#live-view').addClass('has-no-map');
            this.showNote('There is no map for ' + this.race.track + ', but you can follow the ranking.');
        }

        live.riders.forEach((rider) => this.addRider(rider, favourites.includes(rider.rider_id)));
        this.followFirst();
        this.renderRanking();
        setInterval(() => this.renderRanking(), this.RANKING_MS);
        setInterval(() => this.showNextEvent(), this.EVENT_MS);
        this.connect(live.mqtt);
    },

    buildMap(points) {
        this.path = new TrackPath(points);
        this.map = L.map('live-map', { scrollWheelZoom: false, dragging: !L.Browser.mobile, zoomSnap: 0.25 });
        L.tileLayer(this.TILES, { maxZoom: 19, attribution: this.CREDIT }).addTo(this.map);
        L.polygon(points, { className: 'live-track-edge', fill: false, interactive: false, smoothFactor: 0 }).addTo(this.map);
        const line = L.polygon(points, { className: 'live-track', fill: false, interactive: false, smoothFactor: 0 }).addTo(this.map);
        L.marker(points[0], {
            icon: L.divIcon({ className: 'live-start', iconSize: [14, 14] }),
            interactive: false,
            keyboard: false,
            zIndexOffset: -1000
        }).addTo(this.map);

        const fit = () => this.map.fitBounds(line.getBounds(), { padding: [22, 22], animate: false });
        fit();
        this.map.on('resize', fit);

        const draw = (now) => {
            Object.values(this.riders).forEach((rider) => rider.marker.draw(now));
            window.requestAnimationFrame(draw);
        };
        window.requestAnimationFrame(draw);
    },

    addRider(rider, isFavourite) {
        const $gap = $('<td>');
        const $lap = $('<td>');
        const $position = $('<td>').addClass('pos');
        const $row = $('<tr>').attr('data-id', rider.rider_id).append(
            $position,
            $('<th>').attr('scope', 'row').append(
                $('<button>').attr({ type: 'button', 'aria-pressed': 'false' }).addClass('live-rider').append(
                    $('<span>').addClass('rider-number').css('--team-color', rider.team_color).text(rider.number),
                    $('<span>').text(rider.rider_name),
                    isFavourite ? $('<span>').addClass('live-heart').attr({ role: 'img', 'aria-label': 'Your favourite', title: 'Your favourite' }).text('♥') : null
                )
            ),
            $gap,
            $lap
        );

        this.riders[rider.rider_id] = {
            id: rider.rider_id,
            name: rider.rider_name,
            number: rider.number,
            isFavourite: isFavourite,
            history: [],
            position: rider.grid_pos || 99,
            lap: 1,
            gap: null,
            lastLap: null,
            finished: false,
            marker: this.map ? new RiderMarker(rider, this.path, this.map) : null,
            $row: $row,
            $position: $position,
            $gap: $gap,
            $lap: $lap
        };
        $row.toggleClass('is-favourite', isFavourite);
        if (isFavourite && this.map) {
            this.riders[rider.rider_id].marker.toggle('is-favourite', true);
        }
    },

    connect(settings) {
        if (!window.mqtt) {
            this.showState('Offline', false);
            this.showNote('The live connection could not be loaded. Reload the page to try again.');
            return;
        }

        const scheme = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        const client = mqtt.connect(scheme + window.location.host + settings.path, {
            username: settings.username,
            password: settings.password,
            clientId: 'apexlive-viewer-' + Math.random().toString(16).slice(2, 12),
            clean: true,
            connectTimeout: 8000,
            reconnectPeriod: 2000
        });
        const topic = 'race/' + this.race.id + '/';

        this.showState('Connecting…', false);
        client.on('connect', () => {
            this.showState('Live', true);
            client.subscribe([topic + 'telemetry/+', topic + 'lap/+', topic + 'event/overtake', topic + 'status']);
        });
        client.on('close', () => this.showState('Reconnecting…', false));
        client.on('error', (error) => window.console.warn('Live connection:', error.message));
        client.on('message', (name, payload) => this.receive(name.split('/')[2], JSON.parse(payload.toString()), client));
    },

    receive(kind, data, client) {
        if (kind === 'telemetry') {
            this.onTelemetry(data);
        } else if (kind === 'lap') {
            this.onLap(data);
        } else if (kind === 'event') {
            this.onOvertake(data);
        } else if (kind === 'status' && data.status === 'finished') {
            this.nextEvent = null;
            this.animateEvent('The race is over. The results appear in a moment.', false);
            client.end();
        }
    },

    onTelemetry(data) {
        const rider = this.riders[data.rider_id];
        if (!rider || rider.finished) {
            return;
        }
        rider.position = data.position;
        rider.lap = data.lap;
        this.speed.add(rider, data);
        if (rider.marker) {
            rider.marker.moveTo(data.lap - 1 + data.progress, window.performance.now());
        }
    },

    onLap(data) {
        const rider = this.riders[data.rider_id];
        if (!rider) {
            return;
        }
        rider.gap = data.gap;
        rider.lastLap = data.lap_time;
        if (data.lap === this.race.laps) {
            rider.finished = true;
            rider.position = data.position;
            if (rider.marker) {
                rider.marker.moveTo(data.lap, window.performance.now());
            }
        }
    },

    onOvertake(data) {
        const overtaker = this.riders[data.overtaker_id];
        const overtaken = this.riders[data.overtaken_id];
        if (overtaker && overtaken) {
            const isFavourite = overtaker.isFavourite || overtaken.isFavourite;
            if (!this.nextEvent || isFavourite || !this.nextEvent.isFavourite) {
                this.nextEvent = { text: overtaker.name + ' passes ' + overtaken.name, isFavourite: isFavourite };
            }
        }
    },

    showNextEvent() {
        if (this.nextEvent) {
            this.animateEvent(this.nextEvent.text, this.nextEvent.isFavourite);
            this.nextEvent = null;
        }
    },

    animateEvent(text, isFavourite) {
        $('#live-event')
            .stop(true, true)
            .prop('hidden', false)
            .hide()
            .text(text)
            .toggleClass('is-favourite', isFavourite)
            .slideDown(250)
            .delay(this.EVENT_VISIBLE_MS)
            .fadeOut(400);
    },

    renderRanking() {
        const riders = Object.values(this.riders).sort((a, b) => a.position - b.position);
        const order = riders.map((rider) => rider.id).join();

        riders.forEach((rider, index) => {
            rider.$position.text(index + 1);
            rider.$gap.text(rider.gap === null ? '—' : (rider.gap === 0 ? 'Leader' : '+' + rider.gap.toFixed(3)));
            rider.$lap.text(RacePage.formatLap(rider.lastLap));
            rider.$row.toggleClass('is-finished', rider.finished);
            if (rider.marker) {
                rider.marker.setPosition(index + 1);
            }
        });

        if (order !== this.order) {
            this.order = order;
            const focused = document.activeElement;
            $('#live-rows').append(riders.map((rider) => rider.$row));
            if (focused && $(focused).closest('#live-rows').length) {
                focused.focus({ preventScroll: true });
            }
        }
        if (riders.length) {
            $('#live-lap').text('Lap ' + Math.max(...riders.map((rider) => rider.lap)) + ' of ' + this.race.laps);
        }
    },

    followFirst() {
        const riders = Object.values(this.riders).sort((a, b) => a.position - b.position);
        const first = riders.find((rider) => rider.isFavourite) || riders[0];
        if (first) {
            this.follow(first.id);
        }
    },

    follow(id) {
        this.followed = id;
        Object.values(this.riders).forEach((rider) => {
            const isOn = rider.id === id;
            rider.$row.toggleClass('is-followed', isOn).find('button').attr('aria-pressed', String(isOn));
            if (rider.marker) {
                rider.marker.toggle('is-followed', isOn);
            }
        });
        this.speed.select(this.riders[id]);
    }
};

$(function () {
    LiveRace.init();
});
