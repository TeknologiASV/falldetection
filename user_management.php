<?php
require_once 'php/auth.php';
auth_require_roles(array('sadmin','admin'));
$isSadmin = $_SESSION['role'] === 'sadmin';
?>
<section class="content-header"><div class="container-fluid"><h1>User Management</h1></div></section>
<section class="content"><div class="card"><div class="card-header"><h3 class="card-title">Users</h3><button class="btn btn-warning btn-sm float-right" id="userAdd"><i class="fas fa-plus"></i> Add User</button></div><div class="card-body table-responsive"><table id="userTable" class="table table-striped table-bordered"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead></table></div></div></section>
<div class="modal fade" id="userModal"><div class="modal-dialog"><form id="userForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">User</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div><div class="modal-body"><input type="hidden" name="id"><input type="hidden" name="action" value="create"><div class="form-group"><label>Name</label><input class="form-control" name="name" required maxlength="255"></div><div class="form-group"><label>Username</label><input class="form-control" name="username" required maxlength="255"></div><div class="form-group"><label>Password <small class="text-muted">(minimum 12 characters; leave blank when editing)</small></label><input class="form-control" type="password" name="password" minlength="12"></div><?php if ($isSadmin): ?><div class="form-group"><label>Role</label><select class="form-control" name="role"><option value="user">User</option><option value="admin">Admin</option><option value="sadmin">SAdmin</option></select></div><?php else: ?><input type="hidden" name="role" value="user"><?php endif; ?></div><div class="modal-footer"><button class="btn btn-warning" type="submit">Save</button></div></form></div></div>
<script>
(function(){
  var table;
  function loadTable(){ table.ajax.reload(null,false); }
  function showError(xhr){ toastr.error((xhr.responseJSON||{}).message||'Request failed.','Failed:'); }
  table=$('#userTable').DataTable({ajax:{url:'php/user_management.php',dataSrc:function(r){return r.data||[];}},columns:[
    {data:'name'},{data:'username'},{data:'role',render:function(v){return $('<div>').text(v).html();}},
    {data:'is_active',render:function(v){return Number(v)?'<span class="badge badge-success">Active</span>':'<span class="badge badge-secondary">Inactive</span>'; }},
    {data:null,orderable:false,searchable:false,render:function(row){var edit='<button class="btn btn-sm btn-outline-primary user-edit" title="Edit"><i class="fas fa-edit"></i></button> '; var del=Number(row.is_active)?'<button class="btn btn-sm btn-outline-danger user-delete" title="Deactivate"><i class="fas fa-trash"></i></button>':'<button class="btn btn-sm btn-outline-success user-restore" title="Restore"><i class="fas fa-undo"></i></button>';return edit+del;}}
  ]});
  $('#userAdd').on('click',function(){$('#userForm')[0].reset();$('#userForm [name=id]').val('');$('#userForm [name=action]').val('create');$('#userForm [name=password]').prop('required',true);$('#userModal .modal-title').text('Add User');$('#userModal').modal('show');});
  $('#userTable').on('click','.user-edit',function(){var row=table.row($(this).closest('tr')).data();var f=$('#userForm');f[0].reset();f.find('[name=action]').val('save');f.find('[name=id]').val(row.id);f.find('[name=name]').val(row.name);f.find('[name=username]').val(row.username);f.find('[name=role]').val(row.role);f.find('[name=password]').prop('required',false);$('#userModal .modal-title').text('Edit User');$('#userModal').modal('show');});
  $('#userTable').on('click','.user-delete,.user-restore',function(){var row=table.row($(this).closest('tr')).data(), action=$(this).hasClass('user-delete')?'delete':'restore';$.post('php/user_management.php',{id:row.id,action:action}).done(function(r){toastr.success(r.message,'Success:');loadTable();}).fail(showError);});
  $.validator.setDefaults({submitHandler:function(){var form=$('#userForm');$('#spinnerLoading').show();$.post('php/user_management.php',form.serialize()).done(function(obj){if(obj.status==='success'){toastr.success(obj.message,'Success:');$('#userModal').modal('hide');loadTable();}else{toastr.error(obj.message||'Could not save user.','Failed:');}}).fail(showError).always(function(){$('#spinnerLoading').hide();});}});
  $('#userForm').validate({errorElement:'span',errorPlacement:function(e,x){e.addClass('invalid-feedback');x.closest('.form-group').append(e);},highlight:function(x){$(x).addClass('is-invalid');},unhighlight:function(x){$(x).removeClass('is-invalid');}});
})();
</script>
