<div class="app-sidebar">
    <div class="scrollbar-sidebar" style=" overflow-y: auto;
    overflow-x: hidden;">
        <button type="button" class="sidebar-mobile-close" data-class="closed-sidebar">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
        <div class="branding-logo">
            @php
                $request = request();

                $shop = generaleSetting('shop');
                $rootShop = generaleSetting('rootShop');
                $isAdmin = $shop->id == $rootShop->id ? true : false;

                $url = $isAdmin ? route('admin.dashboard.index') : route('shop.dashboard.index');
            @endphp
            <a href="{{ $url }}">
                <img src="{{ $generaleSetting?->logo ?? asset('assets/logo.png') }}" alt="logo" loading="lazy" />
            </a>
        </div>
        <div class="branding-logo-forMobile">
            <a href="{{ $generaleSetting?->logo ?? asset('assets/logo.png') }}"></a>
        </div>
        <div class="sidebar-menu-search">
            <i class="fa fa-search"></i>
            <input type="search" id="sidebarMenuSearch" placeholder="{{ __('Search menu...') }}" autocomplete="off"
                aria-label="{{ __('Search menu') }}">
        </div>
        <div class="app-sidebar-inner">
            <p class="sidebar-menu-search-empty" style="display: none">{{ __('No menu found') }}</p>
            <ul class="vertical-nav-menu">
                @if ($isAdmin)
                    @include('layouts.partials.admin-menu')
                @else
                    @include('layouts.partials.shop-menu')
                @endif
            </ul>
        </div>
        <div class="sideBarfooter">
            <button type="button" class="fullbtn hite-icon" onclick="toggleFullScreen(document.body)">
                <img src="{{ asset('assets/icons-admin/expand.svg') }}" alt="icon" loading="lazy" />
            </button>
            @if ($isAdmin)
                @hasPermission('admin.profile.index')
                    <a href="{{ route('admin.profile.index') }}" class="fullbtn hite-icon">
                        <img src="{{ asset('assets/icons-admin/user-circle.svg') }}" alt="">
                    </a>
                @endhasPermission
            @else
                @hasPermission('shop.profile.index')
                    <a href="{{ route('shop.profile.index') }}" class="fullbtn hite-icon">
                        <img src="{{ asset('assets/icons-admin/user-circle.svg') }}" alt="">
                    </a>
                @endhasPermission
            @endif

            @role('root')
            <a href="{{ route('marketplace.addons') }}" title="{{ __("My Addon's") }}">
                <img src="{{ asset('assets/icons-admin/shop.svg') }}" alt="icon" loading="lazy" />
            </a>
            <a href="{{ route('marketplace.upgrade') }}" class="fullbtn hite-icon">
                <small style="font-size: 10px; color: #888;">
                    {{ config('app.version') }}
                </small>
            </a>
            @else
            <a href="javascript:void(0)" class="fullbtn hite-icon logout">
                <img src="{{ asset('assets/icons-admin/log-out.svg') }}" alt="icon" loading="lazy" />
            </a>
            <a href="javascript:void(0)" class="fullbtn hite-icon">
                <small style="font-size: 10px; color: #888;">
                    {{ config('app.version') }}
                </small>
            </a>
            @endrole
        </div>
    </div>
</div>


<style>
    .sidebar-menu-search {
        position: relative;
        margin: 4px 2px 10px;
    }

    .sidebar-menu-search i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        font-size: 13px;
        pointer-events: none;
    }

    .sidebar-menu-search input {
        width: 100%;
        height: 38px;
        padding: 0 12px 0 34px;
        border: 1px solid #d7dae0;
        border-radius: 8px;
        background: #f9fafb;
        font-size: 14px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .sidebar-menu-search input:focus {
        border-color: var(--theme-color);
        box-shadow: 0 0 0 3px var(--theme-hover-bg);
        background: #fff;
    }

    .sidebar-menu-search-empty {
        padding: 8px 12px;
        color: #9ca3af;
        font-size: 14px;
    }

    .vertical-nav-menu a.sidebar-search-hit,
    .vertical-nav-menu a.sidebar-search-hit span {
        color: var(--theme-color) !important;
        font-weight: 600;
    }

    .app-theme-dark .sidebar-menu-search input {
        background: var(--dark-theme-body-color);
        border-color: #24262d;
        color: #fff;
    }

    /* Collapsed sidebar shows icons only, so hide the box until it is hovered open */
    .closed-sidebar .app-sidebar:not(:hover) .sidebar-menu-search {
        display: none;
    }
</style>

@push('scripts')
    <script>
        (function() {
            const input = document.getElementById('sidebarMenuSearch');
            const menu = document.querySelector('.app-sidebar .vertical-nav-menu');
            const empty = document.querySelector('.sidebar-menu-search-empty');
            if (!input || !menu) return;

            const items = Array.from(menu.children).filter(li => li.tagName === 'LI');

            // Remember which submenus were open so clearing the search puts them back
            items.forEach(li => {
                const collapse = li.querySelector('.dropdownMenuCollapse');
                if (collapse) collapse.dataset.wasOpen = collapse.classList.contains('show') ? '1' : '0';
            });

            const labelOf = el => (el.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();

            // Mark matching links in the theme colour
            const highlight = link => link.classList.add('sidebar-search-hit');
            const clearHighlights = () => {
                menu.querySelectorAll('a.sidebar-search-hit').forEach(a => a.classList.remove('sidebar-search-hit'));
            };

            const filter = () => {
                const query = input.value.trim().toLowerCase();
                clearHighlights();
                let visible = 0;

                items.forEach(li => {
                    const parent = li.querySelector(':scope > a');
                    const collapse = li.querySelector('.dropdownMenuCollapse');
                    const children = collapse ? Array.from(collapse.querySelectorAll('a[href]')) : [];

                    if (!query) {
                        li.style.display = '';
                        children.forEach(a => a.style.display = '');
                        if (collapse) collapse.classList.toggle('show', collapse.dataset.wasOpen === '1');
                        visible++;
                        return;
                    }

                    const parentHit = parent && labelOf(parent).includes(query);
                    const childHits = children.filter(a => labelOf(a).includes(query));

                    if (!parentHit && childHits.length === 0) {
                        li.style.display = 'none';
                        return;
                    }

                    li.style.display = '';
                    visible++;
                    if (parentHit) highlight(parent);

                    // A parent match keeps its whole submenu; otherwise show only the matching items
                    children.forEach(a => {
                        a.style.display = parentHit || childHits.includes(a) ? '' : 'none';
                    });
                    childHits.forEach(a => highlight(a));
                    if (collapse) collapse.classList.toggle('show', childHits.length > 0 || parentHit);
                });

                if (empty) empty.style.display = visible ? 'none' : '';
            };

            input.addEventListener('input', filter);

            input.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    input.value = '';
                    filter();
                    input.blur();
                }

                if (event.key === 'Enter' && input.value.trim()) {
                    event.preventDefault();
                    const query = input.value.trim().toLowerCase();
                    // Open the first visible page link (submenu links before collapse toggles)
                    const links = Array.from(menu.querySelectorAll('a[href]')).filter(a => {
                        const href = a.getAttribute('href') || '';
                        return a.offsetParent !== null && !href.startsWith('#') && !href.startsWith('javascript') &&
                            labelOf(a).includes(query);
                    });
                    const first = links[0] || Array.from(menu.querySelectorAll('.dropdownMenuCollapse a[href]'))
                        .find(a => a.offsetParent !== null);
                    if (first) window.location.href = first.href;
                }
            });

            // Ctrl/Cmd + K jumps to the menu search
            document.addEventListener('keydown', event => {
                if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                    event.preventDefault();
                    input.focus();
                    input.select();
                }
            });
        })();
    </script>
@endpush
