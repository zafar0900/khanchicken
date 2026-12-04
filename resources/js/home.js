import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createLogoParticles } from './scenes/logo-particles';

gsap.registerPlugin(ScrollTrigger);

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function splitWords(element) {
    const words = element.textContent.trim().split(/\s+/);
    element.innerHTML = words
        .map((word) => `<span class="word-mask"><span>${word}</span></span>`)
        .join(' ');
    return element.querySelectorAll('.word-mask > span');
}

const navbar = document.querySelector('[data-navbar]');
ScrollTrigger.create({
    start: 80,
    onToggle: ({ isActive }) => navbar.classList.toggle('is-scrolled', isActive),
});

const canvas = document.querySelector('[data-hero-canvas]');
const hero = canvas ? createLogoParticles(canvas, { logo: canvas.dataset.logo }) : null;

if (!reduceMotion) {
    const heroWords = splitWords(document.querySelector('[data-hero-title]'));

    const intro = gsap.timeline({ defaults: { ease: 'power4.out' } });
    intro
        .from(navbar, { y: -40, opacity: 0, duration: 0.8 })
        .from(heroWords, { yPercent: 110, duration: 1.1, stagger: 0.07 }, '-=0.4')
        .from('[data-hero-fade]', { y: 24, opacity: 0, duration: 0.8, stagger: 0.12 }, '-=0.7')
        .from('[data-hero-badge]', { scale: 0.6, opacity: 0, duration: 0.6, stagger: 0.08, ease: 'back.out(2)' }, '-=0.5');

    if (hero) {
        hero.ready.then(() => {
            gsap.to(hero.uniforms.uProgress, { value: 1, duration: 3.2, ease: 'power2.inOut' });
        });

        gsap.to(hero.uniforms.uScatter, {
            value: 1,
            ease: 'power1.in',
            scrollTrigger: { trigger: '[data-hero]', start: 'top top', end: 'bottom top', scrub: true },
        });
    }

    gsap.to('[data-marquee]', { xPercent: -50, duration: 28, ease: 'none', repeat: -1 });

    document.querySelectorAll('[data-split]').forEach((title) => {
        gsap.from(splitWords(title), {
            yPercent: 110,
            duration: 0.9,
            stagger: 0.05,
            ease: 'power3.out',
            scrollTrigger: { trigger: title, start: 'top 85%' },
        });
    });

    ScrollTrigger.batch('[data-reveal]', {
        start: 'top 88%',
        once: true,
        onEnter: (items) => gsap.from(items, { y: 50, opacity: 0, duration: 0.9, stagger: 0.12, ease: 'power3.out' }),
    });

    gsap.from('[data-step-line]', {
        scaleX: 0,
        transformOrigin: 'left center',
        ease: 'none',
        scrollTrigger: { trigger: '[data-steps]', start: 'top 75%', end: 'bottom 60%', scrub: true },
    });

    gsap.from('[data-app-phone]', {
        y: 120,
        rotate: 8,
        ease: 'none',
        scrollTrigger: { trigger: '[data-app]', start: 'top bottom', end: 'bottom top', scrub: true },
    });

    document.querySelectorAll('.tilt-card').forEach((card) => {
        const rotateX = gsap.quickTo(card, 'rotationX', { duration: 0.5, ease: 'power3.out' });
        const rotateY = gsap.quickTo(card, 'rotationY', { duration: 0.5, ease: 'power3.out' });

        card.addEventListener('pointermove', (event) => {
            const box = card.getBoundingClientRect();
            const x = (event.clientX - box.left) / box.width - 0.5;
            const y = (event.clientY - box.top) / box.height - 0.5;
            rotateY(x * 14);
            rotateX(-y * 14);
        });

        card.addEventListener('pointerleave', () => {
            rotateX(0);
            rotateY(0);
        });
    });
}

const menuButton = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

menuButton?.addEventListener('click', () => {
    const open = mobileMenu.classList.toggle('hidden') === false;
    menuButton.setAttribute('aria-expanded', open);
});

mobileMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        mobileMenu.classList.add('hidden');
        menuButton.setAttribute('aria-expanded', false);
    });
});
