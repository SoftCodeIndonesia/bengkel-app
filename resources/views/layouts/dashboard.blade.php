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
