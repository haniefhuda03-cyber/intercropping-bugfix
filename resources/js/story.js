import { setupGuide } from './guide.js';

export function setupStory(signal) {
    setupGuide();

    const links = document.querySelectorAll('.tour a[href*="#"]');
    const hero = document.querySelector('.hero');
    const motion = document.querySelector('#motion');
    const still = () => document.documentElement.hasAttribute('data-still');
    let paused = false;

    function scroll() {
        const active = [...links].filter(a => document.querySelector(a.hash).getBoundingClientRect().top < innerHeight * .35).at(-1);
        for (const a of links) {
            if (a !== active) a.removeAttribute('aria-current');
            else if (!a.hasAttribute('aria-current')) a.setAttribute('aria-current', 'location');
        }
        const distance = paused || still() ? 0 : Math.min(1,scrollY / hero.offsetHeight);
        hero.style.setProperty('--depth', distance*48 + 'px');
        hero.style.setProperty('--zoom', 1 + distance*.075);
    }
    scroll();
    addEventListener('scroll', scroll, { passive: true, signal });

    function closePin(event) {
        const pin = hero.querySelector('details[open]');
        if (!pin) return;
        if (event.key === 'Escape') pin.querySelector('summary').focus();
        else if (event.type === 'keydown' || pin.contains(event.target)) return;
        pin.open = false;
    }
    document.addEventListener('keydown', closePin, {signal});
    document.addEventListener('click', closePin, {signal});
    document.addEventListener('focusin', closePin, {signal});

    function syncMotion() {
        document.body.classList.toggle('paused', paused);
        motion.setAttribute('aria-label', paused ? 'Lanjutkan animasi' : 'Jeda animasi');
        scroll();
    }

    motion.hidden = false;
    motion.onclick = () => {
        paused = !paused;
        syncMotion();
    };
    const observer = new MutationObserver(syncMotion);
    signal.addEventListener('abort', () => observer.disconnect(), {once:true});
    observer.observe(document.documentElement, {attributeFilter:['data-still','data-theme']});
}
