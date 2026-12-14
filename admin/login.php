<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

if (tr_current_admin()) {
    header('Location: index.php', true, 302);
    exit;
}

$pdo = tr_pdo();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่';
    } elseif (!$pdo) {
        $error = 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้';
    } else {
        $res = tr_login_admin($pdo, (string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));
        if ($res['ok']) {
            header('Location: index.php', true, 302);
            exit;
        }
        $error = $res['error'];
    }
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>เข้าสู่ระบบผู้ดูแลงานอบรม | LEQs xAIoT</title>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/site.css" />
  <link rel="stylesheet" href="../assets/css/training-portal.css" />
</head>
<body style="min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#0f2920,#1d6b4f);padding:20px;">
  <div class="portal-card" style="width:min(440px,100%);margin:0;">
    <span class="kicker">LEQs RBRU · Training Admin Portal</span>
    <h1 style="margin:6px 0 8px;font-size:24px;">เข้าสู่ระบบหลังบ้านงานอบรม</h1>
    <p style="margin:0 0 18px;font-size:13.5px;color:rgba(22,53,43,.7);">สำหรับวิทยากรและผู้ดูแลโครงการ GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม</p>

    <?php if ($error): ?>
      <div class="portal-alert error"><?= tr_e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
      <div class="portal-field" style="margin-bottom:12px;">
        <label for="u">ชื่อผู้ใช้ (Username)</label>
        <input id="u" name="username" type="text" required autocomplete="username" value="admin" />
      </div>
      <div class="portal-field" style="margin-bottom:18px;">
        <label for="p">รหัสผ่าน (Password)</label>
        <input id="p" name="password" type="password" required autocomplete="current-password" />
      </div>
      <button type="submit" class="button button-primary" style="width:100%;">เข้าสู่ระบบหลังบ้าน →</button>
    </form>

    <?php if (isLocalXamppHost()): ?>
      <p style="margin:14px 0 0;font-size:12px;color:rgba(22,53,43,.6);text-align:center;">
        บัญชีเริ่มต้นสำหรับ XAMPP: <code>admin</code> / <code>admin2027</code>
      </p>
    <?php endif; ?>
    <p style="margin:14px 0 0;text-align:center;font-size:13px;">
      <a href="../index.php" style="color:var(--green);font-weight:700;">← กลับหน้าหลักโครงการอบรม</a>
    </p>
  </div>
</body>
</html>
