<?php
declare(strict_types=1);

function tr_admin_header(string $title, string $activeNav, array $admin): void
{
    $primaryNav = [
        'dashboard' => ['href' => 'index.php', 'icon' => '📊', 'label' => 'ภาพรวม & สวิตช์หน้างาน'],
        'participants' => ['href' => 'participants.php', 'icon' => '👥', 'label' => 'ผู้เข้าอบรม (40 คน / PIN)'],
        'content' => ['href' => 'content.php', 'icon' => '📁', 'label' => 'สื่อ PDF · แกลเลอรี · ตั้งค่า'],
    ];
    $secondaryNav = [
        'report' => ['href' => '../sys_report.php', 'icon' => '📄', 'label' => 'รายงานสรุปผล (sys_report)'],
        'verify' => ['href' => '../verify.php', 'icon' => '🔍', 'label' => 'ตรวจสอบเกียรติบัตร (QR)'],
        'smartfarm' => ['href' => '../smartfarm/admin.php', 'icon' => '🌱', 'label' => 'Smart Farm Admin'],
        'site' => ['href' => '../index.php', 'icon' => '🌐', 'label' => 'ดูหน้าเว็บอบรมหลัก'],
    ];
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= tr_e($title) ?> | Training Admin · LEQs xAIoT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/site.css" />
  <link rel="stylesheet" href="../assets/css/training-portal.css" />
  <style>
    body {
      background: #f1f5f2;
      padding-bottom: 0 !important;
    }
    .admin-shell {
      display: grid;
      grid-template-columns: 268px minmax(0, 1fr);
      min-height: 100vh;
    }
    .admin-sidebar {
      background: linear-gradient(180deg, #0b1f18 0%, #102d23 100%);
      color: #e2e8f0;
      padding: 20px 14px;
      display: flex;
      flex-direction: column;
      gap: 18px;
      position: sticky;
      top: 0;
      height: 100vh;
      overflow-y: auto;
      border-right: 1px solid rgba(52, 211, 153, 0.14);
      z-index: 60;
    }
    .admin-side-brand {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 8px 10px 14px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .admin-side-brand strong {
      display: block;
      font-size: 16px;
      color: #ffffff;
    }
    .admin-side-brand small {
      display: block;
      font-size: 11px;
      color: #6ee7b7;
      font-weight: 700;
      letter-spacing: 0.5px;
    }
    .admin-side-close {
      display: none;
      background: rgba(255, 255, 255, 0.12);
      border: 0;
      color: #fff;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      font-size: 18px;
      cursor: pointer;
    }
    .admin-nav-group {
      display: grid;
      gap: 4px;
    }
    .admin-nav-label {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      color: rgba(203, 213, 225, 0.55);
      padding: 4px 10px 6px;
    }
    .admin-side-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 12px;
      font-size: 13.5px;
      font-weight: 600;
      color: rgba(241, 245, 249, 0.84);
      transition: background 0.18s ease, color 0.18s ease;
    }
    .admin-side-link:hover {
      background: rgba(255, 255, 255, 0.1);
      color: #ffffff;
    }
    .admin-side-link.is-active {
      background: linear-gradient(135deg, #1d6b4f, #10b981);
      color: #ffffff;
      box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25);
    }
    .admin-side-footer {
      margin-top: auto;
      padding-top: 14px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      display: grid;
      gap: 10px;
    }
    .admin-user-pill {
      padding: 10px 12px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.06);
      font-size: 12.5px;
    }
    .admin-user-pill strong {
      display: block;
      color: #ffffff;
    }
    .admin-user-pill span {
      color: #94a3b8;
      font-size: 11.5px;
    }
    .admin-logout-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 9px 12px;
      border-radius: 12px;
      background: rgba(239, 68, 68, 0.18);
      color: #fecaca;
      font-size: 13px;
      font-weight: 700;
      transition: background 0.18s ease;
    }
    .admin-logout-btn:hover {
      background: rgba(239, 68, 68, 0.34);
      color: #ffffff;
    }
    .admin-main-col {
      min-width: 0;
      display: flex;
      flex-direction: column;
    }
    .admin-mobile-bar {
      display: none;
      position: sticky;
      top: 0;
      z-index: 45;
      background: #0f2920;
      color: #ffffff;
      padding: 12px 16px;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    .admin-menu-btn {
      border: 1px solid rgba(255, 255, 255, 0.24);
      background: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      border-radius: 10px;
      padding: 6px 12px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
    }
    .admin-backdrop {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(7, 19, 16, 0.58);
      z-index: 55;
    }
    .admin-backdrop.is-open {
      display: block;
    }
    .admin-wrap {
      width: 100%;
      max-width: 1180px;
      margin: 0 auto;
      padding: 28px clamp(16px, 3.5vw, 36px) 72px;
    }
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
      gap: 14px;
      margin-bottom: 22px;
    }
    .kpi-card {
      background: #fffefa;
      border: 1px solid rgba(22, 53, 43, 0.1);
      border-radius: 18px;
      padding: 18px 20px;
    }
    .kpi-card small { display: block; font-size: 12.5px; font-weight: 700; color: rgba(22, 53, 43, 0.65); }
    .kpi-card strong { display: block; font-size: 28px; margin: 6px 0 4px; color: var(--ink); }
    .kpi-card span { font-size: 12.5px; color: var(--green); font-weight: 600; }
    .toggle-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 12px;
    }
    .toggle-box {
      border: 1px solid rgba(22, 53, 43, 0.12);
      border-radius: 16px;
      padding: 14px 16px;
      background: #f8faf8;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    @media (max-width: 920px) {
      .admin-shell {
        grid-template-columns: 1fr;
      }
      .admin-mobile-bar {
        display: flex;
      }
      .admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: min(290px, 84vw);
        transform: translateX(-105%);
        transition: transform 0.24s ease;
      }
      .admin-sidebar.is-open {
        transform: translateX(0);
      }
      .admin-side-close {
        display: grid;
        place-items: center;
      }
    }
  </style>
</head>
<body>
  <div class="admin-shell">
    <aside id="admin-sidebar" class="admin-sidebar" aria-label="เมนูด้านข้างระบบหลังบ้าน">
      <div class="admin-side-brand">
        <div>
          <strong>🔐 Training Admin</strong>
          <small>OMKOI-STI · GLOBE xAIoT</small>
        </div>
        <button type="button" id="admin-side-close" class="admin-side-close" aria-label="ปิดเมนู">×</button>
      </div>

      <nav class="admin-nav-group" aria-label="จัดการงานอบรม">
        <span class="admin-nav-label">จัดการงานอบรม</span>
        <?php foreach ($primaryNav as $key => $item): ?>
          <a href="<?= tr_e($item['href']) ?>" class="admin-side-link <?= $activeNav === $key ? 'is-active' : '' ?>">
            <span aria-hidden="true"><?= $item['icon'] ?></span>
            <span><?= tr_e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <nav class="admin-nav-group" aria-label="รายงานและระบบที่เกี่ยวข้อง">
        <span class="admin-nav-label">รายงานและระบบอื่น</span>
        <?php foreach ($secondaryNav as $key => $item): ?>
          <a href="<?= tr_e($item['href']) ?>" class="admin-side-link <?= $activeNav === $key ? 'is-active' : '' ?>">
            <span aria-hidden="true"><?= $item['icon'] ?></span>
            <span><?= tr_e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="admin-side-footer">
        <div class="admin-user-pill">
          <strong><?= tr_e($admin['full_name']) ?></strong>
          <span>บัญชี: <?= tr_e($admin['username']) ?> · <?= strtoupper(tr_e($admin['role'])) ?></span>
        </div>
        <a class="admin-logout-btn" href="logout.php">ออกจากระบบ</a>
      </div>
    </aside>

    <div id="admin-backdrop" class="admin-backdrop"></div>

    <div class="admin-main-col">
      <header class="admin-mobile-bar">
        <button type="button" id="admin-menu-btn" class="admin-menu-btn">☰ เมนูหลังบ้าน</button>
        <strong style="font-size:14.5px;"><?= tr_e($title) ?></strong>
        <a href="../index.php" style="font-size:12.5px;color:#6ee7b7;font-weight:700;">หน้าเว็บ ↗</a>
      </header>
      <main class="admin-wrap">
<?php
}

function tr_admin_footer(): void
{
?>
      </main>
    </div>
  </div>
  <script>
    (function () {
      var side = document.getElementById('admin-sidebar');
      var back = document.getElementById('admin-backdrop');
      var openBtn = document.getElementById('admin-menu-btn');
      var closeBtn = document.getElementById('admin-side-close');
      function setOpen(v) {
        if (!side || !back) return;
        side.classList.toggle('is-open', v);
        back.classList.toggle('is-open', v);
      }
      if (openBtn) openBtn.addEventListener('click', function () { setOpen(true); });
      if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
      if (back) back.addEventListener('click', function () { setOpen(false); });
    })();
  </script>
</body>
</html>
<?php
}
