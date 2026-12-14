<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';
require_once __DIR__ . '/_layout.php';

$admin = tr_require_admin();
$pdo = tr_pdo();
$flash = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'upload_gallery') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $caption = trim((string) ($_POST['caption'] ?? ''));
            $stationNo = (int) ($_POST['station_no'] ?? 0);

            if ($title === '' || empty($_FILES['photo']['tmp_name']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) {
                $error = 'กรุณากรอกชื่อภาพและเลือกไฟล์รูปภาพ (JPG/PNG/WEBP)';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($_FILES['photo']['tmp_name']);
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extMap[$mime])) {
                    $error = 'รองรับเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP เท่านั้น';
                } elseif ((int) $_FILES['photo']['size'] > 8 * 1024 * 1024) {
                    $error = 'ขนาดไฟล์ภาพต้องไม่เกิน 8 MB';
                } else {
                    $fname = 'gal_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
                    $relPath = 'storage/uploads/gallery/' . $fname;
                    $dest = __DIR__ . '/../' . $relPath;
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                        $pdo->prepare(
                            'INSERT INTO tr_gallery (title, caption, file_path, station_no, sort_order, is_published)
                             VALUES (?, ?, ?, ?, 10, 1)'
                        )->execute([$title, $caption, $relPath, $stationNo]);
                        $flash = 'อัปโหลดภาพกิจกรรมเรียบร้อยแล้ว';
                    } else {
                        $error = 'ไม่สามารถบันทึกไฟล์ภาพลง storage/uploads/gallery/ ได้';
                    }
                }
            }
        } elseif ($action === 'upload_material') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $stationNo = (int) ($_POST['station_no'] ?? 0);

            if ($title === '' || empty($_FILES['doc_file']['tmp_name']) || !is_uploaded_file($_FILES['doc_file']['tmp_name'])) {
                $error = 'กรุณากรอกชื่อเอกสารและเลือกไฟล์ PDF';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($_FILES['doc_file']['tmp_name']);
                if ($mime !== 'application/pdf') {
                    $error = 'รองรับเฉพาะไฟล์เอกสาร PDF เท่านั้น';
                } elseif ((int) $_FILES['doc_file']['size'] > 25 * 1024 * 1024) {
                    $error = 'ขนาดไฟล์ PDF ต้องไม่เกิน 25 MB';
                } else {
                    $fname = 'mat_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
                    $relPath = 'storage/uploads/materials/' . $fname;
                    $dest = __DIR__ . '/../' . $relPath;
                    if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $dest)) {
                        $pdo->prepare(
                            'INSERT INTO tr_materials (station_no, title, description, category, file_path, sort_order, is_published)
                             VALUES (?, ?, ?, \'pdf\', ?, 10, 1)'
                        )->execute([$stationNo, $title, $desc, $relPath]);
                        $flash = 'อัปโหลดเอกสาร PDF เรียบร้อยแล้ว';
                    } else {
                        $error = 'ไม่สามารถบันทึกไฟล์ PDF ลง storage/uploads/materials/ ได้';
                    }
                }
            }
        } elseif ($action === 'delete_gallery') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM tr_gallery WHERE id = ?')->execute([$id]);
                $flash = 'ลบภาพออกจากแกลเลอรีแล้ว';
            }
        } elseif ($action === 'delete_material') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM tr_materials WHERE id = ?')->execute([$id]);
                $flash = 'ลบเอกสารออกจากคลังแล้ว';
            }
        } elseif ($action === 'save_settings') {
            $keys = ['event_title', 'event_date_th', 'event_venue', 'director_name', 'director_title', 'leqs_signer_name', 'leqs_signer_title'];
            foreach ($keys as $k) {
                if (isset($_POST[$k]) && is_string($_POST[$k])) {
                    tr_set_setting($pdo, $k, trim($_POST[$k]));
                }
            }
            $flash = 'บันทึกข้อมูลโครงการและผู้ลงนามเกียรติบัตรเรียบร้อยแล้ว';
        }
    }
}

$settings = tr_get_settings($pdo);
$materials = $pdo ? $pdo->query('SELECT * FROM tr_materials ORDER BY station_no ASC, sort_order ASC, id ASC')->fetchAll() : [];
$gallery = $pdo ? $pdo->query('SELECT * FROM tr_gallery ORDER BY sort_order ASC, id DESC')->fetchAll() : [];

tr_admin_header('จัดการสื่อ แกลเลอรี และตั้งค่า', 'content', $admin);
?>

<h1 style="margin:0 0 18px;">📁 จัดการเอกสาร PDF · แกลเลอรีภาพกิจกรรม · ตั้งค่าเกียรติบัตร</h1>

<?php if ($flash): ?><div class="portal-alert success"><?= tr_e($flash) ?></div><?php endif; ?>
<?php if ($error): ?><div class="portal-alert error"><?= tr_e($error) ?></div><?php endif; ?>

<div class="portal-grid-2">
  <section class="portal-card">
    <h2 style="margin-top:0;">📄 อัปโหลดเอกสารประกอบ (PDF)</h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <input type="hidden" name="action" value="upload_material" />
      <div class="portal-field" style="margin-bottom:10px;">
        <label>ชื่อเอกสาร *</label>
        <input name="title" type="text" required placeholder="เช่น คู่มือการสอบเทียบเซนเซอร์" />
      </div>
      <div class="portal-field" style="margin-bottom:10px;">
        <label>คำอธิบายสั้น</label>
        <input name="description" type="text" placeholder="รายละเอียดเอกสาร" />
      </div>
      <div class="portal-form-row">
        <div class="portal-field">
          <label>ฐานปฏิบัติการ</label>
          <select name="station_no">
            <option value="0">ภาพรวม</option>
            <option value="1">ฐานที่ 1</option>
            <option value="2">ฐานที่ 2</option>
            <option value="3">ฐานที่ 3</option>
            <option value="4">ฐานที่ 4</option>
          </select>
        </div>
        <div class="portal-field">
          <label>ไฟล์ PDF (ไม่เกิน 25MB) *</label>
          <input name="doc_file" type="file" accept="application/pdf" required />
        </div>
      </div>
      <button type="submit" class="button button-primary btn-sm">อัปโหลดเอกสาร →</button>
    </form>
  </section>

  <section class="portal-card">
    <h2 style="margin-top:0;">📷 อัปโหลดภาพกิจกรรมวันอบรม</h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <input type="hidden" name="action" value="upload_gallery" />
      <div class="portal-field" style="margin-bottom:10px;">
        <label>หัวข้อภาพ *</label>
        <input name="title" type="text" required placeholder="เช่น กลุ่มที่ 1 ฝึกต่อเซนเซอร์ความชื้นดิน" />
      </div>
      <div class="portal-field" style="margin-bottom:10px;">
        <label>คำบรรยายใต้ภาพ</label>
        <input name="caption" type="text" placeholder="บรรยากาศการอบรมช่วงเช้า..." />
      </div>
      <div class="portal-form-row">
        <div class="portal-field">
          <label>ฐานที่เกี่ยวข้อง</label>
          <select name="station_no">
            <option value="0">บรรยากาศรวม</option>
            <option value="1">ฐานที่ 1</option>
            <option value="2">ฐานที่ 2</option>
            <option value="3">ฐานที่ 3</option>
            <option value="4">ฐานที่ 4</option>
          </select>
        </div>
        <div class="portal-field">
          <label>ไฟล์ภาพ (JPG/PNG/WEBP ≤ 8MB) *</label>
          <input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required />
        </div>
      </div>
      <button type="submit" class="button button-primary btn-sm">อัปโหลดภาพกิจกรรม →</button>
    </form>
  </section>
</div>

<section class="portal-card">
  <h2 style="margin-top:0;">📚 รายการเอกสารในคลัง (<?= count($materials) ?> ไฟล์)</h2>
  <div class="portal-table-wrap">
    <table class="portal-table">
      <thead><tr><th>ฐาน</th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th>ดาวน์โหลด</th><th>จัดการ</th></tr></thead>
      <tbody>
        <?php foreach ($materials as $m): ?>
          <tr>
            <td>ฐาน <?= (int) $m['station_no'] ?></td>
            <td><strong><?= tr_e($m['title']) ?></strong></td>
            <td><code><?= tr_e(basename((string) $m['file_path'])) ?></code></td>
            <td><?= (int) $m['download_count'] ?> ครั้ง</td>
            <td>
              <form method="post" style="display:inline;" onsubmit="return confirm('ลบเอกสารนี้?');">
                <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
                <input type="hidden" name="action" value="delete_material" />
                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>" />
                <button type="submit" class="button button-ghost btn-sm" style="min-height:28px;padding:0 10px;color:#b91c1c;">ลบ</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="portal-card">
  <h2 style="margin-top:0;">🖼 ภาพในแกลเลอรี (<?= count($gallery) ?> ภาพ)</h2>
  <div class="gallery-grid">
    <?php foreach ($gallery as $g): ?>
      <div class="gallery-card" style="cursor:default;">
        <img class="gallery-thumb" src="../<?= tr_e($g['file_path']) ?>" alt="<?= tr_e($g['title']) ?>" />
        <div class="gallery-caption">
          <strong><?= tr_e($g['title']) ?></strong>
          <span><?= tr_e($g['caption']) ?></span>
          <form method="post" style="margin-top:8px;" onsubmit="return confirm('ลบภาพนี้ออกจากแกลเลอรี?');">
            <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
            <input type="hidden" name="action" value="delete_gallery" />
            <input type="hidden" name="id" value="<?= (int) $g['id'] ?>" />
            <button type="submit" class="button button-ghost btn-sm" style="min-height:28px;padding:0 10px;font-size:12px;color:#b91c1c;">ลบภาพ</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="portal-card">
  <h2 style="margin-top:0;">⚙ ตั้งค่าข้อมูลโครงการและผู้ลงนามเกียรติบัตร</h2>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
    <input type="hidden" name="action" value="save_settings" />
    <div class="portal-form-row">
      <div class="portal-field"><label>ชื่อโครงการ</label><input name="event_title" value="<?= tr_e($settings['event_title']) ?>" /></div>
      <div class="portal-field"><label>วันที่จัดอบรม</label><input name="event_date_th" value="<?= tr_e($settings['event_date_th']) ?>" /></div>
    </div>
    <div class="portal-field" style="margin-bottom:12px;"><label>สถานที่จัดอบรม</label><input name="event_venue" value="<?= tr_e($settings['event_venue']) ?>" /></div>
    <div class="portal-form-row">
      <div class="portal-field"><label>ผู้ลงนามฝั่งโรงเรียน</label><input name="director_name" value="<?= tr_e($settings['director_name']) ?>" /></div>
      <div class="portal-field"><label>ตำแหน่งฝั่งโรงเรียน</label><input name="director_title" value="<?= tr_e($settings['director_title']) ?>" /></div>
    </div>
    <div class="portal-form-row">
      <div class="portal-field"><label>ผู้ลงนามฝั่ง LEQS RBRU</label><input name="leqs_signer_name" value="<?= tr_e($settings['leqs_signer_name']) ?>" /></div>
      <div class="portal-field"><label>ตำแหน่งฝั่ง LEQS RBRU</label><input name="leqs_signer_title" value="<?= tr_e($settings['leqs_signer_title']) ?>" /></div>
    </div>
    <button type="submit" class="button button-primary btn-sm">บันทึกการตั้งค่า →</button>
  </form>
</section>

<?php tr_admin_footer(); ?>
