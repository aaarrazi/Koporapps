<?php
// index.php - Customer Portal Kopor (Kopi Kantor)
$ruangan = $_GET['ruangan'] ?? '';
$meja = $_GET['meja'] ?? '';
$orderCode = $_GET['order_code'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Kopor - Kopi Kantor</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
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
        @keyframes pulse-slow {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.85; transform: scale(1.03); }
        }
        .animate-pulse-slow {
            animation: pulse-slow 2.5s infinite ease-in-out;
        }
        @keyframes bell-ring {
            0%, 100% { transform: rotate(0); }
            10%, 30%, 50% { transform: rotate(-12deg); }
            20%, 40%, 60% { transform: rotate(12deg); }
            70% { transform: rotate(0); }
        }
        .animate-bell-ring {
            animation: bell-ring 1.2s infinite ease-in-out;
            transform-origin: top center;
        }
        @keyframes reminder-flash {
            0%, 100% { box-shadow: 0 0 0 0 rgba(244, 63, 94, 0); }
            50% { box-shadow: 0 0 0 4px rgba(244, 63, 94, 0.35); }
        }
        .tracker-reminder-flash {
            animation: reminder-flash 0.9s ease-in-out 2;
        }
        @media (prefers-reduced-motion: reduce) {
            .animate-bell-ring, .animate-pulse-slow, .tracker-reminder-flash { animation: none !important; }
        }
    </style>
</head>
<body class="bg-[#faf7f2] text-stone-800 antialiased min-h-screen flex flex-col pb-24 select-none">

    <!-- Top App Bar -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200/80 shadow-xs">
        <div class="max-w-md mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div id="custLogoContainer" class="w-10 h-10 rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 text-white flex items-center justify-center shadow-md shadow-brand-700/20 overflow-hidden">
                    <i data-lucide="coffee" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex items-center space-x-1.5">
                        <h1 class="text-lg font-extrabold tracking-tight text-brand-dark" id="custBrandName">KOPOR</h1>
                        <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded-full uppercase" id="custBrandTagline">Kopi Kantor</span>
                    </div>
                    <p class="text-[11px] text-stone-500 font-medium" id="custBrandSubtitle">Layanan Kopi Meja Kerja</p>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                <button id="btnActiveTracking" onclick="openTrackingModal()" class="hidden relative p-2 rounded-xl bg-brand-50 text-brand-700 border border-brand-200 hover:bg-brand-100 transition">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                    <span class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full animate-ping"></span>
                    <span class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
                </button>
                <button onclick="openLocationModal()" class="flex items-center space-x-1.5 px-3 py-1.5 rounded-full bg-stone-100 text-stone-700 hover:bg-stone-200 transition text-xs font-semibold">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-brand-600"></i>
                    <span id="badgeTable">Pilih Meja</span>
                </button>
            </div>
        </div>

        <!-- Banner Barista Sedang di Luar / Nonaktif -->
        <div id="baristaOfflineBanner" class="hidden bg-gradient-to-r from-rose-600 to-amber-600 text-white px-4 py-2.5 shadow-sm">
            <div class="max-w-md mx-auto flex items-center space-x-2.5 text-xs font-bold">
                <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                    <i data-lucide="coffee" class="w-3.5 h-3.5 text-white"></i>
                </div>
                <div class="flex-1">
                    <div class="font-extrabold uppercase text-[11px] tracking-wide text-amber-200" id="offlineBannerTitle">Barista Sedang di Luar / Tidak Masuk</div>
                    <p class="text-[11px] font-normal text-white/90 leading-tight mt-0.5" id="offlineBannerMsg">Pemesanan kopi sementara ditutup.</p>
                </div>
            </div>
        </div>

        <!-- Banner Lokasi Aktif -->
        <div id="locationBanner" class="bg-gradient-to-r from-brand-800 to-stone-900 text-white text-xs px-4 py-2">
            <div class="max-w-md mx-auto flex items-center justify-between">
                <div class="flex items-center space-x-2 truncate">
                    <i data-lucide="navigation" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
                    <span class="truncate">
                        <strong id="bannerRoom"><?= htmlspecialchars($ruangan ?: 'Belum diset') ?></strong> • 
                        <span id="bannerTable"><?= htmlspecialchars($meja ?: 'Belum diset') ?></span>
                    </span>
                </div>
                <button onclick="openLocationModal()" class="text-amber-300 font-bold hover:underline shrink-0 text-[11px] ml-2">Ubah Meja</button>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-md mx-auto w-full px-4 pt-4 flex-1">
        
        <!-- Welcome Hero Card -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-800 to-stone-900 p-5 text-white shadow-xl shadow-brand-900/10 mb-5">
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-amber-500/15 rounded-full blur-xl pointer-events-none"></div>
            <div class="relative z-10">
                <span class="inline-flex items-center space-x-1 bg-white/15 backdrop-blur-md px-2.5 py-1 rounded-full text-[11px] font-semibold text-amber-200 mb-2">
                    <i data-lucide="sparkles" class="w-3 h-3"></i>
                    <span id="heroBadge">Freshly Brewed for Your Focus</span>
                </span>
                <h2 class="text-xl font-extrabold leading-tight" id="heroAppName">Pesan Kopi Lewat KOPOR, Langsung diantar ke Meja!</h2>
                <p class="text-xs text-stone-300 mt-1 leading-relaxed" id="heroAppDesc">Racikan kopi barista kantor untuk menemani fokus dan produktivitas kerja Anda.</p>
            </div>
        </div>

        <!-- Search & Filter Kategori -->
        <div class="space-y-3 mb-5">
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="searchInput" oninput="filterProducts()" placeholder="Cari nama kopi, rasa, atau bahan..." 
                       class="w-full pl-10 pr-4 py-2.5 rounded-2xl bg-white border border-stone-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-2xs">
            </div>

            <!-- Categories Horizontal Scroll -->
            <div id="categoryContainer" class="flex items-center space-x-2 overflow-x-auto no-scrollbar py-1">
                <button onclick="selectCategory('all')" data-category="all" class="category-pill active shrink-0 px-4 py-1.5 rounded-full text-xs font-semibold bg-brand-700 text-white shadow-sm transition">
                    Semua Menu
                </button>
            </div>
        </div>

        <!-- Section Title & Count -->
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-bold text-stone-900 uppercase tracking-wider flex items-center space-x-1.5">
                <span id="menuSectionTitle">Daftar Menu Kopi</span>
                <span id="productCount" class="text-[11px] font-normal text-stone-500 bg-stone-100 px-2 py-0.5 rounded-full">0 menu</span>
            </h3>
        </div>

        <!-- Product Grid (2 kolom, nyaman di mobile) -->
        <div id="productGrid" class="grid grid-cols-2 gap-3 pb-6">
            <div class="bg-white rounded-2xl border border-stone-100 shadow-xs overflow-hidden animate-pulse">
                <div class="w-full aspect-[4/3] bg-stone-200"></div>
                <div class="p-2.5 space-y-2">
                    <div class="h-3 bg-stone-200 rounded w-1/2"></div>
                    <div class="h-3.5 bg-stone-200 rounded w-3/4"></div>
                    <div class="h-8 bg-stone-200 rounded-xl w-full"></div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-stone-100 shadow-xs overflow-hidden animate-pulse">
                <div class="w-full aspect-[4/3] bg-stone-200"></div>
                <div class="p-2.5 space-y-2">
                    <div class="h-3 bg-stone-200 rounded w-1/2"></div>
                    <div class="h-3.5 bg-stone-200 rounded w-3/4"></div>
                    <div class="h-8 bg-stone-200 rounded-xl w-full"></div>
                </div>
            </div>
        </div>

    </main>

    <!-- Floating Tracking Bar (Jika ada order aktif) -->
    <div id="floatingTracker" class="hidden fixed bottom-4 left-4 right-4 max-w-md mx-auto z-40">
        <div onclick="openTrackingModal()" class="cursor-pointer bg-stone-950 text-white p-3.5 rounded-2xl shadow-2xl flex items-center justify-between border border-stone-800 hover:bg-stone-900 transition transform active:scale-98">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0" id="floatTrackerIcon">
                    <i data-lucide="cup-soda" class="w-5 h-5 animate-bounce"></i>
                </div>
                <div class="truncate">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-xs font-bold text-amber-400 uppercase tracking-wider" id="floatStatusText">Sedang Diproses</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" id="floatStatusDot"></span>
                    </div>
                    <p class="text-xs text-stone-300 font-medium truncate" id="floatOrderInfo">Kopi Susu Gula Aren...</p>
                </div>
            </div>
            <div class="flex items-center space-x-1 text-xs text-amber-300 font-semibold shrink-0">
                <span>Pantau</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Pilih Lokasi Meja & Ruangan -->
    <div id="modalLocation" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="map-pin" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-stone-900 text-base" id="locationModalTitle">Lokasi Meja Pemesan</h3>
                        <p class="text-xs text-stone-500" id="locationModalDesc">Agar barista mengantar kopi tepat ke meja Anda</p>
                    </div>
                </div>
                <button onclick="closeLocationModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Pilih Ruangan</label>
                    <select id="selectRoom" onchange="onRoomChanged()" class="w-full p-3 rounded-xl border border-stone-200 text-sm focus:ring-2 focus:ring-brand-500 bg-stone-50 font-medium">
                        <option value="">-- Pilih Ruangan Kantor --</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Pilih Nomor Meja</label>
                    <select id="selectTable" class="w-full p-3 rounded-xl border border-stone-200 text-sm focus:ring-2 focus:ring-brand-500 bg-stone-50 font-medium">
                        <option value="">-- Pilih Meja --</option>
                    </select>
                </div>

                <div class="pt-1">
                    <div class="text-[11px] text-stone-400 flex items-center space-x-1">
                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                        <span id="locationHint">Jika Anda memindai QR code di meja, data ini otomatis terisi.</span>
                    </div>
                </div>

                <button onclick="saveLocation()" class="w-full py-3 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-brand-700/20">
                    Gunakan Lokasi Ini
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 2: Kustomisasi Pesanan -->
    <div id="modalCustomize" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-start justify-between">
                <div class="flex items-center space-x-3">
                    <img id="customProductImg" src="" alt="Kopi" class="w-14 h-14 rounded-2xl object-cover border border-stone-100 shadow-xs">
                    <div>
                        <h3 id="customProductName" class="font-extrabold text-stone-900 text-base leading-tight">Nama Kopi</h3>
                        <p class="text-xs text-stone-500 mt-0.5" id="customizeModalDesc">Pilihan kustomisasi racikan barista</p>
                    </div>
                </div>
                <button onclick="closeCustomizeModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-4 pt-1">
                
                <!-- 1. Suhu: Hot / Ice -->
                <div id="temperatureGroup">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                        <span>Pilihan Suhu Minuman</span>
                        <span class="text-[10px] text-brand-600 font-semibold bg-brand-50 px-2 py-0.5 rounded-full">Wajib</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label id="optIceLabel" class="cursor-pointer border-2 border-brand-600 bg-brand-50/50 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-brand-800 transition">
                            <input type="radio" name="custom_temperature" value="ice" checked class="hidden" onchange="updateCustomUI()">
                            <i data-lucide="snowflake" class="w-4 h-4 text-sky-500"></i>
                            <span>Dingin (Ice)</span>
                        </label>
                        <label id="optHotLabel" class="cursor-pointer border-2 border-stone-200 hover:border-stone-300 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-stone-700 transition">
                            <input type="radio" name="custom_temperature" value="hot" class="hidden" onchange="updateCustomUI()">
                            <i data-lucide="flame" class="w-4 h-4 text-amber-500"></i>
                            <span>Panas (Hot)</span>
                        </label>
                    </div>
                </div>

                <!-- 2. Tingkat Kemanisan -->
                <div id="sweetnessGroup">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                        <span>Tingkat Kemanisan (Sweetness)</span>
                        <span class="text-[10px] text-brand-600 font-semibold bg-brand-50 px-2 py-0.5 rounded-full">Pilihan</span>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer sweetness-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition">
                            <input type="radio" name="custom_sweetness" value="no_sugar" class="hidden" onchange="updateCustomUI()">
                            <div>Tanpa Gula</div>
                            <div class="text-[10px] text-stone-400 font-normal">0%</div>
                        </label>
                        <label class="cursor-pointer sweetness-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition">
                            <input type="radio" name="custom_sweetness" value="less_sugar" class="hidden" onchange="updateCustomUI()">
                            <div>Less Sugar</div>
                            <div class="text-[10px] text-stone-400 font-normal">50%</div>
                        </label>
                        <label class="cursor-pointer sweetness-opt border-2 border-brand-600 bg-brand-50/50 rounded-xl p-2.5 text-center text-xs font-bold text-brand-800 transition">
                            <input type="radio" name="custom_sweetness" value="normal" checked class="hidden" onchange="updateCustomUI()">
                            <div>Normal</div>
                            <div class="text-[10px] text-stone-400 font-normal">100%</div>
                        </label>
                    </div>
                </div>

                <!-- 3. Jumlah Shot Espresso -->
                <div id="shotGroup">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                        <span>Jumlah Shot Espresso</span>
                        <span class="text-[10px] text-stone-500 font-normal">Kekuatan Kopi</span>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer shot-opt border-2 border-brand-600 bg-brand-50/50 rounded-xl p-2.5 text-center text-xs font-bold text-brand-800 transition">
                            <input type="radio" name="custom_shot" value="one_shot" checked class="hidden" onchange="updateCustomUI()">
                            <div>1 Shot</div>
                            <div class="text-[10px] text-stone-400 font-normal">Standar</div>
                        </label>
                        <label class="cursor-pointer shot-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition">
                            <input type="radio" name="custom_shot" value="double_shot" class="hidden" onchange="updateCustomUI()">
                            <div>2 Shots</div>
                            <div class="text-[10px] text-stone-400 font-normal">Strong</div>
                        </label>
                        <label class="cursor-pointer shot-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition">
                            <input type="radio" name="custom_shot" value="triple_shot" class="hidden" onchange="updateCustomUI()">
                            <div>3 Shots</div>
                            <div class="text-[10px] text-stone-400 font-normal">Extra</div>
                        </label>
                    </div>
                </div>

                <!-- 4. Pilihan Beans / Biji Kopi -->
                <div id="beanGroup">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                        <span>Pilihan Beans Kopi</span>
                        <span class="text-[10px] text-brand-600 font-semibold bg-brand-50 px-2 py-0.5 rounded-full">Biji Pilihan</span>
                    </label>
                    <div id="beanOptionsContainer" class="grid grid-cols-1 gap-2">
                        <!-- Populated via JS renderBeanOptions() -->
                    </div>
                </div>

                <!-- 5. Jumlah Pesanan (Kuantitas) -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                        <span>Jumlah Pesanan</span>
                        <span class="text-[10px] text-brand-600 font-semibold bg-brand-50 px-2 py-0.5 rounded-full">Berapa Cup?</span>
                    </label>
                    <div class="flex items-center justify-between gap-3 bg-stone-50 border border-stone-200 rounded-2xl p-2.5">
                        <button type="button" onclick="changeOrderQty(-1)" class="w-10 h-10 rounded-xl bg-white border border-stone-200 hover:bg-stone-100 active:scale-95 text-stone-700 flex items-center justify-center transition shadow-xs" aria-label="Kurangi jumlah">
                            <i data-lucide="minus" class="w-5 h-5"></i>
                        </button>
                        <div class="text-center min-w-[90px]">
                            <div class="text-2xl font-extrabold text-stone-900 leading-none"><span id="customQtyValue">1</span></div>
                            <div class="text-[10px] font-semibold text-stone-500 mt-1">cup / gelas</div>
                        </div>
                        <button type="button" onclick="changeOrderQty(1)" class="w-10 h-10 rounded-xl bg-brand-700 hover:bg-brand-800 active:scale-95 text-white flex items-center justify-center transition shadow-xs" aria-label="Tambah jumlah">
                            <i data-lucide="plus" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <p class="text-[10px] text-stone-400 mt-1">Maksimal 50 cup per pesanan.</p>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Catatan Tambahan untuk Barista (Opsional)</label>
                    <input type="text" id="customNotes" placeholder="Misal: Es sedikit saja ya mas..." 
                           class="w-full px-3 py-2.5 text-xs rounded-xl border border-stone-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

            </div>

            <button onclick="goToConfirmation()" class="w-full py-3.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-brand-700/25 flex items-center justify-center space-x-2">
                <span>Lanjut Pesan</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <!-- MODAL 3: Konfirmasi Pesanan -->
    <div id="modalConfirm" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-stone-900 text-base">Konfirmasi Pesanan</h3>
                        <p class="text-xs text-stone-500" id="confirmModalDesc">Periksa detail pesanan Anda</p>
                    </div>
                </div>
                <button onclick="closeConfirmModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Ringkasan Pesanan -->
            <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200/80 space-y-3">
                <div class="border-b border-stone-200 pb-2.5">
                    <h4 id="confProductName" class="font-extrabold text-stone-900 text-sm">Nama Kopi</h4>
                    <div id="confCustomBadges" class="flex flex-wrap gap-1.5 mt-1.5"></div>
                    <p id="confNotes" class="text-[11px] text-stone-500 mt-1 italic"></p>
                </div>

                <div class="text-xs space-y-1 text-stone-600">
                    <div class="flex justify-between">
                        <span>Tujuan Pengantaran:</span>
                        <strong id="confLocation" class="text-stone-900 text-right">-</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Jumlah Pesanan:</span>
                        <strong id="confQuantity" class="text-brand-700 text-right">1 cup</strong>
                    </div>
                </div>
            </div>

            <!-- Input Wajib: Nama Pemesan -->
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1.5">
                    Nama Pemesan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i data-lucide="user" class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="inputCustomerName" placeholder="Tuliskan nama Anda (contoh: Budi)" 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-stone-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 font-semibold text-stone-800">
                </div>
                <p class="text-[11px] text-stone-400 mt-1" id="confirmNameHint">Nama ini akan dipanggil barista saat kopi diantar ke meja.</p>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-2 pt-2">
                <button id="btnSubmitOrder" onclick="submitOrder()" class="w-full py-3.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-brand-700/25 flex items-center justify-center space-x-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Konfirmasi Pesanan</span>
                </button>
                <button onclick="backToCustomize()" class="w-full py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">
                    Ubah Pesanan
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 4: Pelacakan Status Pesanan (Live Tracking) -->
    <div id="modalTracking" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
            
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-brand-100 text-brand-700 flex items-center justify-center">
                        <i data-lucide="activity" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-stone-900 text-base" id="trackingModalTitle">Status Pesanan Kopi</h3>
                        <p class="text-xs text-stone-500" id="trackOrderCode">KPR-...</p>
                    </div>
                </div>
                <button onclick="closeTrackingModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Live Status Animation Card -->
            <div id="trackHeroCard" class="rounded-2xl p-5 text-center bg-gradient-to-br from-brand-50 to-amber-100/60 border border-brand-200">
                <div id="trackStatusIcon" class="w-14 h-14 mx-auto rounded-full bg-white shadow-md flex items-center justify-center text-brand-700 mb-2.5 animate-pulse-slow">
                    <i data-lucide="coffee" class="w-7 h-7"></i>
                </div>
                <h4 id="trackStatusTitle" class="text-base font-extrabold text-stone-900">Pesanan Diterima</h4>
                <p id="trackStatusSubtitle" class="text-xs text-stone-600 mt-1">Barista sedang melihat antrean kopi Anda</p>
                <div class="inline-flex items-center space-x-1.5 mt-2.5 px-3 py-1 bg-white/80 rounded-full text-[11px] font-semibold text-stone-600 border border-brand-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Live Auto-Update Aktif</span>
                </div>
            </div>

            <!-- Pengingat: barista belum konfirmasi > 2 menit -->
            <div id="trackReminder" class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-3.5 flex items-start space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i data-lucide="bell-ring" class="w-4 h-4 animate-bell-ring"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-rose-800" id="trackReminderTitle">Barista Belum Mengonfirmasi Pesanan</p>
                    <p class="text-[11px] text-rose-700 leading-snug mt-0.5" id="trackReminderDesc">Pesanan Anda sudah lebih dari 2 menit menunggu konfirmasi.</p>
                    <p class="text-[10px] font-bold text-rose-600 mt-1" id="trackReminderTimer">Sudah menunggu 2 menit</p>
                    <p class="hidden text-[10px] font-bold text-rose-700 mt-1 bg-rose-100 rounded-lg px-2 py-1" id="trackReminderLate"></p>
                </div>
            </div>

            <!-- Stepper Progress Bar -->
            <div class="py-2 px-1">
                <div class="relative flex items-center justify-between">
                    <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-1 bg-stone-200 -z-0">
                        <div id="trackProgressBar" class="h-full bg-brand-600 transition-all duration-500" style="width: 10%;"></div>
                    </div>

                    <div class="flex flex-col items-center relative z-10">
                        <div id="stepDot1" class="w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow">
                            <i data-lucide="inbox" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-stone-800 mt-1.5">Diterima</span>
                    </div>

                    <div class="flex flex-col items-center relative z-10">
                        <div id="stepDot2" class="w-8 h-8 rounded-full flex items-center justify-center bg-stone-200 text-stone-500 text-xs font-bold ring-4 ring-white shadow">
                            <i data-lucide="flame" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-stone-400 mt-1.5">Diproses</span>
                    </div>

                    <div class="flex flex-col items-center relative z-10">
                        <div id="stepDot3" class="w-8 h-8 rounded-full flex items-center justify-center bg-stone-200 text-stone-500 text-xs font-bold ring-4 ring-white shadow">
                            <i data-lucide="truck" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-stone-400 mt-1.5">Diantar</span>
                    </div>

                    <div class="flex flex-col items-center relative z-10">
                        <div id="stepDot4" class="w-8 h-8 rounded-full flex items-center justify-center bg-stone-200 text-stone-500 text-xs font-bold ring-4 ring-white shadow">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold text-stone-400 mt-1.5">Selesai</span>
                    </div>
                </div>
            </div>

            <!-- Detail Pesanan -->
            <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200 text-xs space-y-2">
                <div class="flex justify-between text-stone-500">
                    <span>Pemesan:</span>
                    <strong class="text-stone-800" id="trackCustomerName">-</strong>
                </div>
                <div class="flex justify-between text-stone-500">
                    <span>Lokasi:</span>
                    <strong class="text-stone-800" id="trackLocation">-</strong>
                </div>
                <div class="border-t border-stone-200 pt-2 flex justify-between font-extrabold text-stone-900">
                    <span id="trackItemName">-</span>
                    <span class="text-brand-700 font-bold">Kopor</span>
                </div>
                <div id="trackCustomBadges" class="flex flex-wrap gap-1 pt-1"></div>
            </div>

            <!-- Tip Barista sambil memantau pesanan -->
            <div id="trackTipSection" class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-rose-50/40 p-4 space-y-3">
                <div class="flex items-start space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i data-lucide="heart" class="w-4.5 h-4.5 fill-rose-500 text-rose-500"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-sm font-extrabold text-stone-900" id="trackTipTitle">Dukung Barista Kita ☕</h4>
                        <p class="text-[11px] text-stone-600 leading-snug mt-0.5" id="trackTipCaption">Sambil menunggu kopi, Anda bisa memberi tip untuk barista dengan scan QRIS di bawah.</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5" id="trackTipButtons"></div>

                <div id="trackQrisBox" class="hidden bg-white p-3 rounded-xl border border-amber-200 text-center space-y-2">
                    <p class="text-[11px] text-stone-600 font-medium" id="trackTipQrisHint">Scan QRIS Barista di bawah via GoPay/OVO/Dana/BCA:</p>
                    <div class="inline-block p-2 bg-white rounded-lg shadow-xs border border-stone-200">
                        <img id="trackQrisImg" src="" alt="QRIS Barista" class="w-32 h-32 mx-auto object-contain">
                    </div>
                    <div>
                        <button type="button" onclick="downloadQris('trackQrisImg', 'qris-tip-kopor.png')" class="inline-flex items-center space-x-1.5 text-[11px] font-bold text-brand-700 bg-white border border-brand-200 hover:bg-brand-50 rounded-lg px-2.5 py-1.5 transition">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Unduh QRIS</span>
                        </button>
                    </div>
                    <div class="text-[10px] text-stone-500" id="trackTipTeamName">Kopor Barista Team</div>
                    <button type="button" id="btnTrackPayTip" onclick="submitTrackingTip()" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-md shadow-emerald-600/25 flex items-center justify-center space-x-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="badge-check" class="w-4 h-4"></i>
                        <span id="btnTrackPayTipLabel">Saya Sudah Bayar Tip</span>
                    </button>
                </div>

                <p id="trackTipThanks" class="hidden text-[11px] text-emerald-800 font-semibold bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-2"></p>
            </div>

            <!-- Tombol Berikan Feedback -->
            <div id="trackFeedbackBtnContainer" class="hidden">
                <button onclick="openFeedbackModal()" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-emerald-600/25 flex items-center justify-center space-x-2">
                    <i data-lucide="star" class="w-4 h-4 fill-amber-300 text-amber-300"></i>
                    <span>Kopi Sampai! Beri Penilaian & Tip</span>
                </button>
            </div>

            <!-- Pembatalan oleh customer (hanya saat menunggu/diterima) -->
            <div id="trackCancelBtnContainer" class="hidden">
                <button onclick="openCancelModal()" class="w-full py-2.5 bg-white hover:bg-rose-50 text-rose-700 font-bold rounded-xl text-xs transition border border-rose-200 flex items-center justify-center space-x-1.5">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                    <span>Batalkan Pesanan</span>
                </button>
            </div>
            <div id="trackCancelledBox" class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800"></div>

            <button onclick="closeTrackingModal()" class="w-full py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">
                Tutup Jendela Pelacakan
            </button>
        </div>
    </div>

    <!-- MODAL: Batalkan Pesanan + Alasan -->
    <div id="modalCancel" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex hidden items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4">
            <div class="flex items-center space-x-2">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-stone-900 text-base">Batalkan Pesanan?</h3>
                    <p class="text-xs text-stone-500">Tulis alasan pembatalan agar barista tahu.</p>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1">Alasan pembatalan (wajib)</label>
                <textarea id="cancelReasonInput" rows="3" placeholder="Contoh: salah pilih menu, salah meja, berubah pikiran..." class="w-full p-3 rounded-xl border border-stone-200 text-xs focus:ring-2 focus:ring-rose-400 focus:outline-none"></textarea>
            </div>
            <div class="flex gap-2">
                <button onclick="closeCancelModal()" class="flex-1 py-2.5 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold rounded-xl text-xs transition">Kembali</button>
                <button onclick="submitCancelOrder()" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition">Ya, Batalkan</button>
            </div>
        </div>
    </div>

    <!-- MODAL: Pemberitahuan Pembatalan (wajib dikonfirmasi pelanggan) -->
    <div id="modalCancelNotice" class="fixed inset-0 z-[60] bg-black/60 backdrop-blur-xs flex hidden items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4">
            <div class="flex items-center space-x-2">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-stone-900 text-base" id="cancelNoticeTitle">Pesanan Dibatalkan</h3>
                    <p class="text-xs text-stone-500 font-mono" id="cancelNoticeCode">KPR-...</p>
                </div>
            </div>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 space-y-1">
                <p><strong>Alasan:</strong> <span id="cancelNoticeReason">-</span></p>
                <p class="opacity-70">Dibatalkan oleh: <span id="cancelNoticeBy">-</span></p>
            </div>
            <button onclick="acknowledgeCancelledOrder()" class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-sm transition">Saya Mengerti, Tutup</button>
        </div>
    </div>

    <!-- MODAL 5: Post-Order (Penilaian & Tipping Dinamis) -->
    <div id="modalFeedback" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
        <div class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl p-6 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
            
            <div class="text-center space-y-1">
                <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 mx-auto flex items-center justify-center">
                    <i data-lucide="sparkles" class="w-6 h-6"></i>
                </div>
                <h3 class="font-extrabold text-stone-900 text-lg" id="feedbackTitle">Bagaimana Rasa Kopinya?</h3>
                <p class="text-xs text-stone-500" id="feedbackDesc">Penilaian Anda sangat berharga bagi barista kantor kami</p>
            </div>

            <!-- Rating Bintang 1-5 -->
            <div class="py-2 text-center">
                <div class="flex justify-center items-center space-x-2" id="starRatingContainer">
                    <button type="button" onclick="setRating(1)" class="star-btn p-1 text-stone-300 hover:text-amber-400 transition" data-star="1"><i data-lucide="star" class="w-8 h-8 fill-current"></i></button>
                    <button type="button" onclick="setRating(2)" class="star-btn p-1 text-stone-300 hover:text-amber-400 transition" data-star="2"><i data-lucide="star" class="w-8 h-8 fill-current"></i></button>
                    <button type="button" onclick="setRating(3)" class="star-btn p-1 text-stone-300 hover:text-amber-400 transition" data-star="3"><i data-lucide="star" class="w-8 h-8 fill-current"></i></button>
                    <button type="button" onclick="setRating(4)" class="star-btn p-1 text-stone-300 hover:text-amber-400 transition" data-star="4"><i data-lucide="star" class="w-8 h-8 fill-current"></i></button>
                    <button type="button" onclick="setRating(5)" class="star-btn p-1 text-amber-400 transition" data-star="5"><i data-lucide="star" class="w-8 h-8 fill-current"></i></button>
                </div>
                <span id="ratingLabel" class="text-xs font-bold text-amber-700 mt-1 block">5 - Sempurna & Mantap!</span>
            </div>

            <!-- Input Kritik & Saran -->
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1">Kritik & Saran</label>
                <textarea id="feedbackComments" rows="2" placeholder="Tuliskan pengalaman atau saran rasa kopi..." 
                          class="w-full p-3 rounded-xl border border-stone-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <!-- Fitur Tipping Dinamis -->
            <div id="tippingWrapper" class="border-t border-stone-100 pt-3">
                <label class="block text-xs font-bold text-stone-700 mb-1.5 flex items-center justify-between">
                    <span class="flex items-center space-x-1">
                        <i data-lucide="heart" class="w-3.5 h-3.5 text-rose-500 fill-rose-500"></i>
                        <span id="tipLabel">Beri Tip Barista (Opsional)</span>
                    </span>
                    <span class="text-[10px] text-stone-400">QRIS E-Wallet</span>
                </label>

                <div class="flex flex-wrap gap-1.5 mb-2.5" id="dynamicTipButtons"></div>

                <div id="qrisContainer" class="bg-stone-50 p-3 rounded-xl border border-stone-200 text-center space-y-2">
                    <p class="text-[11px] text-stone-600 font-medium" id="tipQrisHint">Scan QRIS Barista di bawah via GoPay/OVO/Dana/BCA:</p>
                    <div class="inline-block p-2 bg-white rounded-lg shadow-xs border border-stone-200">
                        <img id="qrisBarcodeImg" src="" alt="QRIS Barista" class="w-32 h-32 mx-auto object-contain">
                    </div>
                    <div>
                        <button type="button" id="btnDownloadQris" onclick="downloadQris()" class="inline-flex items-center space-x-1.5 text-[11px] font-bold text-brand-700 bg-white border border-brand-200 hover:bg-brand-50 rounded-lg px-2.5 py-1.5 transition">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Unduh QRIS</span>
                        </button>
                    </div>
                    <div class="text-[10px] text-stone-500" id="tipTeamName">Kopor Barista Team</div>
                    <p class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 rounded-lg px-2 py-1" id="tipAutoNote">Setelah transaksi tip berhasil, pesanan otomatis ditandai SELESAI.</p>
                </div>
            </div>

            <button type="button" id="btnSubmitFeedback" onclick="submitFeedback()" class="w-full py-3.5 bg-brand-700 hover:bg-brand-800 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-brand-700/25 disabled:opacity-50 disabled:cursor-not-allowed">
                Kirim Ulasan & Selesai
            </button>

            <button type="button" id="btnPayTip" onclick="submitFeedback()" class="hidden w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-emerald-600/25 items-center justify-center space-x-2">
                <i data-lucide="badge-check" class="w-4 h-4"></i>
                <span>Saya Sudah Bayar Tip — Selesaikan</span>
            </button>

            <p id="tipWaitNote" class="hidden text-center text-[11px] text-amber-700 font-semibold bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                Pesanan akan otomatis ditandai SELESAI setelah pembayaran tip. Tekan tombol hijau di atas setelah Anda selesai membayar QRIS.
            </p>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-stone-900 text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow-2xl opacity-0 pointer-events-none transition-all duration-300 flex items-center space-x-2">
        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
        <span id="toastMsg">Pesan</span>
    </div>

    <!-- Scripts -->
    <script>
        let currentRoom = "<?= addslashes($ruangan) ?>";
        let currentTable = "<?= addslashes($meja) ?>";
        let activeOrderCode = "<?= addslashes($orderCode) ?>" || localStorage.getItem('kopor_active_order_code') || '';
        let activeOrderId = localStorage.getItem('kopor_active_order_id') || 0;
        let productsData = [];
        let categoriesData = [];
        let beansData = [];
        let roomsData = [];
        let appSettings = {};
        let selectedCategory = 'all';

        let selectedProduct = null;
        let currentCustomization = {
            temperature: 'ice',
            sweetness: 'normal',
            espresso_shot: 'one_shot',
            bean: '',
            notes: '',
            quantity: 1
        };

        let currentRating = 5;
        let currentTip = 0;
        let trackingInterval = null;
        let cancelNoticeShownFor = null;
        let trackTip = 0;
        let trackTipSubmitting = false;
        let trackTipTotal = 0;
        let lastReminderTick = 0;

        document.addEventListener('DOMContentLoaded', async () => {
            lucide.createIcons();
            initLocationData();
            await loadSettings();
            await loadRooms();
            await loadProducts();

            const savedName = localStorage.getItem('kopor_customer_name');
            if (savedName) {
                document.getElementById('inputCustomerName').value = savedName;
            }

            if (activeOrderCode) {
                startOrderTracking(activeOrderCode);
            }
        });

        // 1. SETTINGS & BRANDING
        // 1A. Teks/deskripsi halaman customer (dapat diedit admin di menu Tampilan & Branding)
        const CTX_DEFAULTS = {
            brand_subtitle: 'Layanan Kopi Meja Kerja',
            hero_badge: 'Freshly Brewed for Your Focus',
            hero_title: 'Pesan Kopi Tanpa Antre, Diantar ke Meja!',
            menu_section_title: 'Daftar Menu Kopi',
            menu_search_placeholder: 'Cari nama kopi, rasa, atau bahan...',
            product_default_desc: 'Pilihan racikan kopi segar dari barista kantor.',
            menu_empty_title: 'Menu Tidak Ditemukan',
            menu_empty_desc: 'Coba gunakan kata kunci lain.',
            location_modal_title: 'Lokasi Meja Pemesan',
            location_modal_desc: 'Agar barista mengantar kopi tepat ke meja Anda',
            location_hint: 'Jika Anda memindai QR code di meja, data ini otomatis terisi.',
            customize_modal_desc: 'Pilihan kustomisasi racikan barista',
            confirm_modal_desc: 'Periksa detail pesanan Anda',
            confirm_name_hint: 'Nama ini akan dipanggil barista saat kopi diantar ke meja.',
            tracking_modal_title: 'Status Pesanan Kopi',
            status_menunggu_title: 'Menunggu Konfirmasi Barista',
            status_menunggu_desc: 'Pesanan Anda sedang menunggu dikonfirmasi oleh barista. Mohon tunggu sebentar ya.',
            status_diterima_title: 'Pesanan Diterima Barista',
            status_diterima_desc: 'Pesanan masuk antrean barista kantor.',
            status_diproses_title: 'Kopi Sedang Diracik',
            status_diproses_desc: 'Barista sedang meracik kopi pesanan Anda.',
            status_diantar_title: 'Kopi Sedang Diantar!',
            status_diantar_desc: 'Kopi sudah siap dan dibawa menuju meja Anda.',
            status_selesai_title: 'Kopi Telah Sampai!',
            status_selesai_desc: 'Selamat menikmati kopi kantor! Semoga harimu menyenangkan.',
            track_tip_title: 'Dukung Barista Kita ☕',
            track_tip_caption: 'Sambil menunggu kopi, Anda bisa memberi tip untuk barista dengan scan QRIS di bawah. Apresiasi Anda sangat berarti!',
            track_tip_pay_button: 'Saya Sudah Bayar Tip',
            track_tip_thanks: 'Terima kasih! Tip Anda sudah tercatat untuk barista kami.',
            wait_reminder_title: 'Barista Belum Mengonfirmasi Pesanan',
            wait_reminder_desc: 'Pesanan Anda sudah lebih dari 2 menit menunggu konfirmasi. Mohon tunggu, barista akan segera merespons.',
            wait_reminder_late: 'Sudah lebih dari 5 menit. Jika mendesak, silakan hubungi barista langsung.',
            wait_reminder_toast: 'Pesanan Anda belum dikonfirmasi barista. Mohon tunggu sebentar ya.',
            wait_reminder_notif_title: 'Pesanan Menunggu Konfirmasi',
            wait_reminder_notif_body: 'Barista belum mengonfirmasi pesanan Anda. Ketuk untuk memantau pesanan.',
            feedback_title: 'Bagaimana Rasa Kopinya?',
            feedback_desc: 'Penilaian Anda sangat berharga bagi barista kantor kami',
            tip_label: 'Beri Tip Barista (Opsional)',
            tip_qris_hint: 'Scan QRIS Barista di bawah via GoPay/OVO/Dana/BCA:',
            tip_team_name: 'Kopor Barista Team',
            tip_auto_note: 'Setelah transaksi tip berhasil, pesanan otomatis ditandai SELESAI.',
            offline_banner_title: 'Barista Sedang di Luar / Tidak Masuk'
        };
        let CTX = Object.assign({}, CTX_DEFAULTS);

        function ctxVal(key) {
            const v = CTX[key];
            return (v === undefined || v === null || v === '') ? (CTX_DEFAULTS[key] || '') : v;
        }
        function interpolateText(s) {
            return String(s == null ? '' : s)
                .replace(/\{app_name\}/g, appSettings.app_name || 'KOPOR')
                .replace(/\{table\}/g, currentTable || 'meja Anda');
        }
        function setCtxText(id, val) {
            const el = document.getElementById(id);
            if (el) el.innerText = val;
        }
        function applyCustomerTexts() {
            setCtxText('custBrandSubtitle', ctxVal('brand_subtitle'));
            setCtxText('heroBadge', ctxVal('hero_badge'));
            setCtxText('heroAppName', interpolateText(ctxVal('hero_title')));
            setCtxText('menuSectionTitle', ctxVal('menu_section_title'));
            const si = document.getElementById('searchInput');
            if (si) si.placeholder = ctxVal('menu_search_placeholder');
            setCtxText('locationModalTitle', ctxVal('location_modal_title'));
            setCtxText('locationModalDesc', ctxVal('location_modal_desc'));
            setCtxText('locationHint', ctxVal('location_hint'));
            setCtxText('customizeModalDesc', ctxVal('customize_modal_desc'));
            setCtxText('confirmModalDesc', ctxVal('confirm_modal_desc'));
            setCtxText('confirmNameHint', ctxVal('confirm_name_hint'));
            setCtxText('trackingModalTitle', ctxVal('tracking_modal_title'));
            setCtxText('feedbackTitle', ctxVal('feedback_title'));
            setCtxText('feedbackDesc', ctxVal('feedback_desc'));
            setCtxText('tipLabel', ctxVal('tip_label'));
            setCtxText('tipQrisHint', ctxVal('tip_qris_hint'));
            setCtxText('tipTeamName', ctxVal('tip_team_name'));
            setCtxText('tipAutoNote', ctxVal('tip_auto_note'));
            setCtxText('trackTipTitle', ctxVal('track_tip_title'));
            setCtxText('trackTipCaption', ctxVal('track_tip_caption'));
            setCtxText('trackTipQrisHint', ctxVal('tip_qris_hint'));
            setCtxText('trackTipTeamName', ctxVal('tip_team_name'));
            setCtxText('btnTrackPayTipLabel', ctxVal('track_tip_pay_button'));
            setCtxText('trackReminderTitle', ctxVal('wait_reminder_title'));
            setCtxText('trackReminderDesc', ctxVal('wait_reminder_desc'));
            setCtxText('trackReminderLate', ctxVal('wait_reminder_late'));
            setCtxText('offlineBannerTitle', ctxVal('offline_banner_title'));
        }

        async function loadSettings() {
            try {
                const res = await fetch('api/settings.php');
                const data = await res.json();
                if (data.success && data.settings) {
                    appSettings = data.settings;
                    applySettingsUI();
                }
            } catch (e) {
                console.error("Gagal load settings:", e);
            }
        }

        function applySettingsUI() {
            const name = appSettings.app_name || 'KOPOR';
            const tagline = appSettings.app_tagline || 'Kopi Kantor';
            const desc = appSettings.app_description || 'Racikan kopi barista kantor untuk menemani fokus dan produktivitas kerja Anda.';

            CTX = Object.assign({}, CTX_DEFAULTS, appSettings.customer_texts || {});

            document.getElementById('custBrandName').innerText = name;
            document.getElementById('custBrandTagline').innerText = tagline;
            document.getElementById('heroAppDesc').innerText = desc;
            document.title = `${name} - ${tagline}`;

            applyCustomerTexts();

            if (appSettings.app_logo_url) {
                document.getElementById('custLogoContainer').innerHTML = `<img src="${appSettings.app_logo_url}" class="w-full h-full object-cover">`;
            }

            // Status Barista
            const offBanner = document.getElementById('baristaOfflineBanner');
            const offMsg = document.getElementById('offlineBannerMsg');
            if (appSettings.barista_status === 'nonaktif') {
                offBanner.classList.remove('hidden');
                offMsg.innerText = appSettings.barista_offline_message || 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.';
            } else {
                offBanner.classList.add('hidden');
            }

            // Tipping
            const tipWrap = document.getElementById('tippingWrapper');
            const trackTipSection = document.getElementById('trackTipSection');
            if (appSettings.tip_enabled == 0) {
                tipWrap.classList.add('hidden');
                if (trackTipSection) trackTipSection.classList.add('hidden');
            } else {
                tipWrap.classList.remove('hidden');
                if (trackTipSection) trackTipSection.classList.remove('hidden');
                renderTipButtons();
                renderTrackingTipButtons();
            }

            lucide.createIcons();
        }

        function renderTipButtons() {
            const container = document.getElementById('dynamicTipButtons');
            const opts = appSettings.tip_options || [2000, 5000, 10000];
            const qrisImg = document.getElementById('qrisBarcodeImg');
            qrisImg.src = appSettings.qris_image_url || 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=KOPOR';

            currentTip = 0;

            let html = `
                <button type="button" onclick="selectTip(0)" class="tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 bg-stone-50" data-tip="0">Tidak Dulu</button>
            `;

            opts.forEach((amount, idx) => {
                const isFirst = false;
                html += `
                    <button type="button" onclick="selectTip(${amount})" class="tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 transition" data-tip="${amount}">
                        Rp ${Number(amount).toLocaleString('id-ID')}
                    </button>
                `;
            });

            container.innerHTML = html;
            selectTip(0);
        }

        function selectTip(amount) {
            currentTip = amount;
            document.querySelectorAll('.tip-btn').forEach(b => {
                const a = parseInt(b.getAttribute('data-tip'));
                if (a === amount) {
                    b.className = "tip-btn border-2 border-brand-600 bg-brand-50 rounded-xl px-3 py-1.5 text-xs font-bold text-brand-800 transition";
                } else {
                    b.className = "tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 transition";
                }
            });

            const qrisContainer = document.getElementById('qrisContainer');
            if (amount > 0) {
                qrisContainer.classList.remove('hidden');
            } else {
                qrisContainer.classList.add('hidden');
            }

            // Revisi: jika customer memilih nominal tip, tombol "Kirim Ulasan & Selesai"
            // tidak bisa diklik karena pesanan otomatis selesai setelah pembayaran tip.
            const btnSubmit = document.getElementById('btnSubmitFeedback');
            const btnPayTip = document.getElementById('btnPayTip');
            const waitNote = document.getElementById('tipWaitNote');
            if (btnSubmit && btnPayTip && waitNote) {
                if (amount > 0) {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
                    btnPayTip.classList.remove('hidden');
                    btnPayTip.classList.add('flex');
                    waitNote.classList.remove('hidden');
                } else {
                    btnSubmit.disabled = false;
                    btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
                    btnPayTip.classList.add('hidden');
                    btnPayTip.classList.remove('flex');
                    waitNote.classList.add('hidden');
                }
            }
        }

        // 1C. TIP DARI HALAMAN PANTAU PESANAN
        function renderTrackingTipButtons() {
            const container = document.getElementById('trackTipButtons');
            if (!container) return;
            const opts = appSettings.tip_options || [2000, 5000, 10000];
            const qrisImg = document.getElementById('trackQrisImg');
            if (qrisImg) {
                qrisImg.src = appSettings.qris_image_url || 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=KOPOR';
            }

            let html = `<button type="button" onclick="selectTrackTip(0)" class="track-tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 bg-white" data-tip="0">Tidak Dulu</button>`;
            opts.forEach((amount) => {
                html += `<button type="button" onclick="selectTrackTip(${amount})" class="track-tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 bg-white transition" data-tip="${amount}">Rp ${Number(amount).toLocaleString('id-ID')}</button>`;
            });
            container.innerHTML = html;
            selectTrackTip(0);
        }

        function selectTrackTip(amount) {
            trackTip = amount;
            document.querySelectorAll('.track-tip-btn').forEach(b => {
                const a = parseInt(b.getAttribute('data-tip'));
                if (a === amount) {
                    b.className = "track-tip-btn border-2 border-rose-500 bg-rose-50 rounded-xl px-3 py-1.5 text-xs font-bold text-rose-700 transition";
                } else {
                    b.className = "track-tip-btn border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-bold text-stone-600 bg-white transition";
                }
            });
            const box = document.getElementById('trackQrisBox');
            if (box) {
                if (amount > 0) box.classList.remove('hidden');
                else box.classList.add('hidden');
            }
            lucide.createIcons();
        }

        async function submitTrackingTip() {
            if (trackTipSubmitting) return;
            if (!activeOrderId) { showToast('Pesanan tidak ditemukan'); return; }
            if (trackTip <= 0) { showToast('Pilih nominal tip terlebih dahulu'); return; }

            const btn = document.getElementById('btnTrackPayTip');
            const oldHtml = btn ? btn.innerHTML : '';
            trackTipSubmitting = true;
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i><span>Menyimpan tip...</span>`;
                lucide.createIcons();
            }

            try {
                const res = await fetch('api/feedback.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: activeOrderId, tip_only: true, tip_amount: trackTip })
                });
                const data = await res.json();
                if (data.success) {
                    trackTipTotal = Number(data.tip_total || (trackTipTotal + trackTip));
                    const thanks = document.getElementById('trackTipThanks');
                    if (thanks) {
                        thanks.innerText = ctxVal('track_tip_thanks') + ' Total tip: Rp ' + Number(trackTipTotal).toLocaleString('id-ID');
                        thanks.classList.remove('hidden');
                    }
                    showToast(data.message || 'Tip berhasil dikirim. Terima kasih!');
                    selectTrackTip(0);
                    if (navigator.vibrate) { try { navigator.vibrate([80, 60, 80]); } catch (e) {} }
                } else {
                    showToast(data.message || 'Gagal mengirim tip');
                }
            } catch (e) {
                console.error('Tip gagal:', e);
                showToast('Gagal mengirim tip. Periksa koneksi.');
            } finally {
                trackTipSubmitting = false;
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = oldHtml;
                    lucide.createIcons();
                }
            }
        }

        // 1D. PENGINGAT BERULANG BILA BARISTA BELUM KONFIRMASI > 2 MENIT
        function parseSqlDateUTC(s) {
            if (!s) return new Date();
            let t = String(s).trim().replace(' ', 'T');
            if (!/[zZ]|[+-]\d\d:?\d\d$/.test(t)) t += 'Z';
            const d = new Date(t);
            return isNaN(d.getTime()) ? new Date() : d;
        }

        function formatElapsed(sec) {
            sec = Math.max(0, Math.floor(sec));
            const m = Math.floor(sec / 60);
            const r = sec % 60;
            if (m <= 0) return r + ' detik';
            return m + ' menit' + (r > 0 ? ' ' + r + ' detik' : '');
        }

        function handleWaitingReminder(o) {
            const reminder = document.getElementById('trackReminder');
            if (!reminder) return;

            if (o.status !== 'menunggu') {
                reminder.classList.add('hidden');
                lastReminderTick = 0;
                const icon = document.getElementById('floatTrackerIcon');
                const dot = document.getElementById('floatStatusDot');
                if (icon) icon.className = 'w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0';
                if (dot) dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-400';
                return;
            }

            const created = parseSqlDateUTC(o.created_at);
            const elapsed = Math.max(0, Math.floor((Date.now() - created.getTime()) / 1000));

            if (elapsed < 120) {
                reminder.classList.add('hidden');
                lastReminderTick = 0;
                return;
            }

            // Tampilkan kartu pengingat
            reminder.classList.remove('hidden');
            const timer = document.getElementById('trackReminderTimer');
            if (timer) timer.innerText = 'Sudah menunggu ' + formatElapsed(elapsed);
            const late = document.getElementById('trackReminderLate');
            if (late) {
                if (elapsed >= 300) {
                    late.innerText = ctxVal('wait_reminder_late');
                    late.classList.remove('hidden');
                } else {
                    late.classList.add('hidden');
                }
            }

            // Status di floating tracker jadi peringatan
            const floatStatus = document.getElementById('floatStatusText');
            const floatInfo = document.getElementById('floatOrderInfo');
            const icon = document.getElementById('floatTrackerIcon');
            const dot = document.getElementById('floatStatusDot');
            if (floatStatus) floatStatus.innerText = ctxVal('status_menunggu_title');
            if (o.items && o.items.length > 0 && floatInfo) {
                floatInfo.innerText = `${o.items[0].product_name} • ${o.table_no} • ${formatElapsed(elapsed)}`;
            }
            if (icon) icon.className = 'w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center shrink-0';
            if (dot) dot.className = 'w-1.5 h-1.5 rounded-full bg-rose-400 animate-pulse';

            // "Spam" pengingat tiap 30 detik
            const now = Date.now();
            if (now - lastReminderTick >= 30000) {
                lastReminderTick = now;
                spamWaitingReminder(elapsed);
            }
        }

        function spamWaitingReminder(elapsed) {
            const msg = ctxVal('wait_reminder_toast') + ' (' + formatElapsed(elapsed) + ')';
            showToast(msg);

            // Getarkan HP (bila didukung)
            if (navigator.vibrate) {
                try { navigator.vibrate([200, 100, 200, 100, 400]); } catch (e) {}
            }

            // Kilatkan floating tracker agar terlihat
            const tracker = document.getElementById('floatingTracker');
            if (tracker && !tracker.classList.contains('hidden')) {
                tracker.classList.remove('tracker-reminder-flash');
                void tracker.offsetWidth;
                tracker.classList.add('tracker-reminder-flash');
            }

            // Notifikasi browser bila halaman sedang tidak dilihat
            if (document.hidden && ('Notification' in window) && Notification.permission === 'granted') {
                try {
                    const n = new Notification(ctxVal('wait_reminder_notif_title'), {
                        body: ctxVal('wait_reminder_notif_body'),
                        icon: 'icons/icon-192.png',
                        tag: 'kopor-wait-' + (activeOrderCode || 'order'),
                        renotify: true
                    });
                    n.onclick = function () { window.focus(); try { n.close(); } catch (e) {} };
                } catch (e) {
                    // Chrome Android melarang Notification() dari halaman; abaikan.
                }
            }
        }

        // 2. LOKASI MEJA & RUANGAN
        function initLocationData() {
            if (!currentRoom || !currentTable) {
                const savedRoom = localStorage.getItem('kopor_room');
                const savedTable = localStorage.getItem('kopor_table');
                if (savedRoom && savedTable) {
                    currentRoom = savedRoom;
                    currentTable = savedTable;
                }
            } else {
                localStorage.setItem('kopor_room', currentRoom);
                localStorage.setItem('kopor_table', currentTable);
            }
            updateLocationUI();
        }

        function updateLocationUI() {
            const badge = document.getElementById('badgeTable');
            const bRoom = document.getElementById('bannerRoom');
            const bTable = document.getElementById('bannerTable');

            if (currentRoom && currentTable) {
                badge.innerText = `${currentTable}`;
                bRoom.innerText = currentRoom;
                bTable.innerText = currentTable;
            } else {
                badge.innerText = 'Pilih Meja';
                bRoom.innerText = 'Belum Dipilih';
                bTable.innerText = 'Silakan pilih lokasi Anda';
            }
        }

        async function loadRooms() {
            try {
                const res = await fetch('api/rooms.php');
                const data = await res.json();
                if (data.success) {
                    roomsData = data.rooms;
                    const selectRoom = document.getElementById('selectRoom');
                    selectRoom.innerHTML = '<option value="">-- Pilih Ruangan Kantor --</option>';
                    roomsData.forEach(r => {
                        const opt = document.createElement('option');
                        opt.value = r.name;
                        opt.textContent = r.name;
                        if (r.name === currentRoom) opt.selected = true;
                        selectRoom.appendChild(opt);
                    });
                    onRoomChanged();
                }
            } catch (err) {
                console.error("Gagal load rooms:", err);
            }
        }

        function onRoomChanged() {
            const selectRoom = document.getElementById('selectRoom');
            const selectTable = document.getElementById('selectTable');
            const selectedRoomName = selectRoom.value;

            selectTable.innerHTML = '<option value="">-- Pilih Meja --</option>';
            if (!selectedRoomName) return;

            const roomObj = roomsData.find(r => r.name === selectedRoomName);
            if (roomObj && roomObj.tables) {
                roomObj.tables.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t;
                    opt.textContent = t;
                    if (t === currentTable) opt.selected = true;
                    selectTable.appendChild(opt);
                });
            }
        }

        function openLocationModal() {
            document.getElementById('modalLocation').classList.remove('hidden');
        }
        function closeLocationModal() {
            document.getElementById('modalLocation').classList.add('hidden');
        }

        function saveLocation() {
            const r = document.getElementById('selectRoom').value;
            const t = document.getElementById('selectTable').value;
            if (!r || !t) {
                showToast("Pilih ruangan dan meja terlebih dahulu!");
                return;
            }
            currentRoom = r;
            currentTable = t;
            localStorage.setItem('kopor_room', currentRoom);
            localStorage.setItem('kopor_table', currentTable);
            updateLocationUI();
            closeLocationModal();
            showToast(`Lokasi disetel: ${currentTable}`);
        }

        // 3. KATALOG PRODUK
        async function loadProducts() {
            try {
                const res = await fetch('api/products.php');
                const data = await res.json();
                if (data.success) {
                    productsData = data.products;
                    categoriesData = data.categories;
                    if (data.beans) beansData = data.beans;
                    renderCategories();
                    renderProducts();
                }
            } catch (err) {
                console.error("Gagal load produk:", err);
            }
        }

        function renderCategories() {
            const container = document.getElementById('categoryContainer');
            container.innerHTML = `
                <button onclick="selectCategory('all')" data-category="all" class="category-pill ${selectedCategory === 'all' ? 'active bg-brand-700 text-white' : 'bg-white text-stone-700 border border-stone-200'} shrink-0 px-4 py-1.5 rounded-full text-xs font-semibold shadow-xs transition">
                    Semua Menu
                </button>
            `;
            categoriesData.forEach(cat => {
                const isActive = selectedCategory === cat.slug;
                const btn = document.createElement('button');
                btn.onclick = () => selectCategory(cat.slug);
                btn.className = `category-pill ${isActive ? 'active bg-brand-700 text-white' : 'bg-white text-stone-700 border border-stone-200'} shrink-0 px-4 py-1.5 rounded-full text-xs font-semibold shadow-xs transition`;
                btn.innerText = cat.name;
                container.appendChild(btn);
            });
        }

        function selectCategory(catSlug) {
            selectedCategory = catSlug;
            renderCategories();
            filterProducts();
        }

        function filterProducts() {
            const keyword = document.getElementById('searchInput').value.toLowerCase().trim();
            const filtered = productsData.filter(p => {
                const matchCategory = selectedCategory === 'all' || p.category_slug === selectedCategory;
                const matchKeyword = !keyword || 
                                     p.name.toLowerCase().includes(keyword) || 
                                     (p.description && p.description.toLowerCase().includes(keyword));
                return matchCategory && matchKeyword;
            });
            renderProducts(filtered);
        }

        function renderProducts(list = productsData) {
            const grid = document.getElementById('productGrid');
            document.getElementById('productCount').innerText = `${list.length} menu`;

            if (list.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-2 bg-white rounded-2xl p-8 text-center border border-stone-200/80">
                        <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="coffee" class="w-6 h-6"></i>
                        </div>
                        <h4 class="font-bold text-stone-800 text-sm">${ctxVal('menu_empty_title')}</h4>
                        <p class="text-xs text-stone-500 mt-1">${ctxVal('menu_empty_desc')}</p>
                    </div>
                `;
                lucide.createIcons();
                return;
            }

            const isBaristaOffline = appSettings.barista_status === 'nonaktif';

            grid.innerHTML = list.map(p => {
                const isAvail = p.is_available == 1;

                let ctaButton = '';
                if (isBaristaOffline) {
                    ctaButton = `
                        <button disabled class="w-full py-2 rounded-xl bg-stone-200 text-stone-400 text-[11px] font-bold cursor-not-allowed">
                            Barista di Luar
                        </button>
                    `;
                } else if (!isAvail) {
                    ctaButton = `
                        <button disabled class="w-full py-2 rounded-xl bg-rose-100 text-rose-500 text-[11px] font-bold cursor-not-allowed flex items-center justify-center space-x-1">
                            <i data-lucide="slash" class="w-3.5 h-3.5"></i>
                            <span>Habis</span>
                        </button>
                    `;
                } else {
                    ctaButton = `
                        <button onclick="openCustomizeModal(${p.id})" class="w-full py-2 rounded-xl bg-brand-700 hover:bg-brand-800 active:scale-95 text-white text-[11px] font-bold transition shadow-xs flex items-center justify-center space-x-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Pesan</span>
                        </button>
                    `;
                }

                return `
                    <div class="bg-white rounded-2xl border ${isAvail ? 'border-stone-200/80 hover:border-brand-300' : 'border-stone-200 bg-stone-50/50'} shadow-xs flex flex-col overflow-hidden transition group relative">
                        <div class="relative w-full aspect-[4/3] overflow-hidden bg-stone-100">
                            <img src="${p.image_url}" alt="${p.name}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300 ${isAvail ? '' : 'grayscale opacity-50'}">
                            ${!isAvail ? `
                                <div class="absolute inset-0 bg-stone-900/45 flex items-center justify-center p-1">
                                    <span class="bg-rose-600 text-white text-[10px] font-extrabold px-2 py-1 rounded-md uppercase tracking-wider shadow">
                                        Habis
                                    </span>
                                </div>
                            ` : ''}
                            ${isAvail && p.can_ice == 1 && p.can_hot == 1 ? `
                                <span class="absolute top-1.5 right-1.5 text-[9px] font-bold text-sky-700 bg-white/90 backdrop-blur px-1.5 py-0.5 rounded-md shadow-xs">Ice/Hot</span>
                            ` : ''}
                        </div>

                        <div class="p-2.5 flex flex-col flex-1">
                            <span class="self-start text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-stone-100 text-stone-600 uppercase tracking-wide mb-1">${p.category_name}</span>
                            <h4 class="font-extrabold text-stone-900 text-[13px] leading-snug line-clamp-2 ${isAvail ? '' : 'text-stone-500'}">${p.name}</h4>
                            <p class="text-[11px] text-stone-500 line-clamp-2 mt-1 leading-snug">${p.description || ctxVal('product_default_desc')}</p>

                            <div class="mt-auto pt-2.5">
                                ${ctaButton}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            lucide.createIcons();
        }

        // 4. KUSTOMISASI PESANAN
        function openCustomizeModal(productId) {
            if (appSettings.barista_status === 'nonaktif') {
                showToast(appSettings.barista_offline_message || "Barista sedang di luar. Pemesanan kopi ditutup.");
                return;
            }

            const p = productsData.find(item => item.id == productId);
            if (!p || p.is_available == 0) return;
            selectedProduct = p;

            document.getElementById('customProductName').innerText = p.name;
            document.getElementById('customProductImg').src = p.image_url;
            document.getElementById('customNotes').value = '';
            currentCustomization.quantity = 1;
            updateOrderQtyUI();

            const optIce = document.querySelector('input[name="custom_temperature"][value="ice"]');
            const optHot = document.querySelector('input[name="custom_temperature"][value="hot"]');
            if (p.can_ice == 1 && p.can_hot == 0) {
                optIce.checked = true;
                optHot.parentElement.classList.add('opacity-40', 'pointer-events-none');
                optIce.parentElement.classList.remove('opacity-40', 'pointer-events-none');
            } else if (p.can_ice == 0 && p.can_hot == 1) {
                optHot.checked = true;
                optIce.parentElement.classList.add('opacity-40', 'pointer-events-none');
                optHot.parentElement.classList.remove('opacity-40', 'pointer-events-none');
            } else {
                optIce.checked = true;
                optIce.parentElement.classList.remove('opacity-40', 'pointer-events-none');
                optHot.parentElement.classList.remove('opacity-40', 'pointer-events-none');
            }

            const sweetGroup = document.getElementById('sweetnessGroup');
            if (p.allow_sweetness == 1) {
                sweetGroup.classList.remove('hidden');
                document.querySelector('input[name="custom_sweetness"][value="normal"]').checked = true;
            } else {
                sweetGroup.classList.add('hidden');
            }

            const shotGroup = document.getElementById('shotGroup');
            if (p.allow_shot == 1) {
                shotGroup.classList.remove('hidden');
                document.querySelector('input[name="custom_shot"][value="one_shot"]').checked = true;
            } else {
                shotGroup.classList.add('hidden');
            }

            const beanGroup = document.getElementById('beanGroup');
            const productBeans = (p.allowed_beans && p.allowed_beans.length ? p.allowed_beans : beansData) || [];
            if ((p.allow_beans ?? 1) == 1 && productBeans.length > 0) {
                beanGroup.classList.remove('hidden');
                renderBeanOptions(productBeans);
            } else {
                beanGroup.classList.add('hidden');
                currentCustomization.bean = '';
            }

            updateCustomUI();
            document.getElementById('modalCustomize').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeCustomizeModal() {
            document.getElementById('modalCustomize').classList.add('hidden');
        }

        // Kuantitas pesanan (1..50 cup)
        function changeOrderQty(delta) {
            const current = Number(currentCustomization.quantity || 1);
            const next = Math.max(1, Math.min(50, current + Number(delta || 0)));
            currentCustomization.quantity = next;
            updateOrderQtyUI();
        }

        function updateOrderQtyUI() {
            const el = document.getElementById('customQtyValue');
            if (el) el.innerText = currentCustomization.quantity;
        }

        function renderBeanOptions(list) {
            const container = document.getElementById('beanOptionsContainer');
            if (!container) return;
            if (!list || list.length === 0) {
                container.innerHTML = '<div class="text-[11px] text-stone-400 italic">Tidak ada pilihan beans tersedia.</div>';
                currentCustomization.bean = '';
                return;
            }
            // Default: beans pertama
            if (!currentCustomization.bean || !list.some(b => (b.name || b) === currentCustomization.bean)) {
                currentCustomization.bean = list[0].name || list[0];
            }
            container.innerHTML = list.map((b, idx) => {
                const name = b.name || b;
                const checked = (name === currentCustomization.bean) || (idx === 0 && !currentCustomization.bean);
                if (idx === 0 && !currentCustomization.bean) currentCustomization.bean = name;
                return `
                    <label class="cursor-pointer bean-opt border-2 ${checked ? 'border-brand-600 bg-brand-50/50' : 'border-stone-200'} rounded-xl p-2.5 flex items-center space-x-2.5 text-xs font-bold ${checked ? 'text-brand-800' : 'text-stone-700'} transition">
                        <input type="radio" name="custom_bean" value="${name.replace(/"/g, '&quot;')}" class="hidden" ${checked ? 'checked' : ''} onchange="updateCustomUI()">
                        <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 font-extrabold">B</span>
                        <span class="flex-1 text-left">${name}</span>
                    </label>
                `;
            }).join('');
            const firstChecked = container.querySelector('input[name="custom_bean"]:checked');
            if (firstChecked) currentCustomization.bean = firstChecked.value;
        }

        function updateCustomUI() {
            const tempVal = document.querySelector('input[name="custom_temperature"]:checked')?.value || 'ice';
            const sweetVal = document.querySelector('input[name="custom_sweetness"]:checked')?.value || 'normal';
            const shotVal = document.querySelector('input[name="custom_shot"]:checked')?.value || 'one_shot';
            const beanVal = document.querySelector('input[name="custom_bean"]:checked')?.value || currentCustomization.bean || '';

            currentCustomization.temperature = tempVal;
            currentCustomization.sweetness = sweetVal;
            currentCustomization.espresso_shot = shotVal;
            currentCustomization.bean = beanVal;

            const iceLabel = document.getElementById('optIceLabel');
            const hotLabel = document.getElementById('optHotLabel');
            if (tempVal === 'ice') {
                iceLabel.className = "cursor-pointer border-2 border-brand-600 bg-brand-50/50 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-brand-800 transition";
                hotLabel.className = "cursor-pointer border-2 border-stone-200 hover:border-stone-300 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-stone-700 transition";
            } else {
                hotLabel.className = "cursor-pointer border-2 border-brand-600 bg-brand-50/50 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-brand-800 transition";
                iceLabel.className = "cursor-pointer border-2 border-stone-200 hover:border-stone-300 rounded-xl p-3 flex items-center justify-center space-x-2 text-xs font-bold text-stone-700 transition";
            }

            document.querySelectorAll('.sweetness-opt').forEach(el => {
                const input = el.querySelector('input');
                if (input.checked) {
                    el.className = "cursor-pointer sweetness-opt border-2 border-brand-600 bg-brand-50/50 rounded-xl p-2.5 text-center text-xs font-bold text-brand-800 transition";
                } else {
                    el.className = "cursor-pointer sweetness-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition";
                }
            });

            document.querySelectorAll('.shot-opt').forEach(el => {
                const input = el.querySelector('input');
                if (input.checked) {
                    el.className = "cursor-pointer shot-opt border-2 border-brand-600 bg-brand-50/50 rounded-xl p-2.5 text-center text-xs font-bold text-brand-800 transition";
                } else {
                    el.className = "cursor-pointer shot-opt border-2 border-stone-200 rounded-xl p-2.5 text-center text-xs font-bold text-stone-700 transition";
                }
            });

            document.querySelectorAll('.bean-opt').forEach(el => {
                const input = el.querySelector('input');
                if (input && input.checked) {
                    el.className = "cursor-pointer bean-opt border-2 border-brand-600 bg-brand-50/50 rounded-xl p-2.5 flex items-center space-x-2.5 text-xs font-bold text-brand-800 transition";
                } else if (input) {
                    el.className = "cursor-pointer bean-opt border-2 border-stone-200 rounded-xl p-2.5 flex items-center space-x-2.5 text-xs font-bold text-stone-700 transition";
                }
            });
        }

        // 5. KONFIRMASI PESANAN
        function goToConfirmation() {
            if (!currentRoom || !currentTable) {
                showToast("Tentukan nomor meja dan ruangan terlebih dahulu!");
                openLocationModal();
                return;
            }

            currentCustomization.notes = document.getElementById('customNotes').value.trim();
            closeCustomizeModal();

            const qty = Number(currentCustomization.quantity || 1);
            document.getElementById('confProductName').innerText = selectedProduct.name + (qty > 1 ? ` × ${qty}` : '');
            document.getElementById('confLocation').innerText = `${currentRoom} • ${currentTable}`;
            document.getElementById('confQuantity').innerText = `${qty} cup`;

            const badgeContainer = document.getElementById('confCustomBadges');
            const tempText = currentCustomization.temperature === 'ice' ? 'Dingin (Ice)' : 'Panas (Hot)';
            const sweetText = currentCustomization.sweetness === 'no_sugar' ? 'Tanpa Gula' : (currentCustomization.sweetness === 'less_sugar' ? 'Less Sugar' : 'Normal Sugar');
            const shotMap = { one_shot: '1 Shot Espresso', double_shot: 'Double Shot', triple_shot: 'Triple Shot' };
            const shotText = shotMap[currentCustomization.espresso_shot] || '1 Shot';

            let badgesHtml = `<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800">Jumlah: ${qty} cup</span>`;
            badgesHtml += `<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-brand-100 text-brand-800">${tempText}</span>`;
            if (selectedProduct.allow_sweetness == 1) {
                badgesHtml += `<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-800">${sweetText}</span>`;
            }
            if (selectedProduct.allow_shot == 1) {
                badgesHtml += `<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-stone-200 text-stone-700">${shotText}</span>`;
            }
            if ((selectedProduct.allow_beans ?? 1) == 1 && currentCustomization.bean) {
                badgesHtml += `<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-200 text-amber-900">Beans: ${currentCustomization.bean}</span>`;
            }
            badgeContainer.innerHTML = badgesHtml;

            const confNotes = document.getElementById('confNotes');
            if (currentCustomization.notes) {
                confNotes.innerText = `Catatan: "${currentCustomization.notes}"`;
                confNotes.classList.remove('hidden');
            } else {
                confNotes.classList.add('hidden');
            }

            document.getElementById('modalConfirm').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeConfirmModal() {
            document.getElementById('modalConfirm').classList.add('hidden');
        }

        function backToCustomize() {
            closeConfirmModal();
            document.getElementById('modalCustomize').classList.remove('hidden');
        }

        // 6. SUBMIT ORDER
        async function submitOrder() {
            const customerName = document.getElementById('inputCustomerName').value.trim();
            if (!customerName) {
                showToast("Nama Pemesan wajib diisi!");
                document.getElementById('inputCustomerName').focus();
                return;
            }

            localStorage.setItem('kopor_customer_name', customerName);

            const payload = {
                action: 'create',
                customer_name: customerName,
                room: currentRoom,
                table_no: currentTable,
                prev_order_code: activeOrderCode || '',
                items: [
                    {
                        product_id: selectedProduct.id,
                        product_name: selectedProduct.name,
                        temperature: currentCustomization.temperature,
                        sweetness: selectedProduct.allow_sweetness == 1 ? currentCustomization.sweetness : 'normal',
                        espresso_shot: selectedProduct.allow_shot == 1 ? currentCustomization.espresso_shot : 'one_shot',
                        bean: (selectedProduct.allow_beans ?? 1) == 1 ? (currentCustomization.bean || '') : '',
                        notes: currentCustomization.notes,
                        quantity: currentCustomization.quantity || 1
                    }
                ]
            };

            const btn = document.getElementById('btnSubmitOrder');
            btn.disabled = true;
            btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i><span>Mengirim Pesanan...</span>`;
            lucide.createIcons();

            try {
                const res = await fetch('api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await res.json();

                if (result.success) {
                    closeConfirmModal();
                    activeOrderCode = result.order_code;
                    activeOrderId = result.order_id;
                    localStorage.setItem('kopor_active_order_code', activeOrderCode);
                    localStorage.setItem('kopor_active_order_id', activeOrderId);

                    showToast("Pesanan berhasil dikirim ke Barista!");
                    startOrderTracking(activeOrderCode);
                } else if (result.active_exists && result.order_code) {
                    closeConfirmModal();
                    activeOrderCode = result.order_code;
                    activeOrderId = result.order_id || 0;
                    localStorage.setItem('kopor_active_order_code', activeOrderCode);
                    if (activeOrderId) localStorage.setItem('kopor_active_order_id', activeOrderId);
                    showToast(result.message || 'Selesaikan pesanan aktif dulu sebelum memesan lagi');
                    startOrderTracking(activeOrderCode);
                } else {
                    showToast(result.message || "Gagal membuat pesanan");
                }
            } catch (err) {
                console.error("Error order:", err);
                showToast("Terjadi gangguan koneksi");
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<i data-lucide="send" class="w-4 h-4"></i><span>Konfirmasi Pesanan</span>`;
                lucide.createIcons();
            }
        }

        // 7. LIVE TRACKING STATUS
        function startOrderTracking(orderCode) {
            document.getElementById('btnActiveTracking').classList.remove('hidden');
            document.getElementById('floatingTracker').classList.remove('hidden');

            fetchOrderStatus(orderCode);

            if (trackingInterval) clearInterval(trackingInterval);
            trackingInterval = setInterval(() => {
                fetchOrderStatus(orderCode);
            }, 3000);
        }

        async function fetchOrderStatus(orderCode) {
            try {
                const res = await fetch(`api/orders.php?order_code=${encodeURIComponent(orderCode)}`);
                const data = await res.json();
                if (!data.success || !data.order) return;

                const o = data.order;
                activeOrderId = o.id;
                localStorage.setItem('kopor_active_order_id', o.id);

                const statusMap = {
                    'menunggu': { text: ctxVal('status_menunggu_title'), desc: ctxVal('status_menunggu_desc') },
                    'diterima': { text: ctxVal('status_diterima_title'), desc: ctxVal('status_diterima_desc') },
                    'diproses': { text: ctxVal('status_diproses_title'), desc: ctxVal('status_diproses_desc') },
                    'diantar':  { text: ctxVal('status_diantar_title'), desc: interpolateText(ctxVal('status_diantar_desc')) },
                    'selesai':  { text: ctxVal('status_selesai_title'), desc: ctxVal('status_selesai_desc') },
                    'dibatalkan': { text: 'Pesanan Dibatalkan', desc: '' }
                };
                const sInfo = statusMap[o.status] || { text: o.status, desc: '' };
                document.getElementById('floatStatusText').innerText = sInfo.text;
                if (o.items && o.items.length > 0) {
                    const qty = Number(o.items[0].quantity || 1);
                    document.getElementById('floatOrderInfo').innerText = `${o.items[0].product_name}${qty > 1 ? ' ×' + qty : ''} • ${o.table_no}`;
                }

                document.getElementById('trackOrderCode').innerText = o.order_code;
                document.getElementById('trackCustomerName').innerText = o.customer_name;
                document.getElementById('trackLocation').innerText = `${o.room} • ${o.table_no}`;
                
                if (o.items && o.items.length > 0) {
                    const it = o.items[0];
                    const qty = Number(it.quantity || 1);
                    document.getElementById('trackItemName').innerText = it.product_name + (qty > 1 ? ` × ${qty}` : '');
                    
                    const tempTxt = it.temperature === 'ice' ? 'Ice' : 'Hot';
                    const sweetTxt = it.sweetness === 'no_sugar' ? 'No Sugar' : (it.sweetness === 'less_sugar' ? 'Less Sugar' : 'Normal');
                    document.getElementById('trackCustomBadges').innerHTML = `
                        <span class="text-[10px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold">Jumlah: ${qty} cup</span>
                        <span class="text-[10px] bg-stone-200 text-stone-700 px-1.5 py-0.5 rounded font-semibold">${tempTxt}</span>
                        <span class="text-[10px] bg-stone-200 text-stone-700 px-1.5 py-0.5 rounded font-semibold">${sweetTxt}</span>
                        ${it.bean ? `<span class="text-[10px] bg-amber-200 text-amber-900 px-1.5 py-0.5 rounded font-bold">Beans: ${it.bean}</span>` : ''}
                        ${it.notes ? `<span class="text-[10px] italic text-stone-500 block w-full mt-1">"${it.notes}"</span>` : ''}
                    `;
                }

                updateStepperUI(o.status);

                // Tip yang sudah diberikan dari halaman pantau
                trackTipTotal = Number(o.tip_amount || 0);
                const tipThanks = document.getElementById('trackTipThanks');
                if (tipThanks) {
                    if (trackTipTotal > 0) {
                        tipThanks.innerText = ctxVal('track_tip_thanks') + ' Total tip: Rp ' + Number(trackTipTotal).toLocaleString('id-ID');
                        tipThanks.classList.remove('hidden');
                    } else {
                        tipThanks.classList.add('hidden');
                    }
                }

                // Pengingat bila barista belum konfirmasi > 2 menit
                handleWaitingReminder(o);

                const feedbackBtn = document.getElementById('trackFeedbackBtnContainer');
                if (o.status === 'diantar' || o.status === 'selesai') {
                    if (!o.feedback_rating) {
                        feedbackBtn.classList.remove('hidden');
                    } else {
                        feedbackBtn.classList.add('hidden');
                    }
                } else {
                    feedbackBtn.classList.add('hidden');
                }

                // Tombol batal: hanya saat masih menunggu / diterima
                const cancelWrap = document.getElementById('trackCancelBtnContainer');
                const cancelledBox = document.getElementById('trackCancelledBox');
                if (o.status === 'menunggu' || o.status === 'diterima') {
                    if (cancelWrap) cancelWrap.classList.remove('hidden');
                    if (cancelledBox) cancelledBox.classList.add('hidden');
                } else if (o.status === 'dibatalkan') {
                    if (cancelWrap) cancelWrap.classList.add('hidden');
                    const byAdmin = (o.cancelled_by || '') === 'admin';
                    if (cancelledBox) {
                        cancelledBox.classList.remove('hidden');
                        cancelledBox.innerHTML = '<strong>' + (byAdmin ? 'Barista membatalkan pesanan Anda.' : 'Pesanan Anda telah dibatalkan.') + '</strong><br>Alasan: ' + escapeHtml(o.cancel_reason || '-') + '<br><span style="opacity:.7">Oleh: ' + escapeHtml(o.cancelled_by || '-') + '</span><br><button onclick="acknowledgeCancelledOrder()" class="mt-2 w-full py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition">Saya Mengerti, Tutup</button>';
                    }
                    if (trackingInterval) clearInterval(trackingInterval);
                    if (cancelNoticeShownFor !== o.id) {
                        cancelNoticeShownFor = o.id;
                        showCancelNotice(o);
                    }
                } else {
                    if (cancelWrap) cancelWrap.classList.add('hidden');
                    if (cancelledBox) cancelledBox.classList.add('hidden');
                }

            } catch (err) {
                console.error("Gagal polling status:", err);
            }
        }

        function openCancelModal() {
            document.getElementById('cancelReasonInput').value = '';
            const m = document.getElementById('modalCancel');
            m.classList.remove('hidden');
            m.classList.add('flex');
            if (window.lucide) lucide.createIcons();
        }
        function closeCancelModal() {
            const m = document.getElementById('modalCancel');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        function showCancelNotice(o) {
            const byAdmin = (o.cancelled_by || '') === 'admin';
            document.getElementById('cancelNoticeTitle').innerText = byAdmin ? 'Barista Membatalkan Pesanan Anda' : 'Pesanan Anda Dibatalkan';
            document.getElementById('cancelNoticeCode').innerText = o.order_code || '';
            document.getElementById('cancelNoticeReason').innerText = o.cancel_reason || '-';
            document.getElementById('cancelNoticeBy').innerText = byAdmin ? 'Barista' : (o.cancelled_by || '-');
            const m = document.getElementById('modalCancelNotice');
            if (m) m.classList.remove('hidden');
            if (window.lucide) lucide.createIcons();
        }
        function acknowledgeCancelledOrder() {
            const m = document.getElementById('modalCancelNotice');
            if (m) m.classList.add('hidden');
            closeCancelModal();
            closeTrackingModal();
            if (trackingInterval) clearInterval(trackingInterval);
            localStorage.removeItem('kopor_active_order_code');
            localStorage.removeItem('kopor_active_order_id');
            activeOrderCode = '';
            activeOrderId = 0;
            cancelNoticeShownFor = null;
            document.getElementById('floatingTracker').classList.add('hidden');
            document.getElementById('btnActiveTracking').classList.add('hidden');
            showToast('Pesanan dibatalkan. Silakan buat pesanan baru bila perlu.');
        }
        async function submitCancelOrder() {
            const reason = (document.getElementById('cancelReasonInput').value || '').trim();
            if (!reason) { showToast('Alasan pembatalan wajib diisi'); return; }
            if (!activeOrderCode) { showToast('Kode pesanan tidak ditemukan'); return; }
            try {
                const res = await fetch('api/orders.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'cancel_order', order_code: activeOrderCode, cancel_reason: reason })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    closeCancelModal();
                    fetchOrderStatus(activeOrderCode);
                } else {
                    showToast(data.message || 'Gagal membatalkan pesanan');
                }
            } catch (e) {
                showToast('Terjadi kesalahan jaringan');
            }
        }
        function escapeHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function updateStepperUI(status) {
            const bar = document.getElementById('trackProgressBar');
            const dot1 = document.getElementById('stepDot1');
            const dot2 = document.getElementById('stepDot2');
            const dot3 = document.getElementById('stepDot3');
            const dot4 = document.getElementById('stepDot4');
            const title = document.getElementById('trackStatusTitle');
            const subtitle = document.getElementById('trackStatusSubtitle');
            const heroCard = document.getElementById('trackHeroCard');

            [dot1, dot2, dot3, dot4].forEach(d => {
                d.className = "w-8 h-8 rounded-full flex items-center justify-center bg-stone-200 text-stone-500 text-xs font-bold ring-4 ring-white shadow";
            });
            bar.style.background = '';

            if (status === 'menunggu') {
                bar.style.width = '5%';
                dot1.className = "w-8 h-8 rounded-full flex items-center justify-center bg-amber-500 text-white text-xs font-bold ring-4 ring-amber-100 shadow animate-pulse";
                title.innerText = ctxVal('status_menunggu_title');
                subtitle.innerText = ctxVal('status_menunggu_desc');
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-amber-50 to-stone-100 border border-amber-200";
            } else if (status === 'diterima') {
                bar.style.width = '10%';
                dot1.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-brand-100 shadow";
                title.innerText = ctxVal('status_diterima_title');
                subtitle.innerText = ctxVal('status_diterima_desc');
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-brand-50 to-amber-100/60 border border-brand-200";
            } else if (status === 'diproses') {
                bar.style.width = '45%';
                dot1.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot2.className = "w-8 h-8 rounded-full flex items-center justify-center bg-amber-600 text-white text-xs font-bold ring-4 ring-amber-100 shadow animate-pulse";
                title.innerText = ctxVal('status_diproses_title');
                subtitle.innerText = ctxVal('status_diproses_desc');
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-amber-50 to-orange-100/60 border border-amber-300";
            } else if (status === 'diantar') {
                bar.style.width = '75%';
                dot1.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot2.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot3.className = "w-8 h-8 rounded-full flex items-center justify-center bg-sky-600 text-white text-xs font-bold ring-4 ring-sky-100 shadow animate-bounce";
                title.innerText = ctxVal('status_diantar_title');
                subtitle.innerText = interpolateText(ctxVal('status_diantar_desc'));
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-sky-50 to-blue-100/60 border border-sky-300";
            } else if (status === 'selesai') {
                bar.style.width = '100%';
                dot1.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot2.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot3.className = "w-8 h-8 rounded-full flex items-center justify-center bg-brand-700 text-white text-xs font-bold ring-4 ring-white shadow";
                dot4.className = "w-8 h-8 rounded-full flex items-center justify-center bg-emerald-600 text-white text-xs font-bold ring-4 ring-emerald-100 shadow";
                title.innerText = ctxVal('status_selesai_title');
                subtitle.innerText = ctxVal('status_selesai_desc');
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-emerald-50 to-teal-100/60 border border-emerald-300";
            } else if (status === 'dibatalkan') {
                bar.style.width = '100%';
                bar.style.background = '#e11d48';
                title.innerText = 'Pesanan Dibatalkan';
                subtitle.innerText = 'Pesanan ini telah dibatalkan. Lihat alasan pada kotak di bawah.';
                heroCard.className = "rounded-2xl p-5 text-center bg-gradient-to-br from-rose-50 to-red-100/60 border border-rose-300";
            }

            lucide.createIcons();
        }

        function openTrackingModal() {
            document.getElementById('modalTracking').classList.remove('hidden');
            if (appSettings.tip_enabled != 0) renderTrackingTipButtons();
            if (activeOrderCode) fetchOrderStatus(activeOrderCode);
            lucide.createIcons();
        }
        function closeTrackingModal() {
            document.getElementById('modalTracking').classList.add('hidden');
        }

        // 8. FEEDBACK & TIPPING
        function openFeedbackModal() {
            closeTrackingModal();
            document.getElementById('modalFeedback').classList.remove('hidden');
            setRating(5);
            // Reset pilihan tip ke "Tidak Dulu" setiap kali modal dibuka
            currentTip = 0;
            if (typeof renderTipButtons === 'function') renderTipButtons();
            lucide.createIcons();
        }

        async function downloadQris(imgId = 'qrisBarcodeImg', filename = 'qris-tip-kopor.png') {
            const el = document.getElementById(imgId) || document.getElementById('qrisBarcodeImg');
            const url = (el && el.src) || (appSettings && appSettings.qris_image_url) || '';
            if (!url) { showToast('QRIS belum tersedia'); return; }
            try {
                const res = await fetch(url, { mode: 'cors', cache: 'no-cache' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const blob = await res.blob();
                const objectUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = objectUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(objectUrl), 4000);
                showToast('QRIS berhasil diunduh');
            } catch (e) {
                // Fallback: buka gambar di tab baru agar bisa disimpan manual
                const w = window.open(url, '_blank');
                showToast(w ? 'Buka gambar QRIS lalu simpan (tekan lama)' : 'Aktifkan pop-up untuk mengunduh QRIS');
            }
        }

        function setRating(val) {
            currentRating = val;
            const labels = {
                1: '1 - Kurang Memuaskan',
                2: '2 - Cukup Baik',
                3: '3 - Lumayan Enak',
                4: '4 - Sangat Enak',
                5: '5 - Sempurna & Mantap!'
            };
            document.getElementById('ratingLabel').innerText = labels[val] || '';

            document.querySelectorAll('.star-btn').forEach(btn => {
                const s = parseInt(btn.getAttribute('data-star'));
                if (s <= val) {
                    btn.className = "star-btn p-1 text-amber-400 transition";
                } else {
                    btn.className = "star-btn p-1 text-stone-300 hover:text-amber-400 transition";
                }
            });
        }

        async function submitFeedback() {
            if (!activeOrderId) {
                showToast("Order ID tidak ditemukan");
                return;
            }

            const comments = document.getElementById('feedbackComments').value.trim();
            try {
                const res = await fetch('api/feedback.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        order_id: activeOrderId,
                        rating: currentRating,
                        comments: comments,
                        tip_amount: currentTip
                    })
                });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('modalFeedback').classList.add('hidden');
                    // Jika beri tip, backend sudah otomatis set status pesanan -> selesai
                    if (data.order_completed) {
                        showToast(data.message + ' Status: SELESAI ✓');
                    } else {
                        showToast(data.message);
                    }

                    localStorage.removeItem('kopor_active_order_code');
                    localStorage.removeItem('kopor_active_order_id');
                    document.getElementById('floatingTracker').classList.add('hidden');
                    document.getElementById('btnActiveTracking').classList.add('hidden');
                    if (trackingInterval) clearInterval(trackingInterval);
                } else {
                    showToast(data.message || "Gagal mengirim ulasan");
                }
            } catch (err) {
                console.error("Error feedback:", err);
                showToast("Terjadi kesalahan jaringan");
            }
        }

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMsg').innerText = msg;
            toast.classList.remove('opacity-0', 'pointer-events-none');
            setTimeout(() => {
                toast.classList.add('opacity-0', 'pointer-events-none');
            }, 3000);
        }
    </script>
</body>
</html>
