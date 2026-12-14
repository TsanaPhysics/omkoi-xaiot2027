<?php
$trPdo = function_exists('tr_pdo') ? tr_pdo() : null;
$trSettings = function_exists('tr_get_settings') ? tr_get_settings($trPdo) : [];
$trStudent = function_exists('tr_current_student') ? tr_current_student($trPdo) : null;
$trProg = $trStudent['progress'] ?? null;

$preOpen = ($trSettings['pretest_open'] ?? '1') === '1';
$postOpen = ($trSettings['posttest_open'] ?? '1') === '1';
$evalOpen = ($trSettings['eval_open'] ?? '1') === '1';
?>
<section id="journey" class="journey-section" aria-labelledby="journey-title">
  <div class="journey-shell">
    <div class="journey-head">
      <div>
        <span class="kicker">One-Day Guided Journey · เส้นทางอบรม 5 ขั้นตอน</span>
        <h2 id="journey-title">ทำตามลำดับครบ 5 ขั้น ปลดล็อกเกียรติบัตรจริงอัตโนมัติ</h2>
      </div>
      <?php if ($trStudent): ?>
        <a class="journey-status-pill" href="pages/participants.php">
          ✓ <?= tr_e($trStudent['student_code']) ?> · <?= tr_e(tr_display_name($trStudent)) ?> (กลุ่ม <?= (int) $trStudent['group_no'] ?>) · คืบหน้า <?= (int) $trProg['progress_percent'] ?>%
        </a>
      <?php else: ?>
        <a class="journey-status-pill" href="pages/participants.php">
          🔑 ยืนยันตัวตนด้วยรหัส/PIN 4 หลัก หรือลงทะเบียนหน้างาน →
        </a>
      <?php endif; ?>
    </div>

    <div class="journey-grid">
      <a class="journey-step <?= $trStudent ? 'is-done' : '' ?>" href="pages/participants.php">
        <div class="journey-step-top">
          <span class="journey-num"><?= $trStudent ? '✓' : '1' ?></span>
          <span class="journey-badge"><?= $trStudent ? 'เช็กชื่อแล้ว' : 'เปิดรับลงทะเบียน' ?></span>
        </div>
        <h3>ตรวจสอบรายชื่อ &amp; PIN</h3>
        <p>กรอกรหัส 4 หลักสำหรับผู้มีรายชื่อ 40 คน หรือลงทะเบียนเพิ่มหน้างานทันที</p>
      </a>

      <a class="journey-step <?= ($trProg && $trProg['has_pretest']) ? 'is-done' : '' ?>" href="pages/pretest.php">
        <div class="journey-step-top">
          <span class="journey-num"><?= ($trProg && $trProg['has_pretest']) ? '✓' : '2' ?></span>
          <span class="journey-badge <?= $preOpen ? '' : 'is-closed' ?>"><?= ($trProg && $trProg['has_pretest']) ? 'ส่งแล้ว' : ($preOpen ? 'เปิดสอบ' : 'รอวิทยากรเปิด') ?></span>
        </div>
        <h3>แบบทดสอบก่อนเรียน</h3>
        <p>Pre-test 10 ข้อ วัดพื้นฐานก่อนเข้าฐานปฏิบัติการทั้ง 4 ฐาน</p>
      </a>

      <a class="journey-step" href="pages/materials.php">
        <div class="journey-step-top">
          <span class="journey-num">3</span>
          <span class="journey-badge">4 ฐาน + 5 PDF</span>
        </div>
        <h3>ปฏิบัติการ 4 ฐาน &amp; สื่อ</h3>
        <p>หมุนเวียนเรียนรู้ครบ 4 ฐาน พร้อมเอกสารคู่มือ PDF 5 เล่ม และฟาร์มจริง</p>
      </a>

      <a class="journey-step <?= ($trProg && $trProg['has_posttest'] && $trProg['has_evaluation']) ? 'is-done' : '' ?>" href="<?= ($trProg && $trProg['has_posttest']) ? 'pages/evaluation.php' : 'pages/posttest.php' ?>">
        <div class="journey-step-top">
          <span class="journey-num"><?= ($trProg && $trProg['has_posttest'] && $trProg['has_evaluation']) ? '✓' : '4' ?></span>
          <span class="journey-badge <?= ($postOpen || $evalOpen) ? '' : 'is-closed' ?>"><?= ($trProg && $trProg['has_posttest'] && $trProg['has_evaluation']) ? 'ครบแล้ว' : 'Post-test + ประเมิน' ?></span>
        </div>
        <h3>Post-test &amp; ประเมินผล</h3>
        <p>วัดความก้าวหน้าหลังอบรมและประเมินความพึงพอใจแบบไม่ระบุตัวตน</p>
      </a>

      <a class="journey-step <?= ($trProg && !empty($trProg['certificate'])) ? 'is-done' : '' ?>" href="pages/certificate.php">
        <div class="journey-step-top">
          <span class="journey-num"><?= ($trProg && !empty($trProg['certificate'])) ? '✓' : '5' ?></span>
          <span class="journey-badge"><?= ($trProg && !empty($trProg['certificate'])) ? 'พร้อมดาวน์โหลด' : 'ปลดล็อกอัตโนมัติ' ?></span>
        </div>
        <h3>รับเกียรติบัตรจริง (QR)</h3>
        <p>ออกเลขที่เอกสารอัตโนมัติพร้อม QR Code ตรวจสอบความถูกต้องย้อนหลัง</p>
      </a>
    </div>
  </div>
</section>
