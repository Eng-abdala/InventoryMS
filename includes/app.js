(() => {
    if (window.inventorySpaReady) return;
    window.inventorySpaReady = true;

    const appRoot = '/InventoryMS/';
    let busy = false;

    function runPageScripts(body) {
        body.querySelectorAll('script').forEach((oldScript) => {
            if (oldScript.id === 'inventorySpaLoader') return;
            const script = document.createElement('script');
            for (const attribute of oldScript.attributes) {
                script.setAttribute(attribute.name, attribute.value);
            }
            if (oldScript.src) script.async = false;
            script.textContent = oldScript.textContent;
            oldScript.replaceWith(script);
        });
    }

    async function loadPage(url, options = {}, addHistory = true) {
        if (busy) return;
        busy = true;
        document.documentElement.classList.add('ims-loading');
        try {
            const response = await fetch(url, {
                ...options,
                headers: { ...(options.headers || {}), 'X-Requested-With': 'XMLHttpRequest' }
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('text/html')) {
                window.location.assign(response.url || url);
                return;
            }
            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            if (!parsed.body) throw new Error('Page response did not contain a body.');
            document.body.innerHTML = parsed.body.innerHTML;
            document.title = parsed.title || document.title;
            const destination = response.url || url;
            if (addHistory) history.pushState({}, '', destination);
            window.scrollTo({ top: 0, behavior: 'instant' });
            runPageScripts(document.body);
        } catch (error) {
            console.error('Page update failed:', error);
            window.location.assign(url);
        } finally {
            busy = false;
            document.documentElement.classList.remove('ims-loading');
        }
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !url.pathname.startsWith(appRoot) || url.pathname.endsWith('/reports/export.php')) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
        event.preventDefault();
        loadPage(url.href);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        const url = new URL(form.action || location.href, location.href);
        if (url.origin !== location.origin || !url.pathname.startsWith(appRoot)) return;
        event.preventDefault();
        const method = (form.method || 'GET').toUpperCase();
        if (method === 'GET') {
            const params = new URLSearchParams(new FormData(form));
            url.search = params.toString();
            loadPage(url.href);
        } else {
            loadPage(url.href, { method, body: new FormData(form) });
        }
    });

    window.addEventListener('popstate', () => loadPage(location.href, {}, false));
})();
