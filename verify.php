<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/training/bootstrap.php';

$pdo = tr_pdo();
$settings = tr_get_settings($pdo);
$code = trim((string) ($_GET['code'] ?? ''));
$record = null;
$searched = ($code !== '');

if ($searched && $pdo) {
    $stmt = $pdo->prepare(
        'SELECT c.*, p.student_code, p.prefix, p.full_name, p.class_level, p.group_no
         FROM tr_certificates c
         JOIN tr_participants p ON p.id = c.participant_id
         WHERE UPPER(c.verify_token) = UPPER(:c1) OR UPPER(c.cert_no) = UPPER(:c2)
         LIMIT 1'
    );
    $stmt->execute(['c1' => $code, 'c2' => $code]);
    $record = $stmt->fetch() ?: null;
}

$isHomePage = true;
$pageTitle = 'ตรวจสอบความถูกต้องเกียรติบัตร | LEQs xAIoT';
require __DIR__ . '/includes/layout/header.php';
?>

<main class="portal-page">
  <section class="portal-hero">
    <span class="kicker">Certificate Verification · ตรวจสอบเกียรติบัตรออนไลน์</span>
    <h1>ตรวจสอบความถูกต้องของเกียรติบัตร</h1>
    <p>กรอกเลขที่เกียรติบัตร (เช่น <code>LEQS-OMKOI-2570-001</code>) หรือรหัส Verify Code จาก QR Code เพื่อตรวจสอบสถานะเอกสารฉบับจริง</p>
  </section>

  <section class="portal-card">
    <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;">
      <input type="text" name="code" value="<?= tr_e($code) ?>" required placeholder="กรอกเลขที่เกียรติบัตร หรือ Verify Code" style="flex:1;min-width:240px;padding:12px 14px;border:1px solid rgba(22,53,43,.22);border-radius:12px;" />
      <button type="submit" class="button button-primary btn-sm">ตรวจสอบ →</button>
    </form>
  </section>

  <?php if ($searched): ?>
    <?php if ($record && $record['status'] === 'approved'): ?>
      <section class="portal-card" style="background:#ecfdf5;border-color:#10b981;">
        <span class="badge-pill badge-green" style="font-size:14px;">✓ เอกสารฉบับจริงผ่านการรับรอง</span>
        <h2 style="margin:12px 0 8px;"><?= tr_e(tr_display_name($record)) ?></h2>
        <p style="margin:4px 0;"><strong>เลขที่เกียรติบัตร:</strong> <?= tr_e($record['cert_no']) ?></p>
        <p style="margin:4px 0;"><strong>รหัสผู้เข้าอบรม:</strong> <?= tr_e($record['student_code']) ?> (กลุ่มที่ <?= (int) $record['group_no'] ?> · <?= tr_e($record['class_level']) ?>)</p>
        <p style="margin:4px 0;"><strong>โครงการ:</strong> <?= tr_e($settings['event_title']) ?></p>
        <p style="margin:4px 0;"><strong>วันที่จัดอบรม:</strong> <?= tr_e($settings['event_date_th']) ?></p>
        <p style="margin:4px 0;"><strong>วันเวลาที่ออกเอกสาร:</strong> <?= tr_e($record['issued_at']) ?></p>
      </section>
    <?php elseif ($record && $record['status'] === 'revoked'): ?>
      <div class="portal-alert error">เกียรติบัตรเลขที่ <?= tr_e($record['cert_no']) ?> ถูกระงับการใช้งานโดยผู้ดูแลระบบ</div>
    <?php else: ?>
      <div class="portal-alert error">ไม่พบข้อมูลเกียรติบัตรรหัส "<?= tr_e($code) ?>" ในฐานข้อมูล กรุณาตรวจสอบตัวอักษรอีกครั้ง</div>
    <?php endif; ?>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>
