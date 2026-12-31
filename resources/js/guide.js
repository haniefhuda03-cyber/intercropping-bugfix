export function setupGuide() {
    // With JS disabled, all chapters remain readable and their links still work.
    for (const section of document.querySelectorAll('.showcase')) {
        const list = section.querySelector('.switches');
        const tabs = [...list.children];
        const panels = section.querySelectorAll('.spread');
        list.setAttribute('role', 'tablist');
        const select = index => {
            tabs.forEach((tab, i) => {
                tab.tabIndex = i === index ? 0 : -1;
                tab.setAttribute('aria-selected', String(i === index));
                panels[i].hidden = i !== index;
            });
        };
        tabs.forEach((tab, i) => {
            const panel = panels[i];
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            if (!panel.querySelector('a')) panel.tabIndex = 0;
            tab.onclick = () => select(i);
            tab.onkeydown = event => {
                const n = tabs.length;
                const next = { ArrowRight:(i+1)%n, ArrowLeft:(i+n-1)%n, Home:0, End:n-1 }[event.key];
                if (next === undefined) return;
                event.preventDefault();
                select(next);
                tabs[next].focus();
            };
        });
        select(0);
        list.hidden = false;
    }
}
