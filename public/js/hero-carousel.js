document.querySelectorAll('[data-hero-carousel], [data-market-carousel]').forEach((carousel) => {
    const photos = [...carousel.querySelectorAll('img')];
    const controls = carousel.querySelector('.hero-carousel-controls');
    const counter = carousel.querySelector('[data-slide-number]');
    const isMarketCarousel = carousel.hasAttribute('data-market-carousel');
    let currentSlide = 0;

    if (photos.length < 2) {
        return;
    }

    if (isMarketCarousel) {
        const track = document.createElement('div');
        track.className = 'market-carousel-track';
        photos.forEach((photo) => {
            photo.hidden = false;
            track.appendChild(photo);
        });
        track.appendChild(photos[0].cloneNode(true));
        carousel.appendChild(track);
        const reducesMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let slide = 0;
        let timer = null;
        let pointerStartX = null;
        let pointerStartY = null;
        let interacting = false;
        let isHovered = false;
        const update = (animate = true) => {
            track.style.transition = animate && !reducesMotion ? 'transform .55s ease' : 'none';
            track.style.transform = `translateX(-${slide * 100}%)`;
        };
        const move = (direction) => {
            if (slide === photos.length) {
                slide = 0;
                update(false);
                track.getBoundingClientRect();
            }
            slide = direction > 0 ? slide + 1 : (slide - 1 + photos.length) % photos.length;
            update();
        };
        track.addEventListener('transitionend', () => {
            if (slide === photos.length) {
                slide = 0;
                update(false);
            }
        });
        const stop = () => { if (timer !== null) { clearInterval(timer); timer = null; } };
        const start = () => {
            if (!reducesMotion && !interacting && !isHovered && !document.hidden && timer === null) {
                timer = setInterval(() => move(1), 5000);
            }
        };
        carousel.addEventListener('pointerdown', (event) => {
            pointerStartX = event.clientX;
            pointerStartY = event.clientY;
            interacting = true;
            stop();
        });
        carousel.addEventListener('pointerup', (event) => {
            if (pointerStartX !== null && Math.abs(event.clientX - pointerStartX) > 35 && Math.abs(event.clientX - pointerStartX) > Math.abs(event.clientY - pointerStartY)) {
                move(event.clientX < pointerStartX ? 1 : -1);
            }
            pointerStartX = null;
            pointerStartY = null;
            interacting = false;
            start();
        });
        carousel.addEventListener('pointercancel', () => { pointerStartX = null; pointerStartY = null; interacting = false; start(); });
        carousel.addEventListener('mouseenter', () => { isHovered = true; stop(); });
        carousel.addEventListener('mouseleave', () => { isHovered = false; start(); });
        carousel.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                event.preventDefault();
                move(event.key === 'ArrowRight' ? 1 : -1);
            }
        });
        document.addEventListener('visibilitychange', () => { if (document.hidden) { stop(); } else { start(); } });
        start();
        return;
    }

    const moveSlide = (step) => {
        photos[currentSlide].hidden = true;

        currentSlide = (currentSlide + step + photos.length) % photos.length;
        photos[currentSlide].hidden = false;
        if (counter) {
            counter.textContent = String(currentSlide + 1).padStart(2, '0');
        }
    };

    if (controls) {
        controls.querySelectorAll('[data-slide-step]').forEach((button) => {
            button.addEventListener('click', () => moveSlide(Number(button.dataset.slideStep)));
        });

        controls.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                return;
            }

            event.preventDefault();
            moveSlide(event.key === 'ArrowLeft' ? -1 : 1);
        });

        controls.hidden = false;
    }

    if (!isMarketCarousel) {
        return;
    }

    const reducesMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const supportsHover = window.matchMedia('(hover: hover)').matches;
    let slideshowTimer = null;
    let isPaused = false;
    let isHovered = false;
    let pointerStartX = null;

    const stopSlideshow = () => {
        if (slideshowTimer !== null) {
            window.clearInterval(slideshowTimer);
            slideshowTimer = null;
        }
    };

    const startSlideshow = () => {
        if (reducesMotion || isPaused || isHovered || document.hidden || slideshowTimer !== null) {
            return;
        }

        slideshowTimer = window.setInterval(() => moveSlide(1), 3000);
    };

    const restartSlideshow = () => {
        stopSlideshow();
        startSlideshow();
    };

    carousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            moveSlide(event.key === 'ArrowLeft' ? -1 : 1);
            restartSlideshow();
        } else if (event.key === ' ') {
            event.preventDefault();
            isPaused = !isPaused;
            restartSlideshow();
        }
    });

    carousel.addEventListener('pointerdown', (event) => {
        pointerStartX = event.clientX;
    });

    carousel.addEventListener('pointerup', (event) => {
        if (pointerStartX !== null && Math.abs(event.clientX - pointerStartX) > 40) {
            moveSlide(event.clientX < pointerStartX ? 1 : -1);
            restartSlideshow();
        }

        pointerStartX = null;
    });

    carousel.addEventListener('pointercancel', () => {
        pointerStartX = null;
    });

    if (supportsHover) {
        carousel.addEventListener('mouseenter', () => {
            isHovered = true;
            stopSlideshow();
        });

        carousel.addEventListener('mouseleave', () => {
            isHovered = false;
            startSlideshow();
        });
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopSlideshow();
        } else {
            startSlideshow();
        }
    });

    startSlideshow();
});

const marketLightbox = document.querySelector('[data-market-lightbox]');
if (marketLightbox) {
    const preview = marketLightbox.querySelector('img');
    const close = () => marketLightbox.close();
    marketLightbox.querySelector('[data-lightbox-close]').addEventListener('click', close);
    marketLightbox.addEventListener('click', (event) => {
        if (event.target === marketLightbox) close();
    });
    document.querySelectorAll('[data-lightbox-gallery]').forEach((gallery) => {
        let startX = null;
        let wasSwiped = false;
        gallery.addEventListener('pointerdown', (event) => { startX = event.clientX; wasSwiped = false; });
        gallery.addEventListener('pointerup', (event) => { wasSwiped = startX !== null && Math.abs(event.clientX - startX) > 35; startX = null; });
        const open = () => {
            const photo = [...gallery.querySelectorAll('img')].find((image) => !image.hidden && image.getBoundingClientRect().left >= gallery.getBoundingClientRect().left - 2) || gallery.querySelector('img');
            if (!photo) return;
            preview.src = photo.currentSrc || photo.src;
            preview.alt = gallery.dataset.productName || '';
            marketLightbox.showModal();
        };
        gallery.addEventListener('click', () => { if (!wasSwiped) open(); wasSwiped = false; });
        gallery.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') { event.preventDefault(); open(); }
        });
    });
}

const testimonialCarousel = document.querySelector('[data-testimonial-carousel]');
if (testimonialCarousel) {
    const cards = [...testimonialCarousel.querySelectorAll('.testimonial-card')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;
    let dragging = false;
    let pointerStartX = null;
    let activePointerId = null;
    const render = () => {
        const mobile = window.matchMedia('(max-width: 760px)').matches;
        const spacing = mobile ? testimonialCarousel.clientWidth : testimonialCarousel.clientWidth / 3;
        const stringHeight = testimonialCarousel.querySelector('.testimonial-hanging-line').getBoundingClientRect().height;
        cards.forEach((card, index) => {
            let offset = (index - current + cards.length) % cards.length;
            if (offset > cards.length / 2) offset -= cards.length;
            if (cards.length === 2 && index !== current) offset = 1;
            card.style.setProperty('--card-shift', `${offset * spacing}px`);
            const cardCentre = testimonialCarousel.clientWidth / 2 + offset * spacing;
            const curveProgress = (cardCentre / testimonialCarousel.clientWidth * 1000 + 40) / 1080;
            const stringY = (20 + 310 * curveProgress * (1 - curveProgress)) * stringHeight / 145 + 2;
            card.style.setProperty('--card-top', `${stringY + 65}px`);
            card.dataset.position = Math.abs(offset) <= 1 ? String(offset) : 'hidden';
            card.setAttribute('aria-hidden', mobile && offset !== 0 || Math.abs(offset) > 1 ? 'true' : 'false');
        });
    };
    const stop = () => { if (timer !== null) { clearInterval(timer); timer = null; } };
    const start = () => {
        if (cards.length > 1 && !reducedMotion && !dragging && !document.hidden && timer === null) {
            timer = setInterval(() => { current = (current + 1) % cards.length; render(); }, 5000);
        }
    };
    const move = (direction) => { current = (current + direction + cards.length) % cards.length; render(); stop(); start(); };
    testimonialCarousel.addEventListener('dragstart', (event) => event.preventDefault());
    testimonialCarousel.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        if (event.pointerType === 'mouse') event.preventDefault();
        activePointerId = event.pointerId;
        pointerStartX = event.clientX;
        dragging = true;
        testimonialCarousel.setPointerCapture(event.pointerId);
        stop();
    });
    testimonialCarousel.addEventListener('pointerup', (event) => {
        if (event.pointerId !== activePointerId) return;
        const swipeDirection = pointerStartX !== null && Math.abs(event.clientX - pointerStartX) > 35
            ? (event.clientX < pointerStartX ? 1 : -1)
            : null;
        pointerStartX = null;
        activePointerId = null;
        dragging = false;
        if (swipeDirection !== null) move(swipeDirection);
        start();
    });
    testimonialCarousel.addEventListener('pointercancel', (event) => {
        if (event.pointerId !== activePointerId) return;
        pointerStartX = null;
        activePointerId = null;
        dragging = false;
        start();
    });
    testimonialCarousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            move(event.key === 'ArrowRight' ? 1 : -1);
        }
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });
    window.addEventListener('resize', render);
    render();
    start();
}

const marketScroll = document.querySelector('[data-market-scroll]');
if (marketScroll) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let timer = null;
    let resumeTimer = null;
    let visible = false;
    let hovering = false;
    let focused = false;
    const stop = () => { if (timer !== null) { clearInterval(timer); timer = null; } };
    const start = () => {
        if (!reducedMotion && visible && !hovering && !focused && !document.hidden && marketScroll.scrollHeight > marketScroll.clientHeight + 2 && timer === null) {
            timer = setInterval(() => {
                const cards = [...marketScroll.querySelectorAll('.material-card')];
                const nextRow = cards.find((card) => card.offsetTop > marketScroll.scrollTop + 8);
                const maxScroll = marketScroll.scrollHeight - marketScroll.clientHeight;
                const target = marketScroll.scrollTop >= maxScroll - 4 ? 0 : Math.min(nextRow ? nextRow.offsetTop : maxScroll, maxScroll);
                marketScroll.scrollTo({ top: target, behavior: 'smooth' });
            }, 5000);
        }
    };
    const pauseForInteraction = () => {
        stop();
        if (resumeTimer !== null) clearTimeout(resumeTimer);
        resumeTimer = setTimeout(() => { resumeTimer = null; start(); }, 8000);
    };
    marketScroll.addEventListener('wheel', pauseForInteraction, { passive: true });
    marketScroll.addEventListener('touchstart', pauseForInteraction, { passive: true });
    marketScroll.addEventListener('pointerdown', pauseForInteraction);
    marketScroll.addEventListener('mouseenter', () => { hovering = true; stop(); });
    marketScroll.addEventListener('mouseleave', () => { hovering = false; start(); });
    marketScroll.addEventListener('focusin', () => { focused = true; stop(); });
    marketScroll.addEventListener('focusout', () => { focused = false; start(); });
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });
    window.addEventListener('resize', () => { stop(); start(); });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            visible = entries[0].isIntersecting;
            if (visible) start(); else stop();
        }, { threshold: 0.2 }).observe(marketScroll);
    } else {
        visible = true;
        start();
    }
}
