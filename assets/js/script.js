// ============================================
// DASHBOARD LOGIC (Real-time via Polling)
// ============================================

let dashboardInterval = null;
let previousQueueState = {}; // Storage for tracking changes
let isVoiceEnabled = true; // Enabled by default now

// Handle browser 'user gesture' requirement
document.addEventListener('click', () => {
    if (window.speechSynthesis) {
        const prime = new SpeechSynthesisUtterance("");
        window.speechSynthesis.speak(prime);
    }
    // Prime Audio for Typecast
    const audio = new Audio();
    audio.play().catch(() => { });
}, { once: true });

function toggleHeader() {
    const header = document.getElementById('main-header');
    const showBtn = document.getElementById('show-header-btn');
    const pagination = document.getElementById('dashboard-pagination');

    if (header.classList.contains('hidden')) {
        header.classList.remove('hidden');
        showBtn.classList.add('hidden');
        if (pagination && pagination.innerHTML.trim() !== '') {
            pagination.classList.remove('hidden');
        }
    } else {
        header.classList.add('hidden');
        showBtn.classList.remove('hidden');
        if (pagination) {
            pagination.classList.add('hidden');
        }
    }
}

// Inactivity/Idle Hiding Logic for "TV Mode"
let idleTimeout;

function resetIdleTimer() {
    const showBtn = document.getElementById('show-header-btn');
    const hideBtn = document.getElementById('hide-header-btn');

    // Show arrows when active
    if (showBtn) {
        showBtn.style.opacity = "1";
        showBtn.style.pointerEvents = "auto";
    }
    if (hideBtn) {
        hideBtn.style.opacity = "1";
        hideBtn.style.pointerEvents = "auto";
    }

    clearTimeout(idleTimeout);
    idleTimeout = setTimeout(() => {
        // Hide only the arrows when idle (after 3 seconds)
        if (showBtn) {
            showBtn.style.opacity = "0";
            showBtn.style.pointerEvents = "none";
        }
        if (hideBtn) {
            hideBtn.style.opacity = "0";
            hideBtn.style.pointerEvents = "none";
        }
    }, 3000);
}

document.addEventListener('mousemove', resetIdleTimer);
document.addEventListener('mousedown', resetIdleTimer);
document.addEventListener('keydown', resetIdleTimer);
document.addEventListener('scroll', resetIdleTimer);

// Initial start
resetIdleTimer();

// ============================================
// SEQUENTIAL ANNOUNCEMENT MANAGER
// Prevents audio overlap by using a strict queue system
// Only ONE announcement plays at a time, others wait in queue
// ============================================
let announcementQueueList = [];
let isAnnouncementProcessing = false;
let isAudioPlaying = false; // Additional lock to prevent overlap

async function announceQueue(number, clinic, isReception = false) {
    if (!isVoiceEnabled) return;
    
    // Safety check: Don't call if the number is empty, 0, 000, or invalid strings
    const numStr = String(number).trim();
    if (!numStr || numStr === '0' || numStr === '000' || numStr === 'null' || numStr === 'undefined') {
        return;
    }

    // Prevent duplicate announcements for the same queue number
    const isAlreadyInQueue = announcementQueueList.some(
        item => item.number === number && item.clinic === clinic
    );

    if (isAlreadyInQueue) {
        console.log(`⏭️ Skipping duplicate announcement: ${number} → ${clinic}`);
        return;
    }

    console.log(`📢 Queue announcement added: ${number} → ${clinic}`);

    // Add to queue
    announcementQueueList.push({ number, clinic, isReception });

    // Trigger processor only if not already processing
    if (!isAnnouncementProcessing && !isAudioPlaying) {
        processAnnouncementQueue();
    }
}

async function processAnnouncementQueue() {
    // Don't process if there's nothing in queue or if already processing
    if (announcementQueueList.length === 0 || isAnnouncementProcessing || isAudioPlaying) {
        return;
    }

    isAnnouncementProcessing = true;
    const { number, clinic, isReception } = announcementQueueList.shift();

    console.log(`🎤 Processing announcement: ${number} → ${clinic} (${announcementQueueList.length} waiting)`);

    // Prepare the text (repeat 2x for clarity)
    // Clean and normalize to exactly 3 digits
    let cleanNumber = number.toString().trim().replace(/^0+/, '');
    if (cleanNumber === '') cleanNumber = '0'; 
    const finalNumber = cleanNumber.padStart(3, '0');

    // Map each digit to a full word to ensure perfect pronunciation (e.g. "zero" instead of "O")
    const digitWords = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    const spokenNumber = finalNumber.split('').map(digit => {
        const d = parseInt(digit, 10);
        return isNaN(d) ? digit : digitWords[d];
    }).join(' ');

    const announcementText = `Patient number ${spokenNumber}, please proceed to ${clinic}.`;
    const textToSpeak = `${announcementText} ${announcementText}`;

    try {
        // --- 1. Attempt Typecast Premium Voice (via PHP Proxy) ---
        const VOICE_ID = 'tc_6412c42d733f60ab8ad369a9'; // Updated to working voice ID

        console.log("🔊 Attempting Typecast TTS for:", textToSpeak);

        const response = await fetch('api.php?action=typecast_tts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                text: textToSpeak,
                voice_id: VOICE_ID,
                model: 'ssfm-v21'
            })
        });

        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`HTTP ${response.status}: ${errorText}`);
        }

        const result = await response.json();

        if (!result.success || !result.audio_base64) {
            console.error("❌ Typecast proxy error:", result);
            throw new Error(result.error || "Failed to generate audio");
        }

        console.log("✅ Typecast audio received, size:", result.audio_base64.length, "bytes (base64)");

        // Convert base64 to blob and create audio URL
        const byteCharacters = atob(result.audio_base64);
        const byteArrays = [];
        const sliceSize = 512;

        for (let offset = 0; offset < byteCharacters.length; offset += sliceSize) {
            const slice = byteCharacters.slice(offset, offset + sliceSize);
            const byteNumbers = new Array(slice.length);
            for (let i = 0; i < slice.length; i++) {
                byteNumbers[i] = slice.charCodeAt(i);
            }
            byteArrays.push(new Uint8Array(byteNumbers));
        }

        const audioBlob = new Blob(byteArrays, { type: 'audio/mpeg' });
        const audioUrl = URL.createObjectURL(audioBlob);

        console.log("🎵 Audio blob created, size:", audioBlob.size, "bytes");

        // Create or get the audio player element (hidden)
        let audioPlayer = document.getElementById('tts-player');
        if (!audioPlayer) {
            audioPlayer = document.createElement('audio');
            audioPlayer.id = 'tts-player';
            audioPlayer.controls = false; // Hidden as requested
            audioPlayer.style.display = 'none'; // Ensure it's not visible
            document.body.appendChild(audioPlayer);
        }

        audioPlayer.src = audioUrl;
        audioPlayer.volume = 1.0;

        // Set playing lock
        isAudioPlaying = true;

        audioPlayer.onended = () => {
            console.log("✅ Audio playback finished");
            URL.revokeObjectURL(audioUrl);
            isAudioPlaying = false; // Release lock

            // Small pause between announcements, then process next
            setTimeout(() => {
                isAnnouncementProcessing = false;
                processAnnouncementQueue();
            }, 1000);
        };

        audioPlayer.onerror = (e) => {
            console.error("❌ Audio playback error:", e);
            isAudioPlaying = false; // Release lock on error
            isAnnouncementProcessing = false;
            processAnnouncementQueue(); // Move to next
        };

        try {
            await audioPlayer.play();
            console.log("▶️ Playing Typecast audio...");
        } catch (playError) {
            console.warn("⚠️ Autoplay was blocked! Browser requires user interaction before playing audio.");
            // Do NOT release lock immediately so they can click play
            // If they don't click play, it will stay locked, but that's better than silent failure.
            // We can add a timeout to auto-release after 15 seconds if they ignore it
            setTimeout(() => {
                if (isAudioPlaying) {
                    console.log("Timeout reached, skipping this audio.");
                    isAudioPlaying = false;
                    isAnnouncementProcessing = false;
                    processAnnouncementQueue();
                }
            }, 15000);
        }

    } catch (e) {
        console.error("❌ Typecast failed:", e.message);
        console.log("⚠️ Falling back to browser TTS...");

        // --- 2. Fallback to Browser Voice (Window Speech Synthesis) ---
        if (window.speechSynthesis) {
            // Cancel any ongoing speech
            window.speechSynthesis.cancel();

            const msg = new SpeechSynthesisUtterance(textToSpeak);
            msg.rate = 0.2;

            // Set playing lock
            isAudioPlaying = true;

            msg.onend = () => {
                console.log("✅ Browser TTS playback finished");
                isAudioPlaying = false; // Release lock

                setTimeout(() => {
                    isAnnouncementProcessing = false;
                    processAnnouncementQueue();
                }, 1000);
            };

            msg.onerror = (e) => {
                console.error("❌ Browser TTS error:", e);
                isAudioPlaying = false; // Release lock on error
                isAnnouncementProcessing = false;
                processAnnouncementQueue();
            };

            window.speechSynthesis.speak(msg);
            console.log("▶️ Playing browser TTS audio...");
        } else {
            // No TTS available at all
            console.warn("⚠️ No TTS available");
            isAudioPlaying = false;
            isAnnouncementProcessing = false;
            processAnnouncementQueue();
        }
    }
}

// -------------------------------------------------------------------------
// HIGH-PERFORMANCE MARQUEE ENGINE (requestAnimationFrame)
// -------------------------------------------------------------------------
let marqueeInstances = {}; // Map of clinic_number -> MarqueeController
let lastMarqueeFrameTime = performance.now();

class MarqueeController {
    constructor(containerId, text) {
        this.containerId = containerId;
        this.text = text;
        this.pos = 0;
        this.pixelsPerSecond = 50;
        this.textWidth = 0;
        this.initialized = false;
        this.lastUpdate = performance.now();
    }

    init() {
        const container = document.getElementById(this.containerId);
        if (!container) return;

        // Create the two-copy track structure
        container.innerHTML = `
            <div class="marquee-track" style="transform: translateX(0px)">
                <span class="marquee-item">${this.text}</span>
                <span class="marquee-item">${this.text}</span>
            </div>
        `;
        
        const firstItem = container.querySelector('.marquee-item');
        if (firstItem) {
            this.textWidth = firstItem.offsetWidth;
            this.initialized = true;
        }
    }

    update(now) {
        if (!this.initialized) {
            this.init();
            return;
        }

        const deltaTime = (now - this.lastUpdate) / 1000;
        this.lastUpdate = now;

        const container = document.getElementById(this.containerId);
        if (!container) return;

        const track = container.querySelector('.marquee-track');
        if (!track) return;

        // Move left
        this.pos -= this.pixelsPerSecond * deltaTime;

        // Seamless reset logic: When the first copy is fully out, add its width back
        if (this.pos <= -this.textWidth) {
            this.pos += this.textWidth;
        }

        track.style.transform = `translateX(${this.pos}px)`;
    }

    // Refresh if text changed
    refresh(newText) {
        if (this.text !== newText) {
            this.text = newText;
            this.initialized = false;
            this.pos = 0;
        }
    }
}

function runMarqueeLoop(now) {
    Object.values(marqueeInstances).forEach(m => m.update(now));
    requestAnimationFrame(runMarqueeLoop);
}
requestAnimationFrame(runMarqueeLoop);

// -------------------------------------------------------------------------
// CORE SYSTEM STATE
// -------------------------------------------------------------------------
function startDashboardPolling() {
    fetchDashboard();
    if (dashboardInterval) clearInterval(dashboardInterval);
    dashboardInterval = setInterval(fetchDashboard, 800);
}

async function fetchDashboard() {
    try {
        // Cache-busting ensures we always get the freshest state from the server
        const res = await fetch(`api.php?action=dashboard&_t=${Date.now()}`);
        const result = await res.json();

        // Handle Reception Call tracking
        if (result.reception) {
            const r = result.reception;
            const rTimestamp = new Date(r.updated_at).getTime();
            const prevRTimestamp = previousQueueState['reception'] || 0;

            // ONLY announce if the timestamp has increased and we have a valid number
            if (prevRTimestamp > 0 && rTimestamp > prevRTimestamp && r.queue_number && r.queue_number !== '' && r.queue_number !== '000') {
                console.log(`🔔 Reception Announcement Triggered: ${prevRTimestamp} -> ${rTimestamp}`);
                announceQueue(r.queue_number, "Registration", true);
            }
            previousQueueState['reception'] = rTimestamp;
        }

        renderDashboard(result.clinics || []);
    } catch (e) {
        console.error('Error fetching dashboard', e);
    }
}

// Pagination state
let dashboardCurrentPage = 1;
const DASHBOARD_ITEMS_PER_PAGE = 15;

function setDashboardPage(page) {
    dashboardCurrentPage = page;
    fetchDashboard();
}

function renderDashboard(data) {
    const grid = document.getElementById('dashboard-grid');
    const paginationContainer = document.getElementById('dashboard-pagination');
    if (!grid) return;

    if (!data || data.length === 0) {
        grid.innerHTML = '<div class="col-span-full text-center py-10 text-slate-500 text-xl font-medium">No clinics found. Please run setup.</div>';
        return;
    }

    // Pre-calculate last name conflicts for better display
    const allDoctorNames = data.map(item => item.doctor_name).filter(n => n && n !== 'VACANT');
    const getFormattedName = (fullName) => {
        if (!fullName || fullName === 'VACANT') return 'VACANT';

        let clean = fullName.replace(/^(Dr\.|DR\.|Dr|DR)\s+/i, '').trim();
        let parts = clean.split(/\s+/);
        if (parts.length < 2) return clean;

        let firstName = parts[0];
        let lastName = parts[parts.length - 1];

        const count = allDoctorNames.filter(n => {
            let c = n.replace(/^(Dr\.|DR\.|Dr|DR)\s+/i, '').trim();
            let p = c.split(/\s+/);
            return p.length >= 2 && p[p.length - 1].toLowerCase() === lastName.toLowerCase();
        }).length;

        return (count > 1) ? `DR. ${firstName.charAt(0)}. ${lastName}` : `DR. ${lastName}`;
    };

    // Calculate pagination slices
    const totalItems = data.length;
    const totalPages = Math.ceil(totalItems / DASHBOARD_ITEMS_PER_PAGE);

    if (dashboardCurrentPage > totalPages && totalPages > 0) dashboardCurrentPage = totalPages;
    const startIndex = (dashboardCurrentPage - 1) * DASHBOARD_ITEMS_PER_PAGE;
    const endIndex = startIndex + DASHBOARD_ITEMS_PER_PAGE;
    const paginatedData = data.slice(startIndex, endIndex);

    // 1. Audio tracking for Clinics (NOW LIMITED TO VISIBLE ITEMS ONLY)
    paginatedData.forEach(item => {
        const clinicKey = `clinic_${item.clinic_number}`;
        const isServing = item.status === 'serving' && item.doctor_name && item.doctor_name !== 'VACANT';
        const callTimestamp = parseInt(item.last_called || 0);
        const prevTimestamp = previousQueueState[clinicKey] || 0;

        // ONLY announce if the timestamp has increased and it's visible on this page
        if (prevTimestamp > 0 && callTimestamp > prevTimestamp && isServing && item.queue_number) {
            console.log(`🔔 Visible Clinic Call: ${item.queue_number} in ${item.clinic_number} (Time: ${prevTimestamp} -> ${callTimestamp})`);
            announceQueue(item.queue_number, item.clinic_number);
        }

        // ALWAYS update the tracked timestamp so we don't have stale data after a skip/done
        previousQueueState[clinicKey] = callTimestamp;
    });

    // 2. Render/Update the grid cards
    paginatedData.forEach(item => {
        const isServing = item.status === 'serving' && item.doctor_name && item.doctor_name !== 'VACANT';
        const displayName = getFormattedName(item.doctor_name);
        const cardId = `clinic-card-${item.clinic_number.replace(/\s+/g, '-')}`;
        const marqueeContainerId = `marquee-cont-${item.clinic_number.replace(/\s+/g, '-')}`;

        let card = document.getElementById(cardId);
        
        // Create the card skeleton if it doesn't exist
        if (!card) {
            card = document.createElement('div');
            card.id = cardId;
            card.innerHTML = `
                <div class="flex justify-between items-start mb-4 shrink-0">
                    <div>
                        <div class="clinic-num-label text-xl xl:text-2xl 2xl:text-3xl font-black text-slate-900 tracking-tighter leading-none mb-1.5"></div>
                        <div class="flex items-center gap-1.5 min-h-[16px]">
                            <div class="status-dot w-1.5 h-1.5 rounded-full"></div>
                            <div class="doc-name-label text-slate-500 font-bold uppercase tracking-widest text-[9px] xl:text-[11px] 2xl:text-xs truncate max-w-[80px] xl:max-w-[120px]"></div>
                        </div>
                    </div>
                    <div class="bg-brand-soft px-2.5 py-1 2xl:py-1.5 rounded-xl border border-brand-blue/10 flex items-center gap-1.5 shadow-sm">
                        <span class="wait-count-label text-brand-blue font-black text-sm xl:text-base 2xl:text-xl leading-none"></span>
                        <span class="text-[8px] xl:text-[10px] 2xl:text-[11px] font-bold text-slate-400 uppercase tracking-tighter leading-none mt-0.5">Wait</span>
                    </div>
                </div>

                <div class="card-body-container flex items-stretch gap-0 flex-grow border-2 border-slate-100/60 rounded-2xl overflow-hidden bg-slate-50/50">
                    <div class="flex-1 p-2 xl:p-3 flex flex-col items-center justify-center border-r-2 border-slate-100/60 text-center relative overflow-hidden">
                        <div class="absolute top-2 left-1/2 -translate-x-1/2 text-[9px] xl:text-[11px] 2xl:text-xs font-black text-slate-400/80 uppercase tracking-[0.2em]">NOW</div>
                        <div class="now-serving-slot flex-grow flex flex-col items-center justify-center w-full mt-4">
                            <!-- Dynamic Content -->
                        </div>
                    </div>

                    <div class="flex-1 p-2 xl:p-3 flex flex-col bg-white relative">
                        <div class="text-[9px] xl:text-[11px] 2xl:text-xs font-black text-slate-300 uppercase tracking-[0.2em] mb-3 text-center">NEXT</div>
                        <div class="waiting-list-slot flex flex-wrap gap-1.5 xl:gap-2 justify-center content-start flex-grow overflow-hidden px-1">
                            <!-- Dynamic Content -->
                        </div>
                    </div>
                </div>
            `;
            grid.appendChild(card);
        }

        // --- GRANULAR UPDATES (Don't reset innerHTML of the card!) ---
        const baseClasses = 'bg-white rounded-2xl p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] border-t-[6px] relative overflow-hidden transition-all transform hover:shadow-xl h-full flex flex-col';
        const statusClasses = isServing ? 'border-brand-blue' : 'border-slate-200 opacity-80';
        card.className = `${baseClasses} ${statusClasses}`;

        card.querySelector('.clinic-num-label').innerText = item.clinic_number;
        card.querySelector('.doc-name-label').innerText = displayName;
        card.querySelector('.wait-count-label').innerText = item.waiting_count;
        
        const dot = card.querySelector('.status-dot');
        dot.className = `status-dot w-1.5 h-1.5 rounded-full ${item.doctor_name && item.doctor_name !== 'VACANT' ? 'bg-emerald-500 animate-pulse' : 'bg-emerald-500'}`;

        // Update NOW SERVING area
        const nowSlot = card.querySelector('.now-serving-slot');
        if (isServing && item.queue_number) {
            // Check if we need to update the structure (only if it changed from VACANT)
            if (!nowSlot.querySelector('.serving-num-text')) {
                nowSlot.innerHTML = `
                    <div class="serving-num-text text-4xl xl:text-5xl 2xl:text-6xl font-black text-brand-blue leading-none mb-2 tracking-tighter"></div>
                    <div id="${marqueeContainerId}" class="marquee-viewport px-2"></div>
                `;
            }
            nowSlot.querySelector('.serving-num-text').innerText = item.queue_number;
            
            // Handle Marquee
            if (marqueeInstances[item.clinic_number]) {
                marqueeInstances[item.clinic_number].refresh(item.patient_name);
            } else {
                marqueeInstances[item.clinic_number] = new MarqueeController(marqueeContainerId, item.patient_name);
            }
        } else {
            nowSlot.innerHTML = `<div class="text-xs xl:text-sm 2xl:text-base font-black text-slate-300 uppercase tracking-widest italic">VACANT</div>`;
            delete marqueeInstances[item.clinic_number];
        }

        // Update NEXT WAITING area
        const waitSlot = card.querySelector('.waiting-list-slot');
        if (isServing && item.waiting_list) {
            const nums = item.waiting_list.split(',').slice(0, 6);
            waitSlot.innerHTML = nums.map(num => `
                <span class="px-2 py-1 bg-slate-50 border-2 border-slate-100 rounded-lg text-[10px] 2xl:text-xs font-black text-slate-500 shadow-sm">
                    ${num.trim()}
                </span>
            `).join('');
        } else {
            waitSlot.innerHTML = '<div class="flex-grow flex items-center justify-center text-[10px] xl:text-xs 2xl:text-sm italic font-bold text-slate-200">None</div>';
        }
    });

    // Cleanup old cards (that are no longer on this page)
    const activeIds = paginatedData.map(item => `clinic-card-${item.clinic_number.replace(/\s+/g, '-')}`);
    Array.from(grid.children).forEach(child => {
        if (child.id && !activeIds.includes(child.id)) {
            grid.removeChild(child);
        }
    });

    // Render pagination controls
    if (paginationContainer) {
        if (totalPages > 1) {
            let paginationHtml = `
                <button onclick="setDashboardPage(${dashboardCurrentPage - 1})" ${dashboardCurrentPage === 1 ? 'disabled' : ''} 
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest transition-all shadow-sm
                    ${dashboardCurrentPage === 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-brand-blue hover:text-white border border-slate-200'}">
                    Prev
                </button>
                <div class="text-xs font-black text-slate-400 uppercase tracking-widest px-4 border-x border-slate-100 flex items-center gap-1.5 h-full">
                    Page <span class="text-brand-blue font-black text-sm">${dashboardCurrentPage}</span> of ${totalPages}
                </div>
                <button onclick="setDashboardPage(${dashboardCurrentPage + 1})" ${dashboardCurrentPage === totalPages ? 'disabled' : ''} 
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest transition-all shadow-sm
                    ${dashboardCurrentPage === totalPages ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-brand-blue hover:text-white border border-slate-200'}">
                    Next
                </button>
            `;
            paginationContainer.innerHTML = paginationHtml;

            // Only unhide if TV Mode header is NOT hidden
            const header = document.getElementById('main-header');
            if (header && !header.classList.contains('hidden')) {
                paginationContainer.classList.remove('hidden');
            }
        } else {
            paginationContainer.classList.add('hidden');
            paginationContainer.innerHTML = '';
        }
    }
}

// ============================================
// REGISTRATION LOGIC
// ============================================
if (document.getElementById('registrationForm')) {
    const docSelect = document.getElementById('doctor_id');
    const clinInput = document.getElementById('clinic_id');
    const clinManual = document.getElementById('clinic_id_manual');
    const clinDisplay = document.getElementById('clinic_display');
    const clinLabel = document.getElementById('clinic_label');
    const clinText = document.getElementById('clinic_name_text');
    const clinIndicator = document.getElementById('clinic_status_indicator');
    const nextQueuePreview = document.getElementById('next_queue_preview');

    const updateNextQueuePreview = async () => {
        if (!nextQueuePreview) return;
        try {
            const res = await fetch('api.php?action=get_next_queue');
            const data = await res.json();
            if (data.success) {
                nextQueuePreview.innerText = data.next_queue;
            }
        } catch (e) {
            console.error('Error fetching next queue', e);
        }
    };

    const updateClinicForDoctor = async (dId) => {
        // Reset view
        if (clinDisplay) clinDisplay.classList.remove('hidden');
        if (clinManual) clinManual.classList.add('hidden');
        if (clinLabel) clinLabel.innerText = 'Active Clinic Location';

        if (!dId) {
            if (clinText) {
                clinText.innerText = 'Select a doctor first';
                clinText.classList.remove('text-blue-600', 'text-amber-600', 'text-rose-500');
                clinText.classList.add('text-slate-400');
            }
            if (clinIndicator) clinIndicator.className = 'w-2.5 h-2.5 rounded-full bg-slate-300';
            if (clinInput) clinInput.value = '';
            return;
        }

        if (clinText) clinText.innerText = 'Detecting Clinic...';
        if (clinIndicator) clinIndicator.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse';

        try {
            const res = await fetch(`api.php?action=get_doctor_clinic&doctor_id=${dId}`);
            const data = await res.json();

            if (data.success && data.clinic_id) {
                if (clinText) {
                    clinText.innerText = data.clinic_name;
                    clinText.classList.remove('text-slate-400', 'text-amber-600', 'text-rose-500', 'text-slate-500');
                    clinText.classList.add('text-blue-600');
                }
                if (clinIndicator) clinIndicator.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.6)]';
                if (clinInput) clinInput.value = data.clinic_id;
            } else {
                // If doctor is not logged in
                if (clinText) {
                    clinText.innerText = 'Doctor not logged in to a clinic';
                    clinText.classList.remove('text-blue-600', 'text-amber-600', 'text-rose-500', 'text-slate-400');
                    clinText.classList.add('text-slate-500');
                }
                if (clinIndicator) clinIndicator.className = 'w-2.5 h-2.5 rounded-full bg-slate-400';

                // Still allow registration by defaulting to terminal clinic if available, otherwise 0
                if (clinInput) clinInput.value = (typeof terminalClinicId !== 'undefined' && terminalClinicId) ? terminalClinicId : '0';
            }
        } catch (e) {
            console.error('Error fetching doctor clinic', e);
            if (clinText) clinText.innerText = 'System Error';
            if (clinIndicator) clinIndicator.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
        }
    };

    if (docSelect && clinInput) {
        docSelect.addEventListener('change', () => updateClinicForDoctor(docSelect.value));

        // Run on load if a doctor is pre-selected
        if (docSelect.value) {
            updateClinicForDoctor(docSelect.value);
        } else {
            if (clinText) {
                clinText.innerText = 'Select a doctor first';
                clinText.classList.add('text-slate-400');
            }
        }

        // Initial queue preview
        updateNextQueuePreview();
    }

    const confirmModal = document.getElementById('confirmModal');
    const confirmContent = document.getElementById('confirmContent');
    const btnConfirm = document.getElementById('confirmPrint');
    const btnCancel = document.getElementById('cancelPrint');

    const openConfirmModal = () => {
        if (!confirmModal) return;
        confirmModal.classList.remove('hidden');
        setTimeout(() => {
            confirmContent.classList.remove('scale-95', 'opacity-0');
            confirmContent.classList.add('scale-100', 'opacity-100');
        }, 10);
    };

    const closeConfirmModal = () => {
        if (!confirmModal) return;
        confirmContent.classList.remove('scale-100', 'opacity-100');
        confirmContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => confirmModal.classList.add('hidden'), 300);
    };

    if (btnCancel) btnCancel.onclick = closeConfirmModal;

    const executeRegistration = async () => {
        const dId = document.getElementById('doctor_id').value;
        const cId = document.getElementById('clinic_id').value;
        const pTypeEl = document.getElementById('patient_type');
        const pType = pTypeEl ? pTypeEl.value : 'Regular';
        const docName = dId ? docSelect.options[docSelect.selectedIndex].text : 'Common Queue';

        // 1. Close Confirm Modal immediately to show responsiveness
        closeConfirmModal();

        // 2. Create a hidden iframe for silent printing
        let printFrame = document.getElementById('print-frame');
        if (!printFrame) {
            printFrame = document.createElement('iframe');
            printFrame.id = 'print-frame';
            printFrame.style.position = 'fixed';
            printFrame.style.right = '0';
            printFrame.style.bottom = '0';
            printFrame.style.width = '0';
            printFrame.style.height = '0';
            printFrame.style.border = '0';
            document.body.appendChild(printFrame);
        }

        try {
            const res = await fetch('api.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    doctor_id: parseInt(dId),
                    clinic_id: parseInt(cId),
                    patient_type: pType
                })
            });
            const data = await res.json();

            if (data.success) {
                // 3. Prepare print data
                const qNum = data.queue_number;

                // 4. Print Receipt in the hidden iframe
                fillAndPrintReceipt(printFrame, docName, pType, qNum);

                // 5. Show Success Notification
                if (typeof showAlert !== 'undefined') {
                    showAlert("Queue number printed successfully", "success");
                    setTimeout(() => { if (typeof closeAlert !== 'undefined') closeAlert(); }, 3000);
                }

                // 6. Reset Form
                document.getElementById('registrationForm').reset();
                updateNextQueuePreview();
            } else {
                if (typeof showAlert !== 'undefined') showAlert("Queue number print error: " + data.error);
            }
        } catch (e) {
            console.error('Registration failed', e);
            if (typeof showAlert !== 'undefined') showAlert("Queue number print error: Connection failed");
        }
    };

    if (btnConfirm) btnConfirm.onclick = executeRegistration;
}

// ============================================
// KIOSK LOGIC
// ============================================

const kioskRegister = async (type) => {
    // 1. Prepare UI Feedback (Silent processing)
    const nextQueuePreview = document.getElementById('next_queue_preview');
    const originalPreview = nextQueuePreview ? nextQueuePreview.innerText : '---';
    if (nextQueuePreview) nextQueuePreview.innerText = 'PRINTING...';

    let pType = type;

    // 3. Create a hidden iframe for silent printing
    let printFrame = document.getElementById('print-frame');
    if (!printFrame) {
        printFrame = document.createElement('iframe');
        printFrame.id = 'print-frame';
        printFrame.style.position = 'fixed';
        printFrame.style.right = '0';
        printFrame.style.bottom = '0';
        printFrame.style.width = '0';
        printFrame.style.height = '0';
        printFrame.style.border = '0';
        document.body.appendChild(printFrame);
    }

    try {
        const res = await fetch('api.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                doctor_id: 0, // Kiosk doesn't assign doctor immediately
                clinic_id: 0, // Kiosk doesn't assign clinic immediately
                patient_type: pType
            })
        });
        const data = await res.json();

        if (data.success) {
            const qNum = data.queue_number;

            // 4. Print Receipt
            fillAndPrintReceipt(printFrame, "Common Queue", type, qNum);

            // 5. Success Notification
            if (typeof showAlert !== 'undefined') {
                showAlert(`Queue number ${qNum} printed!`, "success");
                setTimeout(() => { if (typeof closeAlert !== 'undefined') closeAlert(); }, 3000);
            }
        } else {
            if (typeof showAlert !== 'undefined') showAlert("Registration error: " + data.error);
        }
    } catch (e) {
        console.error('Kiosk registration failed', e);
        if (typeof showAlert !== 'undefined') showAlert("Connection error. Please try again.");
    } finally {
        // Refresh preview
        if (typeof updateNextQueuePreview !== 'undefined') {
            updateNextQueuePreview();
        } else if (nextQueuePreview) {
            nextQueuePreview.innerText = originalPreview;
        }
    }
};

// ============================================
// DOCTOR PORTAL LOGIC (Real-time via Polling)
// ============================================

let activeClinicId = null;
let doctorInterval = null;
let doctorSelectedId = null; // New: Track manual selection in doctor portal

// Only enable if on the doctor page
if (document.getElementById('doctor-main')) {
    activeClinicId = typeof userRelationId !== 'undefined' ? userRelationId : null;
    const clinicName = typeof userClinicName !== 'undefined' ? userClinicName : 'Unknown Clinic';

    // Auto-reveal the panel regardless (since sidebar is gone)
    const panel = document.getElementById('doctor-panel');
    if (panel) {
        panel.classList.remove('hidden');
        document.getElementById('current-clinic-name').innerText = clinicName;

        if (activeClinicId && activeClinicId !== 'null') {
            startDoctorPolling();
        } else {
            document.getElementById('clinic-state-badge').innerText = 'NO CLINIC ASSIGNED';
            document.getElementById('clinic-state-badge').className = 'px-5 py-2 rounded-full text-sm font-black tracking-widest uppercase bg-red-100 text-red-800 border border-red-200';
        }
    }
}

function startDoctorPolling() {
    fetchDoctorState();
    if (doctorInterval) clearInterval(doctorInterval);
    doctorInterval = setInterval(fetchDoctorState, 3000);
}

async function fetchDoctorState() {
    if (!activeClinicId || activeClinicId === 'null') return;
    try {
        const docIdParam = typeof userDoctorId !== 'undefined' ? `&doctor_id=${userDoctorId}` : '';
        // Use cache-busting timestamp to ensure fresh state
        const res = await fetch(`api.php?action=doctor_state&clinic_id=${activeClinicId}${docIdParam}&_t=${Date.now()}`);
        const data = await res.json();
        renderDoctorState(data);
    } catch (e) {
        console.error('Failed state fetch', e);
    }
}

function renderDoctorState(data) {
    if (!data || !data.clinic_status) return;

    const badge = document.getElementById('clinic-state-badge');
    badge.innerText = data.clinic_status.toUpperCase();

    const markDoneBtn = document.getElementById('btn-mark-done');
    const markNoShowBtn = document.getElementById('btn-mark-noshow');
    const callNextBtn = document.getElementById('btn-call-next');
    const callNextBtnText = document.getElementById('btn-call-next-text');
    const skipBtn = document.getElementById('btn-skip');

    if (data.clinic_status === 'serving') {
        badge.className = 'px-5 py-2 rounded-full text-sm font-black tracking-widest uppercase bg-blue-100 text-blue-800 border border-blue-200';
        document.getElementById('serving-num').innerText = data.queue_number;
        document.getElementById('serving-name').innerText = data.patient_name;
        if (markDoneBtn) markDoneBtn.disabled = false;
        if (markNoShowBtn) markNoShowBtn.disabled = false;
        if (skipBtn) skipBtn.disabled = false;

        // If we selected someone else in the queue, we're calling a new patient.
        // Otherwise, we are recalling the active patient.
        if (!doctorSelectedId || doctorSelectedId == data.queue_id) {
            if (callNextBtnText) callNextBtnText.innerText = 'Recall Patient';
            if (callNextBtn) callNextBtn.onclick = callAgain;
        } else {
            // Check if selected patient is from history (skipped/noshow)
            const isInHistory = data.history_list && data.history_list.some(p => p.id == doctorSelectedId);
            
            if (isInHistory) {
                if (callNextBtnText) callNextBtnText.innerText = 'Recall Patient';
                if (callNextBtn) callNextBtn.onclick = recallSpecificPatient;
            } else {
                if (callNextBtnText) callNextBtnText.innerText = 'Call Patient';
                if (callNextBtn) callNextBtn.onclick = openCallNextModal;
            }
        }
    } else {
        badge.className = 'px-5 py-2 rounded-full text-sm font-black tracking-widest uppercase bg-slate-100 text-slate-600 border border-slate-200';
        document.getElementById('serving-num').innerText = '--';
        document.getElementById('serving-name').innerText = 'No patient serving';
        if (markDoneBtn) markDoneBtn.disabled = true;
        if (markNoShowBtn) markNoShowBtn.disabled = true;
        if (skipBtn) skipBtn.disabled = true;

        // Check if a patient from history is selected even while vacant
        const isInHistory = data.history_list && data.history_list.some(p => p.id == doctorSelectedId);
        
        if (isInHistory) {
            if (callNextBtnText) callNextBtnText.innerText = 'Recall Patient';
            if (callNextBtn) callNextBtn.onclick = recallSpecificPatient;
        } else {
            if (callNextBtnText) callNextBtnText.innerText = 'Call Patient';
            if (callNextBtn) callNextBtn.onclick = openCallNextModal;
        }
    }

    // Render Queue Sidebar
    const sidebar = document.getElementById('queue-sidebar');
    const queueList = document.getElementById('queue-list');
    const queueBadge = document.getElementById('queue-count-badge');

    if (sidebar && queueList) {
        sidebar.classList.remove('hidden');
        sidebar.classList.add('flex'); // because it has hidden md:flex before, wait it had hidden flex-col

        let waitCount = 0;
        let html = '';

        if (data.waiting_list_details && data.waiting_list_details.length > 0) {
            waitCount = data.waiting_list_details.length;
            data.waiting_list_details.forEach((p, idx) => {
                const isNext = idx === 0 && !doctorSelectedId;
                const isSelected = doctorSelectedId == p.id;
                html += `
                    <div class="group ${isSelected ? 'border-brand-blue bg-blue-50/30' : 'bg-slate-50 border-slate-100'} border p-3 rounded-2xl flex justify-between items-center transition-all hover:shadow-md cursor-pointer relative overflow-hidden" onclick="selectDoctorQueue('${p.id}')">
                        ${isSelected ? '<div class="absolute left-0 top-0 bottom-0 w-1 bg-brand-blue"></div>' : ''}
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <input type="radio" name="doctor_queue_select" value="${p.id}" ${isSelected ? 'checked' : ''} 
                                    class="w-4 h-4 border-2 border-slate-300 rounded-full checked:border-brand-blue checked:bg-brand-blue appearance-none transition-all cursor-pointer">
                                ${isSelected ? '<svg class="w-2.5 h-2.5 text-white absolute top-1 left-0.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>' : ''}
                            </div>
                            <div>
                                <div class="text-[9px] font-black uppercase tracking-widest ${isSelected ? 'text-brand-blue' : 'text-slate-400'} mb-0.5">
                                    ${isSelected ? 'Selected' : (isNext ? 'Next up' : 'Waiting')}
                                </div>
                                <div class="text-sm font-bold ${isSelected ? 'text-brand-blue' : 'text-slate-800'} truncate max-w-[130px]">${p.patient_name || 'Walk-in'}</div>
                            </div>
                        </div>
                        <div class="text-xl font-black ${isSelected || isNext ? 'text-blue-600 bg-blue-50 border-blue-100' : 'text-slate-400 bg-slate-100 border-slate-200'} px-3 py-1 rounded-lg border min-w-[3rem] text-center transition-colors drop-shadow-sm">${p.queue_number}</div>
                    </div>
                `;
            });
        } else {
            html = '<div class="text-center text-slate-400 py-10 font-bold text-sm bg-slate-50 rounded-2xl border border-dashed border-slate-200">No patients in<br>queue right now!</div>';
        }

        queueList.innerHTML = html;
        if (queueBadge) {
            queueBadge.innerText = waitCount;
            if (waitCount > 0) {
                queueBadge.className = 'bg-rose-500 text-white text-xs px-2 py-0.5 rounded-full font-bold shadow-sm animate-pulse';
            } else {
                queueBadge.className = 'bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded-full font-bold';
            }
        }

        // Disable "Call Next" button ONLY if no patients are waiting AND no history item is selected
        if (callNextBtn) {
            const hasSelection = !!doctorSelectedId;
            callNextBtn.disabled = (waitCount === 0 && !hasSelection);
        }
    }

    // Render History Sidebar
    const histSidebar = document.getElementById('history-sidebar');
    const histDoneList = document.getElementById('history-list-done');
    const histSkippedList = document.getElementById('history-list-skipped');

    if (histSidebar && histDoneList && histSkippedList) {
        // Show the history sidebar (remove hidden, lg:flex is already in HTML)
        histSidebar.classList.remove('hidden');

        let doneHtml = '';
        let skippedHtml = '';
        let noshowHtml = '';
        let doneCount = 0;
        let skippedCount = 0;
        let noshowCount = 0;

        if (data.history_list && data.history_list.length > 0) {
            data.history_list.forEach(p => {
                const isSkipped = p.status === 'skipped';
                const isNoShow = p.status === 'noshow' || p.status === 'clinic_noshow';

                if (isSkipped) {
                    skippedCount++;
                } else if (isNoShow) {
                    noshowCount++;
                } else {
                    doneCount++;
                }

                const isSelected = doctorSelectedId == p.id;
                const displayStatus = isNoShow ? 'NO-SHOW' : (p.status === 'done' ? 'COMPLETED' : 'SKIPPED');
                const accentClass = isNoShow ? 'rose' : (p.status === 'done' ? 'emerald' : 'amber');

                const itemHtml = `
                    <div class="group ${isSelected ? `border-${accentClass}-500 bg-${accentClass}-50/30` : 'bg-slate-50 border-slate-100'} border p-3 rounded-2xl flex justify-between items-center transition-all hover:shadow-md cursor-pointer relative overflow-hidden" 
                        ${isSkipped || isNoShow ? `onclick="selectDoctorQueue('${p.id}')"` : ''}>
                        ${isSelected ? `<div class="absolute left-0 top-0 bottom-0 w-1 bg-${accentClass}-500"></div>` : ''}
                        <div class="flex items-center gap-3 truncate">
                            ${isSkipped || isNoShow ? `
                            <div class="relative shrink-0">
                                <input type="radio" name="doctor_queue_select" value="${p.id}" ${isSelected ? 'checked' : ''} 
                                    class="w-4 h-4 border-2 border-slate-300 rounded-full checked:border-${accentClass}-500 checked:bg-${accentClass}-500 appearance-none transition-all cursor-pointer">
                                ${isSelected ? `<svg class="w-2.5 h-2.5 text-white absolute top-1 left-0.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>` : ''}
                            </div>
                            ` : ''}
                            <div class="truncate">
                                <div class="text-[9px] font-black uppercase tracking-widest ${isSelected ? `text-${accentClass}-600` : `text-${accentClass}-500`} mb-0.5">
                                    ${isSelected ? 'Selected' : displayStatus}
                                </div>
                                <div class="text-sm font-bold ${isSelected ? `text-${accentClass}-700` : 'text-slate-800'} truncate" title="${p.patient_name || 'Walk-in'}">${p.patient_name || 'Walk-in'}</div>
                            </div>
                        </div>
                        <div class="text-xl font-black ${isSelected ? `text-${accentClass}-700 bg-${accentClass}-100 border-${accentClass}-200` : (p.status === 'done' ? 'text-emerald-700 bg-emerald-100 border-emerald-200' : (isNoShow ? 'text-rose-700 bg-rose-100 border-rose-200' : 'text-slate-400 bg-slate-100 border-slate-200'))} px-3 py-1 rounded-lg border min-w-[3rem] text-center transition-colors drop-shadow-sm shrink-0">${p.queue_number}</div>
                    </div>
                `;

                if (isSkipped) {
                    skippedHtml += itemHtml;
                } else if (isNoShow) {
                    noshowHtml += itemHtml;
                } else {
                    doneHtml += itemHtml;
                }
            });
        }

        // Show empty state if no history
        if (!doneHtml) {
            doneHtml = '<div class="text-center text-slate-400 py-10 font-bold text-sm bg-slate-50 rounded-2xl border border-dashed border-slate-200">No completed patients</div>';
        }
        if (!skippedHtml) {
            skippedHtml = '<div class="text-center text-slate-400 py-10 font-bold text-[10px] uppercase bg-slate-50 rounded-2xl border border-dashed border-slate-200">No skipped patients</div>';
        }
        if (!noshowHtml) {
            noshowHtml = '<div class="text-center text-slate-400 py-10 font-bold text-[10px] uppercase bg-slate-50 rounded-2xl border border-dashed border-slate-200">No no-show patients</div>';
        }

        const histNoshowList = document.getElementById('history-list-noshow');
        histDoneList.innerHTML = doneHtml;
        histSkippedList.innerHTML = skippedHtml;
        if (histNoshowList) histNoshowList.innerHTML = noshowHtml;

        // Update counts
        const countDoneSpan = document.getElementById('count-done');
        if (countDoneSpan) {
            countDoneSpan.innerText = `(${doneCount})`;
        }

        const countNoshowSpan = document.getElementById('count-noshow');
        if (countNoshowSpan) {
            countNoshowSpan.innerText = `(${noshowCount})`;
        }

        const countSkippedSpan = document.getElementById('count-skipped');
        if (countSkippedSpan) {
            if (skippedCount > 0) {
                countSkippedSpan.innerHTML = `(${skippedCount}) <span class="inline-block w-2.5 h-2.5 bg-rose-500 rounded-full ml-1 animate-pulse shadow-sm"></span>`;
                countSkippedSpan.className = 'text-rose-600 font-bold flex items-center justify-center';
            } else {
                countSkippedSpan.innerHTML = `(0)`;
                countSkippedSpan.className = 'opacity-70 flex items-center justify-center';
            }
        }
    }
}

async function manageAction(actionUrl, extraData = {}) {
    if (!activeClinicId) return;
    try {
        const payload = { clinic_id: activeClinicId, ...extraData };
        const res = await fetch(actionUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        const msgBox = document.getElementById('action-msg');

        if (!data.success) {
            msgBox.classList.remove('hidden');
            msgBox.className = 'mt-8 p-5 rounded-xl text-center font-bold text-lg bg-red-50 text-red-800 border-2 border-red-200';
            msgBox.innerText = data.error || 'Error performing action';

            // hide error message after 5 seconds to prevent it from getting stuck
            setTimeout(() => msgBox.classList.add('hidden'), 5000);
            return false;
        } else {
            // on success, we immediately hide any previous error messages
            msgBox.classList.add('hidden');
            return true;
        }
    } catch (e) {
        console.error('Action failed', e);
        return false;
    }
}

function openCallNextModal() {
    // We skip the modal and call immediately to match the registration module's workflow
    confirmCallNext();
}

function closeCallNextModal() {
    const modal = document.getElementById('call-next-modal');
    if (modal) modal.classList.add('hidden');
}

async function confirmCallNext() {
    closeCallNextModal();
    const extraData = doctorSelectedId ? { queue_id: parseInt(doctorSelectedId) } : {};
    await manageAction('api.php?action=call_next', extraData);

    doctorSelectedId = null; // Clear selection after call
    await fetchDoctorState();
}

async function recallSpecificPatient() {
    if (!doctorSelectedId) return;
    const success = await manageAction('api.php?action=recall_patient', { queue_id: doctorSelectedId });
    if (success) {
        doctorSelectedId = null; // Clear selection after recall
        await fetchDoctorState();
    }
}

async function callAgain() {
    const btn = document.getElementById('btn-call-next');
    if (btn) btn.classList.add('animate-pulse', 'ring-4', 'ring-blue-200');
    
    const success = await manageAction('api.php?action=call_again');
    
    if (success) {
        showAlert("Recall triggered.", "success");
        fetchDoctorState();
    }
    
    if (btn) {
        setTimeout(() => btn.classList.remove('animate-pulse', 'ring-4', 'ring-blue-200'), 1000);
    }
}

async function markDone() {
    const success = await manageAction('api.php?action=mark_done');
    if (success) {
        showAlert("Patient marked as completed.", "success");
        toggleHistoryTab('done');
        fetchDoctorState();
    }
}

async function markNoshow() {
    const success = await manageAction('api.php?action=mark_noshow');
    if (success) {
        showAlert("Patient marked as no-show.", "info");
        toggleHistoryTab('noshow');
        fetchDoctorState();
    }
}

async function markSkipped() {
    const success = await manageAction('api.php?action=mark_skipped');
    if (success) {
        showAlert("Patient skipped.", "info");
        toggleHistoryTab('skipped');
        fetchDoctorState();
    }
}

function selectDoctorQueue(id) {
    if (doctorSelectedId == id) {
        doctorSelectedId = null;
    } else {
        doctorSelectedId = id;
    }
    fetchDoctorState(); // Trigger re-render
}

async function recallSkipped(queueId) {
    await manageAction('api.php?action=recall_patient', { queue_id: queueId });
    await fetchDoctorState();
}

function toggleHistoryTab(tab) {
    const btnDone = document.getElementById('tab-done');
    const btnSkipped = document.getElementById('tab-skipped');
    const btnNoshow = document.getElementById('tab-noshow');
    const listDone = document.getElementById('history-list-done');
    const listSkipped = document.getElementById('history-list-skipped');
    const listNoshow = document.getElementById('history-list-noshow');

    // Reset all
    [btnDone, btnSkipped, btnNoshow].forEach(b => {
        if (b) b.className = 'flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg text-slate-500 hover:bg-slate-200 transition-all text-center';
    });
    [listDone, listSkipped, listNoshow].forEach(l => {
        if (l) l.classList.add('hidden');
    });

    if (tab === 'done' && btnDone && listDone) {
        btnDone.className = 'flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg bg-emerald-100 text-emerald-800 shadow-sm transition-all text-center';
        listDone.classList.remove('hidden');
    } else if (tab === 'skipped' && btnSkipped && listSkipped) {
        btnSkipped.className = 'flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg bg-amber-100 text-amber-800 shadow-sm transition-all text-center';
        listSkipped.classList.remove('hidden');
    } else if (tab === 'noshow' && btnNoshow && listNoshow) {
        btnNoshow.className = 'flex-1 py-1.5 text-[9px] font-black uppercase tracking-tighter rounded-lg bg-rose-100 text-rose-800 shadow-sm transition-all text-center';
        listNoshow.classList.remove('hidden');
    }
}

// ============================================
// PROFILE SETTINGS LOGIC
// ============================================

window.addEventListener('DOMContentLoaded', () => {
    // Add input listeners for profile
    ['settings-first-name', 'settings-last-name', 'settings-username'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', checkProfileChanges);
    });

    // Add input listeners for password
    ['pass-old', 'pass-new'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', checkPasswordChanges);
    });
});

function openSettingsModal() {
    const modal = document.getElementById('settings-modal');
    if (modal) modal.classList.remove('hidden');
}

function closeSettingsModal() {
    const modal = document.getElementById('settings-modal');
    if (modal) modal.classList.add('hidden');
}

function toggleSettingsPass(inputId = 'settings-password', openId = 'eye-open', closedId = 'eye-closed') {
    const input = document.getElementById(inputId);
    const openIcon = document.getElementById(openId);
    const closedIcon = document.getElementById(closedId);
    if (input.type === 'password') {
        input.type = 'text';
        if (openIcon) openIcon.classList.add('hidden');
        if (closedIcon) closedIcon.classList.remove('hidden');
    } else {
        input.type = 'password';
        if (closedIcon) closedIcon.classList.add('hidden');
        if (openIcon) openIcon.classList.remove('hidden');
    }
}

// ============================================
// UNIVERSAL ALERT MODAL LOGIC
// ============================================

function showAlert(message, type = 'error') {
    const modal = document.getElementById('universal-alert-modal');
    const title = document.getElementById('alert-title');
    const msg = document.getElementById('alert-message');
    const iconContainer = document.getElementById('alert-icon-container');
    const btn = document.getElementById('alert-btn');

    if (!modal) return;

    msg.innerText = message;

    if (type === 'success') {
        title.innerText = 'Success';
        title.className = 'text-2xl font-black text-emerald-600 mb-3';
        iconContainer.className = 'w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mb-6 mx-auto';
        iconContainer.innerHTML = '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>';
        btn.className = 'w-full py-4 px-6 rounded-2xl font-black text-lg transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 bg-emerald-600 hover:bg-emerald-700 text-white';
    } else {
        title.innerText = 'Attention';
        title.className = 'text-2xl font-black text-rose-600 mb-3';
        iconContainer.className = 'w-20 h-20 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mb-6 mx-auto';
        iconContainer.innerHTML = '<svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>';
        btn.className = 'w-full py-4 px-6 rounded-2xl font-black text-lg transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 bg-rose-600 hover:bg-rose-700 text-white';
    }

    modal.classList.remove('hidden');
}

function closeAlert() {
    const modal = document.getElementById('universal-alert-modal');
    if (modal) modal.classList.add('hidden');
}

let initialProfile = { first: '', last: '', user: '' };

function openSettingsModal() {
    const modal = document.getElementById('settings-modal');
    if (!modal) return;

    // Capture initial state
    initialProfile.first = document.getElementById('settings-first-name').value;
    initialProfile.last = document.getElementById('settings-last-name').value;
    initialProfile.user = document.getElementById('settings-username').value;

    // Initial button state
    checkProfileChanges();

    modal.classList.remove('hidden');
}

function checkProfileChanges() {
    const fn = document.getElementById('settings-first-name').value.trim();
    const ln = document.getElementById('settings-last-name').value.trim();
    const un = document.getElementById('settings-username').value.trim();
    const btn = document.getElementById('save-profile-btn');

    const isChanged = (fn !== initialProfile.first || ln !== initialProfile.last || un !== initialProfile.user);
    const isValid = fn && ln && un;

    if (isChanged && isValid) {
        btn.disabled = false;
        btn.classList.remove('opacity-50', 'cursor-not-allowed');
    } else {
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
    }
}

function openPasswordModal() {
    closeSettingsModal();
    const modal = document.getElementById('password-modal');
    if (!modal) return;

    // Clear fields
    document.getElementById('pass-old').value = '';
    document.getElementById('pass-new').value = '';

    checkPasswordChanges();
    modal.classList.remove('hidden');
}

function checkPasswordChanges() {
    const oldP = document.getElementById('pass-old').value;
    const newP = document.getElementById('pass-new').value;
    const btn = document.getElementById('save-pass-btn');

    if (oldP && newP) {
        btn.disabled = false;
        btn.classList.remove('opacity-50', 'cursor-not-allowed');
    } else {
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
    }
}

function closePasswordModal() {
    const modal = document.getElementById('password-modal');
    if (modal) modal.classList.add('hidden');
}

async function savePassword(e) {
    if (e) e.preventDefault();
    const oldPass = document.getElementById('pass-old').value;
    const newPass = document.getElementById('pass-new').value;
    const btn = document.getElementById('save-pass-btn');

    if (!oldPass || !newPass) {
        showAlert("Both current and new passwords are required.");
        return;
    }

    const originalText = btn.innerHTML;
    btn.innerHTML = 'Updating...';
    btn.disabled = true;

    try {
        const fn = document.getElementById('settings-first-name')?.value || '';
        const ln = document.getElementById('settings-last-name')?.value || '';
        const un = document.getElementById('settings-username')?.value || '';

        const res = await fetch('api.php?action=update_doctor', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: userDoctorId,
                userId: userId,
                old_password: oldPass,
                password: newPass,
                firstName: fn,
                lastName: ln,
                username: un
            })
        });
        const data = await res.json();
        if (data.success) {
            showAlert("Password updated successfully!", "success");
            closePasswordModal();
        } else {
            showAlert(data.error);
        }
    } catch (err) {
        showAlert("Error: " + err.message);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

async function saveProfile(e) {
    if (e) e.preventDefault();

    const firstName = document.getElementById('settings-first-name').value.trim();
    const lastName = document.getElementById('settings-last-name').value.trim();
    const user = document.getElementById('settings-username').value.trim();
    const btn = document.getElementById('save-profile-btn');

    if (!firstName || !lastName || !user) {
        showAlert("First Name, Last Name, and Username are required.");
        return;
    }

    const fullName = "Dr. " + firstName + " " + lastName;
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Saving...';
    btn.disabled = true;

    try {
        const res = await fetch('api.php?action=update_doctor', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: userDoctorId,
                userId: userId,
                firstName: firstName,
                lastName: lastName,
                username: user,
                skip_password_check: true
            })
        });
        const data = await res.json();

        if (data.success) {
            showAlert("Profile updated successfully.", "success");
            setTimeout(() => {
                closeSettingsModal();
                window.location.reload();
            }, 1000);
        } else {
            showAlert(data.error);
        }
    } catch (err) {
        showAlert("Connection error: " + err.message);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

/**
 * PRINTING SYSTEM
 * Automatically generates a receipt for the patient
 */
/**
 * THERMAL PRINTING SYSTEM (Epson TM-T100M Optimized)
 * Uses a hidden iframe to prevent interrupting the user experience
 */
function fillAndPrintReceipt(iframe, doctorName, patientType, queueNumber) {
    const today = new Date();
    const dateStr = today.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    const timeStr = today.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`
        <html>
        <head>
            <title>Queue Ticket</title>
            <style>
                @page { 
                    margin: 0; 
                    size: 80mm auto; /* TM-T100M Standard Width */
                }
                body { 
                    font-family: 'Courier New', 'Courier', mono; 
                    text-align: center; 
                    width: 80mm; 
                    margin: 0; 
                    padding: 0mm 5mm 5mm 5mm; /* Left/Right/Bottom padding for TM-T100M margins */
                    color: #000;
                    box-sizing: border-box;
                    overflow: hidden;
                }
                .hospital { font-weight: 900; font-size: 16pt; margin: 5mm 0 2mm 0; line-height: 1.1; display: block; }
                .divider { border-top: 1px dashed #000; margin: 3mm 0; width: 100%; }
                .label { font-size: 8pt; font-weight: bold; text-transform: uppercase; margin-top: 2mm; }
                .q-num { font-size: 72pt; font-weight: 900; margin: 4mm 0; line-height: 1; }
                .info { font-size: 13pt; font-weight: bold; margin: 1mm 0; text-transform: uppercase; }
                .timestamp { font-size: 10pt; margin-top: 5mm; padding-top: 2mm; border-top: 1px solid #000; }
                .footer { font-size: 8pt; margin-top: 4mm; line-height: 1.3; font-style: italic; }
            </style>
        </head>
        <body onload="window.print();">
            <div class="hospital">SKYLINE HOSPITAL</div>
            <div class="divider"></div>
            
            <div class="label">PATIENT TYPE</div>
            <div class="info">${patientType}</div>
            
            <div class="label" style="margin-top:4mm">ASSIGNED DOCTOR</div>
            <div class="info">${doctorName}</div>
            
            <div class="divider"></div>
            
            <div class="label">QUEUE NUMBER</div>
            <div class="q-num">${queueNumber}</div>
            
            <div class="divider"></div>
            
            <div class="timestamp">${dateStr} | ${timeStr}</div>
            <div class="footer">Please wait for your number to be called.<br>Thank you for choosing Skyline Hospital.</div>
        </body>
        </html>
    `);
    doc.close();
}

