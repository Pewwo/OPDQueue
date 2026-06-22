<?php
require '../includes/auth.php';
if (getUserRole() === 'kiosk') {
    header("Location: registration.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Skyline Hospital & Medical Center</title>
    <link rel="icon" type="image/png" href="../assets/skylineLogo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            blue: '#0078D4',
                            gold: '#F9A825',
                            cyan: '#33C9FF',
                            deep: '#005A9E',
                            soft: '#f0f9ff'
                        }
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top right, #f8fafc, #eff6ff);
        }

        /* Structural CSS for JS-driven Marquee */
        .marquee-viewport {
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            position: relative;
            background: rgba(0,0,0,0.01);
            border-radius: 4px;
            padding: 2px 0;
        }

        .marquee-track {
            display: inline-flex;
            white-space: nowrap;
            will-change: transform;
        }

        .marquee-item {
            display: inline-block;
            padding-right: 50px; /* Gap between loops */
            font-weight: 700;
        }
    </style>
</head>

<body class="text-slate-900 antialiased h-screen overflow-hidden flex flex-col">
    <!-- Floating Show Header Button (Initially Hidden) -->
    <button id="show-header-btn" onclick="toggleHeader()"
        class="hidden fixed top-6 left-1/2 -translate-x-1/2 z-50 bg-white shadow-2xl border border-blue-100 w-12 h-12 rounded-full flex items-center justify-center text-brand-blue hover:scale-110 transition-all opacity-0 hover:opacity-100">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <header id="main-header"
        class="bg-white/80 backdrop-blur-xl border-b border-blue-100 py-4 px-6 shadow-sm shrink-0 transition-opacity duration-500 flex flex-wrap items-center justify-between gap-4">

        <!-- Left Section: Hide Button & Logo -->
        <div class="flex items-center gap-6 flex-wrap">
            <button id="hide-header-btn" onclick="toggleHeader()"
                class="w-10 h-10 shrink-0 rounded-2xl border border-blue-50 flex items-center justify-center text-slate-300 hover:text-brand-blue hover:bg-blue-50 transition-all shadow-sm">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 15l7-7 7 7"></path>
                </svg>
            </button>

            <div class="flex items-center gap-3 select-none">
                <img src="../assets/skylineLogo.png" alt="Skyline Hospital Symbol"
                    class="h-10 w-auto object-contain drop-shadow-sm">
                <div class="flex flex-col text-left justify-center pt-0.5">
                    <h1 class="text-xl font-black text-brand-blue tracking-tight leading-none uppercase">Skyline</h1>
                    <div class="h-[2px] bg-brand-gold w-full mt-0.5 mb-1"></div>
                    <h2 class="text-[6px] font-black text-brand-cyan tracking-[0.16em] uppercase leading-none mb-0.5">
                        Hospital and Medical Center</h2>

                </div>
            </div>
        </div>

        <!-- Center Section: Navigation -->
        <?php if (isLoggedIn()): ?>
            <nav class="absolute left-1/2 -translate-x-1/2 hidden md:flex items-center gap-2">
                <a href="index.php"
                    class="px-4 py-2 text-xs font-black bg-brand-blue text-white rounded-xl shadow-lg shadow-brand-blue/20 tracking-[0.1em] uppercase transition-all">Dashboard</a>
                <?php if (getUserRole() === 'admin'): ?>
                    <a href="receptionist_registration.php"
                        class="px-4 py-2 text-xs font-black text-slate-400 hover:text-brand-blue hover:bg-blue-50 rounded-xl tracking-[0.1em] uppercase transition-all">Registration</a>
                    <a href="registration.php"
                        class="px-4 py-2 text-xs font-black text-slate-400 hover:text-brand-gold hover:bg-amber-50 rounded-xl tracking-[0.1em] uppercase transition-all">Kiosk</a>
                    <a href="admin.php"
                        class="px-4 py-2 text-xs font-black text-slate-400 hover:text-slate-900 hover:bg-slate-100 rounded-xl tracking-[0.1em] uppercase transition-all">Console</a>
                <?php elseif (getUserRole() === 'receptionist'): ?>
                    <a href="receptionist_registration.php"
                        class="px-4 py-2 text-xs font-black text-slate-400 hover:text-brand-blue hover:bg-blue-50 rounded-xl tracking-[0.1em] uppercase transition-all">Registration</a>
                <?php elseif (getUserRole() === 'doctor'): ?>
                    <a href="doctor.php"
                        class="px-4 py-2 text-xs font-black text-slate-400 hover:text-brand-blue hover:bg-blue-50 rounded-xl tracking-[0.1em] uppercase transition-all">Consultation</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <!-- Right Section: Account -->
        <div class="flex items-center shrink-0">
            <?php if (!isLoggedIn()): ?>
                <a href="login.php"
                    class="font-black text-brand-blue hover:text-brand-deep text-xs tracking-[0.2em] uppercase bg-blue-50/50 px-5 py-2.5 rounded-2xl transition-all border border-blue-100/50">Log
                    In</a>
            <?php else: ?>
                <div
                    class="flex items-center gap-4 bg-slate-50 p-1 pr-6 rounded-2xl border border-slate-100 shadow-sm transition-all hover:bg-slate-100">
                    <div
                        class="w-10 h-10 bg-brand-blue text-white rounded-xl flex items-center justify-center font-black text-sm">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
                    <div class="flex flex-col text-left">
                        <span
                            class="text-[10px] font-black text-brand-blue uppercase tracking-widest leading-none mb-1"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <a href="logout.php"
                            class="text-[9px] font-bold text-red-400 hover:text-red-600 uppercase tracking-tighter transition-colors">Sign
                            Out</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="w-full px-6 py-6 flex-1 overflow-hidden flex flex-col relative">
        <div id="dashboard-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 xl:grid-rows-3 gap-4 h-full overflow-hidden">
            <!-- Dynamically populating via assets/js/script.js -->
        </div>

        <!-- Pagination Controls -->
        <div id="dashboard-pagination" class="hidden shrink-0 mt-auto pt-4 flex justify-center items-center gap-4 border-t border-slate-100">
            <!-- Injected via JS -->
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
    <script>
        startDashboardPolling();
    </script>
</body>

</html>