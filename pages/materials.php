<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

$pdo = tr_pdo();
$stationFilter = isset($_GET['station']) && ctype_digit((string) $_GET['station']) ? (int) $_GET['station'] : -1;

$materials = [];
if ($pdo) {
    if ($stationFilter >= 0 && $stationFilter <= 4) {
        $stmt = $pdo->prepare('SELECT * FROM tr_materials WHERE is_published = 1 AND station_no = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$stationFilter]);
        $materials = $stmt->fetchAll();
    } else {
        $materials = $pdo->query('SELECT * FROM tr_materials WHERE is_published = 1 ORDER BY station_no ASC, sort_order ASC, id ASC')->fetchAll();
    }
}

$stationLabels = [
    0 => 'ภาพรวมโครงการ',
    1 => 'ฐานที่ 1 · ติดตั้งและไฟฟ้าปลอดภัย',
    2 => 'ฐานที่ 2 · การตรวจวัด GLOBE',
    3 => 'ฐานที่ 3 · ควบคุมสภาพแวดล้อมและระบบน้ำ',
    4 => 'ฐานที่ 4 · แดชบอร์ดและ AIoT',
];

$isHomePage = false;
$pageTitle = 'คลังเอกสารประกอบการอบรม (PDF) | GLOBE xAIoT';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="portal-page">
  <section class="portal-hero">
    <span class="kicker">Training Materials · คลังเอกสารประกอบการอบรม</span>
    <h1>คู่มือและเอกสาร PDF ประกอบทั้ง 4 ฐานปฏิบัติการ</h1>
    <p>เอกสารชุดพิเศษสำหรับนักเรียนและครูโรงเรียนอมก๋อยวิทยาคม เรียงตามฐานปฏิบัติการ พร้อมนับสถิติการดาวน์โหลดอัตโนมัติ</p>
  </section>

  <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">
    <a class="button <?= $stationFilter === -1 ? 'button-primary' : 'button-ghost' ?> btn-sm" href="materials.php">ทั้งหมด</a>
    <?php foreach ([1, 2, 3, 4] as $st): ?>
      <a class="button <?= $stationFilter === $st ? 'button-primary' : 'button-ghost' ?> btn-sm" href="materials.php?station=<?= $st ?>">ฐานที่ <?= $st ?></a>
    <?php endforeach; ?>
  </div>

  <?php if ($materials === []): ?>
    <div class="portal-alert info">ไม่พบเอกสารในหมวดนี้</div>
  <?php else: ?>
    <div class="materials-grid">
      <?php foreach ($materials as $m): ?>
        <article class="material-card">
          <div class="material-meta">
            <span class="material-station-tag"><?= tr_e($stationLabels[(int) $m['station_no']] ?? 'เอกสารประกอบ') ?></span>
            <span class="material-dl-count">เปิดอ่าน/โหลด <?= (int) $m['download_count'] ?> ครั้ง</span>
          </div>
          <h3><?= tr_e($m['title']) ?></h3>
          <p><?= tr_e($m['description']) ?></p>
          <div class="material-actions">
            <a class="button button-primary btn-sm" href="../api/materials_download.php?id=<?= (int) $m['id'] ?>" target="_blank" rel="noopener">เปิดอ่านเอกสาร (<?= strtoupper(tr_e($m['category'])) ?>) ↗</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
