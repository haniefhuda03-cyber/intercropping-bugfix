export function setupCommands(signal) {
    const trigger = document.querySelector('#quick');
    const dialog = document.querySelector('#commands');
    const search = dialog.querySelector('input');
    const matches = dialog.querySelector('#matches');

    function filter() {
        const query = search.value.trim().toLocaleLowerCase('id');
        let count = 0;
        for (const item of matches.children) {
            item.hidden = !item.textContent.toLocaleLowerCase('id').includes(query);
            if (!item.hidden) count++;
        }
        dialog.querySelector('[role=status]').textContent = count ? count + ' pilihan' : 'Tidak ada hasil. Coba kata lain.';
    }

    function open() {
        matches.replaceChildren();
        for (const link of document.querySelectorAll('.routes a:not([aria-current])')) {
            matches.append(link.cloneNode(true));
        }
        const metric = document.querySelector('#metric');
        if (metric && document.querySelector('#results:not([hidden],[inert])')) {
            for (const option of metric.options) {
                const action = document.createElement('button');
                action.textContent = 'Grafik · ' + option.text;
                action.className = 'quiet';
                action.onclick = () => {
                    dialog.close();
                    const focus = document.querySelector('[name=trend][value=focus]');
                    focus.checked = true;
                    metric.value = option.value;
                    metric.dispatchEvent(new Event('change'));
                    metric.focus({preventScroll:true});
                    metric.scrollIntoView({block:'center'});
                };
                matches.append(action);
            }
        }
        search.value = '';
        filter();
        dialog.showModal();
    }

    trigger.hidden = false;
    trigger.onclick = open;
    search.oninput = filter;
    document.addEventListener('keydown', event => {
        if (!trigger.closest('[inert]') && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
            event.preventDefault();
            open();
        }
    }, {signal});
    dialog.onkeydown = event => {
        const items = [...matches.children].filter(item => !item.hidden);
        if (event.key === 'Enter' && event.target === search) {
            event.preventDefault();
            items[0]?.click();
        }
        if (!items.length || !['ArrowDown','ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        const index = items.indexOf(event.target);
        if (event.key === 'ArrowUp') (index < 0 ? items.at(-1) : items[index-1] ?? search).focus();
        else (items[index+1] ?? search).focus();
    };
}
