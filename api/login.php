<?php
require '../config/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

// 1. Detect physical terminal IP
function get_preferred_local_ipv4()
{
    $output = @shell_exec('ipconfig');
    if (!$output)
        return gethostbyname(gethostname());

    $lines = explode("\n", $output);
    $ethernet_ip = null;
    $wifi_ip = null;
    $current_adapter = 'unknown';

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line))
            continue;

        if (preg_match('/^Ethernet adapter/i', $line)) {
            $current_adapter = 'ethernet';
        } elseif (preg_match('/^Wireless LAN adapter/i', $line)) {
            $current_adapter = 'wifi';
        } elseif (preg_match('/^[a-zA-Z\s\-]+ adapter/i', $line)) {
            $current_adapter = 'unsupported';
        }

        if (preg_match('/IPv4 Address[\.\s]+: ([\d\.]+)/i', $line, $matches) || preg_match('/IPv4-Adresse[\.\s]+: ([\d\.]+)/i', $line, $matches)) {
            $ip = $matches[1];
            if (strpos($ip, '169.254.') === 0 || strpos($ip, '127.') === 0)
                continue; // skip link-local and loopback

            if ($current_adapter === 'ethernet' && !$ethernet_ip) {
                $ethernet_ip = $ip;
            } elseif ($current_adapter === 'wifi' && !$wifi_ip) {
                $wifi_ip = $ip;
            }
        }
    }

    if ($ethernet_ip)
        return $ethernet_ip;
    if ($wifi_ip)
        return $wifi_ip;
    return gethostbyname(gethostname());
}

$client_ip = $_SERVER['REMOTE_ADDR'];
if (isset($_COOKIE['device_lan_ip']) && preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $_COOKIE['device_lan_ip'])) {
    $client_ip = $_COOKIE['device_lan_ip']; // Use WebRTC detected LAN IP if available
} elseif ($client_ip === '::1' || $client_ip === '127.0.0.1') {
    $client_ip = get_preferred_local_ipv4(); // Fallback to local server IP for localhost testing
}

// 2. Check if this IP is registered to a clinic
$stmt_ip = $conn->prepare("SELECT id, clinic_number FROM clinics WHERE ip_address = ?");
$stmt_ip->bind_param("s", $client_ip);
$stmt_ip->execute();
$res_ip = $stmt_ip->get_result();
$terminal_clinic = $res_ip->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password, role, relation_id FROM users WHERE BINARY username = ? AND is_archived = 0");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Enforce exact case-sensitive matching in PHP as an extra layer
        if ($user['username'] === $username && password_verify($password, $user['password'])) {

            // Assign clinic relation_id if terminal is detected (for all roles)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['doctor_id'] = $user['relation_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['relation_id'] = $terminal_clinic ? $terminal_clinic['id'] : null;

            // If they are a doctor, Enforce IP matching and record their location
            if ($user['role'] === 'doctor') {
                if ($terminal_clinic) {
                    $doc_id = intval($user['relation_id']);
                    $clin_id = intval($terminal_clinic['id']);
                    $conn->query("UPDATE doctors SET current_clinic_id = $clin_id WHERE id = $doc_id");
                    header("Location: doctor.php");
                    exit;
                } else {
                    $error = "Doctor Access Denied: This terminal ($client_ip) is not assigned to a clinic.";
                    // Clean up session since they can't log in
                    session_destroy();
                }
            } else {
                if ($user['role'] === 'receptionist') {
                    header("Location: registration.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        } else {
            $error = "the username or password is incorrect";
        }
    } else {
        $error = "the username or password is incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Queue</title>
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
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-reveal {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    </style>
    <script>
            // WebRTC script to extract true LAN IP (Requires browser flags to be disabled for mDNS)
            (function () {
                if (document.cookie.indexOf('device_lan_ip=') === -1) {
                    const pc = new RTCPeerConnection({ iceServers: [] });
                    pc.createDataChannel("");
                    pc.createOffer().then(offer => pc.setLocalDescription(offer)).catch(e => console.log(e));
                    pc.onicecandidate = (event) => {
                        if (event && event.candidate) {
                            const ip = event.candidate.candidate.split(' ')[4];
                            // If it's a real IPv4 address (like 192.168.x.x) and not an mDNS string
                            if (ip && ip.match(/^\d{1,3}(\.\d{1,3}){3}$/) && ip.indexOf('.local') === -1) {
                                document.cookie = "device_lan_ip=" + ip + "; path=/; max-age=315360000"; // 10 years
                                window.location.reload(); // Reload to apply IP to PHP validation
                            }
                        }
                    };
                }
            })();
    </script>
</head>

<body
    class="bg-gradient-to-br from-brand-gold/10 via-white to-brand-blue/10 min-h-screen flex items-center justify-center p-6 relative overflow-hidden">
    <!-- Brand Background Decoration -->
    <div
        class="absolute -top-40 right-[-10%] w-[50rem] h-[50rem] bg-brand-cyan/40 rounded-full blur-[120px] opacity-80 pointer-events-none">
    </div>
    <div
        class="absolute -bottom-40 left-[-10%] w-[50rem] h-[50rem] bg-brand-blue/40 rounded-full blur-[120px] opacity-80 pointer-events-none">
    </div>
    <div
        class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[40rem] h-[40rem] bg-brand-gold/20 rounded-full blur-[120px] opacity-60 mix-blend-multiply pointer-events-none">
    </div>

    <div
        class="w-full max-w-md bg-white/90 backdrop-blur-xl rounded-[3rem] p-10 shadow-2xl border border-white relative z-10">
        <div class="text-center mb-10">
            <!-- Skyline Brand Typography Logo -->
            <div class="flex items-center justify-center gap-3 select-none mb-8">
                <img src="../assets/skylineLogo.png" alt="Skyline Hospital Symbol"
                    class="h-14 w-auto object-contain drop-shadow-sm">
                <div class="flex flex-col text-left justify-center pt-0.5">
                    <h1 class="text-3xl font-black text-brand-blue tracking-tight leading-none uppercase">Skyline</h1>
                    <div class="h-[2px] bg-brand-gold w-full mt-1 mb-1"></div>
                    <h2 class="text-[8px] font-black text-brand-cyan tracking-[0.16em] uppercase leading-none mb-0.5">
                        Hospital and Medical Center</h2>
                </div>
            </div>

            <div id="ip-container">
                <button type="button" onclick="revealIP(this)"
                    class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 px-4 py-2 rounded-lg border border-slate-200 transition-all active:scale-95 group">
                    <svg class="w-4 h-4 text-slate-500 group-hover:text-blue-600 transition-colors" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                        </path>
                    </svg>
                    <span class="text-xs font-bold text-slate-600 tracking-wider">Click to Get IPv4 Address</span>
                </button>
            </div>

            <script>
                function revealIP(btn) {
                    const container = document.getElementById('ip-container');
                    btn.innerHTML = '<svg class="w-4 h-4 text-blue-600 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span class="text-xs font-bold text-slate-600 tracking-wider">Detecting IPv4...</span>';

                    const lanIp = '<?php echo htmlspecialchars($client_ip); ?>';

                    setTimeout(() => {
                        container.innerHTML = `
                            <div class="flex flex-col items-center gap-2 animate-reveal">
                                <div class="inline-flex items-center gap-2 bg-blue-50 px-4 py-2 rounded-lg border border-blue-100">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                    <span class="text-xs font-bold text-slate-600 tracking-wider">
                                        Device IPv4: <span class="text-blue-600 font-extrabold">${lanIp}</span>
                                    </span>
                                </div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                                    Network Identity &bull; 
                                    <span class="<?php echo $terminal_clinic ? 'text-emerald-500' : 'text-slate-400'; ?>">
                                        <?php echo $terminal_clinic ? htmlspecialchars($terminal_clinic['clinic_number']) : 'No Clinic Assigned'; ?>
                                    </span>
                                </div>
                            </div>
                        `;
                    }, 500);
                }
            </script>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 text-red-700 border border-red-200 rounded-xl font-bold text-center">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label class="block mb-2 font-bold text-slate-700 uppercase tracking-tight text-sm">Username</label>
                <input type="text" name="username" required placeholder="staff_id"
                    class="w-full px-6 py-4 bg-slate-50/50 border border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white focus:ring-4 focus:ring-brand-blue/5 transition-all font-bold text-sm placeholder:text-slate-300">
            </div>
            <div>
                <label class="block mb-2 font-black text-slate-900 uppercase tracking-[0.2em] text-[10px] ml-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                    class="w-full px-6 py-4 bg-slate-50/50 border border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white focus:ring-4 focus:ring-brand-blue/5 transition-all font-bold text-sm placeholder:text-slate-300">
            </div>
            <button type="submit"
                class="w-full bg-brand-blue hover:bg-brand-deep text-white font-black py-5 rounded-[1.5rem] transition-all shadow-2xl shadow-brand-blue/30 active:scale-95 text-xs uppercase tracking-[0.3em] border-b-4 border-brand-deep">Log
                in</button>
        </form>

        <div class="mt-8 text-center border-t border-slate-50 pt-8">
            <a href="index.php"
                class="text-[10px] font-black text-brand-blue hover:text-brand-deep uppercase tracking-[0.3em] flex items-center justify-center gap-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Monitor Display
            </a>
        </div>
    </div>
</body>

</html>