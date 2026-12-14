<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

$pdo = tr_pdo();
$settings = tr_get_settings($pdo);
$onsiteOpen = ($settings['onsite_reg_open'] ?? '1') === '1';

$flashSuccess = null;
$flashError = null;
$newRegCard = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $action = (string) ($_POST['action'] ?? '');
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $flashError = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง';
    } elseif ($action === 'student_login') {
        $res = tr_login_student($pdo, (string) ($_POST['student_code'] ?? ''), (string) ($_POST['pin_code'] ?? ''));
        if ($res['ok']) {
            $flashSuccess = 'ยืนยันตัวตนและเช็กชื่อเรียบร้อยแล้ว ยินดีต้อนรับ ' . tr_display_name($res['student']);
        } else {
            $flashError = $res['error'];
        }
    } elseif ($action === 'onsite_register') {
        $res = tr_register_onsite(
            $pdo,
            (string) ($_POST['prefix'] ?? ''),
            (string) ($_POST['full_name'] ?? ''),
            (string) ($_POST['class_level'] ?? ''),
            (int) ($_POST['group_no'] ?? 1),
            (string) ($_POST['pin_code'] ?? '')
        );
        if ($res['ok']) {
            $newRegCard = [
                'code' => $res['student_code'],
                'pin' => $res['pin_code'],
                'name' => tr_display_name($res['student']),
                'group' => (int) $res['student']['group_no'],
            ];
            $flashSuccess = 'ลงทะเบียนหน้างานสำเร็จ! ระบบออกรหัสประจำตัว ' . $res['student_code'] . ' และเข้าสู่ระบบให้แล้ว กรุณาจดรหัสและ PIN 4 หลักไว้ใช้งานตลอดวัน';
        } else {
            $flashError = $res['error'];
        }
    } elseif ($action === 'student_logout') {
        tr_logout_student();
        $flashSuccess = 'ออกจากระบบผู้เข้าอบรมแล้ว';
    }
}

$student = tr_current_student($pdo);
$search = trim((string) ($_GET['q'] ?? ''));
$groupFilter = (string) ($_GET['group'] ?? 'all');

$participants = [];
$counts = ['total' => 0, 'g1' => 0, 'g2' => 0, 'checked' => 0];
if ($pdo) {
    $counts['total'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants')->fetchColumn();
    $counts['g1'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants WHERE group_no = 1')->fetchColumn();
    $counts['g2'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants WHERE group_no = 2')->fetchColumn();
    $counts['checked'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE status IN ('checked_in','completed')")->fetchColumn();

    $sql = 'SELECT p.id, p.student_code, p.prefix, p.full_name, p.class_level, p.group_no, p.registration_source, p.status,
                   (SELECT COUNT(*) FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'pretest\') AS has_pre,
                   (SELECT COUNT(*) FROM tr_quiz_attempts qa WHERE qa.participant_id = p.id AND qa.quiz_type = \'posttest\') AS has_post,
                   (SELECT cert_no FROM tr_certificates c WHERE c.participant_id = p.id AND c.status = \'approved\' LIMIT 1) AS cert_no
            FROM tr_participants p
            WHERE 1=1';
    $params = [];
    if ($groupFilter === '1' || $groupFilter === '2') {
        $sql .= ' AND p.group_no = :grp';
        $params['grp'] = (int) $groupFilter;
    }
    if ($search !== '') {
        $sql .= ' AND (p.student_code LIKE :s1 OR p.full_name LIKE :s2)';
        $params['s1'] = '%' . $search . '%';
        $params['s2'] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY p.group_no ASC, p.student_code ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $participants = $stmt->fetchAll();
}

$isHomePage = false;
$pageTitle = 'รายชื่อผู้เข้าอบรม · ยืนยัน PIN · ลงทะเบียนหน้างาน | GLOBE xAIoT';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="portal-page">
  <section class="portal-hero">
    <span class="kicker">Participants &amp; Check-in · ระบบผู้เข้าอบรม</span>
    <h1>ตรวจสอบรายชื่อ ยืนยัน PIN 4 หลัก และลงทะเบียนหน้างาน</h1>
    <p>นักเรียนที่มีรายชื่อล่วงหน้า (40 คน) ใช้รหัสประจำตัว + PIN 4 หลักเพื่อเช็กชื่อและเชื่อมผลทดสอบ-เกียรติบัตรอัตโนมัติ สำหรับผู้เข้าร่วมเพิ่มเติมสามารถลงทะเบียนหน้างานได้ทันที</p>
  </section>

  <?php if ($flashSuccess): ?>
    <div class="portal-alert success" role="status"><?= tr_e($flashSuccess) ?></div>
  <?php endif; ?>
  <?php if ($flashError): ?>
    <div class="portal-alert error" role="alert"><?= tr_e($flashError) ?></div>
  <?php endif; ?>

  <?php if ($newRegCard): ?>
    <div class="portal-card" style="background:#ecfdf5;border-color:#10b981;">
      <h2 style="margin-top:0;color:#065f46;">🎫 บัตรประจำตัวผู้เข้าอบรม (กรุณาแคปหน้าจอเก็บไว้)</h2>
      <p style="font-size:16px;margin:8px 0;">
        <strong>รหัสประจำตัว:</strong> <span class="badge-pill badge-green" style="font-size:16px;"><?= tr_e($newRegCard['code']) ?></span>
        &nbsp;·&nbsp;
        <strong>PIN 4 หลัก:</strong> <span class="badge-pill badge-amber" style="font-size:16px;"><?= tr_e($newRegCard['pin']) ?></span>
        &nbsp;·&nbsp;
        <strong>ชื่อ:</strong> <?= tr_e($newRegCard['name']) ?> (กลุ่มที่ <?= $newRegCard['group'] ?>)
      </p>
    </div>
  <?php endif; ?>

  <?php if ($student): ?>
    <?php $prog = $student['progress']; ?>
    <section class="student-banner">
      <div>
        <strong style="font-size:17px;display:block;color:var(--green);">
          ✓ เข้าสู่ระบบแล้ว: <?= tr_e($student['student_code']) ?> · <?= tr_e(tr_display_name($student)) ?> (กลุ่มที่ <?= (int) $student['group_no'] ?> · <?= tr_e($student['class_level']) ?>)
        </strong>
        <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;">
          <span class="badge-pill <?= $prog['has_pretest'] ? 'badge-green' : 'badge-slate' ?>"><?= $prog['has_pretest'] ? '✓ Pre-test (' . $prog['pretest']['score'] . '/' . $prog['pretest']['total_questions'] . ')' : '○ รอทำ Pre-test' ?></span>
          <span class="badge-pill <?= $prog['has_posttest'] ? 'badge-green' : 'badge-slate' ?>"><?= $prog['has_posttest'] ? '✓ Post-test (' . $prog['posttest']['score'] . '/' . $prog['posttest']['total_questions'] . ')' : '○ รอทำ Post-test' ?></span>
          <span class="badge-pill <?= $prog['has_evaluation'] ? 'badge-green' : 'badge-slate' ?>"><?= $prog['has_evaluation'] ? '✓ ประเมินแล้ว' : '○ รอประเมินผล' ?></span>
          <span class="badge-pill <?= !empty($prog['certificate']) ? 'badge-green' : 'badge-amber' ?>"><?= !empty($prog['certificate']) ? '🎓 เกียรติบัตรพร้อมแล้ว' : '🔒 ทำครบ 3 ส่วนเพื่อปลดล็อกเกียรติบัตร' ?></span>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if (!$prog['has_pretest']): ?>
          <a class="button button-primary btn-sm" href="pretest.php">ทำ Pre-test →</a>
        <?php elseif (!$prog['has_posttest']): ?>
          <a class="button button-primary btn-sm" href="posttest.php">ทำ Post-test →</a>
        <?php elseif (!$prog['has_evaluation']): ?>
          <a class="button button-primary btn-sm" href="evaluation.php">ทำแบบประเมิน →</a>
        <?php else: ?>
          <a class="button button-primary btn-sm" href="certificate.php">รับเกียรติบัตร 🎓</a>
        <?php endif; ?>
        <form method="post" style="margin:0;">
          <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
          <input type="hidden" name="action" value="student_logout" />
          <button type="submit" class="button button-ghost btn-sm">สลับผู้ใช้งาน</button>
        </form>
      </div>
    </section>
  <?php else: ?>
    <div class="portal-grid-2">
      <section class="portal-card">
        <span class="kicker">สำหรับผู้มีรายชื่อล่วงหน้า (40 คน)</span>
        <h2 style="margin:6px 0 12px;">ยืนยันตัวตนด้วยรหัส + PIN 4 หลัก</h2>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
          <input type="hidden" name="action" value="student_login" />
          <div class="portal-form-row">
            <div class="portal-field">
              <label for="login-code">รหัสผู้เข้าอบรม</label>
              <input id="login-code" name="student_code" type="text" required placeholder="เช่น OM01" autocomplete="off" />
            </div>
            <div class="portal-field">
              <label for="login-pin">รหัส PIN 4 หลัก</label>
              <input id="login-pin" name="pin_code" type="password" inputmode="numeric" maxlength="10" required placeholder="เช่น 1234" />
            </div>
          </div>
          <button type="submit" class="button button-primary btn-sm">ยืนยันตัวตนและเช็กชื่อ →</button>
        </form>
      </section>

      <section class="portal-card">
        <span class="kicker">On-site Walk-in Registration</span>
        <h2 style="margin:6px 0 12px;">ลงทะเบียนเพิ่มหน้างาน</h2>
        <?php if (!$onsiteOpen): ?>
          <div class="portal-alert warning">ระบบปิดรับลงทะเบียนเพิ่มหน้างานชั่วคราว กรุณาติดต่อวิทยากรประจำจุดลงทะเบียน</div>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
            <input type="hidden" name="action" value="onsite_register" />
            <div class="portal-form-row">
              <div class="portal-field">
                <label for="reg-prefix">คำนำหน้า</label>
                <select id="reg-prefix" name="prefix">
                  <option value="นาย">นาย</option>
                  <option value="นางสาว">นางสาว</option>
                  <option value="ด.ช.">ด.ช.</option>
                  <option value="ด.ญ.">ด.ญ.</option>
                  <option value="">ไม่ระบุ</option>
                </select>
              </div>
              <div class="portal-field">
                <label for="reg-name">ชื่อ-นามสกุล *</label>
                <input id="reg-name" name="full_name" type="text" required maxlength="140" placeholder="เช่น สมชาย ใจดี" />
              </div>
            </div>
            <div class="portal-form-row">
              <div class="portal-field">
                <label for="reg-class">ระดับชั้น</label>
                <input id="reg-class" name="class_level" type="text" value="ม.4" placeholder="เช่น ม.4/1" />
              </div>
              <div class="portal-field">
                <label for="reg-group">กลุ่มหมุนเวียนฐาน</label>
                <select id="reg-group" name="group_no">
                  <option value="1">กลุ่มที่ 1 (เริ่มฐาน 1 &amp; 3)</option>
                  <option value="2">กลุ่มที่ 2 (เริ่มฐาน 2 &amp; 4)</option>
                </select>
              </div>
              <div class="portal-field">
                <label for="reg-pin">ตั้ง PIN 4 หลัก *</label>
                <input id="reg-pin" name="pin_code" type="text" inputmode="numeric" pattern="\d{4}" maxlength="4" required placeholder="ตัวเลข 4 หลัก" />
              </div>
            </div>
            <button type="submit" class="button button-primary btn-sm">ลงทะเบียนและรับรหัสทันที →</button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>

  <section class="portal-card">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;">
      <div>
        <h2 style="margin:0;">ประกาศรายชื่อผู้เข้าอบรม (<?= $counts['total'] ?> คน)</h2>
        <p style="margin:4px 0 0;font-size:13.5px;color:rgba(22,53,43,.7);">
          กลุ่มที่ 1: <?= $counts['g1'] ?> คน · กลุ่มที่ 2: <?= $counts['g2'] ?> คน · เช็กชื่อแล้ว: <?= $counts['checked'] ?> คน
        </p>
      </div>
      <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="text" name="q" value="<?= tr_e($search) ?>" placeholder="ค้นหาชื่อหรือรหัส OM..." style="padding:8px 12px;border:1px solid rgba(22,53,43,.2);border-radius:10px;" />
        <select name="group" style="padding:8px 12px;border:1px solid rgba(22,53,43,.2);border-radius:10px;">
          <option value="all" <?= $groupFilter === 'all' ? 'selected' : '' ?>>ทุกกลุ่ม</option>
          <option value="1" <?= $groupFilter === '1' ? 'selected' : '' ?>>กลุ่มที่ 1</option>
          <option value="2" <?= $groupFilter === '2' ? 'selected' : '' ?>>กลุ่มที่ 2</option>
        </select>
        <button type="submit" class="button button-ghost btn-sm">ค้นหา</button>
      </form>
    </div>

    <?php if ($participants === []): ?>
      <div class="portal-alert info">ยังไม่มีรายชื่อผู้เข้าอบรมในระบบ — ผู้ดูแลสามารถนำเข้ารายชื่อ 40 คน (CSV) ได้ที่ <a href="../admin/participants.php" style="text-decoration:underline;font-weight:700;">ระบบหลังบ้าน</a> หรือผู้เข้าอบรมสามารถลงทะเบียนเพิ่มหน้างานด้านบนได้ทันที</div>
    <?php else: ?>
      <div class="portal-table-wrap">
        <table class="portal-table">
          <thead>
            <tr>
              <th>รหัส</th>
              <th>ชื่อ-นามสกุล</th>
              <th>ระดับชั้น</th>
              <th>กลุ่ม</th>
              <th>ที่มา</th>
              <th>สถานะ</th>
              <th>ความคืบหน้า</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($participants as $p): ?>
              <tr>
                <td><strong><?= tr_e($p['student_code']) ?></strong></td>
                <td><?= tr_e(tr_display_name($p)) ?></td>
                <td><?= tr_e($p['class_level']) ?></td>
                <td><span class="badge-pill <?= (int) $p['group_no'] === 1 ? 'badge-green' : 'badge-blue' ?>">กลุ่ม <?= (int) $p['group_no'] ?></span></td>
                <td><?= $p['registration_source'] === 'onsite' ? '<span class="badge-pill badge-amber">หน้างาน</span>' : '<span class="badge-pill badge-slate">รายชื่อหลัก</span>' ?></td>
                <td>
                  <?php if ($p['status'] === 'completed'): ?>
                    <span class="badge-pill badge-green">จบครบเงื่อนไข</span>
                  <?php elseif ($p['status'] === 'checked_in'): ?>
                    <span class="badge-pill badge-blue">เช็กชื่อแล้ว</span>
                  <?php else: ?>
                    <span class="badge-pill badge-slate">รอเช็กชื่อ</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?= ((int) $p['has_pre'] > 0) ? '<span class="badge-pill badge-green">Pre ✓</span>' : '<span class="badge-pill badge-slate">Pre</span>' ?>
                  <?= ((int) $p['has_post'] > 0) ? '<span class="badge-pill badge-green">Post ✓</span>' : '<span class="badge-pill badge-slate">Post</span>' ?>
                  <?= !empty($p['cert_no']) ? '<span class="badge-pill badge-green">🎓</span>' : '' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
