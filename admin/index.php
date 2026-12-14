<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';
require_once __DIR__ . '/_layout.php';

$admin = tr_require_admin();
$pdo = tr_pdo();
$flash = null;

$toggleKeys = [
    'onsite_reg_open' => 'เปิดรับลงทะเบียนเพิ่มหน้างาน',
    'pretest_open' => 'เปิดทำแบบทดสอบก่อนเรียน (Pre-test)',
    'posttest_open' => 'เปิดทำแบบทดสอบหลังเรียน (Post-test)',
    'eval_open' => 'เปิดทำแบบประเมินความพึงพอใจ',
    'cert_auto_unlock' => 'ปลดล็อกเกียรติบัตรอัตโนมัติ (ครบ 3 ส่วน)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && tr_verify_csrf($_POST['csrf_token'] ?? '')) {
    $key = (string) ($_POST['toggle_key'] ?? '');
    if (array_key_exists($key, $toggleKeys)) {
        $current = tr_get_settings($pdo)[$key] ?? '1';
        $next = ($current === '1') ? '0' : '1';
        tr_set_setting($pdo, $key, $next);
        $flash = 'อัปเดตสถานะ "' . $toggleKeys[$key] . '" เป็น ' . ($next === '1' ? 'เปิดใช้งาน' : 'ปิดชั่วคราว') . ' แล้ว';
    }
}

$settings = tr_get_settings($pdo);

$stats = [
    'total' => 0, 'onsite' => 0, 'checked' => 0,
    'pre_n' => 0, 'pre_avg' => 0.0,
    'post_n' => 0, 'post_avg' => 0.0,
    'eval_n' => 0, 'eval_avg' => 0.0,
    'cert_n' => 0, 'dl_total' => 0,
];

if ($pdo) {
    $stats['total'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants')->fetchColumn();
    $stats['onsite'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE registration_source = 'onsite'")->fetchColumn();
    $stats['checked'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE status IN ('checked_in','completed')")->fetchColumn();

    $rPre = $pdo->query("SELECT COUNT(*) AS n, COALESCE(AVG(score),0) AS a FROM tr_quiz_attempts WHERE quiz_type = 'pretest'")->fetch();
    $stats['pre_n'] = (int) $rPre['n'];
    $stats['pre_avg'] = round((float) $rPre['a'], 2);

    $rPost = $pdo->query("SELECT COUNT(*) AS n, COALESCE(AVG(score),0) AS a FROM tr_quiz_attempts WHERE quiz_type = 'posttest'")->fetch();
    $stats['post_n'] = (int) $rPost['n'];
    $stats['post_avg'] = round((float) $rPost['a'], 2);

    $rEval = $pdo->query('SELECT COUNT(*) AS n, COALESCE(AVG(overall),0) AS a FROM tr_evaluations')->fetch();
    $stats['eval_n'] = (int) $rEval['n'];
    $stats['eval_avg'] = round((float) $rEval['a'], 2);

    $stats['cert_n'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_certificates WHERE status = 'approved'")->fetchColumn();
    $stats['dl_total'] = (int) $pdo->query('SELECT COALESCE(SUM(download_count),0) FROM tr_materials')->fetchColumn();
}

tr_admin_header('ภาพรวมระบบอบรม', 'dashboard', $admin);
?>

<h1 style="margin:0 0 6px;">ภาพรวมการอบรม GLOBE xAIoT · โรงเรียนอมก๋อยวิทยาคม</h1>
<p style="margin:0 0 20px;color:rgba(22,53,43,.7);">ควบคุมการเปิด-ปิดกิจกรรมหน้างาน และติดตามความคืบหน้าผู้เข้าอบรมแบบเรียลไทม์</p>

<?php if ($flash): ?>
  <div class="portal-alert success"><?= tr_e($flash) ?></div>
<?php endif; ?>

<section class="kpi-grid">
  <div class="kpi-card">
    <small>ผู้เข้าอบรมทั้งหมด</small>
    <strong><?= $stats['total'] ?></strong>
    <span>เช็กชื่อแล้ว <?= $stats['checked'] ?> · หน้างาน <?= $stats['onsite'] ?></span>
  </div>
  <div class="kpi-card">
    <small>Pre-test (เฉลี่ย / 10)</small>
    <strong><?= number_format($stats['pre_avg'], 2) ?></strong>
    <span>ส่งแล้ว <?= $stats['pre_n'] ?> คน</span>
  </div>
  <div class="kpi-card">
    <small>Post-test (เฉลี่ย / 10)</small>
    <strong><?= number_format($stats['post_avg'], 2) ?></strong>
    <span>ส่งแล้ว <?= $stats['post_n'] ?> คน</span>
  </div>
  <div class="kpi-card">
    <small>ความพึงพอใจโดยรวม (/ 5)</small>
    <strong><?= number_format($stats['eval_avg'], 2) ?></strong>
    <span>ประเมินแล้ว <?= $stats['eval_n'] ?> ชุด</span>
  </div>
  <div class="kpi-card">
    <small>เกียรติบัตรที่ออกแล้ว</small>
    <strong><?= $stats['cert_n'] ?></strong>
    <span>ยอดโหลด PDF รวม <?= $stats['dl_total'] ?> ครั้ง</span>
  </div>
</section>

<section class="portal-card">
  <h2 style="margin:0 0 14px;">🎛 สวิตช์ควบคุมหน้างาน (Live Controls)</h2>
  <div class="toggle-grid">
    <?php foreach ($toggleKeys as $key => $label): $isOn = ($settings[$key] ?? '1') === '1'; ?>
      <div class="toggle-box">
        <div>
          <strong style="display:block;font-size:14px;"><?= tr_e($label) ?></strong>
          <span class="badge-pill <?= $isOn ? 'badge-green' : 'badge-amber' ?>" style="margin-top:6px;"><?= $isOn ? '● เปิดใช้งาน' : '○ ปิดชั่วคราว' ?></span>
        </div>
        <form method="post" style="margin:0;">
          <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
          <input type="hidden" name="toggle_key" value="<?= tr_e($key) ?>" />
          <button type="submit" class="button <?= $isOn ? 'button-ghost' : 'button-primary' ?> btn-sm"><?= $isOn ? 'ปิด' : 'เปิด' ?></button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="portal-card">
  <h2 style="margin:0 0 12px;">⚡ เมนูจัดการด่วน</h2>
  <div style="display:flex;flex-wrap:wrap;gap:10px;">
    <a class="button button-primary btn-sm" href="participants.php">นำเข้ารายชื่อ 40 คน (CSV) / พิมพ์ PIN →</a>
    <a class="button button-ghost btn-sm" href="content.php">อัปโหลดภาพกิจกรรม &amp; จัดการเอกสาร PDF →</a>
    <a class="button button-ghost btn-sm" href="../sys_report.php">เปิดรายงานสรุปผลการดำเนินงาน (PDF) →</a>
    <a class="button button-ghost btn-sm" href="../smartfarm/admin.php">จัดการระบบ Smart Farm จริง →</a>
  </div>
</section>

<?php tr_admin_footer(); ?>
