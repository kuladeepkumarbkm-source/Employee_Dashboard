<?php
session_start();
require 'config.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'list') {
    header('Content-Type: application/json');
    $stmt = $pdo->prepare("SELECT id, file_name, original_name, file_type FROM user_files WHERE user_id=:uid ORDER BY uploaded_at DESC");
    $stmt->execute(['uid'=>$user['id']]);
    echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    header('Content-Type: application/json');

    if (!isset($_FILES['file'])) {
        echo json_encode(['success'=>false,'message'=>'No file uploaded']); exit;
    }

    $f = $_FILES['file'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success'=>false,'message'=>'Upload error']); exit;
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $safe = bin2hex(random_bytes(8)) . '.' . $ext;
    $target = $uploadDir . $safe;

    if (!move_uploaded_file($f['tmp_name'], $target)) {
        echo json_encode(['success'=>false,'message'=>'Could not save file']); exit;
    }

    $stmt = $pdo->prepare("INSERT INTO user_files (user_id, file_name, original_name, file_type, uploaded_at) VALUES (:uid,:fn,:on,:ft,NOW())");
    $stmt->execute([
        'uid'=>$user['id'],
        'fn'=>$safe,
        'on'=>$f['name'],
        'ft'=>$f['type']
    ]);

    echo json_encode(['success'=>true,'message'=>'File uploaded successfully']);
    exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>File Manager</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<style>
.thumb { max-width:160px; max-height:120px; margin:6px; border:1px solid #ddd; padding:4px; }
</style>
</head>
<body>
<div class="container py-4">
  <h4>File Manager</h4>
  <a class="btn btn-sm btn-secondary mb-3" href="dashboard.php">Back</a>

  <div class="card p-3 mb-4">
    <h5>Upload Identity Document</h5>
    <form id="uploadForm" enctype="multipart/form-data">
      <div class="mb-2">
        <input type="file" name="file" id="fileInput" accept="image/*,application/pdf" required>
      </div>
      <div id="preview"></div>
      <input type="hidden" name="action" value="upload">
      <button class="btn btn-success">Upload</button>
    </form>
    <div id="uploadMsg" class="mt-2"></div>
  </div>

  <h5>Your Uploaded Files</h5>
  <div id="fileList">Loading...</div>
</div>

<script>

function loadFiles(){
  $.getJSON('upload_files.php?action=list', function(res){
    if(!res.success){ $('#fileList').html('Error loading files'); return; }
    let html = '<div class="d-flex flex-wrap">';
    res.data.forEach(f=>{
      if(f.file_type && f.file_type.startsWith('image')) {
        html += `<div style="margin:8px;text-align:center;">
                  <img src="uploads/${f.file_name}" class="thumb">
                  <div style="max-width:160px;overflow:hidden;text-overflow:ellipsis">${f.original_name}</div>
                 </div>`;
      } else {
        html += `<div style="margin:8px;"><a target="_blank" href="uploads/${f.file_name}">${f.original_name}</a></div>`;
      }
    });
    html += '</div>';
    $('#fileList').html(html);
  });
}

$(function(){
  loadFiles();


  $('#fileInput').on('change', function(){
    const file = this.files[0];
    $('#preview').empty();
    if (!file) return;

    const ext = file.name.split('.').pop().toLowerCase();

    if (file.type.startsWith('image/') || ['jpg','jpeg','png','gif','bmp','webp'].includes(ext)) {
      const reader = new FileReader();
      reader.onload = function(e){
        $('#preview').html('<img src="'+e.target.result+'" class="thumb">');
      };
      reader.readAsDataURL(file);
    } else if (ext === 'pdf') {
      $('#preview').html('<div class="border p-2 text-danger">PDF Selected: '+file.name+'</div>');
    } else {
      $('#preview').html('<div class="border p-2">Selected file: '+file.name+'</div>');
    }
  });

  $('#uploadForm').on('submit', function(e){
    e.preventDefault();
    var fd = new FormData(this);
    $.ajax({
      url: 'upload_files.php',
      data: fd,
      method: 'POST',
      contentType: false,
      processData: false,
      dataType: 'json',
      success: function(res){
        if(res.success){
          $('#uploadMsg').html('<div class="alert alert-success">'+res.message+'</div>');
          loadFiles();
          $('#fileInput').val('');
          $('#preview').empty();
        } else {
          $('#uploadMsg').html('<div class="alert alert-danger">'+res.message+'</div>');
        }
      }
    });
  });
});
</script>
</body>
</html>
