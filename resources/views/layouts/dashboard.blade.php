<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/app/img/logo-bengkel.jpg') }}" type="image/jpg">

    <title>{{ config('app.name', 'Bengkel Management') }} | @yield('title')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    <style>
        .required-field::after {
            content: " *";
            color: #ef4444;
            /* Warna merah */
        }

        input::placeholder,
        textarea::placeholder {
            color: #9ca3af !important;
            opacity: 1 !important;
        }

        .action-dropdown {
            position: relative;
            display: inline-block;
            text-align: left;
        }

        .action-dropdown-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.625rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1rem;
            color: #e5e7eb;
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 0.375rem;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .action-dropdown-toggle:hover,
        .action-dropdown-toggle[aria-expanded="true"] {
            background-color: #4b5563;
            border-color: #6b7280;
            color: #ffffff;
        }

        .action-dropdown-chevron {
            width: 0.875rem;
            height: 0.875rem;
            flex-shrink: 0;
            transition: transform 0.15s ease;
        }

        .action-dropdown-toggle[aria-expanded="true"] .action-dropdown-chevron {
            transform: rotate(180deg);
        }

        .action-dropdown-menu {
            display: none;
            position: fixed;
            z-index: 9999;
            min-width: 10.5rem;
            padding: 0.25rem 0;
            background-color: #1f2937;
            border: 1px solid #4b5563;
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5), 0 4px 10px -2px rgba(0, 0, 0, 0.35);
        }

        .action-dropdown-menu.is-open {
            display: block;
        }

        .action-dropdown-menu form {
            margin: 0;
            padding: 0;
            display: block;
            width: 100%;
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.5rem 0.75rem;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.25rem;
            text-align: left;
            background: transparent;
            border: 0;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.12s ease;
        }

        .action-dropdown-item:hover {
            background-color: #374151;
        }

        .action-dropdown-item svg {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
        }

        .action-item-blue { color: #60a5fa; }
        .action-item-blue:hover { color: #93c5fd; }
        .action-item-yellow { color: #fbbf24; }
        .action-item-yellow:hover { color: #fcd34d; }
        .action-item-green { color: #4ade80; }
        .action-item-green:hover { color: #86efac; }
        .action-item-red { color: #f87171; }
        .action-item-red:hover { color: #fca5a5; }
        .action-item-gray { color: #d1d5db; }
        .action-item-gray:hover { color: #ffffff; }
    </style>
</head>

<body class="font-sans antialiased" data-url="{{ url('/') }}">
    <div class="flex dark:bg-gray-900">
        <x-nav-bar />
        <x-sidebar />
        <main class="w-full md:ml-72 min-h-screen flex-1 overflow-x-hidden" style="margin-top: 72px">
            @yield('content')
        </main>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var base_url = $('body').data('url');

        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList && e.target.classList.contains('numeric-input')) {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
            }
            if (e.target && e.target.classList && e.target.classList.contains('rupiah-input')) {
                window.formatRupiahInput(e.target);
            }
        });

        window.parseRupiah = function(val) {
            if (val === null || val === undefined) return 0;
            if (typeof val === 'number') return isNaN(val) ? 0 : val;
            let s = String(val).trim();
            if (!s) return 0;
            const negative = s.startsWith('-');
            if (s.includes(',')) {
                s = s.replace(/[^0-9,]/g, '').replace(',', '.');
            } else if (/^\D*\d{1,3}(\.\d{3})+$/.test(s)) {
                s = s.replace(/[^0-9]/g, '');
            } else if (/^\D*\d+\.\d{1,2}$/.test(s)) {
                s = s.replace(/[^0-9.]/g, '');
            } else {
                s = s.replace(/[^0-9]/g, '');
            }
            const num = parseFloat(s) || 0;
            return negative ? -num : num;
        };

        function formatRupiah(angka) {
            if (angka === null || angka === undefined || angka === '') return '';
            const num = Math.round(Number(angka) || 0);
            const sign = num < 0 ? '-' : '';
            return sign + Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
        window.formatRupiah = formatRupiah;

        window.formatRp = function(angka) {
            const num = Math.round(Number(angka) || 0);
            return (num < 0 ? '-' : '') + 'Rp ' + Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        window.formatRupiahInput = function(el) {
            if (!el) return;
            const raw = String(el.value ?? '').trim();
            if (raw === '') return;
            const allowZero = el.dataset.allowZero === '1';
            const num = Math.round(window.parseRupiah(raw));
            if (num === 0 && !allowZero && raw.replace(/\D/g, '') === '') {
                el.value = '';
                return;
            }
            el.value = 'Rp ' + Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.rupiah-input').forEach(function(el) {
                if (el.value !== '') {
                    window.formatRupiahInput(el);
                }
            });
        });

        // Strip formatting before any form submits so numeric backend validation passes cleanly.
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (!form || !form.querySelectorAll) return;
            form.querySelectorAll('.rupiah-input').forEach(function(el) {
                if (el.disabled) return;
                const raw = String(el.value ?? '').trim();
                if (raw === '') return;
                el.value = String(Math.round(window.parseRupiah(raw)));
            });
        }, true);

        function originalNumber(angka) {
            if (!angka) return '';

            angka = parseInt(String(angka).replace(/\D/g, ''), 10);
            return angka;
        }

        // Unified Action Dropdown (fixed-positioned so overflow-x-auto never clips menus)
        (function() {
            const ICONS = {
                eye: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>',
                edit: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>',
                print: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>',
                trash: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>',
                cash: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                check: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'
            };
            const VALID_COLORS = ['blue', 'yellow', 'green', 'red', 'gray'];

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function closeAllActionDropdowns(exceptMenu) {
                document.querySelectorAll('.action-dropdown-menu.is-open').forEach(function(menu) {
                    if (menu === exceptMenu) return;
                    menu.classList.remove('is-open');
                    const container = menu.closest('.action-dropdown');
                    const btn = container ? container.querySelector('.action-dropdown-toggle') : null;
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });
            }

            function positionMenu(toggle, menu) {
                const rect = toggle.getBoundingClientRect();
                menu.style.visibility = 'hidden';
                menu.classList.add('is-open');

                const menuWidth = menu.offsetWidth;
                const menuHeight = menu.offsetHeight;
                const gap = 4;
                const pad = 8;

                let left = rect.right - menuWidth;
                if (left < pad) left = pad;
                if (left + menuWidth > window.innerWidth - pad) {
                    left = Math.max(pad, window.innerWidth - menuWidth - pad);
                }

                let top = rect.bottom + gap;
                if (top + menuHeight > window.innerHeight - pad && rect.top - menuHeight - gap >= pad) {
                    top = rect.top - menuHeight - gap;
                } else if (top + menuHeight > window.innerHeight - pad) {
                    top = Math.max(pad, window.innerHeight - menuHeight - pad);
                }

                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
                menu.style.visibility = '';
            }

            document.addEventListener('click', function(e) {
                const toggle = e.target.closest('.action-dropdown-toggle');
                if (toggle) {
                    e.stopPropagation();
                    const container = toggle.closest('.action-dropdown');
                    const menu = container ? container.querySelector('.action-dropdown-menu') : null;
                    if (!menu) return;

                    const isOpen = menu.classList.contains('is-open');
                    closeAllActionDropdowns(menu);
                    if (isOpen) {
                        menu.classList.remove('is-open');
                        toggle.setAttribute('aria-expanded', 'false');
                    } else {
                        positionMenu(toggle, menu);
                        toggle.setAttribute('aria-expanded', 'true');
                    }
                    return;
                }

                const item = e.target.closest('.action-dropdown-item');
                if (item) {
                    closeAllActionDropdowns();
                    return;
                }

                if (!e.target.closest('.action-dropdown-menu')) {
                    closeAllActionDropdowns();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeAllActionDropdowns();
                }
            });

            window.addEventListener('resize', function() {
                closeAllActionDropdowns();
            });

            document.addEventListener('scroll', function() {
                closeAllActionDropdowns();
            }, true);

            window.renderActionDropdown = function(items, label) {
                if (!Array.isArray(items) || items.length === 0) return '';
                const triggerLabel = escapeHtml(label || 'Aksi');
                const itemsHtml = items.map(function(item) {
                    const type = item.type || 'link';
                    const color = VALID_COLORS.indexOf(item.color) !== -1 ? item.color : 'gray';
                    const icon = (item.icon && ICONS[item.icon]) ? ICONS[item.icon] : '';
                    const extraClass = item.class ? ' ' + escapeHtml(item.class) : '';
                    const attrs = Object.entries(item.attrs || {})
                        .filter(function(pair) { return pair[1] !== null && pair[1] !== undefined && pair[1] !== false; })
                        .map(function(pair) { return pair[1] === true ? ' ' + escapeHtml(pair[0]) : ' ' + escapeHtml(pair[0]) + '="' + escapeHtml(pair[1]) + '"'; })
                        .join('');
                    const inner = icon + '<span>' + escapeHtml(item.label || '') + '</span>';

                    if (type === 'button') {
                        return '<button type="button" role="menuitem" class="action-dropdown-item action-item-' + color + extraClass + '"' + attrs + '>' + inner + '</button>';
                    }
                    const href = escapeHtml(item.href || '#');
                    const target = item.target ? ' target="' + escapeHtml(item.target) + '"' : '';
                    return '<a href="' + href + '"' + target + ' role="menuitem" class="action-dropdown-item action-item-' + color + extraClass + '"' + attrs + '>' + inner + '</a>';
                }).join('');

                return '<div class="flex justify-end">'
                    + '<div class="action-dropdown">'
                    + '<button type="button" class="action-dropdown-toggle" aria-haspopup="menu" aria-expanded="false">'
                    + '<span>' + triggerLabel + '</span>'
                    + '<svg class="action-dropdown-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
                    + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>'
                    + '</svg>'
                    + '</button>'
                    + '<div class="action-dropdown-menu" role="menu">'
                    + itemsHtml
                    + '</div>'
                    + '</div>'
                    + '</div>';
            };
        })();
    </script>

    @stack('scripts')

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: '{{ session('success') }}',
                showConfirmButton: false,
                timer: 2000
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: '{{ session('error') }}',
                showConfirmButton: true,
            });
        </script>
    @endif

</body>

</html>
