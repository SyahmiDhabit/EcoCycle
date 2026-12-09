(() => {
    const period = document.getElementById('report-period');
    const updateDates = () => document.querySelectorAll('[data-custom-date]').forEach(label => {
        const custom = period.value === 'custom';
        label.hidden = !custom;
        const input = label.querySelector('input');
        input.disabled = !custom;
        input.required = custom;
    });
    period.addEventListener('change', updateDates);
    updateDates();
    const charts = [];
    const palette = ['#176b40', '#356e98', '#a55c22', '#674fa0', '#348681', '#9a4b63', '#62734e', '#806846'];
    const chartTheme = () => {
        const styles = getComputedStyle(document.documentElement);
        return {
            text: styles.getPropertyValue('--report-chart-text').trim() || '#4e6254',
            grid: styles.getPropertyValue('--report-chart-grid').trim() || '#d4dfd2',
            surface: styles.getPropertyValue('--report-chart-surface').trim() || '#fff',
            tooltip: styles.getPropertyValue('--report-chart-tooltip').trim() || '#153b27',
            tooltipText: styles.getPropertyValue('--report-chart-tooltip-text').trim() || '#fff',
            series: [styles.getPropertyValue('--report-chart-sales').trim() || '#176b40', styles.getPropertyValue('--report-chart-purchases').trim() || '#356e98'],
        };
    };
    const applyTheme = chart => {
        const theme = chartTheme();
        chart.options.color = theme.text;
        if (chart.$reportsTrend) chart.data.datasets.forEach((dataset, index) => {
            dataset.borderColor = dataset.backgroundColor = theme.series[index];
        });
        chart.options.plugins.legend.labels = { color: theme.text };
        Object.assign(chart.options.plugins.tooltip, { backgroundColor: theme.tooltip, titleColor: theme.tooltipText, bodyColor: theme.tooltipText });
        Object.values(chart.options.scales || {}).forEach(axis => {
            axis.ticks ??= {};
            axis.grid ??= {};
            axis.ticks.color = theme.text;
            axis.grid.color = theme.grid;
        });
        chart.update('none');
    };
    if (window.Chart) {
        document.querySelectorAll('canvas[data-series]').forEach(canvas => {
            const type = canvas.dataset.chartType;
            const series = JSON.parse(canvas.dataset.series);
            const trend = type === 'line';
            const labels = Object.keys(trend ? Object.values(series)[0] : series);
            const values = Object.values(series);
            if (!(trend ? values.flatMap(points => Object.values(points)) : values).some(value => value > 0)) return;
            const colors = JSON.parse(canvas.dataset.colors || '{}');
            const currency = canvas.dataset.currency;
            const format = value => {
                if (!currency) return value;
                try { return new Intl.NumberFormat('en-MY', { style: 'currency', currency }).format(value); }
                catch { return `${currency} ${Number(value).toFixed(2)}`; }
            };
            const datasets = trend ? Object.entries(series).map(([label, points], index) => ({
                label, data: Object.values(points), borderColor: palette[index], backgroundColor: palette[index],
                borderDash: index === 1 ? [6, 3] : [], pointStyle: index === 1 ? 'rect' : 'circle',
                pointRadius: labels.length > 10 ? 1 : 3, pointHoverRadius: 5,
            })) : [{ label: canvas.dataset.metric, data: values, backgroundColor: labels.map((label, i) => colors[label] ?? palette[i % palette.length]) }];
            try {
                const chart = new Chart(canvas, {
                    type, data: { labels, datasets },
                    options: {
                        responsive: true, maintainAspectRatio: false, animation: false,
                        indexAxis: type === 'bar' ? 'y' : 'x',
                        plugins: {
                            legend: { display: trend || (type === 'doughnut' && Object.keys(colors).length === 0), position: 'bottom', labels: {} },
                            tooltip: { callbacks: { label: context => `${context.dataset.label}: ${format(type === 'bar' ? context.parsed.x : (context.parsed.y ?? context.parsed))}` } },
                        },
                        scales: type === 'doughnut' ? {} : {
                            x: type === 'bar' ? { beginAtZero: true, ticks: { precision: 0 } } : { ticks: { maxTicksLimit: 7, maxRotation: 0 } },
                            y: type === 'bar' ? {} : { beginAtZero: true, ticks: { callback: format } },
                        },
                    },
                });
                chart.$reportsTrend = trend;
                charts.push(chart);
                applyTheme(chart);
                canvas.parentElement.classList.add('is-rendered');
                const details = canvas.closest('section').querySelector('details');
                if (details) details.open = false;
            } catch {
                // The printed and accessible data tables remain available if Chart.js fails.
                canvas.parentElement.classList.remove('is-rendered');
            }
        });
    }
    if (charts.length) new MutationObserver(() => charts.forEach(applyTheme)).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    const resizeForPrint = () => charts.forEach(chart => {
        const width = chart.canvas.parentElement.clientWidth;
        if (width > 0) chart.resize(width, 160);
    });
    window.matchMedia?.('print').addEventListener('change', event => {
        if (event.matches) resizeForPrint();
    });
    let savedDetails = [];
    window.addEventListener('beforeprint', () => {
        savedDetails = Array.from(document.querySelectorAll('.report-chart-data'), details => [details, details.open]);
        savedDetails.forEach(([details]) => { details.open = true; });
        resizeForPrint();
    });
    window.addEventListener('afterprint', () => {
        savedDetails.forEach(([details, open]) => { details.open = open; });
        charts.forEach(chart => { chart.resize(); applyTheme(chart); });
    });
})();
