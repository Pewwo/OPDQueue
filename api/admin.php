<?php

require '../config/db.php';

require '../includes/auth.php';
requireRole(['admin']); // Restrict to admin only

$limit = 10;
$c_page = isset($_GET['c_page']) ? max(1, intval($_GET['c_page'])) : 1;
$d_page = isset($_GET['d_page']) ? max(1, intval($_GET['d_page'])) : 1;
$active_tab = $_GET['tab'] ?? 'clinics';
if ($active_tab === 'archives')
    $active_tab = 'archived-clinics';

$q_c = trim($_GET['q_c'] ?? '');
$q_d = trim($_GET['q_d'] ?? '');

// Archives Variables
$a_c_page = isset($_GET['a_c_page']) ? max(1, intval($_GET['a_c_page'])) : 1;
$a_d_page = isset($_GET['a_d_page']) ? max(1, intval($_GET['a_d_page'])) : 1;
$c_offset = ($c_page - 1) * $limit;
$d_offset = ($d_page - 1) * $limit;
$a_c_offset = ($a_c_page - 1) * $limit;
$a_d_offset = ($a_d_page - 1) * $limit;

// Clinic Query conditions
$c_where = " WHERE is_archived = 0 ";
$c_params = [];
$c_types = "";
if (!empty($q_c)) {
    $c_where .= " AND clinic_number LIKE ? ";
    $c_params[] = "%$q_c%";
    $c_types .= "s";
}

// Doctor Query conditions
$d_where = " WHERE is_archived = 0 ";
$d_params = [];
$d_types = "";
if (!empty($q_d)) {
    $d_where .= " AND name LIKE ? ";
    $d_params[] = "%$q_d%";
    $d_types .= "s";
}

// Count Clinics
$count_c_query = "SELECT COUNT(*) FROM clinics" . $c_where;
if (!empty($q_c)) {
    $stmt = $conn->prepare($count_c_query);
    $stmt->bind_param($c_types, ...$c_params);
    $stmt->execute();
    $total_c = $stmt->get_result()->fetch_row()[0];
} else {
    $total_c = $conn->query($count_c_query)->fetch_row()[0];
}

// Count Doctors
$count_d_query = "SELECT COUNT(*) FROM doctors" . $d_where;
if (!empty($q_d)) {
    $stmt = $conn->prepare($count_d_query);
    $stmt->bind_param($d_types, ...$d_params);
    $stmt->execute();
    $total_d = $stmt->get_result()->fetch_row()[0];
} else {
    $total_d = $conn->query($count_d_query)->fetch_row()[0];
}

// Count Archived Clinics
$count_ac_query = "SELECT COUNT(*) FROM clinics WHERE is_archived = 1";
$total_ac = $conn->query($count_ac_query)->fetch_row()[0];

// Count Archived Accounts
$count_ad_query = "SELECT COUNT(*) FROM users WHERE is_archived = 1";
$total_ad = $conn->query($count_ad_query)->fetch_row()[0];

$c_pages = max(1, ceil($total_c / $limit));
$d_pages = max(1, ceil($total_d / $limit));
$a_c_pages = max(1, ceil($total_ac / $limit));
$a_d_pages = max(1, ceil($total_ad / $limit));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Hub - Skyline Hospital & Medical Center</title>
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

        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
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

<body class="text-slate-900 antialiased min-h-screen flex flex-col overflow-x-hidden">
    <!-- Navbar -->
    <header class="bg-gray-900 text-white py-4 px-8 flex justify-between items-center shadow-2xl relative z-30">
        <div class="flex items-center gap-4">
            <img src="../assets/skylineLogo.png" alt="Skyline" class="h-10 w-auto">
            <div class="h-8 w-px bg-white/20"></div>
            <h1 class="text-xl font-black tracking-tighter uppercase">Infrastructure Control</h1>
        </div>

        <div class="flex items-center gap-3 bg-white/5 p-1 pr-5 rounded-2xl border border-white/10 shadow-inner">
            <div
                class="w-9 h-9 bg-brand-blue text-white rounded-xl flex items-center justify-center font-black text-xs">
                A</div>
            <div class="flex flex-col">
                <span
                    class="text-[10px] font-black text-brand-cyan uppercase tracking-widest leading-none mb-1">Admin</span>
                <a href="logout.php"
                    class="text-[9px] font-bold text-red-400 hover:text-red-300 uppercase tracking-tighter transition-colors">Sign
                    out</a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="max-w-[85rem] mx-auto mt-8 mb-4 px-6 w-full flex-1 relative z-10">
        <div class="mb-8">
            <a href="index.php"
                class="group bg-white hover:bg-slate-50 text-slate-400 hover:text-brand-blue font-black py-3 px-6 rounded-[1.2rem] text-[10px] uppercase tracking-widest transition-all shadow-sm border border-slate-100 flex items-center gap-3 w-fit">
                <svg class="w-4 h-4 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Return
            </a>
        </div>

        <!-- Tabs -->
        <div class="flex gap-4 mb-10 border-b border-slate-200/60 px-4 overflow-x-auto whitespace-nowrap">
            <button onclick="switchTab('clinics')" id="tab-clinics"
                class="tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-brand-blue text-brand-blue transition-all">Clinical
                Configuration</button>
            <button onclick="switchTab('doctors')" id="tab-doctors"
                class="tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-transparent text-slate-400 hover:text-slate-600 transition-all">Account
                Management</button>
            <button onclick="switchTab('archived-clinics')" id="tab-archived-clinics"
                class="tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-transparent text-slate-400 hover:text-slate-600 transition-all">Archived
                Clinics</button>
            <button onclick="switchTab('archived-accs')" id="tab-archived-accs"
                class="tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-transparent text-slate-400 hover:text-slate-600 transition-all">Archived
                Accounts</button>
        </div>

        <!-- Clinic Content -->
        <div id="content-clinics" class="tab-content block animate-reveal">
            <div class="bg-white rounded-[2.5rem] p-10 shadow-2xl border border-white relative overflow-hidden">
                <div
                    class="absolute inset-0 bg-gradient-to-br from-brand-soft to-transparent opacity-50 pointer-events-none">
                </div>

                <div
                    class="relative z-10 flex justify-between items-center mb-10 border-b border-slate-50 pb-8 flex-wrap gap-6">
                    <div>
                        <h2 class="text-3xl font-black text-slate-900 tracking-tight">Clinic Network Grid</h2>
                        <p class="text-slate-400 font-bold text-xs uppercase tracking-widest mt-2">Physical terminal
                            mapping & IPv4 Provisioning</p>
                    </div>
                    <div class="flex items-center gap-4 flex-wrap">
                        <form method="GET" action="admin.php" class="relative group">
                            <input type="hidden" name="tab" value="clinics">
                            <input type="text" name="q_c" value="<?php echo htmlspecialchars($q_c); ?>"
                                placeholder="Filter by clinic..."
                                class="pl-12 pr-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-xl transition-all font-bold text-xs w-72 placeholder:text-slate-300">
                            <svg class="w-5 h-5 text-slate-300 group-focus-within:text-brand-blue absolute left-4 top-4 transition-colors"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </form>
                        <button id="add-clinic-btn" onclick="openAddClinicModal()"
                            class="bg-brand-blue hover:bg-brand-deep text-white font-black py-4 px-8 rounded-2xl transition-all shadow-xl shadow-brand-blue/30 active:scale-95 text-xs uppercase tracking-widest border-b-4 border-brand-deep">
                            Add new Clinic
                        </button>
                    </div>
                </div>

                <div id="save-msg" class="hidden mb-6 p-4 rounded-xl flex items-center gap-3 font-bold"></div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-slate-50 border-b-2 border-slate-200 text-slate-500 uppercase tracking-widest text-sm">
                                <th class="py-4 px-6 font-bold w-1/3">Clinic Name</th>
                                <th class="py-4 px-6 font-bold w-1/2">Assigned IP Address v4</th>
                                <th class="py-4 px-6 font-bold w-1/4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $clins_query = "SELECT id, clinic_number, ip_address FROM clinics" . $c_where . " ORDER BY LENGTH(clinic_number) ASC, clinic_number ASC LIMIT ? OFFSET ?";
                            $stmt = $conn->prepare($clins_query);
                            if (!empty($q_c)) {
                                $merged_params = array_merge($c_params, [$limit, $c_offset]);
                                $stmt->bind_param($c_types . "ii", ...$merged_params);
                            } else {
                                $stmt->bind_param("ii", $limit, $c_offset);
                            }
                            $stmt->execute();
                            $clins = $stmt->get_result();

                            if ($clins->num_rows == 0):
                                ?>
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-slate-500 font-medium">No clinics found.
                                    </td>
                                </tr>
                                <?php
                            else:
                                while ($c = $clins->fetch_assoc()):
                                    // Burst the IP address string "192.168.1.1" into an array [192, 168, 1, 1]
                                    $ip = $c['ip_address'] ? explode('.', $c['ip_address']) : ['', '', '', ''];
                                    ?>
                                    <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors"
                                        data-clinic-id="<?php echo $c['id']; ?>">
                                        <td class="py-6 px-6">
                                            <input type="text"
                                                class="clinic-name-input font-black text-lg text-slate-900 tracking-tighter bg-transparent border-none focus:ring-0 w-full disabled:bg-transparent px-3 py-2 rounded-lg"
                                                value="<?php echo htmlspecialchars($c['clinic_number']); ?>" disabled>
                                        </td>
                                        <td class="py-6 px-6">
                                            <div class="flex items-center gap-2 ip-group transition-all">
                                                <input type="number" min="0" max="255"
                                                    class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200"
                                                    placeholder="0" value="<?php echo htmlspecialchars($ip[0]); ?>" disabled>
                                                <span class="text-xl font-black text-slate-200">.</span>
                                                <input type="number" min="0" max="255"
                                                    class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200"
                                                    placeholder="0" value="<?php echo htmlspecialchars($ip[1]); ?>" disabled>
                                                <span class="text-xl font-black text-slate-200">.</span>
                                                <input type="number" min="0" max="255"
                                                    class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200"
                                                    placeholder="0" value="<?php echo htmlspecialchars($ip[2]); ?>" disabled>
                                                <span class="text-xl font-black text-slate-200">.</span>
                                                <input type="number" min="0" max="255"
                                                    class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200"
                                                    placeholder="0" value="<?php echo htmlspecialchars($ip[3] ?? ''); ?>"
                                                    disabled>
                                            </div>
                                        </td>
                                        <td class="py-5 px-6 text-center">
                                            <div class="flex justify-center gap-2">
                                                <button onclick="enableEdit(<?php echo $c['id']; ?>)"
                                                    id="edit-btn-<?php echo $c['id']; ?>"
                                                    class="bg-slate-50 hover:bg-slate-100 text-slate-600 font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest border border-slate-200 shadow-sm block">Edit</button>
                                                <button onclick="saveClinicIP(<?php echo $c['id']; ?>)"
                                                    id="save-btn-<?php echo $c['id']; ?>"
                                                    class="hidden bg-brand-blue hover:bg-brand-deep text-white font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg shadow-brand-blue/20">Save</button>
                                                <button onclick="archiveClinic(<?php echo $c['id']; ?>)"
                                                    class="p-2.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all"
                                                    title="Archive Clinic">
                                                    <svg class="w-5 h-5 block" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                endwhile;
                            endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($c_pages > 1): ?>
                    <div class="flex justify-between items-center mt-10">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                            Coverage Page <?php echo $c_page; ?> of <?php echo $c_pages; ?>
                        </div>
                        <div class="flex gap-2">
                            <?php if ($c_page > 1): ?>
                                <a href="?tab=clinics&c_page=<?php echo $c_page - 1; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Previous
                                    Site</a>
                            <?php endif; ?>
                            <?php if ($c_page < $c_pages): ?>
                                <a href="?tab=clinics&c_page=<?php echo $c_page + 1; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Next
                                    Site</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- Doctor Content -->
        <div id="content-doctors" class="tab-content hidden">
            <div class="bg-white rounded-3xl p-10 shadow-xl border border-slate-100">

                <div class="flex justify-between items-end mb-8 border-b border-slate-200 pb-6 flex-wrap gap-4">
                    <div>
                        <h2 class="text-4xl font-black text-slate-900 tracking-tight mb-2">Account Management</h2>
                        <p class="text-slate-500 font-medium">Manage user accounts and profiles.</p>
                    </div>
                    <div class="flex items-center gap-4 flex-wrap mt-4 sm:mt-0">
                        <form method="GET" action="admin.php" class="relative">
                            <input type="hidden" name="tab" value="doctors">
                            <input type="hidden" name="q_c" value="<?php echo htmlspecialchars($q_c); ?>">
                            <input type="hidden" name="c_page" value="<?php echo $c_page; ?>">
                            <input type="hidden" name="a_c_page" value="<?php echo $a_c_page; ?>">
                            <input type="hidden" name="a_d_page" value="<?php echo $a_d_page; ?>">
                            <input type="text" name="q_d" value="<?php echo htmlspecialchars($q_d); ?>"
                                placeholder="Search accounts..."
                                class="pl-10 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:emerald-500 focus:bg-white transition-all text-sm w-64">
                            <svg class="w-5 h-5 text-slate-400 absolute left-3 top-3.5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </form>
                        <button id="add-doctor-btn" onclick="openAddDoctorModal()"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold py-3.5 px-6 rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 text-md flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add New Account
                        </button>
                    </div>
                </div>

                <div id="doc-save-msg" class="hidden mb-6 p-4 rounded-xl flex items-center gap-3 font-bold"></div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="doctors-table">
                        <thead>
                            <tr
                                class="bg-slate-50 border-b-2 border-slate-200 text-slate-500 uppercase tracking-widest text-sm">
                                <th class="py-4 px-6 font-bold w-3/12">First Name</th>
                                <th class="py-4 px-6 font-bold w-3/12">Last Name</th>
                                <th class="py-4 px-6 font-bold w-2/12">Role</th>
                                <th class="py-4 px-6 font-bold w-2/12">Username</th>
                                <th class="py-4 px-6 font-bold w-3/12 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Join with users table to get the username and role
                            $users_query = "SELECT u.id, u.username, u.role, d.name, d.id as doctor_id FROM users u LEFT JOIN doctors d ON d.id = u.relation_id WHERE u.is_archived = 0 ORDER BY u.id ASC LIMIT ? OFFSET ?";
                            $stmt = $conn->prepare($users_query);
                            $stmt->bind_param("ii", $limit, $d_offset);
                            $stmt->execute();
                            $users_res = $stmt->get_result();

                            if ($users_res->num_rows == 0):
                                ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500 font-medium">No accounts found.
                                    </td>
                                </tr>
                                <?php
                            else:
                                while ($u = $users_res->fetch_assoc()):
                                    $fullName = $u['name'] ?? '';
                                    // Split name for display/edit
                                    $clean_name = preg_replace('/^Dr\.\s+/i', '', $fullName);
                                    $parts = explode(' ', $clean_name, 2);
                                    $fName = $parts[0] ?? "";
                                    $lName = $parts[1] ?? "";
                                    ?>
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors"
                                        data-user-id="<?php echo $u['id']; ?>"
                                        data-doctor-id="<?php echo $u['doctor_id'] ?? 0; ?>"
                                        data-first-name="<?php echo htmlspecialchars($fName); ?>"
                                        data-last-name="<?php echo htmlspecialchars($lName); ?>"
                                        data-username="<?php echo htmlspecialchars($u['username']); ?>"
                                        data-role="<?php echo htmlspecialchars($u['role']); ?>">
                                        <td class="py-5 px-6 font-bold text-slate-700">
                                            <?php echo htmlspecialchars($fName); ?>
                                        </td>
                                        <td class="py-5 px-6 font-bold text-slate-700">
                                            <?php echo htmlspecialchars($lName); ?>
                                        </td>
                                        <td class="py-5 px-6">
                                            <?php
                                            $role_class = 'bg-slate-100 text-slate-700';
                                            if ($u['role'] === 'receptionist')
                                                $role_class = 'bg-amber-100 text-amber-700';
                                            elseif ($u['role'] === 'doctor')
                                                $role_class = 'bg-blue-100 text-blue-700';
                                            elseif ($u['role'] === 'admin')
                                                $role_class = 'bg-rose-100 text-rose-700';
                                            elseif ($u['role'] === 'kiosk')
                                                $role_class = 'bg-indigo-100 text-indigo-700';
                                            ?>
                                            <span
                                                class="px-4 py-2 rounded-2xl text-[9px] font-black uppercase tracking-[0.2em] bg-brand-soft text-brand-blue border border-brand-blue/10 shadow-sm">
                                                <?php echo htmlspecialchars($u['role']); ?>
                                            </span>
                                        </td>
                                        <td class="py-5 px-6 font-bold text-slate-700">
                                            @<?php echo htmlspecialchars($u['username']); ?>
                                        </td>
                                        <td class="py-6 px-6 text-center">
                                            <div class="flex justify-center gap-2">
                                                <button
                                                    onclick="openEditDoctorModal(<?php echo $u['id']; ?>, <?php echo $u['doctor_id'] ?? 0; ?>, '<?php echo addslashes($fName); ?>', '<?php echo addslashes($lName); ?>', '<?php echo addslashes($u['username']); ?>', '<?php echo $u['role']; ?>')"
                                                    class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest border border-slate-200">Edit</button>
                                                <button onclick="archiveDoctor(<?php echo $u['id']; ?>)"
                                                    class="p-2.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all"
                                                    title="Archive Account" <?php echo ($u['id'] == $_SESSION['id']) ? 'disabled' : ''; ?>>
                                                    <svg class="w-5 h-5 block" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2-0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                endwhile;
                            endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($d_pages > 1): ?>
                    <div class="flex justify-between items-center mt-6">
                        <div class="text-sm font-bold text-slate-500">
                            Showing page <?php echo $d_page; ?> of <?php echo $d_pages; ?>
                        </div>
                        <div class="flex gap-2">
                            <?php if ($d_page > 1): ?>
                                <a href="?tab=doctors&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page - 1; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Back</a>
                            <?php endif; ?>
                            <?php if ($d_page < $d_pages): ?>
                                <a href="?tab=doctors&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page + 1; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Forward</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>

            </div>
        </div>

        <!-- Archived Clinics Content -->
        <div id="content-archived-clinics" class="tab-content hidden">
            <div class="bg-white rounded-3xl p-10 shadow-xl border border-slate-100">
                <div class="mb-8 border-b border-slate-200 pb-6">
                    <h2 class="text-4xl font-black text-slate-900 tracking-tight mb-2">Archived Clinics</h2>
                    <p class="text-slate-500 font-medium">Manage and restore previously archived clinics.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-slate-50 border-b-2 border-slate-200 text-slate-500 uppercase tracking-widest text-sm">
                                <th class="py-4 px-6 font-bold w-3/4">Clinic Name</th>
                                <th class="py-4 px-6 font-bold w-1/4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $a_clins_query = "SELECT id, clinic_number FROM clinics WHERE is_archived = 1 ORDER BY LENGTH(clinic_number) ASC, clinic_number ASC LIMIT $limit OFFSET $a_c_offset";
                            $a_clins = $conn->query($a_clins_query);

                            if ($a_clins && $a_clins->num_rows == 0):
                                ?>
                                <tr>
                                    <td colspan="2" class="py-8 text-center text-slate-500 font-medium">No archived clinics
                                        found.</td>
                                </tr>
                                <?php
                            elseif ($a_clins):
                                while ($c = $a_clins->fetch_assoc()): ?>
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors bg-brand-soft/30"
                                        data-archived-clinic-id="<?php echo $c['id']; ?>">
                                        <td class="py-6 px-6">
                                            <span
                                                class="font-black text-lg text-slate-400 line-through tracking-tighter"><?php echo htmlspecialchars($c['clinic_number']); ?></span>
                                        </td>
                                        <td class="py-6 px-6 text-center">
                                            <div class="flex justify-center gap-2">
                                                <button onclick="unarchiveClinic(<?php echo $c['id']; ?>)"
                                                    class="bg-brand-soft hover:bg-brand-blue hover:text-white text-brand-blue font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest border border-brand-blue/20 flex items-center gap-2">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                                                    </svg>
                                                    Restore
                                                </button>
                                                <button onclick="deleteArchivedClinic(<?php echo $c['id']; ?>)"
                                                    class="p-2.5 text-slate-300 hover:text-red-600 transition-all"><svg
                                                        class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2-0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                endwhile;
                            endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($a_c_pages > 1): ?>
                    <div class="flex justify-between items-center mt-6">
                        <div class="text-sm font-bold text-slate-500">
                            Showing page <?php echo $a_c_page; ?> of <?php echo $a_c_pages; ?>
                        </div>
                        <div class="flex gap-2">
                            <?php if ($a_c_page > 1): ?>
                                <a href="?tab=archived-clinics&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page - 1; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Previous</a>
                            <?php endif; ?>
                            <?php if ($a_c_page < $a_c_pages): ?>
                                <a href="?tab=archived-clinics&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page + 1; ?>&a_d_page=<?php echo $a_d_page; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>
            </div>
        </div>

        <!-- Archived Accounts Content -->
        <div id="content-archived-accs" class="tab-content hidden">
            <div class="bg-white rounded-3xl p-10 shadow-xl border border-slate-100">
                <div class="mb-8 border-b border-slate-200 pb-6">
                    <h2 class="text-4xl font-black text-slate-900 tracking-tight mb-2">Archived Accs</h2>
                    <p class="text-slate-500 font-medium">Manage and restore previously archived user accounts.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-slate-50 border-b-2 border-slate-200 text-slate-500 uppercase tracking-widest text-sm">
                                <th class="py-4 px-6 font-bold w-1/4">Account Name</th>
                                <th class="py-4 px-6 font-bold w-1/4">Username</th>
                                <th class="py-4 px-6 font-bold w-1/4">Role</th>
                                <th class="py-4 px-6 font-bold w-1/4 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $a_docs_query = "SELECT u.id, u.username, u.role, d.name FROM users u LEFT JOIN doctors d ON u.relation_id = d.id WHERE u.is_archived = 1 ORDER BY u.id ASC LIMIT $limit OFFSET $a_d_offset";
                            $a_docs = $conn->query($a_docs_query);

                            if ($a_docs && $a_docs->num_rows == 0):
                                ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-500 font-medium">No archived accounts
                                        found.</td>
                                </tr>
                                <?php
                            elseif ($a_docs):
                                while ($u = $a_docs->fetch_assoc()):
                                    $displayName = $u['name'] ? $u['name'] : 'N/A';
                                    ?>
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors bg-brand-soft/30"
                                        data-archived-user-id="<?php echo $u['id']; ?>">
                                        <td class="py-6 px-6">
                                            <span
                                                class="font-black text-lg text-slate-400 line-through tracking-tighter"><?php echo htmlspecialchars($displayName); ?></span>
                                        </td>
                                        <td class="py-6 px-6">
                                            <span
                                                class="font-bold text-slate-400">@<?php echo htmlspecialchars($u['username']); ?></span>
                                        </td>
                                        <td class="py-6 px-6">
                                            <span
                                                class="px-4 py-2 bg-slate-100 text-slate-400 rounded-2xl text-[9px] font-black uppercase tracking-[0.2em] shadow-sm">
                                                <?php echo htmlspecialchars($u['role']); ?>
                                            </span>
                                        </td>
                                        <td class="py-6 px-6 text-center">
                                            <div class="flex justify-center gap-2">
                                                <button onclick="unarchiveAccount(<?php echo $u['id']; ?>)"
                                                    class="bg-brand-soft hover:bg-brand-blue hover:text-white text-brand-blue font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest border border-brand-blue/20 flex items-center gap-2">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                                                    </svg>
                                                    Restore
                                                </button>
                                                <button onclick="deleteArchivedAccount(<?php echo $u['id']; ?>)"
                                                    class="p-2.5 text-slate-300 hover:text-red-600 transition-all"><svg
                                                        class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2-0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                endwhile;
                            endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($a_d_pages > 1): ?>
                    <div class="flex justify-between items-center mt-6">
                        <div class="text-sm font-bold text-slate-500">
                            Showing page <?php echo $a_d_page; ?> of <?php echo $a_d_pages; ?>
                        </div>
                        <div class="flex gap-2">
                            <?php if ($a_d_page > 1): ?>
                                <a href="?tab=archived-accs&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page - 1; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Previous</a>
                            <?php endif; ?>
                            <?php if ($a_d_page < $a_d_pages): ?>
                                <a href="?tab=archived-accs&c_page=<?php echo $c_page; ?>&d_page=<?php echo $d_page; ?>&a_c_page=<?php echo $a_c_page; ?>&a_d_page=<?php echo $a_d_page + 1; ?>&q_c=<?php echo urlencode($q_c); ?>&q_d=<?php echo urlencode($q_d); ?>"
                                    class="px-5 py-2.5 border border-slate-100 rounded-xl shadow-sm text-[10px] uppercase tracking-widest font-black text-slate-400 hover:text-brand-blue hover:bg-brand-soft transition-all">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Clinic Modal Popup -->
    <div id="add-clinic-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md transition-opacity"
            onclick="closeAddClinicModal()"></div>
        <div
            class="bg-white rounded-[2.5rem] shadow-2xl max-w-md w-full p-10 relative z-10 transform scale-100 transition-all border border-white">
            <h3 class="text-3xl font-black text-slate-900 mb-2">Establish New Site</h3>
            <p class="text-slate-400 font-bold text-[10px] uppercase tracking-[0.2em] mb-8">Provision a physical
                clinical terminal</p>

            <div class="mb-8">
                <label class="block mb-3 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Clinic
                    Identifier</label>
                <input type="text" id="new-clinic-name" placeholder="e.g. Clinic 104"
                    class="w-full px-6 py-5 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-2xl transition-all font-black text-xl text-slate-900 placeholder:text-slate-200">
            </div>

            <div class="flex gap-4 justify-end">
                <button onclick="closeAddClinicModal()"
                    class="px-8 py-4 font-black text-slate-400 hover:text-slate-600 text-[10px] uppercase tracking-widest transition-colors">Cancel</button>
                <button id="confirm-add-btn" onclick="confirmAddClinic()"
                    class="bg-brand-blue hover:bg-brand-deep text-white font-black py-4 px-10 rounded-2xl transition-all shadow-xl shadow-brand-blue/30 active:scale-95 text-[10px] uppercase tracking-widest border-b-4 border-brand-deep">Create
                    Site</button>
            </div>
        </div>
    </div>

    <!-- Add Doctor Modal Popup -->
    <div id="add-doctor-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md transition-opacity"
            onclick="closeAddDoctorModal()"></div>
        <div
            class="bg-white rounded-[2.5rem] shadow-2xl max-w-md w-full p-10 relative z-10 transform scale-100 transition-all border border-white">
            <h3 class="text-3xl font-black text-slate-900 mb-2">Register Identity</h3>
            <p class="text-slate-400 font-bold text-[10px] uppercase tracking-[0.2em] mb-8">Create a new staff security
                profile</p>

            <div class="mb-6">
                <label class="block mb-3 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Account
                    Designation</label>
                <select id="new-doctor-role"
                    class="w-full px-6 py-5 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white transition-all font-black text-lg text-slate-900 appearance-none">
                    <option value="doctor">Doctor</option>
                    <option value="receptionist">Receptionist</option>
                    <option value="admin">Admin</option>
                    <option value="kiosk">Kiosk</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">First
                        Name</label>
                    <input type="text" id="new-doctor-first-name" placeholder="Sarah"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900 placeholder:text-slate-200">
                </div>
                <div>
                    <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Last
                        Name</label>
                    <input type="text" id="new-doctor-last-name" placeholder="Jenkins"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900 placeholder:text-slate-200">
                </div>
            </div>

            <div class="mb-4">
                <label
                    class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Username</label>
                <input type="text" id="new-doctor-username" placeholder="e.g. dr_jenkins"
                    class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900 placeholder:text-slate-200">
            </div>

            <div class="mb-8">
                <label class="block mb-3 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Temporary
                    Passcode</label>
                <input type="password" id="new-doctor-password" placeholder="••••••••"
                    class="w-full px-6 py-5 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-xl text-slate-900 placeholder:text-slate-200 tracking-widest">
            </div>

            <div class="flex gap-4 justify-end">
                <button onclick="closeAddDoctorModal()"
                    class="px-8 py-4 font-black text-slate-400 hover:text-slate-600 text-[10px] uppercase tracking-widest transition-colors">Cancel</button>
                <button id="confirm-add-doc-btn" onclick="confirmAddDoctor()"
                    class="bg-brand-blue hover:bg-brand-deep text-white font-black py-4 px-10 rounded-2xl transition-all shadow-xl shadow-brand-blue/30 active:scale-95 text-[10px] uppercase tracking-widest border-b-4 border-brand-deep">Establish
                    Identity</button>
            </div>
        </div>
    </div>

    <!-- Edit Doctor Modal Popup -->
    <div id="edit-doctor-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md transition-opacity"
            onclick="closeEditDoctorModal()"></div>
        <div
            class="bg-white rounded-[2.5rem] shadow-2xl max-w-md w-full p-10 relative z-10 transform scale-100 transition-all border border-white">
            <div class="flex items-center gap-4 mb-2">
                <div class="p-3 bg-brand-soft rounded-2xl text-brand-blue border border-brand-blue/10">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                        </path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-3xl font-black text-slate-900">Refine Profile</h3>
                    <p class="text-slate-400 font-bold text-[9px] uppercase tracking-widest">Update clinical security
                        credentials</p>
                </div>
            </div>

            <input type="hidden" id="edit-user-id">
            <input type="hidden" id="edit-doctor-id">

            <div class="mb-5 mt-8">
                <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Account
                    Designation</label>
                <select id="edit-doctor-role"
                    class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:bg-white transition-all font-black text-lg text-slate-900 appearance-none">
                    <option value="doctor">Doctor</option>
                    <option value="receptionist">Receptionist</option>
                    <option value="admin">Admin</option>
                    <option value="kiosk">Kiosk</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">First
                        Name</label>
                    <input type="text" id="edit-doctor-first-name"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900">
                </div>
                <div>
                    <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Last
                        Name</label>
                    <input type="text" id="edit-doctor-last-name"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900">
                </div>
            </div>

            <div class="mb-4">
                <label
                    class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">Username</label>
                <input type="text" id="edit-doctor-username"
                    class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-lg text-slate-900">
            </div>

            <div class="mb-8">
                <label class="block mb-2 font-black text-slate-400 uppercase tracking-[0.2em] text-[9px]">New Passcode
                    <span class="text-slate-300 font-bold normal-case">(Blank to keep)</span></label>
                <input type="password" id="edit-doctor-password" placeholder="••••••••"
                    class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none focus:border-brand-blue focus:shadow-2xl focus:bg-white transition-all font-black text-xl text-slate-900 tracking-widest">
            </div>

            <div class="flex gap-4 justify-end">
                <button onclick="closeEditDoctorModal()"
                    class="px-8 py-4 font-black text-slate-400 hover:text-slate-600 text-[10px] uppercase tracking-widest transition-colors">Cancel</button>
                <button id="confirm-update-doc-btn" onclick="confirmUpdateDoctor()"
                    class="bg-brand-blue hover:bg-brand-deep text-white font-black py-4 px-10 rounded-2xl transition-all shadow-xl shadow-brand-blue/30 active:scale-95 text-[10px] uppercase tracking-widest border-b-4 border-brand-deep">Commit
                    Changes</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            switchTab('<?php echo htmlspecialchars($active_tab); ?>');
            bindIPValidation(document.querySelectorAll('.ip-octet'));
        });

        function enableEdit(clinicId) {
            const row = document.querySelector(`tr[data-clinic-id="${clinicId}"]`);
            if (!row) return;

            // Enable inputs
            row.querySelectorAll('.ip-octet, .clinic-name-input').forEach(input => input.disabled = false);

            // Focus the first input (name)
            const nameInput = row.querySelector('.clinic-name-input');
            if (nameInput) {
                nameInput.focus();
                nameInput.classList.add('ring-2', 'ring-brand-blue/20', 'rounded-lg', 'bg-white/50');
            }

            // Toggle buttons
            const editBtn = document.getElementById(`edit-btn-${clinicId}`);
            const saveBtn = document.getElementById(`save-btn-${clinicId}`);

            if (editBtn) {
                editBtn.classList.add('hidden');
                editBtn.classList.remove('block');
            }
            if (saveBtn) {
                saveBtn.classList.remove('hidden');
                saveBtn.classList.add('block');

                const inputsToWatch = row.querySelectorAll('.ip-octet, .clinic-name-input');

                const checkChanges = () => {
                    const hasChanged = Array.from(inputsToWatch).some(input => input.value !== input.defaultValue);
                    if (hasChanged) {
                        saveBtn.innerHTML = 'SAVE';
                        saveBtn.classList.remove('bg-slate-400', 'hover:bg-slate-500');
                        saveBtn.classList.add('bg-brand-blue', 'hover:bg-brand-deep', 'shadow-lg', 'shadow-brand-blue/20');
                    } else {
                        saveBtn.innerHTML = 'CANCEL';
                        saveBtn.classList.remove('bg-brand-blue', 'hover:bg-brand-deep', 'shadow-lg', 'shadow-brand-blue/20');
                        saveBtn.classList.add('bg-slate-400', 'hover:bg-slate-500');
                    }
                };

                if (!row.dataset.watchesBound) {
                    inputsToWatch.forEach(input => {
                        input.addEventListener('input', checkChanges);
                        input.addEventListener('change', checkChanges);
                    });
                    row.dataset.watchesBound = "true";
                }

                checkChanges();
            }
        }

        async function saveClinicIP(clinicId) {
            const row = document.querySelector(`tr[data-clinic-id="${clinicId}"]`);
            if (!row) return;

            const btn = document.getElementById(`save-btn-${clinicId}`);

            if (btn.innerText.trim().toUpperCase() === 'CANCEL') {
                const inputsToWatch = row.querySelectorAll('.ip-octet, .clinic-name-input');
                inputsToWatch.forEach(input => {
                    input.value = input.defaultValue;
                    input.disabled = true;
                });
                const nameInput = row.querySelector('.clinic-name-input');
                if (nameInput) nameInput.classList.remove('ring-2', 'ring-brand-blue/20', 'rounded-lg', 'bg-white/50');

                btn.classList.add('hidden');
                btn.classList.remove('block');
                const editBtn = document.getElementById(`edit-btn-${clinicId}`);
                if (editBtn) {
                    editBtn.classList.remove('hidden');
                    editBtn.classList.add('block');
                }
                return;
            }

            const originalText = btn.innerHTML;
            btn.innerHTML = 'Saving...';
            btn.classList.add('opacity-75', 'cursor-not-allowed');

            const nameInput = row.querySelector('.clinic-name-input');
            const newName = nameInput ? nameInput.value.trim() : '';

            const octetInputs = Array.from(row.querySelectorAll('.ip-octet'));
            const octets = octetInputs.map(i => i.value);
            const filledCount = octets.filter(o => o.trim() !== '').length;

            let ipString = null;

            if (filledCount === 4) {
                ipString = octets.join('.');
            } else if (filledCount > 0 && filledCount < 4) {
                // Incomplete IP
                row.querySelector('.ip-group').classList.add('ring-4', 'ring-red-200', 'rounded-xl');
                setTimeout(() => row.querySelector('.ip-group').classList.remove('ring-4', 'ring-red-200'), 3000);
                showMessage("IP address is incomplete. Please fill all 4 boxes or clear them entirely.", false);
                btn.innerHTML = originalText;
                btn.classList.remove('opacity-75', 'cursor-not-allowed');
                return;
            }

            const payload = { id: clinicId, name: newName, ip: ipString };

            try {
                const res = await fetch('api.php?action=update_clinic', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();

                if (data.success) {
                    showMessage("✔ IP Address successfully updated for clinic.", true);

                    const inputsToWatch = row.querySelectorAll('.ip-octet, .clinic-name-input');
                    inputsToWatch.forEach(input => {
                        input.defaultValue = input.value;
                        input.disabled = true;
                    });
                    if (nameInput) nameInput.classList.remove('ring-2', 'ring-brand-blue/20', 'rounded-lg', 'bg-white/50');

                    document.getElementById(`save-btn-${clinicId}`).classList.add('hidden');
                    document.getElementById(`save-btn-${clinicId}`).classList.remove('block');
                    document.getElementById(`edit-btn-${clinicId}`).classList.remove('hidden');
                    document.getElementById(`edit-btn-${clinicId}`).classList.add('block');
                } else {
                    showMessage("System Error: " + data.error, false);
                }
            } catch (err) {
                showMessage("Connection Error: " + err.message, false);
            }

            btn.innerHTML = originalText;
            btn.classList.remove('opacity-75', 'cursor-not-allowed');
        }

        function showMessage(text, isSuccess) {
            const msg = document.getElementById('save-msg');
            msg.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-red-100', 'text-red-800');
            if (isSuccess) {
                msg.classList.add('bg-emerald-100', 'text-emerald-800');
            } else {
                msg.classList.add('bg-red-100', 'text-red-800');
            }
            msg.innerText = text;

            // Auto hide after 4 seconds
            setTimeout(() => {
                msg.classList.add('hidden');
            }, 4000);
        }

        function openAddClinicModal() {
            document.getElementById('new-clinic-name').value = '';
            document.getElementById('add-clinic-modal').classList.remove('hidden');
            setTimeout(() => document.getElementById('new-clinic-name').focus(), 100);
        }

        function closeAddClinicModal() {
            document.getElementById('add-clinic-modal').classList.add('hidden');
        }

        async function confirmAddClinic() {
            const input = document.getElementById('new-clinic-name');
            const clinicName = input.value.trim();

            if (!clinicName) {
                input.classList.add('ring-4', 'ring-red-200');
                setTimeout(() => input.classList.remove('ring-4', 'ring-red-200'), 2000);
                return;
            }

            const btn = document.getElementById('confirm-add-btn');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = 'Creating...';
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');

            try {
                const res = await fetch('api.php?action=create_clinic', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ clinic_name: clinicName })
                });
                const data = await res.json();

                if (data.success) {
                    closeAddClinicModal();
                    showMessage("✔ Successfully added " + data.name + " to the network.", true);

                    // Dynamically build and append the new row
                    const tbody = document.querySelector('tbody');
                    const tr = document.createElement('tr');
                    tr.className = 'border-b border-slate-100 hover:bg-slate-50 transition-colors bg-blue-50/30';
                    tr.setAttribute('data-clinic-id', data.id);

                    tr.innerHTML = `
                        <td class="py-6 px-6">
                            <input type="text"
                                class="clinic-name-input font-black text-lg text-slate-900 tracking-tighter bg-transparent border-none focus:ring-0 w-full disabled:bg-transparent px-3 py-2 rounded-lg"
                                value="${data.name}"
                                disabled>
                        </td>
                        <td class="py-6 px-6">
                            <div class="flex items-center gap-2 ip-group transition-all">
                                <input type="number" min="0" max="255" class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200" placeholder="0" value="" disabled>
                                <span class="text-xl font-black text-slate-200">.</span>
                                <input type="number" min="0" max="255" class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200" placeholder="0" value="" disabled>
                                <span class="text-xl font-black text-slate-200">.</span>
                                <input type="number" min="0" max="255" class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200" placeholder="0" value="" disabled>
                                <span class="text-xl font-black text-slate-200">.</span>
                                <input type="number" min="0" max="255" class="ip-octet w-16 px-2 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl text-center font-black text-lg text-brand-blue disabled:opacity-40 disabled:bg-transparent disabled:text-slate-400 disabled:border-transparent focus:outline-none focus:border-brand-blue focus:bg-white focus:shadow-lg transition-all placeholder:text-slate-200" placeholder="0" value="" disabled>
                            </div>
                        </td>
                        <td class="py-6 px-6 text-center">
                            <div class="flex justify-center gap-2">
                                <button onclick="enableEdit(${data.id})" id="edit-btn-${data.id}" class="bg-slate-50 hover:bg-slate-100 text-slate-600 font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest border border-slate-200 shadow-sm block">Edit</button>
                                <button onclick="saveClinicIP(${data.id})" id="save-btn-${data.id}" class="hidden bg-brand-blue hover:bg-brand-deep text-white font-black py-2.5 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg shadow-brand-blue/20">Save</button>
                                <button onclick="archiveClinic(${data.id})" class="p-2.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all" title="Archive Clinic"><svg class="w-5 h-5 block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2-0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                            </div>
                        </td>
                    `;

                    tbody.appendChild(tr);

                    // Briefly highlight the new row to show it was added
                    setTimeout(() => tr.classList.remove('bg-blue-50/30'), 2000);

                    // Re-bind input validation events for the newly added inputs
                    bindIPValidation(tr.querySelectorAll('.ip-octet'));

                } else {
                    closeAddClinicModal();
                    showMessage("System Error: " + data.error, false);
                }
            } catch (err) {
                closeAddClinicModal();
                showMessage("Connection Error: " + err.message, false);
            }

            btn.innerHTML = originalHTML;
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-not-allowed');
        }

        function openAddDoctorModal() {
            document.getElementById('new-doctor-first-name').value = '';
            document.getElementById('new-doctor-last-name').value = '';
            document.getElementById('new-doctor-username').value = '';
            document.getElementById('new-doctor-password').value = '';
            document.getElementById('add-doctor-modal').classList.remove('hidden');
            setTimeout(() => document.getElementById('new-doctor-first-name').focus(), 100);
        }

        function closeAddDoctorModal() {
            document.getElementById('add-doctor-modal').classList.add('hidden');
        }

        async function confirmAddDoctor() {
            const fNameInput = document.getElementById('new-doctor-first-name');
            const lNameInput = document.getElementById('new-doctor-last-name');
            const userInput = document.getElementById('new-doctor-username');
            const passInput = document.getElementById('new-doctor-password');
            const roleInput = document.getElementById('new-doctor-role');

            const firstName = fNameInput.value.trim();
            const lastName = lNameInput.value.trim();
            const username = userInput.value.trim();
            const password = passInput.value;
            const role = roleInput.value;

            let hasError = false;
            if (!firstName) { fNameInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => fNameInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (!lastName) { lNameInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => lNameInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (!username) { userInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => userInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (!password) { passInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => passInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (hasError) return;

            const btn = document.getElementById('confirm-add-doc-btn');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = 'Registering...';
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');

            try {
                const res = await fetch('api.php?action=create_doctor', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        firstName: firstName,
                        lastName: lastName,
                        username: username,
                        password: password,
                        role: role
                    })
                });
                const data = await res.json();

                if (data.success) {
                    closeAddDoctorModal();
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (err) {
                alert("Connection Error");
            } finally {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-not-allowed');
            }
        }


        // Helper function for the IP validation logic since dynamically added rows need it too
        function bindIPValidation(inputsNodeList) {
            inputsNodeList.forEach((input, index, inputs) => {
                input.addEventListener('keydown', (e) => {
                    if (['e', 'E', '+', '-', '.'].includes(e.key)) {
                        e.preventDefault();
                    }
                    if (e.key === 'Backspace' && input.value === '' && index > 0) {
                        inputs[index - 1].focus();
                    }
                });

                input.addEventListener('input', (e) => {
                    let val = parseInt(e.target.value);
                    if (val > 255) e.target.value = 255;
                    if (val < 0) e.target.value = 0;

                    if (e.target.value.length === 3 && index < inputs.length - 1) {
                        const group = input.closest('.ip-group');
                        const nextInputInGroup = group.querySelectorAll('.ip-octet')[Array.from(group.querySelectorAll('.ip-octet')).indexOf(input) + 1];
                        if (nextInputInGroup) {
                            nextInputInGroup.focus();
                        }
                    }
                });
            });
        }

        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('block');
            });
            document.getElementById('content-' + tabId).classList.remove('hidden');
            document.getElementById('content-' + tabId).classList.add('block');

            document.querySelectorAll('.tab-btn').forEach(btn => {
                const id = btn.id.replace('tab-', '');
                if (id === tabId) {
                    btn.className = "tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-brand-blue text-brand-blue transition-all";
                } else {
                    btn.className = "tab-btn pb-5 px-6 text-xs font-black uppercase tracking-widest border-b-4 border-transparent text-slate-400 hover:text-slate-600 transition-all";
                }
            });
        }

        function togglePasswordVisibility(btn) {
            const container = btn.closest('.doctor-password-container');
            const input = container.querySelector('.doctor-password-input');
            const eyeIcon = container.querySelector('.eye-icon');
            const eyeSlashIcon = container.querySelector('.eye-slash-icon');

            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeSlashIcon.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeSlashIcon.classList.add('hidden');
                eyeIcon.classList.remove('hidden');
            }
        }

        function openEditDoctorModal(userId, docId, fName, lName, username, role) {
            document.getElementById('edit-user-id').value = userId;
            document.getElementById('edit-doctor-id').value = docId;
            document.getElementById('edit-doctor-first-name').value = fName;
            document.getElementById('edit-doctor-last-name').value = lName;
            document.getElementById('edit-doctor-username').value = username;
            document.getElementById('edit-doctor-role').value = role;
            document.getElementById('edit-doctor-password').value = '';

            document.getElementById('edit-doctor-modal').classList.remove('hidden');
            setTimeout(() => document.getElementById('edit-doctor-first-name').focus(), 100);
        }

        function closeEditDoctorModal() {
            document.getElementById('edit-doctor-modal').classList.add('hidden');
        }

        async function confirmUpdateDoctor() {
            const userId = document.getElementById('edit-user-id').value;
            const docId = document.getElementById('edit-doctor-id').value;
            const fNameInput = document.getElementById('edit-doctor-first-name');
            const lNameInput = document.getElementById('edit-doctor-last-name');
            const userInput = document.getElementById('edit-doctor-username');
            const passInput = document.getElementById('edit-doctor-password');

            const firstName = fNameInput.value.trim();
            const lastName = lNameInput.value.trim();
            const username = userInput.value.trim();
            const role = document.getElementById('edit-doctor-role').value;
            const password = passInput.value;

            let hasError = false;
            if (!firstName) { fNameInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => fNameInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (!lastName) { lNameInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => lNameInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (!username) { userInput.classList.add('ring-4', 'ring-red-200'); setTimeout(() => userInput.classList.remove('ring-4', 'ring-red-200'), 2000); hasError = true; }
            if (hasError) return;

            const btn = document.getElementById('confirm-update-doc-btn');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = 'Saving Changes...';
            btn.disabled = true;

            try {
                const res = await fetch('api.php?action=update_doctor', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: docId,
                        userId: userId,
                        firstName: firstName,
                        lastName: lastName,
                        username: username,
                        role: role,
                        password: password,
                        skip_password_check: true
                    })
                });
                const data = await res.json();

                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (err) {
                alert("Connection Error");
            } finally {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }
        }

        async function archiveClinic(id) {
            if (!confirm("Are you sure you want to archive this clinic? It will be removed from all future selections.")) return;

            try {
                const res = await fetch('api.php?action=archive_clinic', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }

        async function archiveDoctor(id) {
            if (!confirm("Are you sure you want to archive this account? They will lose access to the system.")) return;

            try {
                const res = await fetch('api.php?action=archive_doctor', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }

        async function unarchiveClinic(id) {
            if (!confirm("Are you sure you want to restore this clinic?")) return;

            try {
                const res = await fetch('api.php?action=unarchive_clinic', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }

        async function unarchiveAccount(id) {
            if (!confirm("Are you sure you want to restore this account? You will need to re-configure their credentials after restoring.")) return;

            try {
                const res = await fetch('api.php?action=unarchive_account', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }

        async function deleteArchivedClinic(id) {
            if (!confirm("WARNING: This will permanently delete this clinic from the database. This action CANNOT be undone. Are you absolutely sure?")) return;

            try {
                const res = await fetch('api.php?action=delete_clinic', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }

        async function deleteArchivedAccount(id) {
            if (!confirm("WARNING: This will permanently delete this user account and its associated records. This action CANNOT be undone. Are you absolutely sure?")) return;

            try {
                const res = await fetch('api.php?action=delete_account', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Error: " + data.error);
                }
            } catch (e) {
                alert("Connection error.");
            }
        }
    </script>
</body>

</html>