<?php require_once 'php/auth.php'; auth_require_role('sadmin'); $csrfToken = auth_csrf_token(); ?>
<section class="content-header"><div class="container-fluid"><h1>API Client Management</h1><p class="text-muted">Provision credentials for external integrations. Each client can access one mapped device.</p></div></section>
<section class="content">
  <div class="card"><div class="card-header"><h3 class="card-title">API Clients</h3><button id="apiClientAdd" class="btn btn-warning btn-sm float-right"><i class="fas fa-plus"></i> Add API Client</button></div>
    <div class="card-body">
      <div class="form-row mb-3"><div class="col-md-5"><input id="apiClientSearch" class="form-control" placeholder="Search client ID or name"></div><div class="col-md-3"><select id="apiClientStatus" class="form-control"><option value="">All statuses</option><option value="active">Active</option><option value="disabled">Disabled</option></select></div><div class="col-md-2"><button id="apiClientFilter" class="btn btn-outline-secondary">Search</button></div></div>
      <div class="table-responsive"><table id="apiClientTable" class="table table-striped table-bordered"><thead><tr><th>Client ID</th><th>Client Name</th><th>Organisation</th><th>Status</th><th>Created At</th><th>Last Used</th><th>Actions</th></tr></thead></table></div>
    </div>
  </div>
  <div class="card card-outline card-info"><div class="card-header"><h3 class="card-title">Integration information</h3></div><div class="card-body">
    <p><strong>API Base URL</strong><br><code id="apiBaseUrl"></code></p><p><strong>Authentication endpoint:</strong> <code>POST /auth/token</code></p>
    <pre class="mb-2">{"client_id":"YOUR_CLIENT_ID","client_secret":"YOUR_CLIENT_SECRET"}</pre><p>Send the returned token as <code>Authorization: Bearer ACCESS_TOKEN</code>. See the <a href="api/README.md" target="_blank" rel="noopener">API documentation</a>.</p>
    <p class="mb-0 text-muted">A client is limited to its single associated device. Multi-device access would require a separate client-to-device permission mapping.</p>
  </div></div>
</section>

<div class="modal fade" id="apiClientModal"><div class="modal-dialog"><form id="apiClientForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Add API Client</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div><div class="modal-body">
  <div class="form-group"><label>Client Name</label><input class="form-control" name="client_name" maxlength="100" required></div>
  <div class="form-group"><label>External Company / Organisation</label><input class="form-control" name="organization_name" maxlength="150" required></div>
  <div class="form-group"><label>Permitted buildings</label><select class="form-control" name="building_ids[]" id="apiClientCreateBuildings" multiple required size="5"></select><small class="form-text text-muted">Hold Ctrl or Command to select multiple buildings. No buildings are granted by default.</small></div>
  </div><div class="modal-footer"><button class="btn btn-warning" type="submit">Create Client</button></div></form></div></div>

<div class="modal fade" id="apiClientDetailModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">API Client Details</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div><div class="modal-body"><div id="apiClientDetails"></div><hr><label for="apiClientAccess">Permitted buildings</label><select class="form-control" id="apiClientAccess" multiple size="6"></select><button id="apiClientSaveAccess" class="btn btn-warning btn-sm mt-2" type="button">Save Building Access</button><input id="apiClientDetailId" type="hidden"></div></div></div></div>

<div class="modal fade" id="apiCredentialsModal" data-backdrop="static" data-keyboard="false"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">API Client Created Successfully</h5><button type="button" class="close credentials-close" data-dismiss="modal">&times;</button></div><div class="modal-body">
  <div class="form-group"><label>Client ID</label><div class="input-group"><input id="newApiClientId" class="form-control" readonly><div class="input-group-append"><button class="btn btn-outline-secondary copy-api-credential" data-target="newApiClientId" type="button">Copy</button></div></div></div>
  <div class="form-group"><label>Client Secret</label><div class="input-group"><input id="newApiClientSecret" class="form-control" readonly><div class="input-group-append"><button class="btn btn-outline-secondary copy-api-credential" data-target="newApiClientSecret" type="button">Copy</button></div></div></div>
  <div class="alert alert-warning mb-0">The Client Secret is shown only once. Copy and store it securely. It cannot be retrieved after closing this screen.</div>
  </div><div class="modal-footer"><button class="btn btn-secondary credentials-close" data-dismiss="modal">Done</button></div></div></div></div>

<script>
(function(){
  var table = null;
  var endpoint = 'php/api_clients.php';
  function esc(v){return $('<div>').text(v == null ? '' : String(v)).html();}
  function apiError(xhr, fallback){return (xhr.responseJSON || {}).message || fallback;}
  var buildingOptions=[];
  function refresh(){
    $.getJSON(endpoint, {q:$('#apiClientSearch').val(),status:$('#apiClientStatus').val()}).done(function(r){
      if(!r.success){toastr.error(r.message || 'Could not load API clients.');return;}
      var rows=r.data.clients||[];
      if(table){table.clear().rows.add(rows).draw();return;}
      table=$('#apiClientTable').DataTable({data:rows,pageLength:10,columns:[
        {data:'client_id',render:esc},{data:'client_name',render:esc},{data:'organization_name',render:esc},
        {data:'status',render:function(v){return v==='active'?'<span class="badge badge-success">Active</span>':'<span class="badge badge-secondary">Disabled</span>'; }},
        {data:'created_at',render:function(v){return esc(v||'—');}},{data:'last_used_at',render:function(v){return esc(v||'Never');}},
        {data:null,orderable:false,searchable:false,render:function(row){var buttons='<button class="btn btn-xs btn-outline-info api-client-detail" title="View details"><i class="fas fa-eye"></i></button> <button class="btn btn-xs btn-outline-warning api-client-regenerate" title="Regenerate credentials"><i class="fas fa-sync"></i></button> <button class="btn btn-xs btn-outline-secondary api-client-revoke" title="Revoke all tokens"><i class="fas fa-ban"></i></button> ';buttons+=row.status==='active'?'<button class="btn btn-xs btn-outline-danger api-client-status" data-status="disabled" title="Disable"><i class="fas fa-pause"></i></button>':'<button class="btn btn-xs btn-outline-success api-client-status" data-status="active" title="Enable"><i class="fas fa-play"></i></button>';return buttons;}}
      ]});
    }).fail(function(x){toastr.error(apiError(x,'Could not load API clients.'));});
  }
  $('#apiBaseUrl').text(window.location.origin + window.location.pathname.replace(/\/[^/]*$/, '') + '/api/v1');
  $.getJSON(endpoint,{action:'buildings'}).done(function(r){buildingOptions=(r.data||{}).buildings||[];$.each(buildingOptions,function(_,b){$('#apiClientCreateBuildings,#apiClientAccess').append($('<option>').val(b.id).text(b.building_name));});});
  refresh();
  $('#apiClientFilter').on('click',refresh);$('#apiClientSearch').on('keydown',function(e){if(e.key==='Enter'){e.preventDefault();refresh();}});$('#apiClientStatus').on('change',refresh);
  $('#apiClientAdd').on('click',function(){$('#apiClientForm')[0].reset();$('#apiClientModal').modal('show');});
  $('#apiClientForm').on('submit',function(e){e.preventDefault();var payload=$(this).serialize()+'&action=create';$.post(endpoint,payload).done(function(r){$('#apiClientModal').modal('hide');$('#newApiClientId').val(r.data.client_id);$('#newApiClientSecret').val(r.data.client_secret);$('#apiCredentialsModal').modal('show');refresh();}).fail(function(x){toastr.error(apiError(x,'Could not create API client.'));});});
  $('#apiClientTable').on('click','.api-client-detail',function(){var row=table.row($(this).closest('tr')).data();$.getJSON(endpoint,{action:'detail',id:row.id}).done(function(r){var d=r.data,html='<dl class="row mb-0">';[['Client ID',d.client_id],['Client Name',d.client_name],['Organisation',d.organization_name],['Legacy device scope',d.device_name||'External building scope'],['Status',d.status],['Created',d.created_at],['Updated',d.updated_at],['Last used',d.last_used_at||'Never'],['Valid tokens',d.active_tokens],['Revoked tokens',d.revoked_tokens]].forEach(function(x){html+='<dt class="col-sm-4">'+esc(x[0])+'</dt><dd class="col-sm-8">'+esc(x[1])+'</dd>';});html+='</dl><p class="text-muted small mt-3 mb-0">Secret and token hashes are never available for display.</p>';$('#apiClientDetails').html(html);$('#apiClientDetailId').val(d.id);$('#apiClientAccess option').prop('selected',false);$.each(d.buildings||[],function(_,b){$('#apiClientAccess option[value="'+b.id+'"]').prop('selected',true);});$('#apiClientDetailModal').modal('show');}).fail(function(x){toastr.error(apiError(x,'Could not load client details.'));});});
  $('#apiClientSaveAccess').on('click',function(){var id=$('#apiClientDetailId').val(),buildingIds=$('#apiClientAccess').val()||[];$.post(endpoint,{action:'set_buildings',id:id,'building_ids[]':buildingIds}).done(function(r){toastr.success(r.message);}).fail(function(x){toastr.error(apiError(x,'Could not update building access.'));});});
  $('#apiClientTable').on('click','.api-client-status,.api-client-revoke,.api-client-regenerate',function(){var row=table.row($(this).closest('tr')).data(),button=$(this),action,status,prompt;
    if(button.hasClass('api-client-status')){action='set_status';status=button.data('status');prompt=status==='disabled'?'Disable this client and revoke its active tokens?':'Enable this client?';}
    else if(button.hasClass('api-client-revoke')){action='revoke_tokens';prompt='Revoke all access tokens for this client?';}
    else{action='regenerate';prompt='Regenerate this client’s credentials? The client ID and secret will change, and all current tokens will be revoked.';}
    if(!window.confirm(prompt))return;
    $.post(endpoint,{action:action,id:row.id,status:status}).done(function(r){toastr.success(r.message||'Client updated.');if(action==='regenerate'){$('#newApiClientId').val(r.data.client_id);$('#newApiClientSecret').val(r.data.client_secret);$('#apiCredentialsModal .modal-title').text('Credentials Regenerated');$('#apiCredentialsModal').modal('show');}refresh();}).fail(function(x){toastr.error(apiError(x,'Could not update API client.'));});
  });
  $('#apiCredentialsModal').on('click','.copy-api-credential',function(){var input=document.getElementById($(this).data('target'));input.select();input.setSelectionRange(0,99999);if(navigator.clipboard&&window.isSecureContext)navigator.clipboard.writeText(input.value).then(function(){toastr.success('Copied to clipboard.');});else{document.execCommand('copy');toastr.success('Copied to clipboard.');}});
  $('#apiCredentialsModal').on('click','.credentials-close',function(){$('#newApiClientId,#newApiClientSecret').val('');});
  $('#apiCredentialsModal').on('hidden.bs.modal',function(){$('#newApiClientId,#newApiClientSecret').val('');$('#apiCredentialsModal .modal-title').text('API Client Created Successfully');});
})();
</script>
