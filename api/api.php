<?php
require '../config/db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action == 'dashboard') {
    // get dashboard data (clinics)
    $sql = "SELECT c.clinic_number, cs.status, cs.last_called, 
            IF(q.queue_number > 0, LPAD(q.queue_number, 3, '0'), '') as queue_number, 
            q.patient_name, d.name as doctor_name,
            (SELECT COUNT(*) FROM queues 
             WHERE status = 'waiting' 
             AND (clinic_id = c.id OR (clinic_id IS NULL AND doctor_id = d.id))
            ) as waiting_count,
            (SELECT GROUP_CONCAT(LPAD(queue_number, 3, '0') ORDER BY id ASC) FROM queues 
             WHERE status = 'waiting' 
             AND (clinic_id = c.id OR (clinic_id IS NULL AND doctor_id = d.id))
            ) as waiting_list
            FROM clinic_status cs
            JOIN clinics c ON cs.clinic_id = c.id
            LEFT JOIN queues q ON cs.current_queue_id = q.id
            LEFT JOIN doctors d ON d.current_clinic_id = c.id
            WHERE c.is_archived = 0
            ORDER BY LENGTH(c.clinic_number) ASC, c.clinic_number ASC";
    $res = $conn->query($sql);
    $clinics = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $clinics[] = $row;
        }
    }

    // get reception state
    $r_res = $conn->query("SELECT IF(queue_number > 0, LPAD(queue_number, 3, '0'), '') as queue_number, patient_type, updated_at FROM reception_calls WHERE id = 1");
    $reception = $r_res->fetch_assoc();

    echo json_encode([
        'clinics' => $clinics,
        'reception' => $reception
    ]);
    exit;
}

if ($action == 'trigger_reception_call') {
    $data = json_decode(file_get_contents('php://input'), true);
    $q_num = $data['queue_number'] ?? '';
    $p_type = $data['patient_type'] ?? '';
    
    // We ensure updated_at always increases to trigger the dashboard's change detection, 
    // even if multiple calls happen in the same second.
    $sql = "UPDATE reception_calls 
            SET queue_number = ?, 
                patient_type = ?, 
                updated_at = FROM_UNIXTIME(GREATEST(UNIX_TIMESTAMP(updated_at) + 1, UNIX_TIMESTAMP())) 
            WHERE id = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $q_num, $p_type);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        $doctor_id = $_POST['doctor_id'] ?? 0;
        $clinic_id = $_POST['clinic_id'] ?? 0;
        $patient_type = $_POST['patient_type'] ?? 'Regular';
    } else {
        $doctor_id = $data['doctor_id'] ?? 0;
        $clinic_id = $data['clinic_id'] ?? 0;
        $patient_type = $data['patient_type'] ?? 'Regular';
    }

    // Server-side check for archives
    $check_stmt = $conn->prepare("SELECT (SELECT is_archived FROM doctors WHERE id = ?) as d_archived, (SELECT is_archived FROM clinics WHERE id = ?) as c_archived");
    $check_stmt->bind_param("ii", $doctor_id, $clinic_id);
    $check_stmt->execute();
    $states = $check_stmt->get_result()->fetch_assoc();
    if ($states['d_archived'] == 1 || $states['c_archived'] == 1) {
        echo json_encode(['success' => false, 'error' => 'The selected doctor or clinic is currently archived.']);
        exit;
    }

    if ($patient_type === 'Senior' || $patient_type === 'Senior/PWD') {
        $patient_name = "Senior/PWD Patient";
    } else if ($patient_type === 'PWD') {
        $patient_name = "PWD Patient";
    } else if ($patient_type === 'Pedia') {
        $patient_name = "Pedia Patient";
    } else if ($patient_type === 'OB GYNE') {
        $patient_name = "OB GYNE Patient";
    } else {
        $patient_name = "Walk-in Patient";
    }

    // get next queue number globally (unique across all doctors)
    $sql_qn = "SELECT MAX(queue_number) as max_q FROM queues WHERE DATE(created_at) = CURDATE()";
    $stmt_qn = $conn->prepare($sql_qn);
    $stmt_qn->execute();
    $res = $stmt_qn->get_result();
    $row = $res->fetch_assoc();
    $next_q = ($row['max_q'] ? $row['max_q'] : 0) + 1;

    // Convert 0 to null for DB (Common Kiosk registrations have 0 doctor/clinic)
    $db_doctor_id = ($doctor_id > 0) ? $doctor_id : null;
    $db_clinic_id = ($clinic_id > 0) ? $clinic_id : null;

    $stmt = $conn->prepare("INSERT INTO queues (queue_number, patient_name, doctor_id, clinic_id, status) VALUES (?, ?, ?, ?, 'waiting')");
    // Use 's' for doctor_id and clinic_id since they can now both be NULL
    $stmt->bind_param("isss", $next_q, $patient_name, $db_doctor_id, $db_clinic_id);
    if ($stmt->execute()) {
        $padded_q = str_pad($next_q, 3, "0", STR_PAD_LEFT);
        echo json_encode(['success' => true, 'queue_number' => $padded_q]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'doctor_state') {
    $clinic_id = intval($_GET['clinic_id'] ?? 0);
    $doctor_id = intval($_GET['doctor_id'] ?? 0);

    $data = [];
    if ($clinic_id > 0) {
        $sql = "SELECT c.clinic_number, cs.status as clinic_status, q.id as queue_id, q.patient_name, LPAD(q.queue_number, 3, '0') as queue_number
                FROM clinic_status cs
                JOIN clinics c ON cs.clinic_id = c.id
                LEFT JOIN queues q ON cs.current_queue_id = q.id
                WHERE cs.clinic_id = " . $clinic_id;
        $res = $conn->query($sql);
        $data = $res ? $res->fetch_assoc() : [];
    }

    if (!$data) {
        $data = [
            'clinic_number' => 'None',
            'clinic_status' => 'inactive',
            'queue_id' => null,
            'patient_name' => 'None',
            'queue_number' => '--'
        ];
    }

    // Fetch waiting list specific to this doctor (direct or via clinic)
    $wait_sql = "SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name FROM queues 
                 WHERE status = 'waiting' 
                 AND (clinic_id = $clinic_id OR (doctor_id = $doctor_id AND doctor_id > 0)) 
                 ORDER BY id ASC";
    $wait_res = $conn->query($wait_sql);
    $waiting_list = [];
    if ($wait_res) {
        while ($w = $wait_res->fetch_assoc()) {
            $waiting_list[] = $w;
        }
    }
    $data['waiting_list_details'] = $waiting_list;
    $data['waiting_count'] = count($waiting_list);

    // Fetch history list
    $hist_sql = "SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name, status FROM queues 
                 WHERE status IN ('done', 'skipped', 'clinic_noshow', 'noshow') 
                 AND (clinic_id = $clinic_id OR (doctor_id = $doctor_id AND doctor_id > 0)) 
                 AND DATE(created_at) = CURDATE() 
                 ORDER BY id DESC";
    $hist_res = $conn->query($hist_sql);
    $history_list = [];
    if ($hist_res) {
        while ($h = $hist_res->fetch_assoc()) {
            $history_list[] = $h;
        }
    }
    $data['history_list'] = $history_list;

    echo json_encode($data);
    exit;
}

if ($action == 'call_next') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;

    $queue_id = $data['queue_id'] ?? 0;
    
    // Disable automatic completion. Ensure they resolve the current patient first.
    // Auto-complete previous patient if any are currently serving in this clinic
    $conn->query("UPDATE queues SET status = 'done' WHERE clinic_id = $clinic_id AND status = 'serving'");
    $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");

    if ($queue_id > 0) {
        // Manual override: get the specifically selected queue
        // Ensure it belongs to this clinic OR is in the common queue (clinic_id is null)
        $sql = "SELECT id, queue_number, patient_name FROM queues 
                WHERE id = ? AND status IN ('waiting', 'skipped', 'noshow')
                AND (clinic_id = ? OR clinic_id IS NULL)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $queue_id, $clinic_id);
    } else {
        // get next waiting patient for THIS CLINIC or THIS DOCTOR (if clinic is null)
        // We prioritize patients specifically assigned to this cabin OR specifically to the doctor
        $sql = "SELECT id, queue_number, patient_name FROM queues 
                WHERE (clinic_id = ? OR (clinic_id IS NULL AND doctor_id = (SELECT d2.id FROM doctors d2 WHERE d2.current_clinic_id = ? LIMIT 1))) 
                AND status = 'waiting' 
                ORDER BY id ASC LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $clinic_id, $clinic_id);
    }
    
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    if ($row) {
        $next_q_id = $row['id'];

        // Update patient to serving AND update their clinic_id to the doctors current cabin
        $conn->query("UPDATE queues SET status = 'serving', clinic_id = $clinic_id WHERE id = $next_q_id");
        $conn->query("UPDATE clinic_status SET status = 'serving', current_queue_id = $next_q_id, last_called = UNIX_TIMESTAMP() WHERE clinic_id = $clinic_id");
        echo json_encode(['success' => true, 'message' => 'Next patient called']);
    } else {
        $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");
        echo json_encode(['success' => true, 'message' => 'No more waiting patients. Clinic marked as vacant.']);
    }
    exit;
}

if ($action == 'mark_done') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;
    $conn->query("UPDATE queues SET status = 'done' WHERE clinic_id = $clinic_id AND status = 'serving'");
    $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");
    echo json_encode(['success' => true, 'message' => 'Patient marked as done. Clinic marked as vacant.']);
    exit;
}

if ($action == 'mark_skipped') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;
    $conn->query("UPDATE queues SET status = 'skipped' WHERE clinic_id = $clinic_id AND status = 'serving'");
    $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");
    echo json_encode(['success' => true, 'message' => 'Patient marked as skipped. Clinic marked as vacant.']);
    exit;
}

if ($action == 'mark_noshow') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;
    $conn->query("UPDATE queues SET status = 'clinic_noshow' WHERE clinic_id = $clinic_id AND status = 'serving'");
    $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");
    echo json_encode(['success' => true, 'message' => 'Patient marked as no-show. Clinic marked as vacant.']);
    exit;
}

if ($action == 'recall_patient') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;
    $queue_id = $data['queue_id'] ?? 0;

    // mark current as done first if serving
    $conn->query("UPDATE queues SET status = 'done' WHERE clinic_id = $clinic_id AND status = 'serving'");

    // update the skipped patient to serving
    $conn->query("UPDATE queues SET status = 'serving', clinic_id = $clinic_id WHERE id = $queue_id");
    // Ensure last_called always changes for the dashboard
    $conn->query("UPDATE clinic_status SET status = 'serving', current_queue_id = $queue_id, last_called = GREATEST(COALESCE(last_called, 0) + 1, UNIX_TIMESTAMP()) WHERE clinic_id = $clinic_id");

    echo json_encode(['success' => true, 'message' => 'Patient recalled successfully!']);
    exit;
}

if ($action == 'call_again') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = intval($data['clinic_id'] ?? 0);
    // Force an update to last_called by always incrementing it.
    // This ensures the dashboard's comparison (last_called !== previousValue) always triggers.
    $conn->query("UPDATE clinic_status SET last_called = GREATEST(COALESCE(last_called, 0) + 1, UNIX_TIMESTAMP()) WHERE clinic_id = $clinic_id AND status = 'serving'");
    echo json_encode(['success' => true, 'message' => 'Recall triggered.']);
    exit;
}

if ($action == 'mark_vacant') {
    $data = json_decode(file_get_contents('php://input'), true);
    $clinic_id = $data['clinic_id'] ?? 0;
    $conn->query("UPDATE clinic_status SET status = 'vacant', current_queue_id = NULL WHERE clinic_id = $clinic_id");
    echo json_encode(['success' => true, 'message' => 'Clinic marked as vacant.']);
    exit;
}

if ($action == 'update_clinic') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $ip = trim($data['ip'] ?? '');

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid clinic ID']);
        exit;
    }

    $sql = "UPDATE clinics SET clinic_number = ?, ip_address = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);

    $db_ip = empty($ip) ? null : $ip;
    if ($db_ip && !filter_var($db_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        echo json_encode(['success' => false, 'error' => 'Invalid IP format']);
        exit;
    }

    $stmt->bind_param("ssi", $name, $db_ip, $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'update_ips') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        echo json_encode(['success' => false, 'error' => 'Invalid data format']);
        exit;
    }

    foreach ($data as $clinic) {
        $id = intval($clinic['id']);
        $ip = trim($clinic['ip']);

        if (empty($ip)) {
            $stmt = $conn->prepare("UPDATE clinics SET ip_address = NULL WHERE id = ?");
            $stmt->bind_param("i", $id);
        } else {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                echo json_encode(['success' => false, 'error' => "Invalid IP format: $ip"]);
                exit;
            }
            $stmt = $conn->prepare("UPDATE clinics SET ip_address = ? WHERE id = ?");
            $stmt->bind_param("si", $ip, $id);
        }
        $stmt->execute();
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action == 'create_clinic') {
    $data = json_decode(file_get_contents('php://input'), true);
    $newName = trim($data['clinic_name'] ?? '');

    if (empty($newName)) {
        echo json_encode(['success' => false, 'error' => 'Clinic name cannot be empty']);
        exit;
    }

    // Insert into clinics table
    $stmt = $conn->prepare("INSERT INTO clinics (clinic_number) VALUES (?)");
    $stmt->bind_param("s", $newName);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        // Insert starting status into clinic_status table
        $conn->query("INSERT INTO clinic_status (clinic_id, status) VALUES ($newId, 'vacant')");

        echo json_encode(['success' => true, 'id' => $newId, 'name' => $newName]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'create_doctor') {
    $data = json_decode(file_get_contents('php://input'), true);
    $fName = trim($data['firstName'] ?? '');
    $lName = trim($data['lastName'] ?? '');
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? 'doctor';

    if (empty($fName) || empty($lName) || empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'All fields are required.']);
        exit;
    }

    $fullName = ($role === 'doctor') ? "Dr. $fName $lName" : "$fName $lName";

    // Check if username is already taken
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Username is already taken.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        $stmt_doc = $conn->prepare("INSERT INTO doctors (name) VALUES (?)");
        $stmt_doc->bind_param("s", $fullName);
        $stmt_doc->execute();
        $new_doc_id = $stmt_doc->insert_id;

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt_user = $conn->prepare("INSERT INTO users (username, password, role, relation_id) VALUES (?, ?, ?, ?)");
        $stmt_user->bind_param("sssi", $username, $hash, $role, $new_doc_id);
        $stmt_user->execute();

        $conn->commit();
        echo json_encode(['success' => true, 'id' => $new_doc_id, 'name' => $fullName]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Transaction failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action == 'get_doctor_clinic') {
    $doctor_id = intval($_GET['doctor_id'] ?? 0);
    if ($doctor_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid doctor ID']);
        exit;
    }

    $stmt = $conn->prepare("SELECT d.current_clinic_id, c.clinic_number 
                            FROM doctors d 
                            LEFT JOIN clinics c ON d.current_clinic_id = c.id 
                            WHERE d.id = ?");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    if ($row && $row['current_clinic_id']) {
        echo json_encode([
            'success' => true,
            'clinic_id' => $row['current_clinic_id'],
            'clinic_name' => $row['clinic_number']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No active login for this doctor']);
    }
    exit;
}

if ($action == 'update_doctor') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0); // doctor_id
    $userId = intval($data['userId'] ?? 0);
    $fName = trim($data['firstName'] ?? '');
    $lName = trim($data['lastName'] ?? '');
    $newUsername = trim($data['username'] ?? '');
    $role = $data['role'] ?? null;
    $newPassword = $data['password'] ?? '';
    $oldPassword = $data['old_password'] ?? '';
    $skipCheck = isset($data['skip_password_check']);

    if (empty($fName) || empty($lName) || empty($newUsername) || ($id <= 0 && $userId <= 0)) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters. First Name, Last Name and Username are required.']);
        exit;
    }

    // Fetch user to know current role and current relation_id
    $u_stmt = $conn->prepare("SELECT role, relation_id FROM users WHERE id = ?");
    $u_stmt->bind_param("i", $userId);
    $u_stmt->execute();
    $u_data = $u_stmt->get_result()->fetch_assoc();
    if (!$u_data) {
        echo json_encode(['success' => false, 'error' => 'User not found.']);
        exit;
    }
    $currentRole = $u_data['role'];
    if ($role === null)
        $role = $currentRole;
    if ($id <= 0)
        $id = intval($u_data['relation_id']);

    $fullName = ($role === 'doctor') ? "Dr. $fName $lName" : "$fName $lName";

    // VERIFY OLD PASSWORD IF CHANGING PASSWORD OR IF NOT SKIPPING
    if (!$skipCheck || !empty($newPassword)) {
        if (empty($oldPassword)) {
            echo json_encode(['success' => false, 'error' => 'Current password is required to save changes.']);
            exit;
        }
        $auth_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $auth_stmt->bind_param("i", $userId);
        $auth_stmt->execute();
        $auth_res = $auth_stmt->get_result();
        if ($user_data = $auth_res->fetch_assoc()) {
            if (!password_verify($oldPassword, $user_data['password'])) {
                echo json_encode(['success' => false, 'error' => 'Incorrect current password.']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'User profile not found.']);
            exit;
        }
    }

    // Check if new username is taken by another user
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check_stmt->bind_param("si", $newUsername, $userId);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Username is already taken by another account.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        if ($id > 0) {
            $stmt_doc = $conn->prepare("UPDATE doctors SET name = ? WHERE id = ?");
            $stmt_doc->bind_param("si", $fullName, $id);
            $stmt_doc->execute();
        }

        if (!empty($newPassword)) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt_user = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
            $stmt_user->bind_param("sssi", $newUsername, $hash, $role, $userId);
        } else {
            $stmt_user = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
            $stmt_user->bind_param("ssi", $newUsername, $role, $userId);
        }
        $stmt_user->execute();

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Transaction failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action == 'archive_clinic') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid clinic ID.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE clinics SET is_archived = 1 WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'archive_doctor') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['id'] ?? 0);

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid Account ID.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        // Fetch relation_id to archive the doctor record too if it exists
        $stmt_rel = $conn->prepare("SELECT relation_id FROM users WHERE id = ?");
        $stmt_rel->bind_param("i", $userId);
        $stmt_rel->execute();
        $rel_data = $stmt_rel->get_result()->fetch_assoc();
        $rel_id = $rel_data ? intval($rel_data['relation_id']) : 0;

        if ($rel_id > 0) {
            $stmt = $conn->prepare("UPDATE doctors SET is_archived = 1 WHERE id = ?");
            $stmt->bind_param("i", $rel_id);
            $stmt->execute();
        }

        $stmt_user = $conn->prepare("UPDATE users SET is_archived = 1 WHERE id = ?");
        $stmt_user->bind_param("i", $userId);
        $stmt_user->execute();

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Transaction failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action == 'unarchive_clinic') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid clinic ID.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE clinics SET is_archived = 0 WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'unarchive_account') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['id'] ?? 0);

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid Account ID.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        // Fetch relation_id to unarchive the doctor record too if it exists
        $stmt_rel = $conn->prepare("SELECT relation_id FROM users WHERE id = ?");
        $stmt_rel->bind_param("i", $userId);
        $stmt_rel->execute();
        $rel_data = $stmt_rel->get_result()->fetch_assoc();
        $rel_id = $rel_data ? intval($rel_data['relation_id']) : 0;

        if ($rel_id > 0) {
            $stmt = $conn->prepare("UPDATE doctors SET is_archived = 0 WHERE id = ?");
            $stmt->bind_param("i", $rel_id);
            $stmt->execute();
        }

        $stmt_user = $conn->prepare("UPDATE users SET is_archived = 0 WHERE id = ?");
        $stmt_user->bind_param("i", $userId);
        $stmt_user->execute();

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Unarchive failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action == 'delete_clinic') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid clinic ID.']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM clinics WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'delete_account') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['id'] ?? 0);

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid Account ID.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        // Fetch relation_id to delete the doctor record too if it exists
        $stmt_rel = $conn->prepare("SELECT relation_id FROM users WHERE id = ?");
        $stmt_rel->bind_param("i", $userId);
        $stmt_rel->execute();
        $rel_data = $stmt_rel->get_result()->fetch_assoc();
        $rel_id = $rel_data ? intval($rel_data['relation_id']) : 0;

        if ($rel_id > 0) {
            $stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");
            $stmt->bind_param("i", $rel_id);
            $stmt->execute();
        }

        $stmt_user = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt_user->bind_param("i", $userId);
        $stmt_user->execute();

        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Delete failed: ' . $e->getMessage()]);
    }
    exit;
}

if ($action == 'get_next_queue') {
    $res = $conn->query("SELECT MAX(queue_number) as last_q FROM queues WHERE DATE(created_at) = CURDATE()");
    $last_q = 0;
    if ($res) {
        $row = $res->fetch_assoc();
        $last_q = intval($row['last_q'] ?? 0);
    }
    $next_q = $last_q + 1;
    echo json_encode(['success' => true, 'next_queue' => str_pad($next_q, 3, '0', STR_PAD_LEFT)]);
    exit;
}

if ($action == 'get_next_priority_common') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['queue_seq_index'])) {
        $_SESSION['queue_seq_index'] = 0;
    }

    // Manual Selection Override
    $manual_id = isset($_GET['queue_id']) ? intval($_GET['queue_id']) : 0;
    if ($manual_id > 0) {
        $res = $conn->query("SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name 
                             FROM queues 
                             WHERE id = $manual_id 
                             AND status IN ('waiting', 'skipped', 'noshow') 
                             LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            echo json_encode(['success' => true, 'data' => $row]);
            exit;
        }
    }

    // Explicit 6-step iteration sequence mandated by user
    $sequence = [
        0 => "patient_name LIKE 'Senior/PWD%' OR patient_name LIKE 'PWD Patient%'",
        1 => "patient_name LIKE 'Regular%'",
        2 => "patient_name LIKE 'OB GYNE%'",
        3 => "patient_name LIKE 'Regular%'",
        4 => "patient_name LIKE 'Pedia%'",
        5 => "patient_name LIKE 'Regular%'"
    ];

    $found_ticket = null;
    $attempts = 0;

    while ($attempts < 6) {
        $idx = $_SESSION['queue_seq_index'] % 6;
        $condition = $sequence[$idx];

        $sql = "SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name 
                FROM queues 
                WHERE status = 'waiting' 
                AND doctor_id IS NULL 
                AND clinic_id IS NULL 
                AND DATE(created_at) = CURDATE()
                AND ($condition)
                ORDER BY id ASC 
                LIMIT 1";

        $res = $conn->query($sql);
        if ($res && $res->num_rows > 0) {
            $found_ticket = $res->fetch_assoc();
            // Assign the next sequence cursor 
            $_SESSION['queue_seq_index'] = ($idx + 1) % 6;
            break;
        }

        // Loop continuously to fallback or skip missing categories dynamically
        $_SESSION['queue_seq_index'] = ($idx + 1) % 6;
        $attempts++;
    }

    // Fallback: Just grab whatever is left in case of unexpected edge types
    if (!$found_ticket) {
        $sql = "SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name 
                FROM queues 
                WHERE status = 'waiting' 
                AND doctor_id IS NULL 
                AND clinic_id IS NULL 
                AND DATE(created_at) = CURDATE()
                ORDER BY id ASC 
                LIMIT 1";
        $res = $conn->query($sql);
        if ($res && $res->num_rows > 0) {
            $found_ticket = $res->fetch_assoc();
        }
    }

    echo json_encode(['success' => true, 'data' => $found_ticket]);
    exit;
}

if ($action == 'assign_queue') {
    $data = json_decode(file_get_contents('php://input'), true);
    $queue_id = intval($data['queue_id'] ?? 0);
    $doctor_id = intval($data['doctor_id'] ?? 0);

    if ($queue_id <= 0 || $doctor_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid queue or doctor ID']);
        exit;
    }

    $stmt = $conn->prepare("SELECT current_clinic_id FROM doctors WHERE id = ?");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $d_row = $stmt->get_result()->fetch_assoc();
    $clinic_id = $d_row['current_clinic_id'] ?? null;

    $stmt_upd = $conn->prepare("UPDATE queues SET doctor_id = ?, clinic_id = ?, status = 'waiting' WHERE id = ?");
    $stmt_upd->bind_param("iii", $doctor_id, $clinic_id, $queue_id);

    if ($stmt_upd->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit;
}

if ($action == 'mark_done_common') {
    $data = json_decode(file_get_contents('php://input'), true);
    $q_id = intval($data['queue_id'] ?? 0);
    if ($q_id > 0) {
        $conn->query("UPDATE queues SET status = 'done' WHERE id = $q_id");
        $conn->query("UPDATE reception_calls SET queue_number = '---', patient_type = 'Ready to Call', updated_at = updated_at WHERE id = 1");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid queue ID']);
    }
    exit;
}

if ($action == 'mark_noshow_common') {
    $data = json_decode(file_get_contents('php://input'), true);
    $q_id = intval($data['queue_id'] ?? 0);
    if ($q_id > 0) {
        $conn->query("UPDATE queues SET status = 'noshow' WHERE id = $q_id");
        $conn->query("UPDATE reception_calls SET queue_number = '---', patient_type = 'Ready to Call', updated_at = updated_at WHERE id = 1");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid queue ID']);
    }
    exit;
}

if ($action == 'get_common_state') {
    // Waiting Common
    $wait_res = $conn->query("SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name 
                             FROM queues 
                             WHERE status = 'waiting' AND doctor_id IS NULL AND DATE(created_at) = CURDATE()
                             ORDER BY 
                                 CASE 
                                     WHEN patient_name LIKE 'Senior/PWD%' OR patient_name LIKE 'PWD Patient%' THEN 1
                                     WHEN patient_name LIKE 'Pedia%' THEN 2
                                     WHEN patient_name LIKE 'OB GYNE%' THEN 3
                                     ELSE 4
                                 END ASC, 
                                 id ASC");
    $waiting = [];
    while ($r = $wait_res->fetch_assoc())
        $waiting[] = $r;

    // Skipped Common
    $skip_res = $conn->query("SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name 
                             FROM queues 
                             WHERE status = 'skipped' AND doctor_id IS NULL AND DATE(created_at) = CURDATE()
                             ORDER BY id DESC");
    $skipped = [];
    while ($r = $skip_res->fetch_assoc())
        $skipped[] = $r;

    // Done Common
    $done_res = $conn->query("SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name, status, doctor_id 
                             FROM queues 
                             WHERE DATE(created_at) = CURDATE() 
                             AND ((status = 'done' AND doctor_id IS NULL) OR doctor_id IS NOT NULL)
                             ORDER BY id DESC");
    $done = [];
    while ($r = $done_res->fetch_assoc())
        $done[] = $r;

    // No-Show Common
    $noshow_res = $conn->query("SELECT id, LPAD(queue_number, 3, '0') as queue_number, patient_name, status 
                               FROM queues 
                               WHERE status = 'noshow' AND doctor_id IS NULL AND DATE(created_at) = CURDATE()
                               ORDER BY id DESC");
    $noshow = [];
    while ($r = $noshow_res->fetch_assoc())
        $noshow[] = $r;

    echo json_encode(['success' => true, 'waiting' => $waiting, 'skipped' => $skipped, 'done' => $done, 'noshow' => $noshow]);
    exit;
}

if ($action == 'mark_skipped_common') {
    $data = json_decode(file_get_contents('php://input'), true);
    $queue_id = intval($data['queue_id'] ?? 0);
    $conn->query("UPDATE queues SET status = 'skipped' WHERE id = $queue_id");
    $conn->query("UPDATE reception_calls SET queue_number = '---', patient_type = 'Ready to Call', updated_at = updated_at WHERE id = 1");
    echo json_encode(['success' => true]);
    exit;
}

if ($action == 'typecast_tts') {
    // Typecast AI Text-to-Speech Proxy Endpoint
    // This bypasses CORS issues by making the request from PHP server-side

    error_log("Typecast TTS Request received");

    $data = json_decode(file_get_contents('php://input'), true);
    $text = $data['text'] ?? '';
    $voice_id = $data['voice_id'] ?? 'tc_6412c42d733f60ab8ad369a9';
    $model = $data['model'] ?? 'ssfm-v21';

    if (empty($text)) {
        error_log("Typecast TTS: Text is required");
        echo json_encode(['error' => 'Text is required', 'success' => false]);
        http_response_code(400);
        exit;
    }

    error_log("Typecast TTS: Generating audio for text: " . $text);

    $TYPECAST_API_KEY = '__pltXzNHPCdD2P4jifPe6hXXA2TBCJSvBKtNSMEhXMhH';

    $payload = json_encode([
        'text' => $text,
        'voice_id' => $voice_id,
        'model' => $model,
        'language' => 'eng',
        'output' => [
            'audio_format' => 'mp3',
            'audio_tempo' => 0.8
        ]
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.typecast.ai/v1/text-to-speech');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-API-KEY: ' . $TYPECAST_API_KEY,
        'Content-Type: application/json'
    ]);
    // Fix SSL certificate issue on local XAMPP/WAMP
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log("Typecast CURL Error: " . $curlError);
        echo json_encode(['error' => 'CURL Error: ' . $curlError, 'success' => false]);
        http_response_code(500);
        exit;
    }

    if ($httpCode !== 200) {
        error_log("Typecast API Error (HTTP $httpCode): " . $response);
        echo json_encode([
            'error' => "Typecast API returned HTTP $httpCode",
            'details' => $response,
            'success' => false
        ]);
        http_response_code($httpCode);
        exit;
    }

    // Successfully got audio, return it as base64
    $audioBase64 = base64_encode($response);
    echo json_encode([
        'success' => true,
        'audio_base64' => $audioBase64,
        'content_type' => 'audio/mpeg'
    ]);
    exit;
}

echo json_encode(['error' => 'Invalid action']);

