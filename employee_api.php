<?php
require 'config.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

$current = current_user();
$role = $current['role'];
$action = $_REQUEST['action'] ?? 'list';

$page = intval($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

if ($action === 'list') {

    $stmtTotal = $pdo->query("SELECT COUNT(*) FROM employees");
    $total = $stmtTotal->fetchColumn();


    $stmt = $pdo->prepare("SELECT * FROM employees ORDER BY id DESC LIMIT :offset, :perPage");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'=>true,
        'data'=>$data,
        'total'=>$total,
        'perPage'=>$perPage
    ]);
    exit;
}

if ($action === 'get') {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    $emp = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$emp]);
    exit;
}

if ($action === 'save') {
    if (!in_array($role,['super_admin','admin'])) {
        echo json_encode(['success'=>false,'message'=>'Not allowed']);
        exit;
    }

    $id = intval($_POST['id'] ?? 0);
    $emp_name = trim($_POST['emp_name'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $dob = $_POST['dob'] ?? null;
    $doj = $_POST['doj'] ?? null;
    $blood_group = trim($_POST['blood_group'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($id) {
        $stmt = $pdo->prepare("UPDATE employees SET emp_name=:emp_name, designation=:designation, dob=:dob, doj=:doj, blood_group=:blood_group, mobile=:mobile, email=:email, address=:address WHERE id=:id");
        $stmt->execute([
            'emp_name'=>$emp_name,
            'designation'=>$designation,
            'dob'=>$dob,
            'doj'=>$doj,
            'blood_group'=>$blood_group,
            'mobile'=>$mobile,
            'email'=>$email,
            'address'=>$address,
            'id'=>$id
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO employees (emp_name, designation, dob, doj, blood_group, mobile, email, address) VALUES (:emp_name,:designation,:dob,:doj,:blood_group,:mobile,:email,:address)");
        $stmt->execute([
            'emp_name'=>$emp_name,
            'designation'=>$designation,
            'dob'=>$dob,
            'doj'=>$doj,
            'blood_group'=>$blood_group,
            'mobile'=>$mobile,
            'email'=>$email,
            'address'=>$address
        ]);
    }
    echo json_encode(['success'=>true]);
    exit;
}

if ($action === 'delete') {
    if (!in_array($role,['super_admin','admin'])) {
        echo json_encode(['success'=>false,'message'=>'Not allowed']);
        exit;
    }
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    echo json_encode(['success'=>true]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
