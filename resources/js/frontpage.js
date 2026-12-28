import Alpine from 'alpinejs';
import Swiper from 'swiper/bundle';
import './certificate-renderer';
import { initHimatifSplashScreen } from './splash-assembly';
import { initSubmitGuard } from './submit-guard';

window.Alpine = Alpine;
window.Swiper = Swiper;

Alpine.start();

/**
 * Shared scroll & entrance animation observer for Frontpage sections.
 */
window.initHimatifAnimations = function initHimatifAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px',
    };

    const verticalObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.remove('opacity-0', 'translate-y-8');
                entry.target.classList.add('opacity-100', 'translate-y-0');
                verticalObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const leftObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.remove('opacity-0', '-translate-x-8');
                entry.target.classList.add('opacity-100', 'translate-x-0');
                leftObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const rightObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.remove('opacity-0', 'translate-x-8');
                entry.target.classList.add('opacity-100', 'translate-x-0');
                rightObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('[data-animate], [data-animate-scroll]').forEach((el) => {
        verticalObserver.observe(el);
    });

    document.querySelectorAll('[data-animate-left]').forEach((el) => {
        leftObserver.observe(el);
    });

    document.querySelectorAll('[data-animate-right]').forEach((el) => {
        rightObserver.observe(el);
    });
};

document.addEventListener('DOMContentLoaded', () => {
    initHimatifSplashScreen();
    window.initHimatifAnimations();
    initSubmitGuard();
});
