document.querySelectorAll('[data-hero-carousel], [data-market-carousel]').forEach((carousel) => {
    const photos = [...carousel.querySelectorAll('img')];
    const controls = carousel.querySelector('.hero-carousel-controls');
    const counter = carousel.querySelector('[data-slide-number]');
    const isMarketCarousel = carousel.hasAttribute('data-market-carousel');
    let currentSlide = 0;

    if (photos.length < 2) {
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
