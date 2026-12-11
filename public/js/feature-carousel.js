(() => {
    const carousel = document.querySelector('[data-feature-carousel]');
    if (!carousel) return;

    const viewport = carousel.querySelector('[data-feature-viewport]');
    const slides = [...carousel.querySelector('[data-feature-track]').children];
    if (slides.length < 2) return;

    const featureSection = carousel.closest('.features-section');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const slideStep = () => slides[1].getBoundingClientRect().left - slides[0].getBoundingClientRect().left;
    const currentIndex = () => Math.round(viewport.scrollLeft / slideStep());

    const showFeature = (index, scrollPage = false, instant = false) => {
        const targetIndex = Math.max(0, Math.min(index, slides.length - 1));
        viewport.scrollTo({
            left: targetIndex * slideStep(),
            behavior: instant || reducedMotion.matches ? 'auto' : 'smooth',
        });
        if (scrollPage) {
            featureSection.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'start' });
        }
    };

    let dragStart = null;
    viewport.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'touch' || event.button !== 0) return;
        dragStart = { pointerId: event.pointerId, x: event.clientX, scrollLeft: viewport.scrollLeft, moved: false };
        viewport.classList.add('is-dragging');
        viewport.setPointerCapture(event.pointerId);
    });
    viewport.addEventListener('pointermove', (event) => {
        if (!dragStart || event.pointerId !== dragStart.pointerId) return;
        const distance = event.clientX - dragStart.x;
        if (Math.abs(distance) > 4) dragStart.moved = true;
        if (dragStart.moved) viewport.scrollLeft = dragStart.scrollLeft - distance;
    });

    const endDrag = (event) => {
        if (!dragStart || event.pointerId !== dragStart.pointerId) return;
        const moved = dragStart.moved;
        dragStart = null;
        viewport.classList.remove('is-dragging');
        if (viewport.hasPointerCapture(event.pointerId)) viewport.releasePointerCapture(event.pointerId);
        if (moved) showFeature(currentIndex());
    };
    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('dragstart', (event) => event.preventDefault());

    viewport.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Home') showFeature(0);
        else if (event.key === 'End') showFeature(slides.length - 1);
        else showFeature(currentIndex() + (event.key === 'ArrowRight' ? 1 : -1));
    });

    const featureIndexFromHash = () => slides.findIndex((slide) => `#${slide.id}` === window.location.hash);
    const openHashFeature = () => {
        const index = featureIndexFromHash();
        if (index !== -1) showFeature(index, true);
    };

    document.querySelectorAll('a[href^="#feature-"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const index = slides.findIndex((slide) => `#${slide.id}` === link.getAttribute('href'));
            if (index === -1) return;
            event.preventDefault();
            window.history.pushState(null, '', link.getAttribute('href'));
            showFeature(index, true);
        });
    });
    window.addEventListener('hashchange', openHashFeature);
    window.addEventListener('popstate', openHashFeature);

    const initialIndex = featureIndexFromHash();
    if (initialIndex !== -1) requestAnimationFrame(() => showFeature(initialIndex, false, true));
})();
