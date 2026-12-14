<?php
$trPdo = function_exists('tr_pdo') ? tr_pdo() : null;
$materialsList = [];
if ($trPdo) {
    try {
        $materialsList = $trPdo->query('SELECT * FROM tr_materials WHERE is_published = 1 ORDER BY sort_order ASC, id ASC LIMIT 6')->fetchAll();
    } catch (Throwable $e) {
        $materialsList = [];
    }
}
$stationNames = [
    0 => 'เอกสารภาพรวม',
    1 => 'ฐานที่ 1 · ติดตั้ง & ไฟฟ้า',
    2 => 'ฐานที่ 2 · GLOBE สิ่งแวดล้อม',
    3 => 'ฐานที่ 3 · ระบบน้ำ & วาล์ว',
    4 => 'ฐานที่ 4 · AIoT & แดชบอร์ด',
];
?>
<?php if ($materialsList !== []): ?>
<section id="materials" class="section" aria-labelledby="materials-title">
  <div class="section-heading">
    <div>
      <span class="kicker">Training Handbooks · คลังเอกสาร PDF</span>
      <h2 id="materials-title">เอกสารประกอบการอบรมทั้ง 4 ฐาน</h2>
    </div>
    <p>ดาวน์โหลดคู่มือฉบับอ่านง่ายที่จัดทำเฉพาะสำหรับโรงเรียนอมก๋อยวิทยาคม หรือ <a href="pages/materials.php" style="color:var(--green);font-weight:700;text-decoration:underline;">ดูคลังเอกสารทั้งหมด →</a></p>
  </div>
  <div class="materials-grid">
    <?php foreach ($materialsList as $mat): ?>
      <article class="material-card">
        <div class="material-meta">
          <span class="material-station-tag"><?= tr_e($stationNames[(int) $mat['station_no']] ?? 'เอกสารประกอบ') ?></span>
          <span class="material-dl-count">ดาวน์โหลด <?= (int) $mat['download_count'] ?> ครั้ง</span>
        </div>
        <h3><?= tr_e($mat['title']) ?></h3>
        <p><?= tr_e($mat['description']) ?></p>
        <div class="material-actions">
          <a class="button button-primary btn-sm" href="api/materials_download.php?id=<?= (int) $mat['id'] ?>" target="_blank" rel="noopener">เปิดอ่าน PDF ↗</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
