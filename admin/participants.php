<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';
require_once __DIR__ . '/_layout.php';

$admin = tr_require_admin();
$pdo = tr_pdo();
$flash = null;
$error = null;

// Export CSV with PINs (for printing name badges)
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $pdo) {
    $rows = $pdo->query(
        'SELECT p.student_code, p.pin_code, p.prefix, p.full_name, p.class_level, p.group_no, p.registration_source, p.status,
                (SELECT score FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'pretest\' LIMIT 1) AS pre_score,
                (SELECT score FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'posttest\' LIMIT 1) AS post_score,
                (SELECT cert_no FROM tr_certificates c WHERE c.participant_id = p.id AND c.status = \'approved\' LIMIT 1) AS cert_no
         FROM tr_participants p
         ORDER BY p.group_no ASC, p.student_code ASC'
    )->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="omkoi_participants_pin_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['student_code', 'pin_code', 'prefix', 'full_name', 'class_level', 'group_no', 'source', 'status', 'pre_score', 'post_score', 'cert_no']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['student_code'], $r['pin_code'], $r['prefix'], $r['full_name'],
            $r['class_level'], $r['group_no'], $r['registration_source'], $r['status'],
            $r['pre_score'], $r['post_score'], $r['cert_no'],
        ]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'import_csv') {
            $rawCsv = '';
            if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
                $rawCsv = (string) file_get_contents($_FILES['csv_file']['tmp_name']);
            } else {
                $rawCsv = (string) ($_POST['csv_text'] ?? '');
            }
            $rawCsv = preg_replace('/^\xEF\xBB\xBF/', '', trim($rawCsv));

            if ($rawCsv === '') {
                $error = 'กรุณาอัปโหลดไฟล์ CSV หรือวางรายชื่อในช่องข้อความ';
            } else {
                $lines = preg_split('/\r\n|\r|\n/', $rawCsv);
                $imported = 0;
                $stmt = $pdo->prepare(
                    "INSERT INTO tr_participants (student_code, pin_code, prefix, full_name, class_level, group_no, registration_source, status)
                     VALUES (:code, :pin, :prefix, :name, :cls, :grp, 'imported', 'registered')
                     ON DUPLICATE KEY UPDATE prefix = VALUES(prefix), full_name = VALUES(full_name), class_level = VALUES(class_level), group_no = VALUES(group_no)"
                );
                foreach ($lines as $idx => $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    $cols = str_getcsv($line);
                    if ($idx === 0 && isset($cols[0]) && stripos($cols[0], 'student') !== false) {
                        continue; // skip header
                    }
                    // Supported formats:
                    // 6 cols: code, pin, prefix, full_name, class_level, group_no
                    // or 3 cols: prefix, full_name, class_level
                    if (count($cols) >= 4) {
                        $code = strtoupper(trim($cols[0]));
                        $pin = trim($cols[1]);
                        $prefix = trim($cols[2]);
                        $name = trim($cols[3]);
                        $cls = trim($cols[4] ?? 'ม.ปลาย');
                        $grp = in_array((int) ($cols[5] ?? 1), [1, 2], true) ? (int) $cols[5] : (($imported < 20) ? 1 : 2);
                    } else {
                        $code = '';
                        $pin = '';
                        $prefix = trim($cols[0] ?? '');
                        $name = trim($cols[1] ?? $cols[0] ?? '');
                        $cls = trim($cols[2] ?? 'ม.ปลาย');
                        $grp = ($imported < 20) ? 1 : 2;
                    }
                    if ($name === '') continue;
                    if ($code === '') $code = tr_generate_next_student_code($pdo);
                    if (!preg_match('/^\d{4}$/', $pin)) $pin = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                    $stmt->execute([
                        'code' => $code, 'pin' => $pin, 'prefix' => $prefix,
                        'name' => $name, 'cls' => $cls !== '' ? $cls : 'ม.ปลาย', 'grp' => $grp,
                    ]);
                    $imported++;
                }
                $flash = "นำเข้ารายชื่อสำเร็จ {$imported} รายการ (สามารถกดปุ่ม Export CSV พร้อม PIN เพื่อพิมพ์ป้ายชื่อได้เลย)";
            }
        } elseif ($action === 'seed_demo_40') {
            $stmt = $pdo->prepare(
                "INSERT IGNORE INTO tr_participants (student_code, pin_code, prefix, full_name, class_level, group_no, registration_source, status)
                 VALUES (:code, :pin, :prefix, :name, :cls, :grp, 'imported', 'registered')"
            );
            $added = 0;
            for ($i = 1; $i <= 40; $i++) {
                $code = sprintf('OM%02d', $i);
                $pin = sprintf('%04d', 2500 + $i);
                $prefix = ($i % 2 === 0) ? 'นางสาว' : 'นาย';
                $grp = ($i <= 20) ? 1 : 2;
                $stmt->execute([
                    'code' => $code, 'pin' => $pin, 'prefix' => $prefix,
                    'name' => "นักเรียนทดสอบ อมก๋อย {$i}",
                    'cls' => ($i <= 20) ? 'ม.4/1' : 'ม.5/1',
                    'grp' => $grp,
                ]);
                $added += $stmt->rowCount();
            }
            $flash = "สร้างรายชื่อตัวอย่างครบ 40 คนแล้ว (เพิ่มใหม่ {$added} คน · PIN ตัวอย่างคือ 2501–2540)";
        } elseif ($action === 'add_one') {
            $name = trim((string) ($_POST['full_name'] ?? ''));
            $prefix = trim((string) ($_POST['prefix'] ?? ''));
            $cls = trim((string) ($_POST['class_level'] ?? 'ม.ปลาย'));
            $grp = in_array((int) ($_POST['group_no'] ?? 1), [1, 2], true) ? (int) $_POST['group_no'] : 1;
            $code = strtoupper(trim((string) ($_POST['student_code'] ?? '')));
            $pin = trim((string) ($_POST['pin_code'] ?? ''));
            if ($name === '') {
                $error = 'กรุณากรอกชื่อ-นามสกุล';
            } else {
                if ($code === '') $code = tr_generate_next_student_code($pdo);
                if (!preg_match('/^\d{4}$/', $pin)) $pin = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                $pdo->prepare(
                    "INSERT INTO tr_participants (student_code, pin_code, prefix, full_name, class_level, group_no, registration_source, status)
                     VALUES (:c, :p, :pr, :n, :cl, :g, 'imported', 'registered')"
                )->execute(['c' => $code, 'p' => $pin, 'pr' => $prefix, 'n' => $name, 'cl' => $cls, 'g' => $grp]);
                $flash = "เพิ่มผู้เข้าอบรม {$code} (PIN: {$pin}) เรียบร้อยแล้ว";
            }
        } elseif ($action === 'reset_quiz') {
            $pid = (int) ($_POST['participant_id'] ?? 0);
            $qtype = (string) ($_POST['quiz_type'] ?? '');
            if ($pid > 0 && in_array($qtype, ['pretest', 'posttest'], true)) {
                $pdo->prepare('DELETE FROM tr_quiz_attempts WHERE participant_id = ? AND quiz_type = ?')->execute([$pid, $qtype]);
                $flash = 'รีเซ็ตผลสอบ ' . strtoupper($qtype) . ' เรียบร้อยแล้ว นักเรียนสามารถทำใหม่ได้ทันที';
            }
        } elseif ($action === 'force_cert') {
            $pid = (int) ($_POST['participant_id'] ?? 0);
            if ($pid > 0) {
                $c = tr_check_and_issue_certificate($pdo, $pid, (int) $admin['id'], true);
                if ($c) {
                    $flash = 'ออกเกียรติบัตรเลขที่ ' . $c['cert_no'] . ' ให้เรียบร้อยแล้ว';
                }
            }
        } elseif ($action === 'delete_participant') {
            $pid = (int) ($_POST['participant_id'] ?? 0);
            if ($pid > 0) {
                $pdo->prepare('DELETE FROM tr_participants WHERE id = ?')->execute([$pid]);
                $flash = 'ลบรายชื่อผู้เข้าอบรมแล้ว';
            }
        }
    }
}

$participants = $pdo ? $pdo->query(
    'SELECT p.*,
            (SELECT score FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'pretest\' LIMIT 1) AS pre_score,
            (SELECT score FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'posttest\' LIMIT 1) AS post_score,
            (SELECT cert_no FROM tr_certificates c WHERE c.participant_id = p.id AND c.status = \'approved\' LIMIT 1) AS cert_no
     FROM tr_participants p
     ORDER BY p.group_no ASC, p.student_code ASC'
)->fetchAll() : [];

tr_admin_header('จัดการผู้เข้าอบรม', 'participants', $admin);
?>

<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;">
  <div>
    <h1 style="margin:0;">👥 จัดการผู้เข้าอบรม (<?= count($participants) ?> คน)</h1>
    <p style="margin:4px 0 0;color:rgba(22,53,43,.7);">นำเข้ารายชื่อ 40 คนจาก CSV, ดูรหัส PIN 4 หลักสำหรับพิมพ์ป้ายชื่อ, รีเซ็ตผลสอบ และส่งออกข้อมูล</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a class="button button-primary btn-sm" href="participants.php?export=csv">⬇ Export CSV พร้อม PIN</a>
    <form method="post" style="margin:0;" onsubmit="return confirm('สร้างรายชื่อตัวอย่าง OM01–OM40 (PIN 2501–2540) สำหรับทดสอบหรือไม่?');">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <input type="hidden" name="action" value="seed_demo_40" />
      <button type="submit" class="button button-ghost btn-sm">✨ สร้างตัวอย่าง 40 คน (Demo)</button>
    </form>
  </div>
</div>

<?php if ($flash): ?><div class="portal-alert success"><?= tr_e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="portal-alert error"><?= tr_e($error) ?></div><?php endif; ?>

<div class="portal-grid-2">
  <section class="portal-card">
    <h2 style="margin-top:0;">📥 นำเข้ารายชื่อ 40 คน (CSV)</h2>
    <p style="font-size:13px;color:rgba(22,53,43,.72);margin-top:0;">
      รูปแบบคอลัมน์: <code>student_code,pin_code,prefix,full_name,class_level,group_no</code><br />
      (หากเว้นว่าง <code>student_code</code> หรือ <code>pin_code</code> ระบบจะรันเลข OM และสุ่ม PIN 4 หลักให้อัตโนมัติ)
    </p>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <input type="hidden" name="action" value="import_csv" />
      <div class="portal-field" style="margin-bottom:10px;">
        <label for="csv-file">อัปโหลดไฟล์ .csv (UTF-8)</label>
        <input id="csv-file" type="file" name="csv_file" accept=".csv,text/csv" />
      </div>
      <div class="portal-field" style="margin-bottom:12px;">
        <label for="csv-text">หรือวางข้อความ CSV ที่นี่</label>
        <textarea id="csv-text" name="csv_text" rows="4" placeholder="OM01,2501,นาย,สมชาย ใจดี,ม.4/1,1&#10;OM02,2502,นางสาว,สมหญิง รักเรียน,ม.4/1,1"></textarea>
      </div>
      <button type="submit" class="button button-primary btn-sm">นำเข้ารายชื่อ →</button>
    </form>
  </section>

  <section class="portal-card">
    <h2 style="margin-top:0;">➕ เพิ่มผู้เข้าอบรมรายบุคคล</h2>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <input type="hidden" name="action" value="add_one" />
      <div class="portal-form-row">
        <div class="portal-field">
          <label>รหัส (เว้นว่าง=รันอัตโนมัติ)</label>
          <input name="student_code" type="text" placeholder="เช่น OM41" />
        </div>
        <div class="portal-field">
          <label>PIN 4 หลัก (เว้นว่าง=สุ่ม)</label>
          <input name="pin_code" type="text" maxlength="4" placeholder="4 หลัก" />
        </div>
      </div>
      <div class="portal-form-row">
        <div class="portal-field">
          <label>คำนำหน้า</label>
          <select name="prefix">
            <option value="นาย">นาย</option>
            <option value="นางสาว">นางสาว</option>
            <option value="ด.ช.">ด.ช.</option>
            <option value="ด.ญ.">ด.ญ.</option>
            <option value="">ไม่ระบุ</option>
          </select>
        </div>
        <div class="portal-field">
          <label>ชื่อ-นามสกุล *</label>
          <input name="full_name" type="text" required placeholder="ชื่อ-นามสกุล" />
        </div>
      </div>
      <div class="portal-form-row">
        <div class="portal-field">
          <label>ระดับชั้น</label>
          <input name="class_level" type="text" value="ม.4/1" />
        </div>
        <div class="portal-field">
          <label>กลุ่ม</label>
          <select name="group_no">
            <option value="1">กลุ่มที่ 1</option>
            <option value="2">กลุ่มที่ 2</option>
          </select>
        </div>
      </div>
      <button type="submit" class="button button-primary btn-sm">เพิ่มรายชื่อ</button>
    </form>
  </section>
</div>

<section class="portal-card">
  <h2 style="margin-top:0;">รายชื่อผู้เข้าอบรมทั้งหมด (แสดง PIN เฉพาะผู้ดูแล)</h2>
  <div class="portal-table-wrap">
    <table class="portal-table">
      <thead>
        <tr>
          <th>รหัส</th>
          <th>PIN</th>
          <th>ชื่อ-นามสกุล</th>
          <th>ชั้น / กลุ่ม</th>
          <th>ที่มา</th>
          <th>Pre</th>
          <th>Post</th>
          <th>เกียรติบัตร</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($participants as $p): ?>
          <tr>
            <td><strong><?= tr_e($p['student_code']) ?></strong></td>
            <td><code style="background:#fef3c7;padding:2px 7px;border-radius:6px;font-weight:700;"><?= tr_e($p['pin_code']) ?></code></td>
            <td><?= tr_e(tr_display_name($p)) ?></td>
            <td><?= tr_e($p['class_level']) ?> · <span class="badge-pill <?= (int) $p['group_no'] === 1 ? 'badge-green' : 'badge-blue' ?>">ก.<?= (int) $p['group_no'] ?></span></td>
            <td><?= $p['registration_source'] === 'onsite' ? '<span class="badge-pill badge-amber">หน้างาน</span>' : '<span class="badge-pill badge-slate">หลัก</span>' ?></td>
            <td><?= $p['pre_score'] !== null ? '<strong>' . (int) $p['pre_score'] . '/10</strong>' : '-' ?></td>
            <td><?= $p['post_score'] !== null ? '<strong>' . (int) $p['post_score'] . '/10</strong>' : '-' ?></td>
            <td><?= !empty($p['cert_no']) ? '<span class="badge-pill badge-green">' . tr_e($p['cert_no']) . '</span>' : '<span class="badge-pill badge-slate">รอครบเงื่อนไข</span>' ?></td>
            <td style="white-space:nowrap;">
              <?php if ($p['pre_score'] !== null): ?>
                <form method="post" style="display:inline;" onsubmit="return confirm('รีเซ็ต Pre-test ของ <?= tr_e($p['student_code']) ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="reset_quiz" />
                  <input type="hidden" name="participant_id" value="<?= (int) $p['id'] ?>" />
                  <input type="hidden" name="quiz_type" value="pretest" />
                  <button type="submit" class="button button-ghost btn-sm" style="min-height:28px;padding:0 8px;font-size:11.5px;">รีเซ็ต Pre</button>
                </form>
              <?php endif; ?>
              <?php if (empty($p['cert_no'])): ?>
                <form method="post" style="display:inline;" onsubmit="return confirm('อนุมัติออกเกียรติบัตรให้ <?= tr_e($p['student_code']) ?> ทันที?');">
                  <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
                  <input type="hidden" name="action" value="force_cert" />
                  <input type="hidden" name="participant_id" value="<?= (int) $p['id'] ?>" />
                  <button type="submit" class="button button-ghost btn-sm" style="min-height:28px;padding:0 8px;font-size:11.5px;">ออกใบรับรอง</button>
                </form>
              <?php endif; ?>
              <form method="post" style="display:inline;" onsubmit="return confirm('ลบรายชื่อ <?= tr_e($p['student_code']) ?>?');">
                <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
                <input type="hidden" name="action" value="delete_participant" />
                <input type="hidden" name="participant_id" value="<?= (int) $p['id'] ?>" />
                <button type="submit" class="button button-ghost btn-sm" style="min-height:28px;padding:0 8px;font-size:11.5px;color:#b91c1c;">ลบ</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php tr_admin_footer(); ?>
