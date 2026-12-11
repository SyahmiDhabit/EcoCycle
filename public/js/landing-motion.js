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
        '.about-intro',
        '.company-map-section .landing-container',
        '.purpose-grid',
        '.features-section .section-title',
        '.feature-grid',
        '.how-landing-section .section-title',
        '.process-grid',
        '.marketplace-heading',
        '.market-grid',
        '.impact-layout',
        '.cta-content',
    ].join(', ')).forEach((element) => {
        if (!reducedMotion.matches) reveal.observe(element);
    });
}
