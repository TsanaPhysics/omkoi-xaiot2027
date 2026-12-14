<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/training/bootstrap.php';

$pdo = tr_pdo();
$settings = tr_get_settings($pdo);

$summary = [
    'total_part' => 0, 'imported_part' => 0, 'onsite_part' => 0,
    'g1' => 0, 'g2' => 0, 'checked_in' => 0, 'certs' => 0,
    'pre_n' => 0, 'pre_avg' => 0.0,
    'post_n' => 0, 'post_avg' => 0.0,
    'paired_n' => 0, 'norm_gain' => 0.0,
    'eval_n' => 0,
    'eval_org' => [0.0, 0.0], 'eval_learn' => [0.0, 0.0],
    'eval_hands' => [0.0, 0.0], 'eval_overall' => [0.0, 0.0],
    'dl_total' => 0,
];
$feedbacks = [];
$itemStats = [];
$materials = [];

if ($pdo) {
    $summary['total_part'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants')->fetchColumn();
    $summary['imported_part'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE registration_source = 'imported'")->fetchColumn();
    $summary['onsite_part'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE registration_source = 'onsite'")->fetchColumn();
    $summary['g1'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants WHERE group_no = 1')->fetchColumn();
    $summary['g2'] = (int) $pdo->query('SELECT COUNT(*) FROM tr_participants WHERE group_no = 2')->fetchColumn();
    $summary['checked_in'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_participants WHERE status IN ('checked_in','completed')")->fetchColumn();
    $summary['certs'] = (int) $pdo->query("SELECT COUNT(*) FROM tr_certificates WHERE status = 'approved'")->fetchColumn();

    $pre = $pdo->query("SELECT COUNT(*) AS n, COALESCE(AVG(score),0) AS a FROM tr_quiz_attempts WHERE quiz_type='pretest'")->fetch();
    $post = $pdo->query("SELECT COUNT(*) AS n, COALESCE(AVG(score),0) AS a FROM tr_quiz_attempts WHERE quiz_type='posttest'")->fetch();
    $summary['pre_n'] = (int) $pre['n'];
    $summary['pre_avg'] = round((float) $pre['a'], 2);
    $summary['post_n'] = (int) $post['n'];
    $summary['post_avg'] = round((float) $post['a'], 2);

    // Paired Normalized Learning Gain <g> = (Post% - Pre%) / (100 - Pre%)
    $paired = $pdo->query(
        "SELECT pre.score AS pre_s, pre.total_questions AS tot, post.score AS post_s
         FROM tr_quiz_attempts pre
         JOIN tr_quiz_attempts post ON post.participant_id = pre.participant_id AND post.quiz_type = 'posttest'
         WHERE pre.quiz_type = 'pretest'"
    )->fetchAll();
    $summary['paired_n'] = count($paired);
    if ($summary['paired_n'] > 0) {
        $sumPrePct = 0.0;
        $sumPostPct = 0.0;
        foreach ($paired as $row) {
            $tot = max(1, (int) $row['tot']);
            $sumPrePct += ((float) $row['pre_s'] / $tot) * 100.0;
            $sumPostPct += ((float) $row['post_s'] / $tot) * 100.0;
        }
        $avgPrePct = $sumPrePct / $summary['paired_n'];
        $avgPostPct = $sumPostPct / $summary['paired_n'];
        $summary['norm_gain'] = ($avgPrePct < 100.0) ? round(($avgPostPct - $avgPrePct) / (100.0 - $avgPrePct), 3) : 0.0;
    }

    // Evaluation Mean & SD
    $ev = $pdo->query(
        'SELECT COUNT(*) AS n,
                COALESCE(AVG(organization),0) AS org_m, COALESCE(STDDEV_POP(organization),0) AS org_sd,
                COALESCE(AVG(learning),0) AS lrn_m, COALESCE(STDDEV_POP(learning),0) AS lrn_sd,
                COALESCE(AVG(hands_on),0) AS hnd_m, COALESCE(STDDEV_POP(hands_on),0) AS hnd_sd,
                COALESCE(AVG(overall),0) AS ov_m, COALESCE(STDDEV_POP(overall),0) AS ov_sd
         FROM tr_evaluations'
    )->fetch();
    $summary['eval_n'] = (int) $ev['n'];
    $summary['eval_org'] = [round((float) $ev['org_m'], 2), round((float) $ev['org_sd'], 2)];
    $summary['eval_learn'] = [round((float) $ev['lrn_m'], 2), round((float) $ev['lrn_sd'], 2)];
    $summary['eval_hands'] = [round((float) $ev['hnd_m'], 2), round((float) $ev['hnd_sd'], 2)];
    $summary['eval_overall'] = [round((float) $ev['ov_m'], 2), round((float) $ev['ov_sd'], 2)];

    $feedbacks = $pdo->query("SELECT feedback, created_at FROM tr_evaluations WHERE feedback IS NOT NULL AND TRIM(feedback) <> '' ORDER BY id DESC LIMIT 30")->fetchAll();

    // Item-level Post-test accuracy
    $itemStats = $pdo->query(
        "SELECT q.sort_order, q.station_label, q.prompt,
                COUNT(a.id) AS total_ans,
                COALESCE(SUM(a.is_correct), 0) AS correct_ans
         FROM tr_quiz_questions q
         LEFT JOIN tr_quiz_answers a ON a.question_id = q.id
         LEFT JOIN tr_quiz_attempts att ON att.id = a.attempt_id AND att.quiz_type = 'posttest'
         WHERE q.is_active = 1
         GROUP BY q.id
         ORDER BY q.sort_order ASC"
    )->fetchAll();

    $materials = $pdo->query('SELECT title, station_no, download_count FROM tr_materials WHERE is_published = 1 ORDER BY station_no ASC, sort_order ASC')->fetchAll();
    foreach ($materials as $m) {
        $summary['dl_total'] += (int) $m['download_count'];
    }
}

$isHomePage = true;
$pageTitle = 'รายงานสรุปผลการดำเนินงาน (sys_report) | LEQs xAIoT';
require __DIR__ . '/includes/layout/header.php';
?>

<style>
  @media print {
    .site-header, .mobile-bottom-nav, footer, .no-print { display: none !important; }
    body { background: #fff !important; }
    .portal-page { max-width: none !important; padding: 0 !important; }
    .portal-card { box-shadow: none !important; break-inside: avoid; }
  }
</style>

<main class="portal-page">
  <section class="portal-hero">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:14px;">
      <div>
        <span class="kicker">Executive &amp; Academic Report · รายงานผลการดำเนินงาน</span>
        <h1><?= tr_e($settings['event_title']) ?></h1>
        <p>วันที่จัดอบรม: <?= tr_e($settings['event_date_th']) ?> · <?= tr_e($settings['event_venue']) ?> · พิมพ์รายงาน ณ วันที่ <?= date('d/m/Y H:i') ?></p>
      </div>
      <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="button button-light btn-sm" onclick="window.print()">🖨 พิมพ์ / บันทึกเป็น PDF</button>
        <a class="button button-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.35);" href="admin/index.php">ระบบหลังบ้าน</a>
      </div>
    </div>
  </section>

  <section class="portal-card">
    <h2 style="margin-top:0;">1. สรุปภาพรวมการเข้าร่วมและผลสัมฤทธิ์ทางการเรียน</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;">
      <div style="padding:16px;border-radius:16px;background:#f8faf8;border:1px solid rgba(22,53,43,.1);">
        <small>ผู้เข้าอบรมทั้งหมด</small>
        <strong style="display:block;font-size:28px;margin:4px 0;"><?= $summary['total_part'] ?> คน</strong>
        <span style="font-size:12.5px;color:var(--green);">หลัก <?= $summary['imported_part'] ?> · หน้างาน <?= $summary['onsite_part'] ?> (ก.1: <?= $summary['g1'] ?>, ก.2: <?= $summary['g2'] ?>)</span>
      </div>
      <div style="padding:16px;border-radius:16px;background:#f8faf8;border:1px solid rgba(22,53,43,.1);">
        <small>คะแนน Pre-test เฉลี่ย</small>
        <strong style="display:block;font-size:28px;margin:4px 0;"><?= number_format($summary['pre_avg'], 2) ?> / 10</strong>
        <span style="font-size:12.5px;color:var(--green);">ผู้เข้าสอบ <?= $summary['pre_n'] ?> คน</span>
      </div>
      <div style="padding:16px;border-radius:16px;background:#ecfdf5;border:1px solid #a7f3d0;">
        <small>คะแนน Post-test เฉลี่ย</small>
        <strong style="display:block;font-size:28px;margin:4px 0;color:#065f46;"><?= number_format($summary['post_avg'], 2) ?> / 10</strong>
        <span style="font-size:12.5px;color:#065f46;">ผู้เข้าสอบ <?= $summary['post_n'] ?> คน · Gain &lt;g&gt; = <?= number_format($summary['norm_gain'], 3) ?></span>
      </div>
      <div style="padding:16px;border-radius:16px;background:#f8faf8;border:1px solid rgba(22,53,43,.1);">
        <small>เกียรติบัตรที่ออกแล้ว</small>
        <strong style="display:block;font-size:28px;margin:4px 0;"><?= $summary['certs'] ?> ฉบับ</strong>
        <span style="font-size:12.5px;color:var(--green);">ยอดดาวน์โหลด PDF <?= $summary['dl_total'] ?> ครั้ง</span>
      </div>
    </div>
  </section>

  <section class="portal-card">
    <h2 style="margin-top:0;">2. ผลการประเมินความพึงพอใจ (ผู้ตอบแบบประเมิน <?= $summary['eval_n'] ?> ชุด · Anonymous)</h2>
    <div class="portal-table-wrap">
      <table class="portal-table">
        <thead><tr><th>ด้านที่ประเมิน</th><th>ค่าเฉลี่ย (Mean / 5.00)</th><th>ส่วนเบี่ยงเบนมาตรฐาน (S.D.)</th><th>ระดับความพึงพอใจ</th></tr></thead>
        <tbody>
          <?php
          $evalRows = [
              ['การจัดกิจกรรมและการหมุนเวียนฐาน', $summary['eval_org']],
              ['ความรู้ที่ได้รับจากกิจกรรม', $summary['eval_learn']],
              ['โอกาสในการลงมือทดลองปฏิบัติจริง', $summary['eval_hands']],
              ['ความพึงพอใจโดยรวมต่อโครงการ', $summary['eval_overall']],
          ];
          foreach ($evalRows as [$label, $pair]):
              $m = $pair[0]; $sd = $pair[1];
              $level = $m >= 4.5 ? 'มากที่สุด' : ($m >= 3.5 ? 'มาก' : ($m >= 2.5 ? 'ปานกลาง' : ($m > 0 ? 'น้อย' : '-')));
          ?>
            <tr>
              <td><?= tr_e($label) ?></td>
              <td><strong><?= number_format($m, 2) ?></strong></td>
              <td><?= number_format($sd, 2) ?></td>
              <td><span class="badge-pill badge-green"><?= $level ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="portal-card">
    <h2 style="margin-top:0;">3. สถิติการใช้เอกสารประกอบการอบรม (PDF 5 เล่ม)</h2>
    <div class="portal-table-wrap">
      <table class="portal-table">
        <thead><tr><th>ฐาน</th><th>ชื่อเอกสาร</th><th>ยอดเปิดอ่าน / ดาวน์โหลด</th></tr></thead>
        <tbody>
          <?php foreach ($materials as $m): ?>
            <tr>
              <td>ฐานที่ <?= (int) $m['station_no'] ?></td>
              <td><?= tr_e($m['title']) ?></td>
              <td><strong><?= (int) $m['download_count'] ?> ครั้ง</strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($feedbacks !== []): ?>
    <section class="portal-card">
      <h2 style="margin-top:0;">4. ข้อเสนอแนะจากผู้เข้าร่วมอบรม</h2>
      <ul style="margin:0;padding-left:20px;line-height:1.8;">
        <?php foreach ($feedbacks as $fb): ?>
          <li><?= tr_e($fb['feedback']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>
