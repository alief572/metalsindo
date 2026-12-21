<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?= isset($idt->nm_perusahaan) ? $idt->nm_perusahaan : 'not-set'; ?><?= isset($template['title']) ? ' | ' . $template['title'] : ''; ?></title>
  <link rel="shortcut icon" href="<?php echo base_url('assets/'); ?>images/importa.png" />
  <style>
    thead {
      background-color: #175477;
      color: white;
    }
  </style>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!-- Sweet Alert -->
  <link rel="stylesheet" href="<?= base_url('assets/dist/sweetalert.css'); ?>">
  <!-- Bootstrap 3.3.6 -->
  <link rel="stylesheet" href="<?= base_url('assets/adminlte/bootstrap/css/bootstrap.min.css'); ?>">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/font-awesome/css/font-awesome.min.css'); ?>">
  <!-- Ionicons -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/ionicons/css/ionicons.min.css'); ?>">
  <!-- Select2 -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/select2/select2.min.css'); ?>">
  <!-- Theme style -->
  <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/AdminLTE.min.css'); ?>">
  <!-- iCheck for checkboxes and radio inputs -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/iCheck/all.css'); ?>">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css" integrity="sha512-yVvxUQV0QESBt1SyZbNJMAwyKvFTLMyXSyBHDO4BG5t7k/Lw34tyqlSDlKIrIENIzCl+RVUNjmCPG+V/GMesRw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <!-- AdminLTE Skins. We have chosen the skin-blue for this starter
        page. However, you can choose any other skin. Make sure you
        apply the skin class to the body tag so the changes take effect.
  -->
  <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/skins/_all-skins.min.css'); ?>">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css'); ?>">
  <!-- bootstrap datepicker -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/datepicker/datepicker3.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.css'); ?>">
  <!-- Bootstrap time Picker -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/timepicker/bootstrap-timepicker.min.css'); ?>">
  <!-- bootstrap datetimepicker -->
  <link rel="stylesheet" href="<?= base_url('assets/plugins/datetimepicker/bootstrap-datetimepicker.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/custom_ddr.css'); ?>">

  <!-- jQuery 2.2.3 -->
  <script src="<?= base_url('assets/plugins/jQuery/jquery-2.2.3.min.js'); ?>"></script>
  <!-- bootstrap datepicker -->
  <script src="<?= base_url('assets/plugins/daterangepicker/moment.min.js'); ?>"></script>
  <script src="<?= base_url('assets/plugins/datepicker/bootstrap-datepicker.js'); ?>"></script>

  <script src="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.js'); ?>"></script>

  <!-- bootstrap time picker -->
  <script src="<?= base_url('assets/plugins/timepicker/bootstrap-timepicker.min.js'); ?>"></script>
  <!-- bootstrap datetimepicker -->
  <script src="<?= base_url('assets/plugins/datetimepicker/bootstrap-datetimepicker.js'); ?>"></script>
  <script src="<?= base_url('assets/plugins/datetimepicker/moment-with-locales.js'); ?>"></script>

  <!-- Sweet Alert -->
  <script src="<?= base_url('assets/dist/sweetalert.min.js'); ?>"></script>
  <!-- Form Jquery -->
  <script src="<?= base_url('assets/plugins/jqueryform/jquery.form.js'); ?>"></script>
  <script src="<?= base_url('assets/plugins/slimScroll/jquery.slimscroll.min.js'); ?>"></script>
  <script src="<?= base_url('assets/js/scripts.js'); ?>" type="text/javascript"></script>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js" integrity="sha512-rMGGF4wg1R73ehtnxXBt5mbUfN9JUJwbk21KMlnLZDJh7BkPmeovBuddZCENJddHYYMkCh9hPFnPmS9sspki8g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
  <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->
  <script type="text/javascript">
    var baseurl = "<?= base_url(); ?>";
    var siteurl = "<?php echo site_url(); ?>";
    var base_url = siteurl;
  </script>
  <script>
    window.loadBell = function () {
      $.getJSON(siteurl + 'notifikasi_costing/bell', function (r) {
        var n = $('#bellN'); if (r.n > 0) { n.text(r.n).show(); } else { n.hide(); }
        var h = ''; $.each(r.rows, function (i, x) {
          h += '<li' + (x.dibaca == 0 ? ' style="background:#fff8e1"' : '') + '><a href="' + siteurl + (x.link || 'notifikasi_costing') + '" style="white-space:normal">' + $('<div>').text(x.pesan).html() + '</a></li>';
        });
        $('#bellList').html(h || '<li><a href="#">Tidak ada notifikasi</a></li>');
      });
    };
    $(function () { window.loadBell(); setInterval(window.loadBell, 120000); });
    var active_controller = '<?php echo $this->uri->segment(1); ?>' + '/';
    var active_function = '<?php echo $this->uri->segment(2); ?>' + '/';
  </script>
</head>

<body class="hold-transition skin-blue sidebar-mini fixed ">
  <div class="ajax_loader">
    <img src="<?php echo base_url('assets/images/ajax_loader.gif'); ?>">
  </div>
  <div class="wrapper">

    <!-- Main Header -->
    <header class="main-header">

      <!-- Logo -->
      <a href="<?= site_url(); ?>" class="logo">
        <!-- mini logo for sidebar mini 50x50 pixels -->
        <span class="logo-mini"><b>M</b></span>
        <!-- logo for regular state and mobile devices -->
        <span class="logo-lg"><b><?= isset($idt->nm_perusahaan) ? $idt->nm_perusahaan : 'not-set'; ?></b></span>
      </a>

      <!-- Header Navbar -->
      <nav class="navbar navbar-static-top" role="navigation">
        <!-- Sidebar toggle button-->
        <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
          <span class="sr-only">Toggle navigation</span>
        </a>
        <!-- Navbar Right Menu -->
        <div class="navbar-custom-menu">
          <ul class="nav navbar-nav">
            <!-- Lonceng notifikasi costing -->
            <li class="dropdown notifications-menu" id="bellMenu">
              <a href="#" class="dropdown-toggle" data-toggle="dropdown"><i class="fa fa-bell-o"></i><span class="label label-danger" id="bellN" style="display:none">0</span></a>
              <ul class="dropdown-menu">
                <li class="header">Notifikasi</li>
                <li><ul class="menu" id="bellList" style="max-height:300px;overflow:auto"></ul></li>
                <li class="footer"><a href="<?php echo site_url('notifikasi_costing'); ?>">Lihat semua notifikasi</a></li>
              </ul>
            </li>
            <!-- Notifications Menu -->
            <li>
              <a href="https://sendigs.com/helpdesk"
                target="_blank"
                rel="noopener noreferrer"
                class="btn btn-secondary text-bold">
                Helpdesk
              </a>
            </li>

            <!-- User Account Menu -->
            <li class="dropdown user user-menu">
              <!-- Menu Toggle Button -->
              <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                <!-- The user image in the navbar-->
                <img src="<?= (isset($userData->photo) && file_exists('assets/images/users/' . $userData->photo)) ? base_url('assets/images/users/' . $userData->photo) : base_url('assets/images/male-def.png'); ?>" class="user-image" alt="User Image">
                <!-- hidden-xs hides the username on small devices so only the image appears. -->
                <span class="hidden-xs">
                  <?php echo isset($userData->nm_lengkap) ? ucwords($userData->nm_lengkap) : $userData->username; ?></span>
              </a>
              <ul class="dropdown-menu">
                <!-- The user image in the menu -->
                <li class="user-header">
                  <img src="<?= (isset($userData->photo) && file_exists('assets/images/users/' . $userData->photo)) ? base_url('assets/images/users/' . $userData->photo) : base_url('assets/images/male-def.png'); ?>" class="img-circle" alt="User Image">

                  <p>
                    <?= isset($userData->nm_lengkap) ? ucwords($userData->nm_lengkap) : $userData->username; ?> - <?= isset($userData->groups) ? $userData->groups : '-'; ?>
                    <small>Member since <?= isset($userData->created_on) ? date('M Y', strtotime($userData->created_on)) : '-'; ?></small>
                  </p>
                </li>
                <!-- Menu Footer-->
                <li class="user-footer">
                  <div class="pull-left">
                    <a href="<?= site_url('users/profile/password'); ?>" class="btn btn-default btn-flat bg-green">Ubah Password</a>
                  </div>
                  <div class="pull-right">
                    <a href="<?= site_url('users/logout'); ?>" class="btn btn-default btn-flat bg-red">Sign out</a>
                  </div>
                </li>
              </ul>
            </li>
          </ul>
        </div>
      </nav>
    </header>
    <!-- Left side column. contains the logo and sidebar -->
    <aside class="main-sidebar">

      <!-- sidebar: style can be found in sidebar.less -->
      <section class="sidebar">
        <!-- Cari menu -->
        <style>
          .menu-search{position:sticky;top:0;z-index:2;padding:10px;background:#222d32}
          .menu-search input{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #374850;border-radius:3px;background:#1a2226;color:#fff;font-size:13px;outline:none}
          .menu-search input:focus{border-color:#3c8dbc}
          .menu-search input::placeholder{color:#7b909a}
          .menu-search-empty{display:none;padding:10px 15px;color:#b8c7ce;font-size:13px}
          .sidebar-collapse .menu-search,.sidebar-collapse .menu-search-empty{display:none!important}
        </style>
        <div class="menu-search"><input type="search" id="menu-search-q" placeholder="Cari menu..." autocomplete="off" aria-label="Cari menu"></div>
        <!-- Sidebar Menu -->
        <?= $this->menu_generator->build_menus(); ?>
        <div class="menu-search-empty" id="menu-search-empty">Menu tidak ditemukan</div>
        <script>
        (function () {
          var inp = document.getElementById('menu-search-q');
          var root = document.querySelector('.sidebar-menu');
          var empty = document.getElementById('menu-search-empty');
          if (!inp || !root) return;
          function own(li) {
            var a = li.querySelector(':scope > a');
            return a ? a.textContent.toLowerCase().replace(/[ \t\r\n]+/g, ' ').trim() : '';
          }
          function reset() {
            root.querySelectorAll('li').forEach(function (li) {
              li.style.display = '';
              if (li.getAttribute('data-ms-open') === '1') {
                li.classList.remove('menu-open');
                var u = li.querySelector(':scope > ul.treeview-menu');
                if (u) u.style.display = '';
                li.removeAttribute('data-ms-open');
              }
            });
            empty.style.display = 'none';
          }
          // true bila li (atau turunannya) cocok; force = induk cocok sehingga semua turunan tampil
          function walk(li, q, force) {
            var u = li.querySelector(':scope > ul.treeview-menu');
            var self = own(li).indexOf(q) > -1;
            if (!u) {
              var ok = force || self;
              li.style.display = ok ? '' : 'none';
              return ok;
            }
            var any = false;
            u.querySelectorAll(':scope > li').forEach(function (c) {
              if (walk(c, q, force || self)) any = true;
            });
            var show = any || self;
            li.style.display = show ? '' : 'none';
            if (show) {
              if (!li.classList.contains('menu-open')) li.setAttribute('data-ms-open', '1');
              li.classList.add('menu-open');
              u.style.display = 'block';
            }
            return show;
          }
          inp.addEventListener('input', function () {
            var q = inp.value.trim().toLowerCase();
            reset();
            if (!q) return;
            var shown = 0;
            root.querySelectorAll(':scope > li').forEach(function (li) {
              if (li.classList.contains('header')) { li.style.display = 'none'; return; }
              if (walk(li, q, false)) shown++;
            });
            empty.style.display = shown ? 'none' : 'block';
          });
        })();
        </script>
        <!-- /.sidebar-menu -->
      </section>
      <!-- /.sidebar -->
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
      <!-- Content Header (Page header) -->
      <section class="content-header">
        <h1>
          <i class="<?= isset($template['page_icon']) ? $template['page_icon'] : 'fa fa-table'; ?>"></i>
          <?= isset($template['title']) ? $template['title'] : ''; ?>
        </h1>
      </section>

      <!-- Main content -->
      <section class="content">