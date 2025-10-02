<?php
require 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_GET['action'] === 'list') {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$users]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_GET['action'] === 'get') {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$id]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$u]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'save') {
        $id = $_POST['id'] ?? null;
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $mobile = $_POST['mobile'] ?? '';
        $role = $_POST['role'];
        $password = $_POST['password'] ?? '';

        
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $uploadDir = __DIR__ . '/uploads/';
            if(!is_dir($uploadDir)) mkdir($uploadDir,0777,true);
            $filename = uniqid() . '_' . basename($_FILES['image']['name']);
            $targetFile = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                $imagePath = 'uploads/' . $filename;
            }
        }

        if ($id) {
            // for update the record in DB
            $sql = "UPDATE users SET full_name=?, email=?, mobile=?, role=?";
            $params = [$full_name,$email,$mobile,$role];
            if($imagePath){
                $sql .= ", image=?";
                $params[]=$imagePath;
            }
            if(!empty($password)){
                $sql .= ", password=?";
                $params[] = password_hash($password,PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id=?";
            $params[]=$id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        } else {
            // To insert the record in DB
            $sql = "INSERT INTO users (full_name,email,mobile,role,password,image) VALUES (?,?,?,?,?,?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $full_name,
                $email,
                $mobile,
                $role,
                !empty($password)? password_hash($password,PASSWORD_DEFAULT):null,
                $imagePath
            ]);
        }
        echo json_encode(['success'=>true]); exit;
    }

    if ($action == 'delete') {
        $id = intval($_POST['id']);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]); exit;
    }

    if ($action == 'approve') {
        $id = intval($_POST['id']);
        $pdo->prepare("UPDATE users SET is_approved=1 WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]); exit;
    }
}

echo json_encode(['success'=>false,'message'=>'Invalid request']);
