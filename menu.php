<?php
// Sidebar menu partial with active link detection
$current = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
function is_active($page) {
    global $current;
    return $current === $page ? 'active' : '';
}
?>
<input type="checkbox" id="menu-toggle" class="menu-checkbox">
<label for="menu-toggle" class="menu-toggle">
  <i class="bi bi-list"></i>
</label>
<div class="sidebar">
  <div class="sidebar-header">
    <a class="navbar-brand" href="/tracking">
      <img src="images/logoHeaderBlue.svg" alt="THE LOGISTICS">
    </a>
    <label for="menu-toggle" class="close-menu">
      <i class="bi bi-x"></i>
    </label>
  </div>
  <div class="px-2">
    <div class="mb-2">
      <a class="nav-link <?= is_active('search') ?> d-flex align-items-center" href="/tracking/search"><strong>Check Tracking</strong></a>
    </div>
    <hr>
    <div class="mb-2">
      <a class="nav-link <?= is_active('terms') ?> d-flex align-items-center"  href="/tracking/terms"><strong>Điều khoản & Chính sách</strong></a>
    </div>
  </div>
</div>
