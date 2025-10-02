<?php
require 'config.php';
if (!is_logged_in()) header('Location: login.php');
$user = current_user();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand bg-dark text-white p-2">
  <div class="container">
    <span class="navbar-brand text-white"><?=htmlspecialchars($user['full_name'])?></span>
    <div>
      <a class="btn btn-sm btn-light" href="employee_list.php">Employees</a>
      <a class="btn btn-sm btn-light" href="upload_files.php">File Manager</a>
      <a class="btn btn-sm btn-danger" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h4>User Management</h4>

  <?php if(in_array($user['role'], ['super_admin','admin'])): ?>
    <button id="addUserBtn" class="btn btn-primary mb-3">Add User</button>
  <?php endif; ?>

  <div id="usersTable">Loading users......</div>
</div>

<!-- User Modal -->
<div class="modal" tabindex="-1" id="userModal"><div class="modal-dialog">
  <div class="modal-content">
    <form id="userForm" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="u_id">
        <input class="form-control mb-2" name="full_name" id="u_name" placeholder="Full name" required>
        <input class="form-control mb-2" name="email" id="u_email" placeholder="Email" required>
        <input class="form-control mb-2" name="mobile" id="u_mobile" placeholder="Mobile">
        <input class="form-control mb-2" type="file" name="image" id="u_image" accept="image/*">   
        <select class="form-control mb-2" name="role" id="u_role">
          <option value="user">User</option>
          <option value="admin">Admin</option>
          <option value="super_admin">Super Admin</option>
        </select>
        <input class="form-control mb-2" name="password" id="u_pass" placeholder="Password (leave blank to keep)">
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const currentRole = '<?= $user['role'] ?>';
let currentPage = 1;
const perPage = 5;

$(function(){
  loadUsers(currentPage);

  $('#addUserBtn').on('click', function(){
    $('#userForm')[0].reset(); $('#u_id').val('');
    new bootstrap.Modal(document.getElementById('userModal')).show();
  });

  $('#userForm').on('submit', function(e){
    e.preventDefault();
    let formData = new FormData(this);
    formData.append('action','save');

    $.ajax({
      url: 'users_api.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(res){
        if(res.success){
          loadUsers(currentPage);
          $('#userModal').modal('hide');
        } else alert(res.message || 'Error');
      }
    });
  });
});

function loadUsers(page){
  currentPage = page || 1;
  $.getJSON('users_api.php?action=list&page='+currentPage+'&per_page='+perPage, function(res){
    if(!res.success){
      $('#usersTable').html('<div class="alert alert-danger">Error loading users</div>');
      return;
    }
    let rows = `<table class="table table-striped">
      <thead><tr>
        <th>ID</th><th>Image</th><th>Name</th><th>Email</th><th>Role</th><th>Mobile</th><th>Approved</th><th>Actions</th>
      </tr></thead><tbody>`;
    res.data.forEach(function(u,i){
      let rowNumber = (res.page-1)*res.per_page + (i+1);
      rows += `<tr>
        <td>${rowNumber}</td>
        <td><img src="${u.image||'default.jpg'}" width="40" height="40" style="object-fit:cover;border-radius:50%"></td>
        <td>${u.full_name}</td>
        <td>${u.email}</td>
        <td>${u.role}</td>
        <td>${u.mobile||''}</td>
        <td>${u.is_approved==1? 'Yes':'No'}</td>
        <td>`;
      if(currentRole === 'super_admin'){
        rows += `<button class="btn btn-sm btn-info me-1" onclick="editUser(${u.id})">Edit</button>`;
        rows += `<button class="btn btn-sm btn-danger me-1" onclick="deleteUser(${u.id})">Delete</button>`;
        if(u.role === 'user' && u.is_approved==0) 
          rows += `<button class="btn btn-sm btn-success" onclick="approveUser(${u.id})">Approve</button>`;
      } else if(currentRole === 'admin'){
        rows += `<button class="btn btn-sm btn-danger me-1" onclick="deleteUser(${u.id})">Delete</button>`;
        if(u.role === 'user' && u.is_approved==0) 
          rows += `<button class="btn btn-sm btn-success" onclick="approveUser(${u.id})">Approve</button>`;
      }
      rows += `</td></tr>`;
    });
    rows += `</tbody></table>`;
    rows += buildPagination(res.page,res.total_pages);
    $('#usersTable').html(rows);
  });
}

function buildPagination(page,totalPages){
  if(totalPages<=1) return '';
  let html = '<nav><ul class="pagination">';
  html += `<li class="page-item ${page==1?'disabled':''}"><a class="page-link" href="#" onclick="loadUsers(${page-1});return false;">Prev</a></li>`;
  for(let p=1;p<=totalPages;p++){
    html += `<li class="page-item ${p==page?'active':''}"><a class="page-link" href="#" onclick="loadUsers(${p});return false;">${p}</a></li>`;
  }
  html += `<li class="page-item ${page==totalPages?'disabled':''}"><a class="page-link" href="#" onclick="loadUsers(${page+1});return false;">Next</a></li>`;
  html += '</ul></nav>';
  return html;
}

function editUser(id){
  $.getJSON('users_api.php?action=get&id='+id, function(res){
    if(!res.success){ alert('Could not load user'); return; }
    const u = res.data;
    $('#u_id').val(u.id); $('#u_name').val(u.full_name); $('#u_email').val(u.email);
    $('#u_mobile').val(u.mobile); $('#u_role').val(u.role);
    new bootstrap.Modal(document.getElementById('userModal')).show();
  });
}

function deleteUser(id){
  if(!confirm('Delete user?')) return;
  $.post('users_api.php', {action:'delete', id:id}, function(res){
    if(res.success) loadUsers(currentPage); else alert(res.message||'Error');
  }, 'json');
}

function approveUser(id){
  $.post('users_api.php', {action:'approve', id:id}, function(res){
    if(res.success) loadUsers(currentPage); else alert(res.message||'Error');
  }, 'json');
}
</script>
</body>
</html>
