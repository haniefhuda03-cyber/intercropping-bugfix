// Laravel remains responsible for routing, redirects, authorization and validation.
const main = document.querySelector('#main');
const notice = document.querySelector('#navigation-status');
const session = () => document.querySelector('header form input[name="_token"]')?.value;
const channel = 'BroadcastChannel' in window ? new BroadcastChannel('intercropping.session') : null;
let request, writing = false, page, current = location.href, transition;

function clearPrivateView() {
    request?.abort();
    page?.abort();
    main.replaceChildren();
    document.querySelector('#commands')?.remove();
}

function reloadSession() {
    clearPrivateView();
    location.reload();
}

function renderHeader(incoming) {
    const header = document.querySelector('header');
    const links = node => [...node.querySelectorAll('a')];
    const old = links(header), next = links(incoming);
    // Keep the menu and theme controls mounted while only the active tab changes.
    if (old.length === next.length && old.every((a,i) => a.pathname === next[i].pathname)
        && !!header.querySelector('#menu') === !!incoming.querySelector('#menu')
        && session() === incoming.querySelector('[name="_token"]')?.value) {
        old.forEach((a,i) => {
            a.href = next[i].href;
            if (next[i].ariaCurrent) a.ariaCurrent = next[i].ariaCurrent;
            else a.removeAttribute('aria-current');
        });
        return;
    }
    incoming.querySelector('.appearance').replaceWith(header.querySelector('.appearance'));
    header.replaceWith(incoming);
}

export function startNavigation(mount) {
    function activate() {
        page = new AbortController();
        mount(page.signal);
    }
    activate();
    if (!AbortSignal.any || !AbortSignal.timeout) return;

    async function visit(url, {form, replace = false, restore} = {}) {
        if (writing) return;
        transition?.skipTransition();
        request?.abort();
        const controller = request = new AbortController();
        const post = form?.method === 'post';
        const previousToken = session();
        writing = post;
        const body = form && new FormData(form);
        const header = document.querySelector('header');
        const lock = pending => {
            if (post) main.inert = header.inert = pending;
        };
        lock(true);
        if (form && !post) url.search = new URLSearchParams(body);
        notice.classList.add('sr-only');
        notice.textContent = post ? 'Memproses formulir…' : 'Memuat halaman…';
        main.setAttribute('aria-busy','true');
        form?.setAttribute('aria-busy','true');
        try {
            const response = await fetch(url, {
                method:post ? 'POST' : 'GET', body:post ? body : undefined,
                mode:'same-origin', credentials:'same-origin', cache:'no-store',
                headers:{Accept:'text/html'},
                signal: AbortSignal.any([controller.signal, AbortSignal.timeout(20000)]),
            });
            if (controller.signal.aborted) return;
            const destination = new URL(response.url);
            if (!response.redirected) destination.hash = url.hash;
            if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
                if ([401,403,419].includes(response.status)) clearPrivateView();
                if (!post || [401,403,419].includes(response.status)) {
                    location.replace(post ? location.href : destination.href);
                    return;
                }
                throw Error();
            }
            const doc = new DOMParser().parseFromString(await response.text(),'text/html');
            if (controller.signal.aborted) return;
            if (!doc.querySelector('body[data-shell] > main#main') ||
                !doc.querySelector('header .appearance') || doc.querySelector('body script,base') ||
                doc.querySelector('script[type=module]')?.src !== document.querySelector('script[type=module]')?.src) {
                location.assign(destination);
                return;
            }
            const update = () => {
                if (controller.signal.aborted) return;
                page.abort();
                document.querySelector('dialog[open]')?.close();
                const same = destination.href === current;
                if (!replace) history.replaceState({scroll:scrollY},'',location.href);
                history[replace || same || post ? 'replaceState' : 'pushState']({},'',destination);
                current = location.href;
                document.title = doc.title;
                document.head.querySelectorAll('[data-page-meta]').forEach(node => node.remove());
                document.head.append(...doc.head.querySelectorAll('[data-page-meta]'));
                document.body.className = doc.body.className;
                renderHeader(doc.querySelector('header'));
                main.replaceChildren(...doc.querySelector('#main').childNodes);
                const footer = document.querySelector('body > footer');
                const next = doc.querySelector('body > footer');
                if (footer && !next) footer.remove();
                else if (!footer && next) main.after(next);
                document.querySelector('#commands')?.remove();
                const commands = doc.querySelector('#commands');
                if (commands) document.body.append(commands);
                if (post && previousToken !== session()) channel?.postMessage('changed');
                lock(false);
                activate();
                const alert = main.querySelector('[role=alert], [role=status]:not(:empty)');
                if (alert) alert.tabIndex = -1;
                (alert ?? main).focus({preventScroll:true});
                const anchor = document.getElementById(destination.hash.slice(1));
                if (anchor) anchor.scrollIntoView({behavior:'instant'});
                else scrollTo({top:restore ?? 0,behavior:'instant'});
                notice.textContent = doc.title;
            };
            const slide = !post && document.startViewTransition && !document.documentElement.hasAttribute('data-still')
                && document.querySelector('.account-book') && doc.querySelector('.account-book')
                && !document.querySelector('.reveal-key[aria-pressed=true]');
            if (slide) {
                transition = document.startViewTransition(update);
                transition.ready.catch(() => {});
                await transition.updateCallbackDone;
            } else update();
        } catch {
            if (controller.signal.aborted) return;
            if (replace) return location.reload();
            notice.textContent = post ? 'Hasil belum dapat dipastikan. Muat ulang sebelum mencoba lagi.'
                : 'Halaman tidak dapat dimuat. Periksa koneksi dan coba lagi.';
            notice.classList.remove('sr-only');
        } finally {
            if (request === controller) {
                lock(false);
                writing = false;
                main.removeAttribute('aria-busy');
                form?.removeAttribute('aria-busy');
            }
        }
    }

    document.addEventListener('click', event => {
        const a = event.target.closest('a[href]');
        if (!a || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey ||
            event.shiftKey || event.altKey || a.target || a.hasAttribute('download') ||
            a.origin !== location.origin || a.pathname.startsWith('/export-histori/')) return;
        if (a.hash && a.pathname === location.pathname && a.search === location.search) return;
        event.preventDefault();
        visit(new URL(a.href));
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method === 'dialog' || form.target || form.id === 'filters') return;
        const url = new URL(form.action);
        if (url.origin !== location.origin) return;
        event.preventDefault();
        visit(url,{form});
    });
    addEventListener('popstate', event => {
        if (writing) return reloadSession();
        if (current.split('#')[0] === location.href.split('#')[0]) {
            request?.abort();
            current = location.href;
            return;
        }
        visit(new URL(location.href), {replace:true,restore:event.state?.scroll});
    });
    channel?.addEventListener('message', reloadSession);
    addEventListener('pageshow', event => { if (event.persisted) reloadSession(); });
    addEventListener('pagehide', () => { request?.abort(); page.abort(); });
}
