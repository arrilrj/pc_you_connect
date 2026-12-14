<?php
require_once '../includes/admin_auth.php';
 $u = require_admin();
 $page_title = 'Lost & Found';
 $q = get_str('q');
 $tab = get_str('tab');
 $status = in_array($tab, ['unclaimed', 'claimed', 'turned_in'], true) ? $tab : '';
 $typeFilter = $tab === 'lost' ? 'lost' : '';
 $cat = in_array(get_str('cat'), ['electronics', 'id_card', 'accessories', 'bags', 'keys', 'clothing', 'documents', 'books', 'other'], true) ? get_str('cat') : '';
 $perpage = 10;
 $page = max(1, (int)get_str('page', 1));

 $where = ' WHERE 1=1';
 $p = [];
if ($q !== '') { $where .= ' AND (i.item_name LIKE ? OR i.location_found LIKE ? OR i.description LIKE ?)'; $p = ["%$q%", "%$q%", "%$q%"]; }
if ($status !== '') { $where .= ' AND i.status=? AND i.report_type=?'; $p[] = $status; $p[] = 'found'; }
if ($typeFilter !== '') { $where .= ' AND i.report_type=?'; $p[] = $typeFilter; }
if ($cat !== '') { $where .= ' AND i.category=?'; $p[] = $cat; }

 $total = (int)db_scalar('SELECT COUNT(*) FROM lost_found_items i' . $where, $p);
 $pages = max(1, (int)ceil($total / $perpage));
if ($page > $pages) $page = $pages;
 $offset = ($page - 1) * $perpage;

 $cnt = [
    'total'     => (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='found'"),
    'unclaimed' => (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='found' AND status='unclaimed'"),
    'claimed'   => (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='found' AND status='claimed'"),
    'turned_in' => (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='found' AND status='turned_in'"),
    'lost'      => (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='lost'"),
];
 $pendingClaims = (int)db_scalar("SELECT COUNT(*) FROM claim_requests WHERE status='pending'");

 $sql = 'SELECT i.* FROM lost_found_items i' . $where . " ORDER BY i.created_at DESC LIMIT $perpage OFFSET $offset";
 $st = db()->prepare($sql);
 $st->execute($p);
 $items = $st->fetchAll();

 $keep = array_filter(['q' => $q ?: null, 'tab' => $tab ?: null, 'cat' => $cat ?: null]);
 $mkTab = fn($t, $l) => '<a class="text-tab' . ($tab === $t ? ' active' : '') . '" href="lost-found.php?' . e(http_build_query(array_merge($keep, ['tab' => $t ?: null]))) . '">' . $l . '</a>';
 $pgUrl = fn($n) => 'lost-found.php?' . http_build_query(array_merge($keep, ['page' => $n > 1 ? $n : null]));

require_once '../includes/sidebar.php';
require_once '../includes/header.php';
?>
<div class="dash-wrap">
  <div class="page-head">
    <div>
      <h1 class="page-title">Lost &amp; Found</h1>
      <p class="page-sub">Manage and track lost and found items on campus.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <?php if ($pendingClaims): ?>
        <a class="btn btn-ghost position-relative" href="claims.php">
          <i class="bi bi-hand-index-thumb"></i>Claim Requests
          <span class="notif-dot" style="top:-4px;right:-4px"><?= $pendingClaims > 9 ? '9+' : $pendingClaims ?></span>
        </a>
      <?php endif; ?>
      <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="bi bi-plus-lg"></i>Add Item</button>
    </div>
  </div>

  <div class="sum-row">
    <div class="sum-card"><span class="stat-icon icon-info"><i class="bi bi-archive"></i></span>
      <div><div class="sum-num"><?= $cnt['total'] ?></div><div class="sum-label">Total Items</div></div></div>
    <div class="sum-card <?= $cnt['unclaimed'] ? 'hot' : '' ?>"><span class="stat-icon icon-warning"><i class="bi bi-hourglass-split"></i></span>
      <div><div class="sum-num"><?= $cnt['unclaimed'] ?></div><div class="sum-label">Unclaimed</div></div></div>
    <div class="sum-card"><span class="stat-icon icon-success"><i class="bi bi-check-circle"></i></span>
      <div><div class="sum-num"><?= $cnt['claimed'] ?></div><div class="sum-label">Claimed</div></div></div>
    <div class="sum-card"><span class="stat-icon icon-purple"><i class="bi bi-building"></i></span>
      <div><div class="sum-num"><?= $cnt['turned_in'] ?></div><div class="sum-label">Turned In</div></div></div>
  </div>

  <?php if ($q || $cat || $tab): ?>
  <div class="filter-chips">
    <span class="muted-sm">Active filters:</span>
    <?php if ($tab): ?><span class="f-chip"><b>Tab:</b> <?= e(ucwords(str_replace('_',' ',$tab))) ?><a href="lost-found.php?<?= e(http_build_query(array_filter(['q'=>$q ?: null,'cat'=>$cat ?: null]))) ?>"><i class="bi bi-x"></i></a></span><?php endif; ?>
    <?php if ($cat): ?><span class="f-chip"><b>Category:</b> <?= e(ucfirst($cat)) ?><a href="lost-found.php?<?= e(http_build_query(array_filter(['q'=>$q ?: null,'tab'=>$tab ?: null]))) ?>"><i class="bi bi-x"></i></a></span><?php endif; ?>
    <?php if ($q): ?><span class="f-chip"><b>Search:</b> <?= e($q) ?><a href="lost-found.php?<?= e(http_build_query(array_filter(['tab'=>$tab ?: null,'cat'=>$cat ?: null]))) ?>"><i class="bi bi-x"></i></a></span><?php endif; ?>
    <a class="f-chip-clear" href="lost-found.php">Clear all</a>
  </div>
  <?php endif; ?>

  <div class="manage-card">
    <div class="manage-head">
      <h6 class="manage-title">Lost &amp; Found Items</h6>
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="dropdown">
          <button class="btn btn-ghost btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-funnel"></i>Filter<?= $cat ? ' <span class="badge badge-soft soft-primary ms-1">1</span>' : '' ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header">Category</h6></li>
            <li><a class="dropdown-item" href="lost-found.php?<?= e(http_build_query(array_filter(['q' => $q ?: null, 'tab' => $tab ?: null]))) ?>">All categories</a></li>
            <?php foreach (['electronics' => 'Electronics', 'id_card' => 'ID / Cards', 'accessories' => 'Accessories', 'bags' => 'Bags', 'keys' => 'Keys', 'clothing' => 'Clothing', 'documents' => 'Documents', 'books' => 'Books', 'other' => 'Other'] as $k => $v): ?>
              <li><a class="dropdown-item <?= $cat === $k ? 'active' : '' ?>" href="lost-found.php?<?= e(http_build_query(array_merge($keep, ['cat' => $k]))) ?>"><?= $v ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <form class="nav-search" style="max-width:220px"><i class="bi bi-search"></i>
          <input type="search" name="q" class="form-control" placeholder="Search items..." value="<?= e($q) ?>">
          <input type="hidden" name="tab" value="<?= e($tab) ?>">
          <input type="hidden" name="cat" value="<?= e($cat) ?>">
        </form>
      </div>
    </div>

