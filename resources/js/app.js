if (document.querySelector('#quick')) import('./commands.js');
if (document.querySelector('#monitor')) import('./monitor.js');
if (document.querySelector('#search')) import('./picker.js');
if (document.querySelector('.storybook')) import('./story.js');

// Drive width and spacing from the same eased progress, including direction changes.
const header = document.querySelector('header');
let fold = 0, target = 0, frame;
function paintHeader() {
    const remaining = target - fold;
    fold = Math.abs(remaining) < .001 ? target : fold + remaining * .18;
    header.style.setProperty('--fold', fold.toFixed(4));
    frame = fold === target ? null : requestAnimationFrame(paintHeader);
}
function followScroll() {
    const still = document.documentElement.hasAttribute('data-still');
    target = still ? 0 : Math.min(1, Math.max(0, scrollY / 190));
    if (still) fold = 0;
    if (!frame) frame = requestAnimationFrame(paintHeader);
}
followScroll();
addEventListener('scroll', followScroll, {passive:true});
new MutationObserver(followScroll).observe(document.documentElement, {attributeFilter:['data-still']});

const menu = document.querySelector('#menu');
if (menu) {
    const links = document.getElementById(menu.getAttribute('aria-controls'));
    const toggle = open => menu.setAttribute('aria-expanded', String(open));
    // The CSS breakpoint depends on both available width and text size.
    new ResizeObserver(() => {
        if (!menu.offsetWidth) toggle(false);
    }).observe(menu);
    menu.addEventListener('click', () => {
        const open = menu.getAttribute('aria-expanded') !== 'true';
        toggle(open);
        if (open) links.querySelector('a').focus();
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) toggle(false);
    });
    document.addEventListener('focusin', event => {
        if (!links.contains(event.target) && event.target !== menu) toggle(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            toggle(false);
            menu.focus();
        }
    });
}

for (const button of document.querySelectorAll('.reveal-key')) {
    const input = button.parentElement.querySelector('input');
    button.hidden = false;
    button.onclick = () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(reveal));
    };
}

for (const dock of document.querySelectorAll('.dock')) {
    const move = () => {
        const target = dock.querySelector('a:hover') || dock.querySelector(':focus-visible') || dock.querySelector('[aria-current]');
        dock.style.setProperty('--lit', target ? 1 : 0);
        if (!target) return;
        for (const [name,value] of Object.entries({
            x:target.offsetLeft, y:target.offsetTop, w:target.offsetWidth, h:target.offsetHeight,
        })) dock.style.setProperty('--' + name, value + 'px');
    };
    for (const type of ['pointerover','pointerleave','focusin','focusout']) {
        dock.addEventListener(type, () => requestAnimationFrame(move));
    }
    const resizer = new ResizeObserver(move);
    resizer.observe(dock);
    for (const link of dock.children) resizer.observe(link);
    new MutationObserver(move).observe(dock, { subtree:true, attributeFilter:['aria-current'] });
}

const mouse = matchMedia('(hover:hover) and (pointer:fine) and (forced-colors:none)');
document.addEventListener('pointerdown', event => {
    if (!mouse.matches || event.pointerType !== 'mouse' || event.button !== 0 ||
        document.documentElement.matches('[data-native],[data-still]') ||
        !event.target.closest('a,button:not(.reveal-key),summary')) return;
    const pulse = document.createElement('span');
    pulse.className = 'bloom';
    pulse.setAttribute('aria-hidden','true');
    pulse.style.left = event.clientX + 'px';
    pulse.style.top = event.clientY + 'px';
    document.body.append(pulse);
    setTimeout(() => pulse.remove(), 450);
});

// Only public account links need a shared slide. Never animate a submitted form.
const accountMotion = document.querySelector('#account-motion');
if (accountMotion) {
    const sync = () => {
        accountMotion.disabled = document.documentElement.hasAttribute('data-still') ||
            !!document.querySelector('.reveal-key[aria-pressed=true]');
    };
    sync();
    new MutationObserver(sync).observe(document.documentElement, { attributeFilter:['data-still'] });
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (event.target.closest('.reveal-key') || link) sync();
        if (link && !link.matches('.account-book a, .guest a, #tour a[href="/register"]')) {
            accountMotion.disabled = true;
        }
    });
    document.addEventListener('submit', event => {
        if (event.target.closest('dialog') || event.defaultPrevented) return;
        accountMotion.disabled = true;
        event.target.setAttribute('aria-busy', 'true');
    });
    addEventListener('pageshow', () => {
        document.querySelector('.compact form')?.removeAttribute('aria-busy');
        sync();
    });
}
