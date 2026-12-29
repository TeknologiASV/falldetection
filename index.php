<?php
require_once 'php/auth.php';
auth_require_login();
$csrfToken = auth_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Fall Detection | Dashboard</title>

  <link rel="icon" href="images/logo.png" type="image">
  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- IonIcons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <!-- daterange picker -->
  <link rel="stylesheet" href="plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- Toastr -->
  <link rel="stylesheet" href="plugins/toastr/toastr.min.css">
  <link rel="stylesheet" href="plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <script src="https://cdn.plot.ly/plotly-2.18.0.min.js"></script>
</head>
<!--
`body` tag options:

  Apply one or more of the following classes to to the body tag
  to get the desired effect

  * sidebar-collapse
  * sidebar-mini
-->
<body class="hold-transition sidebar-mini">
<div class="loading" id="spinnerLoading">
<div class='uil-ring-css' style='transform:scale(0.79);'>
    <div></div>
</div>
</div>
<div class="wrapper">
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4" style="background-color: white;">
    <!-- Brand Logo -->
    <a href="#" class="brand-link logo-switch" style="line-height: 2.5;">
      <img src="images/logo.png" alt="T-ASV Logo" class="brand-image-xl logo-xs" style="left: 10%;width: 70%;max-height: 100%;">
      <img src="images/logoBig.png" alt="T-ASV Logo" class="brand-image-xl logo-xl" style="left: 15%;width: 50%;top: 0px;max-height: 100%;">
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" id="sideMenu" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
          <li class="nav-item">
            <a href="#dashboard" data-file="php/dashboard.php" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-th-large"></i>
              <p>Dashboard</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="#home" data-file="home.html" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-road"></i>
              <p>Fall Detection</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="#visual" data-file="visual.html" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-shopping-cart"></i>
              <p>Visualisation</p>
            </a>
          </li>
          <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], array('sadmin', 'admin'), true)): ?>
          <li class="nav-item">
            <a href="#users" data-file="user_management.php" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-users"></i>
              <p>User Management</p>
            </a>
          </li>
          <?php endif; ?>
          <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], array('sadmin', 'admin'), true)): ?>
          <li class="nav-item has-treeview">
            <a href="#" class="nav-link" style="color: black;"><i class="nav-icon fas fa-plug"></i><p>API Management<i class="fas fa-angle-left right"></i></p></a>
            <ul class="nav nav-treeview" style="display: none;">
              <li class="nav-item"><a href="#api-clients" data-file="api_clients.php" class="nav-link link" style="color: black;"><i class="nav-icon fas fa-key"></i><p>API Clients</p></a></li>
            </ul>
          </li>
          <?php endif; ?>
          <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], array('sadmin', 'admin'), true)): ?>
          <li class="nav-item">
            <a href="#rooms" data-file="room_management.php" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-door-open"></i>
              <p>Room Management</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="#sensors" data-file="sensor_management.php" class="nav-link link" style="color: black;">
              <i class="nav-icon fas fa-broadcast-tower"></i>
              <p>Sensor Management</p>
            </a>
          </li>
          <?php endif; ?>
          <li class="nav-item has-treeview">
            <a href="#" class="nav-link" style="color: black;">
              <i class="nav-icon fas fa-cogs"></i>
              <p>Settings<i class="fas fa-angle-left right"></i></p>
            </a>
        
            <ul class="nav nav-treeview" style="display: none;">
              <li class="nav-item">
                <a href="#myprofile" data-file="myprofile.php" class="nav-link link" style="color: black;"> 
                  <i class="nav-icon fas fa-id-badge"></i>
                  <p>Profile</p>
                </a>
              </li>
          
              <li class="nav-item">
                <a href="#changepassword" data-file="changePassword.html" class="nav-link link" style="color: black;">
                  <i class="nav-icon fas fa-key"></i>
                  <p>Change Password</p>
                </a>
              </li>
            </ul>
          </li>
          <li class="nav-item">
            <form action="php/logout.php" method="post">
              <input type="hidden" name="csrf_token" value="<?=auth_escape($csrfToken)?>">
              <button type="submit" class="nav-link border-0 bg-transparent w-100 text-left" style="color: black;">
                <i class="nav-icon fas fa-sign-out-alt"></i>
                <span>Logout</span>
              </button>
            </form>
          </li>
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper" id="mainContents"></div>
  <!-- /.content-wrapper -->

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->

  <!-- Main Footer -->
  <footer class="main-footer">
    <strong>Copyright &copy; 2022 <a href="https://www.t-asv.com">TASV</a>.</strong>All rights reserved.
    <div class="float-right d-none d-sm-inline-block"><b>Version</b> 1.0.0</div>
  </footer>
</div>
<!-- ./wrapper -->

<!-- REQUIRED SCRIPTS -->

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/jquery-validation/jquery.validate.min.js"></script>
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<!-- Bootstrap -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE -->
<script src="dist/js/adminlte.js"></script>
<!-- OPTIONAL SCRIPTS -->
<script src="plugins/chart.js/Chart.min.js"></script>
<!-- date-range-picker -->
<script src="plugins/moment/moment.min.js"></script>
<script src="plugins/daterangepicker/daterangepicker.js"></script>
<script src="plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<!-- toastr -->
<script src="plugins/toastr/toastr.min.js"></script>
<!-- AdminLTE dashboard demo (This is only for demo purposes) -->
<!-- jQuery Knob -->
<script src="plugins/jquery-knob/jquery.knob.min.js"></script>
<!-- Sparkline -->
<script src="plugins/sparklines/sparkline.js"></script>
<script src="dist/js/pages/dashboard3.js"></script>
<script>
$(function () {
  $.ajaxSetup({
    headers: { 'X-CSRF-Token': <?=json_encode($csrfToken)?> }
  });

  toastr.options = {
    "closeButton": false,
    "debug": false,
    "newestOnTop": false,
    "progressBar": false,
    "positionClass": "toast-top-right",
    "preventDuplicates": false,
    "onclick": null,
    "showDuration": "300",
    "hideDuration": "1000",
    "timeOut": "5000",
    "extendedTimeOut": "1000",
    "showEasing": "swing",
    "hideEasing": "linear",
    "showMethod": "fadeIn",
    "hideMethod": "fadeOut"
  }

  // Dashboard content is loaded over AJAX, so keep polling from this page shell.
  var knownFallAlarms = {};
  function pollFallAlarms() {
    $.getJSON('php/api_fall_notifications.php').done(function(response) {
      if (!response.success || !response.data) return;
      (response.data.alarms || []).forEach(function(alarm) {
        if (knownFallAlarms[alarm.event_uuid]) return;
        knownFallAlarms[alarm.event_uuid] = true;
        toastr.error('Fall detected by ' + alarm.device_name + ' at ' + alarm.detected_at, 'Pending fall alarm');
      });
    });
  }
  pollFallAlarms();
  window.setInterval(pollFallAlarms, 5000);

  $('#sideMenu').on('click', '.link', function(){
      $('#spinnerLoading').hide();
      var files = $(this).attr('data-file');
      $('#sideMenu').find('.active').removeClass('active');
      $(this).addClass('active');
      
      $.get(files, function(data) {
        $('#mainContents').html(data);
        $('#spinnerLoading').hide();
      });
  });

  $('#mainContents').on('click', '.room-card-link', function(event){
      event.preventDefault();
      $('#spinnerLoading').show();
      $.get($(this).attr('data-file'), function(data){
          $('#mainContents').html(data);
          $('#spinnerLoading').hide();
      }).fail(function(){
          $('#spinnerLoading').hide();
          toastr["error"]("Unable to load room details", "Failed:");
      });
  });

  $('#goToProfile').on('click', function(){
      $('#spinnerLoading').show();
      var files = $(this).attr('data-file');
      $('#sideMenu').find('.active').removeClass('active');
      $(this).addClass('active');
      
      $.get(files, function(data) {
          $('#mainContents').html(data);
          $('#spinnerLoading').hide();
      });
  });
  
  $("a[href='#dashboard']").click();
});

function addData(chart, label, data) {
  chart.data.labels.push(label);
  chart.data.datasets.forEach((dataset) => {
    dataset.data.push(data);
  });
  chart.update();
}

function addStackChartData(chart, label, data, data2, data3, data4, data5, data6) {
  chart.data.labels.push(label);
  chart.data.datasets[0].data.push(data);
  chart.data.datasets[1].data.push(data2);
  chart.data.datasets[2].data.push(data3);
  chart.data.datasets[3].data.push(data4);
  chart.data.datasets[4].data.push(data5);
  chart.data.datasets[5].data.push(data6);
  chart.update();
}

function addBarChartData(chart, label, data) {
  chart.data.labels.push(label);
  chart.data.datasets[0].data.push(data);
  chart.update();
}

function addLineChartData(chart, label, data, data2) {
  chart.data.labels.push(label);
  chart.data.datasets[0].data.push(data);
  chart.data.datasets[1].data.push(data2);
  chart.update();
}

function removeData(chart) {
  while(chart.data.labels.length > 0){
    chart.data.labels.pop();
  }

  chart.data.datasets.forEach((dataset) => {
    dataset.data = [];
  });
  chart.update();
}

function formatDate(date) {
  var d = new Date(date),
  month = '' + (d.getMonth() + 1),
  day = '' + d.getDate(),
  year = d.getFullYear();

  if (month.length < 2) 
    month = '0' + month;

  if (day.length < 2) 
    day = '0' + day;

  return [year, month, day].join('-');
}

function formatExact(date) {
  var d = new Date(date),
  month = '' + (d.getMonth() + 1),
  day = '' + d.getDate(),
  year = d.getFullYear(),
  hour = d.getHours(),
  mins = d.getMinutes(),
  secs = d.getSeconds();

  if (month.length < 2) 
    month = '0' + month;

  if (day.length < 2) 
    day = '0' + day;

  return ([year, month, day].join('-') +" "+ hour+":"+mins+":"+secs);
}
</script>
</body>
</html>
