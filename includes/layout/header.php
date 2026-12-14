<?php
require_once __DIR__ . '/../training/bootstrap.php';

$isHomePage = $isHomePage ?? false;
$pageTitle = $pageTitle ?? 'LEQs xAIoT - STI | โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = $pageStylesheet ?? null;
$base = $isHomePage ? '' : '../';
$navStudent = tr_current_student();
?>
<!doctype html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="อบรมเชิงปฏิบัติการ LEQs xAIoT สมาร์ทฟาร์มและการตรวจวัดสิ่งแวดล้อม โครงการอัจฉริยะเกษตรประณีตในโรงเรียน (STI) โรงเรียนอมก๋อยวิทยาคม โดย LEQS มหาวิทยาลัยราชภัฏรำไพพรรณี" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= $base ?>assets/images/leqs-xaiot-logo.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= $base ?>assets/css/site.css" />
  <link rel="stylesheet" href="<?= $base ?>assets/css/training-portal.css" />
  <link rel="stylesheet" href="<?= $base ?>assets/css/nextgen-theme.css" />
  <?php if ($pageStylesheet !== null): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($pageStylesheet, ENT_QUOTES, 'UTF-8') ?>" />
  <?php endif; ?>
</head>

<body>
  <div class="grain" aria-hidden="true"></div>
  <header class="site-header">
    <a class="brand" href="<?= $isHomePage ? '#top' : '../index.php' ?>">
      <img class="brand-logo" src="<?= $base ?>assets/images/leqs-xaiot-logo.svg" alt="LEQs xAIoT — Local Environmental Quality Service" />
    </a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav">
      <span></span><span></span><span class="sr-only">เปิดเมนู</span>
    </button>
    <nav id="main-nav" class="main-nav" aria-label="เมนูหลัก">
      <a href="<?= $isHomePage ? '#top' : '../index.php' ?>">หน้าหลัก</a>
      <a href="<?= $isHomePage ? '#schedule' : '../index.php#schedule' ?>">กำหนดการ</a>

      <div class="nav-dropdown">
        <button type="button" class="nav-dropdown-trigger" aria-expanded="false">
          บทเรียนและเครื่องมือ
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="m6 9 6 6 6-6" />
          </svg>
        </button>
        <div class="nav-dropdown-menu">
          <a href="<?= $base ?>pages/materials.php"><span>คลังเอกสาร PDF (5 เล่ม)<small>คู่มือประกอบทั้ง 4 ฐาน</small></span></a>
          <a href="<?= $base ?>pages/assembly.php"><span>คู่มือจัดฐานปฏิบัติการ<small>ขั้นตอนทั้ง 4 ฐาน</small></span></a>
          <a href="<?= $base ?>pages/coding.php"><span>จำลองโค้ดและตรรกะ AIoT<small>ทดลองเงื่อนไขรดน้ำและ AI</small></span></a>
          <a href="<?= $base ?>pages/ar_xr_lab.php" class="nav-item-nextgen nav-item-ar"><span>AR / XR 3D Lab<small>จำลองโรงเรือน 3 มิติ &amp; ท่าทางมือ</small></span><em class="nav-pill-tag nav-tag-cyan">3D AR</em></a>
          <a href="<?= $base ?>pages/ai_deep_learning.php" class="nav-item-nextgen nav-item-ai"><span>AI Deep Learning Vision<small>วิเคราะห์ใบพืช &amp; เทรน TinyML MLP</small></span><em class="nav-pill-tag nav-tag-violet">AI</em></a>
          <a href="<?= $base ?>pages/diagnostics.php"><span>ตรวจระบบเดิม HandySense<small>ภาพภาคสนามและบันทึกตรวจเช็ก</small></span></a>
          <a href="<?= $base ?>pages/project.php"><span>ใบงานออกแบบโครงงาน<small>วางตัวแปรและเซนเซอร์ของกลุ่ม</small></span></a>
          <a href="<?= $base ?>pages/ai_assistant.php"><span>ผู้ช่วยตอบคำถาม (FAQ)<small>ค้นคำตอบเกี่ยวกับกิจกรรม</small></span></a>
        </div>
      </div>

      <div class="nav-dropdown">
        <button type="button" class="nav-dropdown-trigger" aria-expanded="false">
          ระบบประเมินและเกียรติบัตร
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="m6 9 6 6 6-6" />
          </svg>
        </button>
        <div class="nav-dropdown-menu">
          <a href="<?= $base ?>pages/participants.php"><span>รายชื่อ · ยืนยัน PIN · ลงทะเบียน<small>ผู้เข้าอบรม 40 คน &amp; หน้างาน</small></span></a>
          <a href="<?= $base ?>pages/pretest.php"><span>แบบทดสอบก่อนเรียน (Pre-test)<small>10 ข้อ ครอบคลุม 4 ฐาน</small></span></a>
          <a href="<?= $base ?>pages/posttest.php"><span>แบบทดสอบหลังเรียน (Post-test)<small>วัดความก้าวหน้าหลังอบรม</small></span></a>
          <a href="<?= $base ?>pages/evaluation.php"><span>แบบประเมินความพึงพอใจ<small>ไม่ระบุตัวตน (Anonymous)</small></span></a>
          <a href="<?= $base ?>pages/certificate.php"><span>รับเกียรติบัตรออนไลน์<small>ปลดล็อกอัตโนมัติพร้อม QR Verify</small></span></a>
          <a href="<?= $base ?>sys_report.php"><span>รายงานผลการดำเนินงาน<small>สรุปสถิติ Pre/Post &amp; ความพึงพอใจ</small></span></a>
        </div>
      </div>

      <a href="<?= $isHomePage ? '#gallery' : '../index.php#gallery' ?>">ภาพกิจกรรม</a>

      <?php if ($navStudent): ?>
        <a class="nav-student-chip" href="<?= $base ?>pages/participants.php" title="ผู้เข้าอบรมที่ยืนยันตัวตนแล้ว">
          ✓ <?= tr_e($navStudent['student_code']) ?>
        </a>
      <?php endif; ?>

      <a class="nav-cta-pill" href="<?= $base ?>smartfarm/index.php">Omkoi-STI ↗</a>
    </nav>
  </header>

  <nav class="mobile-bottom-nav" aria-label="เมนูหลักด้านล่าง">
    <a class="mobile-bottom-link" href="<?= $isHomePage ? '#top' : '../index.php#top' ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z" />
      </svg>
      <span>หน้าแรก</span>
    </a>
    <a class="mobile-bottom-link" href="<?= $base ?>pages/participants.php">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm11 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
      </svg>
      <span>ลงทะเบียน</span>
    </a>
    <a class="mobile-bottom-guide" href="<?= $base ?>pages/materials.php" aria-label="LEQs xAIoT — คลังเอกสาร PDF">
      <span class="mobile-guide-disc"><strong>LEQs</strong><small>PDF</small></span>
      <span class="mobile-guide-label">เอกสาร</span>
    </a>
    <a class="mobile-bottom-link" href="<?= $base ?>pages/pretest.php">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
      </svg>
      <span>ทดสอบ</span>
    </a>
    <a class="mobile-bottom-link" href="<?= $base ?>pages/certificate.php">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="8" r="5" />
        <path d="M9 13 7 22l5-3 5 3-2-9" />
      </svg>
      <span>เกียรติบัตร</span>
    </a>
  </nav>