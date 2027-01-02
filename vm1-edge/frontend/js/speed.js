function SpeedPanel() {
    this.rider = null;
    this.chart = null;
    this.$facts = {
        speed: $('#speed-now'),
        gear: $('#speed-gear'),
        lean: $('#speed-lean'),
        throttle: $('#speed-throttle'),
        brake: $('#speed-brake')
    };
}

SpeedPanel.LAPS_SHOWN = 2;
SpeedPanel.TOP_SPEED = 360;

SpeedPanel.prototype.select = function (rider) {
    this.rider = rider;
    $('#speed-rider').text('#' + rider.number + ' ' + rider.name);
    $('#speed-chart').attr('aria-label', 'Line chart of the speed of ' + rider.name + ' over the last two laps');
    $('#speed-panel').prop('hidden', false);
    if (!this.chart && window.Chart) {
        this.chart = this.build();
    }
    this.update();
};

SpeedPanel.prototype.build = function () {
    return new Chart(document.getElementById('speed-chart'), {
        type: 'line',
        data: { datasets: [{ label: 'Speed', data: [], borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: 0.3 }] },
        options: {
            animation: false,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    displayColors: false,
                    callbacks: {
                        title: (items) => items.length ? 'Lap ' + (Math.floor(items[0].parsed.x) + 1) : '',
                        label: (context) => context.parsed.y + ' km/h'
                    }
                }
            },
            scales: {
                x: { type: 'linear', ticks: { stepSize: 1, maxRotation: 0, callback: (value) => Number.isInteger(value) ? 'Lap ' + (value + 1) : '' } },
                y: { min: 0, max: SpeedPanel.TOP_SPEED, ticks: { stepSize: 120, callback: (value) => value + ' km/h' } }
            }
        }
    });
};

SpeedPanel.prototype.update = function () {
    if (!this.rider) {
        return;
    }

    const last = this.rider.history[this.rider.history.length - 1];
    if (last) {
        this.$facts.speed.text(last.speed + ' km/h');
        this.$facts.gear.text(last.gear);
        this.$facts.lean.text(last.lean + '°');
        this.$facts.throttle.text(last.throttle + ' %');
        this.$facts.brake.text(last.brake + ' %');
    }
    if (!this.chart) {
        return;
    }

    const styles = window.getComputedStyle(document.documentElement);
    const muted = $.trim(styles.getPropertyValue('--text-muted'));
    const border = $.trim(styles.getPropertyValue('--border'));
    const line = $.trim(styles.getPropertyValue('--accent-strong'));
    const end = Math.max(SpeedPanel.LAPS_SHOWN, last ? last.x : 0);
    const dataset = this.chart.data.datasets[0];
    const scales = this.chart.options.scales;

    dataset.data = this.rider.history.map((sample) => ({ x: sample.x, y: sample.speed }));
    dataset.borderColor = line;
    dataset.backgroundColor = line;
    scales.x.min = end - SpeedPanel.LAPS_SHOWN;
    scales.x.max = end;
    [scales.x, scales.y].forEach((scale) => {
        scale.ticks.color = muted;
        scale.grid = { color: border };
    });
    this.chart.update('none');
};

SpeedPanel.prototype.add = function (rider, data) {
    const x = data.lap - 1 + data.progress;
    rider.history.push({
        x: x,
        speed: data.speed,
        gear: data.gear,
        lean: data.lean,
        throttle: data.throttle,
        brake: data.brake
    });
    while (rider.history.length && rider.history[0].x < x - SpeedPanel.LAPS_SHOWN - 0.1) {
        rider.history.shift();
    }
    if (rider === this.rider) {
        this.update();
    }
};
