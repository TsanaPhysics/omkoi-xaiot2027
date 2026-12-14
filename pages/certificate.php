<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

$pdo = tr_pdo();
$settings = tr_get_settings($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_pin_login' && $pdo) {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่';
    } else {
        $res = tr_login_student($pdo, (string) ($_POST['student_code'] ?? ''), (string) ($_POST['pin_code'] ?? ''));
        if (!$res['ok']) {
            $errors[] = $res['error'];
        }
    }
}

$student = tr_current_student($pdo);
$cert = null;
$prog = null;

if ($pdo && $student) {
    // Auto-check and issue certificate if eligible!
    $cert = tr_check_and_issue_certificate($pdo, (int) $student['id']);
    $student = tr_current_student($pdo);
    $prog = $student['progress'];
    $cert = $prog['certificate'] ?? $cert;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/\\');
$verifyUrl = $cert ? ($scheme . '://' . $host . $dir . '/verify.php?code=' . rawurlencode((string) $cert['verify_token'])) : '';

$isHomePage = false;
$pageTitle = 'เกียรติบัตรออนไลน์ | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/certificate.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<style>
  .cert-checklist {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin: 20px 0;
  }
  .cert-check-item {
    background: #fffefa;
    border: 1px solid rgba(22, 53, 43, 0.12);
    border-radius: 16px;
    padding: 16px;
  }
  .cert-check-item.is-ok {
    background: #ecfdf5;
    border-color: #10b981;
  }
  .cert-official {
    position: relative;
    background: linear-gradient(135deg, #fffefa 0%, #f6fbf8 100%);
    border: 10px double #1d6b4f;
    border-radius: 18px;
    padding: clamp(28px, 4vw, 52px);
    text-align: center;
    box-shadow: 0 24px 60px rgba(22, 53, 43, 0.14);
    margin: 24px auto;
    max-width: 960px;
  }
  .cert-official-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--green);
    margin-bottom: 18px;
  }
  .cert-recipient-name {
    display: block;
    font-size: clamp(28px, 4vw, 44px);
    font-weight: 800;
    color: #0f2920;
    margin: 14px 0 18px;
    letter-spacing: -0.5px;
  }
  .cert-footer-row {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: end;
    gap: 20px;
    margin-top: 34px;
  }
  .cert-qr-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    color: rgba(22, 53, 43, 0.72);
  }
  .cert-qr-box img {
    width: 88px;
    height: 88px;
    border: 1px solid rgba(22, 53, 43, 0.16);
    border-radius: 8px;
    background: #fff;
    padding: 4px;
  }
  @media (max-width: 720px) {
    .cert-checklist { grid-template-columns: 1fr; }
    .cert-footer-row { grid-template-columns: 1fr; }
  }
  @media print {
    .site-header, .mobile-bottom-nav, footer, .no-print { display: none !important; }
    body { background: #fff !important; }
    .portal-page { padding: 0 !important; max-width: none !important; }
    .cert-official { box-shadow: none !important; margin: 0 !important; border-width: 8px !important; page-break-inside: avoid; }
  }
</style>

<main class="portal-page">
  <section class="portal-hero no-print">
    <span class="kicker">Auto-Unlock Certificate · เกียรติบัตรออนไลน์พร้อม QR Verify</span>
    <h1>เกียรติบัตรการเข้าร่วมอบรม GLOBE xAIoT</h1>
    <p>ระบบจะปลดล็อกและออกเลขที่เกียรติบัตรฉบับจริงให้อัตโนมัติทันทีที่ผู้เข้าอบรมทำครบทั้ง 3 เงื่อนไข: Pre-test, Post-test และแบบประเมินความพึงพอใจ</p>
  </section>

  <?php if (!$student): ?>
    <section class="portal-card no-print">
      <h2 style="margin-top:0;">🔑 ยืนยันตัวตนเพื่อตรวจสอบสิทธิ์และรับเกียรติบัตร</h2>
      <?php if ($errors !== []): ?>
        <div class="portal-alert error"><?= tr_e(implode(' · ', $errors)) ?></div>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
        <input type="hidden" name="action" value="quick_pin_login" />
        <div class="portal-form-row">
          <div class="portal-field">
            <label for="c-code">รหัสผู้เข้าอบรม</label>
            <input id="c-code" name="student_code" type="text" required placeholder="เช่น OM01" />
          </div>
          <div class="portal-field">
            <label for="c-pin">PIN 4 หลัก</label>
            <input id="c-pin" name="pin_code" type="password" inputmode="numeric" required placeholder="PIN 4 หลัก" />
          </div>
        </div>
        <button type="submit" class="button button-primary btn-sm">ตรวจสอบสิทธิ์เกียรติบัตร →</button>
      </form>
    </section>
  <?php else: ?>
    <section class="cert-checklist no-print">
      <div class="cert-check-item <?= $prog['has_pretest'] ? 'is-ok' : '' ?>">
        <strong>1. แบบทดสอบก่อนเรียน (Pre-test)</strong>
        <p style="margin:6px 0 0;font-size:13.5px;">
          <?= $prog['has_pretest'] ? '✓ สำเร็จแล้ว (' . $prog['pretest']['score'] . '/' . $prog['pretest']['total_questions'] . ' คะแนน)' : '○ ยังไม่ได้ทำ → <a href="pretest.php" style="text-decoration:underline;font-weight:700;">ทำ Pre-test</a>' ?>
        </p>
      </div>
      <div class="cert-check-item <?= $prog['has_posttest'] ? 'is-ok' : '' ?>">
        <strong>2. แบบทดสอบหลังเรียน (Post-test)</strong>
        <p style="margin:6px 0 0;font-size:13.5px;">
          <?= $prog['has_posttest'] ? '✓ สำเร็จแล้ว (' . $prog['posttest']['score'] . '/' . $prog['posttest']['total_questions'] . ' คะแนน)' : '○ ยังไม่ได้ทำ → <a href="posttest.php" style="text-decoration:underline;font-weight:700;">ทำ Post-test</a>' ?>
        </p>
      </div>
      <div class="cert-check-item <?= $prog['has_evaluation'] ? 'is-ok' : '' ?>">
        <strong>3. แบบประเมินความพึงพอใจ</strong>
        <p style="margin:6px 0 0;font-size:13.5px;">
          <?= $prog['has_evaluation'] ? '✓ ส่งแบบประเมินเรียบร้อยแล้ว' : '○ ยังไม่ได้ประเมิน → <a href="evaluation.php" style="text-decoration:underline;font-weight:700;">ทำแบบประเมิน</a>' ?>
        </p>
      </div>
    </section>

    <?php if ($cert && $cert['status'] === 'approved'): ?>
      <div class="no-print" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
        <span class="badge-pill badge-green" style="font-size:14px;">✓ ปลดล็อกเกียรติบัตรแล้ว · เลขที่ <?= tr_e($cert['cert_no']) ?></span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a class="button button-ghost btn-sm" href="../verify.php?code=<?= rawurlencode((string) $cert['verify_token']) ?>" target="_blank">ตรวจสอบ QR ↗</a>
          <button type="button" class="button button-primary btn-sm" onclick="window.print()">พิมพ์ / บันทึกเป็น PDF 🖨</button>
        </div>
      </div>

      <section class="cert-official" aria-label="เกียรติบัตรฉบับจริง">
        <div class="cert-official-header">
          <span>เลขที่ <?= tr_e($cert['cert_no']) ?></span>
          <span>CERTIFICATE OF COMPLETION</span>
        </div>
        <img src="../assets/images/leqs-xaiot-logo.svg" alt="LEQs xAIoT" style="height:44px;margin-bottom:10px;" />
        <p style="margin:4px 0;font-size:14px;font-weight:700;color:var(--green);">
          โรงเรียนอมก๋อยวิทยาคม ร่วมกับ หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) มหาวิทยาลัยราชภัฏรำไพพรรณี
        </p>
        <h2 style="margin:10px 0 6px;font-size:30px;color:var(--ink);">เกียรติบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า</h2>
        <strong class="cert-recipient-name"><?= tr_e(tr_display_name($student)) ?></strong>
        <p style="max-width:740px;margin:0 auto;font-size:16px;line-height:1.8;">
          ได้ผ่านการอบรมเชิงปฏิบัติการ<br />
          <strong>การประยุกต์ใช้อินเทอร์เน็ตของสรรพสิ่งและปัญญาประดิษฐ์ (AIoT) ในสมาร์ทฟาร์ม<br />เชื่อมโยงการตรวจวัดสิ่งแวดล้อมภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ (GLOBE xAIoT)</strong><br />
          โครงการอัจฉริยะเกษตรประณีตในโรงเรียน (Science Technology Innovation : STI)
        </p>
        <p style="margin:18px 0 0;font-size:14.5px;color:rgba(22,53,43,.8);">
          ให้ไว้ ณ วันที่ <?= tr_e($settings['event_date_th']) ?> · <?= tr_e($settings['event_venue']) ?>
        </p>

        <div class="cert-footer-row">
          <div>
            <div style="border-bottom:1px solid rgba(22,53,43,.35);width:200px;margin:28px auto 8px;"></div>
            <strong style="display:block;font-size:15px;"><?= tr_e($settings['director_name']) ?></strong>
            <span style="font-size:12.5px;color:rgba(22,53,43,.72);"><?= tr_e($settings['director_title']) ?></span>
          </div>
          <div class="cert-qr-box">
            <img
              src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?= rawurlencode($verifyUrl) ?>"
              alt="QR ตรวจสอบเกียรติบัตร"
              onerror="this.style.display='none';"
            />
            <strong>Verify: <?= tr_e($cert['verify_token']) ?></strong>
          </div>
          <div>
            <div style="border-bottom:1px solid rgba(22,53,43,.35);width:200px;margin:28px auto 8px;"></div>
            <strong style="display:block;font-size:15px;"><?= tr_e($settings['leqs_signer_name']) ?></strong>
            <span style="font-size:12.5px;color:rgba(22,53,43,.72);"><?= tr_e($settings['leqs_signer_title']) ?></span>
          </div>
        </div>
      </section>
    <?php elseif ($cert && $cert['status'] === 'revoked'): ?>
      <div class="portal-alert error">เกียรติบัตรฉบับนี้ถูกระงับการใช้งานโดยผู้ดูแลระบบ กรุณาติดต่อทีมวิทยากร</div>
    <?php else: ?>
      <div class="portal-alert warning no-print">
        🔒 เกียรติบัตรยังไม่ปลดล็อก — กรุณาทำรายการด้านบนให้ครบทั้ง 3 ขั้นตอน (Pre-test + Post-test + แบบประเมินความพึงพอใจ) ระบบจะออกเกียรติบัตรจริงให้ทันทีโดยอัตโนมัติ
      </div>
    <?php endif; ?>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
