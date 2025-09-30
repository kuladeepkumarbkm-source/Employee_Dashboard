<?php
require 'config.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success'=>false, 'message'=>'Not authenticated']);
    exit;
}

$current = current_user();
$role = $current['role'];
$action = $_REQUEST['action'] ?? 'list';

$perPage = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$search = trim($_GET['search'] ?? '');

if ($action === 'list') {
    $params = [];
    if ($role === 'super_admin' || $role === 'admin') {
        $where = '';
        if ($search) {
            $where = " WHERE full_name LIKE :search OR email LIKE :search OR role LIKE :search ";
            $params['search'] = "%$search%";
        }

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM users $where");
        $stmtTotal->execute($params);
        $total = $stmtTotal->fetchColumn();

        $stmt = $pdo->prepare("SELECT id, full_name, role, mobile, email, is_approved FROM users $where ORDER BY id DESC LIMIT :offset,:perPage");
        foreach ($params as $k=>$v) $stmt->bindValue(":$k", $v);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, role, mobile, email, is_approved FROM users WHERE id=:id");
        $stmt->execute(['id'=>$current['id']]);
        $data = [$stmt->fetch(PDO::FETCH_ASSOC)];
        $total = 1;
    }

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
    $stmt = $pdo->prepare("SELECT id, full_name, role, mobile, email, is_approved FROM users WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$user]);
    exit;
}

if ($action === 'save') {
    if (!in_array($role,['super_admin','admin'])){
        echo json_encode(['success'=>false,'message'=>'Not allowed']);
        exit;
    }

    $id = intval($_POST['id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $user_role = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';

    if ($id) {
        $params = ['id'=>$id,'full_name'=>$full_name,'email'=>$email,'mobile'=>$mobile,'role'=>$user_role];
        if (!empty($password)) {
            $sql = "UPDATE users SET full_name=:full_name, email=:email, mobile=:mobile, role=:role, password=:password WHERE id=:id";
            $params['password'] = password_hash($password, PASSWORD_DEFAULT);
        } else {
            $sql = "UPDATE users SET full_name=:full_name, email=:email, mobile=:mobile, role=:role WHERE id=:id";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success'=>true]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, role, email, mobile, password, is_approved) VALUES (:full_name, :role, :email, :mobile, :password, 1)");
        $stmt->execute([
            'full_name'=>$full_name,
            'role'=>$user_role,
            'email'=>$email,
            'mobile'=>$mobile,
            'password'=>password_hash($password?:'123456', PASSWORD_DEFAULT)
        ]);
        echo json_encode(['success'=>true]);
    }
    exit;
}

if ($action === 'delete') {
    if (!in_array($role,['super_admin','admin'])){
        echo json_encode(['success'=>false,'message'=>'Not allowed']);
        exit;
    }
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    echo json_encode(['success'=>true]);
    exit;
}

if ($action === 'approve') {
    if (!in_array($role,['super_admin','admin'])){
        echo json_encode(['success'=>false,'message'=>'Not allowed']);
        exit;
    }
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare("UPDATE users SET is_approved=1 WHERE id=:id");
    $stmt->execute(['id'=>$id]);
    echo json_encode(['success'=>true]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'May be You performed Unknown action']);
?>
