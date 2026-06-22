<?php
require '../config/db.php';
require '../includes/auth.php';
requireRole(['receptionist', 'admin']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist - Queue Orchestration</title>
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

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.05);
        }

        @keyframes pulse-brand {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.7;
                transform: scale(0.98);
            }
        }

        .pulse-active {
            animation: pulse-brand 3s infinite ease-in-out;
        }
    </style>
</head>

<body class="text-slate-900 antialiased min-h-screen lg:overflow-hidden p-6 relative">

    <!-- Top Navigation -->
    <div
        class="w-full max-w-[130rem] mx-auto flex flex-col sm:flex-row justify-between items-center gap-6 mb-8 sm:mb-12 relative z-10 px-4">

        <!-- Logo Section -->
        <div
            class="flex items-center gap-4 bg-white/40 p-2 pr-6 rounded-3xl border border-white/50 backdrop-blur-md shadow-sm">
            <img src="../assets/skylineLogo.png" alt="Skyline Logo" class="h-10 w-auto object-contain">
            <div class="h-10 w-px bg-slate-200/50"></div>
            <div class="hidden sm:block">
                <div class="text-xs font-black text-brand-blue uppercase tracking-widest leading-none mb-1">Queue
                    Control</div>
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter">Registration Hub</div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-4 flex-1 justify-end w-full sm:w-auto">
            <a href="index.php"
                class="w-full sm:w-auto font-bold text-slate-600 hover:text-brand-blue text-xs sm:text-sm tracking-wider uppercase bg-white/80 shadow-sm px-6 py-4 rounded-2xl flex items-center justify-center gap-2 transition-all hover:shadow-md hover:-translate-y-0.5 border border-white/50">
                <svg class="w-5 h-5 text-brand-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                    </path>
                </svg>
                Dashboard
            </a>

            <div
                class="flex items-center gap-3 bg-white/80 backdrop-blur-sm p-1.5 pr-6 rounded-2xl border border-white/50 shadow-sm w-full sm:w-auto">
                <div
                    class="w-11 h-11 bg-brand-blue rounded-xl flex items-center justify-center text-white font-black shadow-lg shadow-brand-blue/20">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                </div>
                <div class="flex flex-col">
                    <span
                        class="text-[10px] font-black text-brand-blue uppercase tracking-widest leading-none mb-1"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php"
                        class="font-bold text-red-500 hover:text-red-700 text-[10px] uppercase tracking-widest transition-colors">Sign
                        Out</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Grid -->
    <div
        class="w-full max-w-[140rem] mx-auto flex-1 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-start mb-10 px-4">

        <!-- Column 1: Live Lists -->
        <div
            class="order-3 lg:order-1 glass-card rounded-[2rem] shadow-xl flex flex-col bg-white overflow-hidden w-full h-[600px] lg:h-[calc(100vh-160px)]">
            <!-- Tab Headers -->
            <div class="flex p-2 bg-slate-100/50 gap-1">
                <button onclick="switchTab('waiting')" id="tab-waiting"
                    class="flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 bg-white text-brand-blue shadow-sm border border-brand-blue/10">
                    Queue Pool
                    <span id="waiting-count" class="opacity-60 text-[9px]">0</span>
                </button>
                <button onclick="switchTab('skipped')" id="tab-skipped"
                    class="flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 text-slate-500 hover:bg-slate-100">
                    Skipped
                    <span id="skipped-count" class="opacity-60 text-[9px]">0</span>
                </button>
                <button onclick="switchTab('noshow')" id="tab-noshow"
                    class="flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 text-slate-500 hover:bg-slate-100">
                    No-Show
                    <span id="noshow-count" class="opacity-60 text-[9px]">0</span>
                </button>
                <button onclick="switchTab('done')" id="tab-done"
                    class="flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 text-slate-500 hover:bg-slate-100">
                    Done
                    <span id="done-count" class="opacity-60 text-[9px]">0</span>
                </button>
            </div>

            <div class="px-6 py-5 bg-slate-50/30 border-b border-slate-100/50">
                <div class="relative group">
                    <input type="text" id="list-search" onkeyup="renderCurrentLists()"
                        placeholder="Search by number or name..."
                        class="w-full pl-11 pr-4 py-3.5 bg-white border border-slate-200 rounded-2xl text-xs font-bold focus:outline-none focus:border-brand-blue focus:shadow-[0_0_0_4px_rgba(0,120,212,0.1)] transition-all placeholder:text-slate-300">
                    <svg class="w-5 h-5 absolute left-4 top-3.5 text-slate-300 group-focus-within:text-brand-blue transition-colors"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </div>

            <!-- Tab Content: Waiting -->
            <div id="section-waiting" class="flex-1 flex flex-col p-6 overflow-hidden">
                <div id="waiting-common-list" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                    <div
                        class="text-center text-slate-400 py-10 font-bold text-[10px] bg-slate-50 rounded-2xl border border-dotted border-slate-200">
                        Empty</div>
                </div>
            </div>

            <!-- Tab Content: Skipped -->
            <div id="section-skipped" class="flex-1 hidden flex flex-col p-6 overflow-hidden">
                <div id="skipped-common-list" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                    <div
                        class="text-center text-slate-400 py-6 font-bold text-[10px] bg-slate-50 rounded-2xl border border-slate-100">
                        None</div>
                </div>
            </div>

            <!-- Tab Content: Done -->
            <div id="section-done" class="flex-1 hidden flex flex-col p-6 overflow-hidden">
                <div id="done-common-list" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                    <div
                        class="text-center text-slate-400 py-6 font-bold text-[10px] bg-slate-50 rounded-2xl border border-slate-100">
                        None</div>
                </div>
            </div>

            <!-- Tab Content: No-Show -->
            <div id="section-noshow" class="flex-1 hidden flex flex-col p-6 overflow-hidden">
                <div id="noshow-common-list" class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                    <div
                        class="text-center text-slate-400 py-6 font-bold text-[10px] bg-slate-50 rounded-2xl border border-slate-100">
                        None</div>
                </div>
            </div>
        </div>

        <div
            class="order-1 lg:order-2 glass-card rounded-[2.5rem] p-8 shadow-2xl flex flex-col relative overflow-hidden bg-white w-full lg:h-[calc(100vh-160px)] border border-white/50">
            <div class="mb-10 flex justify-between items-start">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 tracking-tighter">Queue Orchestrator</h2>
                    <p class="text-slate-400 font-bold text-xs uppercase tracking-[0.1em] mt-1">Call Queue
                        tickets</p>
                </div>

            </div>

            <div
                class="flex-1 flex flex-col items-center justify-center text-center p-8 bg-slate-50 rounded-[2rem] border-2 border-dashed border-slate-200 mb-8">
                <div id="called_number_label" class="text-slate-400 font-black uppercase tracking-[0.2em] text-xs mb-4">
                    Ready to Call</div>
                <div id="called_number_display"
                    class="text-[8rem] leading-none font-black text-slate-200 transition-all duration-500">---</div>
                <div id="called_type_display"
                    class="mt-8 px-5 py-2 bg-slate-200 text-slate-500 rounded-full text-xs font-black uppercase tracking-widest hidden">
                    ---</div>
            </div>

            <div class="space-y-4">
                <button id="btn-primary-call" onclick="callNextPriority()"
                    class="group relative w-full bg-brand-blue hover:bg-brand-deep text-white py-7 rounded-[1.8rem] font-black text-2xl shadow-2xl shadow-brand-blue/30 transition-all active:scale-[0.98] flex items-center justify-center gap-4 overflow-hidden border-b-4 border-brand-deep">
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                    </div>
                    <svg class="w-7 h-7 relative z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                            d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z">
                        </path>
                    </svg>
                    <span id="btn-primary-call-text" class="relative z-10 uppercase tracking-tight">Call Patient</span>
                </button>

                <div class="grid grid-cols-3 gap-3">
                    <button id="btn-skip" disabled onclick="skipThisPatient()"
                        class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 disabled:opacity-30 text-[9px] uppercase tracking-widest border border-slate-200">
                        Skip
                    </button>
                    <button id="btn-done" disabled onclick="markAsDone()"
                        class="bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white border-2 border-emerald-500/20 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 disabled:opacity-30 text-[9px] uppercase tracking-widest">
                        Completed
                    </button>
                    <button id="btn-noshow" disabled onclick="markAsNoShow()"
                        class="bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white border-2 border-rose-500/20 font-black py-5 rounded-[1.2rem] transition-all flex items-center justify-center gap-2 disabled:opacity-30 text-[9px] uppercase tracking-widest">
                        No-Show
                    </button>
                </div>
            </div>
        </div>

        <!-- Column 3: Assignment -->
        <div
            class="order-2 lg:order-3 glass-card rounded-[2rem] p-8 shadow-2xl flex flex-col relative overflow-hidden bg-white text-slate-900 border border-slate-100 w-full lg:h-[calc(100vh-160px)]">
            <div class="mb-8">
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">Clinic Assignment</h2>
                <p class="text-slate-400 font-bold text-xs uppercase tracking-wider mt-1">Route to doctor & clinic</p>
            </div>

            <div class="flex-1 flex flex-col gap-6 overflow-y-auto custom-scrollbar pr-2 pb-6">
                <!-- Selection Details -->
                <div class="bg-slate-50 border border-slate-100 p-6 rounded-3xl">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4 text-center">
                        Patient Active</div>
                    <div class="flex items-center gap-6 justify-center">
                        <div id="assign_number_display"
                            class="w-20 h-20 bg-brand-blue rounded-2xl flex items-center justify-center text-3xl font-black text-white shadow-xl shadow-brand-blue/20">
                            --</div>
                        <div class="text-left">
                            <div id="assign_type_display"
                                class="text-lg font-black text-slate-900 truncate max-w-[150px]">
                                Awaiting Call</div>
                            <div class="text-[10px] font-bold text-brand-blue uppercase tracking-widest mt-1">Status:
                                Servicing</div>
                        </div>
                    </div>
                </div>

                <!-- Doctor Selection -->
                <div class="space-y-4">
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-[0.2em]">Select
                        Doctor</label>
                    <select id="doctor_id" onchange="updateClinicInfo()"
                        class="w-full px-6 py-5 bg-slate-50 border-2 border-slate-200 rounded-2xl font-bold text-base text-slate-900 focus:outline-none focus:border-brand-blue focus:bg-white transition-all appearance-none cursor-pointer">
                        <option value="">Dr. Selection</option>
                        <?php
                        $docs = $conn->query("SELECT d.* FROM doctors d 
                                             JOIN users u ON u.relation_id = d.id 
                                             WHERE u.role = 'doctor' 
                                             AND d.is_archived = 0 
                                             AND u.is_archived = 0");
                        while ($d = $docs->fetch_assoc()) {
                            echo "<option value='{$d['id']}'>{$d['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div id="clinic_info_container"
                    class="bg-blue-50 border border-blue-100 p-6 rounded-3xl hidden transform transition-all duration-300 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-10 h-10 bg-brand-blue rounded-xl flex items-center justify-center text-white shadow-md shadow-brand-blue/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                                </path>
                            </svg>
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-brand-blue uppercase tracking-[0.2em] mb-1">Clinic
                                Assignment</div>
                            <div id="target_clinic_name" class="text-base font-black text-brand-deep italic">
                                Detecting...
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button id="assignBtn" disabled onclick="assignToDoctor()"
                class="mt-8 w-full bg-brand-blue text-white disabled:bg-slate-100 disabled:text-slate-400 py-6 rounded-[1.5rem] font-black text-xl shadow-2xl shadow-brand-blue/30 disabled:shadow-none transition-all active:scale-95 flex items-center justify-center gap-3 overflow-hidden border disabled:border-slate-200 border-transparent">
                Proceed
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        </div>
    </div>
    </div>

    <!-- Universal Alert Modal -->
    <div id="universal-alert-modal" class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md transition-opacity" onclick="closeAlert()"></div>
        <div id="alert-content"
            class="bg-white rounded-[2.5rem] shadow-2xl max-w-sm w-full p-10 relative z-10 transform scale-100 transition-all text-center">
            <div id="alert-icon-container" class="w-20 h-20 rounded-full flex items-center justify-center mb-6 mx-auto">
            </div>
            <h3 id="alert-title" class="text-2xl font-black text-slate-900 mb-2">Alert</h3>
            <p id="alert-message" class="text-slate-500 mb-8 font-semibold leading-relaxed"></p>
            <button onclick="closeAlert()" id="alert-btn"
                class="w-full py-4 rounded-2xl font-black text-lg transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5">Dismiss</button>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        let currentCalledId = null;
        let selectedQueueId = null; // Track manually selected ticket
        let globalWaiting = [];
        let globalSkipped = [];
        let globalDone = [];
        let globalNoshow = [];
        let currentTab = 'waiting';

        function switchTab(type) {
            currentTab = type;
            const tabs = {
                waiting: { btn: document.getElementById('tab-waiting'), sec: document.getElementById('section-waiting'), color: 'text-blue-600' },
                skipped: { btn: document.getElementById('tab-skipped'), sec: document.getElementById('section-skipped'), color: 'text-amber-600' },
                done: { btn: document.getElementById('tab-done'), sec: document.getElementById('section-done'), color: 'text-emerald-600' },
                noshow: { btn: document.getElementById('tab-noshow'), sec: document.getElementById('section-noshow'), color: 'text-rose-600' }
            };

            Object.keys(tabs).forEach(t => {
                const config = tabs[t];
                if (t === type) {
                    config.btn.className = `flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 bg-white ${config.color} shadow-sm border border-slate-100`;
                    config.sec.classList.remove('hidden');
                } else {
                    config.btn.className = "flex-1 py-4 text-[10px] font-black uppercase tracking-widest rounded-2xl transition-all flex items-center justify-center gap-1.5 text-slate-500 hover:bg-slate-100";
                    config.sec.classList.add('hidden');
                }
            });
            renderCurrentLists();
        }

        async function updateClinicInfo() {
            const docId = document.getElementById('doctor_id').value;
            const infoContainer = document.getElementById('clinic_info_container');
            const clinicName = document.getElementById('target_clinic_name');

            if (!docId) {
                infoContainer.classList.add('hidden');
                return;
            }

            try {
                const res = await fetch(`api.php?action=get_doctor_clinic&doctor_id=${docId}`);
                const result = await res.json();

                infoContainer.classList.remove('hidden');
                if (result.success) {
                    clinicName.innerText = result.clinic_name;
                } else {
                    clinicName.innerText = "No active clinic room";
                }
            } catch (e) {
                infoContainer.classList.add('hidden');
            }
        }

        async function callNextPriority() {
            // Act as a recall button ONLY if we are already calling a patient AND no new patient was specifically selected from the lists
            if (currentCalledId && (!selectedQueueId || selectedQueueId == currentCalledId)) {
                announceCurrent();
                return;
            }

            try {
                // If a manual selection exists, fetch that specific ticket
                const url = selectedQueueId
                    ? `api.php?action=get_next_priority_common&queue_id=${selectedQueueId}`
                    : 'api.php?action=get_next_priority_common';

                const res = await fetch(url);
                const result = await res.json();

                if (result.success && result.data) {
                    const data = result.data;
                    currentCalledId = data.id;

                    // Update UI
                    const display = document.getElementById('called_number_display');
                    const label = document.getElementById('called_number_label');
                    const typeDisplay = document.getElementById('called_type_display');

                    display.innerText = data.queue_number;
                    display.classList.remove('text-slate-300');
                    display.classList.add('text-blue-600', 'pulse-active');
                    label.innerText = 'Now Calling';

                    typeDisplay.innerText = data.patient_name;
                    typeDisplay.classList.remove('hidden');

                    // Update Assigner UI
                    document.getElementById('assign_number_display').innerText = data.queue_number;
                    document.getElementById('assign_type_display').innerText = data.patient_name;
                    document.getElementById('assignBtn').disabled = false;

                    // Enable Extra Buttons
                    document.getElementById('btn-primary-call-text').innerText = 'Recall Patient';
                    document.getElementById('btn-skip').disabled = false;
                    document.getElementById('btn-done').disabled = false;
                    document.getElementById('btn-noshow').disabled = false;

                    announceCurrent(); // Automatically announce initial call

                } else {
                    showAlert("No pending kiosk tickets found in the common queue.", "info");
                }
            } catch (e) {
                showAlert("Error fetching next patient. Please try again.");
            }
        }

        async function announceCurrent() {
            const num = document.getElementById('called_number_display').innerText;
            const type = document.getElementById('called_type_display').innerText;
            if (num === '---') return;

            try {
                await fetch('api.php?action=trigger_reception_call', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        queue_number: num,
                        patient_type: type
                    })
                });
            } catch (e) { console.error("Remote call trigger failed", e); }
        }

        async function skipThisPatient() {
            if (!currentCalledId) return;

            try {
                const res = await fetch('api.php?action=mark_skipped_common', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ queue_id: currentCalledId })
                });
                const result = await res.json();
                if (result.success) {
                    showAlert("Patient skipped.", "info");
                    await resetUI();
                    switchTab('skipped');
                }
            } catch (e) {
                showAlert("Error skipping patient.");
            }
        }

        async function markAsDone() {
            if (!currentCalledId) return;

            try {
                const res = await fetch('api.php?action=mark_done_common', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ queue_id: currentCalledId })
                });
                const result = await res.json();
                if (result.success) {
                    showAlert("Patient marked as completed.", "success");
                    await resetUI();
                    switchTab('done');
                }
            } catch (e) {
                showAlert("Error completing ticket.");
            }
        }

        async function markAsNoShow() {
            if (!currentCalledId) return;

            try {
                const res = await fetch('api.php?action=mark_noshow_common', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ queue_id: currentCalledId })
                });
                const result = await res.json();
                if (result.success) {
                    showAlert("Patient marked as no-show.", "info");
                    await resetUI();
                    switchTab('noshow');
                }
            } catch (e) {
                showAlert("Error marking no-show.");
            }
        }

        async function assignToDoctor() {
            const docId = document.getElementById('doctor_id').value;
            if (!docId) {
                showAlert("Please select a doctor first.");
                return;
            }

            try {
                const res = await fetch('api.php?action=assign_queue', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        queue_id: currentCalledId,
                        doctor_id: docId
                    })
                });
                const result = await res.json();

                if (result.success) {
                    showAlert("Ticket " + document.getElementById('assign_number_display').innerText + " successfully assigned!", "success");
                    await resetUI();
                    switchTab('done');
                } else {
                    showAlert("Assignment failed: " + result.error);
                }
            } catch (e) {
                showAlert("Error assigning ticket. Please check connection.");
            }
        }

        async function resetUI() {
            currentCalledId = null;
            document.getElementById('called_number_display').innerText = '---';
            document.getElementById('called_number_display').classList.remove('text-blue-600', 'pulse-active');
            document.getElementById('called_number_display').classList.add('text-slate-300');
            document.getElementById('called_number_label').innerText = 'Ready to Call';
            document.getElementById('called_type_display').classList.add('hidden');

            document.getElementById('assign_number_display').innerText = '--';
            document.getElementById('assign_type_display').innerText = 'No patient called yet';
            document.getElementById('assignBtn').disabled = true;
            document.getElementById('doctor_id').value = '';
            document.getElementById('clinic_info_container').classList.add('hidden');

            document.getElementById('btn-primary-call-text').innerText = 'Call Patient';
            document.getElementById('btn-skip').disabled = true;
            document.getElementById('btn-done').disabled = true;
            document.getElementById('btn-noshow').disabled = true;

            selectedQueueId = null; // Clear manual selection
            await refreshLists(); // Update lists after action
        }

        async function refreshLists() {
            try {
                const res = await fetch('api.php?action=get_common_state');
                const result = await res.json();
                if (result.success) {
                    globalWaiting = result.waiting || [];
                    globalSkipped = result.skipped || [];
                    globalDone = result.done || [];
                    globalNoshow = result.noshow || [];

                    document.getElementById('waiting-count').innerText = globalWaiting.length;
                    document.getElementById('skipped-count').innerText = globalSkipped.length;
                    document.getElementById('done-count').innerText = globalDone.length;
                    document.getElementById('noshow-count').innerText = globalNoshow.length;

                    renderCurrentLists();
                }
            } catch (e) { console.error("List refresh failed", e); }
        }

        function renderCurrentLists() {
            const search = document.getElementById('list-search').value.toLowerCase();
            const waitList = document.getElementById('waiting-common-list');
            const skipList = document.getElementById('skipped-common-list');
            const doneList = document.getElementById('done-common-list');
            const noshowList = document.getElementById('noshow-common-list');

            const filteredWait = globalWaiting.filter(p => p.queue_number.includes(search) || p.patient_name.toLowerCase().includes(search));
            const filteredSkip = globalSkipped.filter(p => p.queue_number.includes(search) || p.patient_name.toLowerCase().includes(search));
            const filteredDone = globalDone.filter(p => p.queue_number.includes(search) || p.patient_name.toLowerCase().includes(search));
            const filteredNoshow = globalNoshow.filter(p => p.queue_number.includes(search) || p.patient_name.toLowerCase().includes(search));

            // Render Waiting
            if (filteredWait.length === 0) {
                waitList.innerHTML = `<div class="text-center text-slate-400 py-10 font-bold text-[10px] bg-slate-50 rounded-2xl border border-dotted border-slate-200">No matches found</div>`;
            } else {
                waitList.innerHTML = filteredWait.map((p, idx) => `
                    <div class="group bg-white border ${selectedQueueId == p.id ? 'border-brand-blue shadow-md' : 'border-slate-100'} p-4 rounded-3xl flex justify-between items-center hover:shadow-md transition-all cursor-pointer relative overflow-hidden" onclick="selectQueue('${p.id}')">
                        ${selectedQueueId == p.id ? '<div class="absolute left-0 top-0 bottom-0 w-1 bg-brand-blue"></div>' : ''}
                        <div class="flex items-center gap-4">
                            <div class="relative">
                                <input type="radio" name="queue_select" value="${p.id}" ${selectedQueueId == p.id ? 'checked' : ''} 
                                    class="w-5 h-5 border-2 border-slate-300 rounded-full checked:border-brand-blue checked:bg-brand-blue appearance-none transition-all cursor-pointer">
                                ${selectedQueueId == p.id ? '<svg class="w-3 h-3 text-white absolute top-1 left-1 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>' : ''}
                            </div>
                            <div class="w-12 h-12 ${selectedQueueId == p.id || (idx === 0 && search === '' && !selectedQueueId) ? 'bg-blue-600' : 'bg-slate-200'} rounded-2xl flex items-center justify-center text-white font-black text-sm">
                                ${p.queue_number}
                            </div>
                            <div>
                                <div class="text-sm font-black ${selectedQueueId == p.id ? 'text-brand-blue' : 'text-slate-800'}">${p.patient_name}</div>
                                <div class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter">
                                    ${selectedQueueId == p.id ? 'SELECTED' : (idx === 0 && search === '' ? 'NEXT PRIORITY' : 'WAITING')}
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }

            // Render Skipped
            if (filteredSkip.length === 0) {
                skipList.innerHTML = `<div class="text-center text-slate-400 py-10 font-bold text-[10px] bg-slate-50 rounded-2xl border border-dotted border-slate-200">No matches found</div>`;
            } else {
                skipList.innerHTML = filteredSkip.map(p => `
                     <div class="group bg-white border ${selectedQueueId == p.id ? 'border-amber-500 shadow-md' : 'border-slate-100'} p-4 rounded-3xl flex justify-between items-center transition-all cursor-pointer relative overflow-hidden" onclick="selectQueue('${p.id}')">
                        ${selectedQueueId == p.id ? '<div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-500"></div>' : ''}
                        <div class="flex items-center gap-4">
                            <div class="relative">
                                <input type="radio" name="queue_select" value="${p.id}" ${selectedQueueId == p.id ? 'checked' : ''} 
                                    class="w-5 h-5 border-2 border-slate-300 rounded-full checked:border-amber-500 checked:bg-amber-500 appearance-none transition-all cursor-pointer">
                                ${selectedQueueId == p.id ? '<svg class="w-3 h-3 text-white absolute top-1 left-1 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>' : ''}
                            </div>
                            <div class="w-12 h-12 ${selectedQueueId == p.id ? 'bg-amber-500' : 'bg-amber-300'} rounded-2xl flex items-center justify-center text-white font-black text-sm transition-colors">
                                ${p.queue_number}
                            </div>
                            <div>
                                <div class="text-sm font-black ${selectedQueueId == p.id ? 'text-amber-600' : 'text-amber-900'}">${p.patient_name}</div>
                                <div class="text-[9px] font-bold text-amber-400 uppercase tracking-tighter">SKIPPED</div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }

            // Render Done
            if (filteredDone.length === 0) {
                doneList.innerHTML = `<div class="text-center text-slate-400 py-10 font-bold text-[10px] bg-slate-50 rounded-2xl border border-dotted border-slate-200">No matches found</div>`;
            } else {
                doneList.innerHTML = filteredDone.map(p => `
                     <div class="bg-emerald-50/50 border border-emerald-100 p-4 rounded-3xl flex justify-between items-center transition-all">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-emerald-500 rounded-2xl flex items-center justify-center text-white font-black text-sm">
                                ${p.queue_number}
                            </div>
                            <div>
                                <div class="text-sm font-black text-emerald-900">${p.patient_name}</div>
                                <div class="text-[9px] font-bold text-emerald-400 uppercase tracking-tighter">COMPLETED</div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }

            // Render No-Show
            if (filteredNoshow.length === 0) {
                noshowList.innerHTML = `<div class="text-center text-slate-400 py-10 font-bold text-[10px] bg-slate-50 rounded-2xl border border-dotted border-slate-200">No matches found</div>`;
            } else {
                noshowList.innerHTML = filteredNoshow.map(p => `
                     <div class="group bg-white border ${selectedQueueId == p.id ? 'border-rose-500 shadow-md' : 'border-slate-100'} p-4 rounded-3xl flex justify-between items-center transition-all cursor-pointer relative overflow-hidden" onclick="selectQueue('${p.id}')">
                        ${selectedQueueId == p.id ? '<div class="absolute left-0 top-0 bottom-0 w-1 bg-rose-500"></div>' : ''}
                        <div class="flex items-center gap-4">
                            <div class="relative">
                                <input type="radio" name="queue_select" value="${p.id}" ${selectedQueueId == p.id ? 'checked' : ''} 
                                    class="w-5 h-5 border-2 border-slate-300 rounded-full checked:border-rose-500 checked:bg-rose-500 appearance-none transition-all cursor-pointer">
                                ${selectedQueueId == p.id ? '<svg class="w-3 h-3 text-white absolute top-1 left-1 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>' : ''}
                            </div>
                            <div class="w-12 h-12 ${selectedQueueId == p.id ? 'bg-rose-500' : 'bg-rose-100 text-rose-600'} rounded-2xl flex items-center justify-center text-white font-black text-sm transition-colors">
                                ${p.queue_number}
                            </div>
                            <div>
                                <div class="text-sm font-black ${selectedQueueId == p.id ? 'text-rose-600' : 'text-rose-900'}">${p.patient_name}</div>
                                <div class="text-[9px] font-bold text-rose-400 uppercase tracking-tighter">NO-SHOW</div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }
        }

        function selectQueue(id) {
            if (selectedQueueId == id) {
                selectedQueueId = null; // Toggle off if clicked again
            } else {
                selectedQueueId = id;
            }
            renderCurrentLists();
        }

        async function recallPatient(id, number, type, labelText) {
            currentCalledId = id;
            const display = document.getElementById('called_number_display');
            const label = document.getElementById('called_number_label');
            const typeDisplay = document.getElementById('called_type_display');

            display.innerText = number;
            display.classList.remove('text-slate-300');
            display.classList.add('text-blue-600', 'pulse-active');
            label.innerText = labelText || 'Now Calling (Recall)';

            typeDisplay.innerText = type;
            typeDisplay.classList.remove('hidden');

            document.getElementById('assign_number_display').innerText = number;
            document.getElementById('assign_type_display').innerText = type;
            document.getElementById('assignBtn').disabled = false;

            document.getElementById('btn-primary-call-text').innerText = 'Recall Patient';
            document.getElementById('btn-skip').disabled = false;
            document.getElementById('btn-done').disabled = false;
            document.getElementById('btn-noshow').disabled = false;

            // REMOVED: announceCurrent(); 
            // We only want to announce if the user explicitly clicks "Recall Patient"
        }

        setInterval(refreshLists, 5000);
        refreshLists();
    </script>
</body>

</html>