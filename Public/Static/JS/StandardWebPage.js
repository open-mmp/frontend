window.apiFetch = async function (path, options = {})
{
    const res = await fetch(path.startsWith('/api') ? path : `/api${path}`, {
        ...options,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            ...(options.headers ?? {}),
        },
    });

    if (res.status === 401)
    {
        const data = await res.json().catch(() => ({}));
        if (data.redirect)
        {
            window.location.replace(data.redirect);
            return null;
        }
    }

    return res;
};


(function initDropdowns()
{
    function registerDropdown(triggerId, panelId, onOpen)
    {
        const trigger = document.getElementById(triggerId);
        const panel = document.getElementById(panelId);
        if (!trigger || !panel) return;

        trigger.addEventListener('click', function (e)
        {
            e.stopPropagation();
            const isOpen = panel.classList.contains('open');

            // Close all other panels first
            closeAllPanels();

            if (!isOpen)
            {
                panel.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
                if (onOpen) onOpen(panel);
            }
        });
    }

    function closeAllPanels()
    {
        document.querySelectorAll('.topbar__panel.open').forEach(p =>
        {
            p.classList.remove('open');
            // Reset aria-expanded on the sibling trigger
            const anchor = p.closest('.topbar__dropdown-anchor');
            if (anchor)
            {
                anchor.querySelector('[aria-expanded]')?.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('click', closeAllPanels);

    document.addEventListener('keydown', e =>
    {
        if (e.key === 'Escape') closeAllPanels();
    });

    document.querySelectorAll('.topbar__panel').forEach(p =>
    {
        p.addEventListener('click', e => e.stopPropagation());
    });

    registerDropdown('notif-btn', 'notif-panel', function (panel)
    {
        const list = document.getElementById('notif-list');
        if (!list || list.dataset.loaded) return;

        apiFetch('/alerts/recent?limit=8')
            .then(r => r.ok ? r.json() : Promise.reject())
            .then(alerts =>
            {
                if (!alerts.length) return; // keep empty state
                const icons = {error: 'ph-x-circle red', warning: 'ph-warning amber', info: 'ph-info green'};
                list.innerHTML = alerts.map(a => `
          <div class="notif-item" onclick="window.location='/alerts/${a.id}'">
            <div class="notif-item__icon ${(icons[a.severity] ?? 'ph-info green').split(' ')[1]}">
              <i class="ph-duotone ${(icons[a.severity] ?? 'ph-info green').split(' ')[0]}"></i>
            </div>
            <div class="notif-item__body">
              <div class="notif-item__title">${a.title}</div>
              <div class="notif-item__meta">${a.device ?? ''} &middot; ${a.time_ago ?? ''}</div>
            </div>
            ${a.unread ? '<div class="notif-item__dot"></div>' : ''}
          </div>`).join('');
                list.dataset.loaded = '1';
            })
            .catch(() =>
            {
            });
    });

    registerDropdown('user-menu-btn', 'user-menu');
})();

(function initSidebar()
{
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const openBtn = document.getElementById('sidebar-open');
    const closeBtn = document.getElementById('sidebar-close');
    if (!sidebar) return;

    function openSidebar()
    {
        sidebar.classList.add('open');
        overlay.classList.add('visible');
        openBtn?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar()
    {
        sidebar.classList.remove('open');
        overlay.classList.remove('visible');
        openBtn?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    openBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', e =>
    {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) closeSidebar();
    });

    window.addEventListener('resize', () =>
    {
        if (window.innerWidth > 640) closeSidebar();
    });
})();

window.toast = function (message, type = 'success', duration = 4000)
{
    const container = document.getElementById('toast-container');
    if (!container) return;

    const icons = {
        success: 'ph-duotone ph-check-circle',
        error: 'ph-duotone ph-x-circle',
        warning: 'ph-duotone ph-warning',
        info: 'ph-duotone ph-info',
    };

    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `<i class="${icons[type] ?? icons.info}"></i><span>${message}</span>`;
    container.appendChild(el);

    setTimeout(() =>
    {
        el.style.transition = 'opacity 0.3s, transform 0.3s';
        el.style.opacity = '0';
        el.style.transform = 'translateX(10px)';
        setTimeout(() => el.remove(), 300);
    }, duration);
};

(function initSearch()
{
    const input = document.getElementById('global-search');
    if (!input) return;

    let debounce;
    input.addEventListener('input', function ()
    {
        clearTimeout(debounce);
        const q = this.value.trim();
        if (!q) return;
        debounce = setTimeout(() =>
        {
            apiFetch(`/search?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data =>
                {
                    console.debug('Search results', data);
                })
                .catch(() =>
                {
                });
        }, 280);
    });

    input.addEventListener('keydown', e =>
    {
        if (e.key === 'Escape') input.blur();
    });
})();

document.addEventListener('keydown', function (e)
{
    if ((e.metaKey || e.ctrlKey) && e.key === 'k')
    {
        e.preventDefault();
        const search = document.getElementById('global-search');
        if (search)
        {
            search.scrollIntoView({behavior: 'smooth'});
            search.focus();
        }
    }
});

const _style = document.createElement('style');
_style.textContent = `@keyframes spin { to { transform: rotate(360deg); } }`;
document.head.appendChild(_style);

(function initPoller()
{
    if (!document.querySelector('table.table[data-device-id]') &&
        !document.querySelector('tr[data-device-id]')) return;

    async function pollStatus()
    {
        try
        {
            const res = await apiFetch('/devices/status');
            if (!res.ok) return;
            const data = await res.json();

            data.forEach(({id, status, cpu_load, mem_used_pct}) =>
            {
                const row = document.querySelector(`tr[data-device-id="${id}"]`);
                if (!row) return;

                const badge = row.querySelector('.badge');
                if (badge)
                {
                    badge.className = `badge badge-${status}`;
                    badge.textContent = status;
                }

                const bars = row.querySelectorAll('.resource-bar__fill');
                const labels = row.querySelectorAll('.resource-bar__label');
                [cpu_load, mem_used_pct].forEach((v, i) =>
                {
                    if (!bars[i]) return;
                    bars[i].style.width = `${v ?? 0}%`;
                    bars[i].className = `resource-bar__fill ${v < 60 ? 'low' : v < 85 ? 'mid' : 'high'}`;
                    if (labels[i]) labels[i].textContent = `${v ?? '-'}%`;
                });
            });
        } catch
        {
        }
    }

    setInterval(pollStatus, 30_000);
})();
