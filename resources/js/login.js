import './bootstrap';
import gsap from 'gsap';
import { createLogoParticles } from './scenes/logo-particles';

const canvas = document.querySelector('[data-login-canvas]');

// The side panel is hidden on small screens, so skip WebGL there
if (canvas && canvas.offsetParent !== null) {
    const scene = createLogoParticles(canvas, { logo: canvas.dataset.logo, dark: true, dust: 250 });
    scene.group.position.y = 0.45;
    scene.group.scale.setScalar(0.82);

    scene.ready.then(() => {
        gsap.to(scene.uniforms.uProgress, { value: 1, duration: 3, ease: 'power2.inOut' });
    });
}

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    gsap.timeline({ defaults: { ease: 'power3.out', clearProps: 'opacity,transform' } })
        .from('[data-login-card] > *', { y: 30, opacity: 0, duration: 0.7, stagger: 0.08 })
        .from('[data-field]', { y: 20, opacity: 0, duration: 0.5, stagger: 0.07 }, '-=0.4')
        .from('[data-login-intro] > *', { x: -40, opacity: 0, duration: 0.8, stagger: 0.15 }, 0.2);
}

const form = document.querySelector('[data-login-form]');
const alertBox = document.querySelector('[data-login-alert]');
const submitButton = form.querySelector('button[type="submit"]');
const submitLabel = form.querySelector('[data-submit-label]');

document.querySelector('[data-toggle-password]').addEventListener('click', (event) => {
    const input = document.getElementById('password');
    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    event.currentTarget.textContent = showing ? 'Show' : 'Hide';
});

function clearErrors() {
    alertBox.classList.add('hidden');
    form.querySelectorAll('[data-error]').forEach((el) => {
        el.textContent = '';
        el.classList.add('hidden');
    });
}

function showAlert(message) {
    alertBox.textContent = message;
    alertBox.classList.remove('hidden');
    gsap.fromTo(form, { x: -10 }, { x: 0, duration: 0.5, ease: 'elastic.out(1, 0.3)' });
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearErrors();

    submitButton.disabled = true;
    submitLabel.textContent = 'Logging in...';

    try {
        const { data } = await window.axios.post(form.action, new FormData(form));
        window.location.href = data.redirect_url;
    } catch (error) {
        const response = error.response;

        if (response?.status === 422 && response.data.errors) {
            Object.entries(response.data.errors).forEach(([field, messages]) => {
                const el = form.querySelector(`[data-error="${field}"]`);
                if (el) {
                    el.textContent = messages[0];
                    el.classList.remove('hidden');
                }
            });
            showAlert('Please check the highlighted fields.');
        } else if (response?.status === 429) {
            showAlert('Too many attempts. Please wait a minute and try again.');
        } else {
            showAlert(response?.data?.message ?? 'Something went wrong. Please try again.');
        }

        submitButton.disabled = false;
        submitLabel.textContent = 'Log in';
    }
});
