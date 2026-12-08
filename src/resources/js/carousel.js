import Splide from '@splidejs/splide';

// Sem padding de espiada: só entra card inteiro. O que não cabe vai no passo da seta.
const options = {
    type: 'slide',
    perPage: 3,
    perMove: 1,
    gap: '1rem',
    arrows: true,
    pagination: false,
    breakpoints: {
        768: {
            perPage: 1,
        },
        1024: {
            perPage: 2,
        },
    },
};

function initShowcaseCarousels() {
    document.querySelectorAll('.showcase-carousel').forEach((carousel) => {
        if (carousel.classList.contains('is-initialized')) {
            return;
        }

        new Splide(carousel, options).mount();
    });
}

document.addEventListener('DOMContentLoaded', initShowcaseCarousels);
document.addEventListener('livewire:navigated', initShowcaseCarousels);
