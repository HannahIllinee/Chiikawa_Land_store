<nav class="app-header navbar navbar-expand bg-body"><div class="container-fluid">
  <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a></li></ul>
  <ul class="navbar-nav ms-auto"><li class="nav-item"><span class="nav-link">{{ session('username') }} · {{ session('nama_role') }}</span></li><li class="nav-item"><form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-link nav-link">Keluar</button></form></li></ul>
</div></nav>
