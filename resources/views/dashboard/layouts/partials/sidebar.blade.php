@php
  $role = strtolower(trim((string) session('nama_role')));
  $admin = in_array($role, ['admin', 'administrator'], true);
  $gudang = in_array($role, ['staf gudang', 'staff gudang', 'gudang'], true);
  $kasir = $role === 'kasir';
@endphp
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
  <div class="sidebar-brand"><a href="{{ route('dashboard') }}" class="brand-link"><span class="brand-text fw-light">Chiikawa Land</span></a></div>
  <div class="sidebar-wrapper"><nav class="mt-2"><ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
    <li class="nav-item"><a href="{{ route('dashboard') }}" class="nav-link {{ request()->is('dashboard')?'active':'' }}"><i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p></a></li>
    @if($admin)
      <li class="nav-item {{ request()->is('data-master*')?'menu-open':'' }}">
        <a href="#" class="nav-link {{ request()->is('data-master*')?'active':'' }}"><i class="nav-icon bi bi-box"></i><p>Data Master <i class="nav-arrow bi bi-chevron-right"></i></p></a>
        <ul class="nav nav-treeview">
          <li class="nav-item"><a href="{{ route('master.satuan.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Satuan</p></a></li>
          <li class="nav-item"><a href="{{ route('master.role.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Role</p></a></li>
          <li class="nav-item"><a href="{{ route('master.vendor.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Vendor</p></a></li>
          <li class="nav-item"><a href="{{ route('master.barang.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Barang</p></a></li>
          <li class="nav-item"><a href="{{ route('master.user.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Pengguna</p></a></li>
          <li class="nav-item"><a href="{{ route('master.margin.index') }}" class="nav-link"><i class="nav-icon bi bi-circle"></i><p>Margin Penjualan</p></a></li>
        </ul>
      </li>
    @endif
    @if($admin || $gudang)
      <li class="nav-item"><a href="{{ route('transaksi.pengadaan') }}" class="nav-link {{ request()->is('transaksi/pengadaan*')?'active':'' }}"><i class="nav-icon bi bi-cart"></i><p>Pengadaan</p></a></li>
      <li class="nav-item"><a href="{{ route('transaksi.penerimaan') }}" class="nav-link {{ request()->is('transaksi/penerimaan*')?'active':'' }}"><i class="nav-icon bi bi-box-arrow-in-down"></i><p>Penerimaan</p></a></li>
      <li class="nav-item"><a href="{{ route('transaksi.retur') }}" class="nav-link {{ request()->is('transaksi/retur*')?'active':'' }}"><i class="nav-icon bi bi-arrow-return-left"></i><p>Retur</p></a></li>
    @endif
    @if($admin || $kasir)
      <li class="nav-item"><a href="{{ route('transaksi.penjualan') }}" class="nav-link {{ request()->is('transaksi/penjualan*')?'active':'' }}"><i class="nav-icon bi bi-receipt"></i><p>Penjualan</p></a></li>
    @endif
    @if($admin || $kasir || $gudang)
    <li class="nav-item"><a href="{{ route('inventaris.index') }}" class="nav-link {{ request()->is('inventaris*')?'active':'' }}"><i class="nav-icon bi bi-clipboard-data"></i><p>Stok & Kartu Stok</p></a></li>
    @endif
  </ul></nav></div>
</aside>
