(() => {
    const period = document.getElementById('report-period');
    const from = document.getElementById('report-from');
    const to = document.getElementById('report-to');
    const updateDates = () => {
        from.disabled = to.disabled = period.value !== 'custom';
        to.min = from.value || '1900-01-01';
    };
    period.addEventListener('change', updateDates);
    from.addEventListener('change', updateDates);
    updateDates();
    document.getElementById('report-print').addEventListener('click', () => window.print());

    // The same Chart.js version as Business Reports; tables remain usable offline.
    if (typeof Chart === 'undefined') return;
    const data = JSON.parse(document.getElementById('admin-report-data').textContent);
    const charts = [];
    const lightColours = ['#176b40', '#82b991', '#b68938', '#548894', '#9c735e', '#9083af', '#669078'];
    const themeColours = () => {
        const styles = getComputedStyle(document.documentElement);
        const value = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
        return {
            series: lightColours.map((fallback, index) => value(`--admin-chart-${index + 1}`, fallback)),
            text: value('--admin-chart-text', '#666'),
            grid: value('--admin-chart-grid', 'rgba(0, 0, 0, .1)'),
            surface: value('--white', '#fff'),
            tooltipBackground: value('--admin-chart-tooltip-bg', 'rgba(0, 0, 0, .8)'),
            tooltipText: value('--admin-chart-tooltip-ink', '#fff'),
        };
    };
    const applyChartTheme = (chart) => {
        const theme = themeColours();
        chart.options.color = theme.text;
        chart.options.plugins.legend.labels ??= {};
        chart.options.plugins.legend.labels.color = theme.text;
        chart.options.plugins.tooltip ??= {};
        Object.assign(chart.options.plugins.tooltip, {
            backgroundColor: theme.tooltipBackground,
            titleColor: theme.tooltipText,
            bodyColor: theme.tooltipText,
            footerColor: theme.tooltipText,
        });
        Object.values(chart.options.scales || {}).forEach((axis) => {
            axis.ticks ??= {};
            axis.grid ??= {};
            axis.border ??= {};
            axis.title ??= {};
            axis.ticks.color = theme.text;
            axis.grid.color = theme.grid;
            axis.border.color = theme.grid;
            axis.title.color = theme.text;
        });
        chart.data.datasets.forEach((dataset, index) => {
            if (chart.config.type === 'line') {
                dataset.borderColor = dataset.backgroundColor = theme.series[index === 0 ? 0 : 3];
            } else {
                dataset.backgroundColor = theme.series;
                dataset.borderColor = theme.surface;
            }
        });
        chart.update('none');
    };
    const colours = themeColours().series;
    const createChart = (key, type, labels, datasets) => {
        const canvas = document.getElementById(`report-chart-${key}`);
        const container = canvas.parentElement;
        if (!datasets.some((dataset) => dataset.data.some((value) => value > 0))) return;
        container.hidden = false;
        try {
            const chart = new Chart(canvas, {
                type,
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    indexAxis: type === 'bar' ? 'y' : 'x',
                    interaction: type === 'line' ? { mode: 'index', intersect: false } : undefined,
                    plugins: { legend: { display: type !== 'bar', position: 'bottom', labels: { usePointStyle: type === 'line' } } },
                    scales: type === 'doughnut' ? {} : type === 'bar'
                        ? { x: { beginAtZero: true, ticks: { precision: 0 } } }
                        : { x: { ticks: { maxTicksLimit: 7, maxRotation: 0 }, grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Transaction count' } } },
                },
            });
            applyChartTheme(chart);
            charts.push(chart);
            document.querySelector(`[data-fallback="${key}"]`).hidden = true;
        } catch (error) {
            container.hidden = true;
            console.error('Unable to render report chart.', error);
        }
    };
    createChart('trend', 'line', data.trend.labels, [
        { label: 'Orders created', data: data.trend.orders, borderColor: colours[0], backgroundColor: colours[0], tension: 0, borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, pointStyle: 'circle' },
        { label: 'Paid transactions', data: data.trend.paid, borderColor: colours[3], backgroundColor: colours[3], tension: 0, borderWidth: 2, borderDash: [6, 4], pointRadius: 3, pointHoverRadius: 5, pointStyle: 'rectRot' },
    ]);
    ['statuses', 'categories', 'waste'].forEach((key) => {
        createChart(key, key === 'statuses' ? 'doughnut' : 'bar', Object.keys(data[key]), [
            { label: 'Records', data: Object.values(data[key]), backgroundColor: colours, borderWidth: 0 },
        ]);
    });
    if (charts.length > 0) {
        const updateCharts = () => charts.forEach(applyChartTheme);
        new MutationObserver(updateCharts).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        window.addEventListener('afterprint', updateCharts);
    }
})();
