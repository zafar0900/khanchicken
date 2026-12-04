import './bootstrap';
import gsap from 'gsap';

const dropdown = document.querySelector('[data-dropdown]');
const dropdownToggle = dropdown?.querySelector('[data-dropdown-toggle]');
const dropdownMenu = dropdown?.querySelector('[data-dropdown-menu]');

function setDropdown(open) {
    dropdownMenu.classList.toggle('hidden', !open);
    dropdownToggle.setAttribute('aria-expanded', open);

    if (open) {
        gsap.fromTo(dropdownMenu, { y: -8, opacity: 0 }, { y: 0, opacity: 1, duration: 0.25, ease: 'power2.out' });
    }
}

dropdownToggle?.addEventListener('click', (event) => {
    event.stopPropagation();
    setDropdown(dropdownMenu.classList.contains('hidden'));
});

document.addEventListener('click', (event) => {
    if (dropdown && !dropdown.contains(event.target)) setDropdown(false);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && dropdown) setDropdown(false);
});

const menuToggle = document.querySelector('[data-admin-menu-toggle]');
const mobileMenu = document.querySelector('[data-admin-menu]');

menuToggle?.addEventListener('click', () => {
    const open = mobileMenu.classList.toggle('hidden') === false;
    menuToggle.setAttribute('aria-expanded', open);
});

// Success messages fade away after 5 seconds, errors stay until the page changes
document.querySelectorAll('[data-flash][role="status"]').forEach((flash) => {
    setTimeout(() => {
        gsap.set(flash, { overflow: 'hidden' });
        gsap.to(flash, {
            opacity: 0,
            height: 0,
            marginBottom: 0,
            paddingTop: 0,
            paddingBottom: 0,
            duration: 0.4,
            ease: 'power2.in',
            onComplete: () => flash.remove(),
        });
    }, 5000);
});

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    gsap.from('[data-animate]', {
        y: 24,
        opacity: 0,
        duration: 0.6,
        stagger: 0.07,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
    });
}
