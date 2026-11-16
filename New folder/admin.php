<?php
// admin.php - Dashboard Admin & Barista Kopor (Kopi Kantor)
// Halaman ini diproteksi login session. Kredensial default: admin / kopor123
// (tersimpan hashed di app_settings, bisa diganti di menu Keamanan).
require_once __DIR__ . '/config/auth_guard.php';
$isLoggedIn = isAdminLoggedIn();
$loggedInUser = currentAdminUsername();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Kopor Barista Dashboard - Manajemen Kopi Kantor</title>

    <!-- PWA Meta Tags & Manifest -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#a6562f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Kopor Barista">
    <link rel="apple-touch-icon" href="icons/icon-192.png">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- QRCode.js Library CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fdf8f4',
                            100: '#faefe6',
                            200: '#f4decb',
                            300: '#ecc6a7',
                            400: '#e1a67a',
                            500: '#d78953',
                            600: '#c8703c',
                            700: '#a6562f',
                            800: '#86452b',
                            900: '#462316',
                            dark: '#26140d'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-tap-highlight-color: transparent; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Pop-up notifikasi pesanan: timbul / melayang dengan animasi */        @keyframes koporPopupIn {
            0%   { opacity: 0; transform: translateY(-28px) scale(0.9); }
            60%  { opacity: 1; transform: translateY(4px) scale(1.02); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes koporOverlayIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        @keyframes koporBellRing {
            0%, 100% { transform: rotate(0); }
            15% { transform: rotate(-16deg); }
            30% { transform: rotate(14deg); }
            45% { transform: rotate(-10deg); }
            60% { transform: rotate(8deg); }
            75% { transform: rotate(-4deg); }
        }
        #orderPopup.kopor-show { animation: koporOverlayIn 0.22s ease-out; }
        #orderPopup.kopor-show > div {
            animation: koporPopupIn 0.45s cubic-bezier(0.22, 1, 0.36, 1);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.55), 0 0 0 6px rgba(245,158,11,0.25);
        }
        #orderPopup.kopor-show .kopor-bell { animation: koporBellRing 1.1s ease-in-out infinite; transform-origin: top center; }
        @media (prefers-reduced-motion: reduce) {
            #orderPopup.kopor-show, #orderPopup.kopor-show > div, #orderPopup.kopor-show .kopor-bell { animation: none; }
        }

        /* Peringatan pesanan yang lama tidak dikonfirmasi (spam notif ke barista) */
        @keyframes koporStalePulse {
            0%, 100% { box-shadow: 0 12px 34px -10px rgba(225,29,72,0.55), 0 0 0 0 rgba(244,63,94,0.45); }
            50%      { box-shadow: 0 12px 34px -10px rgba(225,29,72,0.75), 0 0 0 10px rgba(244,63,94,0); }
        }
        #staleOrderAlert.kopor-flash { animation: koporStalePulse 0.9s ease-in-out 2; }
        .kopor-stale-bell { animation: koporBellRing 1.1s ease-in-out infinite; transform-origin: top center; }
        @media (prefers-reduced-motion: reduce) {
            #staleOrderAlert.kopor-flash, .kopor-stale-bell { animation: none; }
        }
    </style>
</head>
<body class="bg-[#f8f9fa] text-stone-800 antialiased min-h-screen flex flex-col">

    <?php if (!$isLoggedIn): ?>
    <!-- HALAMAN LOGIN ADMIN (tampil sebelum dashboard) -->
    <style>
        @keyframes login-shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .login-shake { animation: login-shake 0.4s ease; }
    </style>
    <div class="min-h-dvh w-full flex items-center justify-center bg-gradient-to-b from-stone-950 via-[#2b1a12] to-stone-950 px-4 py-8" style="padding-top: max(2rem, env(safe-area-inset-top)); padding-bottom: max(2rem, env(safe-area-inset-bottom));">

        <div class="w-full max-w-[400px]">
            <!-- Brand -->
            <div class="text-center mb-5">
                <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-brand-500 to-amber-600 text-white flex items-center justify-center shadow-xl shadow-black/40 mx-auto">
                    <i data-lucide="coffee" class="w-8 h-8"></i>
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-white mt-3">KOPOR</h1>
                <p class="text-[11px] font-bold text-amber-300 tracking-widest uppercase mt-1">Barista Station</p>
            </div>

            <!-- Kartu form -->
            <div class="bg-white rounded-3xl p-6 shadow-2xl">
                <h2 class="text-base font-extrabold text-stone-900">Masuk Dashboard</h2>
                <p class="text-xs text-stone-500 mt-1 mb-4">Kelola antrean, menu, dan operasional kopi kantor.</p>

                <div id="loginError" class="hidden text-xs font-bold text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2.5 mb-3"></div>

                <form onsubmit="loginAdmin(event)" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5" for="loginUsername">Username</label>
                        <input type="text" id="loginUsername" required autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" placeholder="Username admin"
                               class="w-full px-4 py-3.5 rounded-xl border border-stone-200 text-base focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 font-semibold placeholder:font-normal placeholder:text-stone-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5" for="loginPassword">Password</label>
                        <div class="relative">
                            <input type="password" id="loginPassword" required autocomplete="current-password" enterkeyhint="go" placeholder="Password admin"
                                   class="w-full pl-4 pr-12 py-3.5 rounded-xl border border-stone-200 text-base focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 font-semibold placeholder:font-normal placeholder:text-stone-400">
                            <button type="button" onclick="toggleLoginPw()" aria-label="Tampilkan password" class="absolute right-1.5 top-1/2 -translate-y-1/2 p-2.5 text-stone-400 hover:text-stone-700" title="Tampilkan password">
                                <i data-lucide="eye" class="w-5 h-5" id="loginPwIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="btnLogin" class="w-full py-3.5 min-h-[50px] bg-brand-700 hover:bg-brand-800 active:bg-brand-900 active:scale-[0.99] disabled:opacity-70 text-white font-bold rounded-xl text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Masuk Dashboard</span>
                    </button>
                </form>
            </div>

            <p class="text-[11px] text-stone-400 text-center mt-4 leading-relaxed">Halaman customer tetap terbuka tanpa login.</p>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();

        function toggleLoginPw() {
            const inp = document.getElementById('loginPassword');
            inp.type = inp.type === 'password' ? 'text' : 'password';
        }

        async function loginAdmin(e) {
            e.preventDefault();
            const errBox = document.getElementById('loginError');
            const btn = document.getElementById('btnLogin');
            errBox.classList.add('hidden');
            errBox.classList.remove('login-shake');
            btn.disabled = true;
            btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i><span>Masuk...</span>';
            lucide.createIcons();
            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'login',
                        username: document.getElementById('loginUsername').value.trim(),
                        password: document.getElementById('loginPassword').value
                    })
                });
                const data = await res.json();
                if (data.success) {
                    btn.innerHTML = '<i data-lucide="check" class="w-4 h-4"></i><span>Berhasil, membuka dashboard...</span>';
                    setTimeout(() => window.location.reload(), 400);
                } else {
                    errBox.innerText = data.message || 'Login gagal';
                    errBox.classList.remove('hidden');
                    void errBox.offsetWidth;
                    errBox.classList.add('login-shake');
                }
            } catch (err) {
                errBox.innerText = 'Terjadi gangguan koneksi';
                errBox.classList.remove('hidden');
                void errBox.offsetWidth;
                errBox.classList.add('login-shake');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="log-in" class="w-4 h-4"></i><span>Masuk Dashboard</span>';
                lucide.createIcons();
            }
        }
        // Autofocus hanya di perangkat ber-pointer presisi agar keyboard HP tidak langsung menutupi layar
        if (window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            document.getElementById('loginUsername').focus();
        }
    </script>

    <?php else: ?>

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-40 bg-stone-900 text-white shadow-md border-b border-stone-800">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Left: Logo & Brand -->
                <div class="flex items-center space-x-2.5">
                    <div id="headerLogoContainer" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-brand-500 to-amber-600 flex items-center justify-center text-white shadow-md overflow-hidden shrink-0">
                        <i data-lucide="coffee" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                    </div>

                    <div>
                        <div class="flex items-center space-x-1.5">
                            <span class="font-extrabold text-base sm:text-lg tracking-tight text-white" id="brandHeaderName">KOPOR</span>
                            <span class="text-[9px] sm:text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30 px-1.5 py-0.2 rounded-full uppercase" id="brandHeaderTagline">Barista Station</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-stone-400 truncate max-w-[130px] sm:max-w-xs">Dashboard Operasional Kopi</p>
                    </div>
                </div>

                <!-- Right: Status Barista + Push Notif Toggle + Audio Toggle + Install PWA -->
                <div class="flex items-center space-x-1.5 sm:space-x-2">
                    <button onclick="toggleBaristaStatusModal()" id="btnBaristaStatus" class="flex items-center space-x-1.5 px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-bold transition shadow-xs bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 hover:bg-emerald-500/30">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse" id="baristaStatusDot"></span>
                        <span id="baristaStatusLabel" class="hidden xs:inline">Barista Aktif</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-70"></i>
                    </button>

                    <!-- Tombol Push Notification PWA -->
                    <button onclick="requestNotificationPermission(true)" id="btnPushNotifHeader" title="Push Notifikasi PWA" class="p-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-stone-300 transition border border-stone-700 relative">
                        <i data-lucide="bell" class="w-4 h-4 text-amber-400" id="pushNotifIcon"></i>
                        <span id="pushNotifBadge" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    </button>

                    <!-- Tombol Audio -->
                    <button onclick="toggleAudio()" id="btnAudioToggle" title="Audio Notifikasi" class="p-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-stone-300 transition border border-stone-700">
                        <i data-lucide="volume-2" class="w-4 h-4 text-emerald-400" id="audioIcon"></i>
                    </button>

                    <!-- Tombol Install PWA (muncul jika didukung browser) -->
                    <button onclick="installPWA()" id="btnInstallPwa" title="Install Aplikasi PWA" class="hidden px-2.5 py-1.5 rounded-xl bg-brand-700 hover:bg-brand-600 text-white text-xs font-bold transition items-center space-x-1 shadow-sm">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Install App</span>
                    </button>

                    <!-- Tombol Logout Admin -->
                    <button onclick="logoutAdmin()" title="Logout (<?= htmlspecialchars($loggedInUser) ?>)" class="p-2 rounded-xl bg-stone-800 hover:bg-rose-900 text-stone-300 hover:text-rose-300 transition border border-stone-700">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </div>

            </div>

            <!-- Desktop Nav Tabs (Hidden on mobile; mobile memakai bottom navigation bar) -->
            <div class="hidden md:flex items-center space-x-1 overflow-x-auto no-scrollbar py-2 border-t border-stone-800 text-xs sm:text-sm">
                <button onclick="switchTab('orders')" id="nav-orders" class="nav-tab active shrink-0 flex items-center space-x-1.5 px-3.5 py-1.5 rounded-xl font-bold bg-brand-700 text-white transition">
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                    <span>Antrean Pesanan</span>
                    <span id="badgeOrderCount" class="bg-amber-400 text-stone-900 text-[10px] font-extrabold px-1.5 rounded-full">0</span>
                </button>
                <button onclick="switchTab('history')" id="nav-history" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="history" class="w-3.5 h-3.5"></i>
                    <span>Riwayat Pesanan</span>
                </button>
                <button onclick="switchTab('menu')" id="nav-menu" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                    <span>Katalog Menu</span>
                </button>
                <button onclick="switchTab('categories')" id="nav-categories" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="tags" class="w-3.5 h-3.5"></i>
                    <span>Kategori Kopi</span>
                </button>
                <button onclick="switchTab('beans')" id="nav-beans" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="bean" class="w-3.5 h-3.5"></i>
                    <span>Pilihan Beans</span>
                </button>
                <button onclick="switchTab('rooms')" id="nav-rooms" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                    <span>Ruangan & Meja</span>
                </button>
                <button onclick="switchTab('purchases')" id="nav-purchases" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                    <span>Belanja Bahan</span>
                </button>
                <button onclick="switchTab('reports')" id="nav-reports" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="heart-handshake" class="w-3.5 h-3.5"></i>
                    <span>Ulasan & Tip</span>
                </button>
                <button onclick="switchTab('branding')" id="nav-branding" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="palette" class="w-3.5 h-3.5"></i>
                    <span>Tampilan & Branding</span>
                </button>
                <button onclick="switchTab('tip')" id="nav-tip" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="heart" class="w-3.5 h-3.5"></i>
                    <span>Uang Tip & QRIS</span>
                </button>
                <button onclick="switchTab('security')" id="nav-security" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Keamanan</span>
                </button>
                <button onclick="switchTab('qr')" id="nav-qr" class="nav-tab shrink-0 flex items-center space-x-1.5 px-3 py-1.5 rounded-xl font-semibold text-stone-300 hover:text-white hover:bg-stone-800 transition">
                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                    <span>QR Meja</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 pt-4 pb-28 sm:py-6 sm:pb-28 md:pb-6 w-full flex-1">

        <!-- TAB 1: ANTREAN PESANAN (KANBAN DENGAN MOBILE TAB SWITCHER) -->
        <section id="section-orders" class="space-y-4">
            
            <!-- Quick Summary Bar -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-4">
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Pesanan Masuk</p>
                        <h3 class="text-lg sm:text-2xl font-extrabold text-amber-600 mt-0.5" id="statDiterima">0</h3>
                    </div>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="inbox" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Sedang Diracik</p>
                        <h3 class="text-lg sm:text-2xl font-extrabold text-brand-700 mt-0.5" id="statDiproses">0</h3>
                    </div>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center">
                        <i data-lucide="flame" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Sedang Diantar</p>
                        <h3 class="text-lg sm:text-2xl font-extrabold text-sky-600 mt-0.5" id="statDiantar">0</h3>
                    </div>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                        <i data-lucide="truck" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Selesai Hari Ini</p>
                        <h3 class="text-lg sm:text-2xl font-extrabold text-emerald-600 mt-0.5" id="statSelesai">0</h3>
                    </div>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Mobile Column Switcher (Khusus layar smartphone) -->
            <div class="md:hidden flex rounded-2xl bg-stone-200/80 p-1 space-x-1 text-xs font-bold text-stone-600">
                <button onclick="switchMobileKanban('diterima')" id="btnMobTab-diterima" class="flex-1 py-2 rounded-xl bg-white text-stone-900 shadow-xs flex items-center justify-center space-x-1">
                    <span>Masuk</span>
                    <span id="mobKanbanBadgeDiterima" class="bg-amber-100 text-amber-800 text-[10px] px-1.5 rounded-full">0</span>
                </button>
                <button onclick="switchMobileKanban('diproses')" id="btnMobTab-diproses" class="flex-1 py-2 rounded-xl text-stone-600 flex items-center justify-center space-x-1">
                    <span>Diracik</span>
                    <span id="mobKanbanBadgeDiproses" class="bg-brand-100 text-brand-800 text-[10px] px-1.5 rounded-full">0</span>
                </button>
                <button onclick="switchMobileKanban('diantar')" id="btnMobTab-diantar" class="flex-1 py-2 rounded-xl text-stone-600 flex items-center justify-center space-x-1">
                    <span>Diantar</span>
                    <span id="mobKanbanBadgeDiantar" class="bg-emerald-100 text-emerald-800 text-[10px] px-1.5 rounded-full">0</span>
                </button>
            </div>

            <!-- Kanban Columns (Desktop: 3 kolom berdampingan; Mobile: responsif sesuai switcher) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                
                <!-- KOLOM 1: Pesanan Masuk -->
                <div id="colWrapperDiterima" class="bg-stone-100/90 rounded-2xl p-3.5 border border-stone-200/80 flex flex-col min-h-[460px]">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-stone-200">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                            <h3 class="font-extrabold text-stone-900 text-sm">Pesanan Masuk</h3>
                            <span id="badgeColDiterima" class="bg-amber-200 text-amber-900 text-xs font-bold px-2 py-0.5 rounded-full">0</span>
                        </div>
                        <span class="text-[11px] text-stone-500">Perlu Konfirmasi</span>
                    </div>
                    <div id="colDiterima" class="space-y-3 overflow-y-auto flex-1"></div>
                </div>

                <!-- KOLOM 2: Diproses -->
                <div id="colWrapperDiproses" class="hidden md:flex bg-stone-100/90 rounded-2xl p-3.5 border border-stone-200/80 flex-col min-h-[460px]">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-stone-200">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-brand-600"></span>
                            <h3 class="font-extrabold text-stone-900 text-sm">Sedang Diproses</h3>
                            <span id="badgeColDiproses" class="bg-brand-200 text-brand-900 text-xs font-bold px-2 py-0.5 rounded-full">0</span>
                        </div>
                        <span class="text-[11px] text-stone-500">Diracik Barista</span>
                    </div>
                    <div id="colDiproses" class="space-y-3 overflow-y-auto flex-1"></div>
                </div>

                <!-- KOLOM 3: Diantar & Selesai -->
                <div id="colWrapperDiantar" class="hidden md:flex bg-stone-100/90 rounded-2xl p-3.5 border border-stone-200/80 flex-col min-h-[460px]">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-stone-200">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <h3 class="font-extrabold text-stone-900 text-sm">Diantar / Selesai</h3>
                            <span id="badgeColDiantar" class="bg-emerald-200 text-emerald-900 text-xs font-bold px-2 py-0.5 rounded-full">0</span>
                        </div>
                        <span class="text-[11px] text-stone-500">Dalam Perjalanan / Sampai</span>
                    </div>
                    <div id="colDiantar" class="space-y-3 overflow-y-auto flex-1"></div>
                </div>

            </div>
        </section>

        <!-- TAB 1B: RIWAYAT PESANAN SELESAI (FILTER TANGGAL / STATUS / PENCARIAN) -->
        <section id="section-history" class="hidden space-y-4">

            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900 flex items-center space-x-2">
                        <i data-lucide="history" class="w-5 h-5 text-brand-700"></i>
                        <span>Riwayat & Rekap Pesanan</span>
                    </h2>
                    <p class="text-xs text-stone-500">Filter harian atau rekap per bulan, lalu cetak / unduh Excel & PDF.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                    <button onclick="exportHistoryExcel()" class="flex-1 sm:flex-none px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-emerald-700/20 flex items-center justify-center space-x-2" title="Unduh rekap sesuai filter (.xls)">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        <span>Excel</span>
                    </button>
                    <button onclick="printHistory()" class="flex-1 sm:flex-none px-4 py-2.5 bg-stone-800 hover:bg-stone-700 text-white font-bold rounded-xl text-xs sm:text-sm transition flex items-center justify-center space-x-2" title="Cetak / simpan PDF sesuai filter">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span>PDF / Cetak</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-4">
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs">
                    <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Total Pesanan</p>
                    <h3 class="text-lg sm:text-2xl font-extrabold text-brand-700 mt-0.5" id="historyTotalOrders">0</h3>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs">
                    <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Total Cup</p>
                    <h3 class="text-lg sm:text-2xl font-extrabold text-emerald-600 mt-0.5" id="historyTotalCups">0</h3>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs">
                    <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Rata-Rata Rating</p>
                    <h3 class="text-lg sm:text-2xl font-extrabold text-amber-600 mt-0.5" id="historyAvgRating">0.0</h3>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs">
                    <p class="text-[10px] sm:text-[11px] text-stone-500 font-semibold uppercase">Total Tip</p>
                    <h3 class="text-lg sm:text-2xl font-extrabold text-rose-600 mt-0.5" id="historyTotalTips">Rp 0</h3>
                </div>
            </div>

            <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs space-y-3">
                <form onsubmit="filterHistory(event)" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-2.5 text-xs">
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Rekap Bulan</label>
                        <input type="month" id="historyFilterMonth" class="w-full p-2 rounded-xl border border-stone-200 text-xs" onchange="setHistoryMonth()">
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Dari Tanggal Selesai</label>
                        <input type="date" id="historyFilterFrom" class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Sampai Tanggal</label>
                        <input type="date" id="historyFilterTo" class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Status</label>
                        <select id="historyFilterStatus" class="w-full p-2 rounded-xl border border-stone-200 text-xs bg-stone-50">
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                            <option value="all">Semua Status</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Pencarian</label>
                        <input type="text" id="historyFilterSearch" placeholder="Kode / nama / meja / menu..." class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div class="flex items-end space-x-1.5">
                        <button type="submit" class="flex-1 py-2 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-xs transition flex items-center justify-center space-x-1">
                            <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                            <span>Filter</span>
                        </button>
                        <button type="button" onclick="resetHistoryFilter()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </form>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="text-stone-400 font-semibold mr-1">Cepat:</span>
                    <button type="button" onclick="setHistoryRange(0)" class="px-2.5 py-1 rounded-full bg-brand-50 text-brand-800 font-bold border border-brand-100 hover:bg-brand-100 transition">Hari Ini</button>
                    <button type="button" onclick="setHistoryRange(7)" class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 font-bold border border-stone-200 hover:bg-stone-200 transition">7 Hari</button>
                    <button type="button" onclick="setHistoryRange(30)" class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 font-bold border border-stone-200 hover:bg-stone-200 transition">30 Hari</button>
                    <button type="button" onclick="setHistoryRange(-1)" class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 font-bold border border-stone-200 hover:bg-stone-200 transition">Semua</button>
                </div>
            </div>

            <div id="historyEmpty" class="hidden bg-white rounded-2xl p-8 text-center border border-stone-200/80">
                <div class="w-12 h-12 bg-stone-100 text-stone-400 rounded-full flex items-center justify-center mx-auto mb-2">
                    <i data-lucide="inbox" class="w-6 h-6"></i>
                </div>
                <h4 class="font-bold text-stone-800 text-sm">Belum ada riwayat pesanan</h4>
                <p class="text-xs text-stone-500 mt-1">Coba ubah filter tanggal atau kata pencarian.</p>
            </div>

            <!-- Mobile cards -->
            <div id="historyMobileList" class="sm:hidden space-y-3"></div>

            <!-- Desktop table -->
            <div id="historyTableWrap" class="hidden sm:block bg-white rounded-2xl border border-stone-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[820px]">
                        <thead class="bg-stone-50 text-stone-600 font-bold border-b border-stone-200">
                            <tr>
                                <th class="p-3 text-center w-10">No</th>
                                <th class="p-3">Waktu Pesan</th>
                                <th class="p-3">Waktu Selesai</th>
                                <th class="p-3">Pesanan / Customer</th>
                                <th class="p-3">Lokasi</th>
                                <th class="p-3">Item (Qty)</th>
                                <th class="p-3 text-center">Rating</th>
                                <th class="p-3 text-right">Tip</th>
                                <th class="p-3">Alasan Batal</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody" class="divide-y divide-stone-100"></tbody>
                    </table>
                </div>
            </div>
            <p id="historyCountLabel" class="text-[11px] text-stone-400 text-center"></p>
        </section>

        <!-- TAB 2: KATALOG MENU KOPI (CMS) (UPLOAD FILE LANGSUNG) -->
        <section id="section-menu" class="hidden space-y-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900">Katalog Menu Kopi Kantor</h2>
                    <p class="text-xs text-stone-500">Upload foto langsung ke direktori server. Kelola opsi kustomisasi dan status stok.</p>
                </div>
                <button onclick="openMenuModal('create')" class="w-full sm:w-auto px-4 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Menu Kopi</span>
                </button>
            </div>

            <!-- Daftar Menu: kartu besar di mobile, tabel di desktop -->
            <div id="menuCardList" class="sm:hidden space-y-3"></div>

            <div class="hidden sm:block bg-white rounded-2xl border border-stone-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto -mx-px">
                    <table class="w-full min-w-[680px] text-left text-xs sm:text-sm">
                        <thead class="bg-stone-50 text-stone-600 font-bold border-b border-stone-200">
                            <tr>
                                <th class="p-3.5 sm:p-4">Menu Kopi</th>
                                <th class="p-3.5 sm:p-4">Kategori</th>
                                <th class="p-3.5 sm:p-4">Kustomisasi Diizinkan</th>
                                <th class="p-3.5 sm:p-4">Status Stok</th>
                                <th class="p-3.5 sm:p-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="menuTableBody" class="divide-y divide-stone-100"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 3: MANAJEMEN KATEGORI KOPI -->
        <section id="section-categories" class="hidden space-y-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900">Manajemen Kategori Kopi</h2>
                    <p class="text-xs text-stone-500">Kelola pengelompokan menu (misal: Signature, Espresso Based, Non-Coffee, Manual Brew)</p>
                </div>
                <button onclick="openCategoryModal('create')" class="w-full sm:w-auto px-4 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Kategori</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5" id="categoriesGrid"></div>
        </section>

        <!-- TAB 3B: MANAJEMEN PILIHAN BEANS / BIJI KOPI -->
        <section id="section-beans" class="hidden space-y-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900">Manajemen Pilihan Beans Kopi</h2>
                    <p class="text-xs text-stone-500">Kelola varian biji kopi (misal: Arabika Gayo, Robusta Lampung). Beans tampil di Opsi Kustomisasi Minuman customer & bisa diatur per menu.</p>
                </div>
                <button onclick="openBeanModal('create')" class="w-full sm:w-auto px-4 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Beans</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5" id="beansGrid"></div>
        </section>

        <!-- TAB 4: MANAJEMEN RUANGAN & NOMOR MEJA -->
        <section id="section-rooms" class="hidden space-y-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900">Manajemen Ruangan & Nomor Meja Kantor</h2>
                    <p class="text-xs text-stone-500">Atur lokasi meja kerja kantor agar barista mengantar kopi ke meja yang benar.</p>
                </div>
                <button onclick="openRoomModal('create')" class="w-full sm:w-auto px-4 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Ruangan Baru</span>
                </button>
            </div>

            <div class="space-y-3.5" id="roomsListContainer"></div>
        </section>

        <!-- TAB 5: BELANJA BAHAN KOPI & EKSPOR EXCEL (REVISI 3) -->
        <section id="section-purchases" class="hidden space-y-4">
            
            <!-- Header Action Card -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-stone-200 shadow-xs">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900 flex items-center space-x-2">
                        <i data-lucide="shopping-bag" class="w-5 h-5 text-brand-700"></i>
                        <span>Pencatatan Belanja Bahan Kopi</span>
                    </h2>
                    <p class="text-xs text-stone-500">Catat pembelian biji kopi, susu, sirup, cup, dll. Satu transaksi bisa berisi banyak barang, dilengkapi cetak dan ekspor Excel.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <button onclick="openPurchaseModal('create')" class="flex-1 sm:flex-none px-3.5 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Catat Belanja</span>
                    </button>
                    <button onclick="exportPurchasesExcel()" class="flex-1 sm:flex-none px-3.5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-emerald-700/20 flex items-center justify-center space-x-1.5" title="Download Spreadsheet Excel">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        <span>Ekspor Excel (.xls)</span>
                    </button>
                    <button onclick="printPurchases()" class="px-3 py-2.5 bg-stone-800 hover:bg-stone-700 text-white font-bold rounded-xl text-xs sm:text-sm transition flex items-center justify-center space-x-1" title="Cetak Laporan">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">Cetak</span>
                    </button>
                </div>
            </div>

            <!-- Summary Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-stone-500 font-semibold uppercase">Total Belanja Bulan Ini</p>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-brand-700 mt-0.5" id="purchasesThisMonthExpense">Rp 0</h3>
                        <p class="text-[10px] text-stone-400 mt-1">Pengeluaran bulan berjalan</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-brand-50 text-brand-700 flex items-center justify-center">
                        <i data-lucide="calendar" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-stone-500 font-semibold uppercase">Total Seluruh Belanja</p>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-stone-900 mt-0.5" id="purchasesTotalExpense">Rp 0</h3>
                        <p class="text-[10px] text-stone-400 mt-1">Akumulasi seluruh bahan</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="receipt" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-stone-500 font-semibold uppercase">Total Transaksi Belanja</p>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-0.5" id="purchasesTotalCount">0</h3>
                        <p class="text-[10px] text-stone-400 mt-1">Kali pengadaan bahan</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="package-check" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <!-- Filter & Pencarian Bar -->
            <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs">
                <form onsubmit="filterPurchases(event)" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5 text-xs">
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Dari Tanggal</label>
                        <input type="date" id="purchFilterFrom" class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Sampai Tanggal</label>
                        <input type="date" id="purchFilterTo" class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Kategori</label>
                        <select id="purchFilterCategory" class="w-full p-2 rounded-xl border border-stone-200 text-xs bg-stone-50">
                            <option value="all">Semua Kategori</option>
                            <option value="Biji Kopi">Biji Kopi</option>
                            <option value="Susu & Dairy">Susu & Dairy</option>
                            <option value="Sirup & Pemanis">Sirup & Pemanis</option>
                            <option value="Cup & Packaging">Cup & Packaging</option>
                            <option value="Perawatan Mesin">Perawatan Mesin</option>
                            <option value="Lainnya">Operasional / Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-stone-700 mb-1">Pencarian</label>
                        <input type="text" id="purchFilterSearch" placeholder="Cari nama item / pembeli..." class="w-full p-2 rounded-xl border border-stone-200 text-xs">
                    </div>
                    <div class="flex items-end space-x-1.5">
                        <button type="submit" class="flex-1 py-2 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-xs transition flex items-center justify-center space-x-1">
                            <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                            <span>Filter</span>
                        </button>
                        <button type="button" onclick="resetPurchasesFilter()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Daftar Belanja (Desktop & Tablet) -->
            <div class="bg-white rounded-2xl border border-stone-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-stone-600 font-bold border-b border-stone-200">
                            <tr>
                                <th class="p-3 sm:p-3.5 text-center w-12">No</th>
                                <th class="p-3 sm:p-3.5">Waktu Belanja</th>
                                <th class="p-3 sm:p-3.5">Kode Transaksi</th>
                                <th class="p-3 sm:p-3.5">Barang yang Dibeli (Qty)</th>
                                <th class="p-3 sm:p-3.5">Kategori</th>
                                <th class="p-3 sm:p-3.5 text-center">Jenis</th>
                                <th class="p-3 sm:p-3.5 text-right">Total Biaya</th>
                                <th class="p-3 sm:p-3.5">Dibeli Oleh</th>
                                <th class="p-3 sm:p-3.5">Catatan</th>
                                <th class="p-3 sm:p-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="purchasesTableBody" class="divide-y divide-stone-100">
                            <!-- Populated via JS -->
                        </tbody>
                        <tfoot id="purchasesTableFoot" class="bg-brand-50/50 font-bold text-stone-900 border-t border-stone-200 hidden">
                            <tr>
                                <td colspan="6" class="p-3 text-center uppercase tracking-wider text-xs">Total Pengeluaran Filtered</td>
                                <td class="p-3 text-right text-brand-800 text-sm font-extrabold" id="purchasesFootTotal">Rp 0</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </section>

        <!-- TAB 6: LAPORAN FEEDBACK & TIP -->
        <section id="section-reports" class="hidden space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                            <i data-lucide="star" class="w-5 h-5 fill-amber-500 text-amber-500"></i>
                        </div>
                        <div>
                            <p class="text-[11px] text-stone-500 font-semibold uppercase">Rata-Rata Kepuasan</p>
                            <h3 class="text-xl sm:text-2xl font-extrabold text-stone-900 mt-0.5" id="reportAvgRating">5.0</h3>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-2" id="reportTotalReviewCount">Dari 0 ulasan</p>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i data-lucide="wallet" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[11px] text-stone-500 font-semibold uppercase">Total Tip Barista</p>
                            <h3 class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-0.5" id="reportTotalTips">Rp 0</h3>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-2">Apresiasi dari rekan kantor</p>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-stone-200/80 shadow-xs">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center">
                            <i data-lucide="smile" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[11px] text-stone-500 font-semibold uppercase">Total Pesanan Sukses</p>
                            <h3 class="text-xl sm:text-2xl font-extrabold text-brand-700 mt-0.5" id="reportCompletedOrders">0</h3>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-2">Kopi berhasil diantar</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200/80 shadow-xs p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-extrabold text-stone-900 uppercase tracking-wider mb-3.5 flex items-center space-x-2">
                    <i data-lucide="message-square" class="w-4 h-4 text-brand-600"></i>
                    <span>Riwayat Ulasan & Kritik Saran Pelanggan</span>
                </h3>
                <div id="reviewsList" class="space-y-3"></div>
            </div>
        </section>

        <!-- TAB 6: KUSTOMISASI TAMPILAN & PENGATURAN TIP (UPLOAD FILE LANGSUNG) -->
        <!-- TAB: KUSTOMISASI TAMPILAN & BRANDING -->
        <section id="section-branding" class="hidden space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                
                <!-- 1. Kustomisasi Branding & Logo File Upload -->
                <div class="bg-white p-5 rounded-2xl border border-stone-200/80 shadow-xs space-y-3.5">
                    <div class="border-b border-stone-100 pb-3">
                        <h3 class="font-extrabold text-stone-900 text-base flex items-center space-x-2">
                            <i data-lucide="palette" class="w-4 h-4 text-brand-600"></i>
                            <span>Kustomisasi Tampilan & Branding</span>
                        </h3>
                        <p class="text-xs text-stone-500">Sesuaikan identitas aplikasi dengan nama kantor Anda</p>
                    </div>

                    <form onsubmit="saveBranding(event)" class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Nama Aplikasi *</label>
                            <input type="text" id="settingAppName" required class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Tagline / Slogan</label>
                            <input type="text" id="settingAppTagline" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Deskripsi Sambutan</label>
                            <textarea id="settingAppDesc" rows="2" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Upload File Logo Khusus (Disimpan ke Server)</label>
                            <div class="flex items-center space-x-3">
                                <div id="logoPreviewWrapper" class="w-12 h-12 rounded-xl bg-stone-100 border border-stone-200 overflow-hidden flex items-center justify-center shrink-0">
                                    <img id="logoPreviewImg" src="" alt="Logo" class="w-full h-full object-cover hidden">
                                    <i data-lucide="image" class="w-5 h-5 text-stone-400" id="logoPreviewIcon"></i>
                                </div>
                                <input type="file" id="settingLogoFile" accept="image/*" onchange="previewLogo(this)" class="block w-full text-xs text-stone-500 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-sm">
                            Simpan Perubahan Tampilan
                        </button>
                    </form>
                </div>

                <!-- 1B. Editor Semua Teks / Deskripsi Halaman Customer -->
                <div class="bg-white p-5 rounded-2xl border border-stone-200/80 shadow-xs space-y-3.5">
                    <div class="border-b border-stone-100 pb-3">
                        <h3 class="font-extrabold text-stone-900 text-base flex items-center space-x-2">
                            <i data-lucide="text-cursor-input" class="w-4 h-4 text-brand-600"></i>
                            <span>Teks & Deskripsi Halaman Customer</span>
                        </h3>
                        <p class="text-xs text-stone-500">Ubah semua tulisan yang dilihat customer (hero, katalog, lokasi, pelacakan, ulasan, tip). Kosongkan = kembali ke teks default.</p>
                    </div>
                    <form id="formCustomerTexts" onsubmit="saveCustomerTexts(event)" class="space-y-4">
                        <div id="customerTextsContainer" class="space-y-4 max-h-[60vh] overflow-y-auto pr-1"></div>
                        <button type="submit" id="btnSaveCustomerTexts" class="w-full py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-sm">Simpan Teks Customer</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- TAB: KUSTOMISASI UANG TIP & BARCODE QRIS -->
        <section id="section-tip" class="hidden space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- 2. Kustomisasi Uang Tip & Upload Barcode QRIS File -->
                <div class="bg-white p-5 rounded-2xl border border-stone-200/80 shadow-xs space-y-3.5">
                    <div class="border-b border-stone-100 pb-3">
                        <h3 class="font-extrabold text-stone-900 text-base flex items-center space-x-2">
                            <i data-lucide="heart" class="w-4 h-4 text-rose-500 fill-rose-500"></i>
                            <span>Kustomisasi Uang Tip & Barcode QRIS</span>
                        </h3>
                        <p class="text-xs text-stone-500">Upload gambar QRIS langsung ke server dan atur nominal tip</p>
                    </div>

                    <form onsubmit="saveTipSettings(event)" class="space-y-3">
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" id="settingTipEnabled" class="rounded text-brand-600">
                            <label for="settingTipEnabled" class="text-xs font-bold text-stone-700">Aktifkan Fitur Tipping di Halaman Customer</label>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Opsi Nominal Tip (Pisahkan dengan koma)</label>
                            <input type="text" id="settingTipOptions" placeholder="Contoh: 2000, 5000, 10000, 20000" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Upload File Barcode QRIS Barista (Gambar)</label>
                            <div class="flex items-center space-x-3">
                                <div id="qrisPreviewWrapper" class="w-14 h-14 rounded-xl bg-stone-100 border border-stone-200 overflow-hidden flex items-center justify-center shrink-0">
                                    <img id="qrisPreviewImg" src="" alt="QRIS" class="w-full h-full object-contain hidden">
                                    <i data-lucide="qr-code" class="w-6 h-6 text-stone-400" id="qrisPreviewIcon"></i>
                                </div>
                                <input type="file" id="settingQrisFile" accept="image/*" onchange="previewQris(this)" class="block w-full text-xs text-stone-500 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200 cursor-pointer">
                            </div>
                            <button type="button" onclick="downloadQrisAdmin()" class="mt-2 inline-flex items-center space-x-1.5 text-[11px] font-bold text-brand-700 bg-white border border-brand-200 hover:bg-brand-50 rounded-lg px-2.5 py-1.5 transition">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Unduh QRIS Saat Ini</span>
                            </button>
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-sm">
                            Simpan Pengaturan Tip & QRIS
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- TAB: KEAMANAN (PWA & Push Notifikasi + Keamanan Login Admin) -->
        <section id="section-security" class="hidden space-y-4">
            <div class="grid grid-cols-1 gap-4">

                <!-- 3. Pengaturan PWA & Push Notification Barista (REVISI 3) -->
                <div class="bg-white p-5 rounded-2xl border border-stone-200/80 shadow-xs space-y-3.5">
                    <div class="border-b border-stone-100 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="font-extrabold text-stone-900 text-base flex items-center space-x-2">
                                <i data-lucide="bell-ring" class="w-4 h-4 text-amber-500"></i>
                                <span>Progressive Web App (PWA) & Push Notifikasi</span>
                            </h3>
                            <p class="text-xs text-stone-500">Notifikasi otomatis saat ada pesanan kopi masuk ke meja barista kantor.</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200" id="pwaStatusBadge">
                            <span class="w-2 h-2 rounded-full bg-amber-500 mr-1.5 animate-pulse" id="pwaStatusDot"></span>
                            <span id="pwaStatusText">Memeriksa Izin...</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 bg-stone-50 rounded-xl border border-stone-200/70">
                            <div class="font-bold text-stone-700">Domain PWA Resmi</div>
                            <div class="text-brand-800 font-mono text-[11px] mt-0.5 truncate">https://coffee.bmicorp.co.id/admin.php</div>
                        </div>
                        <div class="p-3 bg-stone-50 rounded-xl border border-stone-200/70">
                            <div class="font-bold text-stone-700">Status Service Worker</div>
                            <div class="text-emerald-700 font-semibold text-[11px] mt-0.5" id="swStatusText">Menginisialisasi sw.js...</div>
                        </div>
                        <div class="p-3 bg-stone-50 rounded-xl border border-stone-200/70">
                            <div class="font-bold text-stone-700">Izin Push Notification</div>
                            <div class="font-semibold text-[11px] mt-0.5" id="notifPermText">Memeriksa...</div>
                        </div>
                        <div class="p-3 bg-stone-50 rounded-xl border border-stone-200/70">
                            <div class="font-bold text-stone-700">Web Push (HP Tertutup)</div>
                            <div class="font-semibold text-[11px] mt-0.5 text-stone-500" id="webPushStatusText">Memeriksa...</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-stone-500 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                        💡 Dengan <strong>Web Push</strong> aktif, notifikasi pesanan baru tetap muncul di HP walau PWA/web sedang
                        <strong>tidak dibuka</strong> (butuh HTTPS + izin notifikasi + HP terhubung internet).
                    </p>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" onclick="requestNotificationPermission(true)" class="px-4 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center space-x-1.5">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            <span id="btnRequestNotifText">Aktifkan Izin Notifikasi</span>
                        </button>

                        <button type="button" onclick="testPushNotification()" class="px-4 py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-800 font-bold rounded-xl text-xs transition flex items-center space-x-1.5">
                            <i data-lucide="send" class="w-4 h-4 text-brand-600"></i>
                            <span>Kirim Notifikasi Uji Coba PWA</span>
                        </button>

                        <button type="button" onclick="testServerPush()" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5">
                            <i data-lucide="server" class="w-4 h-4"></i>
                            <span>Uji Notifikasi Server (HP Tertutup)</span>
                        </button>

                        <button type="button" onclick="diagnosePush()" class="px-4 py-2.5 bg-white border border-stone-300 hover:bg-stone-50 text-stone-800 font-bold rounded-xl text-xs transition flex items-center space-x-1.5">
                            <i data-lucide="activity" class="w-4 h-4 text-brand-600"></i>
                            <span>Diagnostik Notifikasi</span>
                        </button>

                        <button type="button" onclick="installPWA()" id="btnInstallPwaSettings" class="hidden px-4 py-2.5 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>Install Aplikasi ke Layar Utama</span>
                        </button>
                    </div>
                </div>

                <!-- 4. Keamanan: Ganti Username & Password Admin -->
                <div class="bg-white p-5 rounded-2xl border border-stone-200/80 shadow-xs space-y-3.5">
                    <div class="border-b border-stone-100 pb-3">
                        <h3 class="font-extrabold text-stone-900 text-base flex items-center space-x-2">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                            <span>Keamanan Login Admin</span>
                        </h3>
                        <p class="text-xs text-stone-500">Saat ini login sebagai <strong><?= htmlspecialchars($loggedInUser) ?></strong>. Ganti kredensial secara berkala.</p>
                    </div>

                    <form onsubmit="saveCredentials(event)" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Username Baru</label>
                            <input type="text" id="credUsername" placeholder="Biarkan kosong = tidak berubah" autocomplete="username"
                                   class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Password Lama *</label>
                            <input type="password" id="credCurrent" required autocomplete="current-password" placeholder="Wajib diisi"
                                   class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Password Baru (min. 6)</label>
                            <input type="password" id="credNew" autocomplete="new-password" placeholder="Biarkan kosong = tidak berubah"
                                   class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm">
                        </div>
                        <div class="sm:col-span-3 flex flex-col sm:flex-row gap-2">
                            <button type="submit" class="flex-1 py-3 sm:py-2.5 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-sm sm:text-xs transition">
                                Simpan Kredensial Baru
                            </button>
                            <button type="button" onclick="logoutAdmin()" class="flex-1 py-3 sm:py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl text-sm sm:text-xs transition border border-rose-200">
                                Logout dari Dashboard
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </section>

        <!-- TAB 7: QR CODE GENERATOR MEJA -->
        <section id="section-qr" class="hidden space-y-4">
            <div class="bg-white p-4 sm:p-6 rounded-2xl border border-stone-200/80 shadow-xs max-w-2xl mx-auto space-y-3.5">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-stone-900">QR Code Generator Meja</h2>
                    <p class="text-xs text-stone-500">Pilih Ruangan dan Nomor Meja, lalu unduh QR Code polos (barcode saja) dalam format PNG atau JPG untuk ditempel.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Pilih Ruangan</label>
                        <select id="qrRoomSelect" onchange="onQrRoomChange()" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Pilih Meja</label>
                        <select id="qrTableSelect" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm"></select>
                    </div>
                </div>

                <button onclick="generateQrCode()" class="w-full py-3 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs sm:text-sm transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-2">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Generate QR Code Meja</span>
                </button>

                <div class="border-2 border-dashed border-stone-300 rounded-2xl p-4 sm:p-5 text-center bg-stone-50 flex flex-col items-center justify-center">
                    <!-- Area QR polos: hanya barcode, tanpa branding/tulisan -->
                    <div id="printArea" class="bg-white p-3 rounded-lg border border-stone-200 shadow-xs inline-block">
                        <div id="qrcodeCanvas" class="bg-white"></div>
                    </div>

                    <p class="text-[11px] text-stone-500 mt-3 font-mono break-all" id="qrTargetUrl">-</p>

                    <div class="mt-3.5 flex flex-wrap items-center justify-center gap-2">
                        <button onclick="downloadQr('png')" class="px-4 py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold text-xs rounded-xl shadow-xs flex items-center space-x-1.5">
                            <i data-lucide="image-down" class="w-4 h-4"></i>
                            <span>Download PNG</span>
                        </button>
                        <button onclick="downloadQr('jpeg')" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl shadow-xs flex items-center space-x-1.5">
                            <i data-lucide="image-down" class="w-4 h-4"></i>
                            <span>Download JPG</span>
                        </button>
                        <button onclick="printQr()" class="px-4 py-2 bg-stone-900 hover:bg-stone-800 text-white font-bold text-xs rounded-xl shadow-xs flex items-center space-x-1.5">
                            <i data-lucide="printer" class="w-4 h-4"></i>
                            <span>Cetak QR</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- MOBILE BOTTOM NAVIGATION BAR (5 menu utama) -->
    <nav id="bottomNav" class="md:hidden fixed inset-x-0 bottom-0 z-40 bg-stone-900/98 backdrop-blur border-t border-stone-800 shadow-2xl" style="padding-bottom: env(safe-area-inset-bottom);">
        <div class="grid grid-cols-5">
            <button onclick="switchTab('menu')" id="bnav-menu" class="bnav-item flex flex-col items-center justify-center py-2.5 text-stone-400 transition">
                <i data-lucide="book-open" class="w-5 h-5"></i>
                <span class="text-[10px] font-bold mt-1">Katalog</span>
            </button>
            <button onclick="switchTab('reports')" id="bnav-reports" class="bnav-item flex flex-col items-center justify-center py-2.5 text-stone-400 transition">
                <i data-lucide="heart-handshake" class="w-5 h-5"></i>
                <span class="text-[10px] font-bold mt-1">Ulasan</span>
            </button>
            <button onclick="switchTab('orders')" id="bnav-orders" class="bnav-item relative flex flex-col items-center justify-center py-2.5 text-stone-400 transition">
                <span id="bnavBadgeCount" class="absolute top-1 right-1/2 translate-x-4 bg-amber-400 text-stone-900 text-[9px] font-extrabold min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center">0</span>
                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                <span class="text-[10px] font-bold mt-1">Antrean</span>
            </button>
            <button onclick="switchTab('purchases')" id="bnav-purchases" class="bnav-item flex flex-col items-center justify-center py-2.5 text-stone-400 transition">
                <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                <span class="text-[10px] font-bold mt-1">Belanja</span>
            </button>
            <button onclick="openMoreSheet()" id="bnav-others" class="bnav-item relative flex flex-col items-center justify-center py-2.5 text-stone-400 transition">
                <span id="bnavOthersDot" class="hidden absolute top-1.5 right-1/2 translate-x-4 w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                <i data-lucide="layout-grid" class="w-5 h-5"></i>
                <span class="text-[10px] font-bold mt-1">Lainnya</span>
            </button>
        </div>
    </nav>

    <!-- MORE SHEET: sisa menu lainnya (muncul dari tombol "Lainnya") -->
    <div id="moreSheetBackdrop" onclick="closeMoreSheet()" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden md:hidden"></div>
    <div id="moreSheet" class="fixed inset-x-0 bottom-0 z-50 md:hidden bg-white rounded-t-3xl shadow-2xl translate-y-full transition-transform duration-300 ease-out flex flex-col max-h-[85vh]" style="padding-bottom: env(safe-area-inset-bottom);">
        <div class="pt-2.5 flex justify-center shrink-0">
            <span class="w-10 h-1.5 rounded-full bg-stone-300"></span>
        </div>
        <div class="px-5 pt-2.5 pb-3 border-b border-stone-100 flex items-center justify-between shrink-0">
            <div>
                <h3 class="font-extrabold text-stone-900 text-base">Menu Lainnya</h3>
                <p class="text-[11px] text-stone-500">Masuk sebagai <?= htmlspecialchars($loggedInUser) ?></p>
            </div>
            <button onclick="closeMoreSheet()" class="text-stone-400 hover:text-stone-700 p-2 -mr-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="p-4 grid grid-cols-2 gap-2.5 overflow-y-auto overscroll-contain">
            <button onclick="selectMoreTab('categories')" id="more-tab-categories" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="tags" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Kategori Kopi</span>
            </button>
            <button onclick="selectMoreTab('history')" id="more-tab-history" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="history" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Riwayat Pesanan</span>
            </button>
            <button onclick="selectMoreTab('beans')" id="more-tab-beans" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="bean" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Pilihan Beans</span>
            </button>
            <button onclick="selectMoreTab('rooms')" id="more-tab-rooms" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="map-pin" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Ruangan & Meja</span>
            </button>
            <button onclick="selectMoreTab('branding')" id="more-tab-branding" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="palette" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Tampilan & Branding</span>
            </button>
            <button onclick="selectMoreTab('tip')" id="more-tab-tip" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="heart" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Uang Tip & QRIS</span>
            </button>
            <button onclick="selectMoreTab('security')" id="more-tab-security" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="shield-check" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">Keamanan</span>
            </button>
            <button onclick="selectMoreTab('qr')" id="more-tab-qr" class="more-tab flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-700 transition">
                <i data-lucide="qr-code" class="w-5 h-5 text-brand-700"></i>
                <span class="text-[11px] font-bold text-center">QR Meja</span>
            </button>
            <button onclick="logoutAdmin()" class="flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-2xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span class="text-[11px] font-bold text-center">Logout</span>
            </button>
        </div>

        <div class="px-4 pb-3 text-[10px] text-stone-400 text-center shrink-0">Kopor Barista Station • Menu lainnya</div>
    </div>

    <!-- PERINGATAN PESANAN LAMA BELUM DIKONFIRMASI (spam notif ke barista) -->
    <div id="staleOrderAlert" class="fixed inset-x-3 bottom-24 md:bottom-6 md:left-auto md:right-6 md:w-96 z-[55] bg-gradient-to-br from-rose-600 to-red-700 text-white rounded-2xl shadow-2xl border border-rose-400/40 p-3.5 items-start space-x-2.5" style="display:none;">
        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
            <i data-lucide="alarm-clock" class="w-5 h-5 kopor-stale-bell"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-extrabold" id="staleOrderTitle">Pesanan Belum Dikonfirmasi</p>
            <p class="text-[11px] text-rose-50/90 mt-0.5 leading-snug" id="staleOrderDesc">-</p>
            <button onclick="focusStaleOrders()" class="mt-2 px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-700 font-extrabold rounded-lg text-[11px] transition">
                Lihat & Konfirmasi Sekarang
            </button>
        </div>
    </div>

    <!-- POP-UP PESANAN BARU (PWA ADMIN) -->
    <div id="orderPopup" class="fixed inset-0 z-[60] bg-black/60 backdrop-blur-xs items-center justify-center p-4" style="display:none;">
        <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-br from-brand-600 to-amber-600 px-5 py-4 flex items-center space-x-3 text-white">
                <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center shrink-0">
                    <i data-lucide="bell-ring" class="w-6 h-6 kopor-bell"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-base leading-tight" id="orderPopupTitle">Pesanan Kopi Baru!</h3>
                    <p class="text-[11px] text-amber-50/90" id="orderPopupTime">Baru saja masuk</p>
                </div>
            </div>
            <div class="p-5 space-y-3">
                <p class="text-sm font-semibold text-stone-800" id="orderPopupText">Ada pesanan baru menunggu diracik.</p>
                <div id="orderPopupList" class="space-y-1.5 max-h-44 overflow-y-auto"></div>
                <div class="flex gap-2 pt-1">
                    <button onclick="dismissOrderPopup()" class="flex-1 py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Nanti</button>
                    <button onclick="openOrdersFromPopup()" class="flex-1 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20 flex items-center justify-center space-x-1.5">
                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                        <span>Lihat Antrean</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BANNER AJAKAN AKTIFKAN NOTIFIKASI -->
    <div id="notifPromptBanner" class="fixed bottom-24 md:bottom-6 inset-x-3 md:left-auto md:right-6 md:w-80 z-40 bg-stone-900 text-white rounded-2xl shadow-2xl border border-stone-700 p-3.5 items-start space-x-2.5" style="display:none;">
        <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
            <i data-lucide="bell" class="w-5 h-5"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-bold">Aktifkan notifikasi pesanan</p>
            <p class="text-[11px] text-stone-300 mt-0.5">Agar pesanan baru langsung muncul pop-up di HP ini.</p>
            <div class="flex items-center gap-2 mt-2">
                <button onclick="acceptNotifPrompt()" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-400 text-stone-900 font-bold text-[11px] rounded-lg transition">Aktifkan</button>
                <button onclick="dismissNotifPrompt()" class="px-3 py-1.5 text-stone-300 hover:text-white font-semibold text-[11px]">Nanti</button>
            </div>
        </div>
    </div>

    <!-- MODAL 1: STATUS BARISTA MODAL -->
    <div id="modalBaristaStatus" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4 max-h-[94vh] sm:max-h-[92vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base">Atur Status Barista</h3>
                <button onclick="closeBaristaStatusModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="cursor-pointer border-2 border-emerald-500 bg-emerald-50/60 p-3 rounded-2xl flex flex-col items-center text-center space-y-1" id="optStatusAktifLabel">
                        <input type="radio" name="barista_status_radio" value="aktif" checked class="hidden" onchange="onBaristaRadioChange()">
                        <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs font-bold text-emerald-900">Aktif (Buka)</span>
                        <span class="text-[10px] text-stone-500">Menerima pesanan</span>
                    </label>

                    <label class="cursor-pointer border-2 border-stone-200 hover:border-rose-400 p-3 rounded-2xl flex flex-col items-center text-center space-y-1" id="optStatusNonaktifLabel">
                        <input type="radio" name="barista_status_radio" value="nonaktif" class="hidden" onchange="onBaristaRadioChange()">
                        <div class="w-8 h-8 rounded-full bg-rose-500 text-white flex items-center justify-center">
                            <i data-lucide="coffee" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs font-bold text-rose-900">Sedang di Luar</span>
                        <span class="text-[10px] text-stone-500">Tutup pesanan</span>
                    </label>
                </div>

                <div id="offlineMsgContainer" class="hidden">
                    <label class="block text-xs font-bold text-stone-700 mb-1">Pesan untuk Customer:</label>
                    <textarea id="inputOfflineMessage" rows="2" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs focus:ring-2 focus:ring-brand-500">Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.</textarea>
                </div>

                <div class="pt-2 flex space-x-2">
                    <button onclick="closeBaristaStatusModal()" class="flex-1 py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button onclick="saveBaristaStatus()" class="flex-1 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan Status</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 2: TAMBAH / EDIT MENU CMS (UPLOAD FILE LANGSUNG KE DIREKTORI) -->
    <div id="modalMenu" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-lg rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4 max-h-[94vh] sm:max-h-[92vh] overflow-y-auto overscroll-contain">
            
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base" id="modalMenuTitle">Tambah Menu Kopi</h3>
                <button onclick="closeMenuModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="formMenu" onsubmit="saveProduct(event)" class="space-y-3.5" enctype="multipart/form-data">
                <input type="hidden" id="menuInputId" value="">

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama Menu Kopi *</label>
                    <input type="text" id="menuInputName" required placeholder="Contoh: Kopi Susu Pandan Wangi" inputmode="text" autocomplete="off"
                           class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm focus:ring-2 focus:ring-brand-500 font-semibold">
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Kategori Kopi *</label>
                    <select id="menuInputCategory" required class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm focus:ring-2 focus:ring-brand-500 bg-stone-50">
                        <!-- Populated via JS -->
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Deskripsi Racikan / Catatan Rasa</label>
                    <textarea id="menuInputDesc" rows="2" placeholder="Deskripsi rasa kopi..."
                              class="w-full p-3 sm:p-2.5 rounded-xl border border-stone-200 text-base sm:text-sm focus:ring-2 focus:ring-brand-500"></textarea>
                </div>

                <!-- Input Upload File Gambar Langsung -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Unggah Foto Menu (File Gambar Langsung)</label>
                    <div class="flex items-center gap-3 p-3 bg-stone-50 rounded-2xl border border-stone-200">
                        <div id="menuImagePreviewWrapper" class="w-16 h-16 rounded-xl bg-white border border-stone-200 overflow-hidden flex items-center justify-center shrink-0">
                            <img id="menuImagePreview" src="" alt="Preview" class="w-full h-full object-cover hidden">
                            <i data-lucide="image" class="w-6 h-6 text-stone-400" id="menuImagePreviewIcon"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="file" id="menuInputImageFile" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="previewMenuImage(this)" class="block w-full text-xs text-stone-500 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                            <p class="text-[10px] text-stone-400 mt-1">Disimpan langsung ke folder uploads/. Format: JPG, PNG, WEBP.</p>
                        </div>
                    </div>
                </div>

                <!-- Opsi Kustomisasi yang Diizinkan -->
                <div class="bg-stone-50 p-3.5 rounded-2xl border border-stone-200/80 space-y-2">
                    <label class="block text-xs font-extrabold text-stone-800">Opsi Kustomisasi Minuman</label>

                    <div class="grid grid-cols-1 min-[420px]:grid-cols-2 gap-2 text-xs">
                        <label class="flex items-center space-x-2 p-2.5 min-h-[44px] bg-white rounded-xl border border-stone-200 active:border-brand-400">
                            <input type="checkbox" id="menuInputCanIce" checked class="rounded text-brand-600 w-4 h-4 shrink-0">
                            <span class="font-medium text-stone-800">Bisa Dingin (Ice)</span>
                        </label>
                        <label class="flex items-center space-x-2 p-2.5 min-h-[44px] bg-white rounded-xl border border-stone-200 active:border-brand-400">
                            <input type="checkbox" id="menuInputCanHot" checked class="rounded text-brand-600 w-4 h-4 shrink-0">
                            <span class="font-medium text-stone-800">Bisa Panas (Hot)</span>
                        </label>
                        <label class="flex items-center space-x-2 p-2.5 min-h-[44px] bg-white rounded-xl border border-stone-200 active:border-brand-400">
                            <input type="checkbox" id="menuInputAllowSweetness" checked class="rounded text-brand-600 w-4 h-4 shrink-0">
                            <span class="font-medium text-stone-800">Atur Kemanisan</span>
                        </label>
                        <label class="flex items-center space-x-2 p-2.5 min-h-[44px] bg-white rounded-xl border border-stone-200 active:border-brand-400">
                            <input type="checkbox" id="menuInputAllowShot" checked class="rounded text-brand-600 w-4 h-4 shrink-0">
                            <span class="font-medium text-stone-800">Atur Espresso Shot</span>
                        </label>
                        <label class="flex items-center space-x-2 p-2.5 min-h-[44px] bg-white rounded-xl border border-stone-200 active:border-brand-400">
                            <input type="checkbox" id="menuInputAllowBeans" checked class="rounded text-brand-600 w-4 h-4 shrink-0" onchange="toggleBeanChecklist()">
                            <span class="font-medium text-stone-800">Pilih Beans Kopi</span>
                        </label>
                    </div>

                    <!-- Daftar beans yang diizinkan untuk menu ini -->
                    <div id="menuBeansChecklistWrapper" class="bg-white p-2.5 rounded-xl border border-stone-200 space-y-1.5">
                        <div class="text-[11px] font-bold text-stone-600">Beans yang bisa dipilih customer untuk menu ini <span class="font-normal text-stone-400">(kosongkan = semua beans tersedia)</span></div>
                        <div id="menuBeansChecklist" class="grid grid-cols-1 gap-1.5 max-h-40 overflow-y-auto"></div>
                    </div>
                </div>

                <!-- Status Ketersediaan Stok -->
                <div class="flex items-start gap-2 p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-xs font-bold text-emerald-900">
                    <input type="checkbox" id="menuInputAvailable" checked class="rounded text-brand-600 mt-0.5 w-4 h-4 shrink-0">
                    <span>Menu Tersedia (Jika tidak dicentang, akan tampil tanda HABIS dan gambar abu-abu)</span>
                </div>

                <div class="sticky bottom-0 -mx-1 px-1 pt-2 pb-[env(safe-area-inset-bottom)] bg-white/95 backdrop-blur flex gap-2">
                    <button type="button" onclick="closeMenuModal()" class="flex-1 py-3 sm:py-2.5 bg-stone-100 hover:bg-stone-200 active:bg-stone-300 text-stone-700 font-bold rounded-xl text-sm sm:text-xs transition">Batal</button>
                    <button type="submit" id="btnSaveMenu" class="flex-1 py-3 sm:py-2.5 bg-brand-700 hover:bg-brand-800 active:bg-brand-900 text-white font-bold rounded-xl text-sm sm:text-xs transition shadow-md shadow-brand-700/20">Simpan Menu</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: TAMBAH / EDIT KATEGORI -->
    <div id="modalCategory" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-sm rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl space-y-4 max-h-[94vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base" id="modalCategoryTitle">Tambah Kategori</h3>
                <button onclick="closeCategoryModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="saveCategory(event)" class="space-y-3">
                <input type="hidden" id="categoryInputId" value="">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama Kategori Kopi *</label>
                    <input type="text" id="categoryInputName" required placeholder="Contoh: Signature / Seasonal" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold">
                </div>
                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closeCategoryModal()" class="flex-1 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3B: TAMBAH / EDIT BEANS -->
    <div id="modalBean" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-sm rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl space-y-4 max-h-[94vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base" id="modalBeanTitle">Tambah Beans</h3>
                <button onclick="closeBeanModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="saveBean(event)" class="space-y-3">
                <input type="hidden" id="beanInputId" value="">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama Beans / Biji Kopi *</label>
                    <input type="text" id="beanInputName" required placeholder="Contoh: Arabika Gayo Wine Process" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Deskripsi / Catatan Rasa</label>
                    <textarea id="beanInputDesc" rows="2" placeholder="Contoh: Fruity, winey, aroma kuat" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm"></textarea>
                </div>
                <div class="flex items-center space-x-2 p-2.5 bg-emerald-50 rounded-xl border border-emerald-200 text-xs font-bold text-emerald-900">
                    <input type="checkbox" id="beanInputAvailable" checked class="rounded text-brand-600">
                    <span>Tersedia untuk dipilih customer</span>
                </div>
                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closeBeanModal()" class="flex-1 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: TAMBAH / EDIT RUANGAN -->
    <div id="modalRoom" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-sm rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl space-y-4 max-h-[94vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base" id="modalRoomTitle">Tambah Ruangan</h3>
                <button onclick="closeRoomModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="saveRoom(event)" class="space-y-3">
                <input type="hidden" id="roomInputId" value="">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama Ruangan Kantor *</label>
                    <input type="text" id="roomInputName" required placeholder="Contoh: Lt. 2 - Open Workspace C" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold">
                </div>
                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closeRoomModal()" class="flex-1 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: TAMBAH MEJA KE RUANGAN -->
    <div id="modalTable" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-sm rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl space-y-4 max-h-[94vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base">Tambah Nomor Meja</h3>
                <button onclick="closeTableModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="saveTable(event)" class="space-y-3">
                <input type="hidden" id="tableInputRoomId" value="">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama / Nomor Meja *</label>
                    <input type="text" id="tableInputName" required placeholder="Contoh: Meja A-09" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold">
                </div>
                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closeTableModal()" class="flex-1 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan Meja</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 6: CATAT / EDIT BELANJA BAHAN KOPI -->
    <div id="modalPurchase" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden">
        <div class="bg-white w-full max-w-lg rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4 max-h-[94vh] sm:max-h-[92vh] overflow-y-auto overscroll-contain">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h3 class="font-extrabold text-stone-900 text-base" id="modalPurchaseTitle">Catat Belanja Bahan</h3>
                <button onclick="closePurchaseModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="savePurchase(event)" class="space-y-3">
                <input type="hidden" id="purchaseInputId" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Waktu Belanja *</label>
                        <input type="datetime-local" id="purchaseInputTime" required class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Dibeli Oleh</label>
                        <input type="text" id="purchaseInputBy" placeholder="Nama barista / admin" value="Barista" class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-stone-700">Barang yang Dibeli <span class="text-red-500">*</span></label>
                        <button type="button" onclick="addPurchaseItemRow()" class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold rounded-lg text-[11px] border border-emerald-200 transition flex items-center space-x-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Barang</span>
                        </button>
                    </div>
                    <div id="purchaseItemsContainer" class="space-y-2.5"></div>
                    <p class="text-[10px] text-stone-400 mt-1">Satu transaksi bisa berisi lebih dari satu barang. Subtotal dihitung otomatis.</p>
                </div>

                <div class="bg-brand-50/60 border border-brand-100 rounded-2xl p-3 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] uppercase font-extrabold text-brand-700 tracking-wide">Total Transaksi</p>
                        <p class="text-[10px] text-stone-500">Akumulasi seluruh barang</p>
                    </div>
                    <p class="text-lg font-extrabold text-brand-800" id="purchaseGrandTotal">Rp 0</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Catatan Transaksi</label>
                    <textarea id="purchaseInputNotes" rows="2" placeholder="Supplier, no. nota, keterangan transaksi..." class="w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm"></textarea>
                </div>

                <div class="pt-2 flex space-x-2">
                    <button type="button" onclick="closePurchaseModal()" class="flex-1 py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" id="btnSavePurchase" class="flex-1 py-2.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-brand-700/20">Simpan Belanja</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-5 right-5 z-50 bg-stone-900 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-2xl opacity-0 pointer-events-none transition-all duration-300 flex items-center space-x-2">
        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
        <span id="toastMsg">Notifikasi</span>
    </div>

    <!-- Scripts -->
    <script>
        const TAB_KEYS = ['orders', 'history', 'menu', 'categories', 'beans', 'rooms', 'purchases', 'reports', 'branding', 'tip', 'security', 'qr'];
        const OTHER_TABS = ['history', 'categories', 'beans', 'rooms', 'branding', 'tip', 'security', 'qr'];
        const storedTab = localStorage.getItem('kopor_admin_active_tab');
        let activeTab = TAB_KEYS.includes(storedTab) ? storedTab : 'orders';
        let currentMobileKanban = 'diterima';
        let ordersData = [];
        let productsData = [];
        let categoriesData = [];
        let beansData = [];
        let roomsData = [];
        let appSettings = {};
        let audioEnabled = true;
        let previousDiterimaCount = 0;
        let latestCounts = {};
        let firstPollDone = false;
        let lastStaleToastAt = 0;
        let lastStalePopupAt = 0;
        let staleOrderIdsSeen = '';
        let pollingTimer = null;
        let currentQrUrl = '';
        let currentQrRoom = '';
        let currentQrTable = '';

        document.addEventListener('DOMContentLoaded', async () => {
            lucide.createIcons();
            await loadSettings();
            await loadCategories();
            await loadBeans();
            await loadRooms();
            await loadProducts();
            await pollOrders();
            await loadReports();
            await loadPurchases();
            initQrGeneratorDefault();
            initPWA();

            // Tetap di halaman/tab yang sama setelah refresh
            switchTab(activeTab);

            pollingTimer = setInterval(async () => {
                await pollOrders();
            }, 3000);
        });

        // MOBILE BOTTOM NAV: SHEET "LAINNYA"
        function openMoreSheet() {
            document.getElementById('moreSheetBackdrop').classList.remove('hidden');
            requestAnimationFrame(() => {
                document.getElementById('moreSheet').classList.remove('translate-y-full');
            });
            highlightMoreSheet();
            lucide.createIcons();
        }

        function closeMoreSheet() {
            document.getElementById('moreSheet').classList.add('translate-y-full');
            document.getElementById('moreSheetBackdrop').classList.add('hidden');
        }

        function selectMoreTab(tabId) {
            closeMoreSheet();
            switchTab(tabId);
        }

        function highlightMoreSheet() {
            OTHER_TABS.forEach(t => {
                const btn = document.getElementById(`more-tab-${t}`);
                if (!btn) return;
                if (t === activeTab) {
                    btn.classList.add('border-brand-400', 'bg-brand-50', 'text-brand-800');
                } else {
                    btn.classList.remove('border-brand-400', 'bg-brand-50', 'text-brand-800');
                }
            });
        }

        // MOBILE KANBAN SWITCHER
        function switchMobileKanban(colKey) {
            currentMobileKanban = colKey;
            
            ['diterima', 'diproses', 'diantar'].forEach(k => {
                const btn = document.getElementById(`btnMobTab-${k}`);
                if (k === colKey) {
                    btn.className = "flex-1 py-2 rounded-xl bg-white text-stone-900 shadow-xs flex items-center justify-center space-x-1 font-bold";
                } else {
                    btn.className = "flex-1 py-2 rounded-xl text-stone-600 flex items-center justify-center space-x-1 font-medium";
                }
            });

            const colDiterima = document.getElementById('colWrapperDiterima');
            const colDiproses = document.getElementById('colWrapperDiproses');
            const colDiantar = document.getElementById('colWrapperDiantar');

            colDiterima.classList.add('hidden');
            colDiproses.classList.add('hidden');
            colDiantar.classList.add('hidden');

            if (colKey === 'diterima') colDiterima.classList.remove('hidden');
            if (colKey === 'diproses') colDiproses.classList.remove('hidden');
            if (colKey === 'diantar') colDiantar.classList.remove('hidden');
        }

        // 1. SETTINGS & BRANDING & BARISTA STATUS
        async function loadSettings() {
            try {
                const res = await fetch('api/settings.php');
                const data = await res.json();
                if (data.success && data.settings) {
                    appSettings = data.settings;
                    renderSettingsUI();
                }
            } catch (e) {
                console.error("Gagal load settings:", e);
            }
        }

        function renderSettingsUI() {
            document.getElementById('brandHeaderName').innerText = appSettings.app_name || 'KOPOR';
            document.getElementById('brandHeaderTagline').innerText = appSettings.app_tagline || 'Barista Station';

            if (appSettings.app_logo_url) {
                document.getElementById('headerLogoContainer').innerHTML = `<img src="${appSettings.app_logo_url}" class="w-full h-full object-cover">`;
                const lp = document.getElementById('logoPreviewImg');
                lp.src = appSettings.app_logo_url;
                lp.classList.remove('hidden');
                document.getElementById('logoPreviewIcon').classList.add('hidden');
            }

            if (appSettings.qris_image_url) {
                const qp = document.getElementById('qrisPreviewImg');
                qp.src = appSettings.qris_image_url;
                qp.classList.remove('hidden');
                document.getElementById('qrisPreviewIcon').classList.add('hidden');
            }

            const btn = document.getElementById('btnBaristaStatus');
            const dot = document.getElementById('baristaStatusDot');
            const lbl = document.getElementById('baristaStatusLabel');

            if (appSettings.barista_status === 'aktif') {
                btn.className = "flex items-center space-x-1.5 px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-bold transition shadow-xs bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 hover:bg-emerald-500/30";
                dot.className = "w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse";
                lbl.innerText = "Barista Aktif";
            } else {
                btn.className = "flex items-center space-x-1.5 px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-bold transition shadow-xs bg-rose-500/20 text-rose-400 border border-rose-500/40 hover:bg-rose-500/30";
                dot.className = "w-2.5 h-2.5 rounded-full bg-rose-400";
                lbl.innerText = "Sedang di Luar";
            }

            document.getElementById('settingAppName').value = appSettings.app_name || '';
            document.getElementById('settingAppTagline').value = appSettings.app_tagline || '';
            document.getElementById('settingAppDesc').value = appSettings.app_description || '';

            document.getElementById('settingTipEnabled').checked = appSettings.tip_enabled == 1;
            document.getElementById('settingTipOptions').value = (appSettings.tip_options || []).join(', ');

            renderCustomerTextForm();
            lucide.createIcons();
        }

        function previewLogo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    const img = document.getElementById('logoPreviewImg');
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    document.getElementById('logoPreviewIcon').classList.add('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewQris(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    const img = document.getElementById('qrisPreviewImg');
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    document.getElementById('qrisPreviewIcon').classList.add('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function toggleBaristaStatusModal() {
            document.getElementById('modalBaristaStatus').classList.remove('hidden');
            document.querySelector(`input[name="barista_status_radio"][value="${appSettings.barista_status}"]`).checked = true;
            document.getElementById('inputOfflineMessage').value = appSettings.barista_offline_message || 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.';
            onBaristaRadioChange();
        }

        function closeBaristaStatusModal() {
            document.getElementById('modalBaristaStatus').classList.add('hidden');
        }

        function onBaristaRadioChange() {
            const val = document.querySelector('input[name="barista_status_radio"]:checked').value;
            const msgBox = document.getElementById('offlineMsgContainer');
            const lAktif = document.getElementById('optStatusAktifLabel');
            const lNonaktif = document.getElementById('optStatusNonaktifLabel');

            if (val === 'aktif') {
                msgBox.classList.add('hidden');
                lAktif.className = "cursor-pointer border-2 border-emerald-500 bg-emerald-50/60 p-3 rounded-2xl flex flex-col items-center text-center space-y-1";
                lNonaktif.className = "cursor-pointer border-2 border-stone-200 hover:border-rose-400 p-3 rounded-2xl flex flex-col items-center text-center space-y-1";
            } else {
                msgBox.classList.remove('hidden');
                lNonaktif.className = "cursor-pointer border-2 border-rose-500 bg-rose-50/60 p-3 rounded-2xl flex flex-col items-center text-center space-y-1";
                lAktif.className = "cursor-pointer border-2 border-stone-200 hover:border-emerald-400 p-3 rounded-2xl flex flex-col items-center text-center space-y-1";
            }
        }

        async function saveBaristaStatus() {
            const val = document.querySelector('input[name="barista_status_radio"]:checked').value;
            const msg = document.getElementById('inputOfflineMessage').value.trim();

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'update_barista_status',
                        status: val,
                        message: msg
                    })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    closeBaristaStatusModal();
                    await loadSettings();
                }
            } catch (err) {
                showToast("Gagal menyimpan status barista");
            }
        }

        async function saveBranding(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('action', 'update_branding');
            formData.append('app_name', document.getElementById('settingAppName').value.trim());
            formData.append('app_tagline', document.getElementById('settingAppTagline').value.trim());
            formData.append('app_description', document.getElementById('settingAppDesc').value.trim());

            const fileInput = document.getElementById('settingLogoFile');
            if (fileInput.files.length > 0) {
                formData.append('logo', fileInput.files[0]);
            }

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadSettings();
                }
            } catch (e) {
                showToast("Gagal menyimpan branding");
            }
        }

        async function saveTipSettings(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('action', 'update_tips');
            formData.append('tip_enabled', document.getElementById('settingTipEnabled').checked ? '1' : '0');
            formData.append('tip_options', document.getElementById('settingTipOptions').value);

            const fileInput = document.getElementById('settingQrisFile');
            if (fileInput.files.length > 0) {
                formData.append('qris_file', fileInput.files[0]);
            }

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadSettings();
                }
            } catch (e) {
                showToast("Gagal menyimpan pengaturan tip");
            }
        }

        // Unduh barcode QRIS tip yang tersimpan saat ini
        async function downloadQrisAdmin() {
            const url = (appSettings && appSettings.qris_image_url) || '';
            if (!url) { showToast('QRIS belum tersedia'); return; }
            try {
                const res = await fetch(url, { mode: 'cors', cache: 'no-cache' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const blob = await res.blob();
                const objectUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = objectUrl;
                a.download = 'qris-tip-kopor.png';
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(objectUrl), 4000);
                showToast('QRIS berhasil diunduh');
            } catch (e) {
                const w = window.open(url, '_blank');
                showToast(w ? 'Buka gambar QRIS lalu simpan (tekan lama)' : 'Aktifkan pop-up untuk mengunduh QRIS');
            }
        }

        // 1B. EDITOR SEMUA TEKS / DESKRIPSI HALAMAN CUSTOMER
        // Format: key => [label, default, tipe('text'|'textarea')]
        const CUSTOMER_TEXT_GROUPS = {
            'Header & Hero': {
                brand_subtitle: ['Subjudul di bawah nama aplikasi', 'Layanan Kopi Meja Kerja', 'text'],
                hero_badge: ['Badge kecil di hero', 'Freshly Brewed for Your Focus', 'text'],
                hero_title: ['Judul besar hero (boleh pakai {app_name})', 'Pesan Kopi Tanpa Antre, Diantar ke Meja!', 'text']
            },
            'Katalog Menu': {
                menu_section_title: ['Judul daftar menu', 'Daftar Menu Kopi', 'text'],
                menu_search_placeholder: ['Placeholder kolom pencarian', 'Cari nama kopi, rasa, atau bahan...', 'text'],
                product_default_desc: ['Deskripsi default menu tanpa deskripsi', 'Pilihan racikan kopi segar dari barista kantor.', 'text'],
                menu_empty_title: ['Judul saat menu tidak ditemukan', 'Menu Tidak Ditemukan', 'text'],
                menu_empty_desc: ['Deskripsi saat menu tidak ditemukan', 'Coba gunakan kata kunci lain.', 'text']
            },
            'Lokasi & Meja': {
                location_modal_title: ['Judul modal lokasi', 'Lokasi Meja Pemesan', 'text'],
                location_modal_desc: ['Deskripsi modal lokasi', 'Agar barista mengantar kopi tepat ke meja Anda', 'text'],
                location_hint: ['Catatan kecil di modal lokasi', 'Jika Anda memindai QR code di meja, data ini otomatis terisi.', 'text']
            },
            'Kustomisasi & Konfirmasi': {
                customize_modal_desc: ['Deskripsi modal kustomisasi', 'Pilihan kustomisasi racikan barista', 'text'],
                confirm_modal_desc: ['Deskripsi modal konfirmasi', 'Periksa detail pesanan Anda', 'text'],
                confirm_name_hint: ['Catatan di bawah input nama pemesan', 'Nama ini akan dipanggil barista saat kopi diantar ke meja.', 'text']
            },
            'Pelacakan Pesanan': {
                tracking_modal_title: ['Judul modal pelacakan', 'Status Pesanan Kopi', 'text'],
                status_menunggu_title: ['Status: Menunggu Konfirmasi — judul', 'Menunggu Konfirmasi Barista', 'text'],
                status_menunggu_desc: ['Status: Menunggu Konfirmasi — deskripsi', 'Pesanan Anda sedang menunggu dikonfirmasi oleh barista. Mohon tunggu sebentar ya.', 'text'],
                status_diterima_title: ['Status: Diterima — judul', 'Pesanan Diterima Barista', 'text'],
                status_diterima_desc: ['Status: Diterima — deskripsi', 'Pesanan masuk antrean barista kantor.', 'text'],
                status_diproses_title: ['Status: Diproses — judul', 'Kopi Sedang Diracik', 'text'],
                status_diproses_desc: ['Status: Diproses — deskripsi', 'Barista sedang meracik kopi pesanan Anda.', 'text'],
                status_diantar_title: ['Status: Diantar — judul', 'Kopi Sedang Diantar!', 'text'],
                status_diantar_desc: ['Status: Diantar — deskripsi (boleh pakai {table})', 'Kopi sudah siap dan dibawa menuju meja Anda.', 'text'],
                status_selesai_title: ['Status: Selesai — judul', 'Kopi Telah Sampai!', 'text'],
                status_selesai_desc: ['Status: Selesai — deskripsi', 'Selamat menikmati kopi kantor! Semoga harimu menyenangkan.', 'text'],
                track_tip_title: ['Tip di halaman pantau — judul', 'Dukung Barista Kita ☕', 'text'],
                track_tip_caption: ['Tip di halaman pantau — ajakan/caption', 'Sambil menunggu kopi, Anda bisa memberi tip untuk barista dengan scan QRIS di bawah. Apresiasi Anda sangat berarti!', 'textarea'],
                track_tip_pay_button: ['Tip di halaman pantau — label tombol konfirmasi bayar', 'Saya Sudah Bayar Tip', 'text'],
                track_tip_thanks: ['Tip di halaman pantau — ucapan terima kasih', 'Terima kasih! Tip Anda sudah tercatat untuk barista kami.', 'text'],
                wait_reminder_title: ['Pengingat barista belum konfirmasi — judul', 'Barista Belum Mengonfirmasi Pesanan', 'text'],
                wait_reminder_desc: ['Pengingat barista belum konfirmasi — deskripsi', 'Pesanan Anda sudah lebih dari 2 menit menunggu konfirmasi. Mohon tunggu, barista akan segera merespons.', 'textarea'],
                wait_reminder_late: ['Pengingat tambahan setelah 5 menit', 'Sudah lebih dari 5 menit. Jika mendesak, silakan hubungi barista langsung.', 'text'],
                wait_reminder_toast: ['Pesan toast pengingat', 'Pesanan Anda belum dikonfirmasi barista. Mohon tunggu sebentar ya.', 'text'],
                wait_reminder_notif_title: ['Judul notifikasi browser pengingat', 'Pesanan Menunggu Konfirmasi', 'text'],
                wait_reminder_notif_body: ['Isi notifikasi browser pengingat', 'Barista belum mengonfirmasi pesanan Anda. Ketuk untuk memantau pesanan.', 'text']
            },
            'Ulasan & Tip': {
                feedback_title: ['Judul modal ulasan', 'Bagaimana Rasa Kopinya?', 'text'],
                feedback_desc: ['Deskripsi modal ulasan', 'Penilaian Anda sangat berharga bagi barista kantor kami', 'text'],
                tip_label: ['Label bagian tip', 'Beri Tip Barista (Opsional)', 'text'],
                tip_qris_hint: ['Instruksi scan QRIS', 'Scan QRIS Barista di bawah via GoPay/OVO/Dana/BCA:', 'text'],
                tip_team_name: ['Nama penerima tip', 'Kopor Barista Team', 'text'],
                tip_auto_note: ['Catatan otomatis selesai setelah tip', 'Setelah transaksi tip berhasil, pesanan otomatis ditandai SELESAI.', 'text']
            },
            'Barista Offline': {
                offline_banner_title: ['Judul banner saat barista di luar', 'Barista Sedang di Luar / Tidak Masuk', 'text']
            }
        };

        function escapeHtml(s) {
            return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }
        function escapeAttr(s) {
            return escapeHtml(s).replace(/"/g, '&quot;');
        }

        function renderCustomerTextForm() {
            const container = document.getElementById('customerTextsContainer');
            if (!container) return;
            const current = (appSettings && appSettings.customer_texts) || {};
            let html = '';
            Object.keys(CUSTOMER_TEXT_GROUPS).forEach(group => {
                html += `<div class="space-y-2.5"><h4 class="text-[11px] font-extrabold uppercase tracking-wider text-stone-500">${group}</h4>`;
                Object.keys(CUSTOMER_TEXT_GROUPS[group]).forEach(key => {
                    const meta = CUSTOMER_TEXT_GROUPS[group][key];
                    const label = meta[0], def = meta[1], type = meta[2];
                    const val = (current[key] !== undefined && current[key] !== null) ? current[key] : def;
                    const cls = 'w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm focus:ring-2 focus:ring-brand-500';
                    html += `<div>
                        <label class="block text-xs font-bold text-stone-700 mb-1" for="ctext_${key}">${escapeHtml(label)}</label>`;
                    if (type === 'textarea') {
                        html += `<textarea id="ctext_${key}" rows="2" class="${cls}" placeholder="${escapeAttr(def)}">${escapeHtml(val)}</textarea>`;
                    } else {
                        html += `<input type="text" id="ctext_${key}" value="${escapeAttr(val)}" class="${cls}" placeholder="${escapeAttr(def)}">`;
                    }
                    html += `</div>`;
                });
                html += `</div>`;
            });
            container.innerHTML = html;
        }

        async function saveCustomerTexts(e) {
            e.preventDefault();
            const texts = {};
            Object.keys(CUSTOMER_TEXT_GROUPS).forEach(group => {
                Object.keys(CUSTOMER_TEXT_GROUPS[group]).forEach(key => {
                    const el = document.getElementById('ctext_' + key);
                    if (el) texts[key] = el.value;
                });
            });

            const btn = document.getElementById('btnSaveCustomerTexts');
            if (btn) { btn.disabled = true; btn.innerText = 'Menyimpan...'; }
            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_customer_texts', texts: texts })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadSettings();
                } else {
                    showToast(data.message || 'Gagal menyimpan teks customer');
                }
            } catch (err) {
                showToast('Kesalahan jaringan');
            } finally {
                if (btn) { btn.disabled = false; btn.innerText = 'Simpan Teks Customer'; }
            }
        }

        // 2. TAB NAVIGATION
        function switchTab(tabId) {
            if (!TAB_KEYS.includes(tabId)) tabId = 'orders';
            activeTab = tabId;
            localStorage.setItem('kopor_admin_active_tab', tabId);

            // Desktop tabs style
            document.querySelectorAll('.nav-tab').forEach(b => {
                b.classList.remove('active', 'bg-brand-700', 'text-white');
                b.classList.add('text-stone-300');
            });
            const activeBtn = document.getElementById(`nav-${tabId}`);
            if (activeBtn) {
                activeBtn.classList.add('active', 'bg-brand-700', 'text-white');
                activeBtn.classList.remove('text-stone-300');
            }

            // Mobile bottom navigation style
            document.querySelectorAll('.bnav-item').forEach(b => {
                b.classList.remove('text-amber-400');
                b.classList.add('text-stone-400');
            });
            const bnavTargetId = OTHER_TABS.includes(tabId) ? 'bnav-others' : `bnav-${tabId}`;
            const bnav = document.getElementById(bnavTargetId);
            if (bnav) {
                bnav.classList.remove('text-stone-400');
                bnav.classList.add('text-amber-400');
            }
            const othersDot = document.getElementById('bnavOthersDot');
            if (othersDot) othersDot.classList.toggle('hidden', !OTHER_TABS.includes(tabId));

            // Tampilkan section yang sesuai
            TAB_KEYS.forEach(s => {
                const sec = document.getElementById(`section-${s}`);
                if (sec) {
                    if (s === tabId) sec.classList.remove('hidden');
                    else sec.classList.add('hidden');
                }
            });
            highlightMoreSheet();

            if (tabId === 'categories') renderCategoriesGrid();
            if (tabId === 'beans') renderBeansGrid();
            if (tabId === 'rooms') renderRoomsList();
            if (tabId === 'menu') renderMenuTable();
            if (tabId === 'history') loadHistory();
            if (tabId === 'branding') renderCustomerTextForm();
            if (tabId === 'purchases') loadPurchases();
            if (tabId === 'reports') loadReports();
            lucide.createIcons();
        }

        // 3. AUDIO NOTIFIKASI
        function playChime() {
            if (!audioEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const now = ctx.currentTime;
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, now);
                osc.frequency.exponentialRampToValueAtTime(880, now + 0.15);
                gain.gain.setValueAtTime(0.3, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.8);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.8);
            } catch (e) {}
        }

        function toggleAudio() {
            audioEnabled = !audioEnabled;
            const icon = document.getElementById('audioIcon');
            if (audioEnabled) {
                icon.className = "w-4 h-4 text-emerald-400";
                showToast("Audio notifikasi aktif");
                playChime();
            } else {
                icon.className = "w-4 h-4 text-stone-500";
                showToast("Audio dibisukan");
            }
        }

        // 4. KANBAN ORDERS (POLLING)
        async function pollOrders() {
            try {
                const res = await fetch('api/orders.php?view=admin');
                const data = await res.json();
                if (!data.success) return;

                ordersData = data.orders || [];
                const counts = data.counts || { menunggu: 0, diterima: 0, diproses: 0, diantar: 0, selesai: 0, selesai_total: 0 };
                latestCounts = counts;
                const newOrders = counts.menunggu || 0;                       // belum dikonfirmasi barista
                const incoming = (counts.menunggu || 0) + (counts.diterima || 0); // total kolom "Pesanan Masuk"

                if (!firstPollDone) {
                    // Saat PWA pertama dibuka: tampilkan pop-up bila sudah ada pesanan menunggu
                    firstPollDone = true;
                    if (newOrders > 0) {
                        playChime();
                        notifyNewOrder(newOrders, true);
                    }
                } else if (newOrders > previousDiterimaCount) {
                    playChime();
                    showToast(`Ada ${newOrders - previousDiterimaCount} pesanan kopi baru!`);
                    notifyNewOrder(newOrders - previousDiterimaCount);
                }
                previousDiterimaCount = newOrders;

                document.getElementById('badgeOrderCount').innerText = incoming;
                document.getElementById('bnavBadgeCount').innerText = incoming;
                document.getElementById('bnavBadgeCount').style.display = incoming > 0 ? 'flex' : 'none';
                document.getElementById('statDiterima').innerText = incoming;
                document.getElementById('statDiproses').innerText = counts.diproses;
                document.getElementById('statDiantar').innerText = counts.diantar;
                document.getElementById('statSelesai').innerText = counts.selesai;

                document.getElementById('badgeColDiterima').innerText = incoming;
                document.getElementById('badgeColDiproses').innerText = counts.diproses;
                document.getElementById('badgeColDiantar').innerText = counts.diantar + counts.selesai;

                document.getElementById('mobKanbanBadgeDiterima').innerText = incoming;
                document.getElementById('mobKanbanBadgeDiproses').innerText = counts.diproses;
                document.getElementById('mobKanbanBadgeDiantar').innerText = counts.diantar + counts.selesai;

                renderKanban();
                checkStaleOrders();
            } catch (err) {
                console.error("Gagal polling order:", err);
            }
        }

        // SPAM NOTIF KE BARISTA: pesanan masih "menunggu" > 2 menit
        function parseSqlDateUTC(s) {
            if (!s) return new Date();
            let t = String(s).trim().replace(' ', 'T');
            if (!/[zZ]|[+-]\d\d:?\d\d$/.test(t)) t += 'Z';
            const d = new Date(t);
            return isNaN(d.getTime()) ? new Date() : d;
        }

        function checkStaleOrders() {
            const box = document.getElementById('staleOrderAlert');
            if (!box) return;

            const now = Date.now();
            const stale = (ordersData || []).filter(o => {
                if (o.status !== 'menunggu') return false;
                const age = now - parseSqlDateUTC(o.created_at).getTime();
                return age >= 120000; // 2 menit
            });

            if (!stale.length) {
                box.style.display = 'none';
                staleOrderIdsSeen = '';
                return;
            }

            // Pesanan yang paling lama menunggu
            let oldest = stale[0], maxMs = -1;
            stale.forEach(o => {
                const age = now - parseSqlDateUTC(o.created_at).getTime();
                if (age > maxMs) { maxMs = age; oldest = o; }
            });
            const mins = Math.max(2, Math.floor(maxMs / 60000));

            box.style.display = 'flex';
            document.getElementById('staleOrderTitle').innerText = `${stale.length} Pesanan Belum Dikonfirmasi`;
            document.getElementById('staleOrderDesc').innerText =
                `${oldest.order_code || 'Pesanan'} • ${oldest.table_no || '-'} sudah menunggu ${mins} menit. Segera konfirmasi!`;

            const ids = stale.map(o => o.id).sort((a, b) => a - b).join(',');
            const isNewStale = ids !== staleOrderIdsSeen;
            staleOrderIdsSeen = ids;

            // Pop-up kuat saat pertama muncul / tiap 90 detik
            if (isNewStale || (now - lastStalePopupAt) >= 90000) {
                lastStalePopupAt = now;
                lastStaleToastAt = now;
                showStaleOrderPopup(stale, oldest, mins);
                playChime();
                return;
            }

            // Spam ringan tiap 30 detik: toast + getar + kilat banner
            if ((now - lastStaleToastAt) >= 30000) {
                lastStaleToastAt = now;
                showToast(`⏰ ${stale.length} pesanan belum dikonfirmasi (${mins} menit)`);
                try { if (navigator.vibrate) navigator.vibrate([300, 120, 300, 120, 500]); } catch (e) {}
                flashStaleAlert();
            }
        }

        function showStaleOrderPopup(stale, oldest, mins) {
            const popup = document.getElementById('orderPopup');
            if (!popup) return;

            const titleEl = document.getElementById('orderPopupTitle');
            if (titleEl) titleEl.innerText = '⏰ Pesanan Belum Dikonfirmasi!';

            document.getElementById('orderPopupText').innerText =
                `${stale.length} pesanan sudah menunggu lebih dari ${mins} menit. Segera konfirmasi agar customer tidak menunggu terlalu lama.`;
            document.getElementById('orderPopupTime').innerText =
                `${oldest.order_code || ''} • ${oldest.table_no || ''}`;

            const list = document.getElementById('orderPopupList');
            if (list) {
                const shown = stale.slice(0, 4);
                list.innerHTML = shown.map(o => {
                    const names = (o.items || []).map(i => escapeHtml(i.product_name) + (Number(i.quantity || 1) > 1 ? ` ×${i.quantity}` : '')).join(', ');
                    return `<div class="bg-rose-50 border border-rose-100 rounded-xl px-3 py-2">
                        <div class="text-xs font-bold text-rose-900">${escapeHtml(o.customer_name) || 'Rekan Kantor'} • ${escapeHtml(o.table_no) || '-'}</div>
                        <div class="text-[11px] text-rose-600 truncate">${names || 'Pesanan kopi'} • ${escapeHtml(o.order_code || '')}</div>
                    </div>`;
                }).join('') + (stale.length > 4 ? `<div class="text-[11px] text-stone-400 text-center pt-1">+${stale.length - 4} pesanan lainnya</div>` : '');
            }

            popup.classList.add('kopor-show');
            popup.style.display = 'flex';
            lucide.createIcons();
            try { if (navigator.vibrate) navigator.vibrate([400, 120, 400, 120, 600]); } catch (e) {}
        }

        function flashStaleAlert() {
            const box = document.getElementById('staleOrderAlert');
            if (!box || box.style.display === 'none') return;
            box.classList.remove('kopor-flash');
            void box.offsetWidth;
            box.classList.add('kopor-flash');
        }

        function focusStaleOrders() {
            switchTab('orders');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            const box = document.getElementById('staleOrderAlert');
            if (box) box.style.display = 'none';
        }

        function renderKanban() {
            const colDiterima = document.getElementById('colDiterima');
            const colDiproses = document.getElementById('colDiproses');
            const colDiantar = document.getElementById('colDiantar');

            const groupDiterima = ordersData.filter(o => o.status === 'menunggu' || o.status === 'diterima');
            const groupDiproses = ordersData.filter(o => o.status === 'diproses');
            const groupDiantar = ordersData.filter(o => o.status === 'diantar' || o.status === 'selesai');

            colDiterima.innerHTML = groupDiterima.length ? groupDiterima.map(o => createOrderCard(o)).join('') : emptyColumn("Belum ada antrean masuk");
            colDiproses.innerHTML = groupDiproses.length ? groupDiproses.map(o => createOrderCard(o)).join('') : emptyColumn("Tidak ada yang sedang diracik");
            colDiantar.innerHTML = groupDiantar.length ? groupDiantar.map(o => createOrderCard(o)).join('') : emptyColumn("Tidak ada yang sedang diantar");

            lucide.createIcons();
        }

        function emptyColumn(text) {
            return `
                <div class="h-32 flex flex-col items-center justify-center text-center p-3 border border-dashed border-stone-200 rounded-xl bg-white/60 text-stone-400 text-xs">
                    <i data-lucide="inbox" class="w-5 h-5 mb-1 opacity-40"></i>
                    <span>${text}</span>
                </div>
            `;
        }

        function createOrderCard(o) {
            const timeStr = parseSqlDateUTC(o.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            const totalCups = Number(o.total_cups || 0) || (o.items || []).reduce((a, it) => a + Number(it.quantity || 1), 0);
            
            const itemsHtml = o.items.map(it => {
                const qty = Number(it.quantity || 1);
                const tempBadge = it.temperature === 'ice' ? '<span class="bg-sky-100 text-sky-800 px-1.5 py-0.5 rounded text-[10px] font-bold">ICE</span>' : '<span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[10px] font-bold">HOT</span>';
                const sugarBadge = `<span class="bg-stone-100 text-stone-700 px-1.5 py-0.5 rounded text-[10px]">${(it.sweetness || '').replace('_', ' ')}</span>`;
                const shotBadge = `<span class="bg-stone-100 text-stone-700 px-1.5 py-0.5 rounded text-[10px]">${(it.espresso_shot || '').replace('_', ' ')}</span>`;
                const qtyBadge = `<span class="bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded text-[10px] font-extrabold">${qty} cup</span>`;
                const beanBadge = it.bean ? `<span class="bg-amber-100 text-amber-900 px-1.5 py-0.5 rounded text-[10px] font-bold">Beans: ${escapeHtml(it.bean)}</span>` : '';
                
                return `
                    <div class="bg-stone-50 p-2.5 rounded-xl border border-stone-100 mb-1.5 text-xs">
                        <div class="font-extrabold text-stone-900">${escapeHtml(it.product_name)}</div>
                        <div class="flex flex-wrap gap-1 mt-1">
                            ${qtyBadge}
                            ${tempBadge}
                            ${sugarBadge}
                            ${shotBadge}
                            ${beanBadge}
                        </div>
                        ${it.notes ? `<p class="text-[11px] text-amber-800 bg-amber-50 p-1 rounded mt-1 italic font-medium">"${escapeHtml(it.notes)}"</p>` : ''}
                    </div>
                `;
            }).join('');

            let actionBtn = '';
            const cancelBtn = `
                <button onclick="cancelOrderAdmin(${o.id})" class="w-full py-2 bg-white hover:bg-rose-50 text-rose-700 font-bold rounded-xl text-xs transition border border-rose-200 flex items-center justify-center space-x-1.5">
                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                    <span>Batalkan Pesanan</span>
                </button>
            `;
            if (o.status === 'menunggu') {
                actionBtn = `
                    <button onclick="updateOrderStatus(${o.id}, 'diterima')" class="w-full py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center justify-center space-x-1.5">
                        <i data-lucide="bell-ring" class="w-3.5 h-3.5"></i>
                        <span>Konfirmasi Pesanan Diterima</span>
                    </button>
                    ${cancelBtn}
                `;
            } else if (o.status === 'diterima') {
                actionBtn = `
                    <button onclick="updateOrderStatus(${o.id}, 'diproses')" class="w-full py-2 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center justify-center space-x-1.5">
                        <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                        <span>Mulai Racik Kopi</span>
                    </button>
                    ${cancelBtn}
                `;
            } else if (o.status === 'diproses') {
                actionBtn = `
                    <button onclick="updateOrderStatus(${o.id}, 'diantar')" class="w-full py-2 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center justify-center space-x-1.5">
                        <i data-lucide="truck" class="w-3.5 h-3.5"></i>
                        <span>Kopi Siap & Antar ke Meja</span>
                    </button>
                    ${cancelBtn}
                `;
            } else if (o.status === 'diantar') {
                actionBtn = `
                    <button onclick="updateOrderStatus(${o.id}, 'selesai')" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center justify-center space-x-1.5">
                        <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                        <span>Tandai Sampai di Meja</span>
                    </button>
                    ${cancelBtn}
                `;
            } else if (o.status === 'selesai') {
                actionBtn = `
                    <div class="flex items-center justify-between text-xs text-emerald-700 font-bold bg-emerald-50 p-2 rounded-xl border border-emerald-100">
                        <span class="flex items-center space-x-1">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            <span>Selesai di Meja</span>
                        </span>
                        ${o.feedback_rating ? `<span class="flex items-center text-amber-500 font-extrabold"><i data-lucide="star" class="w-3.5 h-3.5 fill-current mr-0.5"></i>${o.feedback_rating}</span>` : '<span class="text-[10px] text-stone-400 font-normal">Belum ada ulasan</span>'}
                    </div>
                `;
            }

            return `
                <div class="bg-white rounded-2xl p-3.5 border border-stone-200/90 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between border-b border-stone-100 pb-2">
                        <div>
                            <span class="text-[10px] font-mono font-bold text-stone-400">${o.order_code}</span>
                            <h4 class="font-extrabold text-stone-900 text-sm">${escapeHtml(o.customer_name)}</h4>
                        </div>
                        <div class="flex flex-col items-end space-y-1">
                            <span class="text-[10px] font-bold text-stone-500 bg-stone-100 px-2 py-0.5 rounded-full">${timeStr}</span>
                            <span class="text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full">${totalCups} cup</span>
                        </div>
                    </div>

                    <div class="flex items-center space-x-1.5 text-xs text-brand-800 bg-brand-50/70 p-2 rounded-xl font-semibold border border-brand-100">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-brand-600 shrink-0"></i>
                        <span class="truncate">${escapeHtml(o.room)} • <strong>${escapeHtml(o.table_no)}</strong></span>
                    </div>

                    <div>${itemsHtml}</div>
                    ${Number(o.tip_amount || 0) > 0 ? `
                        <div class="flex items-center space-x-1.5 text-xs text-rose-700 bg-rose-50 p-2 rounded-xl font-bold border border-rose-100">
                            <i data-lucide="heart" class="w-3.5 h-3.5 fill-rose-500 text-rose-500 shrink-0"></i>
                            <span>Tip dari customer: Rp ${Number(o.tip_amount).toLocaleString('id-ID')}</span>
                        </div>
                    ` : ''}
                    <div>${actionBtn}</div>
                </div>
            `;
        }

        async function updateOrderStatus(orderId, nextStatus, cancelReason = '') {
            try {
                const res = await fetch('api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'update_status',
                        order_id: orderId,
                        status: nextStatus,
                        cancel_reason: cancelReason
                    })
                });
                const result = await res.json();
                if (result.success) {
                    showToast(result.message);
                    await pollOrders();
                } else {
                    showToast(result.message || 'Gagal update status');
                }
            } catch (e) {
                showToast("Gagal update status");
            }
        }

        async function cancelOrderAdmin(orderId) {
            const reason = prompt('Alasan pembatalan pesanan (wajib diisi):', '');
            if (reason === null) return;
            if (!reason.trim()) { showToast('Alasan pembatalan wajib diisi'); return; }
            if (!confirm('Batalkan pesanan ini?')) return;
            await updateOrderStatus(orderId, 'dibatalkan', reason.trim());
        }

        // 4b. RIWAYAT PESANAN SELESAI (FILTER)
        let historyData = [];

        function buildHistoryQuery() {
            const p = new URLSearchParams();
            const monthEl = document.getElementById('historyFilterMonth');
            const month = (monthEl && monthEl.value) || '';
            const from = document.getElementById('historyFilterFrom').value || '';
            const to = document.getElementById('historyFilterTo').value || '';
            const status = document.getElementById('historyFilterStatus').value || 'selesai';
            const q = (document.getElementById('historyFilterSearch').value || '').trim();
            if (month) { p.append('month', month); }
            else { if (from) p.append('from', from); if (to) p.append('to', to); }
            if (status) p.append('status', status);
            if (q) p.append('q', q);
            return p.toString();
        }

        function historyPeriodLabel() {
            const monthEl = document.getElementById('historyFilterMonth');
            const month = (monthEl && monthEl.value) || '';
            if (month) {
                const [y, m] = month.split('-');
                const names = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                return 'Bulan ' + (names[Number(m) - 1] || m) + ' ' + y;
            }
            const from = document.getElementById('historyFilterFrom').value || '';
            const to = document.getElementById('historyFilterTo').value || '';
            if (from && to) return 'Periode ' + from + ' s/d ' + to;
            if (from) return 'Mulai ' + from;
            if (to) return 'Sampai ' + to;
            return 'Semua Periode';
        }

        async function loadHistory() {
            const btn = document.getElementById('historyFilterSearch');
            try {
                const qs = buildHistoryQuery();
                const res = await fetch('api/orders.php?view=history' + (qs ? '&' + qs : ''));
                const data = await res.json();
                if (!data.success) {
                    showToast(data.message || 'Gagal memuat riwayat');
                    return;
                }
                historyData = data.orders || [];
                const sum = data.summary || {};
                document.getElementById('historyTotalOrders').innerText = Number(sum.total_orders || 0).toLocaleString('id-ID');
                document.getElementById('historyTotalCups').innerText = Number(sum.total_cups || 0).toLocaleString('id-ID');
                document.getElementById('historyAvgRating').innerText = Number(sum.avg_rating || 0).toFixed(1);
                document.getElementById('historyTotalTips').innerText = 'Rp ' + Number(sum.total_tips || 0).toLocaleString('id-ID');
                renderHistory();
            } catch (err) {
                console.error('Gagal load riwayat:', err);
                showToast('Gagal memuat riwayat pesanan');
            } finally {
                if (btn) btn.blur();
            }
        }

        function historyItemsHtml(o, compact = false) {
            const items = o.items || [];
            if (!items.length) return '<span class="text-stone-400">-</span>';
            return items.map(it => {
                const qty = Number(it.quantity || 1);
                return `<div class="flex items-start justify-between gap-2 ${compact ? 'text-[11px]' : ''}">
                    <span class="text-stone-700"><span class="font-semibold">${escapeHtml(it.product_name)}</span>
                        <span class="text-emerald-700 font-extrabold">×${qty}</span></span>
                </div>`;
            }).join('');
        }

        function historyStars(rating) {
            const r = Number(rating || 0);
            if (!r) return '<span class="text-[10px] text-stone-400">-</span>';
            return `<span class="inline-flex items-center text-amber-500 font-extrabold text-[11px]"><i data-lucide="star" class="w-3 h-3 fill-current mr-0.5"></i>${r}</span>`;
        }

        function renderHistory() {
            const empty = historyData.length === 0;
            document.getElementById('historyEmpty').classList.toggle('hidden', !empty);
            document.getElementById('historyMobileList').classList.toggle('hidden', empty);

            const tableWrap = document.getElementById('historyTableWrap');
            if (tableWrap) tableWrap.style.display = empty ? 'none' : '';

            const countLabel = document.getElementById('historyCountLabel');
            if (countLabel) {
                countLabel.innerText = empty ? '' : `Menampilkan ${historyData.length} pesanan (maksimal 500). Semua total di atas dihitung dari seluruh hasil filter.`;
            }

            const tbody = document.getElementById('historyTableBody');
            if (tbody) {
                tbody.innerHTML = historyData.map((o, idx) => {
                    const tip = Number(o.tip_amount || 0) + Number(o.feedback_tip || 0);
                    const cancelled = o.status === 'dibatalkan';
                    return `
                        <tr class="hover:bg-stone-50/80 transition">
                            <td class="p-3 text-center text-stone-400 font-bold">${idx + 1}</td>
                            <td class="p-3 whitespace-nowrap font-semibold text-stone-700">${formatOrderDateTime(o.created_at)}</td>
                            <td class="p-3 whitespace-nowrap font-semibold ${cancelled ? 'text-rose-600' : 'text-emerald-700'}">${o.completed_at ? formatOrderDateTime(o.completed_at) : '<span class="text-stone-400">-</span>'}</td>
                            <td class="p-3">
                                <div class="font-mono text-[10px] text-stone-400">${escapeHtml(o.order_code)}</div>
                                <div class="font-extrabold text-stone-900">${escapeHtml(o.customer_name)}</div>
                                ${cancelled ? '<span class="text-[10px] font-bold text-rose-600">Dibatalkan</span>' : ''}
                            </td>
                            <td class="p-3 text-brand-800 font-semibold whitespace-nowrap">${escapeHtml(o.room)} • ${escapeHtml(o.table_no)}</td>
                            <td class="p-3 min-w-[150px] space-y-0.5">${historyItemsHtml(o)}</td>
                            <td class="p-3 text-center">${historyStars(o.feedback_rating)}</td>
                            <td class="p-3 text-right font-bold ${tip > 0 ? 'text-rose-600' : 'text-stone-400'}">${tip > 0 ? 'Rp ' + tip.toLocaleString('id-ID') : '-'}</td>
                            <td class="p-3 min-w-[140px]">${cancelled ? `<div class="text-[11px] text-rose-700 bg-rose-50 border border-rose-100 rounded-lg px-2 py-1"><span class="font-bold">Alasan:</span> ${escapeHtml(o.cancel_reason || '-')}<div class="text-[10px] text-rose-400">Oleh: ${escapeHtml(o.cancelled_by || '-')}</div></div>` : '<span class="text-stone-300">-</span>'}</td>
                        </tr>
                    `;
                }).join('');
            }

            const mobile = document.getElementById('historyMobileList');
            if (mobile) {
                mobile.innerHTML = historyData.map(o => {
                    const tip = Number(o.tip_amount || 0) + Number(o.feedback_tip || 0);
                    const cancelled = o.status === 'dibatalkan';
                    return `
                        <div class="bg-white rounded-2xl p-3.5 border ${cancelled ? 'border-rose-200' : 'border-stone-200/90'} shadow-sm space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-extrabold text-stone-900 text-sm">${escapeHtml(o.customer_name)}</div>
                                    <div class="font-mono text-[10px] text-stone-400">${escapeHtml(o.order_code)}</div>
                                </div>
                                <div class="text-right text-[10px] font-semibold ${cancelled ? 'text-rose-600' : 'text-emerald-700'}">
                                    <div>${o.completed_at ? formatOrderDateTime(o.completed_at) : '-'}</div>
                                    <div class="text-stone-400 mt-0.5">Pesan: ${formatOrderDateTime(o.created_at)}</div>
                                </div>
                            </div>
                            <div class="text-[11px] font-bold text-brand-800 bg-brand-50/70 border border-brand-100 rounded-lg px-2 py-1.5 flex items-center space-x-1">
                                <i data-lucide="map-pin" class="w-3 h-3"></i>
                                <span>${escapeHtml(o.room)} • ${escapeHtml(o.table_no)}</span>
                            </div>
                            <div class="bg-stone-50 border border-stone-100 rounded-xl p-2.5 space-y-1">
                                ${historyItemsHtml(o, true)}
                            </div>
                            ${cancelled ? `<div class="text-[11px] text-rose-700 bg-rose-50 border border-rose-100 rounded-xl px-2.5 py-2"><span class="font-extrabold">Dibatalkan (${escapeHtml(o.cancelled_by || '-')})</span><br>Alasan: ${escapeHtml(o.cancel_reason || '-')}</div>` : ''}
                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex items-center space-x-2">
                                    ${historyStars(o.feedback_rating)}
                                    <span class="text-stone-400">${Number(o.total_cups || 0)} cup</span>
                                </div>
                                <span class="${tip > 0 ? 'text-rose-600 font-extrabold' : 'text-stone-400'}">${tip > 0 ? 'Tip Rp ' + tip.toLocaleString('id-ID') : 'Tanpa tip'}</span>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            lucide.createIcons();
        }

        function filterHistory(e) {
            if (e) e.preventDefault();
            loadHistory();
        }

        function resetHistoryFilter() {
            document.getElementById('historyFilterMonth').value = '';
            document.getElementById('historyFilterFrom').value = '';
            document.getElementById('historyFilterTo').value = '';
            document.getElementById('historyFilterStatus').value = 'selesai';
            document.getElementById('historyFilterSearch').value = '';
            loadHistory();
        }

        function setHistoryMonth() {
            const monthEl = document.getElementById('historyFilterMonth');
            if (monthEl && monthEl.value) {
                document.getElementById('historyFilterFrom').value = '';
                document.getElementById('historyFilterTo').value = '';
            }
            loadHistory();
        }

        function setHistoryRange(days) {
            const pad = n => String(n).padStart(2, '0');
            const fmt = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            const fromEl = document.getElementById('historyFilterFrom');
            const toEl = document.getElementById('historyFilterTo');
            document.getElementById('historyFilterStatus').value = 'selesai';
            const monthEl = document.getElementById('historyFilterMonth');
            if (monthEl) monthEl.value = '';

            if (Number(days) < 0) {
                fromEl.value = '';
                toEl.value = '';
            } else {
                const to = new Date();
                const from = new Date();
                from.setDate(to.getDate() - Math.max(0, Number(days) - 1));
                fromEl.value = fmt(from);
                toEl.value = fmt(to);
            }
            loadHistory();
        }

        function exportHistoryExcel() {
            const qs = buildHistoryQuery();
            window.open('api/orders.php?view=history&export=excel' + (qs ? '&' + qs : ''), '_blank');
            showToast('Mengunduh rekap Excel (.xls)...');
        }

        function printHistory() {
            if (!historyData.length) { showToast('Tidak ada data untuk dicetak'); return; }
            const statusSel = document.getElementById('historyFilterStatus');
            const statusTxt = statusSel ? statusSel.options[statusSel.selectedIndex].text : '';
            const periode = historyPeriodLabel();
            const totalCups = historyData.reduce((a, o) => a + Number(o.total_cups || 0), 0);
            const totalTips = historyData.reduce((a, o) => a + Number(o.tip_amount || 0) + Number(o.feedback_tip || 0), 0);
            const rows = historyData.map((o, idx) => {
                const items = (o.items || []).map(it => `${escapeHtml(it.product_name)} x${Number(it.quantity || 1)}`).join('; ');
                const tip = Number(o.tip_amount || 0) + Number(o.feedback_tip || 0);
                const cancel = o.status === 'dibatalkan'
                    ? `${escapeHtml(o.cancel_reason || '-')}<br><small>Oleh: ${escapeHtml(o.cancelled_by || '-')}</small>` : '-';
                return `<tr>
                    <td style="border:1px solid #999;padding:6px;text-align:center;">${idx + 1}</td>
                    <td style="border:1px solid #999;padding:6px;"><small>${escapeHtml(o.order_code || '')}</small><br>${formatOrderDateTime(o.created_at)}</td>
                    <td style="border:1px solid #999;padding:6px;">${o.completed_at ? formatOrderDateTime(o.completed_at) : '-'}</td>
                    <td style="border:1px solid #999;padding:6px;text-align:center;font-weight:bold;">${escapeHtml(o.status)}</td>
                    <td style="border:1px solid #999;padding:6px;">${escapeHtml(o.customer_name || '')}<br><small>${escapeHtml(o.room || '')} • ${escapeHtml(o.table_no || '')}</small></td>
                    <td style="border:1px solid #999;padding:6px;">${items || '-'}</td>
                    <td style="border:1px solid #999;padding:6px;text-align:center;">${Number(o.total_cups || 0)}</td>
                    <td style="border:1px solid #999;padding:6px;text-align:center;">${o.feedback_rating || '-'}</td>
                    <td style="border:1px solid #999;padding:6px;text-align:right;">${tip > 0 ? 'Rp ' + tip.toLocaleString('id-ID') : '-'}</td>
                    <td style="border:1px solid #999;padding:6px;">${cancel}</td>
                </tr>`;
            }).join('');
            const w = window.open('', '_blank');
            if (!w) { showToast('Izinkan pop-up untuk mencetak'); return; }
            w.document.write(`<html><head><title>Rekap Pesanan Kopor</title></head><body style="font-family:Arial,sans-serif;">
                <h2 style="margin-bottom:0;">REKAP RIWAYAT PESANAN KOPOR</h2>
                <p style="color:#555;">${periode} • Status: ${statusTxt} • Dicetak: ${new Date().toLocaleString('id-ID')} • ${historyData.length} pesanan • ${totalCups} cup • Tip Rp ${totalTips.toLocaleString('id-ID')}</p>
                <table style="border-collapse:collapse;width:100%;font-size:11px;">
                <tr><th style="border:1px solid #999;padding:6px;">No</th><th style="border:1px solid #999;padding:6px;">Kode / Pesan</th><th style="border:1px solid #999;padding:6px;">Selesai/Batal</th><th style="border:1px solid #999;padding:6px;">Status</th><th style="border:1px solid #999;padding:6px;">Customer</th><th style="border:1px solid #999;padding:6px;">Item</th><th style="border:1px solid #999;padding:6px;">Cup</th><th style="border:1px solid #999;padding:6px;">Rate</th><th style="border:1px solid #999;padding:6px;">Tip</th><th style="border:1px solid #999;padding:6px;">Alasan Batal</th></tr>
                ${rows}
                </table>
                <p style="font-size:11px;color:#555;">Simpan sebagai PDF via dialog cetak (Ctrl+P → Save as PDF).</p>
                <script>window.print();<\/script>
            </body></html>`);
            w.document.close();
        }

        // Format timestamp UTC dari SQLite menjadi tanggal/jam lokal perangkat.
        function formatOrderDateTime(utcString) {
            if (!utcString) return '-';
            const d = parseSqlDateUTC(utcString);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }

        // 5. CMS KATALOG MENU (FILE UPLOAD)
        async function loadProducts() {
            try {
                const res = await fetch('api/products.php');
                const data = await res.json();
                if (data.success) {
                    productsData = data.products;
                    categoriesData = data.categories;
                    // Master beans lengkap dikelola loadBeans(); fallback dari products API bila tab beans belum diload
                    if (data.beans && (!beansData || beansData.length === 0)) beansData = data.beans;
                    populateCategoryDropdown();
                    renderBeanChecklist();
                    renderMenuTable();
                }
            } catch (err) {
                console.error("Gagal load menu:", err);
            }
        }

        function populateCategoryDropdown() {
            const select = document.getElementById('menuInputCategory');
            select.innerHTML = '';
            categoriesData.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                select.appendChild(opt);
            });
        }

        function renderMenuTable() {
            const tbody = document.getElementById('menuTableBody');
            const cardList = document.getElementById('menuCardList');

            const emptyHtml = `<div class="bg-white rounded-2xl p-8 text-center border border-stone-200/80 text-sm text-stone-500">Belum ada menu kopi. Tambahkan menu pertama Anda.</div>`;

            const badgeHtml = (p) => `
                ${p.can_ice == 1 ? '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800">ICE</span>' : ''}
                ${p.can_hot == 1 ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">HOT</span>' : ''}
                ${p.allow_sweetness == 1 ? '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">GULA</span>' : ''}
                ${p.allow_shot == 1 ? '<span class="px-1.5 py-0.5 rounded bg-stone-200 text-stone-700">SHOT</span>' : ''}
                ${p.allow_beans == 1 ? '<span class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900">BEANS</span>' : ''}
            `;
            const beansLine = (p) => (p.allow_beans == 1 && p.allowed_beans && p.allowed_beans.length)
                ? `<div class="text-[10px] text-stone-500 mt-1 line-clamp-1">Beans: ${escapeHtml(p.allowed_beans.map(b => b.name).join(', '))}</div>`
                : '';

            if (tbody) {
                tbody.innerHTML = productsData.map(p => {
                    const isAvail = p.is_available == 1;
                    return `
                    <tr class="hover:bg-stone-50/80 transition">
                        <td class="p-3 sm:p-4">
                            <div class="flex items-center space-x-3">
                                <img src="${escapeAttr(p.image_url)}" alt="${escapeAttr(p.name)}" class="w-12 h-12 rounded-xl object-cover shrink-0 border border-stone-200 ${isAvail ? '' : 'grayscale opacity-60'}">
                                <div>
                                    <h4 class="font-extrabold text-stone-900 text-base">${escapeHtml(p.name)}</h4>
                                    <p class="text-xs text-stone-500 line-clamp-1 max-w-xs">${escapeHtml(p.description || '-')}</p>
                                </div>
                            </div>
                        </td>
                        <td class="p-3 sm:p-4">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-stone-100 text-stone-700">${escapeHtml(p.category_name)}</span>
                        </td>
                        <td class="p-3 sm:p-4">
                            <div class="flex flex-wrap gap-1 text-[10px] font-semibold">${badgeHtml(p)}</div>
                            ${beansLine(p)}
                        </td>
                        <td class="p-3 sm:p-4">
                            <button onclick="toggleAvailability(${p.id})" class="px-3 py-1.5 rounded-full text-xs font-bold transition flex items-center space-x-1.5 ${isAvail ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200'}">
                                <span class="w-2 h-2 rounded-full ${isAvail ? 'bg-emerald-500' : 'bg-rose-500'}"></span>
                                <span>${isAvail ? 'Tersedia' : 'Habis'}</span>
                            </button>
                        </td>
                        <td class="p-3 sm:p-4 text-right space-x-1 whitespace-nowrap">
                            <button onclick="editProduct(${p.id})" class="p-2.5 sm:p-1.5 text-stone-600 hover:text-brand-700 hover:bg-stone-100 active:bg-stone-200 rounded-lg transition" title="Edit">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteProduct(${p.id})" class="p-2.5 sm:p-1.5 text-stone-400 hover:text-rose-600 hover:bg-rose-50 active:bg-rose-100 rounded-lg transition" title="Hapus">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </td>
                    </tr>`;
                }).join('');
            }

            if (cardList) {
                if (productsData.length === 0) {
                    cardList.innerHTML = emptyHtml;
                } else {
                    cardList.innerHTML = productsData.map(p => {
                        const isAvail = p.is_available == 1;
                        return `
                        <div class="bg-white rounded-2xl border border-stone-200/80 shadow-xs overflow-hidden">
                            <div class="flex">
                                <div class="relative w-28 h-28 shrink-0 bg-stone-100">
                                    <img src="${escapeAttr(p.image_url)}" alt="${escapeAttr(p.name)}" class="w-full h-full object-cover ${isAvail ? '' : 'grayscale opacity-60'}">
                                    ${!isAvail ? `
                                        <div class="absolute inset-0 bg-stone-900/40 flex items-center justify-center">
                                            <span class="bg-rose-600 text-white text-[10px] font-extrabold px-2 py-1 rounded-md uppercase tracking-wider">Habis</span>
                                        </div>` : ''}
                                </div>
                                <div class="flex-1 min-w-0 p-3.5">
                                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-md bg-stone-100 text-stone-600 uppercase tracking-wider mb-1">${escapeHtml(p.category_name)}</span>
                                    <h4 class="font-extrabold text-stone-900 text-base leading-snug">${escapeHtml(p.name)}</h4>
                                    <p class="text-xs text-stone-500 line-clamp-2 mt-1">${escapeHtml(p.description || '-')}</p>
                                </div>
                            </div>
                            <div class="px-3.5 pb-3.5 space-y-2">
                                <div class="flex flex-wrap gap-1 text-[10px] font-semibold">${badgeHtml(p)}</div>
                                ${beansLine(p)}
                                <div class="flex items-center gap-2 pt-1">
                                    <button onclick="toggleAvailability(${p.id})" class="flex-1 py-2.5 rounded-xl text-sm font-bold transition flex items-center justify-center space-x-2 ${isAvail ? 'bg-emerald-100 text-emerald-800 active:bg-emerald-200' : 'bg-rose-100 text-rose-800 active:bg-rose-200'}">
                                        <span class="w-2.5 h-2.5 rounded-full ${isAvail ? 'bg-emerald-500' : 'bg-rose-500'}"></span>
                                        <span>${isAvail ? 'Tersedia' : 'Habis'}</span>
                                    </button>
                                    <button onclick="editProduct(${p.id})" class="p-3 rounded-xl bg-stone-100 text-stone-700 active:bg-stone-200 transition" title="Edit">
                                        <i data-lucide="edit-3" class="w-5 h-5"></i>
                                    </button>
                                    <button onclick="deleteProduct(${p.id})" class="p-3 rounded-xl bg-rose-50 text-rose-600 active:bg-rose-100 transition" title="Hapus">
                                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    }).join('');
                }
            }

            lucide.createIcons();
        }

        function previewMenuImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    const img = document.getElementById('menuImagePreview');
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    document.getElementById('menuImagePreviewIcon').classList.add('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function toggleAvailability(id) {
            try {
                const res = await fetch('api/products.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle_availability', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadProducts();
                }
            } catch (e) {
                showToast("Gagal mengubah stok");
            }
        }

        function openMenuModal(mode = 'create') {
            document.getElementById('modalMenu').classList.remove('hidden');
            document.getElementById('menuInputImageFile').value = '';
            const preview = document.getElementById('menuImagePreview');
            preview.src = '';
            preview.classList.add('hidden');
            document.getElementById('menuImagePreviewIcon').classList.remove('hidden');

            if (mode === 'create') {
                document.getElementById('modalMenuTitle').innerText = "Tambah Menu Kopi Baru";
                document.getElementById('menuInputId').value = "";
                document.getElementById('menuInputName').value = "";
                document.getElementById('menuInputDesc').value = "";
                document.getElementById('menuInputCanIce').checked = true;
                document.getElementById('menuInputCanHot').checked = true;
                document.getElementById('menuInputAllowSweetness').checked = true;
                document.getElementById('menuInputAllowShot').checked = true;
                document.getElementById('menuInputAllowBeans').checked = true;
                renderBeanChecklist([]);
                toggleBeanChecklist();
                document.getElementById('menuInputAvailable').checked = true;
            }
        }

        function toggleBeanChecklist() {
            const enabled = document.getElementById('menuInputAllowBeans').checked;
            document.getElementById('menuBeansChecklistWrapper').style.display = enabled ? 'block' : 'none';
        }

        function renderBeanChecklist(selectedIds = []) {
            const container = document.getElementById('menuBeansChecklist');
            if (!container) return;
            const sel = new Set((selectedIds || []).map(Number));
            if (!beansData || beansData.length === 0) {
                container.innerHTML = '<div class="text-[11px] text-stone-400 italic p-2">Belum ada master beans. Tambahkan dulu di tab Pilihan Beans.</div>';
                return;
            }
            container.innerHTML = beansData.map(b => `
                <label class="flex items-center space-x-2 p-2 bg-stone-50 rounded-xl border border-stone-200 text-xs cursor-pointer hover:border-brand-300">
                    <input type="checkbox" class="menu-bean-check rounded text-brand-600" value="${b.id}" ${sel.has(Number(b.id)) ? 'checked' : ''}>
                    <span class="font-semibold text-stone-800">${b.name}</span>
                </label>
            `).join('');
        }

        function getSelectedBeanIds() {
            return Array.from(document.querySelectorAll('.menu-bean-check:checked')).map(el => parseInt(el.value));
        }

        function closeMenuModal() {
            document.getElementById('modalMenu').classList.add('hidden');
        }

        function editProduct(id) {
            const p = productsData.find(item => item.id == id);
            if (!p) return;
            openMenuModal('edit');
            document.getElementById('modalMenuTitle').innerText = "Edit Menu: " + p.name;
            document.getElementById('menuInputId').value = p.id;
            document.getElementById('menuInputName').value = p.name;
            document.getElementById('menuInputCategory').value = p.category_id;
            document.getElementById('menuInputDesc').value = p.description || '';
            document.getElementById('menuInputCanIce').checked = p.can_ice == 1;
            document.getElementById('menuInputCanHot').checked = p.can_hot == 1;
            document.getElementById('menuInputAllowSweetness').checked = p.allow_sweetness == 1;
            document.getElementById('menuInputAllowShot').checked = p.allow_shot == 1;
            document.getElementById('menuInputAllowBeans').checked = (p.allow_beans ?? 1) == 1;
            renderBeanChecklist(p.allowed_bean_ids || []);
            toggleBeanChecklist();
            document.getElementById('menuInputAvailable').checked = p.is_available == 1;

            if (p.image_url) {
                const img = document.getElementById('menuImagePreview');
                img.src = p.image_url;
                img.classList.remove('hidden');
                document.getElementById('menuImagePreviewIcon').classList.add('hidden');
            }
        }

        async function saveProduct(e) {
            e.preventDefault();
            const id = document.getElementById('menuInputId').value;
            const formData = new FormData();
            formData.append('action', id ? 'update' : 'create');
            if (id) formData.append('id', id);

            formData.append('name', document.getElementById('menuInputName').value.trim());
            formData.append('category_id', document.getElementById('menuInputCategory').value);
            formData.append('description', document.getElementById('menuInputDesc').value.trim());
            formData.append('can_ice', document.getElementById('menuInputCanIce').checked ? '1' : '0');
            formData.append('can_hot', document.getElementById('menuInputCanHot').checked ? '1' : '0');
            formData.append('allow_sweetness', document.getElementById('menuInputAllowSweetness').checked ? '1' : '0');
            formData.append('allow_shot', document.getElementById('menuInputAllowShot').checked ? '1' : '0');
            formData.append('allow_beans', document.getElementById('menuInputAllowBeans').checked ? '1' : '0');
            formData.append('bean_ids', JSON.stringify(getSelectedBeanIds()));
            formData.append('is_available', document.getElementById('menuInputAvailable').checked ? '1' : '0');

            const fileInput = document.getElementById('menuInputImageFile');
            if (fileInput.files.length > 0) {
                formData.append('image', fileInput.files[0]);
            }

            const btn = document.getElementById('btnSaveMenu');
            btn.disabled = true;
            btn.innerText = "Menyimpan...";

            try {
                const res = await fetch('api/products.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    closeMenuModal();
                    showToast(data.message);
                    await loadProducts();
                } else {
                    showToast(data.message || "Gagal menyimpan");
                }
            } catch (err) {
                showToast("Kesalahan sistem unggah");
            } finally {
                btn.disabled = false;
                btn.innerText = "Simpan Menu";
            }
        }

        async function deleteProduct(id) {
            if (!confirm("Yakin ingin menghapus menu kopi ini?")) return;
            try {
                const res = await fetch('api/products.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadProducts();
                }
            } catch (e) {
                showToast("Gagal menghapus");
            }
        }

        // 6. MANAJEMEN KATEGORI KOPI
        async function loadCategories() {
            try {
                const res = await fetch('api/categories.php');
                const data = await res.json();
                if (data.success) {
                    categoriesData = data.categories;
                    renderCategoriesGrid();
                    populateCategoryDropdown();
                }
            } catch (e) {
                console.error("Gagal load categories:", e);
            }
        }

        function renderCategoriesGrid() {
            const container = document.getElementById('categoriesGrid');
            if (!container) return;

            container.innerHTML = categoriesData.map(c => `
                <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm">${c.name}</h4>
                        <p class="text-xs text-stone-400 mt-0.5">${c.product_count || 0} Menu Minuman</p>
                    </div>
                    <div class="flex items-center space-x-1">
                        <button onclick="editCategory(${c.id}, '${escapeQuotes(c.name)}')" class="p-2 text-stone-500 hover:text-brand-700 hover:bg-stone-50 rounded-lg transition" title="Edit">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                        </button>
                        <button onclick="deleteCategory(${c.id})" class="p-2 text-stone-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            `).join('');

            lucide.createIcons();
        }

        function openCategoryModal(mode = 'create') {
            document.getElementById('modalCategory').classList.remove('hidden');
            if (mode === 'create') {
                document.getElementById('modalCategoryTitle').innerText = "Tambah Kategori Baru";
                document.getElementById('categoryInputId').value = "";
                document.getElementById('categoryInputName').value = "";
            }
        }

        function closeCategoryModal() {
            document.getElementById('modalCategory').classList.add('hidden');
        }

        function editCategory(id, name) {
            openCategoryModal('edit');
            document.getElementById('modalCategoryTitle').innerText = "Edit Kategori";
            document.getElementById('categoryInputId').value = id;
            document.getElementById('categoryInputName').value = name;
        }

        async function saveCategory(e) {
            e.preventDefault();
            const id = document.getElementById('categoryInputId').value;
            const payload = {
                action: id ? 'update' : 'create',
                id: id,
                name: document.getElementById('categoryInputName').value.trim()
            };
            try {
                const res = await fetch('api/categories.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closeCategoryModal();
                    showToast(data.message);
                    await loadCategories();
                    await loadProducts();
                } else {
                    showToast(data.message || "Gagal menyimpan");
                }
            } catch (err) {
                showToast("Kesalahan jaringan");
            }
        }

        async function deleteCategory(id) {
            if (!confirm("Hapus kategori ini?")) return;
            try {
                const res = await fetch('api/categories.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadCategories();
                } else {
                    showToast(data.message || "Gagal menghapus");
                }
            } catch (e) {
                showToast("Gagal menghapus kategori");
            }
        }

        // 6B. MANAJEMEN PILIHAN BEANS / BIJI KOPI
        async function loadBeans() {
            try {
                const res = await fetch('api/beans.php');
                const data = await res.json();
                if (data.success) {
                    beansData = data.beans;
                    renderBeansGrid();
                    renderBeanChecklist(getSelectedBeanIds());
                }
            } catch (e) {
                console.error("Gagal load beans:", e);
            }
        }

        function renderBeansGrid() {
            const container = document.getElementById('beansGrid');
            if (!container) return;
            if (!beansData || beansData.length === 0) {
                container.innerHTML = '<div class="col-span-full text-center py-8 text-stone-400 text-xs">Belum ada pilihan beans. Tambahkan varian biji kopi pertama.</div>';
                return;
            }
            container.innerHTML = beansData.map(b => {
                const isAvail = b.is_available == 1;
                return `
                <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200/80 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h4 class="font-extrabold text-stone-900 text-sm flex items-center gap-1.5">
                                <i data-lucide="bean" class="w-4 h-4 text-amber-700"></i>
                                <span>${b.name}</span>
                            </h4>
                            <p class="text-xs text-stone-500 mt-0.5">${b.description || '-'}</p>
                        </div>
                        <button onclick="toggleBeanAvailability(${b.id})" class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold transition flex items-center space-x-1 ${isAvail ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-stone-200 text-stone-500 hover:bg-stone-300'}">
                            <span class="w-1.5 h-1.5 rounded-full ${isAvail ? 'bg-emerald-500' : 'bg-stone-400'}"></span>
                            <span>${isAvail ? 'Tersedia' : 'Nonaktif'}</span>
                        </button>
                    </div>
                    <div class="flex items-center justify-between border-t border-stone-100 pt-2">
                        <span class="text-[11px] text-stone-400">${b.product_count || 0} menu memakai</span>
                        <div class="flex items-center space-x-1">
                            <button onclick="editBean(${b.id})" class="p-2 text-stone-500 hover:text-brand-700 hover:bg-stone-50 rounded-lg transition" title="Edit">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteBean(${b.id})" class="p-2 text-stone-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `}).join('');
            lucide.createIcons();
        }

        function openBeanModal(mode = 'create') {
            document.getElementById('modalBean').classList.remove('hidden');
            if (mode === 'create') {
                document.getElementById('modalBeanTitle').innerText = "Tambah Beans Baru";
                document.getElementById('beanInputId').value = "";
                document.getElementById('beanInputName').value = "";
                document.getElementById('beanInputDesc').value = "";
                document.getElementById('beanInputAvailable').checked = true;
            }
        }

        function closeBeanModal() {
            document.getElementById('modalBean').classList.add('hidden');
        }

        function editBean(id) {
            const b = beansData.find(x => x.id == id);
            if (!b) return;
            openBeanModal('edit');
            document.getElementById('modalBeanTitle').innerText = "Edit Beans";
            document.getElementById('beanInputId').value = b.id;
            document.getElementById('beanInputName').value = b.name;
            document.getElementById('beanInputDesc').value = b.description || '';
            document.getElementById('beanInputAvailable').checked = b.is_available == 1;
        }

        async function saveBean(e) {
            e.preventDefault();
            const id = document.getElementById('beanInputId').value;
            const payload = {
                action: id ? 'update' : 'create',
                id: id,
                name: document.getElementById('beanInputName').value.trim(),
                description: document.getElementById('beanInputDesc').value.trim(),
                is_available: document.getElementById('beanInputAvailable').checked ? 1 : 0
            };
            try {
                const res = await fetch('api/beans.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closeBeanModal();
                    showToast(data.message);
                    await loadBeans();
                    await loadProducts();
                } else {
                    showToast(data.message || "Gagal menyimpan");
                }
            } catch (err) {
                showToast("Kesalahan jaringan");
            }
        }

        async function toggleBeanAvailability(id) {
            try {
                const res = await fetch('api/beans.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle_availability', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadBeans();
                    await loadProducts();
                }
            } catch (e) {
                showToast("Gagal mengubah status beans");
            }
        }

        async function deleteBean(id) {
            if (!confirm("Hapus pilihan beans ini? Relasi ke menu ikut terhapus.")) return;
            try {
                const res = await fetch('api/beans.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadBeans();
                    await loadProducts();
                } else {
                    showToast(data.message || "Gagal menghapus");
                }
            } catch (e) {
                showToast("Gagal menghapus beans");
            }
        }

        // 7. MANAJEMEN RUANGAN & MEJA
        async function loadRooms() {
            try {
                const res = await fetch('api/rooms.php');
                const data = await res.json();
                if (data.success) {
                    roomsData = data.rooms;
                    renderRoomsList();
                    populateQrRoomDropdown();
                }
            } catch (err) {
                console.error("Gagal load rooms:", err);
            }
        }

        function renderRoomsList() {
            const container = document.getElementById('roomsListContainer');
            if (!container) return;

            if (roomsData.length === 0) {
                container.innerHTML = `<div class="text-center py-8 text-stone-400 text-xs">Belum ada ruangan yang ditambahkan.</div>`;
                return;
            }

            container.innerHTML = roomsData.map(r => {
                const tables = r.table_details || [];
                const tableBadges = tables.map(t => `
                    <div class="inline-flex items-center space-x-1 bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-semibold px-2.5 py-1 rounded-xl transition">
                        <span>${t.name}</span>
                        <button onclick="deleteTable(${t.id})" class="text-stone-400 hover:text-rose-600 ml-1 p-0.5" title="Hapus Meja">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </div>
                `).join('');

                return `
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs space-y-3">
                        <div class="flex items-center justify-between border-b border-stone-100 pb-2.5">
                            <div class="flex items-center space-x-2">
                                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center">
                                    <i data-lucide="building" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <h4 class="font-extrabold text-stone-900 text-sm sm:text-base">${r.name}</h4>
                                    <p class="text-[11px] text-stone-400">${tables.length} Nomor Meja</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <button onclick="openTableModal(${r.id})" class="px-2.5 py-1 bg-brand-50 text-brand-700 hover:bg-brand-100 font-bold text-xs rounded-lg transition flex items-center space-x-1">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                    <span>Tambah Meja</span>
                                </button>
                                <button onclick="deleteRoom(${r.id})" class="p-1.5 text-stone-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus Ruangan">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            ${tableBadges || '<span class="text-xs text-stone-400 italic">Belum ada meja di ruangan ini.</span>'}
                        </div>
                    </div>
                `;
            }).join('');

            lucide.createIcons();
        }

        function openRoomModal(mode = 'create') {
            document.getElementById('modalRoom').classList.remove('hidden');
            document.getElementById('roomInputId').value = "";
            document.getElementById('roomInputName').value = "";
        }
        function closeRoomModal() {
            document.getElementById('modalRoom').classList.add('hidden');
        }

        async function saveRoom(e) {
            e.preventDefault();
            const payload = {
                action: 'add_room',
                name: document.getElementById('roomInputName').value.trim()
            };
            try {
                const res = await fetch('api/rooms.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closeRoomModal();
                    showToast(data.message);
                    await loadRooms();
                } else {
                    showToast(data.message || "Gagal menambah ruangan");
                }
            } catch (err) {
                showToast("Kesalahan sistem");
            }
        }

        async function deleteRoom(id) {
            if (!confirm("Hapus ruangan ini beserta seluruh nomor meja di dalamnya?")) return;
            try {
                const res = await fetch('api/rooms.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_room', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadRooms();
                }
            } catch (e) {
                showToast("Gagal menghapus");
            }
        }

        function openTableModal(roomId) {
            document.getElementById('modalTable').classList.remove('hidden');
            document.getElementById('tableInputRoomId').value = roomId;
            document.getElementById('tableInputName').value = "";
        }
        function closeTableModal() {
            document.getElementById('modalTable').classList.add('hidden');
        }

        async function saveTable(e) {
            e.preventDefault();
            const payload = {
                action: 'add_table',
                room_id: document.getElementById('tableInputRoomId').value,
                table_name: document.getElementById('tableInputName').value.trim()
            };
            try {
                const res = await fetch('api/rooms.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closeTableModal();
                    showToast(data.message);
                    await loadRooms();
                } else {
                    showToast(data.message || "Gagal menambah meja");
                }
            } catch (err) {
                showToast("Kesalahan sistem");
            }
        }

        async function deleteTable(id) {
            if (!confirm("Hapus nomor meja ini?")) return;
            try {
                const res = await fetch('api/rooms.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_table', id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    await loadRooms();
                }
            } catch (e) {
                showToast("Gagal menghapus meja");
            }
        }

        // 8. LAPORAN FEEDBACK & TIP
        async function loadReports() {
            try {
                const res = await fetch('api/feedback.php');
                const data = await res.json();
                if (!data.success) return;

                const summary = data.summary || {};
                const reviews = data.reviews || [];

                document.getElementById('reportAvgRating').innerText = (summary.avg_rating || 5.0).toFixed(1);
                document.getElementById('reportTotalTips').innerText = `Rp ${Number(summary.total_tips || 0).toLocaleString('id-ID')}`;
                document.getElementById('reportTotalReviewCount').innerText = `Dari ${summary.total_feedbacks || 0} ulasan pelanggan`;

                const completedCount = Number(latestCounts.selesai_total ?? ordersData.filter(o => o.status === 'selesai').length);
                document.getElementById('reportCompletedOrders').innerText = completedCount;

                const container = document.getElementById('reviewsList');
                if (reviews.length === 0) {
                    container.innerHTML = `<div class="text-xs text-stone-400 text-center py-6">Belum ada ulasan dari pelanggan.</div>`;
                    return;
                }

                container.innerHTML = reviews.map(r => {
                    const stars = Array(5).fill(0).map((_, i) => 
                        `<i data-lucide="star" class="w-3.5 h-3.5 ${i < r.rating ? 'fill-amber-400 text-amber-400' : 'text-stone-300'}"></i>`
                    ).join('');

                    return `
                        <div class="bg-stone-50 rounded-xl p-3 border border-stone-200/70 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-1.5">
                                    <span class="font-extrabold text-stone-900">${escapeHtml(r.customer_name)}</span>
                                    <span class="text-[11px] text-stone-400">• ${escapeHtml(r.room)} (${escapeHtml(r.table_no)})</span>
                                </div>
                                <div class="flex items-center space-x-0.5">${stars}</div>
                            </div>
                            ${r.comments ? `<p class="text-stone-700 italic">"${escapeHtml(r.comments)}"</p>` : '<p class="text-stone-400 italic">Tanpa catatan tambahan</p>'}
                            ${r.tip_amount > 0 ? `
                                <div class="inline-flex items-center space-x-1 text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                                    <i data-lucide="heart" class="w-3 h-3 fill-emerald-600"></i>
                                    <span>Tip Barista: Rp ${Number(r.tip_amount).toLocaleString('id-ID')}</span>
                                </div>
                            ` : ''}
                        </div>
                    `;
                }).join('');

                lucide.createIcons();
            } catch (err) {
                console.error("Gagal load reports:", err);
            }
        }

        // 9. QR CODE GENERATOR MEJA
        function populateQrRoomDropdown() {
            const rSelect = document.getElementById('qrRoomSelect');
            rSelect.innerHTML = '<option value="">-- Pilih Ruangan --</option>';
            roomsData.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.name;
                opt.textContent = r.name;
                rSelect.appendChild(opt);
            });
            onQrRoomChange();
        }

        function onQrRoomChange() {
            const rSelect = document.getElementById('qrRoomSelect');
            const tSelect = document.getElementById('qrTableSelect');
            tSelect.innerHTML = '<option value="">-- Pilih Meja --</option>';

            const rObj = roomsData.find(r => r.name === rSelect.value);
            if (rObj && rObj.tables) {
                rObj.tables.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t;
                    opt.textContent = t;
                    tSelect.appendChild(opt);
                });
            }
        }

        function initQrGeneratorDefault() {
            if (roomsData.length > 0) {
                const firstRoom = roomsData[0];
                const firstTable = (firstRoom.tables && firstRoom.tables[0]) || 'Meja 01';
                generateQrCode(firstRoom.name, firstTable);
            } else {
                generateQrCode("Lt. 2 - Open Workspace A", "Meja A-03");
            }
        }

        function generateQrCode(overrideRoom, overrideTable) {
            const rSelectVal = document.getElementById('qrRoomSelect').value;
            const tSelectVal = document.getElementById('qrTableSelect').value;

            const room = overrideRoom || rSelectVal || (roomsData[0] ? roomsData[0].name : "Lt. 2 - Workspace A");
            const table = overrideTable || tSelectVal || "Meja A-01";

            const baseUrl = window.location.origin + window.location.pathname.replace('admin.php', 'index.php');
            const targetUrl = `${baseUrl}?ruangan=${encodeURIComponent(room)}&meja=${encodeURIComponent(table)}`;

            currentQrUrl = targetUrl;
            currentQrRoom = room;
            currentQrTable = table;

            document.getElementById('qrTargetUrl').innerText = targetUrl;

            const qrContainer = document.getElementById('qrcodeCanvas');
            qrContainer.innerHTML = '';
            // QR polos: hitam-putih tanpa branding dan tanpa tulisan
            new QRCode(qrContainer, {
                text: targetUrl,
                width: 220,
                height: 220,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });

            showToast("QR Code berhasil dibuat!");
        }

        // Bangun QR resolusi tinggi (untuk unduhan) memakai library yang sama
        function renderHiResQr(text, size = 1024) {
            return new Promise((resolve) => {
                const holder = document.createElement('div');
                holder.style.position = 'fixed';
                holder.style.left = '-99999px';
                holder.style.top = '0';
                document.body.appendChild(holder);
                new QRCode(holder, {
                    text: text,
                    width: size,
                    height: size,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
                // Beri kesempatan library menyelesaikan render
                setTimeout(() => {
                    const canvas = holder.querySelector('canvas');
                    resolve({ canvas: canvas, holder: holder });
                }, 60);
            });
        }

        function qrSafeName(s) {
            return (s || 'meja').toString().trim().replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'meja';
        }

        async function downloadQr(format = 'png') {
            if (!currentQrUrl) {
                showToast('Buat QR Code terlebih dahulu');
                return;
            }
            try {
                showToast('Menyiapkan unduhan...');
                const { canvas, holder } = await renderHiResQr(currentQrUrl, 1024);
                if (!canvas) { showToast('Gagal membuat QR untuk diunduh'); holder.remove(); return; }

                const pad = 64;
                const out = document.createElement('canvas');
                out.width = 1024 + pad * 2;
                out.height = 1024 + pad * 2;
                const ctx = out.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, out.width, out.height);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(canvas, pad, pad, 1024, 1024);

                const isJpg = format === 'jpeg';
                const mime = isJpg ? 'image/jpeg' : 'image/png';
                const ext = isJpg ? 'jpg' : 'png';
                const fileName = `QR-${qrSafeName(currentQrRoom)}-${qrSafeName(currentQrTable)}.${ext}`;

                const link = document.createElement('a');
                link.href = out.toDataURL(mime, 0.95);
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                link.remove();
                holder.remove();
                showToast(`QR ${ext.toUpperCase()} berhasil diunduh`);
            } catch (e) {
                console.error('Download QR gagal:', e);
                showToast('Gagal mengunduh QR Code');
            }
        }

        async function printQr() {
            if (!currentQrUrl) {
                showToast('Buat QR Code terlebih dahulu');
                return;
            }
            const { canvas, holder } = await renderHiResQr(currentQrUrl, 1024);
            if (!canvas) { showToast('Gagal mencetak QR'); holder.remove(); return; }
            const dataUrl = canvas.toDataURL('image/png');
            const w = window.open('', '_blank');
            if (!w) { showToast('Izinkan pop-up untuk mencetak'); holder.remove(); return; }
            w.document.write(`<html><head><title>QR ${qrSafeName(currentQrRoom)} ${qrSafeName(currentQrTable)}</title>
                <style>
                    @page { margin: 12mm; }
                    body { margin:0; display:flex; align-items:center; justify-content:center; min-height:100vh; background:#fff; }
                    img { width: 120mm; height: 120mm; image-rendering: pixelated; }
                </style></head>
                <body><img src="${dataUrl}" onload="setTimeout(function(){window.focus();window.print();},150)"></body>
            </html>`);
            w.document.close();
            holder.remove();
        }

        // 10. PWA ADMIN + PUSH NOTIFICATION (https://coffee.bmicorp.co.id/admin.php)
        let deferredPwaPrompt = null;
        let swRegistration = null;

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPwaPrompt = e;
            const b1 = document.getElementById('btnInstallPwa');
            if (b1) { b1.classList.remove('hidden'); b1.classList.add('flex'); }
            const b2 = document.getElementById('btnInstallPwaSettings');
            if (b2) b2.classList.remove('hidden');
        });

        async function initPWA() {
            updateNotifPermUI();
            if (!('serviceWorker' in navigator)) {
                setSwStatus('Browser tidak mendukung SW');
                maybeShowNotifPrompt();
                return;
            }
            try {
                swRegistration = await navigator.serviceWorker.register('sw.js', { scope: './' });
                setSwStatus('Aktif (sw.js terdaftar)');
                if (navigator.serviceWorker.controller === null) {
                    // first load, SW will control on next reload
                }
            } catch (e) {
                console.error('SW register gagal:', e);
                // Fallback untuk domain produksi: coba path absolut
                try {
                    swRegistration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
                    setSwStatus('Aktif (root scope)');
                } catch (e2) {
                    setSwStatus('Gagal: ' + (e2.message || e.message));
                }
            }
            // Sinkronkan antrean saat notifikasi sistem diklik
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.addEventListener('message', (event) => {
                    if (event.data && event.data.type === 'REFRESH_ORDERS') {
                        pollOrders();
                    }
                });
            }

            // Daftarkan langganan Web Push (notifikasi tetap muncul walau PWA tertutup)
            updateWebPushStatus();
            if ('PushManager' in window && Notification.permission === 'granted') {
                ensurePushSubscription();
            }
            maybeShowNotifPrompt();
        }

        function setSwStatus(msg) {
            const el = document.getElementById('swStatusText');
            if (el) el.innerText = msg;
        }

        function updateNotifPermUI() {
            const permText = document.getElementById('notifPermText');
            const badge = document.getElementById('pwaStatusBadge');
            const badgeText = document.getElementById('pwaStatusText');
            const btnTxt = document.getElementById('btnRequestNotifText');
            const perm = ('Notification' in window) ? Notification.permission : 'unsupported';
            if (permText) {
                if (perm === 'granted') { permText.innerText = 'Diizinkan ✓'; permText.className = 'font-semibold text-[11px] mt-0.5 text-emerald-700'; }
                else if (perm === 'denied') { permText.innerText = 'Diblokir — aktifkan di setelan browser'; permText.className = 'font-semibold text-[11px] mt-0.5 text-rose-700'; }
                else if (perm === 'unsupported') { permText.innerText = 'Browser tidak mendukung'; permText.className = 'font-semibold text-[11px] mt-0.5 text-stone-500'; }
                else { permText.innerText = 'Belum diminta'; permText.className = 'font-semibold text-[11px] mt-0.5 text-amber-700'; }
            }
            if (badgeText) {
                if (perm === 'granted') badgeText.innerText = 'Notifikasi Aktif';
                else if (perm === 'denied') badgeText.innerText = 'Notifikasi Diblokir';
                else badgeText.innerText = 'Notifikasi Belum Aktif';
            }
            if (btnTxt) btnTxt.innerText = (perm === 'granted') ? 'Izin Sudah Aktif ✓' : 'Aktifkan Izin Notifikasi';
            const hdrBadge = document.getElementById('pushNotifBadge');
            if (hdrBadge) hdrBadge.style.display = (perm === 'granted') ? 'none' : 'block';
        }

        async function requestNotificationPermission(manual = false) {
            if (!('Notification' in window)) {
                showToast('Browser tidak mendukung notifikasi');
                return;
            }
            try {
                const perm = await Notification.requestPermission();
                updateNotifPermUI();
                if (perm === 'granted') {
                    hideNotifPrompt();
                    await ensurePushSubscription();
                    showToast('Push notifikasi PWA aktif!');
                    testPushNotification(true);
                } else if (manual && perm === 'denied') {
                    showToast('Izin diblokir — buka gembok URL > Site settings > Notifications > Allow');
                }
            } catch (e) {
                showToast('Gagal meminta izin notifikasi');
            }
        }

        // ---- WEB PUSH (notifikasi tetap muncul walau PWA tertutup) ----
        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
            return outputArray;
        }

        async function ensurePushSubscription(notify = false) {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                updateWebPushStatus('Tidak didukung browser');
                return null;
            }
            if (!('Notification' in window) || Notification.permission !== 'granted') {
                updateWebPushStatus('Izin notifikasi belum aktif');
                return null;
            }
            try {
                const reg = await navigator.serviceWorker.ready;

                // Ambil kunci VAPID server lebih dulu
                const r = await fetch('api/push.php?action=public_key', { cache: 'no-store' });
                const d = await r.json();
                if (!d.success || !d.public_key) { updateWebPushStatus('Kunci VAPID tidak tersedia'); return null; }
                const serverKey = urlBase64ToUint8Array(d.public_key);

                let sub = await reg.pushManager.getSubscription();

                // Jika kunci VAPID server berubah, subscription lama TIDAK akan pernah
                // bisa dipakai (FCM menolak 403 VapidPkHashMismatch). Buang & daftar ulang.
                if (sub) {
                    const existingKey = sub.options && sub.options.applicationServerKey
                        ? new Uint8Array(sub.options.applicationServerKey) : null;
                    if (existingKey && !sameByteArray(existingKey, serverKey)) {
                        console.warn('Kunci VAPID berubah — mendaftar ulang perangkat.');
                        try { await sub.unsubscribe(); } catch (e) {}
                        sub = null;
                    }
                }

                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: serverKey
                    });
                }

                const res = await fetch('api/push.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'subscribe', subscription: sub })
                });
                const out = await res.json();
                if (out.success) {
                    updateWebPushStatus('Aktif ✓ (' + (out.devices || 1) + ' perangkat)');
                    if (notify) showToast('HP ini terdaftar untuk menerima notifikasi.');
                } else {
                    updateWebPushStatus('Gagal mendaftar');
                }
                return sub;
            } catch (e) {
                console.error('Web Push subscribe gagal:', e);
                updateWebPushStatus('Gagal: ' + (e.message || 'error'));
                return null;
            }
        }

        function sameByteArray(a, b) {
            if (!a || !b || a.length !== b.length) return false;
            for (let i = 0; i < a.length; i++) { if (a[i] !== b[i]) return false; }
            return true;
        }

        // Diagnostik: tampilkan status nyata (izin, perangkat, hasil kirim, kode error).
        async function diagnosePush() {
            await ensurePushSubscription(false);

            const perm = ('Notification' in window) ? Notification.permission : 'unsupported';
            let regInfo = '-';
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                regInfo = sub ? 'Terdaftar di browser' : 'Belum terdaftar di browser';
            } catch (e) { regInfo = 'Error: ' + e.message; }

            let server = null;
            try {
                const r = await fetch('api/push.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'diagnose' })
                });
                server = await r.json();
            } catch (e) {
                server = { success: false, message: e.message };
            }

            const lines = [];
            lines.push('Izin browser: ' + perm.toUpperCase());
            lines.push('Status browser: ' + regInfo);
            if (server && server.success) {
                lines.push('Perangkat di server: ' + server.device_count);
                lines.push('Kunci VAPID: ' + server.vapid_public + ' (' + server.vapid_stored_in + ')');
                if (server.send) {
                    lines.push('Hasil kirim: ' + server.send.sent + ' sukses, ' + server.send.failed + ' gagal');
                }
                if (server.send_details && server.send_details.length) {
                    server.send_details.forEach(d => lines.push('  • HTTP ' + d.code + ': ' + d.meaning));
                }
                if (perm !== 'granted') {
                    lines.push('⚠️ Izin notifikasi BELUM aktif — ini penyebab utama.');
                } else if (server.send && server.send.sent > 0) {
                    lines.push('✅ Server berhasil mengirim. Jika tetap tidak muncul, periksa setelan notifikasi Android/Chrome.');
                }
            } else {
                lines.push('Diagnostik gagal: ' + ((server && server.message) || 'tidak diketahui'));
            }

            showDiagnosticModal(lines);
        }

        function showDiagnosticModal(lines) {
            let modal = document.getElementById('diagModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'diagModal';
                modal.className = 'fixed inset-0 z-[70] bg-black/60 backdrop-blur-xs flex items-center justify-center p-4';
                modal.innerHTML = `
                    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden max-h-[85vh] flex flex-col">
                        <div class="bg-stone-900 px-5 py-4 flex items-center justify-between text-white shrink-0">
                            <h3 class="font-extrabold text-base">Diagnostik Notifikasi</h3>
                            <button onclick="document.getElementById('diagModal').remove()" class="p-1.5 rounded-lg hover:bg-white/10">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <div id="diagBody" class="p-5 space-y-1.5 text-xs text-stone-700 overflow-y-auto"></div>
                        <div class="p-4 border-t border-stone-100 shrink-0">
                            <button onclick="document.getElementById('diagModal').remove()" class="w-full py-2.5 bg-brand-700 text-white font-bold rounded-xl text-sm">Tutup</button>
                        </div>
                    </div>`;
                document.body.appendChild(modal);
            }
            const body = modal.querySelector('#diagBody');
            body.innerHTML = lines.map(l => {
                const cls = l.indexOf('⚠️') === 0 || l.indexOf('✅') === 0 ? 'font-bold text-sm pt-2' : '';
                return `<p class="${cls}">${escapeHtml(l)}</p>`;
            }).join('');
            if (window.lucide) lucide.createIcons();
        }

        function updateWebPushStatus(text) {
            const el = document.getElementById('webPushStatusText');
            if (!el) return;
            if (text) {
                el.innerText = text;
                el.className = 'font-semibold text-[11px] mt-0.5 ' + (text.indexOf('Aktif') !== -1 ? 'text-emerald-700' : 'text-stone-500');
                return;
            }
            el.innerText = 'Memeriksa...';
            refreshWebPushCount();
        }

        async function refreshWebPushCount() {
            try {
                const r = await fetch('api/push.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'devices' })
                });
                const d = await r.json();
                if (d.success) {
                    updateWebPushStatus(d.devices > 0 ? ('Aktif ✓ (' + d.devices + ' perangkat)') : 'Belum ada perangkat');
                }
            } catch (e) { /* diamkan */ }
        }

        async function testServerPush() {
            if (!('Notification' in window) || Notification.permission !== 'granted') {
                showToast('Aktifkan izin notifikasi dulu');
                await requestNotificationPermission(true);
                return;
            }
            showToast('Mendaftarkan perangkat & mengirim uji dari server...');
            await ensurePushSubscription(false);
            try {
                const r = await fetch('api/push.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'test' })
                });
                const d = await r.json();
                let msg = d.message || (d.success ? 'Uji notifikasi server dikirim' : 'Gagal mengirim uji');
                // Tampilkan kode error asli agar mudah didiagnosis
                if (d.result && d.result.details && d.result.details.length) {
                    const det = d.result.details.map(x => 'HTTP ' + x.code + (x.message ? ' — ' + x.message : '')).join('; ');
                    msg += ' [' + det + ']';
                }
                showToast(msg);
            } catch (e) {
                showToast('Gagal mengirim uji notifikasi server');
            }
        }

        function pushViaSW(title, body) {
            const opts = {
                body: body,
                icon: 'icons/icon-192.png',
                badge: 'icons/icon-192.png',
                tag: 'kopor-order-alert',
                renotify: true,
                requireInteraction: true,
                vibrate: [250, 100, 250],
                data: { url: 'admin.php' }
            };
            if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'SHOW_NOTIFICATION', title: title, options: opts });
                return true;
            }
            if (swRegistration && swRegistration.showNotification) {
                swRegistration.showNotification(title, opts);
                return true;
            }
            return false;
        }

        function notifyNewOrder(count, isInitial = false) {
            showOrderPopup(count, isInitial);

            if (isInitial) return; // saat pertama buka cukup pop-up di dalam aplikasi
            if (!('Notification' in window) || Notification.permission !== 'granted') return;
            const ok = pushViaSW(
                `Pesanan Kopi Baru Masuk! (${count})`,
                'Ada pesanan kopi baru dari meja rekan kantor. Buka antrean untuk mulai meracik.'
            );
            if (!ok) {
                try { new Notification('Pesanan Kopi Baru Masuk!', { body: 'Ada pesanan kopi baru di antrean.' }); } catch (e) {}
            }
        }

        // POP-UP PESANAN BARU DI DALAM PWA ADMIN
        function showOrderPopup(count, isInitial = false) {
            const popup = document.getElementById('orderPopup');
            if (!popup) return;

            const titleEl = document.getElementById('orderPopupTitle');
            if (titleEl) titleEl.innerText = 'Pesanan Kopi Baru!';

            const pending = ordersData.filter(o => o.status === 'menunggu' || o.status === 'diterima');
            const total = pending.length || count || 0;

            document.getElementById('orderPopupText').innerText = isInitial
                ? `Ada ${total} pesanan menunggu konfirmasi / diracik saat ini.`
                : `${count} pesanan kopi baru saja masuk.`;
            document.getElementById('orderPopupTime').innerText = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';

            const list = document.getElementById('orderPopupList');
            if (list) {
                const shown = pending.slice(0, 4);
                list.innerHTML = shown.length
                    ? shown.map(o => {
                        const names = (o.items || []).map(i => escapeHtml(i.product_name) + (Number(i.quantity || 1) > 1 ? ` ×${i.quantity}` : '')).join(', ');
                        return `<div class="bg-stone-50 border border-stone-100 rounded-xl px-3 py-2">
                            <div class="text-xs font-bold text-stone-900">${escapeHtml(o.customer_name) || 'Rekan Kantor'} • ${escapeHtml(o.table_no) || '-'}</div>
                            <div class="text-[11px] text-stone-500 truncate">${names || 'Pesanan kopi'}</div>
                        </div>`;
                    }).join('') + (pending.length > 4 ? `<div class="text-[11px] text-stone-400 text-center pt-1">+${pending.length - 4} pesanan lainnya</div>` : '')
                    : '';
            }

            popup.classList.add('kopor-show');
            popup.style.display = 'flex';
            lucide.createIcons();

            // Getarkan HP (bila didukung) agar admin langsung sadar
            try { if (navigator.vibrate) navigator.vibrate([200, 80, 200]); } catch (e) {}
        }

        function dismissOrderPopup() {
            const popup = document.getElementById('orderPopup');
            if (!popup) return;
            popup.style.display = 'none';
            popup.classList.remove('kopor-show');
        }

        function openOrdersFromPopup() {
            dismissOrderPopup();
            switchTab('orders');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // BANNER AJAKAN IZIN NOTIFIKASI (PWA ADMIN)
        function maybeShowNotifPrompt() {
            const banner = document.getElementById('notifPromptBanner');
            if (!banner) return;
            if (!('Notification' in window) || Notification.permission !== 'default') return;
            const dismissedAt = parseInt(localStorage.getItem('kopor_notif_prompt_dismissed') || '0', 10);
            if (dismissedAt && (Date.now() - dismissedAt) < 24 * 60 * 60 * 1000) return; // tunda 24 jam
            banner.style.display = 'flex';
            lucide.createIcons();
        }

        function hideNotifPrompt() {
            const banner = document.getElementById('notifPromptBanner');
            if (banner) banner.style.display = 'none';
        }

        async function acceptNotifPrompt() {
            await requestNotificationPermission(true);
            hideNotifPrompt();
        }

        function dismissNotifPrompt() {
            localStorage.setItem('kopor_notif_prompt_dismissed', String(Date.now()));
            hideNotifPrompt();
        }

        function testPushNotification(silent = false) {
            if (!('Notification' in window)) { showToast('Browser tidak mendukung notifikasi'); return; }
            if (Notification.permission !== 'granted') {
                showToast('Aktifkan izin notifikasi dulu');
                requestNotificationPermission(true);
                return;
            }
            const ok = pushViaSW('Kopor Barista Station ☕', 'Push notification PWA aktif. Pesanan baru akan muncul otomatis di sini (https://coffee.bmicorp.co.id/admin.php).');
            if (!ok) { try { new Notification('Kopor Barista Station', { body: 'Push notification aktif.' }); } catch (e) {} }
            if (!silent) showToast('Notifikasi uji dikirim!');
        }

        async function installPWA() {
            if (deferredPwaPrompt) {
                deferredPwaPrompt.prompt();
                await deferredPwaPrompt.userChoice;
                deferredPwaPrompt = null;
                const b1 = document.getElementById('btnInstallPwa');
                if (b1) { b1.classList.add('hidden'); b1.classList.remove('flex'); }
                const b2 = document.getElementById('btnInstallPwaSettings');
                if (b2) b2.classList.add('hidden');
            } else {
                showToast('Gunakan menu browser: titik tiga > Install / Add to Home Screen (butuh HTTPS: coffee.bmicorp.co.id)');
            }
        }

        // 11. BELANJA BAHAN KOPI + EKSPOR EXCEL / CETAK
        let purchasesData = [];

        function purchaseFilters() {
            return {
                from: document.getElementById('purchFilterFrom').value || '',
                to: document.getElementById('purchFilterTo').value || '',
                category: document.getElementById('purchFilterCategory').value || 'all',
                q: document.getElementById('purchFilterSearch').value.trim() || ''
            };
        }

        function buildPurchasesQuery() {
            const f = purchaseFilters();
            const p = new URLSearchParams();
            if (f.from) p.append('from', f.from);
            if (f.to) p.append('to', f.to);
            if (f.category && f.category !== 'all') p.append('category', f.category);
            if (f.q) p.append('q', f.q);
            const s = p.toString();
            return s ? ('?' + s) : '';
        }

        async function loadPurchases() {
            try {
                const res = await fetch('api/purchases.php' + buildPurchasesQuery());
                const data = await res.json();
                if (!data.success) {
                    showToast(data.message || 'Gagal memuat data belanja');
                    return;
                }
                purchasesData = data.transactions || [];
                const sum = data.summary || {};
                document.getElementById('purchasesThisMonthExpense').innerText = 'Rp ' + Number(sum.this_month_expense || 0).toLocaleString('id-ID');
                document.getElementById('purchasesTotalExpense').innerText = 'Rp ' + Number(sum.total_expense || 0).toLocaleString('id-ID');
                document.getElementById('purchasesTotalCount').innerText = Number(sum.total_transactions || 0).toLocaleString('id-ID');
                renderPurchasesTable();
            } catch (err) {
                console.error('Gagal load purchases:', err);
            }
        }

        function fmtPurchaseQty(q) {
            const n = Number(q || 0);
            return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        }

        function renderPurchasesTable() {
            const tbody = document.getElementById('purchasesTableBody');
            if (!tbody) return;
            if (purchasesData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="p-6 text-center text-stone-400 text-xs">Belum ada transaksi belanja pada filter ini.</td></tr>';
                document.getElementById('purchasesTableFoot').classList.add('hidden');
                return;
            }
            let totalFiltered = 0;
            tbody.innerHTML = purchasesData.map((t, idx) => {
                totalFiltered += parseInt(t.total_price || 0);
                const waktu = formatPurchaseDateTime(t.purchased_at);
                const items = t.items || [];
                const categories = [...new Set(items.map(i => i.category))];

                const itemsHtml = items.map(it => `
                    <div class="flex items-start justify-between gap-2 py-0.5">
                        <span class="text-stone-800 font-semibold">${escapeHtml(it.item_name)}</span>
                        <span class="text-stone-500 whitespace-nowrap text-[11px]">${fmtPurchaseQty(it.quantity)} ${escapeHtml(it.unit)} × Rp ${Number(it.price_per_unit).toLocaleString('id-ID')} = <b class="text-brand-800">Rp ${Number(it.total_price).toLocaleString('id-ID')}</b></span>
                    </div>
                `).join('');

                const catHtml = categories.map(c => `<span class="inline-block mb-1 mr-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-brand-50 text-brand-800 border border-brand-100">${escapeHtml(c)}</span>`).join('');

                return `
                    <tr class="hover:bg-stone-50/80 transition align-top">
                        <td class="p-3 text-center text-stone-400 font-bold">${idx + 1}</td>
                        <td class="p-3 whitespace-nowrap font-semibold text-stone-700">${waktu}</td>
                        <td class="p-3 whitespace-nowrap"><span class="font-mono text-[10px] font-bold text-stone-500 bg-stone-100 px-1.5 py-0.5 rounded">${escapeHtml(t.transaction_code || '-')}</span></td>
                        <td class="p-3 min-w-[260px]">${itemsHtml || '<span class="text-stone-400">-</span>'}</td>
                        <td class="p-3">${catHtml || '-'}</td>
                        <td class="p-3 text-center font-bold">${items.length}</td>
                        <td class="p-3 text-right font-extrabold text-brand-800 whitespace-nowrap">Rp ${Number(t.total_price).toLocaleString('id-ID')}</td>
                        <td class="p-3 text-stone-600 whitespace-nowrap">${escapeHtml(t.purchased_by || '-')}</td>
                        <td class="p-3 text-stone-500 max-w-[180px] truncate" title="${escapeAttr(t.notes || '')}">${escapeHtml(t.notes || '-')}</td>
                        <td class="p-3 text-right whitespace-nowrap">
                            <button onclick="openPurchaseModal('edit', ${t.id})" class="p-1.5 text-stone-600 hover:text-brand-700 hover:bg-stone-100 rounded-lg transition" title="Edit Transaksi"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                            <button onclick="deletePurchase(${t.id})" class="p-1.5 text-stone-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus Transaksi"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
            document.getElementById('purchasesTableFoot').classList.remove('hidden');
            document.getElementById('purchasesFootTotal').innerText = 'Rp ' + totalFiltered.toLocaleString('id-ID');
            lucide.createIcons();
        }

        function formatPurchaseDateTime(s) {
            if (!s) return '-';
            // purchased_at disimpan sebagai waktu lokal (WIB) tanpa zona.
            const d = new Date(String(s).replace(' ', 'T'));
            if (isNaN(d.getTime())) return String(s);
            return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }

        function filterPurchases(e) {
            if (e) e.preventDefault();
            loadPurchases();
        }

        function resetPurchasesFilter() {
            document.getElementById('purchFilterFrom').value = '';
            document.getElementById('purchFilterTo').value = '';
            document.getElementById('purchFilterCategory').value = 'all';
            document.getElementById('purchFilterSearch').value = '';
            loadPurchases();
        }

        const PURCHASE_CATEGORY_OPTIONS = ['Biji Kopi', 'Susu & Dairy', 'Sirup & Pemanis', 'Cup & Packaging', 'Perawatan Mesin', 'Lainnya'];
        const PURCHASE_UNIT_OPTIONS = ['pcs', 'kg', 'gram', 'liter', 'ml', 'botol', 'dus', 'pak'];

        function purchaseItemRowHtml(item = {}) {
            const name = item.item_name || '';
            const category = item.category || 'Biji Kopi';
            const qty = item.quantity ?? 1;
            const unit = item.unit || 'pcs';
            const price = item.price_per_unit ?? 0;
            const total = item.total_price ?? 0;

            return `
                <div class="purchase-item-row bg-white border border-stone-200 rounded-2xl p-3 space-y-2 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="purchase-item-label text-[10px] font-extrabold text-stone-500 uppercase tracking-wider">Barang</span>
                        <button type="button" onclick="removePurchaseItemRow(this)" class="text-[10px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2 py-1 rounded-lg transition flex items-center space-x-1">
                            <i data-lucide="trash-2" class="w-3 h-3"></i><span>Hapus</span>
                        </button>
                    </div>
                    <input type="text" class="p-item-name w-full p-2.5 rounded-xl border border-stone-200 text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-brand-500" placeholder="Nama barang, contoh: Susu UHT 1 Liter" value="${escapeAttr(name)}" required>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-stone-500 mb-0.5">Kategori</label>
                            <select class="p-item-category w-full p-2 rounded-xl border border-stone-200 text-xs bg-stone-50">
                                ${PURCHASE_CATEGORY_OPTIONS.map(c => `<option value="${escapeAttr(c)}" ${c === category ? 'selected' : ''}>${escapeHtml(c)}</option>`).join('')}
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-stone-500 mb-0.5">Jumlah (Qty)</label>
                            <input type="number" class="p-item-qty w-full p-2 rounded-xl border border-stone-200 text-xs" min="0.01" step="0.01" value="${qty}" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-stone-500 mb-0.5">Satuan</label>
                            <select class="p-item-unit w-full p-2 rounded-xl border border-stone-200 text-xs bg-stone-50">
                                ${PURCHASE_UNIT_OPTIONS.map(u => `<option value="${u}" ${u === unit ? 'selected' : ''}>${u}</option>`).join('')}
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-stone-500 mb-0.5">Harga Satuan</label>
                            <input type="number" class="p-item-price w-full p-2 rounded-xl border border-stone-200 text-xs" min="0" step="500" value="${price}" placeholder="0">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-stone-500 mb-0.5">Subtotal</label>
                            <input type="number" class="p-item-total w-full p-2 rounded-xl border border-stone-200 text-xs font-bold bg-brand-50/50" min="0" step="500" value="${total}" placeholder="0">
                        </div>
                    </div>
                </div>
            `;
        }

        function renumberPurchaseRows() {
            document.querySelectorAll('#purchaseItemsContainer .purchase-item-row').forEach((row, idx) => {
                const label = row.querySelector('.purchase-item-label');
                if (label) label.innerText = `Barang #${idx + 1}`;
            });
        }

        function addPurchaseItemRow(item = {}) {
            const container = document.getElementById('purchaseItemsContainer');
            if (!container) return;
            container.insertAdjacentHTML('beforeend', purchaseItemRowHtml(item));
            renumberPurchaseRows();
            calcPurchaseGrandTotal();
            lucide.createIcons();
        }

        function removePurchaseItemRow(btn) {
            const container = document.getElementById('purchaseItemsContainer');
            if (!container) return;
            const rows = container.querySelectorAll('.purchase-item-row');
            if (rows.length <= 1) {
                showToast('Minimal satu barang dalam satu transaksi');
                return;
            }
            const row = btn.closest('.purchase-item-row');
            if (row) row.remove();
            renumberPurchaseRows();
            calcPurchaseGrandTotal();
        }

        function calcPurchaseGrandTotal() {
            let total = 0;
            document.querySelectorAll('#purchaseItemsContainer .purchase-item-row').forEach(row => {
                total += parseFloat(row.querySelector('.p-item-total')?.value || 0) || 0;
            });
            const el = document.getElementById('purchaseGrandTotal');
            if (el) el.innerText = 'Rp ' + Math.round(total).toLocaleString('id-ID');
        }

        // Event delegation: hitung subtotal tiap baris & grand total otomatis.
        document.getElementById('purchaseItemsContainer')?.addEventListener('input', (e) => {
            const row = e.target.closest('.purchase-item-row');
            if (!row) return;
            if (e.target.classList.contains('p-item-qty') || e.target.classList.contains('p-item-price')) {
                const qty = parseFloat(row.querySelector('.p-item-qty').value) || 0;
                const price = parseFloat(row.querySelector('.p-item-price').value) || 0;
                row.querySelector('.p-item-total').value = Math.round(qty * price);
            }
            calcPurchaseGrandTotal();
        });

        function setPurchaseTimeNow() {
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            document.getElementById('purchaseInputTime').value = now.toISOString().slice(0, 16);
        }

        function openPurchaseModal(mode = 'create', id = null) {
            document.getElementById('modalPurchase').classList.remove('hidden');
            const container = document.getElementById('purchaseItemsContainer');
            if (container) container.innerHTML = '';

            if (mode === 'create') {
                document.getElementById('modalPurchaseTitle').innerText = 'Catat Transaksi Belanja Baru';
                document.getElementById('purchaseInputId').value = '';
                document.getElementById('purchaseInputBy').value = 'Barista';
                document.getElementById('purchaseInputNotes').value = '';
                setPurchaseTimeNow();
                addPurchaseItemRow();
            } else {
                const t = purchasesData.find(x => x.id == id);
                if (!t) { document.getElementById('modalPurchase').classList.add('hidden'); return; }
                document.getElementById('modalPurchaseTitle').innerText = 'Edit Transaksi: ' + (t.transaction_code || '');
                document.getElementById('purchaseInputId').value = t.id;
                document.getElementById('purchaseInputBy').value = t.purchased_by || '';
                document.getElementById('purchaseInputNotes').value = t.notes || '';
                document.getElementById('purchaseInputTime').value = String(t.purchased_at || '').replace(' ', 'T').slice(0, 16);

                const items = (t.items && t.items.length) ? t.items : [{}];
                items.forEach(it => addPurchaseItemRow(it));
            }

            renumberPurchaseRows();
            calcPurchaseGrandTotal();
            lucide.createIcons();
        }

        function closePurchaseModal() {
            document.getElementById('modalPurchase').classList.add('hidden');
        }

        async function savePurchase(e) {
            e.preventDefault();
            const id = document.getElementById('purchaseInputId').value;

            const items = [...document.querySelectorAll('#purchaseItemsContainer .purchase-item-row')].map(row => ({
                item_name: row.querySelector('.p-item-name').value.trim(),
                category: row.querySelector('.p-item-category').value,
                quantity: row.querySelector('.p-item-qty').value,
                unit: row.querySelector('.p-item-unit').value,
                price_per_unit: row.querySelector('.p-item-price').value || 0,
                total_price: row.querySelector('.p-item-total').value || 0,
            })).filter(it => it.item_name !== '');

            if (items.length === 0) {
                showToast('Isi minimal satu nama barang');
                return;
            }

            const timeVal = document.getElementById('purchaseInputTime').value;
            const payload = {
                action: id ? 'update' : 'create',
                id: id,
                purchased_at: timeVal ? timeVal.replace('T', ' ') + ':00' : '',
                purchased_by: document.getElementById('purchaseInputBy').value.trim(),
                notes: document.getElementById('purchaseInputNotes').value.trim(),
                items: items
            };

            const btn = document.getElementById('btnSavePurchase');
            btn.disabled = true; btn.innerText = 'Menyimpan...';
            try {
                const res = await fetch('api/purchases.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    closePurchaseModal();
                    showToast(data.message);
                    await loadPurchases();
                } else {
                    showToast(data.message || 'Gagal menyimpan belanja');
                }
            } catch (err) {
                showToast('Kesalahan jaringan');
            } finally {
                btn.disabled = false; btn.innerText = 'Simpan Belanja';
            }
        }

        async function deletePurchase(id) {
            if (!confirm('Hapus seluruh transaksi belanja ini beserta semua barangnya?')) return;
            try {
                const res = await fetch('api/purchases.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: id })
                });
                const data = await res.json();
                if (data.success) { showToast(data.message); await loadPurchases(); }
                else { showToast(data.message || 'Gagal menghapus'); }
            } catch (e) { showToast('Gagal menghapus'); }
        }

        function exportPurchasesExcel() {
            window.open('api/purchases.php?export=excel' + buildPurchasesQuery().replace('?', '&'), '_blank');
            showToast('Mengunduh laporan Excel (.xls)...');
        }

        function printPurchases() {
            const rows = purchasesData.map((t, idx) => {
                const waktu = formatPurchaseDateTime(t.purchased_at);
                const items = t.items || [];
                const itemHtml = items.map(it =>
                    `<div>${escapeHtml(it.item_name)} — <b>${fmtPurchaseQty(it.quantity)} ${escapeHtml(it.unit)}</b> × Rp ${Number(it.price_per_unit).toLocaleString('id-ID')}</div>`
                ).join('');
                return `<tr>
                    <td style="border:1px solid #999;padding:6px;text-align:center;">${idx + 1}</td>
                    <td style="border:1px solid #999;padding:6px;"><small>${escapeHtml(t.transaction_code || '-')}</small><br>${waktu}</td>
                    <td style="border:1px solid #999;padding:6px;">${itemHtml}</td>
                    <td style="border:1px solid #999;padding:6px;text-align:right;">Rp ${Number(t.total_price).toLocaleString('id-ID')}</td>
                    <td style="border:1px solid #999;padding:6px;">${escapeHtml(t.purchased_by || '-')}</td>
                    <td style="border:1px solid #999;padding:6px;">${escapeHtml(t.notes || '-')}</td>
                </tr>`;
            }).join('');
            const total = purchasesData.reduce((a, t) => a + parseInt(t.total_price || 0), 0);
            const w = window.open('', '_blank');
            w.document.write(`<html><head><title>Laporan Belanja Kopor</title></head><body style="font-family:Arial,sans-serif;">
                <h2>LAPORAN BELANJA BAHAN KOPOR</h2>
                <p>Dicetak: ${new Date().toLocaleString('id-ID')} • ${purchasesData.length} transaksi • Total: Rp ${total.toLocaleString('id-ID')}</p>
                <table style="border-collapse:collapse;width:100%;font-size:12px;">
                <tr><th style="border:1px solid #999;padding:6px;">No</th><th style="border:1px solid #999;padding:6px;">Kode / Waktu</th><th style="border:1px solid #999;padding:6px;">Barang</th><th style="border:1px solid #999;padding:6px;">Total</th><th style="border:1px solid #999;padding:6px;">Pembeli</th><th style="border:1px solid #999;padding:6px;">Catatan</th></tr>
                ${rows || '<tr><td colspan="6" style="padding:20px;text-align:center;">Tidak ada data</td></tr>'}
                </table>
                <script>window.print();<\/script>
            </body></html>`);
            w.document.close();
        }

        // 12. AUTH ADMIN (login gate, logout, ganti kredensial)
        async function logoutAdmin() {
            if (!confirm("Logout dari dashboard admin?")) return;
            try {
                await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'logout' })
                });
            } catch (e) {}
            window.location.reload();
        }

        async function saveCredentials(e) {
            e.preventDefault();
            const payload = {
                action: 'change_credentials',
                new_username: document.getElementById('credUsername').value.trim(),
                current_password: document.getElementById('credCurrent').value,
                new_password: document.getElementById('credNew').value
            };
            if (!payload.new_username && !payload.new_password) {
                showToast("Isi username baru atau password baru dulu");
                return;
            }
            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    document.getElementById('credUsername').value = '';
                    document.getElementById('credCurrent').value = '';
                    document.getElementById('credNew').value = '';
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    showToast(data.message || "Gagal menyimpan kredensial");
                }
            } catch (err) {
                showToast("Kesalahan jaringan");
            }
        }

        // Global: bila sesi berakhir di tengah pemakaian, arahkan ke login
        const _origFetch = window.fetch.bind(window);
        window.fetch = async (...args) => {
            const res = await _origFetch(...args);
            try {
                const ct = res.headers.get('content-type') || '';
                if (res.status === 401 && ct.includes('application/json')) {
                    const clone = res.clone();
                    const data = await clone.json();
                    if (data.need_login) {
                        showToast("Sesi berakhir. Silakan login ulang.");
                        setTimeout(() => window.location.reload(), 1200);
                    }
                }
            } catch (e) {}
            return res;
        };

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMsg').innerText = msg;
            toast.classList.remove('opacity-0', 'pointer-events-none');
            setTimeout(() => {
                toast.classList.add('opacity-0', 'pointer-events-none');
            }, 3000);
        }

        function escapeQuotes(str) {
            return (str || '').replace(/'/g, "\\'");
        }
    </script>

    <?php endif; ?>
</body>
</html>
