<?php

require '../config/db.php';

require '../includes/auth.php';
requireRole(['admin', 'doctor']);

$clinic_name = "Your Clinic";
$clinic_id = "null";

if (isset($_SESSION['user_id']) && !isset($_SESSION['doctor_id'])) {
    $uid = intval($_SESSION['user_id']);
    $u_res = $conn->query("SELECT relation_id FROM users WHERE id = $uid");
    if ($u_row = $u_res->fetch_assoc()) {
        $_SESSION['doctor_id'] = $u_row['relation_id'];
    }
}

if (isset($_SESSION['relation_id']) && $_SESSION['relation_id'] !== null) {
    $rel_id = intval($_SESSION['relation_id']);
    $val = $conn->query("SELECT clinic_number FROM clinics WHERE id = $rel_id");
    if ($val && $c = $val->fetch_assoc()) {
        $clinic_name = $c['clinic_number'];
        $clinic_id = $rel_id;
    }
} else if (getUserRole() === 'admin') {
    $clinic_name = "Admin Demo Mode (Clinic 101)";
    $clinic_id = 1;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation - Skyline Hospital & Medical Center</title>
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

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="text-slate-900 antialiased min-h-screen flex flex-col lg:overflow-hidden overflow-x-hidden">
    <!-- Top Header -->
    <header
        class="bg-white/80 backdrop-blur-xl border-b border-blue-100 py-4 px-8 flex flex-wrap justify-between items-center shadow-sm sticky top-0 z-30">
        <div class="flex items-center gap-4">
            <img src="../assets/skylineLogo.png" alt="Skyline" class="h-10 w-auto">
            <div class="h-8 w-px bg-slate-200"></div>
            <h1 class="text-xl font-black text-slate-800 tracking-tighter uppercase">Consultation Hub</h1>
        </div>

        <div class="flex items-center gap-4">
            <div
                class="flex items-center gap-3 bg-slate-50 p-1 pr-5 rounded-2xl border border-slate-100 shadow-sm transition-all hover:shadow-md">
                <div
                    class="w-9 h-9 bg-brand-blue text-white rounded-xl flex items-center justify-center font-black text-xs">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                </div>
                <div class="flex flex-col">
                    <span
                        class="text-[10px] font-black text-brand-blue uppercase tracking-widest leading-none mb-1"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php"
                        class="text-[9px] font-bold text-red-400 hover:text-red-600 uppercase tracking-tighter transition-colors">Sign
                        Out</a>
                </div>
            </div>

            <?php if (getUserRole() === 'admin'): ?>
                <div class="h-8 w-px bg-slate-100"></div>
                <a href="admin.php"
                    class="bg-slate-900 text-white font-black py-2 px-6 rounded-xl text-[10px] uppercase tracking-widest transition-all hover:bg-black active:scale-95 shadow-sm">Admin</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="max-w-[110rem] mx-auto my-8 px-6 flex flex-col lg:flex-row w-full flex-1 gap-8 relative z-10">
        <!-- Left Sidebar: Patient Queue -->
        <aside class="w-full lg:w-80 flex flex-col gap-8 order-2 lg:order-1 h-fit sticky top-28">
            <div class="w-full bg-white/90 backdrop-blur-sm rounded-[2.5rem] p-8 shadow-xl border border-white flex-col hidden lg:flex h-[calc(100vh-160px)]"
                id="queue-sidebar">
                <div class="flex justify-between items-center mb-6 border-b border-slate-50 pb-5">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em]">Patient Queue</h3>
                    <span id="queue-count-badge"
                        class="bg-brand-blue/10 text-brand-blue text-[10px] font-black px-4 py-1.5 rounded-full shadow-sm">0
                        WAITING</span>
                </div>
                <div id="queue-list" class="flex-1 overflow-y-auto space-y-4 pr-1 custom-scrollbar">
                    <div class="text-center text-slate-300 py-12 font-black text-[10px] uppercase tracking-widest">
                        Awaiting
                        Patients...</div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col order-1 lg:order-2" id="doctor-main">
            <div id="doctor-panel"
                class="hidden bg-white/90 backdrop-blur-sm rounded-[2.5rem] p-8 lg:p-10 shadow-2xl border border-white h-[calc(100vh-160px)] animate-fade-in flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap justify-between items-center mb-6 gap-4">
                        <div class="flex items-center gap-4">
                            <div
                                class="w-12 h-12 bg-brand-soft rounded-2xl flex items-center justify-center text-brand-blue border border-brand-blue/10">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                                    </path>
                                </svg>
                            </div>
                            <div>
                                <h2 id="current-clinic-name"
                                    class="text-2xl lg:text-3xl font-black text-slate-900 tracking-tight">
                                    Clinic Name</h2>
                                <p class="text-slate-400 font-bold text-[10px] uppercase tracking-widest mt-0.5">Primary
                                    Care
                                    Facility</p>
                            </div>
                        </div>
                        <div id="clinic-state-badge"
                            class="px-6 py-2.5 rounded-xl text-[10px] font-black tracking-[0.2em] uppercase text-slate-400 bg-slate-50 border border-slate-100 shadow-sm transition-all duration-500">
                            IDLE</div>
                    </div>

                    <div
                        class="text-center border-2 border-dashed border-slate-100 bg-slate-50/30 rounded-[2.5rem] py-16 lg:py-24 px-8 lg:px-12 min-h-[320px] lg:min-h-[420px] flex flex-col justify-center mb-10 shadow-inner group hover:bg-slate-50 hover:border-brand-blue/30 transition-all duration-500">
                        <h3
                            class="text-slate-300 font-black uppercase tracking-[0.3em] text-[9px] mb-8 group-hover:text-brand-blue transition-colors">
                            Queue Orchestrator</h3>
                        <div class="flex flex-col items-center">
                            <div id="serving-num"
                                class="text-[6rem] lg:text-[9rem] font-black text-blue-500 leading-none mb-4 tracking-tighter drop-shadow-xl transition-all duration-700">
                                --</div>
                            <div id="serving-name"
                                class="text-base font-black text-slate-400 uppercase tracking-widest">
                                No
                                patient selected</div>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="grid grid-cols-1 sm:grid-cols-1 gap-4 mb-4">
                        <button id="btn-call-next"
                            class="group relative bg-brand-blue hover:bg-brand-deep text-white font-black py-5 lg:py-6 rounded-2xl transition-all shadow-xl shadow-brand-blue/30 hover:-translate-y-1 flex items-center justify-center gap-3 overflow-hidden border-b-8 border-brand-deep active:border-b-0 active:translate-y-0"
                            onclick="openCallNextModal()">
                            <svg class="w-6 h-6 relative z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                    d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z">
                                </path>
                            </svg>
                            <span id="btn-call-next-text" class="text-lg lg:text-xl uppercase tracking-wider relative z-10">Call Patient</span>
                        </button>
                        <div class="grid grid-cols-3 gap-3">
                            <button id="btn-skip"
                                class="bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 uppercase tracking-widest text-[9px] disabled:opacity-30"
                                onclick="markSkipped()">Skip</button>
                            <button id="btn-mark-done"
                                class="bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white border-2 border-emerald-500/20 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 uppercase tracking-widest text-[9px] disabled:opacity-30 disabled:border-emerald-500/20"
                                onclick="markDone()">Complete</button>
                            <button id="btn-mark-noshow"
                                class="bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white border-2 border-rose-500/20 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 uppercase tracking-widest text-[9px] disabled:opacity-30 disabled:border-rose-500/20"
                                onclick="markNoshow()">No-Show</button>
                        </div>
                    </div>

                    <div id="action-msg" class="hidden mt-4 p-3 rounded-xl text-center font-bold text-sm"></div>
                </div>
            </div>
        </main>

        <!-- Right Sidebar: History List -->
        <aside class="w-full lg:w-80 flex flex-col gap-8 order-3 lg:order-3 h-fit sticky top-28">
            <div class="w-full bg-white/90 backdrop-blur-sm rounded-[2.5rem] p-8 shadow-xl border border-white flex-col hidden lg:flex h-[calc(100vh-160px)]"
                id="history-sidebar">
                <h3
                    class="text-xl font-black text-slate-900 mb-4 border-b border-slate-100 pb-3 flex justify-between items-center">
                    <span>History today</span>
                </h3>

                <div class="flex gap-2 mb-5 p-1 bg-slate-50 rounded-xl border border-slate-100">
                    <button onclick="toggleHistoryTab('done')" id="tab-done"
                        class="flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg bg-emerald-100 text-emerald-800 shadow-sm transition-all text-center">Complete
                        <span id="count-done" class="opacity-70">(0)</span></button>
                    <button onclick="toggleHistoryTab('skipped')" id="tab-skipped"
                        class="flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg text-slate-500 hover:bg-slate-200 transition-all text-center">Skipped
                        <span id="count-skipped" class="opacity-70">(0)</span></button>
                    <button onclick="toggleHistoryTab('noshow')" id="tab-noshow"
                        class="flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg text-slate-500 hover:bg-slate-200 transition-all text-center">No-Show
                        <span id="count-noshow" class="opacity-70">(0)</span></button>
                </div>

                <div id="history-list-done" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                    <div class="text-center text-slate-400 py-10 font-bold text-sm text-[10px] uppercase">No complete patients</div>
                </div>

                <div id="history-list-skipped" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar hidden">
                    <div class="text-center text-slate-400 py-10 font-bold text-sm text-[10px] uppercase">No skipped patients</div>
                </div>

                <div id="history-list-noshow" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar hidden">
                    <div class="text-center text-slate-400 py-10 font-bold text-sm text-[10px] uppercase">No no-show patients</div>
                </div>
            </div>
        </aside>
    </div>

    <!-- Call Next Confirmation Modal -->
    <div id="call-next-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <!-- Overlay -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"
            onclick="closeCallNextModal()"></div>

        <!-- Modal Content -->
        <div
            class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 relative z-10 transform scale-100 transition-all font-sans">
            <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mb-6 mx-auto">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M13 5l7 7-7 7M5 5l7 7-7 7"></path>
                </svg>
            </div>

            <h3 class="text-2xl font-black text-slate-900 mb-2 text-center">Call Next Patient?</h3>
            <p class="text-slate-500 mb-8 font-medium text-center">This will move the queue forward and call the selected patient.</p>

            <div class="flex gap-3 justify-center">
                <button onclick="closeCallNextModal()"
                    class="flex-1 px-6 py-4 font-bold text-slate-600 hover:bg-slate-100 rounded-2xl transition-colors">Cancel</button>
                <button onclick="confirmCallNext()"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-6 rounded-2xl transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">Yes,
                    Call Next</button>
            </div>
        </div>
    </div>
    <!-- Profile Settings Modal -->
    <div id="settings-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <!-- Overlay -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"
            onclick="closeSettingsModal()"></div>

        <!-- Modal Content -->
        <div
            class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 relative z-10 transform scale-100 transition-all font-sans">
            <h3 class="text-2xl font-black text-slate-900 mb-2">Profile Settings</h3>
            <p class="text-slate-500 mb-6 font-medium">Update your account information below.</p>

            <form id="settings-form" onsubmit="saveProfile(event)" class="space-y-4">
                <?php
                $current_user = $_SESSION['username'];
                $first_name = "";
                $last_name = "";
                if (isset($_SESSION['doctor_id'])) {
                    $did = intval($_SESSION['doctor_id']);
                    $res = $conn->query("SELECT name FROM doctors WHERE id = $did");
                    if ($row = $res->fetch_assoc()) {
                        $full_name = $row['name'];
                        // Remove "Dr. " prefix if exists for editing
                        $clean_name = preg_replace('/^Dr\.\s+/i', '', $full_name);
                        $parts = explode(' ', $clean_name, 2);
                        $first_name = $parts[0] ?? "";
                        $last_name = $parts[1] ?? "";
                    }
                }
                ?>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-xs">First
                            Name</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3.5 font-bold text-slate-400">Dr.</span>
                            <input type="text" id="settings-first-name"
                                value="<?php echo htmlspecialchars($first_name); ?>"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all font-bold text-slate-800"
                                required>
                        </div>
                    </div>
                    <div>
                        <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-xs">Last
                            Name</label>
                        <input type="text" id="settings-last-name" value="<?php echo htmlspecialchars($last_name); ?>"
                            class="w-full px-5 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all font-bold text-slate-800"
                            required>
                    </div>
                </div>
                <div>
                    <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-xs">Username</label>
                    <input type="text" id="settings-username" value="<?php echo htmlspecialchars($current_user); ?>"
                        class="w-full px-5 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all font-bold text-slate-800">
                </div>

                <div class="pt-2">
                    <button type="button" onclick="openPasswordModal()"
                        class="w-full py-3 px-6 border-2 border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z">
                            </path>
                        </svg>
                        Change Password
                    </button>
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeSettingsModal()"
                        class="px-6 py-3 font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">Cancel</button>
                    <button type="submit" id="save-profile-btn"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">Save
                        Profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password Change Modal -->
    <div id="password-modal" class="hidden fixed inset-0 z-[55] flex items-center justify-center p-4">
        <!-- Overlay -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"
            onclick="closePasswordModal()"></div>

        <!-- Modal Content -->
        <div
            class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 relative z-10 transform scale-100 transition-all font-sans">
            <h3 class="text-2xl font-black text-slate-900 mb-2">Change Password</h3>
            <p class="text-slate-500 mb-6 font-medium">Please verify your current password to continue.</p>

            <form id="password-form" onsubmit="savePassword(event)" class="space-y-4">
                <div class="relative">
                    <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-xs">Old
                        Password</label>
                    <div class="relative">
                        <input type="password" id="pass-old" placeholder="••••••••"
                            class="w-full px-5 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all font-bold text-slate-800"
                            required>
                        <button type="button"
                            onclick="toggleSettingsPass('pass-old', 'eye-open-p-old', 'eye-closed-p-old')"
                            class="absolute right-4 top-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg id="eye-open-p-old" class="w-5 h-5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                </path>
                            </svg>
                            <svg id="eye-closed-p-old" class="hidden w-5 h-5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21">
                                </path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="relative border-t border-slate-100 pt-4 mt-4">
                    <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-xs">New
                        Password</label>
                    <div class="relative">
                        <input type="password" id="pass-new" placeholder="••••••••"
                            class="w-full px-5 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all font-bold text-slate-800"
                            required>
                        <button type="button"
                            onclick="toggleSettingsPass('pass-new', 'eye-open-p-new', 'eye-closed-p-new')"
                            class="absolute right-4 top-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg id="eye-open-p-new" class="w-5 h-5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                </path>
                            </svg>
                            <svg id="eye-closed-p-new" class="hidden w-5 h-5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21">
                                </path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex gap-3 justify-end pt-4">
                    <button type="button" onclick="closePasswordModal()"
                        class="px-6 py-3 font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">Cancel</button>
                    <button type="submit" id="save-pass-btn"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">Update
                        Password</button>
                </div>
            </form>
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

    <script>
        const userRole = '<?php echo getUserRole(); ?>';
        const userRelationId = <?php echo $clinic_id; ?>;
        const userDoctorId = <?php echo $_SESSION['doctor_id'] ?? 0; ?>;
        const userClinicName = '<?php echo addslashes($clinic_name); ?>';
        const userId = <?php echo $_SESSION['user_id']; ?>;
    </script>
    <script src="../assets/js/script.js"></script>
</body>

</html>