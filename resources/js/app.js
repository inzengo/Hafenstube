import { createApp } from 'vue';
import '@fontsource/cormorant-garamond/500.css';
import '@fontsource/cormorant-garamond/600.css';
import '@fontsource/cormorant-garamond/500-italic.css';
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import './style.css';
import ReserveForm from './components/ReserveForm.vue';

/*
 * De pagina's worden op de server gerenderd (SEO). Hier alleen de interactie:
 * header, open/dicht-status, zoeken in de menukaart en het reserveerformulier (Vue).
 */

// --- Header: vaste balk + mobiel menu ---------------------------------------
const header = document.querySelector('[data-header]');
const burger = document.querySelector('[data-burger]');
const nav = document.querySelector('[data-nav]');

const onScroll = () => header?.classList.toggle('is-scrolled', window.scrollY > 40);
onScroll();
window.addEventListener('scroll', onScroll, { passive: true });

burger?.addEventListener('click', () => {
    const open = burger.getAttribute('aria-expanded') !== 'true';
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Menu sluiten' : 'Menu openen');
    nav.classList.toggle('open', open);
    header.classList.toggle('nav-open', open);
});
nav?.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => {
    burger?.setAttribute('aria-expanded', 'false');
    nav.classList.remove('open');
    header.classList.remove('nav-open');
}));

// --- Open/dicht-status op basis van de openingstijden ------------------------
const statusEl = document.querySelector('[data-open-status]');
const todayWeekday = new Date().getDay() || 7; // ma = 1 … zo = 7
document.querySelectorAll(`[data-weekday="${todayWeekday}"]`).forEach((el) => el.classList.add('today'));

if (statusEl) {
    const hours = JSON.parse(statusEl.dataset.hours);
    const today = hours.find((h) => h.weekday === todayWeekday);
    const toMin = (t) => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
    const now = new Date();
    const mins = now.getHours() * 60 + now.getMinutes();
    let text = 'Vandaag gesloten';
    let open = false;
    if (today && !today.closed) {
        if (mins < toMin(today.open)) text = `Vandaag open vanaf ${today.open}`;
        else if (mins < toMin(today.close)) { text = `Nu open tot ${today.close}`; open = true; }
        else text = 'Nu gesloten';
    }
    statusEl.querySelector('[data-open-text]').textContent = text;
    statusEl.classList.toggle('is-open', open);
}

// --- Menukaart: zoeken + actieve sectie in de balk ----------------------------
const search = document.querySelector('[data-menu-search]');
if (search) {
    const normalize = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const items = [...document.querySelectorAll('[data-menu-item]')];
    const cats = [...document.querySelectorAll('[data-menu-cat]')];
    const sections = [...document.querySelectorAll('[data-menu-section]')];
    const empty = document.querySelector('[data-menu-empty]');
    const chips = document.querySelector('[data-menu-chips]');

    search.addEventListener('input', () => {
        const q = normalize(search.value.trim());
        items.forEach((el) => { el.hidden = q && !el.dataset.search.includes(q); });
        cats.forEach((el) => { el.hidden = !!q && !el.querySelector('[data-menu-item]:not([hidden])'); });
        sections.forEach((el) => { el.hidden = !!q && !el.querySelector('[data-menu-cat]:not([hidden])'); });
        empty.hidden = !q || cats.some((el) => !el.hidden);
        chips.hidden = !!q;
    });

    // Markeer het onderdeel (Eten/Drinken/Wijn) dat nu in beeld is
    const links = [...document.querySelectorAll('[data-section-link]')];
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                links.forEach((l) => l.classList.toggle('active', l.dataset.sectionLink === entry.target.id));
                chips.querySelectorAll('a').forEach((a) => { a.hidden = a.dataset.section !== entry.target.id; });
            }
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    sections.forEach((s) => observer.observe(s));
}

// --- Animaties bij in beeld komen ---------------------------------------------
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealEls = document.querySelectorAll('[data-reveal]');
if (reduceMotion || !('IntersectionObserver' in window)) {
    revealEls.forEach((el) => el.classList.add('is-visible'));
} else {
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    revealEls.forEach((el) => revealObserver.observe(el));

    // Subtiele parallax op de grote foto's
    const parallax = [...document.querySelectorAll('[data-parallax]')];
    if (parallax.length) {
        let ticking = false;
        const update = () => {
            parallax.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.bottom < 0 || rect.top > window.innerHeight) return;
                el.style.setProperty('--parallax', `${Math.round(rect.top * -0.18)}px`);
            });
            ticking = false;
        };
        window.addEventListener('scroll', () => { if (!ticking) { requestAnimationFrame(update); ticking = true; } }, { passive: true });
        update();
    }
}

// Mobiele "Reserveer"-knop verbergen zodra het formulier zelf in beeld is
const mobileCta = document.querySelector('.mobile-cta');
const reserveSection = document.getElementById('reserveren');
if (mobileCta && reserveSection && 'IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => mobileCta.classList.toggle('is-hidden', entry.isIntersecting), { threshold: 0.05 })
        .observe(reserveSection);
}

// --- Reserveerformulier (Vue-eiland) -----------------------------------------
const reserveEl = document.getElementById('reserve-form');
if (reserveEl) {
    createApp(ReserveForm, {
        config: JSON.parse(reserveEl.dataset.config),
        contact: JSON.parse(reserveEl.dataset.contact),
    }).mount(reserveEl);
}
