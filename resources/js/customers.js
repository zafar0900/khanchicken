import { initSiteNav } from './site-nav';

const navbar = document.querySelector('[data-navbar]');
const searchForm = document.querySelector('[data-customer-search]');
const results = document.querySelector('[data-results]');

// No hero behind the navbar here, so it gets its background as soon as the page moves
const updateNavbar = () => navbar.classList.toggle('is-scrolled', window.scrollY > 10);
window.addEventListener('scroll', updateNavbar, { passive: true });
updateNavbar();

let timer = null;
let pending = null;

// Swap in the new list without a reload, the form still works as a plain GET without JS
async function search() {
    const params = new URLSearchParams(new FormData(searchForm));
    if (!params.get('search')) params.delete('search');
    const url = `${searchForm.action}${params.size ? `?${params}` : ''}`;

    pending?.abort();
    const controller = new AbortController();
    pending = controller;

    try {
        const html = await fetch(url, { signal: controller.signal }).then((response) => response.text());
        const next = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-results]');
        results.replaceChildren(...next.childNodes);
        history.replaceState(null, '', url);
    } catch (error) {
        if (error.name !== 'AbortError') window.location.href = url;
    }
}

searchForm.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    search();
});

searchForm.search.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(search, 300);
});

initSiteNav();
