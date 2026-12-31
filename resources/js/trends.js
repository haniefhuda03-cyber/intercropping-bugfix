export function setupTrends(signal, { fields, heading, timestamp, value }) {
    const mode = document.querySelector('#chart-mode');
    const metric = document.querySelector('#metric');
    const choices = document.querySelector('#compare-fields');
    const plots = document.querySelector('#plots');
    const template = document.querySelector('#trend-plot');
    const charts = [];
    let Chart, recent = [];

    const inputs = fields.map(key => {
        metric.add(new Option(heading(key), key));
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = key;
        input.checked = key !== 'tvoc';
        label.append(input, heading(key));
        choices.append(label);
        return input;
    });

    function trim(count) {
        while (charts.length > count) {
            charts.pop().destroy();
            plots.lastElementChild.remove();
        }
    }

    function draw({ previous } = {}) {
        const compare = mode.querySelector(':checked').value === 'compare';
        metric.hidden = compare;
        choices.hidden = !compare;
        const selected = inputs.filter(input => input.checked);
        for (const input of inputs) input.disabled = input.checked && selected.length === 2;
        if (!Chart || !recent.length) return;

        const keys = compare ? selected.map(input => input.value) : [metric.value];
        const css = getComputedStyle(document.documentElement);
        const color = name => css.getPropertyValue('--' + name).trim();
        const times = recent.map(row => timestamp(row).split(' ').at(-1));
        trim(keys.length);
        keys.forEach((key, index) => {
            // Polls can change device health without changing the plotted samples.
            if (charts[index] && previous?.length === recent.length && recent.every((row, i) =>
                row.received_at === previous[i].received_at && row[key] === previous[i][key])) return;
            if (!plots.children[index]) plots.append(template.content.cloneNode(true));
            const figure = plots.children[index];
            const canvas = figure.querySelector('canvas');
            const title = heading(key);
            figure.querySelector('figcaption span').textContent = title;
            figure.querySelector('figcaption strong').textContent = value(recent.at(-1), key);
            canvas.dataset.key = key;
            canvas.setAttribute('aria-label', title + ', dari terlama ke terbaru: ' +
                recent.map(row => value(row, key)).join(' · ') + '. Rincian waktu di histori.');

            const data = { labels: [...times], datasets: [{
                label: title, data: recent.map(row => row[key]), borderWidth: 2.5,
                borderColor: color('leaf'), backgroundColor: color('wash'), pointBackgroundColor: color('surface'),
                pointRadius: compare ? 3 : 4, fill: true, tension: .24,
            }] };
            const ticks = { color: color('muted'), maxTicksLimit: compare ? 4 : 6, maxRotation: 0 };
            const options = {
                locale: 'id-ID', maintainAspectRatio: false, animation: false, interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: color('ink'), titleColor: color('surface'), bodyColor: color('surface'),
                        padding: 12, displayColors: false, callbacks: { title: items => timestamp(recent[items[0].dataIndex]) + ' WIB' } },
                },
                scales: { x: { ticks, grid: { display: false } }, y: { ticks: {...ticks}, grid: { color: color('line') } } },
            };
            const chart = charts[index];
            if (chart) {
                chart.data = data;
                chart.options = options;
                chart.update('none');
            } else charts.push(new Chart(canvas, { type: 'line', data, options }));
        });
    }

    metric.onchange = mode.onchange = choices.onchange = draw;
    const observer = new MutationObserver(draw);
    observer.observe(document.documentElement, { attributeFilter: ['data-theme','data-contrast','data-size'] });
    signal.addEventListener('abort', () => {
        observer.disconnect();
        trim(0);
    }, {once:true});
    return {
        async update(rows) {
            const previous = recent;
            recent = rows.slice().reverse();
            if (!recent.length) return trim(0);
            if (!Chart) {
                Chart = (await import('chart.js/auto')).default;
                if (signal.aborted) return;
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            }
            draw({ previous });
        },
    };
}
