<?php
require 'config.php';
if (!is_logged_in()) header('Location: login.php');
$user = current_user();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Employees - Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand bg-dark text-white p-2">
  <div class="container">
    <span class="navbar-brand text-white"><?=htmlspecialchars($user['full_name'])?></span>
    <div>
      <a class="btn btn-sm btn-light" href="dashboard.php">Dashboard</a>
      <a class="btn btn-sm btn-danger" href="logout.php">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h4>Employee Management</h4>

  <?php if(in_array($user['role'], ['super_admin','admin'])): ?>
    <button id="addEmpBtn" class="btn btn-primary mb-3">Add Employee</button>
  <?php endif; ?>

  <div id="employeesTable">Loading employees...</div>
  <div id="pagination" class="mt-2"></div>
</div>

<div class="modal" tabindex="-1" id="empModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="empForm">
        <div class="modal-header">
          <h5 class="modal-title">Employee</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="e_id">
          <div class="mb-2"><input class="form-control" name="emp_name" id="e_name" placeholder="Employee Name" required></div>
          <div class="mb-2"><input class="form-control" name="designation" id="e_designation" placeholder="Designation"></div>
          <div class="mb-2"><input class="form-control" type="date" name="dob" id="e_dob" placeholder="Date of Birth"></div>
          <div class="mb-2"><input class="form-control" type="date" name="doj" id="e_doj" placeholder="Date of Joining"></div>
          <div class="mb-2"><input class="form-control" name="blood_group" id="e_blood" placeholder="Blood Group"></div>
          <div class="mb-2"><input class="form-control" name="mobile" id="e_mobile" placeholder="Mobile"></div>
          <div class="mb-2"><input class="form-control" name="email" id="e_email" placeholder="Email"></div>
          <div class="mb-2"><textarea class="form-control" name="address" id="e_address" placeholder="Address"></textarea></div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const currentRole = '<?= $user['role'] ?>';

$(function(){
  loadEmployees(1);

  $('#addEmpBtn').on('click', function(){
    $('#empForm')[0].reset();
    $('#e_id').val('');
    const modal = new bootstrap.Modal(document.getElementById('empModal'));
    modal.show();
  });

  $('#empForm').on('submit', function(e){
    e.preventDefault();
    $.post('employee_api.php', $(this).serialize() + '&action=save', function(res){
      if(res.success){
        loadEmployees(1);
        $('.modal').modal('hide');
      } else alert(res.message || 'Error');
    }, 'json');
  });
});

function loadEmployees(page=1){
  $.getJSON('employee_api.php?action=list&page=' + page, function(res){
    if(!res.success){ $('#employeesTable').html('<div class="alert alert-danger">Error loading employees</div>'); return; }

    let rows = `<table class="table table-striped"><thead><tr>
      <th>SNo</th><th>Name</th><th>Designation</th><th>DOB</th><th>DOJ</th><th>Blood</th><th>Mobile</th><th>Email</th><th>Address</th><th>Actions</th>
    </tr></thead><tbody>`;

    res.data.forEach((e,i)=>{
      rows += `<tr>
        <td>${(page-1)*res.perPage + i + 1}</td>
        <td>${e.emp_name}</td>
        <td>${e.designation||''}</td>
        <td>${e.dob||''}</td>
        <td>${e.doj||''}</td>
        <td>${e.blood_group||''}</td>
        <td>${e.mobile||''}</td>
        <td>${e.email||''}</td>
        <td>${e.address||''}</td>
        <td>`;
      if(currentRole==='super_admin'||currentRole==='admin'){
        rows += `<button class="btn btn-sm btn-info me-1" onclick="editEmployee(${e.id})">Edit</button>`;
        rows += `<button class="btn btn-sm btn-danger me-1" onclick="deleteEmployee(${e.id})">Delete</button>`;
      }
      rows += `</td></tr>`;
    });

    rows += `</tbody></table>`;
    $('#employeesTable').html(rows);

    let totalPages = Math.ceil(res.total / res.perPage);
    let pagHtml = '';
    for(let p=1;p<=totalPages;p++){
      pagHtml += `<button class="btn btn-sm ${p===page?'btn-primary':'btn-light'} me-1" onclick="loadEmployees(${p})">${p}</button>`;
    }
    $('#pagination').html(pagHtml);
  });
}

function editEmployee(id){
  $.getJSON('employee_api.php?action=get&id=' + id, function(res){
    if(!res.success){ alert('Could not load employee'); return; }
    const e = res.data;
    $('#e_id').val(e.id);
    $('#e_name').val(e.emp_name);
    $('#e_designation').val(e.designation);
    $('#e_dob').val(e.dob);
    $('#e_doj').val(e.doj);
    $('#e_blood').val(e.blood_group);
    $('#e_mobile').val(e.mobile);
    $('#e_email').val(e.email);
    $('#e_address').val(e.address);
    const modal = new bootstrap.Modal(document.getElementById('empModal'));
    modal.show();
  });
}

function deleteEmployee(id){
  if(!confirm('Delete employee?')) return;
  $.post('employee_api.php', {action:'delete', id:id}, function(res){
    if(res.success) loadEmployees(1);
    else alert(res.message || 'Error');
  }, 'json');
}
</script>
</body>
</html>
