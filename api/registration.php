<?php
require '../config/db.php';
require '../includes/auth.php';
requireRole(['admin', 'kiosk']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration</title>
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
                            deep: '#005A9E'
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
        }
    </style>
</head>

<body
    class="bg-gradient-to-br from-brand-gold/10 via-white to-brand-blue/10 text-slate-900 antialiased min-h-screen flex flex-col items-center justify-center p-6 relative overflow-hidden">
    <!-- Brand Background Decoration -->
    <div
        class="absolute -top-40 right-[-10%] w-[50rem] h-[50rem] bg-brand-cyan/20 rounded-full blur-[120px] opacity-50 pointer-events-none">
    </div>
    <div
        class="absolute -bottom-40 left-[-10%] w-[50rem] h-[50rem] bg-brand-blue/20 rounded-full blur-[120px] opacity-50 pointer-events-none">
    </div>
    <div
        class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[40rem] h-[40rem] bg-brand-gold/10 rounded-full blur-[120px] opacity-30 mix-blend-multiply pointer-events-none">
    </div>

    <?php if (getUserRole() !== 'kiosk'): ?>
        <!-- Top Navigation (Hidden for Kiosk Role) -->
        <a href="index.php"
            class="absolute top-8 left-8 font-black text-slate-400 hover:text-brand-blue text-xs tracking-[0.2em] uppercase bg-white/80 backdrop-blur-md shadow-sm px-6 py-3 rounded-2xl flex items-center gap-3 transition-all border border-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 19l-7-7m0 0l7-7m-7 7h18">
                </path>
            </svg>
            Return
        </a>
    <?php endif; ?>

    <div class="w-full max-w-5xl mt-4 md:mt-6 relative z-10 px-4 md:px-0">
        <div
            class="bg-white/90 backdrop-blur-2xl rounded-[2rem] md:rounded-[3rem] p-6 sm:p-8 md:p-12 shadow-[0_32px_64px_-16px_rgba(0,0,0,0.1)] border border-white relative overflow-hidden">

            <div class="text-center mb-12 relative">
                <!-- Skyline Brand Typography Logo -->
                <div class="flex items-center justify-center gap-4 select-none mb-10">
                    <img src="../assets/skylineLogo.png" alt="Skyline Hospital Symbol"
                        class="h-24 w-auto object-contain drop-shadow-sm">
                    <div class="flex flex-col text-left justify-center pt-0.5">
                        <h1 class="text-[2.5rem] font-black text-brand-blue tracking-tight leading-none uppercase">
                            Skyline</h1>
                        <div class="h-[3px] bg-brand-gold w-full mt-1 mb-1"></div>
                        <h2
                            class="text-[10px] font-black text-brand-cyan tracking-[0.16em] uppercase leading-none mb-0.5">
                            Hospital and Medical Center</h2>
                    </div>
                </div>

                <h1 class="text-4xl font-black text-slate-900 mb-2 tracking-tight">Registration</h1>
                <p class="text-slate-400 text-sm font-bold uppercase tracking-widest opacity-80">Select patient category
                    for queue number</p>
            </div>

            <!-- Kiosk Buttons Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Senior/PWD Button -->
                <button type="button" onclick="kioskRegister('Senior/PWD')"
                    class="group relative bg-white border-2 border-slate-50 hover:border-brand-blue p-8 rounded-[2.5rem] transition-all hover:shadow-2xl hover:-translate-y-2 text-left overflow-hidden ring-4 ring-transparent hover:ring-blue-50">
                    <div
                        class="absolute inset-0 bg-gradient-to-br from-blue-50/50 to-white opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="relative z-10">
                        <div
                            class="w-14 h-14 bg-brand-blue/10 text-brand-blue rounded-2xl flex items-center justify-center mb-6 shadow-sm group-hover:scale-110 group-hover:bg-brand-blue group-hover:text-white transition-all duration-300">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 mb-2">Senior / PWD</h3>
                        <p class="text-slate-400 text-xs font-bold leading-relaxed uppercase tracking-wide">Priority
                            queue for elderly and PWD patients.</p>
                    </div>
                </button>

                <!-- Regular Button -->
                <button type="button" onclick="kioskRegister('Regular')"
                    class="group relative bg-white border-2 border-slate-50 hover:border-brand-cyan p-8 rounded-[2.5rem] transition-all hover:shadow-2xl hover:-translate-y-2 text-left overflow-hidden ring-4 ring-transparent hover:ring-cyan-50">
                    <div
                        class="absolute inset-0 bg-gradient-to-br from-cyan-50/50 to-white opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="relative z-10">
                        <div
                            class="w-14 h-14 bg-brand-cyan/10 text-brand-cyan rounded-2xl flex items-center justify-center mb-6 shadow-sm group-hover:scale-110 group-hover:bg-brand-cyan group-hover:text-white transition-all duration-300">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 mb-2">Regular</h3>
                        <p class="text-slate-400 text-xs font-bold leading-relaxed uppercase tracking-wide">Standard
                            consultation and check-up services.</p>
                    </div>
                </button>

                <!-- Pedia Button -->
                <button type="button" onclick="kioskRegister('Pedia')"
                    class="group relative bg-white border-2 border-slate-50 hover:border-brand-gold p-8 rounded-[2.5rem] transition-all hover:shadow-2xl hover:-translate-y-2 text-left overflow-hidden ring-4 ring-transparent hover:ring-amber-50">
                    <div
                        class="absolute inset-0 bg-gradient-to-br from-amber-50/50 to-white opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="relative z-10">
                        <div
                            class="w-14 h-14 bg-brand-gold/10 text-brand-gold rounded-2xl flex items-center justify-center mb-6 shadow-sm group-hover:scale-110 group-hover:bg-brand-gold group-hover:text-white transition-all duration-300">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                </path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 mb-2">Pediatrics</h3>
                        <p class="text-slate-400 text-xs font-bold leading-relaxed uppercase tracking-wide">Children's
                            care and specialist pediatricians.</p>
                    </div>
                </button>

                <!-- OB GYNE Button -->
                <button type="button" onclick="kioskRegister('OB GYNE')"
                    class="group relative bg-white border-2 border-slate-50 hover:border-rose-500 p-8 rounded-[2.5rem] transition-all hover:shadow-2xl hover:-translate-y-2 text-left overflow-hidden ring-4 ring-transparent hover:ring-rose-50">
                    <div
                        class="absolute inset-0 bg-gradient-to-br from-rose-50/50 to-white opacity-0 group-hover:opacity-100 transition-opacity">
                    </div>
                    <div class="relative z-10">
                        <div
                            class="w-14 h-14 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center mb-6 shadow-sm group-hover:scale-110 group-hover:bg-rose-600 group-hover:text-white transition-all duration-300">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z">
                                </path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-black text-slate-900 mb-2">OB-GYNE</h3>
                        <p class="text-slate-400 text-xs font-bold leading-relaxed uppercase tracking-wide">Maternity,
                            prenatal, and women's health hub.</p>
                    </div>
                </button>
            </div>

            <div class="mt-12 pt-8 border-t border-slate-100 flex flex-col items-center justify-center">
                <div id="clinic_display" class="hidden">
                    <span id="clinic_name_text"></span>
                    <input type="hidden" id="clinic_id" value="">
                    <input type="hidden" id="doctor_id" value="">
                    <input type="hidden" id="patient_type" value="Regular">
                    <form id="registrationForm" class="hidden"></form>
                </div>
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.4em] text-center">Skyline Hospital
                    & Medical Center • Automated Queue System</p>
            </div>
        </div>
    </div>
    <script>
        const terminalClinicId = <?php echo json_encode($_SESSION['relation_id'] ?? null); ?>;
        const terminalClinicName = <?php
        if (isset($_SESSION['relation_id'])) {
            $rid = intval($_SESSION['relation_id']);
            $v = $conn->query("SELECT clinic_number FROM clinics WHERE id = $rid");
            echo json_encode($v->fetch_assoc()['clinic_number']);
        } else {
            echo 'null';
        }
        ?>;
    </script>
    <!-- Confirmation Modal -->
    <div id="confirmModal"
        class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-8 max-w-sm w-full shadow-2xl transform transition-all scale-95 opacity-0 duration-300"
            id="confirmContent">
            <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                    </path>
                </svg>
            </div>
            <h3 class="text-xl font-black text-slate-900 text-center mb-2">Continue Printing?</h3>
            <p class="text-slate-500 text-center font-medium mb-8">Do you want to continue the queue print for this
                patient?</p>
            <div class="flex gap-3">
                <button id="cancelPrint"
                    class="flex-1 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors">Cancel</button>
                <button id="confirmPrint"
                    class="flex-1 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-200 transition-all">Yes,
                    Print</button>
            </div>
        </div>
    </div>

    <!-- Universal Alert Modal -->
    <div id="universal-alert-modal" class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4">
        <!-- Overlay -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md transition-opacity" onclick="closeAlert()"></div>

        <!-- Modal Content -->
        <div id="alert-content"
            class="bg-white rounded-[2rem] shadow-2xl max-w-sm w-full p-10 relative z-10 transform scale-100 transition-all font-sans text-center">
            <div id="alert-icon-container" class="w-20 h-20 rounded-full flex items-center justify-center mb-6 mx-auto">
                <!-- Icon will be injected by JS -->
            </div>

            <h3 id="alert-title" class="text-2xl font-black text-slate-900 mb-3">Alert</h3>
            <p id="alert-message" class="text-slate-500 mb-8 font-semibold leading-relaxed"></p>

            <button onclick="closeAlert()" id="alert-btn"
                class="w-full py-4 px-6 rounded-2xl font-black text-lg transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5">
                Dismiss
            </button>
        </div>
    </div>

    <!-- Idle Screen Overlay -->
    <div id="idle-screen"
        class="hidden fixed inset-0 z-[100] bg-white bg-gradient-to-br from-brand-gold/10 via-white to-brand-blue/10 flex flex-col items-center justify-center text-center p-6 cursor-pointer overflow-hidden transition-all duration-700 opacity-0 transform"
        onclick="resetIdleTimerFromUI()">
        <!-- Decorative Brand Glows -->
        <div
            class="absolute -top-40 right-[-10%] w-[50rem] h-[50rem] bg-brand-cyan/20 rounded-full blur-[120px] pointer-events-none">
        </div>
        <div
            class="absolute -bottom-40 left-[-10%] w-[50rem] h-[50rem] bg-brand-blue/20 rounded-full blur-[120px] pointer-events-none">
        </div>
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[40rem] h-[40rem] bg-brand-gold/10 rounded-full blur-[120px] pointer-events-none mix-blend-multiply">
        </div>

        <div class="relative z-10 flex flex-col items-center animate-fade-in w-full max-w-4xl">
            <!-- Skyline Brand Typography Logo -->
            <div
                class="flex flex-col md:flex-row items-center justify-center gap-6 md:gap-8 select-none mb-12 md:mb-16 transform scale-100 md:scale-125 transition-transform duration-500">
                <img src="../assets/skylineLogo.png" alt="Skyline Hospital Symbol"
                    class="h-28 md:h-32 w-auto object-contain drop-shadow-sm">
                <div
                    class="flex flex-col text-center md:text-left justify-center pt-1 md:border-l-4 md:border-slate-100 md:pl-8">
                    <h1
                        class="text-5xl md:text-[5rem] font-black text-brand-blue tracking-tight leading-none uppercase drop-shadow-sm">
                        Skyline</h1>
                    <div class="h-[4px] bg-brand-gold w-full mt-3 mb-2 rounded-full hidden md:block"></div>
                    <h2
                        class="text-sm md:text-[16px] font-black text-brand-cyan tracking-[0.16em] uppercase leading-none drop-shadow-sm mt-3 md:mt-0">
                        Hospital and Medical Center</h2>
                </div>
            </div>

            <div class="h-px w-24 bg-slate-200 mb-10 md:mb-12"></div>

            <div
                class="animate-bounce mt-2 md:mt-4 bg-white/70 backdrop-blur-md px-8 py-4 rounded-full border border-slate-100 shadow-xl shadow-blue-900/5">
                <p class="text-xs md:text-lg font-black text-brand-blue uppercase tracking-[0.3em]">Tap the screen to
                    continue</p>
            </div>
        </div>
    </div>

    <style>
        @keyframes fade-in {
            from {
                opacity: 0;
                transform: scale(0.95);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .animate-fade-in {
            animation: fade-in 1s ease-out;
        }
    </style>

    <script src="../assets/js/script.js"></script>
    <script>
        let idleTimer;
        const IDLE_TIME_LIMIT = 15000; // 15 seconds

        function startIdleTimer() {
            clearTimeout(idleTimer);
            idleTimer = setTimeout(showIdleScreen, IDLE_TIME_LIMIT);
        }

        function showIdleScreen() {
            const screen = document.getElementById('idle-screen');
            screen.classList.remove('hidden');
            // Force reflow
            screen.offsetHeight;
            screen.classList.remove('opacity-0');
            screen.classList.add('opacity-100');
        }

        function resetIdleTimerFromUI() {
            const screen = document.getElementById('idle-screen');
            screen.classList.remove('opacity-100');
            screen.classList.add('opacity-0');
            setTimeout(() => {
                screen.classList.add('hidden');
                startIdleTimer();
            }, 500); // Wait for transition
        }

        // Handle interactions to reset timer
        window.addEventListener('click', () => {
            if (document.getElementById('idle-screen').classList.contains('hidden')) {
                startIdleTimer();
            }
        });
        window.addEventListener('touchstart', () => {
            if (document.getElementById('idle-screen').classList.contains('hidden')) {
                startIdleTimer();
            }
        });

        // Initialize
        startIdleTimer();
    </script>
</body>

</html>