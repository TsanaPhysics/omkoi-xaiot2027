<?php
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['eval_admin_csrf'])) {
    $_SESSION['eval_admin_csrf'] = bin2hex(random_bytes(32));
}

$isHomePage = false;
$pageTitle = 'จัดการคำถามแบบประเมิน & สรุปผลหัวใจ | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/evaluation.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main
  id="eval-admin-app"
  class="evaluation-page"
  data-api="../api/evaluation_admin.php"
  data-csrf="<?= htmlspecialchars($_SESSION['eval_admin_csrf'], ENT_QUOTES, 'UTF-8') ?>"
>
  <section class="evaluation-hero">
    <span class="kicker">Evaluation Admin · ทีมวิทยากร LEQS RBRU</span>
    <h1>จัดการคำถามแบบประเมิน</h1>
    <p>เพิ่ม แก้ไข ปิด/เปิด หรือลบคำถามแบบประเมิน 5 หัวใจ พร้อมดูผลสรุปคะแนนเฉลี่ย ($\bar{x} \pm \text{SD}$) ข้อเสนอแนะ และส่งออกไฟล์ CSV</p>
  </section>

  <div class="eval-admin-wrap">
    <div id="eval-admin-notice" class="form-notice warning" role="alert" hidden></div>

    <!-- Admin Login Card -->
    <section id="eval-login-section" class="eval-panel eval-login-card" aria-labelledby="eval-login-title">
      <h2 id="eval-login-title">เข้าสู่ระบบวิทยากร / ผู้ดูแล</h2>
      <p class="scale-hint" style="color:var(--ink);opacity:.7;">ใช้บัญชีผู้ดูแลระบบเดียวกับ Smart Farm Admin</p>
      <form id="eval-login-form" class="eval-form">
        <label>ชื่อผู้ใช้ (Username)
          <input type="text" name="username" value="admin" required autocomplete="username" />
        </label>
        <label>รหัสผ่าน (Password)
          <input type="password" name="password" required autocomplete="current-password" placeholder="กรอกรหัสผ่านผู้ดูแล" />
        </label>
        <button type="submit" class="button button-primary">เข้าสู่ระบบจัดการแบบประเมิน <span>→</span></button>
      </form>
      <p style="margin:14px 0 0;font-size:12px;opacity:.65;">ค่าเริ่มต้นสำหรับทดสอบบนเครื่อง (Local XAMPP): <code>admin</code> / <code>Omkoi2027!</code></p>
    </section>

    <!-- Authenticated Admin Workspace -->
    <section id="eval-workspace" hidden>
      <div class="eval-panel">
        <div class="eval-admin-topbar">
          <div>
            <strong id="eval-admin-whoami">ผู้ดูแลระบบ</strong>
            <div style="font-size:12px;opacity:.68;">คำถามที่เปิดใช้งานจะแสดงบนหน้าแบบประเมิน 5 หัวใจทันที</div>
          </div>
          <div class="eval-admin-actions">
            <a class="button button-ghost" href="evaluation.php">ดูหน้าแบบประเมิน 5 หัวใจ</a>
            <a class="button button-primary" href="../api/evaluation_admin.php?action=export_csv">ดาวน์โหลดผลประเมิน CSV <span>↓</span></a>
            <button type="button" class="button button-ghost" id="eval-logout-btn">ออกจากระบบ</button>
          </div>
        </div>
      </div>

      <!-- Section 1: Questions CRUD -->
      <div class="eval-admin-grid">
        <section class="eval-panel" aria-labelledby="q-form-heading">
          <h2 id="q-form-heading">เพิ่ม / แก้ไขคำถามแบบประเมิน</h2>
          <form id="eval-question-form" class="eval-form">
            <input type="hidden" name="id" value="" />
            <label>ข้อความคำถาม *
              <input type="text" name="question_text" maxlength="255" required placeholder="เช่น ความชัดเจนของคู่มือและระบบ Smart Farm" />
            </label>
            <div class="eval-form-row">
              <label>หมวดหมู่ (Category)
                <input type="text" name="category" maxlength="80" value="ความพึงพอใจโดยรวม" required />
              </label>
              <label>ลำดับแสดงผล (Sort Order)
                <input type="number" min="1" max="999" name="sort_order" value="6" required />
              </label>
            </div>
            <label class="eval-check">
              <input type="checkbox" name="is_active" value="1" checked />
              <span>เปิดใช้งานคำถามนี้บนหน้าแบบประเมิน</span>
            </label>
            <div class="eval-admin-actions">
              <button type="submit" class="button button-primary">บันทึกคำถาม</button>
              <button type="button" class="button button-ghost" id="q-form-reset">ล้างฟอร์ม</button>
            </div>
          </form>
        </section>

        <section class="eval-panel" aria-labelledby="q-list-heading">
          <h2 id="q-list-heading">รายการคำถามทั้งหมด</h2>
          <div class="eval-table-wrap">
            <table class="eval-table">
              <thead>
                <tr>
                  <th>ลำดับ</th>
                  <th>คำถาม / หมวดหมู่</th>
                  <th>สถานะ</th>
                  <th>จัดการ</th>
                </tr>
              </thead>
              <tbody id="eval-questions-tbody">
                <tr><td colspan="4">กำลังโหลดรายการคำถาม...</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <!-- Section 2: Heart Rating Summary -->
      <section class="eval-panel" aria-labelledby="summary-heading">
        <h2 id="summary-heading">สรุปผลคะแนนหัวใจ (Heart Rating Summary)</h2>
        <div class="eval-summary-kpis" style="margin-bottom:20px;">
          <article class="eval-kpi">
            <span>จำนวนผู้ตอบแบบประเมินทั้งหมด</span>
            <strong id="sum-total-responses">0</strong>
            <small>คน</small>
          </article>
          <article class="eval-kpi">
            <span>คะแนนหัวใจเฉลี่ยรวม</span>
            <strong id="sum-overall-avg">0.00</strong>
            <small>จากเต็ม 5.00 หัวใจ ♥</small>
          </article>
          <article class="eval-kpi">
            <span>จำนวนคำถามที่เปิดใช้งาน</span>
            <strong id="sum-active-questions">0</strong>
            <small>ข้อคำถาม</small>
          </article>
        </div>

        <h3>คะแนนเฉลี่ยรายข้อ (ค่าเฉลี่ย ± ส่วนเบี่ยงเบนมาตรฐาน)</h3>
        <div class="eval-table-wrap" style="margin-bottom:22px;">
          <table class="eval-table">
            <thead>
              <tr>
                <th>ข้อคำถาม</th>
                <th>จำนวนตอบ</th>
                <th>ค่าเฉลี่ย ± SD</th>
                <th>แถบคะแนนหัวใจ (เต็ม 5)</th>
              </tr>
            </thead>
            <tbody id="eval-stats-tbody">
              <tr><td colspan="4">ยังไม่มีข้อมูลผลประเมิน</td></tr>
            </tbody>
          </table>
        </div>

        <h3>ข้อเสนอแนะล่าสุดจากผู้เข้าร่วม</h3>
        <div id="eval-comments-list" class="eval-comments-list">
          <p style="margin:0;opacity:.65;font-size:13px;">ยังไม่มีข้อเสนอแนะเพิ่มเติม</p>
        </div>
      </section>
    </section>
  </div>
</main>

<script src="../assets/js/evaluation_admin.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
