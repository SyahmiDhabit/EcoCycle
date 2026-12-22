const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

if ('IntersectionObserver' in window) {
    const reveal = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => {
            if (!isIntersecting) return;

            target.classList.add('landing-reveal');
            reveal.unobserve(target);
        });
    }, { threshold: 0.12 });

    document.querySelectorAll([
        '.hero-showcase',
        '.about-intro',
        '.company-map-section .landing-container',
        '.purpose-grid',
        '.features-section .section-title',
        '.feature-grid',
        '.how-landing-section .section-title',
        '.process-timeline',
        '.marketplace-heading',
        '.market-grid',
        '.impact-layout',
        '.cta-content',
    ].join(', ')).forEach((element) => {
        if (!reducedMotion.matches) reveal.observe(element);
    });
}

const processTimeline = document.querySelector('[data-process-timeline]');
if (processTimeline) {
    const svg = processTimeline.querySelector('.process-journey-lines');
    const groups = Object.fromEntries(['main', 'reusable', 'waste'].map((name) => [name, [...processTimeline.querySelectorAll(`[data-journey-step="${name}"]`)]]));
    const paths = {};
    const timelinePoint = (element) => {
        const bounds = element.getBoundingClientRect();
        const parent = processTimeline.getBoundingClientRect();
        return { x: bounds.left + bounds.width / 2 - parent.left, y: bounds.top + bounds.height / 2 - parent.top };
    };
    const curve = (from, to, bend = 0) => {
        const middle = (from.y + to.y) / 2;
        return ` C ${from.x + bend} ${middle}, ${to.x - bend} ${middle}, ${to.x} ${to.y}`;
    };
    const drawPaths = () => {
        const bounds = processTimeline.getBoundingClientRect();
        svg.setAttribute('viewBox', `0 0 ${bounds.width} ${bounds.height}`);
        svg.setAttribute('width', bounds.width);
        svg.setAttribute('height', bounds.height);
        const classification = timelinePoint(groups.main[1].querySelector('.step-number'));
        for (const [name, steps] of Object.entries(groups)) {
            const markers = steps.map((step) => timelinePoint(step.querySelector('.step-number')));
            const points = name === 'main' ? markers : [classification, ...markers];
            const stackedWaste = name === 'waste' && window.matchMedia('(max-width: 760px)').matches;
            let path = `M ${points[0].x} ${points[0].y}`;
            if (stackedWaste) {
                const gutter = Math.max(7, points[0].x - 22);
                path += ` C ${points[0].x} ${points[0].y + 20}, ${gutter} ${points[0].y + 20}, ${gutter} ${points[0].y + 42}`;
                path += ` L ${gutter} ${points[1].y - 34} C ${gutter} ${points[1].y - 12}, ${points[1].x} ${points[1].y - 20}, ${points[1].x} ${points[1].y}`;
            }
            for (let index = stackedWaste ? 2 : 1; index < points.length; index += 1) {
                const bend = name === 'main' ? (index % 2 ? 48 : -48) : (index === 1 ? (name === 'waste' ? 30 : -30) : (index % 2 ? 24 : -24));
                path += curve(points[index - 1], points[index], bend);
            }
            const base = svg.querySelector(`[data-journey-base="${name}"]`);
            const progress = svg.querySelector(`[data-journey-progress="${name}"]`);
            base.setAttribute('d', path);
            progress.setAttribute('d', path);
            const length = progress.getTotalLength();
            progress.style.strokeDasharray = String(length);
            paths[name] = { progress, dot: svg.querySelector(`[data-journey-dot="${name}"]`), length, start: points[0].y, end: points[points.length - 1].y };
        }
    };
    let ticking = false;
    const updateTimeline = () => {
        const viewportPoint = window.innerHeight * 0.58;
        const timelineTop = processTimeline.getBoundingClientRect().top;
        Object.values(paths).forEach(({ progress, dot, length, start, end }) => {
            const fraction = reducedMotion.matches ? 1 : Math.max(0, Math.min(1, (viewportPoint - timelineTop - start) / (end - start)));
            progress.style.strokeDashoffset = String(length * (1 - fraction));
            const position = progress.getPointAtLength(length * fraction);
            dot.setAttribute('cx', position.x);
            dot.setAttribute('cy', position.y);
            dot.style.opacity = fraction > 0 && fraction < 1 ? '1' : '0';
        });
        Object.values(groups).flat().forEach((step) => {
            const bounds = step.getBoundingClientRect();
            const marker = step.querySelector('.step-number').getBoundingClientRect();
            step.classList.toggle('is-complete', marker.bottom < viewportPoint);
            step.classList.toggle('is-active', marker.top <= viewportPoint && marker.bottom >= viewportPoint);
            if (bounds.top < window.innerHeight * 0.85) step.classList.add('is-visible');
        });
        ticking = false;
    };
    const requestTimelineUpdate = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateTimeline);
        }
    };
    drawPaths();
    updateTimeline();
    window.addEventListener('scroll', requestTimelineUpdate, { passive: true });
    window.addEventListener('resize', () => { drawPaths(); requestTimelineUpdate(); });
}

const heroWorkflow = document.querySelector('.hero-flow-body');
if (heroWorkflow && !reducedMotion.matches) {
    const workflowSteps = [...heroWorkflow.querySelectorAll('.hero-flow-core-step, .hero-flow-branch-steps li')];
    const branches = [...heroWorkflow.querySelectorAll('.hero-flow-branch')];
    let workflowTicking = false;
    const updateWorkflow = () => {
        const viewportPoint = window.innerHeight * 0.62;
        const coreSteps = [...heroWorkflow.querySelectorAll('.hero-flow-core-step')];
        const firstStep = coreSteps[0].getBoundingClientRect();
        const secondStep = coreSteps[1].getBoundingClientRect();
        const coreProgress = Math.max(0, Math.min(1, (viewportPoint - firstStep.top) / (secondStep.top - firstStep.top)));
        heroWorkflow.style.setProperty('--hero-core-progress', `${coreProgress * 100}%`);
        workflowSteps.forEach((step) => {
            const bounds = step.getBoundingClientRect();
            step.classList.toggle('is-current', bounds.top <= viewportPoint && bounds.bottom >= viewportPoint);
            step.classList.toggle('is-complete', bounds.bottom < viewportPoint);
            if (bounds.top < window.innerHeight * 0.88) {
                step.classList.add('is-visible');
            }
        });
        branches.forEach((branch) => {
            const items = [...branch.querySelectorAll('li')];
            const first = items[0].getBoundingClientRect();
            const last = items[items.length - 1].getBoundingClientRect();
            const branchProgress = Math.max(0, Math.min(1, (viewportPoint - first.top) / (last.bottom - first.top)));
            branch.style.setProperty('--branch-progress', `${branchProgress * 100}%`);
        });
        workflowTicking = false;
    };
    const requestWorkflowUpdate = () => {
        if (!workflowTicking) {
            workflowTicking = true;
            window.requestAnimationFrame(updateWorkflow);
        }
    };
    window.addEventListener('scroll', requestWorkflowUpdate, { passive: true });
    window.addEventListener('resize', requestWorkflowUpdate);
    updateWorkflow();
}
