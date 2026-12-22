(() => {
    const overview = document.querySelector('.workspace-overview');
    if (!overview) return;

    const chart = overview.querySelector('.transaction-chart');
    const detail = overview.querySelector('.chart-detail');
    if (chart && detail) {
        chart.querySelectorAll('.chart-month').forEach((month) => {
            month.addEventListener('click', () => {
                const wasOpen = month.getAttribute('aria-expanded') === 'true';
                chart.querySelectorAll('.chart-month').forEach((item) => item.setAttribute('aria-expanded', 'false'));
                detail.hidden = wasOpen;
                if (wasOpen) return;
                month.setAttribute('aria-expanded', 'true');
                detail.textContent = `${month.dataset.month} · Sales RM ${month.dataset.sales} · Purchases RM ${month.dataset.purchases} · Total RM ${month.dataset.total}`;
            });
        });
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const animateCounts = () => {
        overview.querySelectorAll('[data-count]').forEach((element) => {
            const target = Number(element.dataset.count);
            const decimals = Number(element.dataset.decimals || 0);
            if (!Number.isFinite(target) || target === 0) return;
            const start = performance.now();
            const duration = 750;
            const frame = (now) => {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                element.textContent = (target * eased).toLocaleString('en-MY', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                if (progress < 1) requestAnimationFrame(frame);
            };
            requestAnimationFrame(frame);
        });
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                animateCounts();
            }
        }, { threshold: 0.15 });
        observer.observe(overview);
    } else {
        animateCounts();
    }
})();
