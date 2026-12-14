<?php
require_once '../includes/admin_auth.php';
 $u = require_admin();
 $page_title = 'Reports';

 $from = get_str('from', date('Y-m-01'));
 $to   = get_str('to', date('Y-m-d'));
if (!strtotime($from) || !strtotime($to)) { $from = date('Y-m-01'); $to = date('Y-m-d'); }
 $mk = fn(string $col) => "$col >= ? AND $col < DATE_ADD(?, INTERVAL 1 DAY)";
 $rp = [$from, $to];

 $resTotal = (int)db_scalar("SELECT COUNT(*) FROM facility_reservations WHERE " . $mk('created_at'), $rp);
 $resAppr  = (int)db_scalar("SELECT COUNT(*) FROM facility_reservations WHERE status='approved' AND " . $mk('created_at'), $rp);
 $resComp  = (int)db_scalar("SELECT COUNT(*) FROM facility_reservations WHERE status='completed' AND " . $mk('created_at'), $rp);
 $lfFound  = (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='found' AND " . $mk('created_at'), $rp);
 $lfLost   = (int)db_scalar("SELECT COUNT(*) FROM lost_found_items WHERE report_type='lost' AND " . $mk('created_at'), $rp);
 $clTotal  = (int)db_scalar("SELECT COUNT(*) FROM claim_requests WHERE " . $mk('created_at'), $rp);
 $clAppr   = (int)db_scalar("SELECT COUNT(*) FROM claim_requests WHERE status='approved' AND " . $mk('created_at'), $rp);
 $annTotal = (int)db_scalar("SELECT COUNT(*) FROM announcements WHERE " . $mk('created_at'), $rp);
 $annViews = (int)db_scalar("SELECT COALESCE(SUM(views),0) FROM announcements WHERE " . $mk('created_at'), $rp);

 $lfTotal = $lfFound + $lfLost;
 $grand = $resTotal + $lfTotal + $clTotal + $annTotal;
 $seg = $grand ? fn($n) => $n ? round($n / $grand * 100, 1) : 0 : fn($n) => 0;

 $res = db()->prepare("SELECT r.*, f.name facility, CONCAT(u.first_name,' ',u.last_name) requester
    FROM facility_reservations r JOIN facilities f ON f.id=r.facility_id JOIN users u ON u.id=r.user_id
    WHERE " . $mk('r.created_at') . " ORDER BY r.created_at DESC LIMIT 500");
 $res->execute($rp);
 $resRows = $res->fetchAll();

 $lf = db()->prepare("SELECT * FROM lost_found_items WHERE " . $mk('created_at') . " ORDER BY created_at DESC LIMIT 500");
 $lf->execute($rp);
 $lfRows = $lf->fetchAll();

 $cl = db()->prepare("SELECT c.*, i.item_name, CONCAT(u.first_name,' ',u.last_name) claimant
    FROM claim_requests c JOIN lost_found_items i ON i.id=c.item_id JOIN users u ON u.id=c.user_id
    WHERE " . $mk('c.created_at') . " ORDER BY c.created_at DESC LIMIT 500");
 $cl->execute($rp);
 $clRows = $cl->fetchAll();

 $ann = db()->prepare("SELECT * FROM announcements WHERE " . $mk('created_at') . " ORDER BY created_at DESC LIMIT 500");
 $ann->execute($rp);
 $annRows = $ann->fetchAll();

require_once '../includes/sidebar.php';
require_once '../includes/header.php';
?>
<div class="dash-wrap">
  <div class="page-head">
    <div>
      <h1 class="page-title">Reports</h1>
      <p class="page-sub">Review service transactions and campus activity · <?= fmt_date($from) ?> – <?= fmt_date($to) ?>.</p>
    </div>
  </div>

  <div class="page-toolbar no-print">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2">
      <span class="toolbar-hint fw-bold" style="color:var(--navy-dark)">Date Range</span>
      <div class="date-seg">
        <label>FROM</label>
        <input type="date" name="from" value="<?= e($from) ?>" aria-label="From date">
      </div>
      <div class="date-seg">
        <label>TO</label>
        <input type="date" name="to" value="<?= e($to) ?>" aria-label="To date">
      </div>
      <button class="btn btn-outline-navy"><i class="bi bi-funnel"></i>Apply</button>
    </form>

    <div class="d-flex align-items-center gap-2 ms-auto">
      <div class="dropdown">
        <button class="btn btn-navy dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download"></i>Export</button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><h6 class="dropdown-header">Download CSV</h6></li>
          <li><a class="dropdown-item" href="export.php?type=reservations&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Reservations</a></li>
          <li><a class="dropdown-item" href="export.php?type=lostfound&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Lost &amp; Found</a></li>
          <li><a class="dropdown-item" href="export.php?type=claims&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Claims</a></li>
          <li><a class="dropdown-item" href="export.php?type=announcements&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Announcements</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><button class="dropdown-item" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print Report</button></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="sum-row">
    <div class="sum-card"><span class="stat-icon icon-navy"><i class="bi bi-calendar-check"></i></span>
      <div><div class="sum-num"><?= $resTotal ?></div><div class="sum-label">Reservations</div>
        <div class="muted-sm" style="font-size:11px"><?= $resAppr ?> approved · <?= $resComp ?> completed</div></div></div>
    <div class="sum-card"><span class="stat-icon icon-warning"><i class="bi bi-box-seam"></i></span>
      <div><div class="sum-num"><?= $lfFound ?></div><div class="sum-label">Found Items</div>
        <div class="muted-sm" style="font-size:11px"><?= $lfLost ?> lost reports filed</div></div></div>
    <div class="sum-card"><span class="stat-icon icon-purple"><i class="bi bi-hand-index-thumb"></i></span>
      <div><div class="sum-num"><?= $clTotal ?></div><div class="sum-label">Claim Requests</div>
        <div class="muted-sm" style="font-size:11px"><?= $clAppr ?> approved</div></div></div>
    <div class="sum-card"><span class="stat-icon icon-info"><i class="bi bi-megaphone"></i></span>
      <div><div class="sum-num"><?= $annTotal ?></div><div class="sum-label">Announcements</div>
        <div class="muted-sm" style="font-size:11px"><?= number_format($annViews) ?> total views</div></div></div>
  </div>

