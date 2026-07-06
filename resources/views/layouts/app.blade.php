{{-- Check if we're inside a tab iframe --}}
@php
    $isInTab = request()->get('_tab') == '1';
    $brandName = app_brand_name();
    $brandTitleLong = app_brand_title(null, __('messages.billing_management'));
    $brandTitleShort = app_brand_title(null, __('messages.billing_solution'));
    $brandLogoUrl = app_brand_logo_url();
    $brandPrimaryColor = app_brand_primary_color();
    $brandPrimaryPalette = app_brand_primary_palette();
    $brandSeed = \Illuminate\Support\Str::slug($brandName ?: 'app');
    $brandFallbackLogo = 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $brandSeed . '&backgroundColor=' . ltrim($brandPrimaryColor, '#');
@endphp

@if($isInTab)
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $brandName)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            safelist: [
                'bg-red-100',
                'bg-yellow-100',
                'bg-orange-100',
                'bg-blue-100',
                'bg-indigo-100',
                'dark:bg-red-900/30',
                'dark:bg-yellow-900/30',
                'dark:bg-orange-900/30',
                'dark:bg-blue-900/30',
                'dark:bg-indigo-900/30',
                'text-red-500',
                'text-yellow-500',
                'text-orange-500',
                'text-blue-500',
                'text-indigo-500'
            ],
            theme: {
                extend: {
                    colors: {
                        primary: @json($brandPrimaryPalette)
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .dark body { color: rgb(229 231 235); }
        .dark .text-black,
        .dark .text-gray-950,
        .dark .text-gray-900,
        .dark .text-gray-800,
        .dark .text-gray-700,
        .dark .text-slate-950,
        .dark .text-slate-900,
        .dark .text-slate-800,
        .dark .text-slate-700,
        .dark .text-zinc-950,
        .dark .text-zinc-900,
        .dark .text-zinc-800,
        .dark .text-zinc-700,
        .dark .text-neutral-950,
        .dark .text-neutral-900,
        .dark .text-neutral-800,
        .dark .text-neutral-700,
        .dark .text-stone-950,
        .dark .text-stone-900,
        .dark .text-stone-800,
        .dark .text-stone-700 {
            color: rgb(229 231 235) !important;
        }
        .dark [style*="color:#000"],
        .dark [style*="color: #000"],
        .dark [style*="color:black"],
        .dark [style*="color: black"] {
            color: rgb(229 231 235) !important;
        }
        .dark .av-filter-action {
            background-color: rgb(55 65 81) !important;
            border-color: rgb(75 85 99) !important;
            color: rgb(255 255 255) !important;
        }
        .dark .av-filter-action:hover,
        .dark .av-filter-action:focus {
            background-color: rgb(55 65 81) !important;
            border-color: rgb(75 85 99) !important;
            color: rgb(255 255 255) !important;
        }
        .dark .av-filter-action * {
            color: inherit !important;
        }
    </style>
    <script>
        // Make openTab available inside tab iframes so Alpine @click.prevent="openTab(...)" works
        window.openTab = function(url, title, icon) {
            icon = icon || 'fa-file';
            if (window.parent !== window) {
                window.parent.postMessage({
                    type: 'openTab',
                    url: url,
                    title: title,
                    icon: icon
                }, '*');
            } else {
                window.location.href = url;
            }
        };

        window.getCurrentTabId = function() {
            const frameId = window.frameElement && window.frameElement.id;
            if (!frameId || !frameId.startsWith('tab-frame-')) {
                return null;
            }
            const parsedId = parseInt(frameId.replace('tab-frame-', ''), 10);
            return Number.isFinite(parsedId) ? parsedId : null;
        };

        window.notifyTabsDataChanged = function(reason) {
            const payload = {
                type: 'dataChanged',
                sourceTabId: window.getCurrentTabId(),
                reason: reason || 'mutation',
                url: window.location.href,
                changedAt: Date.now()
            };

            try {
                localStorage.setItem('autocare_data_changed', JSON.stringify(payload));
            } catch (e) {}

            if (window.parent !== window) {
                window.parent.postMessage(payload, window.location.origin);
            }
        };

        (function() {
            const originalFetch = window.fetch;
            if (!originalFetch) {
                return;
            }

            window.fetch = async function(input, init) {
                const response = await originalFetch.apply(this, arguments);
                const method = (init && init.method ? init.method : (input && input.method ? input.method : 'GET')).toUpperCase();
                const isMutation = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
                const contentType = response.headers.get('Content-Type') || '';
                const contentDisposition = response.headers.get('Content-Disposition') || '';
                const isDownload = contentDisposition.toLowerCase().includes('attachment') || contentType.includes('application/pdf');
                if (isMutation && response.ok && !isDownload) {
                    window.notifyTabsDataChanged('ajax');
                }
                return response;
            };
        })();
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 transition-colors duration-200">
    <div class="p-6">
        @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 rounded-lg" x-data="{ show: true }" x-show="show">
            <div class="flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button @click="show = false" class="text-green-700 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300">&times;</button>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-lg" x-data="{ show: true }" x-show="show">
            <div class="flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button @click="show = false" class="text-red-700 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">&times;</button>
            </div>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @yield('content')
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function markFilterActions(root = document) {
                const filterLabels = @json(array_values(array_unique(['filter', strtolower(__('messages.filter'))])));
                const candidates = [];

                if (root.matches && root.matches('button, a')) {
                    candidates.push(root);
                }

                if (root.querySelectorAll) {
                    candidates.push(...root.querySelectorAll('button, a'));
                }

                candidates.forEach(function(element) {
                    const text = (element.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
                    const hasFilterIcon = !!element.querySelector('.fa-filter');
                    const hasSearchFilterLabel = !!element.querySelector('.fa-search') && filterLabels.includes(text);

                    if (hasFilterIcon || hasSearchFilterLabel || filterLabels.includes(text)) {
                        element.classList.add('av-filter-action');
                    }
                });
            }

            markFilterActions();

            const filterActionObserver = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            markFilterActions(node);
                        }
                    });
                });
            });

            filterActionObserver.observe(document.documentElement || document.body, { childList: true, subtree: true });

            // Sync dark mode with parent window
            if (window.parent !== window) {
                try {
                    const parentDarkMode = window.parent.document.documentElement.classList.contains('dark');
                    document.documentElement.classList.toggle('dark', parentDarkMode);
                    localStorage.setItem('darkMode', parentDarkMode);
                } catch (e) {}
            }

            // Notify parent of the page title
            const pageTitle = (document.querySelector('h1')?.textContent || '').trim() || document.title.split(' - ')[0]?.trim() || '{{ __('messages.tab') }}';
            if (window.parent !== window) {
                const tabId = window.getCurrentTabId();

                window.parent.postMessage({
                    type: 'updateTabTitle',
                    title: pageTitle.substring(0, 30),
                    tabId: tabId
                }, window.location.origin);
            }

            @if(session('success'))
            window.notifyTabsDataChanged('flash-success');
            @endif

            // Handle link clicks to open in parent or new tabs
            document.addEventListener('click', function(e) {
                const link = e.target.closest('a');
                if (!link) return;
                
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || href === '') return;
                
                // Skip PDF and download links
                if (href.includes('/pdf') || link.hasAttribute('download') || link.target === '_blank') return;

                // Skip external links
                try {
                    const url = new URL(href, window.location.origin);
                    if (url.origin !== window.location.origin) {
                        link.setAttribute('target', '_blank');
                        return;
                    }
                } catch (e) {}

                // Check for action links (edit, view, create, etc.)
                const isActionLink = href.includes('/edit') || 
                                    href.includes('/create') || 
                                    link.querySelector('.fa-eye, .fa-edit, .fa-pencil, .fa-plus');

                if (isActionLink && window.parent !== window) {
                    e.preventDefault();
                    
                    let title = link.title || link.textContent.trim() || '{{ __('messages.details') }}';
                    title = title.replace(/\s+/g, ' ').trim();
                    if (title.length > 25) title = title.substring(0, 25) + '...';
                    if (!title || title.length < 2) title = '{{ __('messages.tab') }}';
                    
                    // Determine icon
                    let icon = 'fa-file';
                    if (href.includes('bill')) icon = href.includes('create') ? 'fa-plus-circle' : 'fa-file-invoice';
                    else if (href.includes('quotation')) icon = href.includes('create') ? 'fa-plus-circle' : 'fa-file-alt';
                    else if (href.includes('product')) icon = 'fa-box';
                    else if (href.includes('categor')) icon = 'fa-folder';
                    else if (href.includes('purchase')) icon = 'fa-shopping-cart';
                    else if (href.includes('expense')) icon = 'fa-wallet';
                    else if (href.includes('salary') || href.includes('salaries')) icon = 'fa-money-check-alt';
                    else if (href.includes('employee')) icon = 'fa-users';
                    else if (href.includes('attendance')) icon = 'fa-calendar-check';
                    else if (href.includes('report')) icon = 'fa-chart-bar';
                    else if (href.includes('setting')) icon = 'fa-cog';
                    
                    window.parent.postMessage({
                        type: 'openTab',
                        url: href,
                        title: title,
                        icon: icon
                    }, '*');
                    return;
                }

                // For regular navigation within the tab, add _tab parameter
                if (window.parent !== window && !href.includes('_tab=')) {
                    e.preventDefault();
                    const separator = href.includes('?') ? '&' : '?';
                    window.location.href = href + separator + '_tab=1';
                }
            });

            // Handle form submissions to keep _tab parameter
            document.querySelectorAll('form').forEach(function(form) {
                if (!form.querySelector('input[name="_tab"]')) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = '_tab';
                    input.value = '1';
                    form.appendChild(input);
                }
            });
        });
    </script>

    @include('partials.keyboard-shortcuts')

    @stack('scripts')

    <script>
    // Password show/hide toggle for all password fields (handles dynamic additions)
    (function() {
        function attachToggle(input) {
            try {
                if (!input || input.type !== 'password' || input.hasAttribute('data-no-toggle') || input.dataset.passwordToggleAttached) return;
                input.dataset.passwordToggleAttached = '1';

                // Prefer using the input's parent if it's positioned; otherwise wrap the input.
                const parent = input.parentNode;
                let container = null;
                try {
                    const parentStyle = parent && window.getComputedStyle(parent);
                    if (parent && parentStyle && parentStyle.position && parentStyle.position !== 'static') {
                        container = parent;
                        container.classList.add('password-toggle-wrapper-parent');
                    }
                } catch (e) {}

                if (!container) {
                    let wrapper = input.closest('.password-toggle-wrapper');
                    if (!wrapper) {
                        wrapper = document.createElement('div');
                        wrapper.className = 'password-toggle-wrapper';
                        wrapper.style.position = 'relative';
                        wrapper.style.display = 'inline-block';
                        wrapper.style.width = '100%';
                        input.parentNode.insertBefore(wrapper, input);
                        wrapper.appendChild(input);
                    }
                    container = wrapper;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.innerHTML = '<i class="far fa-eye"></i>';
                btn.title = 'Show password';
                btn.className = 'password-toggle';
                btn.style.position = 'absolute';
                btn.style.right = '0.5rem';
                btn.style.top = '50%';
                btn.style.transform = 'translateY(-50%)';
                btn.style.background = 'transparent';
                btn.style.border = 'none';
                btn.style.cursor = 'pointer';
                btn.style.color = 'var(--tw-text-opacity, #6b7280)';
                btn.style.padding = '0.25rem';

                // Make room for the button
                try {
                    const style = window.getComputedStyle(input);
                    const pr = parseFloat(style.paddingRight) || 0;
                    if (pr < 2) input.style.paddingRight = '2.5rem';
                } catch (e) {}

                container.appendChild(btn);

                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.innerHTML = '<i class="far fa-eye-slash"></i>';
                        btn.title = 'Hide password';
                    } else {
                        input.type = 'password';
                        btn.innerHTML = '<i class="far fa-eye"></i>';
                        btn.title = 'Show password';
                    }
                });

                // Debug: mark and log attachment
                try {
                    btn.setAttribute('data-attached-for', input.name || input.id || 'unknown');
                    if (window.console && window.console.debug) console.debug('Password toggle attached for', input, btn);
                } catch (e) {}
            } catch (err) {
                if (window.console && window.console.error) console.error('attachToggle error', err);
            }
        }

        function scanAndAttach(root = document) {
            try {
                const list = Array.from(root.querySelectorAll('input[type="password"]'));
                list.forEach(attachToggle);
            } catch (e) {}
        }

        // Initial scan
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => scanAndAttach(document));
        } else {
            scanAndAttach(document);
        }

        // Expose a global function to allow manual rescanning of a root element
        try {
            window.attachPasswordToggles = function(root) {
                scanAndAttach(root || document);
            };
        } catch (e) {}

        // Observe future additions (for Alpine/dynamic forms)
        const observer = new MutationObserver(function(mutations) {
            for (const m of mutations) {
                if (m.type === 'childList') {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType !== 1) return;
                        if (node.matches && node.matches('input[type="password"]')) {
                            attachToggle(node);
                        } else {
                            scanAndAttach(node);
                        }
                    });
                }
                if (m.type === 'attributes' && m.target && m.target.matches && m.target.matches('input[type="password"]')) {
                    attachToggle(m.target);
                }
            }
        });

        observer.observe(document.documentElement || document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['type'] });
    })();
    </script>
</body>
</html>
@else
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $brandName) - {{ $brandTitleLong }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            safelist: [
                'bg-red-100',
                'bg-yellow-100',
                'bg-orange-100',
                'bg-blue-100',
                'bg-indigo-100',
                'dark:bg-red-900/30',
                'dark:bg-yellow-900/30',
                'dark:bg-orange-900/30',
                'dark:bg-blue-900/30',
                'dark:bg-indigo-900/30',
                'text-red-500',
                'text-yellow-500',
                'text-orange-500',
                'text-blue-500',
                'text-indigo-500'
            ],
            theme: {
                extend: {
                    colors: {
                        primary: @json($brandPrimaryPalette)
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="{{ $brandPrimaryPalette[500] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $brandName }}">
    @stack('styles')
    <style>
        [x-cloak] { display: none !important; }
        .dark body { color: rgb(229 231 235); }
        .dark .text-black,
        .dark .text-gray-950,
        .dark .text-gray-900,
        .dark .text-gray-800,
        .dark .text-gray-700,
        .dark .text-slate-950,
        .dark .text-slate-900,
        .dark .text-slate-800,
        .dark .text-slate-700,
        .dark .text-zinc-950,
        .dark .text-zinc-900,
        .dark .text-zinc-800,
        .dark .text-zinc-700,
        .dark .text-neutral-950,
        .dark .text-neutral-900,
        .dark .text-neutral-800,
        .dark .text-neutral-700,
        .dark .text-stone-950,
        .dark .text-stone-900,
        .dark .text-stone-800,
        .dark .text-stone-700 {
            color: rgb(229 231 235) !important;
        }
        .dark [style*="color:#000"],
        .dark [style*="color: #000"],
        .dark [style*="color:black"],
        .dark [style*="color: black"] {
            color: rgb(229 231 235) !important;
        }
        .dark .av-filter-action {
            background-color: rgb(55 65 81) !important;
            border-color: rgb(75 85 99) !important;
            color: rgb(255 255 255) !important;
        }
        .dark .av-filter-action:hover,
        .dark .av-filter-action:focus {
            background-color: rgb(55 65 81) !important;
            border-color: rgb(75 85 99) !important;
            color: rgb(255 255 255) !important;
        }
        .dark .av-filter-action * {
            color: inherit !important;
        }
        .sidebar-link.active { background-color: {{ $brandPrimaryPalette[200] }}; color: {{ $brandPrimaryPalette[700] }}; }
        .sidebar-link:hover { background-color: {{ $brandPrimaryPalette[100] }}; }
        .dark .sidebar-link.active { background-color: {{ $brandPrimaryPalette[800] }}; color: {{ $brandPrimaryPalette[200] }}; }
        .dark .sidebar-link:hover { background-color: {{ $brandPrimaryPalette[900] }}; }
        
        /* Tab styles */
        .tab-bar {
            display: flex;
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: rgb(209 213 219) transparent;
        }
        .tab-bar::-webkit-scrollbar {
            height: 4px;
        }
        .tab-bar::-webkit-scrollbar-track {
            background: transparent;
        }
        .tab-bar::-webkit-scrollbar-thumb {
            background-color: rgb(209 213 219);
            border-radius: 4px;
        }
        .dark .tab-bar::-webkit-scrollbar-thumb {
            background-color: rgb(75 85 99);
        }
        .tab-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-right: 1px solid rgb(229 231 235);
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s;
            min-width: max-content;
            max-width: 200px;
        }
        .dark .tab-item {
            border-right-color: rgb(55 65 81);
        }
        .tab-item:hover {
            background-color: rgb(249 250 251);
        }
        .dark .tab-item:hover {
            background-color: rgb(55 65 81);
        }
        .tab-item.active {
            background-color: white;
            border-bottom: 2px solid {{ $brandPrimaryPalette[500] }};
            margin-bottom: -1px;
        }
        .dark .tab-item.active {
            background-color: rgb(31 41 55);
            border-bottom-color: {{ $brandPrimaryPalette[500] }};
        }
        .tab-item .tab-title {
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 140px;
        }
        .tab-item .tab-close {
            margin-left: 0.5rem;
            padding: 0.125rem 0.25rem;
            border-radius: 0.25rem;
            opacity: 0.5;
            transition: all 0.2s;
        }
        .tab-item .tab-close:hover {
            opacity: 1;
            background-color: rgb(254 202 202);
            color: rgb(220 38 38);
        }
        .dark .tab-item .tab-close:hover {
            background-color: rgb(127 29 29);
            color: rgb(252 165 165);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .tab-iframe {
            width: 100%;
            height: calc(100vh - 120px);
            border: none;
        }
        /* Loading spinner for tabs */
        .tab-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            height: calc(100vh - 120px);
        }
        .tab-loading .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgb(229 231 235);
            border-top-color: {{ $brandPrimaryPalette[500] }};
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        @media (max-width: 768px) {
            .sidebar-collapsed .sidebar-text { display: none; }
            .main-content { margin-left: 0 !important; }
        }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-200">
    @auth
    <div class="flex min-h-screen" x-data="tabManager()" x-init="init()">
        <!-- Sidebar -->
        <aside class="w-64 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 flex flex-col fixed h-full z-30 transition-transform duration-300"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <!-- Logo -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-3">
                    <img src="{{ $brandLogoUrl ?: $brandFallbackLogo }}" 
                         alt="Logo" class="w-10 h-10 rounded-lg">
                    <div>
                        <h1 class="font-bold text-gray-800 dark:text-white">{{ $brandName }}</h1>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $brandTitleShort }}</p>
                    </div>
                </div>
            </div>

            <!-- Menu Search (Sticky) -->
            <div class="p-4 pb-0" x-data="{ menuSearch: '' }" x-ref="searchContainer">
                <div class="relative mb-3">
                    <span class="absolute left-3 top-2.5 text-gray-400"><i class="fas fa-search text-sm"></i></span>
                    <input type="text" x-model="menuSearch" placeholder="{{ __('messages.search_menu') }}"
                           class="w-full pl-9 pr-8 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent placeholder-gray-400"
                           @input="$dispatch('menu-search', menuSearch)">
                    <button x-show="menuSearch" x-cloak @click="menuSearch = ''; $dispatch('menu-search', '')" class="absolute right-2.5 top-2.5 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-4 pb-4 space-y-1 overflow-y-auto" x-data="{ menuSearch: '' }" @menu-search.window="menuSearch = $event.detail">
                <!-- Dashboard (for non-employees only) -->
                @if(!auth()->user()->employee_id)
                <a href="{{ route('dashboard') }}"
                   @click.prevent="openTab('{{ route('dashboard') }}', '{{ __('messages.dashboard') }}', 'fa-th-large')"
                   x-show="!menuSearch || 'dashboard'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('dashboard') }}') }">
                    <i class="fas fa-th-large w-5"></i>
                    <span>{{ __('messages.dashboard') }}</span>
                </a>
                @endif

                <!-- SALES -->
                @if(auth()->user()->hasAnyPermission(['pos.view', 'bills.view', 'bills.create', 'quotations.view', 'quotations.create', 'credit-notes.view', 'proforma.view', 'challans.view', 'recurring.view', 'sales.profile.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'sales pos create bill find bills sales profile quotation quotations credit note point of sale proforma delivery challan recurring'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.sales') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('pos.view'))
                        <a href="{{ route('pos.index') }}"
                            @click.prevent="window.open('{{ route('pos.index') }}', '_blank')"
                            x-show="!menuSearch || 'pos point of sale counter'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('pos.index') }}') }">
                            <i class="fas fa-cash-register w-5"></i>
                            <span>{{ __('messages.pos') }}</span>
                            <i class="fas fa-external-link-alt text-xs ml-auto text-gray-400"></i>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('bills.create'))
                        <a href="{{ route('bills.create') }}"
                            @click.prevent="openTab('{{ route('bills.create') }}', '{{ __('messages.create_bill') }}', 'fa-plus-circle')"
                            x-show="!menuSearch || 'create bill'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('bills.create') }}') }">
                            <i class="fas fa-plus-circle w-5"></i>
                            <span>{{ __('messages.create_bill') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('bills.view'))
                        <a href="{{ route('bills.index') }}"
                            @click.prevent="openTab('{{ route('bills.index') }}', '{{ __('messages.find_bills') }}', 'fa-list')"
                            x-show="!menuSearch || 'find bills'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('bills.index') }}') }">
                            <i class="fas fa-list w-5"></i>
                            <span>{{ __('messages.find_bills') }}</span>
                        </a>
                        @endif

                        {{-- NEW: Sales Profile Menu Item --}}
                        @if(auth()->user()->hasPermission('sales.profile.view'))
                        <a href="{{ route('sales.index') }}"
                            @click.prevent="openTab('{{ route('sales.index') }}', 'Sales Profile', 'fa-chart-line')"
                            x-show="!menuSearch || 'sales profile'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('sales.index') }}') }">
                            <i class="fas fa-chart-line w-5"></i>
                            <span>Sales Profile</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('quotations.create'))
                        <a href="{{ route('quotations.create') }}"
                            @click.prevent="openTab('{{ route('quotations.create') }}', '{{ __('messages.create_quotation') }}', 'fa-plus-circle')"
                            x-show="!menuSearch || 'create quotation'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('quotations.create') }}') }">
                            <i class="fas fa-plus-circle w-5"></i>
                            <span>{{ __('messages.create_quotation') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('quotations.view'))
                        <a href="{{ route('quotations.index') }}"
                            @click.prevent="openTab('{{ route('quotations.index') }}', '{{ __('messages.find_quotations') }}', 'fa-list')"
                            x-show="!menuSearch || 'find quotations'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('quotations.index') }}') }">
                            <i class="fas fa-list w-5"></i>
                            <span>{{ __('messages.find_quotations') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('credit-notes.view'))
                        <a href="{{ route('credit-notes.index') }}"
                            @click.prevent="openTab('{{ route('credit-notes.index') }}', '{{ __('messages.credit_notes') }}', 'fa-file-invoice')"
                            x-show="!menuSearch || 'credit notes'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('credit-notes.index') }}') }">
                            <i class="fas fa-file-invoice w-5"></i>
                            <span>{{ __('messages.credit_notes') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('proforma.view'))
                        <a href="{{ route('proforma-invoices.index') }}"
                            @click.prevent="openTab('{{ route('proforma-invoices.index') }}', '{{ __('messages.proforma_invoices') }}', 'fa-file-contract')"
                            x-show="!menuSearch || 'proforma invoice'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('proforma-invoices.index') }}') }">
                            <i class="fas fa-file-contract w-5"></i>
                            <span>{{ __('messages.proforma_invoices') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('challans.view'))
                        <a href="{{ route('delivery-challans.index') }}"
                            @click.prevent="openTab('{{ route('delivery-challans.index') }}', '{{ __('messages.delivery_challans') }}', 'fa-truck-loading')"
                            x-show="!menuSearch || 'delivery challan'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('delivery-challans.index') }}') }">
                            <i class="fas fa-truck-loading w-5"></i>
                            <span>{{ __('messages.delivery_challans') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('recurring.view'))
                        <a href="{{ route('recurring-invoices.index') }}"
                            @click.prevent="openTab('{{ route('recurring-invoices.index') }}', '{{ __('messages.recurring_invoices') }}', 'fa-redo')"
                            x-show="!menuSearch || 'recurring invoices'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('recurring-invoices.index') }}') }">
                            <i class="fas fa-redo w-5"></i>
                            <span>{{ __('messages.recurring_invoices') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('bills.view'))
                        <a href="{{ route('warranty.index') }}"
                            @click.prevent="openTab('{{ route('warranty.index') }}', '{{ __('messages.warranty') }}', 'fa-shield-alt')"
                            x-show="!menuSearch || 'warranty claims protection guarantee'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('warranty.index') }}') }">
                            <i class="fas fa-shield-alt w-5"></i>
                            <span>{{ __('messages.warranty') }}</span>
                        </a>

                        <!-- Insurance Module -->
                        <a href="{{ route('insurance.index') }}"
                            @click.prevent="openTab('{{ route('insurance.index') }}', '{{ __('messages.insurance') }}', 'fa-car-crash')"
                            x-show="!menuSearch || 'insurance claim policy vehicle protection'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('insurance.index') }}') }">
                            <i class="fas fa-car-crash w-5"></i>
                            <span>{{ __('messages.insurance') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- PURCHASES -->
                @if(auth()->user()->hasAnyPermission(['purchases.view', 'debit-notes.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'purchases debit notes'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.purchases') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('purchases.view'))
                        <a href="{{ route('purchases.index') }}" 
                           @click.prevent="openTab('{{ route('purchases.index') }}', '{{ __('messages.purchases') }}', 'fa-shopping-cart')"
                           x-show="!menuSearch || 'purchases'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('purchases.index') }}') }">
                            <i class="fas fa-shopping-cart w-5"></i>
                            <span>{{ __('messages.purchases') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('debit-notes.view'))
                        <a href="{{ route('debit-notes.index') }}" 
                           @click.prevent="openTab('{{ route('debit-notes.index') }}', '{{ __('messages.debit_notes') }}', 'fa-file-invoice-dollar')"
                           x-show="!menuSearch || 'debit notes'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('debit-notes.index') }}') }">
                            <i class="fas fa-file-invoice-dollar w-5"></i>
                            <span>{{ __('messages.debit_notes') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- INVENTORY -->
                @if(auth()->user()->hasAnyPermission(['products.view', 'categories.view', 'inventory.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'inventory products categories locations transfers adjustments'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.inventory') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('products.view'))
                        <a href="{{ route('products.index') }}" 
                           @click.prevent="openTab('{{ route('products.index') }}', '{{ __('messages.products') }}', 'fa-box')"
                           x-show="!menuSearch || 'products'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('products.index') }}') }">
                            <i class="fas fa-box w-5"></i>
                            <span>{{ __('messages.products') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('categories.view'))
                        <a href="{{ route('categories.index') }}" 
                           @click.prevent="openTab('{{ route('categories.index') }}', '{{ __('messages.categories') }}', 'fa-folder')"
                           x-show="!menuSearch || 'categories'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('categories.index') }}') }">
                            <i class="fas fa-folder w-5"></i>
                            <span>{{ __('messages.categories') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('products.view'))
                        <!-- Yatayat Registration Module -->
                        <a href="{{ route('yatayat.index') }}"
                            @click.prevent="openTab('{{ route('yatayat.index') }}', '{{ __('messages.yatayat_registration') }}', 'fa-car-side')"
                            x-show="!menuSearch || 'yatayat registration vehicle permit transport route'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('yatayat.index') }}') }">
                            <i class="fas fa-car-side w-5"></i>
                            <span>{{ __('messages.yatayat_registration') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('inventory.view'))
                        <a href="{{ route('locations.index') }}" 
                           @click.prevent="openTab('{{ route('locations.index') }}', '{{ __('messages.locations') }}', 'fa-warehouse')"
                           x-show="!menuSearch || 'locations warehouse'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('locations.index') }}') }">
                            <i class="fas fa-warehouse w-5"></i>
                            <span>{{ __('messages.locations') }}</span>
                        </a>
                        <a href="{{ route('stock-transfers.index') }}" 
                           @click.prevent="openTab('{{ route('stock-transfers.index') }}', '{{ __('messages.stock_transfers') }}', 'fa-exchange-alt')"
                           x-show="!menuSearch || 'stock transfers'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('stock-transfers.index') }}') }">
                            <i class="fas fa-exchange-alt w-5"></i>
                            <span>{{ __('messages.stock_transfers') }}</span>
                        </a>
                        <a href="{{ route('stock-adjustments.index') }}" 
                           @click.prevent="openTab('{{ route('stock-adjustments.index') }}', '{{ __('messages.stock_adjustments') }}', 'fa-sliders-h')"
                           x-show="!menuSearch || 'stock adjustments'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('stock-adjustments.index') }}') }">
                            <i class="fas fa-sliders-h w-5"></i>
                            <span>{{ __('messages.stock_adjustments') }}</span>
                        </a>
                        <a href="{{ route('category-stock-transfers.index') }}" 
                           @click.prevent="openTab('{{ route('category-stock-transfers.index') }}', '{{ __('messages.category_stock_transfers') }}', 'fa-sitemap')"
                           x-show="!menuSearch || 'category stock transfers'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('category-stock-transfers.index') }}') }">
                            <i class="fas fa-sitemap w-5"></i>
                            <span>{{ __('messages.category_stock_transfers') }}</span>
                        </a>
                        <a href="{{ route('category-stock-adjustments.index') }}" 
                           @click.prevent="openTab('{{ route('category-stock-adjustments.index') }}', '{{ __('messages.category_stock_adjustments') }}', 'fa-layer-group')"
                           x-show="!menuSearch || 'category stock adjustments'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('category-stock-adjustments.index') }}') }">
                            <i class="fas fa-layer-group w-5"></i>
                            <span>{{ __('messages.category_stock_adjustments') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                 <!-- PARTIES -->
                @if(auth()->user()->hasAnyPermission(['customers.view', 'suppliers.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'parties customers suppliers vendors buyers'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.parties') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('customers.view'))
                        <a href="{{ route('customers.index') }}" 
                           @click.prevent="openTab('{{ route('customers.index') }}', '{{ __('messages.customers') }}', 'fa-user-tag')"
                           x-show="!menuSearch || 'customers buyers'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('customers.index') }}') }">
                            <i class="fas fa-user-tag w-5"></i>
                            <span>{{ __('messages.customers') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('suppliers.view'))
                        <a href="{{ route('suppliers.index') }}" 
                           @click.prevent="openTab('{{ route('suppliers.index') }}', '{{ __('messages.suppliers') }}', 'fa-truck')"
                           x-show="!menuSearch || 'suppliers vendors'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('suppliers.index') }}') }">
                            <i class="fas fa-truck w-5"></i>
                            <span>{{ __('messages.suppliers') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- SERVICING -->
                @if(auth()->user()->hasAnyPermission(['tickets.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'servicing tickets'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('Servicing') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('tickets.view'))
                        <a href="{{ route('tickets.index') }}"
                            @click.prevent="openTab('{{ route('tickets.index') }}', '{{ __('Tickets') }}', 'fa-ticket-alt')"
                            x-show="!menuSearch || 'tickets'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('tickets.index') }}') }">
                            <i class="fas fa-ticket-alt w-5"></i>
                            <span>{{ __('Tickets') }}</span>
                        </a>
                        @endif
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('tickets.view'))
                        <a href="{{ route('jobs.index') }}"
                            @click.prevent="openTab('{{ route('jobs.index') }}', '{{ __('Jobs') }}', 'fa-ticket-alt')"
                            x-show="!menuSearch || 'jobs closed jobs'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('jobs.index') }}') }">
                            <i class="fas fa-file-invoice w-5"></i>
                            <span>{{ __('Jobs') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- SERVICING REPORTS -->
                @if(auth()->user()->hasAnyPermission(['job-reports.tickets', 'job-reports.jobs', 'job-reports.proforma', 'job-reports.invoice']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'reports servicing reports'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('Servicing Reports') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('job-reports.tickets'))
                        <a href="{{ route('job-reports.tickets') }}"
                            @click.prevent="openTab('{{ route('job-reports.tickets') }}', '{{ __('Ticket Report') }}', 'fa-clipboard-list')"
                            x-show="!menuSearch || 'ticket report'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 pl-8"
                            :class="{ 'active': isTabActive('{{ route('job-reports.tickets') }}') }">
                            <i class="fas fa-clipboard-list w-5"></i>
                            <span>{{ __('Ticket Report') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('job-reports.jobs'))
                        <a href="{{ route('job-reports.jobs') }}"
                            @click.prevent="openTab('{{ route('job-reports.jobs') }}', '{{ __('Jobs Report') }}', 'fa-file-invoice')"
                            x-show="!menuSearch || 'jobs report'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 pl-8"
                            :class="{ 'active': isTabActive('{{ route('job-reports.jobs') }}') }">
                            <i class="fas fa-file-invoice w-5"></i>
                            <span>{{ __('Jobs Report') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('job-reports.proforma'))
                        <a href="{{ route('job-reports.proforma') }}"
                            @click.prevent="openTab('{{ route('job-reports.proforma') }}', '{{ __('Proforma Invoice Report') }}', 'fa-file-invoice')"
                            x-show="!menuSearch || 'proforma invoice report'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 pl-8"
                            :class="{ 'active': isTabActive('{{ route('job-reports.proforma') }}') }">
                            <i class="fas fa-file-invoice-dollar w-5"></i>
                            <span>{{ __('Proforma Report') }}</span>
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('job-reports.invoice'))
                        <a href="{{ route('job-reports.invoice') }}"
                            @click.prevent="openTab('{{ route('job-reports.invoice') }}', '{{ __('Invoice Report') }}', 'fa-file-invoice-dollar')"
                            x-show="!menuSearch || 'invoice report'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 pl-8"
                            :class="{ 'active': isTabActive('{{ route('job-reports.invoice') }}') }">
                            <i class="fas fa-file-invoice-dollar w-5"></i>
                            <span>{{ __('Invoice Report') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
                
                <!-- MANUFACTURING -->
                @if(auth()->user()->hasAnyPermission(['manufacturing.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'manufacturing bom bill of materials work orders production'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.manufacturing') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('manufacturing.view'))
                        <a href="{{ route('manufacturing.bom.index') }}" 
                           @click.prevent="openTab('{{ route('manufacturing.bom.index') }}', '{{ __('messages.bill_of_materials') }}', 'fa-cogs')"
                           x-show="!menuSearch || 'bill of materials bom'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('manufacturing.bom.index') }}') }">
                            <i class="fas fa-cogs w-5"></i>
                            <span>{{ __('messages.bill_of_materials') }}</span>
                        </a>
                        <a href="{{ route('manufacturing.workorders.index') }}" 
                           @click.prevent="openTab('{{ route('manufacturing.workorders.index') }}', '{{ __('messages.work_orders') }}', 'fa-tasks')"
                           x-show="!menuSearch || 'work orders production'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('manufacturing.workorders.index') }}') }">
                            <i class="fas fa-tasks w-5"></i>
                            <span>{{ __('messages.work_orders') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- ACCOUNTING -->
                @if(auth()->user()->hasAnyPermission(['accounting.view', 'bank-accounts.view', 'tds.view', 'fixed-assets.view', 'budgets.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'accounting chart accounts journal ledger bank voucher tds assets depreciation budget'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.accounting') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('accounting.view'))
                        <a href="{{ route('accounts.index') }}" 
                           @click.prevent="openTab('{{ route('accounts.index') }}', '{{ __('messages.chart_of_accounts') }}', 'fa-sitemap')"
                           x-show="!menuSearch || 'chart accounts ledger'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounts.index') }}') }">
                            <i class="fas fa-sitemap w-5"></i>
                            <span>{{ __('messages.chart_of_accounts') }}</span>
                        </a>
                        <a href="{{ route('journals.index') }}" 
                           @click.prevent="openTab('{{ route('journals.index') }}', '{{ __('messages.journal_entries') }}', 'fa-book')"
                           x-show="!menuSearch || 'journal entries voucher'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('journals.index') }}') }">
                            <i class="fas fa-book w-5"></i>
                            <span>{{ __('messages.journal_entries') }}</span>
                        </a>
                        <a href="{{ route('payment-vouchers.index') }}" 
                           @click.prevent="openTab('{{ route('payment-vouchers.index') }}', '{{ __('messages.payment_vouchers') }}', 'fa-money-bill-wave')"
                           x-show="!menuSearch || 'payment voucher'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('payment-vouchers.index') }}') }">
                            <i class="fas fa-money-bill-wave w-5"></i>
                            <span>{{ __('messages.payment_vouchers') }}</span>
                        </a>
                        <a href="{{ route('receipt-vouchers.index') }}"
                           @click.prevent="openTab('{{ route('receipt-vouchers.index') }}', '{{ __('messages.receipt_vouchers') }}', 'fa-receipt')"
                           x-show="!menuSearch || 'receipt voucher'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('receipt-vouchers.index') }}') }">
                            <i class="fas fa-receipt w-5"></i>
                            <span>{{ __('messages.receipt_vouchers') }}</span>
                        </a>
                        <a href="{{ route('ledger-vouchers.index') }}"
                           @click.prevent="openTab('{{ route('ledger-vouchers.index') }}', '{{ __('messages.ledger_vouchers') }}', 'fa-file-invoice')"
                           x-show="!menuSearch || 'ledger voucher'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('ledger-vouchers.index') }}') }">
                            <i class="fas fa-file-invoice w-5"></i>
                            <span>{{ __('messages.ledger_vouchers') }}</span>
                        </a>
                        <a href="{{ route('ledgers.index') }}"
                           @click.prevent="openTab('{{ route('ledgers.index') }}', '{{ __('messages.ledger') }}', 'fa-book-open')"
                           x-show="!menuSearch || 'ledger party receivables payables'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('ledgers.index') }}') }">
                            <i class="fas fa-book-open w-5"></i>
                            <span>{{ __('messages.ledger') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('bank-accounts.view'))
                        <a href="{{ route('bank-accounts.index') }}" 
                           @click.prevent="openTab('{{ route('bank-accounts.index') }}', '{{ __('messages.bank_accounts') }}', 'fa-university')"
                           x-show="!menuSearch || 'bank accounts'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('bank-accounts.index') }}') }">
                            <i class="fas fa-university w-5"></i>
                            <span>{{ __('messages.bank_accounts') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('tds.view'))
                        <a href="{{ route('tds.index') }}" 
                           @click.prevent="openTab('{{ route('tds.index') }}', '{{ __('messages.tds') }}', 'fa-percent')"
                           x-show="!menuSearch || 'tds tax deduction source'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('tds.index') }}') }">
                            <i class="fas fa-percent w-5"></i>
                            <span>{{ __('messages.tds') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('fixed-assets.view'))
                        <a href="{{ route('fixed-assets.index') }}" 
                           @click.prevent="openTab('{{ route('fixed-assets.index') }}', '{{ __('messages.fixed_assets') }}', 'fa-landmark')"
                           x-show="!menuSearch || 'fixed assets depreciation'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('fixed-assets.index') }}') }">
                            <i class="fas fa-landmark w-5"></i>
                            <span>{{ __('messages.fixed_assets') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('budgets.view'))
                        <a href="{{ route('budgets.index') }}" 
                           @click.prevent="openTab('{{ route('budgets.index') }}', '{{ __('messages.budgets') }}', 'fa-piggy-bank')"
                           x-show="!menuSearch || 'budget planning forecast'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('budgets.index') }}') }">
                            <i class="fas fa-piggy-bank w-5"></i>
                            <span>{{ __('messages.budgets') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- FINANCE -->
                @if(auth()->user()->hasAnyPermission(['expenses.view', 'incomes.view', 'emis.view', 'bills.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'finance expenses income emi loan warranty template insurance yatayat'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.finance') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('expenses.view'))
                        <a href="{{ route('expenses.index') }}"
                            @click.prevent="openTab('{{ route('expenses.index') }}', '{{ __('messages.expenses') }}', 'fa-wallet')"
                            x-show="!menuSearch || 'expenses'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('expenses.index') }}') }">
                            <i class="fas fa-wallet w-5"></i>
                            <span>{{ __('messages.expenses') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('incomes.view'))
                        <a href="{{ route('incomes.index') }}"
                            @click.prevent="openTab('{{ route('incomes.index') }}', '{{ __('messages.income') }}', 'fa-hand-holding-usd')"
                            x-show="!menuSearch || 'income'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('incomes.index') }}') }">
                            <i class="fas fa-hand-holding-usd w-5"></i>
                            <span>{{ __('messages.income') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('emis.view'))
                        <a href="{{ route('emis.index') }}"
                            @click.prevent="openTab('{{ route('emis.index') }}', '{{ __('messages.emi') }}', 'fa-calculator')"
                            x-show="!menuSearch || 'emi loan installment'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('emis.index') }}') }">
                            <i class="fas fa-calculator w-5"></i>
                            <span>{{ __('messages.emi') }}</span>
                        </a>
                        <a href="{{ route('emi-templates.index') }}"
                            @click.prevent="openTab('{{ route('emi-templates.index') }}', '{{ __('messages.emi_templates') }}', 'fa-file-alt')"
                            x-show="!menuSearch || 'emi templates'.match(new RegExp(menuSearch, 'i'))"
                            class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                            :class="{ 'active': isTabActive('{{ route('emi-templates.index') }}') }">
                            <i class="fas fa-file-alt w-5"></i>
                            <span>{{ __('messages.emi_templates') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- HR & PAYROLL -->
                @if(auth()->user()->hasAnyPermission(['employees.view', 'salaries.view', 'departments.view', 'shifts.view', 'attendance.view', 'leaves.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'hr payroll employees salaries departments shifts attendance leave holidays'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.hr_payroll') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('employees.view'))
                        <a href="{{ route('employees.index') }}" 
                           @click.prevent="openTab('{{ route('employees.index') }}', '{{ __('messages.employees') }}', 'fa-users')"
                           x-show="!menuSearch || 'employees'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('employees.index') }}') }">
                            <i class="fas fa-users w-5"></i>
                            <span>{{ __('messages.employees') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('salaries.view'))
                        <a href="{{ route('salaries.index') }}" 
                           @click.prevent="openTab('{{ route('salaries.index') }}', '{{ __('messages.salaries') }}', 'fa-money-check-alt')"
                           x-show="!menuSearch || 'salaries'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('salaries.index') }}') }">
                            <i class="fas fa-money-check-alt w-5"></i>
                            <span>{{ __('messages.salaries') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('departments.view'))
                        <a href="{{ route('departments.index') }}" 
                           @click.prevent="openTab('{{ route('departments.index') }}', '{{ __('messages.departments') }}', 'fa-building')"
                           x-show="!menuSearch || 'departments'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('departments.index') }}') }">
                            <i class="fas fa-building w-5"></i>
                            <span>{{ __('messages.departments') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('shifts.view'))
                        <a href="{{ route('shifts.index') }}" 
                           @click.prevent="openTab('{{ route('shifts.index') }}', '{{ __('messages.shifts') }}', 'fa-clock')"
                           x-show="!menuSearch || 'shifts'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('shifts.index') }}') }">
                            <i class="fas fa-clock w-5"></i>
                            <span>{{ __('messages.shifts') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('attendance.view'))
                        <a href="{{ route('attendance.index') }}" 
                           @click.prevent="openTab('{{ route('attendance.index') }}', '{{ __('messages.attendance') }}', 'fa-calendar-check')"
                           x-show="!menuSearch || 'attendance'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('attendance.index') }}') }">
                            <i class="fas fa-calendar-check w-5"></i>
                            <span>{{ __('messages.attendance') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('leaves.view'))
                        <a href="{{ route('leaves.index') }}" 
                           @click.prevent="openTab('{{ route('leaves.index') }}', '{{ __('messages.leave_requests') }}', 'fa-calendar-minus')"
                           x-show="!menuSearch || 'leave requests'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('leaves.index') }}') }">
                            <i class="fas fa-calendar-minus w-5"></i>
                            <span>{{ __('messages.leave_requests') }}</span>
                        </a>
                        <a href="{{ route('leaves.balances') }}" 
                           @click.prevent="openTab('{{ route('leaves.balances') }}', '{{ __('messages.leave_balances') }}', 'fa-balance-scale')"
                           x-show="!menuSearch || 'leave balances'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('leaves.balances') }}') }">
                            <i class="fas fa-balance-scale w-5"></i>
                            <span>{{ __('messages.leave_balances') }}</span>
                        </a>
                        <a href="{{ route('leaves.holidays') }}" 
                           @click.prevent="openTab('{{ route('leaves.holidays') }}', '{{ __('messages.holidays') }}', 'fa-umbrella-beach')"
                           x-show="!menuSearch || 'holidays'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('leaves.holidays') }}') }">
                            <i class="fas fa-umbrella-beach w-5"></i>
                            <span>{{ __('messages.holidays') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('leaves.manage'))
                        <a href="{{ route('leaves.types') }}" 
                           @click.prevent="openTab('{{ route('leaves.types') }}', '{{ __('messages.leave_types') }}', 'fa-list-alt')"
                           x-show="!menuSearch || 'leave types'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('leaves.types') }}') }">
                            <i class="fas fa-list-alt w-5"></i>
                            <span>{{ __('messages.leave_types') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- TRANSPORTATION -->
                @if(auth()->user()->hasAnyPermission(['vehicles.view', 'drivers.view', 'transport-routes.view', 'delivery-trips.view', 'vehicle-expenses.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'transportation vehicles drivers routes delivery fleet'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('Transportation') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('vehicles.view'))
                        <a href="{{ route('vehicles.index') }}" 
                           @click.prevent="openTab('{{ route('vehicles.index') }}', 'Vehicles', 'fa-truck')"
                           x-show="!menuSearch || 'vehicles fleet cars trucks buses'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('vehicles.index') }}') }">
                            <i class="fas fa-truck w-5"></i>
                            <span>{{ __('Vehicles') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('drivers.view'))
                        <a href="{{ route('drivers.index') }}" 
                           @click.prevent="openTab('{{ route('drivers.index') }}', 'Drivers', 'fa-id-card')"
                           x-show="!menuSearch || 'drivers'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('drivers.index') }}') }">
                            <i class="fas fa-id-card w-5"></i>
                            <span>{{ __('Drivers') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('transport-routes.view'))
                        <a href="{{ route('transport-routes.index') }}" 
                           @click.prevent="openTab('{{ route('transport-routes.index') }}', 'Transport Routes', 'fa-route')"
                           x-show="!menuSearch || 'routes stops transport employee'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('transport-routes.index') }}') }">
                            <i class="fas fa-route w-5"></i>
                            <span>{{ __('Transport Routes') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('delivery-trips.view'))
                        <a href="{{ route('delivery-trips.index') }}" 
                           @click.prevent="openTab('{{ route('delivery-trips.index') }}', 'Delivery Trips', 'fa-shipping-fast')"
                           x-show="!menuSearch || 'delivery trips goods shipment'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('delivery-trips.index') }}') }">
                            <i class="fas fa-shipping-fast w-5"></i>
                            <span>{{ __('Delivery Trips') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('vehicle-expenses.view'))
                        <a href="{{ route('vehicle-expenses.index') }}" 
                           @click.prevent="openTab('{{ route('vehicle-expenses.index') }}', 'Vehicle Expenses', 'fa-gas-pump')"
                           x-show="!menuSearch || 'vehicle expenses fuel maintenance'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('vehicle-expenses.index') }}') }">
                            <i class="fas fa-gas-pump w-5"></i>
                            <span>{{ __('Vehicle Expenses') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- COMMUNICATION -->
                @if(auth()->user()->hasAnyPermission(['sms.view', 'crm.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'communication sms messages crm'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.communication') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('sms.view'))
                        <a href="{{ route('sms.index') }}" 
                           @click.prevent="openTab('{{ route('sms.index') }}', '{{ __('messages.sms_messages') }}', 'fa-sms')"
                           x-show="!menuSearch || 'sms messages'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('sms.index') }}') }">
                            <i class="fas fa-sms w-5"></i>
                            <span>{{ __('messages.sms_messages') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('crm.view'))
                        <a href="{{ route('crm.index') }}" 
                           @click.prevent="openTab('{{ route('crm.index') }}', '{{ __('messages.crm') }}', 'fa-handshake')"
                           x-show="!menuSearch || 'crm'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('crm.index') }}') }">
                            <i class="fas fa-handshake w-5"></i>
                            <span>{{ __('messages.crm') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- REPORTS -->
                @if(auth()->user()->hasAnyPermission(['reports.view', 'cash-flow.view', 'ratio-analysis.view', 'ird-reports.view', 'financial-report-packs.view', 'financial-report-packs.manage', 'audit-logs.view', 'custom-reports.view']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'reports dashboard sales inventory expense profit loss customer tax employee purchase vat register daily audit log financial statements trial balance aging'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.reports') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>

                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('reports.view'))
                        <a href="{{ route('reports.index') }}" 
                           @click.prevent="openTab('{{ route('reports.index') }}', '{{ __('messages.dashboard') }}', 'fa-tachometer-alt')"
                           x-show="!menuSearch || 'reports dashboard'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.index') }}') }">
                            <i class="fas fa-tachometer-alt w-5"></i>
                            <span>{{ __('messages.dashboard') }}</span>
                        </a>
                        <a href="{{ route('reports.sales') }}" 
                           @click.prevent="openTab('{{ route('reports.sales') }}', '{{ __('messages.sales_report') }}', 'fa-chart-line')"
                           x-show="!menuSearch || 'sales report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.sales') }}') }">
                            <i class="fas fa-chart-line w-5 text-xs"></i>
                            <span>{{ __('messages.sales_report') }}</span>
                        </a>
                        <a href="{{ route('reports.purchases') }}" 
                           @click.prevent="openTab('{{ route('reports.purchases') }}', '{{ __('messages.purchase_report') }}', 'fa-shopping-cart')"
                           x-show="!menuSearch || 'purchase report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.purchases') }}') }">
                            <i class="fas fa-shopping-cart w-5 text-xs"></i>
                            <span>{{ __('messages.purchase_report') }}</span>
                        </a>
                        <a href="{{ route('reports.inventory') }}"
                           @click.prevent="openTab('{{ route('reports.inventory') }}', '{{ __('messages.inventory_report') }}', 'fa-boxes')"
                           x-show="!menuSearch || 'inventory report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.inventory') }}') }">
                            <i class="fas fa-boxes w-5 text-xs"></i>
                            <span>{{ __('messages.inventory_report') }}</span>
                        </a>
                        <a href="{{ route('reports.stock-summary') }}"
                           @click.prevent="openTab('{{ route('reports.stock-summary') }}', '{{ __('messages.stock_summary') }}', 'fa-warehouse')"
                           x-show="!menuSearch || 'stock summary movement'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.stock-summary') }}') }">
                            <i class="fas fa-warehouse w-5 text-xs"></i>
                            <span>{{ __('messages.stock_summary') }}</span>
                        </a>
                        <a href="{{ route('reports.expenses') }}" 
                           @click.prevent="openTab('{{ route('reports.expenses') }}', '{{ __('messages.expense_report') }}', 'fa-receipt')"
                           x-show="!menuSearch || 'expense report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.expenses') }}') }">
                            <i class="fas fa-receipt w-5 text-xs"></i>
                            <span>{{ __('messages.expense_report') }}</span>
                        </a>
                        <a href="{{ route('reports.profit-loss') }}" 
                           @click.prevent="openTab('{{ route('reports.profit-loss') }}', '{{ __('messages.profit_loss') }}', 'fa-balance-scale')"
                           x-show="!menuSearch || 'profit loss'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.profit-loss') }}') }">
                            <i class="fas fa-balance-scale w-5 text-xs"></i>
                            <span>{{ __('messages.profit_loss') }}</span>
                        </a>
                        <a href="{{ route('reports.customers') }}" 
                           @click.prevent="openTab('{{ route('reports.customers') }}', '{{ __('messages.customer_report') }}', 'fa-user-friends')"
                           x-show="!menuSearch || 'customer report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.customers') }}') }">
                            <i class="fas fa-user-friends w-5 text-xs"></i>
                            <span>{{ __('messages.customer_report') }}</span>
                        </a>
                        <a href="{{ route('reports.tax') }}" 
                           @click.prevent="openTab('{{ route('reports.tax') }}', '{{ __('messages.tax_report') }}', 'fa-file-invoice-dollar')"
                           x-show="!menuSearch || 'tax report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.tax') }}') }">
                            <i class="fas fa-file-invoice-dollar w-5 text-xs"></i>
                            <span>{{ __('messages.tax_report') }}</span>
                        </a>
                        <a href="{{ route('reports.employees') }}" 
                           @click.prevent="openTab('{{ route('reports.employees') }}', '{{ __('messages.employee_report') }}', 'fa-user-tie')"
                           x-show="!menuSearch || 'employee report'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.employees') }}') }">
                            <i class="fas fa-user-tie w-5 text-xs"></i>
                            <span>{{ __('messages.employee_report') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['ird-reports.view', 'reports.view']))
                        <div class="pt-2 pb-1 px-4" x-show="!menuSearch || 'ird vat register daily sales purchase audit'.match(new RegExp(menuSearch, 'i'))">
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ __('messages.ird_compliance') }}</p>
                        </div>
                        <a href="{{ route('reports.vat-return') }}"
                           @click.prevent="openTab('{{ route('reports.vat-return') }}', '{{ __('messages.vat_return') }}', 'fa-file-alt')"
                           x-show="!menuSearch || 'vat return'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.vat-return') }}') }">
                            <i class="fas fa-file-alt w-5 text-xs"></i>
                            <span>{{ __('messages.vat_return') }}</span>
                        </a>
                        <a href="{{ route('reports.vat-summary') }}"
                           @click.prevent="openTab('{{ route('reports.vat-summary') }}', '{{ __('messages.vat_summary') }}', 'fa-percentage')"
                           x-show="!menuSearch || 'vat summary'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.vat-summary') }}') }">
                            <i class="fas fa-percentage w-5 text-xs"></i>
                            <span>{{ __('messages.vat_summary') }}</span>
                        </a>
                        <a href="{{ route('reports.sales-register') }}" 
                           @click.prevent="openTab('{{ route('reports.sales-register') }}', '{{ __('messages.sales_register') }}', 'fa-book')"
                           x-show="!menuSearch || 'sales register'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.sales-register') }}') }">
                            <i class="fas fa-book w-5 text-xs"></i>
                            <span>{{ __('messages.sales_register') }}</span>
                        </a>
                        <a href="{{ route('reports.purchase-register') }}" 
                           @click.prevent="openTab('{{ route('reports.purchase-register') }}', '{{ __('messages.purchase_register') }}', 'fa-book-open')"
                           x-show="!menuSearch || 'purchase register'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.purchase-register') }}') }">
                            <i class="fas fa-book-open w-5 text-xs"></i>
                            <span>{{ __('messages.purchase_register') }}</span>
                        </a>
                        <a href="{{ route('returns.index') }}" 
                           @click.prevent="openTab('{{ route('returns.index') }}', '{{ __('messages.return_register') }}', 'fa-undo')"
                           x-show="!menuSearch || 'return register sales purchase'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('returns.index') }}') }">
                            <i class="fas fa-undo w-5 text-xs"></i>
                            <span>{{ __('messages.return_register') }}</span>
                        </a>
                        <a href="{{ route('reports.daily-sales') }}" 
                           @click.prevent="openTab('{{ route('reports.daily-sales') }}', '{{ __('messages.daily_sales_summary') }}', 'fa-calendar-day')"
                           x-show="!menuSearch || 'daily sales summary'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('reports.daily-sales') }}') }">
                            <i class="fas fa-calendar-day w-5 text-xs"></i>
                            <span>{{ __('messages.daily_sales_summary') }}</span>
                        </a>
                        <div class="pt-2 pb-1 px-4" x-show="!menuSearch || 'accounting trial balance sheet profit loss aging receivable payable'.match(new RegExp(menuSearch, 'i'))">
                        @endif
                        @if(auth()->user()->hasAnyPermission(['reports.view', 'cash-flow.view', 'ratio-analysis.view', 'financial-report-packs.view', 'financial-report-packs.manage']))
                        <div class="pt-2 pb-1 px-4" x-show="!menuSearch || 'accounting trial balance sheet profit loss aging receivable payable cash flow ratio financial statement pack framework'.match(new RegExp(menuSearch, 'i'))">
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ __('messages.financial_statements') }}</p>
                        </div>
                        @endif
                        @if(auth()->user()->hasPermission('reports.view'))
                        <a href="{{ route('accounting-reports.trial-balance') }}" 
                           @click.prevent="openTab('{{ route('accounting-reports.trial-balance') }}', '{{ __('messages.trial_balance') }}', 'fa-balance-scale-left')"
                           x-show="!menuSearch || 'trial balance'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.trial-balance') }}') }">
                            <i class="fas fa-balance-scale-left w-5 text-xs"></i>
                            <span>{{ __('messages.trial_balance') }}</span>
                        </a>
                        <a href="{{ route('accounting-reports.balance-sheet') }}" 
                           @click.prevent="openTab('{{ route('accounting-reports.balance-sheet') }}', '{{ __('messages.balance_sheet') }}', 'fa-file-invoice-dollar')"
                           x-show="!menuSearch || 'balance sheet'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.balance-sheet') }}') }">
                            <i class="fas fa-file-invoice-dollar w-5 text-xs"></i>
                            <span>{{ __('messages.balance_sheet') }}</span>
                        </a>
                        <a href="{{ route('accounting-reports.profit-loss') }}" 
                           @click.prevent="openTab('{{ route('accounting-reports.profit-loss') }}', '{{ __('messages.pl_statement') }}', 'fa-chart-pie')"
                           x-show="!menuSearch || 'profit loss statement income'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.profit-loss') }}') }">
                            <i class="fas fa-chart-pie w-5 text-xs"></i>
                            <span>{{ __('messages.pl_statement') }}</span>
                        </a>
                        <a href="{{ route('accounting-reports.receivable-aging') }}" 
                           @click.prevent="openTab('{{ route('accounting-reports.receivable-aging') }}', '{{ __('messages.receivable_aging') }}', 'fa-user-clock')"
                           x-show="!menuSearch || 'receivable aging customer outstanding'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.receivable-aging') }}') }">
                            <i class="fas fa-user-clock w-5 text-xs"></i>
                            <span>{{ __('messages.receivable_aging') }}</span>
                        </a>
                        <a href="{{ route('accounting-reports.payable-aging') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.payable-aging') }}', '{{ __('messages.payable_aging') }}', 'fa-truck-loading')"
                           x-show="!menuSearch || 'payable aging supplier outstanding'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.payable-aging') }}') }">
                            <i class="fas fa-truck-loading w-5 text-xs"></i>
                            <span>{{ __('messages.payable_aging') }}</span>
                        </a>
                        <a href="{{ route('accounting-reports.day-book') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.day-book') }}', '{{ __('messages.day_book') }}', 'fa-calendar-alt')"
                           x-show="!menuSearch || 'day book daily transactions'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.day-book') }}') }">
                            <i class="fas fa-calendar-alt w-5 text-xs"></i>
                            <span>{{ __('messages.day_book') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['cash-flow.view', 'reports.view']))
                        <a href="{{ route('accounting-reports.cash-flow') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.cash-flow') }}', '{{ __('messages.cash_flow') }}', 'fa-cash-register')"
                           x-show="!menuSearch || 'cash flow statement direct indirect'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 text-sm"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.cash-flow') }}') }">
                            <i class="fas fa-cash-register w-5 text-xs"></i>
                            <span>{{ __('messages.cash_flow') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['ratio-analysis.view', 'reports.view']))
                        <a href="{{ route('accounting-reports.ratio-analysis') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.ratio-analysis') }}', '{{ __('messages.ratio_analysis') }}', 'fa-percentage')"
                           x-show="!menuSearch || 'ratio analysis current debt equity dscr'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 text-sm"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.ratio-analysis') }}') }">
                            <i class="fas fa-percentage w-5 text-xs"></i>
                            <span>{{ __('messages.ratio_analysis') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['financial-report-packs.manage', 'reports.view']))
                        <a href="{{ route('accounting-reports.framework-profile') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.framework-profile') }}', '{{ __('messages.financial_reporting_framework') }}', 'fa-cog')"
                           x-show="!menuSearch || 'financial reporting framework nfrs smes nas micro entities'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 text-sm"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.framework-profile') }}') }">
                            <i class="fas fa-cog w-5 text-xs"></i>
                            <span>{{ __('messages.financial_reporting_framework') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['financial-report-packs.view', 'financial-report-packs.manage', 'reports.view']))
                        <a href="{{ route('accounting-reports.financial-report-pack') }}"
                           @click.prevent="openTab('{{ route('accounting-reports.financial-report-pack') }}', '{{ __('Financial Statement Pack') }}', 'fa-file-invoice')"
                           @click.prevent="openTab('{{ route('accounting-reports.financial-report-pack') }}', '{{ __('messages.financial_statement_pack') }}', 'fa-file-invoice')"
                           x-show="!menuSearch || 'financial statement pack nfrs smes nas notes disclosures equity retained earnings'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300 text-sm"
                           :class="{ 'active': isTabActive('{{ route('accounting-reports.financial-report-pack') }}') }">
                            <i class="fas fa-file-invoice w-5 text-xs"></i>
                            <span>{{ __('messages.financial_statement_pack') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('audit-logs.view'))
                        <a href="{{ route('audit-logs.index') }}" 
                           @click.prevent="openTab('{{ route('audit-logs.index') }}', '{{ __('messages.audit_logs') }}', 'fa-history')"
                           x-show="!menuSearch || 'audit logs history trail'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('audit-logs.index') }}') }">
                            <i class="fas fa-history w-5 text-xs"></i>
                            <span>{{ __('messages.audit_logs') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('custom-reports.view'))
                        <a href="{{ route('custom-reports.index') }}" 
                           @click.prevent="openTab('{{ route('custom-reports.index') }}', '{{ __('messages.report_builder') }}', 'fa-tools')"
                           x-show="!menuSearch || 'custom report builder'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('custom-reports.index') }}') }">
                            <i class="fas fa-tools w-5 text-xs"></i>
                            <span>{{ __('messages.report_builder') }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                <!-- SETTINGS & ADMIN -->
                @if(auth()->user()->hasAnyPermission(['settings.view', 'settings.manage', 'branches.view', 'branch-access.view', 'branch-access.manage', 'currencies.view', 'users.view', 'roles.manage']))
                <div x-data="{ open: true }">
                    <div class="pt-4 pb-2 cursor-pointer select-none" @click="open = !open" x-show="!menuSearch || 'settings admin branches branch access multi branch currencies backups security sessions general company users roles'.match(new RegExp(menuSearch, 'i'))">
                        <p class="px-4 text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase flex items-center justify-between">
                            <span>{{ __('messages.settings') }}</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="{ 'rotate-180': !open }"></i>
                        </p>
                    </div>
                    <div x-show="open || menuSearch" x-collapse>
                        @if(auth()->user()->hasPermission('settings.view'))
                        <a href="{{ route('settings.index') }}" 
                           @click.prevent="openTab('{{ route('settings.index') }}', '{{ __('messages.general_settings') }}', 'fa-sliders-h')"
                           x-show="!menuSearch || 'general settings company'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('settings.index') }}') }">
                            <i class="fas fa-sliders-h w-5"></i>
                            <span>{{ __('messages.general_settings') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('branches.view'))
                        <a href="{{ route('branches.index') }}" 
                           @click.prevent="openTab('{{ route('branches.index') }}', '{{ __('messages.branches') }}', 'fa-code-branch')"
                           x-show="!menuSearch || 'branches locations offices'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('branches.index') }}') }">
                            <i class="fas fa-code-branch w-5"></i>
                            <span>{{ __('messages.branches') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasAnyPermission(['branch-access.view', 'branch-access.manage']))
                        <a href="{{ route('branch-access.index') }}" 
                           @click.prevent="openTab('{{ route('branch-access.index') }}', '{{ __('messages.branch_access') }}', 'fa-link')"
                           x-show="!menuSearch || 'branch access multi branch'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('branch-access.index') }}') }">
                            <i class="fas fa-link w-5"></i>
                            <span>{{ __('messages.branch_access') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('currencies.view'))
                        <a href="{{ route('currencies.index') }}" 
                           @click.prevent="openTab('{{ route('currencies.index') }}', '{{ __('messages.currencies') }}', 'fa-coins')"
                           x-show="!menuSearch || 'currencies exchange rate'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('currencies.index') }}') }">
                            <i class="fas fa-coins w-5"></i>
                            <span>{{ __('messages.currencies') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->isOwner() || auth()->user()->hasAnyPermission(['users.view', 'users.create']))
                        <a href="{{ route('settings.users.index') }}" 
                           @click.prevent="openTab('{{ route('settings.users.index') }}', '{{ __('messages.users') }}', 'fa-users-cog')"
                           x-show="!menuSearch || 'users accounts team members staff'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('settings.users.index') }}') }">
                            <i class="fas fa-users-cog w-5"></i>
                            <span>{{ __('messages.users') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->isOwner() || auth()->user()->hasPermission('roles.manage'))
                        <a href="{{ route('settings.roles.index') }}" 
                           @click.prevent="openTab('{{ route('settings.roles.index') }}', '{{ __('messages.roles_permissions') }}', 'fa-user-shield')"
                           x-show="!menuSearch || 'roles permissions access control'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('settings.roles.index') }}') }">
                            <i class="fas fa-user-shield w-5"></i>
                            <span>{{ __('messages.roles_permissions') }}</span>
                        </a>
                        @endif
                        @if(auth()->user()->hasPermission('settings.manage'))
                        <a href="{{ route('security-settings.index') }}" 
                           @click.prevent="openTab('{{ route('security-settings.index') }}', '{{ __('messages.security') }}', 'fa-shield-alt')"
                           x-show="!menuSearch || 'security password policy'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('security-settings.index') }}') }">
                            <i class="fas fa-shield-alt w-5"></i>
                            <span>{{ __('messages.security') }}</span>
                        </a>
                        <a href="{{ route('backups.index') }}" 
                           @click.prevent="openTab('{{ route('backups.index') }}', '{{ __('messages.backups') }}', 'fa-database')"
                           x-show="!menuSearch || 'backups database recovery'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('backups.index') }}') }">
                            <i class="fas fa-database w-5"></i>
                            <span>{{ __('messages.backups') }}</span>
                        </a>
                        @endif
                        <a href="{{ route('sessions.index') }}" 
                           @click.prevent="openTab('{{ route('sessions.index') }}', '{{ __('messages.sessions') }}', 'fa-desktop')"
                           x-show="!menuSearch || 'sessions devices logged in'.match(new RegExp(menuSearch, 'i'))"
                           class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                           :class="{ 'active': isTabActive('{{ route('sessions.index') }}') }">
                            <i class="fas fa-desktop w-5"></i>
                            <span>{{ __('messages.sessions') }}</span>
                        </a>
                    </div>
                </div>
                
                <!-- Chat (available to all users) -->
                <a href="{{ route('chat.index') }}"
                   @click.prevent="openTab('{{ route('chat.index') }}', 'Chat', 'fa-comments')"
                   x-show="!menuSearch || 'chat messages conversation'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('chat.index') }}') }">
                    <i class="fas fa-comments w-5"></i>
                    <span>Chat</span>
                    <span id="chat-unread-badge-main" class="hidden ml-auto w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-medium">0</span>
                </a>
                @endif

                <!-- EMPLOYEE PORTAL LINKS -->
                @if(auth()->user()->employee_id)
                <a href="{{ route('employee-portal.dashboard') }}"
                   @click.prevent="openTab('{{ route('employee-portal.dashboard') }}', '{{ __('messages.dashboard') }}', 'fa-th-large')"
                   x-show="!menuSearch || 'dashboard overview'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.dashboard') }}') }">
                    <i class="fas fa-th-large w-5"></i>
                    <span>{{ __('messages.dashboard') }}</span>
                </a>
                <a href="{{ route('employee-portal.today') }}"
                   @click.prevent="openTab('{{ route('employee-portal.today') }}', '{{ __('messages.today_attendance') }}', 'fa-clock')"
                   x-show="!menuSearch || 'today attendance check in out'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.today') }}') }">
                    <i class="fas fa-clock w-5"></i>
                    <span>{{ __('messages.today_attendance') }}</span>
                </a>
                <a href="{{ route('employee-portal.attendance') }}"
                   @click.prevent="openTab('{{ route('employee-portal.attendance') }}', '{{ __('messages.attendance') }}', 'fa-calendar-check')"
                   x-show="!menuSearch || 'attendance history records'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.attendance') }}') }">
                    <i class="fas fa-calendar-check w-5"></i>
                    <span>{{ __('messages.attendance') }}</span>
                </a>
                <a href="{{ route('employee-portal.leaves') }}"
                   @click.prevent="openTab('{{ route('employee-portal.leaves') }}', '{{ __('messages.leaves') }}', 'fa-calendar-times')"
                   x-show="!menuSearch || 'leaves vacation time off'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.leaves') }}') }">
                    <i class="fas fa-calendar-times w-5"></i>
                    <span>{{ __('messages.leaves') }}</span>
                </a>
                <a href="{{ route('employee-portal.salaries') }}"
                   @click.prevent="openTab('{{ route('employee-portal.salaries') }}', '{{ __('messages.salaries') }}', 'fa-money-bill-wave')"
                   x-show="!menuSearch || 'salaries pay salary payroll'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.salaries') }}') }">
                    <i class="fas fa-money-bill-wave w-5"></i>
                    <span>{{ __('messages.salaries') }}</span>
                </a>
                <a href="{{ route('employee-portal.profile') }}"
                   @click.prevent="openTab('{{ route('employee-portal.profile') }}', '{{ __('messages.profile') }}', 'fa-user-edit')"
                   x-show="!menuSearch || 'profile my account'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.profile') }}') }">
                    <i class="fas fa-user-edit w-5"></i>
                    <span>{{ __('messages.profile') }}</span>
                </a>
                <a href="{{ route('employee-portal.security') }}"
                   @click.prevent="openTab('{{ route('employee-portal.security') }}', '{{ __('messages.security') }}', 'fa-shield-alt')"
                   x-show="!menuSearch || 'security password session'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('employee-portal.security') }}') }">
                    <i class="fas fa-shield-alt w-5"></i>
                    <span>{{ __('messages.security') }}</span>
                </a>
                <a href="{{ route('chat.index') }}"
                   @click.prevent="openTab('{{ route('chat.index') }}', 'Chat', 'fa-comments')"
                   x-show="!menuSearch || 'chat messages conversation'.match(new RegExp(menuSearch, 'i'))"
                   class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-600 dark:text-gray-300"
                   :class="{ 'active': isTabActive('{{ route('chat.index') }}') }">
                    <i class="fas fa-comments w-5"></i>
                    <span>Chat</span>
                    <span id="chat-unread-badge" class="hidden ml-auto w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-medium">0</span>
                </a>
                @endif

            </nav>

            <!-- Bottom: Logout (always visible, compact) -->
            <div class="p-3 border-t border-gray-200 dark:border-gray-700 space-y-1">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-4 py-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400 transition-colors">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span>{{ __('messages.logout') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 ml-64 transition-all duration-300 flex flex-col" :class="sidebarOpen ? 'ml-64' : 'ml-0'">
            <!-- Top Bar -->
            <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-6 py-4 flex items-center justify-between sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <span class="text-lg font-semibold text-gray-800 dark:text-white truncate max-w-xs">
                        {{ auth()->user()->company->name ?? __('messages.my_company') }}
                    </span>
                </div>
                <!-- Global Search -->
                <div x-data="globalSearch()" class="relative flex-1 max-w-md mx-4" @keydown.ctrl.k.window.prevent="$refs.searchInput.focus()" @keydown.meta.k.window.prevent="$refs.searchInput.focus()">
                    <div class="relative">
                        <input x-ref="searchInput" type="text" x-model="query" @input.debounce.300ms="search()" @focus="showResults = query.length >= 2" @keydown.escape="showResults = false" placeholder="{{ __('messages.search_placeholder') }}" class="w-full pl-10 pr-4 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <i class="fas fa-search absolute left-3 top-2.5 text-gray-400"></i>
                    </div>
                    <!-- Results dropdown -->
                    <div x-show="showResults && results.length > 0" @click.away="showResults = false" x-cloak class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl z-50 max-h-96 overflow-y-auto">
                        <template x-for="result in results" :key="result.url">
                            <a :href="result.url" @click.prevent="openSearchResult(result)" class="flex items-center px-4 py-3 hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center mr-3">
                                    <i class="fas text-primary-500 text-sm" :class="result.icon"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="result.title"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 truncate" x-text="result.subtitle"></div>
                                </div>
                                <span class="text-xs text-gray-400 capitalize ml-2 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded" x-text="result.type"></span>
                            </a>
                        </template>
                    </div>
                    <!-- No results -->
                    <div x-show="showResults && query.length >= 2 && results.length === 0 && !loading" @click.away="showResults = false" x-cloak class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl z-50 p-4 text-center text-gray-500 text-sm">
                        {{ __('messages.no_results_found') }}
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <!-- SMS Icon -->
                    @if(auth()->user()->hasPermission('sms.view'))
                    <a href="{{ route('sms.index') }}" 
                       @click.prevent="openTab('{{ route('sms.index') }}', '{{ __('messages.sms_messages') }}', 'fa-sms')"
                       class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" title="{{ __('messages.sms_messages') }}">
                        <i class="fas fa-sms text-lg"></i>
                    </a>
                    @endif
                    <!-- Support Icon -->
                    @php
                        $supportSettings = auth()->user()->company->settings ?? [];
                        $supportPhone = $supportSettings['support_phone'] ?? '';
                        $supportWhatsapp = $supportSettings['support_whatsapp'] ?? '';
                        $supportEmail = $supportSettings['support_email'] ?? '';
                        $hasSupport = $supportPhone || $supportWhatsapp || $supportEmail;
                    @endphp
                    <div x-data="{ showSupport: false }" class="relative">
                        <button @click="showSupport = !showSupport" class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" title="{{ __('messages.support') }}">
                            <i class="fas fa-headset text-lg"></i>
                        </button>
                        <div x-show="showSupport" x-cloak @click.outside="showSupport = false" x-transition
                             class="absolute right-0 mt-2 w-72 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden z-50 p-4">
                            <h4 class="font-semibold text-gray-800 dark:text-white text-sm mb-3">{{ __('messages.need_help') }}</h4>
                            @if(!$hasSupport)
                            <div class="text-center py-3">
                                <i class="fas fa-cog text-gray-300 dark:text-gray-600 text-xl mb-2"></i>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('messages.no_support_configured') }}</p>
                                @if(auth()->user()->hasPermission('settings.manage'))
                                <a href="{{ route('settings.index') }}#support" class="text-xs text-primary-500 hover:underline mt-1 inline-block">{{ __('messages.configure_in_settings') }}</a>
                                @endif
                            </div>
                            @else
                            <div class="space-y-1">
                                @if($supportPhone)
                                <a href="tel:{{ $supportPhone }}" class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-9 h-9 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-phone text-green-600 text-sm"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800 dark:text-white">{{ __('messages.call_support') }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $supportPhone }}</p>
                                    </div>
                                </a>
                                @endif
                                @if($supportWhatsapp)
                                @php $waNumber = preg_replace('/[^0-9]/', '', $supportWhatsapp); @endphp
                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-9 h-9 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fab fa-whatsapp text-green-600 text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800 dark:text-white">{{ __('messages.whatsapp') }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $supportWhatsapp }}</p>
                                    </div>
                                </a>
                                @endif
                                @if($supportEmail)
                                <a href="mailto:{{ $supportEmail }}" class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-9 h-9 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-envelope text-blue-600 text-sm"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800 dark:text-white">{{ __('messages.email_support') }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $supportEmail }}</p>
                                    </div>
                                </a>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                    <!-- Branch Switcher -->
                    @php
                        $branchesForSwitcher = \App\Models\Branch::where('company_id', auth()->user()->company_id)->where('is_active', true)->orderBy('name')->get();
                        $activeBranchId = session('active_branch_id');
                        $currentBranchName = $activeBranchId ? ($branchesForSwitcher->firstWhere('id', $activeBranchId)?->name ?? __('messages.all_branches')) : __('messages.all_branches');
                        $userBranchId = auth()->user()->branch_id;
                        if ($userBranchId) {
                            $currentBranchName = $branchesForSwitcher->firstWhere('id', $userBranchId)?->name ?? __('messages.branch');
                        }
                        $canSwitch = !$userBranchId && (auth()->user()->isOwner() || auth()->user()->hasPermission('branches.manage'));
                    @endphp
                    @if($branchesForSwitcher->count() > 1)
                    <div x-data="{ branchOpen: false }" class="relative">
                        <button @click="branchOpen = !branchOpen"
                                class="flex items-center gap-2 px-3 py-1.5 text-sm border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-gray-700 dark:text-gray-300">
                            <i class="fas fa-building text-primary-500"></i>
                            <span class="max-w-[120px] truncate">{{ $currentBranchName }}</span>
                            @if($canSwitch)
                            <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                            @endif
                        </button>
                        @if($canSwitch)
                        <div x-show="branchOpen" x-cloak @click.outside="branchOpen = false" x-transition
                             class="absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden z-50">
                            <div class="px-4 py-2 border-b border-gray-200 dark:border-gray-700">
                                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase">{{ __('messages.switch_branch') }}</p>
                            </div>
                            <div class="max-h-64 overflow-y-auto">
                                <form action="{{ route('branches.switch') }}" method="POST" id="branchSwitchFormAll">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="">
                                    <button type="submit"
                                            class="w-full flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-left {{ !$activeBranchId ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">
                                        <i class="fas fa-globe w-4 text-center"></i>
                                        <span>{{ __('messages.all_branches') }}</span>
                                        @if(!$activeBranchId)
                                        <i class="fas fa-check ml-auto text-primary-500"></i>
                                        @endif
                                    </button>
                                </form>
                                @foreach($branchesForSwitcher as $b)
                                <form action="{{ route('branches.switch') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="{{ $b->id }}">
                                    <button type="submit"
                                            class="w-full flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-left {{ $activeBranchId == $b->id ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">
                                        <i class="fas {{ $b->is_main ? 'fa-star text-yellow-500' : 'fa-building' }} w-4 text-center"></i>
                                        <span>{{ $b->name }}</span>
                                        @if($activeBranchId == $b->id)
                                        <i class="fas fa-check ml-auto text-primary-500"></i>
                                        @endif
                                    </button>
                                </form>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif

                    <!-- Notification Bell -->
                    <div x-data="notificationBell()" x-init="fetchNotifications()" class="relative">
                        <button @click="toggleOpen()" class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors relative">
                            <i class="fas fa-bell text-lg"></i>
                            <span x-show="unreadCount > 0" x-cloak class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] flex items-center justify-center bg-red-500 text-white text-[10px] font-bold rounded-full px-1" x-text="unreadCount > 9 ? '9+' : unreadCount"></span>
                        </button>
                        <!-- Dropdown -->
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition
                             class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                <h3 class="font-semibold text-gray-800 dark:text-white text-sm">{{ __('messages.notifications') }}</h3>
                                <div class="flex items-center gap-2">
                                    <button x-show="totalCount > 0 && dismissed" @click="dismissed = false" x-cloak class="text-xs bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 px-2 py-0.5 rounded-full hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors cursor-pointer" x-text="totalCount + ' {{ __('messages.alerts') }}'" title="{{ __('messages.alerts') }}"></button>
                                    <span x-show="totalCount > 0 && !dismissed" class="text-xs bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 px-2 py-0.5 rounded-full" x-text="totalCount + ' {{ __('messages.alerts') }}'"></span>
                                    <button x-show="notifications.length > 0 && !dismissed" @click="clearAll()" class="text-xs text-gray-400 hover:text-red-500 dark:hover:text-red-400 transition-colors" title="{{ __('messages.clear_all') }}">
                                        <i class="fas fa-times-circle"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                <template x-if="loading">
                                    <div class="p-4 text-center text-gray-400"><i class="fas fa-spinner fa-spin"></i> {{ __('messages.loading') }}</div>
                                </template>
                                <template x-if="!loading && notifications.length === 0">
                                    <div class="p-6 text-center">
                                        <i class="fas fa-check-circle text-green-400 text-2xl mb-2"></i>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('messages.all_clear') }}</p>
                                    </div>
                                </template>
                                <template x-if="dismissed">
                                    <div class="p-6 text-center">
                                        <i class="fas fa-bell-slash text-gray-300 dark:text-gray-600 text-2xl mb-2"></i>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('messages.notifications_cleared') }}</p>
                                    </div>
                                </template>
                                <template x-for="n in (dismissed ? [] : notifications)" :key="n.id">
                                    <a :href="n.url" @click.prevent="openNotification(n)" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0 transition-colors">
                                        <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center mt-0.5" :class="n.iconBg">
                                            <i :class="'fas ' + n.icon + ' text-xs ' + n.iconColor"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-800 dark:text-white" x-text="n.title"></p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5" x-text="n.message"></p>
                                        </div>
                                    </a>
                                </template>
                            </div>
                            <div class="px-4 py-2 bg-gray-50 dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700">
                                <a href="{{ route('dashboard') }}" class="text-xs text-primary-500 hover:underline">{{ __('messages.view_dashboard') }}</a>
                            </div>
                        </div>
                        <!-- Ensure Tailwind CDN generates dynamic notification colors -->
                        <div class="hidden" aria-hidden="true">
                            <span class="bg-red-100 dark:bg-red-900/30 text-red-500"></span>
                            <span class="bg-yellow-100 dark:bg-yellow-900/30 text-yellow-500"></span>
                            <span class="bg-orange-100 dark:bg-orange-900/30 text-orange-500"></span>
                            <span class="bg-blue-100 dark:bg-blue-900/30 text-blue-500"></span>
                            <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-500"></span>
                        </div>
                    </div>
                    <!-- Dark Mode Toggle -->
                    <button @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode); document.querySelectorAll('iframe').forEach(f => { try { f.contentDocument.documentElement.classList.toggle('dark', darkMode) } catch(e){} })" 
                            class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-moon text-lg" x-show="!darkMode"></i>
                        <i class="fas fa-sun text-lg" x-show="darkMode" x-cloak></i>
                    </button>
                    <!-- Language Switcher (EN / नेपाली) -->
                    <div x-data="{ langOpen: false }" class="relative">
                        <button @click="langOpen = !langOpen" class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex items-center gap-1" title="{{ __('messages.switch_language') }}">
                            <i class="fas fa-language text-lg"></i>
                            <span class="text-xs font-medium">{{ app()->getLocale() === 'np' ? 'NE' : 'EN' }}</span>
                        </button>
                        <div x-show="langOpen" x-cloak @click.outside="langOpen = false" x-transition
                             class="absolute right-0 mt-2 w-36 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden z-50">
                            <form action="{{ route('locale.switch', 'en') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 {{ app()->getLocale() === 'en' ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400 font-semibold' : 'text-gray-700 dark:text-gray-300' }}">
                                    🇬🇧 English
                                </button>
                            </form>
                            <form action="{{ route('locale.switch', 'np') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 {{ app()->getLocale() === 'np' ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-600 dark:text-primary-400 font-semibold' : 'text-gray-700 dark:text-gray-300' }}">
                                    🇳🇵 नेपाली
                                </button>
                            </form>
                        </div>
                    </div>
                    <!-- Profile Avatar & Menu -->
                    <div x-data="{ profileOpen: false }" class="relative">
                        <button @click="profileOpen = !profileOpen" class="flex items-center gap-2 rounded-full hover:ring-2 hover:ring-primary-300 dark:hover:ring-primary-700 transition-all focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @if(auth()->user()->avatar)
                            <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover border-2 border-gray-200 dark:border-gray-600">
                            @else
                            <div class="w-9 h-9 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center border-2 border-gray-200 dark:border-gray-600">
                                <span class="text-primary-600 dark:text-primary-400 font-semibold text-sm">{{ substr(auth()->user()->name, 0, 1) }}</span>
                            </div>
                            @endif
                        </button>
                        <!-- Profile Dropdown -->
                        <div x-show="profileOpen" x-cloak @click.outside="profileOpen = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-72 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 overflow-hidden z-50">
                            <!-- User Info Header -->
                            <div class="px-4 py-4 bg-gradient-to-r from-primary-50 to-primary-100 dark:from-gray-700 dark:to-gray-700 border-b border-gray-200 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    @if(auth()->user()->avatar)
                                    <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}" class="w-12 h-12 rounded-full object-cover border-2 border-white dark:border-gray-600 shadow-sm">
                                    @else
                                    <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center border-2 border-white dark:border-gray-600 shadow-sm">
                                        <span class="text-primary-600 dark:text-primary-400 font-bold text-lg">{{ substr(auth()->user()->name, 0, 1) }}</span>
                                    </div>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ auth()->user()->email }}</p>
                                        @if(auth()->user()->role)
                                        <span class="inline-block mt-1 text-[10px] font-medium px-2 py-0.5 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400">{{ auth()->user()->role->name }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <!-- Menu Items -->
                            <div class="py-1">
                                @if(auth()->user()->hasPermission('settings.view'))
                                <a href="{{ route('settings.index') }}" @click.prevent="profileOpen = false; openTab('{{ route('settings.index') }}', '{{ __('messages.account_settings') }}', 'fa-cog')" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <i class="fas fa-user-cog w-5 text-gray-400"></i>
                                    <span>{{ __('messages.account_settings') }}</span>
                                </a>
                                @elseif(auth()->user()->employee_id)
                                <a href="{{ route('employee-portal.profile') }}" @click.prevent="profileOpen = false; openTab('{{ route('employee-portal.profile') }}', '{{ __('messages.profile') }}', 'fa-user-edit')" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <i class="fas fa-user-edit w-5 text-gray-400"></i>
                                    <span>{{ __('messages.profile') }}</span>
                                </a>
                                @endif
                            </div>
                            <!-- Logout -->
                            <div class="border-t border-gray-200 dark:border-gray-700 py-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <i class="fas fa-sign-out-alt w-5"></i>
                                        <span>{{ __('messages.sign_out') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Tab Bar -->
            <div class="bg-gray-100 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 flex items-center" x-show="tabs.length > 0">
                <div class="tab-bar flex-1">
                    <template x-for="(tab, index) in tabs" :key="tab.id">
                        <div class="tab-item"
                             :class="{ 'active': tab.id === activeTabId }"
                             @click="switchToTab(tab.id)">
                            <i :class="'fas ' + tab.icon + ' text-sm mr-2 text-gray-500 dark:text-gray-400'"></i>
                            <span class="tab-title text-sm text-gray-700 dark:text-gray-300" x-text="tab.title"></span>
                            <button class="tab-close text-gray-400" 
                                    @click.stop="closeTab(tab.id)"
                                    x-show="tabs.length > 1 || tab.url !== '{{ route('dashboard') }}'">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    </template>
                </div>
                <!-- Tab Actions -->
                <div class="flex items-center px-2 gap-1">
                    <button @click="closeAllTabs()" 
                            class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 rounded hover:bg-gray-200 dark:hover:bg-gray-700"
                            title="{{ __('messages.close_all_tabs') }}"
                            x-show="tabs.length > 1">
                        <i class="fas fa-times-circle text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Tab Content Area -->
            <div class="flex-1 relative">
                <!-- Embedded Content (for current page when no tabs) -->
                <div class="tab-content p-6" :class="{ 'active': !useTabbedMode }">
                    @if(session('success'))
                    <div class="mb-4 p-4 bg-green-100 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 rounded-lg" x-data="{ show: true }" x-show="show">
                        <div class="flex items-center justify-between">
                            <span>{{ session('success') }}</span>
                            <button @click="show = false" class="text-green-700 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300">&times;</button>
                        </div>
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-lg" x-data="{ show: true }" x-show="show">
                        <div class="flex items-center justify-between">
                            <span>{{ session('error') }}</span>
                            <button @click="show = false" class="text-red-700 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">&times;</button>
                        </div>
                    </div>
                    @endif

                    @if($errors->any())
                    <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-lg">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    @yield('content')
                </div>

                <!-- Tabbed Iframe Content -->
                <template x-for="tab in tabs" :key="tab.id">
                    <div class="tab-content absolute inset-0" :class="{ 'active': tab.id === activeTabId && useTabbedMode }">
                        <div class="tab-loading" x-show="tab.loading">
                            <div class="spinner"></div>
                        </div>
                       <iframe :src="tab.url + (tab.url.includes('?') ? '&' : '?') + '_tab=1&_refresh=' + (tab.refreshKey || 0)"
                                :id="'tab-frame-' + tab.id"
                                class="tab-iframe"
                                x-show="!tab.loading"
                                @load="tab.loading = false"></iframe>
                    </div>
                </template>
            </div>
        </main>
    </div>
    @else
    @yield('content')
    @endauth

    <script>
        function tabManager() {
            return {
                sidebarOpen: true,
                tabs: [],
                activeTabId: null,
                useTabbedMode: false,
                tabCounter: 0,
                userKey: @json(auth()->id()),
                tabsStorageKey: null,
                activeTabStorageKey: null,
                logoutListenerBound: false,
                tabRefreshNonce: Date.now(),
                lastDataChangeAt: 0,

                init() {
                    this.initStorageKeys();
                    this.bindLogoutCleanup();

                    // Check if we're inside an iframe (tab mode)
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('_tab') === '1') {
                        // We're inside a tab iframe, don't initialize tab management
                        this.useTabbedMode = false;
                        return;
                    }

                    if (!this.tabsStorageKey || !this.activeTabStorageKey) {
                        return;
                    }

                    // Load saved tabs from sessionStorage
                    const savedTabs = sessionStorage.getItem(this.tabsStorageKey);
                    const savedActiveTab = sessionStorage.getItem(this.activeTabStorageKey);
                    
                    if (savedTabs) {
                        try {
                            this.tabs = JSON.parse(savedTabs);
                            this.tabs.forEach(tab => {
                                tab.loading = false;
                                tab.refreshKey = tab.refreshKey || this.tabRefreshNonce;
                            });
                            this.tabCounter = Math.max(...this.tabs.map(t => t.id), 0);
                            if (savedActiveTab) {
                                const parsedActiveId = parseInt(savedActiveTab, 10);
                                this.activeTabId = Number.isFinite(parsedActiveId) ? parsedActiveId : null;
                            }
                            if (this.tabs.length > 0) {
                                this.useTabbedMode = true;
                                if (!this.tabs.some(t => t.id === this.activeTabId)) {
                                    this.activeTabId = this.tabs[0].id;
                                    this.saveTabs();
                                }
                            }
                        } catch (e) {
                            console.error('Error loading tabs:', e);
                        }
                    }

                    // Listen for messages from iframes
                    window.addEventListener('message', (event) => {
                        if (event.origin !== window.location.origin || !event.data) {
                            return;
                        }

                        if (event.data.type === 'openTab') {
                            this.openTab(event.data.url, event.data.title, event.data.icon);
                        } else if (event.data.type === 'updateTabTitle') {
                            const rawTabId = event.data.tabId;
                            const tabId = rawTabId === null || rawTabId === undefined ? null : Number(rawTabId);
                            if (Number.isFinite(tabId) && tabId > 0) {
                                this.updateTabTitle(tabId, event.data.title);
                            } else {
                                this.updateActiveTabTitle(event.data.title);
                            }
                        } else if (event.data.type === 'dataChanged') {
                            this.handleDataChanged(event.data);
                        }
                    });

                    window.addEventListener('storage', (event) => {
                        if (event.key !== 'autocare_data_changed' || !event.newValue) {
                            return;
                        }

                        try {
                            this.handleDataChanged(JSON.parse(event.newValue));
                        } catch (e) {}
                    });

                    // Expose openTab globally so nested components can open tabs.
                    window.openTab = (url, title, icon = 'fa-file') => this.openTab(url, title, icon);
                },

                initStorageKeys() {
                    if (!this.userKey) {
                        return;
                    }
                    this.tabsStorageKey = `autocare_tabs_${this.userKey}`;
                    this.activeTabStorageKey = `autocare_active_tab_${this.userKey}`;
                    sessionStorage.removeItem('autocare_tabs');
                    sessionStorage.removeItem('autocare_active_tab');
                },

                bindLogoutCleanup() {
                    if (this.logoutListenerBound) {
                        return;
                    }
                    this.logoutListenerBound = true;

                    const logoutUrl = @json(route('logout'));
                    const logoutPath = new URL(logoutUrl, window.location.origin).pathname;

                    document.addEventListener('submit', (event) => {
                        const form = event.target;
                        if (!form || form.tagName !== 'FORM' || !form.action) {
                            return;
                        }
                        const formPath = new URL(form.action, window.location.origin).pathname;
                        if (formPath !== logoutPath) {
                            return;
                        }
                        this.clearStoredTabs();
                    });
                },

                clearStoredTabs() {
                    if (this.tabsStorageKey) {
                        sessionStorage.removeItem(this.tabsStorageKey);
                    }
                    if (this.activeTabStorageKey) {
                        sessionStorage.removeItem(this.activeTabStorageKey);
                    }
                    sessionStorage.removeItem('autocare_tabs');
                    sessionStorage.removeItem('autocare_active_tab');
                },

                openTab(url, title, icon = 'fa-file') {
                    // Check if tab already exists
                    const existingTab = this.tabs.find(t => t.url === url);
                    if (existingTab) {
                        this.switchToTab(existingTab.id);
                        return;
                    }

                    // Create new tab
                    this.tabCounter++;
                    const newTab = {
                        id: this.tabCounter,
                        url: url,
                        title: title,
                        icon: icon,
                        loading: true,
                        refreshKey: this.tabRefreshNonce
                    };

                    this.tabs.push(newTab);
                    this.activeTabId = newTab.id;
                    this.useTabbedMode = true;
                    this.saveTabs();
                },

                switchToTab(tabId) {
                    this.activeTabId = tabId;
                    this.saveTabs();
                },

                closeTab(tabId) {
                    const tabIndex = this.tabs.findIndex(t => t.id === tabId);
                    if (tabIndex === -1) return;

                    this.tabs.splice(tabIndex, 1);

                    if (this.tabs.length === 0) {
                        this.useTabbedMode = false;
                        this.activeTabId = null;
                        // Redirect to dashboard
                        window.location.href = '{{ route('dashboard') }}';
                    } else if (this.activeTabId === tabId) {
                        // Switch to adjacent tab
                        const newIndex = Math.min(tabIndex, this.tabs.length - 1);
                        this.activeTabId = this.tabs[newIndex].id;
                    }

                    this.saveTabs();
                },

                closeAllTabs() {
                    if (confirm('{{ __('messages.close_all_tabs') }}?')) {
                        this.tabs = [];
                        this.useTabbedMode = false;
                        this.activeTabId = null;
                        this.clearStoredTabs();
                        window.location.href = '{{ route('dashboard') }}';
                    }
                },

                isTabActive(url) {
                    if (!this.useTabbedMode) return false;
                    const activeTab = this.tabs.find(t => t.id === this.activeTabId);
                    return activeTab && activeTab.url === url;
                },

                updateActiveTabTitle(title) {
                    const activeTab = this.tabs.find(t => t.id === this.activeTabId);
                    if (activeTab) {
                        activeTab.title = title;
                        this.saveTabs();
                    }
                },

                updateTabTitle(tabId, title) {
                    const tab = this.tabs.find(t => t.id === tabId);
                    if (tab) {
                        tab.title = title;
                        this.saveTabs();
                    }
                },

                handleDataChanged(payload = {}) {
                    const changedAt = Number(payload.changedAt) || Date.now();
                    if (changedAt <= this.lastDataChangeAt) {
                        return;
                    }
                    this.lastDataChangeAt = changedAt;
                    this.refreshOpenTabs(payload.sourceTabId ? Number(payload.sourceTabId) : null);
                },

                refreshOpenTabs(sourceTabId = null) {
                    if (!this.tabs.length) {
                        return;
                    }

                    this.tabRefreshNonce = Date.now();
                    this.tabs.forEach((tab) => {
                        if (sourceTabId && tab.id === sourceTabId) {
                            return;
                        }

                        tab.loading = true;
                        tab.refreshKey = this.tabRefreshNonce;
                    });
                },

                saveTabs() {
                    if (!this.tabsStorageKey) {
                        return;
                    }
                    sessionStorage.setItem(this.tabsStorageKey, JSON.stringify(this.tabs.map(t => ({
                        id: t.id,
                        url: t.url,
                        title: t.title,
                        icon: t.icon
                    }))));
                    if (this.activeTabId) {
                        sessionStorage.setItem(this.activeTabStorageKey, this.activeTabId.toString());
                    } else if (this.activeTabStorageKey) {
                        sessionStorage.removeItem(this.activeTabStorageKey);
                    }
                }
            };
        }

        function globalSearch() {
            return {
                query: '',
                results: [],
                showResults: false,
                loading: false,
                async search() {
                    if (this.query.length < 2) {
                        this.results = [];
                        this.showResults = false;
                        return;
                    }
                    this.loading = true;
                    try {
                        const response = await fetch('/search?q=' + encodeURIComponent(this.query), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await response.json();
                        this.results = data.results;
                        this.showResults = true;
                    } catch (e) {
                        console.error('Search error:', e);
                    }
                    this.loading = false;
                },
                openSearchResult(result) {
                    this.showResults = false;
                    this.query = '';
                    if (typeof openTab === 'function') {
                        openTab(result.url, result.title, result.icon);
                    } else {
                        window.location.href = result.url;
                    }
                }
            };
        }

        function notificationBell() {
            return {
                open: false,
                loading: false,
                notifications: [],
                totalCount: 0,
                unreadCount: 0,
                dismissed: false,

                async fetchNotifications() {
                    this.loading = true;
                    try {
                        const response = await fetch('{{ route("notifications.data") }}');
                        const data = await response.json();
                        this.notifications = data.notifications || [];
                        this.totalCount = data.totalCount || 0;
                        this.unreadCount = data.unreadCount ?? data.totalCount ?? 0;
                        this.dismissed = false;
                    } catch (e) {
                        console.error('Failed to fetch notifications:', e);
                        this.notifications = [];
                        this.totalCount = 0;
                        this.unreadCount = 0;
                    }
                    this.loading = false;
                },

                async toggleOpen() {
                    this.open = !this.open;
                    if (this.open && this.unreadCount > 0) {
                        // Mark as read when opening
                        this.unreadCount = 0;
                        try {
                            await fetch('{{ route("notifications.mark-read") }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Content-Type': 'application/json',
                                },
                            });
                        } catch (e) {
                            console.error('Failed to mark notifications as read:', e);
                        }
                    }
                },

                async clearAll() {
                    this.dismissed = true;
                    this.unreadCount = 0;
                    try {
                        await fetch('{{ route("notifications.dismiss") }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Content-Type': 'application/json',
                            },
                        });
                    } catch (e) {
                        console.error('Failed to dismiss notifications:', e);
                    }
                },

                openNotification(notification) {
                    this.open = false;

                    if (typeof window.openTab === 'function') {
                        const title = notification.icon === 'fa-comments' ? 'Chat' : notification.title;
                        const icon = notification.icon === 'fa-comments' ? 'fa-comments' : 'fa-bell';
                        window.openTab(notification.url, title, icon);
                        return;
                    }

                    window.location.href = notification.url;
                },

                init() {
                    this.fetchNotifications();
                    // Refresh frequently so chat notifications appear quickly.
                    setInterval(() => this.fetchNotifications(), 10000);
                }
            };
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function markFilterActions(root = document) {
                const filterLabels = @json(array_values(array_unique(['filter', strtolower(__('messages.filter'))])));
                const candidates = [];

                if (root.matches && root.matches('button, a')) {
                    candidates.push(root);
                }

                if (root.querySelectorAll) {
                    candidates.push(...root.querySelectorAll('button, a'));
                }

                candidates.forEach(function(element) {
                    const text = (element.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
                    const hasFilterIcon = !!element.querySelector('.fa-filter');
                    const hasSearchFilterLabel = !!element.querySelector('.fa-search') && filterLabels.includes(text);

                    if (hasFilterIcon || hasSearchFilterLabel || filterLabels.includes(text)) {
                        element.classList.add('av-filter-action');
                    }
                });
            }

            markFilterActions();

            const filterActionObserver = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            markFilterActions(node);
                        }
                    });
                });
            });

            filterActionObserver.observe(document.documentElement || document.body, { childList: true, subtree: true });
        });
    </script>

    @include('partials.keyboard-shortcuts')

    @stack('scripts')

    @auth
    <!-- Auto-Logout -->
    <div x-data="autoLogout({{ auth()->user()->company->settings['auto_logout_minutes'] ?? 30 }})" x-init="init()" x-cloak>
        <template x-if="showWarning">
            <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-2xl max-w-sm w-full mx-4 border border-gray-200 dark:border-gray-700 text-center">
                    <div class="w-16 h-16 bg-primary-100 dark:bg-primary-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-clock text-primary-500 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">{{ __('messages.session_expiring') }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                        {{ __('messages.logged_out_in') }} <span class="font-bold text-primary-500" x-text="remainingSeconds"></span> {{ __('messages.seconds_due_inactivity') }}
                    </p>
                    <button @click="resetTimer()" class="px-6 py-2 bg-primary-500 hover:bg-primary-600 text-white rounded-lg shadow transition font-medium w-full">
                        <i class="fas fa-mouse-pointer mr-2"></i>{{ __('messages.stay_logged_in') }}
                    </button>
                </div>
            </div>
        </template>
    </div>

    <script>
        function autoLogout(timeoutMinutes) {
            return {

    
                timeoutMs: timeoutMinutes * 60 * 1000,
                warningMs: 2 * 60 * 1000,
                showWarning: false,
                remainingSeconds: 120,
                timer: null,
                warningTimer: null,
                countdownInterval: null,

                init() {
                    this.resetTimer();
                    const events = ['mousemove', 'keypress', 'click', 'scroll', 'touchstart'];
                    events.forEach(event => {
                        document.addEventListener(event, () => {
                            if (!this.showWarning) {
                                this.resetTimer();
                            }
                        }, { passive: true });
                    });
                },

                resetTimer() {
                    this.showWarning = false;
                    clearTimeout(this.timer);
                    clearTimeout(this.warningTimer);
                    clearInterval(this.countdownInterval);

                    // Set warning timer
                    this.warningTimer = setTimeout(() => {
                        this.showWarning = true;
                        this.remainingSeconds = Math.floor(this.warningMs / 1000);
                        this.countdownInterval = setInterval(() => {
                            this.remainingSeconds--;
                            if (this.remainingSeconds <= 0) {
                                clearInterval(this.countdownInterval);
                            }
                        }, 1000);
                    }, this.timeoutMs - this.warningMs);

                    // Set logout timer
                    this.timer = setTimeout(() => {
                        this.performLogout();
                    }, this.timeoutMs);
                },

                performLogout() {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("logout") }}';
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            };
        }
    </script>
    @endauth

    <script>
    // Password show/hide toggle for all password fields (handles dynamic additions)
    (function() {
        function attachToggle(input) {
            try {
                if (!input || input.type !== 'password' || input.hasAttribute('data-no-toggle') || input.dataset.passwordToggleAttached) return;
                input.dataset.passwordToggleAttached = '1';

                // Prefer using the input's parent if it's positioned; otherwise wrap the input.
                const parent = input.parentNode;
                let container = null;
                try {
                    const parentStyle = parent && window.getComputedStyle(parent);
                    if (parent && parentStyle && parentStyle.position && parentStyle.position !== 'static') {
                        container = parent;
                        container.classList.add('password-toggle-wrapper-parent');
                    }
                } catch (e) {}

                if (!container) {
                    let wrapper = input.closest('.password-toggle-wrapper');
                    if (!wrapper) {
                        wrapper = document.createElement('div');
                        wrapper.className = 'password-toggle-wrapper';
                        wrapper.style.position = 'relative';
                        wrapper.style.display = 'inline-block';
                        wrapper.style.width = '100%';
                        input.parentNode.insertBefore(wrapper, input);
                        wrapper.appendChild(input);
                    }
                    container = wrapper;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.innerHTML = '<i class="far fa-eye"></i>';
                btn.title = 'Show password';
                btn.className = 'password-toggle';
                btn.style.position = 'absolute';
                btn.style.right = '0.5rem';
                btn.style.top = '50%';
                btn.style.transform = 'translateY(-50%)';
                btn.style.background = 'transparent';
                btn.style.border = 'none';
                btn.style.cursor = 'pointer';
                btn.style.color = 'var(--tw-text-opacity, #6b7280)';
                btn.style.padding = '0.25rem';

                // Make room for the button
                try {
                    const style = window.getComputedStyle(input);
                    const pr = parseFloat(style.paddingRight) || 0;
                    if (pr < 2) input.style.paddingRight = '2.5rem';
                } catch (e) {}

                container.appendChild(btn);

                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (input.type === 'password') {
                        input.type = 'text';
                        btn.innerHTML = '<i class="far fa-eye-slash"></i>';
                        btn.title = 'Hide password';
                    } else {
                        input.type = 'password';
                        btn.innerHTML = '<i class="far fa-eye"></i>';
                        btn.title = 'Show password';
                    }
                });

                // Debug: mark and log attachment
                try {
                    btn.setAttribute('data-attached-for', input.name || input.id || 'unknown');
                    if (window.console && window.console.debug) console.debug('Password toggle attached for', input, btn);
                } catch (e) {}
            } catch (err) {
                if (window.console && window.console.error) console.error('attachToggle error', err);
            }
        }

        function scanAndAttach(root = document) {
            try {
                const list = Array.from(root.querySelectorAll('input[type="password"]'));
                list.forEach(attachToggle);
            } catch (e) {}
        }

        // Initial scan
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => scanAndAttach(document));
        } else {
            scanAndAttach(document);
        }

        // Expose a global function to allow manual rescanning of a root element
        try {
            window.attachPasswordToggles = function(root) {
                scanAndAttach(root || document);
            };
        } catch (e) {}

        // Observe future additions (for Alpine/dynamic forms)
        const observer = new MutationObserver(function(mutations) {
            for (const m of mutations) {
                if (m.type === 'childList') {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType !== 1) return;
                        if (node.matches && node.matches('input[type="password"]')) {
                            attachToggle(node);
                        } else {
                            scanAndAttach(node);
                        }
                    });
                }
                if (m.type === 'attributes' && m.target && m.target.matches && m.target.matches('input[type="password"]')) {
                    attachToggle(m.target);
                }
            }
        });

        observer.observe(document.documentElement || document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['type'] });
    })();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js')
            .then(reg => console.log('SW registered'))
            .catch(err => console.log('SW registration failed'));
    }
    </script>
</body>
</html>
@endif