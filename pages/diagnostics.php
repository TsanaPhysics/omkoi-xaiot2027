<?php
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/../includes/database/connection.php';

$pageTitle = 'ตรวจทดสอบระบบเดิม HandySense | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/diagnostics.css';

if (empty($_SESSION['diagnostics_csrf'])) {
    $_SESSION['diagnostics_csrf'] = bin2hex(random_bytes(32));
}

$subsystems = [
    'pump_box' => 'ตู้ควบคุมปั๊มน้ำหลัก (MCB / Contactor / Overload)',
    'sub_box' => 'ตู้ควบคุมย่อย (Smart Switch / MY2NJ Relay / Switching PSU)',
    'esp32_board' => 'บอร์ด HandySense ESP32 (HIECUBE 5V / RTC CR1220 / HKE Relay)',
    'ball_valves' => 'ชุดวาล์วไฟฟ้า Motorized Ball Valve BV2012-32',
    'handysense_cloud' => 'ระบบ HandySense Web App / NETPIE 2020 / เซนเซอร์',
];

$statuses = [
    'ok' => 'ปกติ (OK)',
    'warning' => 'เฝ้าระวัง / ต้องปรับตั้ง (Warning)',
    'fault' => 'ชำรุด / ไม่ทำงาน (Fault)',
    'untested' => 'ยังไม่ทดสอบ (Untested)',
];

$errors = [];
$loggedSuccess = isset($_GET['logged']);
$systemMessage = null;
$formValues = [
    'inspector_name' => '',
    'subsystem' => 'esp32_board',
    'test_status' => 'ok',
    'symptoms' => '',
    'action_notes' => '',
    'safety_verified' => true,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loggedSuccess = false;
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['diagnostics_csrf'], $submittedToken)) {
        http_response_code(403);
        $errors[] = 'เซสชันหมดอายุหรือแบบฟอร์มไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วบันทึกอีกครั้ง';
    } else {
        $rawInspector = $_POST['inspector_name'] ?? '';
        $formValues['inspector_name'] = is_string($rawInspector) ? trim($rawInspector) : '';
        if ($formValues['inspector_name'] === '' || mb_strlen($formValues['inspector_name'], 'UTF-8') > 120) {
            $errors[] = 'กรุณากรอกชื่อผู้ตรวจทดสอบ (ไม่เกิน 120 ตัวอักษร)';
        }

        $rawSubsystem = $_POST['subsystem'] ?? '';
        if (!is_string($rawSubsystem) || !array_key_exists($rawSubsystem, $subsystems)) {
            $errors[] = 'กรุณาเลือกระบบย่อยที่ตรวจทดสอบ';
        } else {
            $formValues['subsystem'] = $rawSubsystem;
        }

        $rawStatus = $_POST['test_status'] ?? '';
        if (!is_string($rawStatus) || !array_key_exists($rawStatus, $statuses)) {
            $errors[] = 'กรุณาเลือกสถานะผลการตรวจทดสอบ';
        } else {
            $formValues['test_status'] = $rawStatus;
        }

        $rawSymptoms = $_POST['symptoms'] ?? '';
        $formValues['symptoms'] = is_string($rawSymptoms) ? trim($rawSymptoms) : '';
        if ($formValues['symptoms'] === '' || mb_strlen($formValues['symptoms'], 'UTF-8') > 2000) {
            $errors[] = 'กรุณาระบุอาการหรือผลการตรวจวัดที่พบ (ไม่เกิน 2,000 ตัวอักษร)';
        }

        $rawNotes = $_POST['action_notes'] ?? '';
        $formValues['action_notes'] = is_string($rawNotes) ? trim($rawNotes) : '';
        if (mb_strlen($formValues['action_notes'], 'UTF-8') > 2000) {
            $errors[] = 'บันทึกแนวทางแก้ไขต้องไม่เกิน 2,000 ตัวอักษร';
        }

        $formValues['safety_verified'] = isset($_POST['safety_verified']) && $_POST['safety_verified'] === '1';
        if (!$formValues['safety_verified']) {
            $errors[] = 'กรุณายืนยันว่าได้ปฏิบัติตามมาตรการความปลอดภัยไฟฟ้า AC 220V ก่อนบันทึกผล';
        }

        if ($errors === []) {
            try {
                $pdo = getDatabaseConnection();
                $stmt = $pdo->prepare(
                    'INSERT INTO workshop_diagnostics (inspector_name, subsystem, test_status, symptoms, action_notes, safety_verified)
                     VALUES (:inspector_name, :subsystem, :test_status, :symptoms, :action_notes, :safety_verified)'
                );
                $stmt->execute([
                    'inspector_name' => $formValues['inspector_name'],
                    'subsystem' => $formValues['subsystem'],
                    'test_status' => $formValues['test_status'],
                    'symptoms' => $formValues['symptoms'],
                    'action_notes' => $formValues['action_notes'] === '' ? null : $formValues['action_notes'],
                    'safety_verified' => 1,
                ]);

                $_SESSION['diagnostics_csrf'] = bin2hex(random_bytes(32));
                header('Location: diagnostics.php?logged=1#diagnostic-log', true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log('Diagnostic log could not be saved: ' . $exception->getMessage());
                $systemMessage = 'ไม่สามารถบันทึกผลลงฐานข้อมูลได้ในขณะนี้ กรุณาตรวจสอบการเชื่อมต่อฐานข้อมูลหรือลองใหม่อีกครั้ง';
            }
        }
    }
}

$databaseConfigured = isDatabaseConfigured();
$recentLogs = [];
$statusCounts = ['ok' => 0, 'warning' => 0, 'fault' => 0, 'untested' => 0];

if ($databaseConfigured) {
    try {
        $pdo = getDatabaseConnection();
        $countStmt = $pdo->query('SELECT test_status, COUNT(*) AS cnt FROM workshop_diagnostics GROUP BY test_status');
        foreach ($countStmt->fetchAll() as $row) {
            $key = (string) ($row['test_status'] ?? '');
            if (array_key_exists($key, $statusCounts)) {
                $statusCounts[$key] = (int) $row['cnt'];
            }
        }
        $logStmt = $pdo->query(
            'SELECT id, inspector_name, subsystem, test_status, symptoms, action_notes, safety_verified, created_at
             FROM workshop_diagnostics
             ORDER BY created_at DESC, id DESC
             LIMIT 20'
        );
        $recentLogs = $logStmt->fetchAll();
    } catch (Throwable $exception) {
        error_log('Diagnostic logs could not be loaded: ' . $exception->getMessage());
        if ($systemMessage === null) {
            $systemMessage = 'เชื่อมต่อฐานข้อมูลบันทึกการตรวจทดสอบไม่ได้ชั่วคราว (ยังสามารถดูคู่มือและรายการอุปกรณ์ได้ตามปกติ)';
        }
    }
} elseif ($systemMessage === null && !$loggedSuccess) {
    $systemMessage = 'ระบบฐานข้อมูลบันทึกการตรวจทดสอบยังไม่ได้ตั้งค่า กรุณาติดต่อผู้ดูแลเว็บไซต์';
}

$fieldPhotos = [
    [
        'src' => '../assets/images/field/system-overview.jpg',
        'title' => 'ภาพรวมระบบสมาร์ทฟาร์มเดิมในโรงเรือน',
        'caption' => 'ตำแหน่งติดตั้งตู้ควบคุมหลัก ตู้ควบคุมย่อย และแนวท่อน้ำของโรงเรียนอมก๋อยวิทยาคม',
    ],
    [
        'src' => '../assets/images/field/pump-control-cabinet.jpg',
        'title' => 'ตู้ควบคุมปั๊มน้ำหลัก (Main Pump Cabinet)',
        'caption' => 'ติดตั้งเบรกเกอร์ RMMADE DZ47-63 C32, แมกเนติกคอนแทคเตอร์ Mitsubishi S-T12, Thermal Overload และ CHANG BCH-110',
    ],
    [
        'src' => '../assets/images/field/control-cabinet-detail.jpg',
        'title' => 'รายละเอียดการเดินสายภายในตู้ควบคุม',
        'caption' => 'จุดต่อสายไฟ AC 220V และรางสายไฟ (ใช้ระบุตำแหน่งอุปกรณ์เท่านั้น ไม่ใช่ผังวงจรไฟฟ้า)',
    ],
    [
        'src' => '../assets/images/field/sub-control-relay-box.jpg',
        'title' => 'ตู้ควบคุมย่อยและรีเลย์ (Sub-Control Box)',
        'caption' => 'ชุด Wi-Fi Smart Switch, รีเลย์แบบเสียบขา MY2NJ / HH52P และแหล่งจ่ายไฟสวิตชิ่งตะแกรงเหล็ก',
    ],
    [
        'src' => '../assets/images/field/esp32-handysense-board.jpg',
        'title' => 'บอร์ด HandySense ESP32 (ElecSensor.com)',
        'caption' => 'บอร์ดควบคุมหลักพร้อมโมดูลจ่ายไฟ HIECUBE HE05P15LR 5V 15W, ถ่าน RTC Panasonic CR1220 3V และรีเลย์ HKE HRS4H-S-DC5V 10A',
    ],
    [
        'src' => '../assets/images/field/valve-enclosure.jpg',
        'title' => 'ชุดวาล์วไฟฟ้า Motorized Ball Valve BV2012-32',
        'caption' => 'วาล์วมอเตอร์ไฟฟ้า AC 220V 6W มาตรฐานกันน้ำ IP54 แรงบิด 4 N.m ภายในกล่องป้องกัน',
    ],
];

$inventory = [
    ['01', 'RMMADE DZ47-63 C32', 'ตู้ปั๊มน้ำหลัก', 'MCB 32A AC 230/400V', 'เบรกเกอร์ตัดวงจรหลักป้องกันกระแสเกินและไฟฟ้าลัดวงจร'],
    ['02', 'Mitsubishi S-T12', 'ตู้ปั๊มน้ำหลัก', 'Magnetic Contactor', 'สะพานไฟแม่เหล็กตัด-ต่อกำลังไฟฟ้าให้มอเตอร์ปั๊มน้ำ'],
    ['03', 'Thermal Overload Relay', 'ตู้ปั๊มน้ำหลัก', 'ต่อร่วมกับ S-T12', 'ป้องกันมอเตอร์ปั๊มน้ำไหม้เมื่อกระแสสูงเกินพิกัดหรือใบพัดติดขัด'],
    ['04', 'CHANG BCH-110 10A', 'ตู้ปั๊มน้ำหลัก', 'เบรกเกอร์/สวิตช์ย่อย 10A', 'แยกวงจรควบคุมย่อยออกจากวงจรกำลังหลักของปั๊มน้ำ'],
    ['05', 'Wi-Fi Smart Switch', 'ตู้ควบคุมย่อย', 'AC 220V Wi-Fi Relay', 'สวิตช์ควบคุมระยะไกลผ่านเครือข่าย Wi-Fi สำหรับสั่งงานระบบน้ำ'],
    ['06', 'MY2NJ / HH52P Relay', 'ตู้ควบคุมย่อย', 'Plug-in Control Relay 8-Pin', 'รีเลย์ช่วยตัด-ต่อสัญญาณควบคุมระหว่างบอร์ด/สมาร์ทสวิตช์กับโหลด'],
    ['07', 'ElecSensor.com ESP32 HandySense', 'บอร์ด HandySense', 'ESP32 SoC + Wi-Fi/BLE', 'ไมโครคอนโทรลเลอร์หลักอ่านค่าเซนเซอร์และเชื่อม NETPIE 2020 / HandySense'],
    ['08', 'HIECUBE HE05P15LR', 'บอร์ด HandySense', 'AC-DC 5V 15W Power Module', 'แปลงไฟ AC 220V เป็นไฟตรง 5V เสถียรสำหรับจ่ายให้บอร์ด ESP32 และรีเลย์'],
    ['09', 'Panasonic CR1220 3V', 'บอร์ด HandySense', 'Lithium Coin Cell 3V', 'ถ่านสำรองวงจรนาฬิกาจริง (RTC) รักษาเวลาตั้งรดน้ำเมื่อไฟดับ'],
    ['10', 'HKE HRS4H-S-DC5V 10A', 'บอร์ด HandySense', 'PCB Relay Coil 5VDC / 10A', 'รีเลย์บนบอร์ด HandySense 4 ช่องสำหรับสั่งงานวาล์วหรือปั๊มย่อย'],
    ['11', 'Motorized Ball Valve BV2012-32', 'ระบบท่อน้ำ', 'AC 220V, 6W, IP54, 4 N.m', 'บอลวาล์วมอเตอร์ไฟฟ้าเปิด-ปิดน้ำแต่ละโซนในโรงเรือน'],
    ['12', 'Metal Mesh Switching PSU', 'ตู้ควบคุมย่อย', 'Switching Power Supply', 'แหล่งจ่ายไฟตรงสำหรับวงจรควบคุมและอุปกรณ์เสริมภายในตู้'],
];

$isHomePage = false;
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="diagnostics-page">
  <section class="diag-hero">
    <span class="kicker">Field Hardware Diagnostics · HandySense (NECTEC) · โรงเรียนอมก๋อยวิทยาคม</span>
    <h1>ตรวจทดสอบระบบสมาร์ทฟาร์มเดิม</h1>
    <p>ศูนย์รวมภาพถ่ายภาคสนาม รายการอุปกรณ์ 12 รายการ บันทึกผลการตรวจทดสอบภาคสนาม ตารางวิเคราะห์อาการเสีย และคู่มือใช้งาน HandySense Web App สำหรับบูรณาการในฐานที่ 1 และฐานที่ 3</p>
    <div class="hero-actions">
      <a class="button button-primary" href="#diagnostic-log">บันทึกผลการตรวจทดสอบ <span>→</span></a>
      <a class="button button-ghost" href="#handysense-guide">คู่มือ HandySense Web App</a>
      <button class="button button-ghost" type="button" id="print-diagnostics">พิมพ์รายงานตรวจระบบ</button>
    </div>
  </section>

  <section class="diag-container">
    <!-- 1. High-Voltage Safety Notice -->
    <div class="safety-banner" role="alert">
      <div class="safety-icon" aria-hidden="true">⚡</div>
      <div>
        <strong>คำเตือนความปลอดภัยไฟฟ้าแรงดัน AC 220V (High-Voltage Safety Notice)</strong>
        <p>ตู้ควบคุมปั๊มน้ำหลัก ตู้ควบคุมย่อย โมดูลจ่ายไฟ HIECUBE และวาล์วไฟฟ้า BV2012-32 ใช้ไฟฟ้ากระแสสลับ <b>AC 220V</b> ซึ่งมีอันตรายถึงชีวิต <b>ห้ามนักเรียนหรือผู้ไม่มีคุณสมบัติเปิดตู้ควบคุม วัดแรงดันไฟ หรือถอดเปลี่ยนอุปกรณ์ขณะมีไฟเด็ดขาด</b> ต้องตัดเบรกเกอร์หลัก (OFF) แขวนป้ายเตือน ตรวจวัดว่าไม่มีไฟด้วยเครื่องมือมาตรฐาน และดำเนินการโดยช่างไฟฟ้าหรือวิทยากรผู้รับผิดชอบเท่านั้น <em>ภาพถ่ายในหน้านี้ใช้เพื่อระบุตำแหน่งอุปกรณ์เท่านั้น ไม่ใช่ผังวงจรไฟฟ้า (Wiring Diagram)</em></p>
      </div>
    </div>

    <!-- 2. Field Photos Gallery -->
    <section id="field-gallery" class="diag-section">
      <div class="diag-heading">
        <span class="kicker">01 · Real Field Photos</span>
        <h2>ภาพถ่ายอุปกรณ์ภาคสนามจริง (6 มุมมอง)</h2>
        <p>คลิกที่ภาพเพื่อขยายดูรายละเอียดอุปกรณ์และตำแหน่งติดตั้งจริงภายในโรงเรือนโรงเรียนอมก๋อยวิทยาคม</p>
      </div>
      <div class="photo-grid">
        <?php foreach ($fieldPhotos as $photo): ?>
          <figure class="photo-card">
            <button
              type="button"
              class="photo-trigger"
              data-lightbox-src="<?= htmlspecialchars($photo['src'], ENT_QUOTES, 'UTF-8') ?>"
              data-lightbox-title="<?= htmlspecialchars($photo['title'], ENT_QUOTES, 'UTF-8') ?>"
              data-lightbox-caption="<?= htmlspecialchars($photo['caption'], ENT_QUOTES, 'UTF-8') ?>"
            >
              <img src="<?= htmlspecialchars($photo['src'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($photo['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" />
              <span class="photo-zoom-hint">คลิกขยาย</span>
            </button>
            <figcaption>
              <strong><?= htmlspecialchars($photo['title'], ENT_QUOTES, 'UTF-8') ?></strong>
              <span><?= htmlspecialchars($photo['caption'], ENT_QUOTES, 'UTF-8') ?></span>
            </figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 3. 12-Item Equipment Inventory Table -->
    <section id="inventory" class="diag-section">
      <div class="diag-heading">
        <span class="kicker">02 · Equipment Inventory</span>
        <h2>บัญชีรายการอุปกรณ์ระบบเดิม (12 รายการ)</h2>
        <p>จำแนกตามตู้ควบคุมและระบบย่อย เพื่อใช้ตรวจสอบความพร้อมก่อนเชื่อมโยงกับระบบ GLOBE xAIoT</p>
      </div>
      <div class="table-wrap">
        <table class="diag-table">
          <thead>
            <tr>
              <th>#</th>
              <th>ชื่ออุปกรณ์ / รุ่น</th>
              <th>ตำแหน่งติดตั้ง</th>
              <th>พิกัด / สเปกหลัก</th>
              <th>หน้าที่ในระบบ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($inventory as $item): ?>
              <tr>
                <td><span class="inv-num"><?= $item[0] ?></span></td>
                <td><strong><?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars($item[2], ENT_QUOTES, 'UTF-8') ?></td>
                <td><code><?= htmlspecialchars($item[3], ENT_QUOTES, 'UTF-8') ?></code></td>
                <td><?= htmlspecialchars($item[4], ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 4. Interactive Field Diagnostic & Testing Log Form -->
    <section id="diagnostic-log" class="diag-section">
      <div class="diag-heading">
        <span class="kicker">03 · Interactive Field Diagnostic Log</span>
        <h2>บันทึกผลการตรวจทดสอบภาคสนาม</h2>
        <p>บันทึกสถานะการตรวจเช็กแต่ละระบบย่อยลงฐานข้อมูล เพื่อใช้วางแผนซ่อมบำรุงและติดตามผลการปรับปรุงในวันอบรม</p>
      </div>

      <div class="status-summary" aria-label="สรุปสถานะการตรวจทดสอบ">
        <article class="status-pill status-ok"><span>ปกติ (OK)</span><strong><?= $statusCounts['ok'] ?></strong></article>
        <article class="status-pill status-warning"><span>เฝ้าระวัง (Warning)</span><strong><?= $statusCounts['warning'] ?></strong></article>
        <article class="status-pill status-fault"><span>ชำรุด (Fault)</span><strong><?= $statusCounts['fault'] ?></strong></article>
        <article class="status-pill status-untested"><span>ยังไม่ทดสอบ</span><strong><?= $statusCounts['untested'] ?></strong></article>
      </div>

      <div class="diag-log-grid">
        <div class="diag-card">
          <h3>เพิ่มบันทึกการตรวจทดสอบ</h3>
          <?php if ($loggedSuccess): ?>
            <div class="form-notice success" role="status">บันทึกผลการตรวจทดสอบลงฐานข้อมูลเรียบร้อยแล้ว</div>
          <?php endif; ?>
          <?php if ($systemMessage !== null): ?>
            <div class="form-notice warning" role="alert"><?= htmlspecialchars($systemMessage, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <?php if ($errors !== []): ?>
            <div class="form-notice warning" role="alert">
              <strong>กรุณาตรวจสอบข้อมูล</strong>
              <ul>
                <?php foreach ($errors as $error): ?>
                  <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="diagnostics.php#diagnostic-log" class="diag-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['diagnostics_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
            <label>ชื่อผู้ตรวจทดสอบ / ทีม *
              <input type="text" name="inspector_name" maxlength="120" required placeholder="เช่น ผศ.อรรถกร คำฉัตร / กลุ่มที่ 1" value="<?= htmlspecialchars($formValues['inspector_name'], ENT_QUOTES, 'UTF-8') ?>" />
            </label>
            <label>ระบบย่อยที่ตรวจสอบ *
              <select name="subsystem" required>
                <?php foreach ($subsystems as $subKey => $subLabel): ?>
                  <option value="<?= htmlspecialchars($subKey, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['subsystem'] === $subKey ? 'selected' : '' ?>>
                    <?= htmlspecialchars($subLabel, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>ผลการตรวจทดสอบ *
              <select name="test_status" required>
                <?php foreach ($statuses as $stKey => $stLabel): ?>
                  <option value="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['test_status'] === $stKey ? 'selected' : '' ?>>
                    <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>อาการ / ค่าที่วัดได้ / ผลการสังเกต *
              <textarea name="symptoms" rows="3" maxlength="2000" required placeholder="เช่น วาล์วโซน 1 เปิด-ปิดปกติ, ถ่าน CR1220 แรงดันต่ำกว่า 2.7V ควรเปลี่ยนใหม่"><?= htmlspecialchars($formValues['symptoms'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>
            <label>แนวทางแก้ไข / หมายเหตุ (ไม่บังคับ)
              <textarea name="action_notes" rows="2" maxlength="2000" placeholder="เช่น เปลี่ยนถ่าน CR1220 และตั้งเวลาซิงก์ผ่าน NETPIE ใหม่"><?= htmlspecialchars($formValues['action_notes'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>
            <label class="safety-check">
              <input type="checkbox" name="safety_verified" value="1" required <?= $formValues['safety_verified'] ? 'checked' : '' ?> />
              <span>ยืนยันว่าได้ตรวจสอบความปลอดภัยไฟฟ้า AC 220V และดำเนินการภายใต้การดูแลของผู้มีคุณสมบัติ</span>
            </label>
            <button class="button button-primary" type="submit" <?= !$databaseConfigured ? 'disabled' : '' ?>>บันทึกผลการตรวจทดสอบ <span>→</span></button>
          </form>
        </div>

        <div class="diag-card">
          <h3>ประวัติการตรวจทดสอบล่าสุด (สูงสุด 20 รายการ)</h3>
          <?php if ($recentLogs === []): ?>
            <p class="empty-log">ยังไม่มีบันทึกการตรวจทดสอบในระบบ เริ่มบันทึกผลครั้งแรกได้จากแบบฟอร์มด้านซ้าย</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="diag-table diag-log-table">
                <thead>
                  <tr>
                    <th>เวลา</th>
                    <th>ผู้ตรวจ</th>
                    <th>ระบบย่อย</th>
                    <th>สถานะ</th>
                    <th>ผลการตรวจ / แนวทางแก้ไข</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentLogs as $log): ?>
                    <?php
                    $stKey = (string) ($log['test_status'] ?? 'untested');
                    $subKey = (string) ($log['subsystem'] ?? '');
                    ?>
                    <tr>
                      <td class="nowrap"><?= htmlspecialchars((string) $log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><strong><?= htmlspecialchars((string) $log['inspector_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars($subsystems[$subKey] ?? $subKey, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><span class="badge badge-<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statuses[$stKey] ?? $stKey, ENT_QUOTES, 'UTF-8') ?></span></td>
                      <td>
                        <div><?= htmlspecialchars((string) $log['symptoms'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php if (!empty($log['action_notes'])): ?>
                          <small class="log-note">แก้ไข: <?= htmlspecialchars((string) $log['action_notes'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- 5. Troubleshooting & Maintenance Matrix + Preventive Schedule + 5-Point Checklist -->
    <section id="troubleshooting" class="diag-section">
      <div class="diag-heading">
        <span class="kicker">04 · Troubleshooting &amp; Preventive Maintenance</span>
        <h2>ตารางวิเคราะห์อาการเสีย แผนบำรุงรักษา และเช็กลิสต์ก่อนซ่อม</h2>
      </div>

      <div class="matrix-grid">
        <article class="matrix-card">
          <h3>1. วาล์วไฟฟ้า BV2012-32 (AC 220V 6W IP54)</h3>
          <ul>
            <li><strong>อาการ:</strong> สั่งเปิดแล้วน้ำไม่ไหล หรือวาล์วค้างครึ่งทาง</li>
            <li><strong>สาเหตุพบบ่อย:</strong> ตะกอน/ทรายติดในลูกบอลวาล์ว, น้ำซึมเข้าหัวขับ, แรงดันไฟ AC 220V ไม่ถึงขั้วต่อ</li>
            <li><strong>แนวทางตรวจเช็ก:</strong> ตรวจตำแหน่งตัวชี้เปิด-ปิดบนหัววาล์ว, ฟังเสียงมอเตอร์, ตรวจสายไฟและซีลกันน้ำ IP54 (ตัดไฟก่อนถอดล้าง)</li>
          </ul>
        </article>
        <article class="matrix-card">
          <h3>2. บอร์ด ESP32 / RTC CR1220 / HIECUBE 5V</h3>
          <ul>
            <li><strong>อาการ:</strong> บอร์ดไม่ติด, รีสตาร์ทวนซ้ำ, เวลาตั้งรดน้ำเพี้ยนหลังไฟดับ หรือรีเลย์ HKE ไม่ดัง</li>
            <li><strong>สาเหตุพบบ่อย:</strong> โมดูล HIECUBE HE05P15LR 5V 15W เสื่อม/แรงดันตก, ถ่าน Panasonic CR1220 3V หมด, ขั้วต่อหลวม</li>
            <li><strong>แนวทางตรวจเช็ก:</strong> ตรวจไฟ LED สถานะบนบอร์ด, วัดแรงดันถ่าน CR1220 (ควร ≥ 2.8V), ทดสอบอ่าน Serial ผ่านพอร์ต USB CP2102</li>
          </ul>
        </article>
        <article class="matrix-card">
          <h3>3. Wi-Fi Smart Switch &amp; รีเลย์ MY2NJ / HH52P</h3>
          <ul>
            <li><strong>อาการ:</strong> สั่งผ่านแอปไม่ได้ ออฟไลน์บ่อย หรือรีเลย์มีเสียงแต็กแต่โหลดไม่ทำงาน</li>
            <li><strong>สาเหตุพบบ่อย:</strong> สัญญาณ Wi-Fi 2.4GHz อ่อนในโรงเรือน, หน้าสัมผัสรีเลย์ MY2NJ/HH52P เป็นคราบเขม่า, Switching PSU จ่ายไฟไม่นิ่ง</li>
            <li><strong>แนวทางตรวจเช็ก:</strong> ตรวจไฟสถานะ Wi-Fi, ตรวจความแน่นของฐานเสียบรีเลย์ 8 ขา, สังเกตสีหน้าสัมผัสผ่านฝาใสของรีเลย์</li>
          </ul>
        </article>
        <article class="matrix-card">
          <h3>4. ตู้ปั๊มน้ำหลัก &amp; Thermal Overload</h3>
          <ul>
            <li><strong>อาการ:</strong> ปั๊มน้ำไม่ทำงาน, เบรกเกอร์ทริป หรือ Thermal Overload ตัดวงจร</li>
            <li><strong>สาเหตุพบบ่อย:</strong> ปั๊มเดินตัวเปล่า (Dry Run), ใบพัดติดขัด, กระแสมอเตอร์สูงเกินค่าที่ตั้งบน Overload, คอยล์ S-T12 เสื่อม</li>
            <li><strong>แนวทางตรวจเช็ก:</strong> ตรวจสถานะทริปของ RMMADE DZ47-63 C32, CHANG BCH-110 10A และปุ่ม Reset บน Thermal Overload (ให้ช่างไฟฟ้าตรวจกระแสก่อนรีเซ็ต)</li>
          </ul>
        </article>
      </div>

      <div class="maint-grid">
        <div class="diag-card">
          <h3>แผนบำรุงรักษาเชิงป้องกัน (Preventive Maintenance)</h3>
          <div class="pm-item">
            <span class="pm-badge">รายเดือน</span>
            <p>ทำความสะอาดฝุ่นภายนอกตู้ควบคุม ตรวจซีลยางกันน้ำ ตรวจไส้กรองน้ำก่อนเข้าวาล์ว BV2012-32 และทดสอบเปิด-ปิดทุกโซนผ่าน HandySense</p>
          </div>
          <div class="pm-item">
            <span class="pm-badge">ทุก 6 เดือน</span>
            <p>ตรวจความแน่นของขั้วต่อสายไฟ (ขณะตัดไฟหลัก), สังเกตคราบเขม่าบนรีเลย์ MY2NJ/HH52P และสอบเทียบค่าเซนเซอร์ความชื้นดิน/อุณหภูมิกับชุด GLOBE</p>
          </div>
          <div class="pm-item">
            <span class="pm-badge">รายปี</span>
            <p>ตรวจวัดหรือเปลี่ยนถ่านสำรอง RTC Panasonic CR1220 3V, ตรวจสภาพโมดูลจ่ายไฟ HIECUBE/Switching PSU และสำรองค่าตั้งระบบ NETPIE 2020</p>
          </div>
        </div>

        <div class="diag-card">
          <h3>เช็กลิสต์ 5 จุดก่อนดำเนินการซ่อมบำรุง (Pre-Repair Checklist)</h3>
          <label class="diag-check-item"><input type="checkbox" /> 1. ตัดเบรกเกอร์หลัก (RMMADE DZ47-63 C32 และ CHANG BCH-110) ให้อยู่ในตำแหน่ง OFF และติดป้ายห้ามสับไฟ</label>
          <label class="diag-check-item"><input type="checkbox" /> 2. ตรวจวัดแรงดันไฟฟ้าด้วยมัลติมิเตอร์หรือไขควงวัดไฟเพื่อยืนยันว่าไม่มีไฟ AC 220V ค้างในวงจร</label>
          <label class="diag-check-item"><input type="checkbox" /> 3. ถ่ายภาพสภาพสายไฟและขั้วต่อเดิมเก็บไว้ทุกครั้งก่อนถอดสายหรือเปลี่ยนอุปกรณ์</label>
          <label class="diag-check-item"><input type="checkbox" /> 4. ปิดวาล์วน้ำหลักและระบายแรงดันในท่อก่อนถอดตรวจเช็กบอลวาล์ว BV2012-32</label>
          <label class="diag-check-item"><input type="checkbox" /> 5. สวมอุปกรณ์ป้องกันที่เหมาะสม ตรวจสอบว่ามือและพื้นบริเวณตู้แห้งสนิทก่อนจ่ายไฟทดสอบ</label>
        </div>
      </div>
    </section>

    <!-- 6. HandySense Web App (NECTEC/NSTDA) Quick Guide -->
    <section id="handysense-guide" class="diag-section">
      <div class="diag-heading">
        <span class="kicker">05 · HandySense Web App Quick Guide (NECTEC / NSTDA)</span>
        <h2>คู่มือใช้งาน HandySense Web App และ NETPIE 2020</h2>
        <p>แนวทางเชื่อมต่อและทดสอบบอร์ด HandySense เดิมของโรงเรียนเข้ากับแดชบอร์ดคลาวด์และการแจ้งเตือน</p>
      </div>

      <div class="hs-grid">
        <article class="hs-card">
          <span class="hs-step">STEP 01 · เข้าสู่ระบบ</span>
          <h3>HandySense Dashboard &amp; NETPIE 2020</h3>
          <p>เปิดเว็บแอปที่ <a href="https://dashboard.handysense.io" target="_blank" rel="noopener noreferrer">https://dashboard.handysense.io ↗</a> และเข้าสู่ระบบด้วยบัญชี <strong>NETPIE 2020</strong> ของโรงเรียนเพื่อดูข้อมูลโรงเรือนแบบเรียลไทม์</p>
        </article>
        <article class="hs-card">
          <span class="hs-step">STEP 02 · การ์ดเซนเซอร์ 4 ค่า</span>
          <h3>ติดตามสภาพแวดล้อมโรงเรือน</h3>
          <ul>
            <li>อุณหภูมิอากาศ (<strong>°C</strong>)</li>
            <li>ความชื้นสัมพัทธ์อากาศ (<strong>%</strong>)</li>
            <li>ความชื้นในดิน (<strong>%</strong>)</li>
            <li>ความเข้มแสง (<strong>kLux</strong>)</li>
          </ul>
        </article>
        <article class="hs-card">
          <span class="hs-step">STEP 03 · สวิตช์ควบคุม 4 ช่อง</span>
          <h3>3 โหมดการทำงานของระบบน้ำ</h3>
          <ul>
            <li><strong>Manual ON/OFF:</strong> สั่งเปิด-ปิดแต่ละโซนทันทีเพื่อทดสอบวาล์ว/ปั๊ม</li>
            <li><strong>Timer:</strong> ตั้งเวลาเปิด-ปิดอัตโนมัติได้สูงสุด <strong>3 ช่วงเวลา</strong> ต่อวัน</li>
            <li><strong>Auto (Min/Max):</strong> สั่งทำงานอัตโนมัติตามค่าเกณฑ์ต่ำสุด–สูงสุดของเซนเซอร์</li>
          </ul>
        </article>
        <article class="hs-card">
          <span class="hs-step">STEP 04 · ตั้งค่า USB &amp; แจ้งเตือน</span>
          <h3>USB Serial (CP2102), Line Notify และสมุดบันทึก</h3>
          <ul>
            <li>เชื่อมต่อสาย USB เข้าบอร์ด ESP32 และติดตั้งไดรเวอร์ <code>CP2102 USB to UART Bridge Controller</code> เพื่อตั้งค่า Wi-Fi / Device Key</li>
            <li>ตั้งค่าการแจ้งเตือนผ่าน <strong>Line Notify</strong> เมื่อค่าเซนเซอร์เกินเกณฑ์หรืออุปกรณ์ออฟไลน์</li>
            <li>ใช้เมนู <strong>สมุดบันทึก (Logbook)</strong> จดบันทึกการเพาะปลูกและเปรียบเทียบกับข้อมูล GLOBE</li>
          </ul>
        </article>
      </div>
    </section>
  </section>
</main>

<dialog id="photo-lightbox" class="photo-lightbox" aria-labelledby="lightbox-title">
  <button class="dialog-close" type="button" aria-label="ปิดภาพขยาย">×</button>
  <img id="lightbox-image" src="" alt="" />
  <div class="lightbox-caption">
    <h3 id="lightbox-title"></h3>
    <p id="lightbox-text"></p>
  </div>
</dialog>

<script src="../assets/js/diagnostics.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
