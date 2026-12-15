<?php
declare(strict_types=1);

/**
 * Static Site Builder for GitHub Pages (dist/)
 * Renders all PHP templates into static .html files, rewrites internal links,
 * maps PDF material downloads directly to docs-pdf/, and injects cloud-sync.js.
 *
 * Usage: php scripts/build_gh_pages.php
 */

$root = realpath(__DIR__ . '/..');
$dist = $root . '/dist';

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir()) rmdir($item->getPathname());
        else unlink($item->getPathname());
    }
    rmdir($dir);
}

function rcopy(string $src, string $dst): void
{
    if (!is_dir($src)) return;
    @mkdir($dst, 0775, true);
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $item) {
        $target = $dst . '/' . $it->getSubPathName();
        if ($item->isDir()) {
            @mkdir($target, 0775, true);
        } else {
            @mkdir(dirname($target), 0775, true);
            copy($item->getPathname(), $target);
        }
    }
}

echo "Building GitHub Pages static bundle into dist/ ...\n";
rrmdir($dist);
@mkdir($dist . '/pages', 0775, true);
@mkdir($dist . '/smartfarm', 0775, true);

// Copy static assets, PDFs, and cloud config
rcopy($root . '/assets', $dist . '/assets');
rcopy($root . '/docs-pdf', $dist . '/docs-pdf');
rcopy($root . '/data', $dist . '/data');
rcopy($root . '/smartfarm/assets', $dist . '/smartfarm/assets');
file_put_contents($dist . '/.nojekyll', '');

// Map seeded material IDs to direct docs-pdf/ paths for GitHub Pages
$pdfMap = [
    1 => 'docs-pdf/คู่มือปฏิบัติการเกษตรอัจฉริยะ_GLOBE_xAIoT_โรงเรียนอมก๋อยวิทยาคม.pdf',
    2 => 'docs-pdf/สมาร์ทฟาร์มปลอดภัย_ต่ออย่างไรไม่ให้ช็อต.pdf',
    3 => 'docs-pdf/วัดให้เป๊ะ_รู้ทันอากาศเปลี่ยนบนดอย_(2).pdf',
    4 => 'docs-pdf/คุมโรงเรือนอัตโนมัติยังไง_ไม่ให้ปั๊มพัง.pdf',
    5 => 'docs-pdf/จากเลขชวนงง_สู่_AI_ช่วยดูแลฟาร์ม.pdf',
    6 => 'docs-pdf/ทำไม_AI_เปิดปั๊มรดน้ำเองไม่ได้_(2).pdf',
];

$pages = [
    'index.php' => 'index.html',
    'verify.php' => 'verify.html',
    'sys_report.php' => 'sys_report.html',
    'smartfarm/index.php' => 'smartfarm/index.html',
    'pages/ar_xr_lab.php' => 'pages/ar_xr_lab.html',
    'pages/ai_deep_learning.php' => 'pages/ai_deep_learning.html',
    'pages/assembly.php' => 'pages/assembly.html',
    'pages/coding.php' => 'pages/coding.html',
    'pages/diagnostics.php' => 'pages/diagnostics.html',
    'pages/project.php' => 'pages/project.html',
    'pages/ai_assistant.php' => 'pages/ai_assistant.html',
    'pages/materials.php' => 'pages/materials.html',
    'pages/participants.php' => 'pages/participants.html',
    'pages/pretest.php' => 'pages/pretest.html',
    'pages/posttest.php' => 'pages/posttest.html',
    'pages/quiz.php' => 'pages/quiz.html',
    'pages/evaluation.php' => 'pages/evaluation.html',
    'pages/certificate.php' => 'pages/certificate.html',
];

$phpBin = PHP_BINARY;
$okCount = 0;

foreach ($pages as $srcRel => $dstRel) {
    $srcAbs = $root . '/' . $srcRel;
    if (!is_file($srcAbs)) {
        echo "  [SKIP] Missing {$srcRel}\n";
        continue;
    }

    // Render each page in a clean subprocess (with non-local host so DB gracefully falls back)
    $runner = sprintf(
        '$_SERVER["SERVER_NAME"]="tsanaphysics.github.io"; $_SERVER["HTTP_HOST"]="tsanaphysics.github.io"; $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["SCRIPT_NAME"]="/%s"; chdir(%s); ob_start(); require %s; echo ob_get_clean();',
        addslashes($srcRel),
        var_export(dirname($srcAbs), true),
        var_export($srcAbs, true)
    );

    $cmd = escapeshellarg($phpBin) . ' -d display_errors=0 -d session.save_path=/tmp -r ' . escapeshellarg($runner);
    $html = shell_exec($cmd);
    if (!is_string($html) || trim($html) === '') {
        echo "  [WARN] Empty output for {$srcRel}\n";
        continue;
    }

    $isSubdir = str_contains($dstRel, '/');
    $basePrefix = $isSubdir ? '../' : '';

    // Mark HTML root as static site
    $html = preg_replace('/<html\b/i', '<html data-static-site="1"', $html, 1);

    // Rewrite internal .php links to .html (keep external URLs untouched)
    $html = preg_replace_callback(
        '/(href|action)=([\'"])([^\'"]+)\2/i',
        function ($m) use ($pdfMap, $basePrefix) {
            $attr = $m[1];
            $q = $m[2];
            $url = $m[3];
            if (preg_match('/^(https?:|mailto:|tel:|#|javascript:)/i', $url)) {
                return $m[0];
            }
            // Rewrite material download API links directly to static docs-pdf/
            if (preg_match('/api\/materials_download\.php\?id=(\d+)/i', $url, $pm)) {
                $id = (int) $pm[1];
                $pdf = $pdfMap[$id] ?? $pdfMap[1];
                return $attr . '=' . $q . $basePrefix . $pdf . $q;
            }
            // Rewrite .php links (preserving #hash and ?query)
            $url = preg_replace('/\.php(\?[^#]*)?(#.*)?$/i', '.html$1$2', $url);
            return $attr . '=' . $q . $url . $q;
        },
        $html
    );

    // Inject cloud-sync.js before </body> if not already included
    $syncTag = '<script src="' . $basePrefix . 'assets/js/cloud-sync.js" defer></script>';
    if (stripos($html, 'cloud-sync.js') === false) {
        $html = str_ireplace('</body>', "    {$syncTag}\n  </body>", $html);
    }

    $dstAbs = $dist . '/' . $dstRel;
    @mkdir(dirname($dstAbs), 0775, true);
    file_put_contents($dstAbs, $html);
    $okCount++;
    echo "  [OK] {$srcRel} -> dist/{$dstRel}\n";
}

// Create a helpful static fallback for pages/materials.html if DB was offline during build
$matFile = $dist . '/pages/materials.html';
if (is_file($matFile)) {
    $matHtml = file_get_contents($matFile);
    if (is_string($matHtml) && str_contains($matHtml, 'ไม่พบเอกสารในหมวดนี้')) {
        $cardsHtml = '<div class="materials-grid">';
        $staticMats = [
            ['ฐานภาพรวม', 'คู่มือปฏิบัติการเกษตรอัจฉริยะ GLOBE xAIoT (ฉบับสมบูรณ์ B5)', 'คู่มือประกอบกิจกรรมอบรมเชิงปฏิบัติการครบทั้ง 4 ฐาน บูรณาการชัยพฤกษ์โมเดล โดยคณะวิทยากร LEQS ทั้ง 4 ท่าน', '../docs-pdf/คู่มือปฏิบัติการเกษตรอัจฉริยะ_GLOBE_xAIoT_โรงเรียนอมก๋อยวิทยาคม.pdf'],
            ['ฐานที่ 1 · ไฟฟ้าปลอดภัย', 'สมาร์ทฟาร์มปลอดภัย ต่ออย่างไรไม่ให้ช็อต', 'คู่มือความปลอดภัยไฟฟ้า การติดตั้งกล่องกันน้ำ เบรกเกอร์ คอนแทคเตอร์ และเดินสายเซนเซอร์', '../docs-pdf/สมาร์ทฟาร์มปลอดภัย_ต่ออย่างไรไม่ให้ช็อต.pdf'],
            ['ฐานที่ 2 · GLOBE', 'วัดให้เป๊ะ รู้ทันอากาศเปลี่ยนบนดอย', 'แนวทางการตรวจวัดสิ่งแวดล้อมตามมาตรฐาน GLOBE สำหรับพื้นที่สูง อ.อมก๋อย', '../docs-pdf/วัดให้เป๊ะ_รู้ทันอากาศเปลี่ยนบนดอย_(2).pdf'],
            ['ฐานที่ 3 · ระบบน้ำ', 'คุมโรงเรือนอัตโนมัติยังไง ไม่ให้ปั๊มพัง', 'หลักการตั้งเกณฑ์ Hysteresis การควบคุมวาล์วไฟฟ้า BV2012-32 และป้องกันปั๊มเสียหาย', '../docs-pdf/คุมโรงเรือนอัตโนมัติยังไง_ไม่ให้ปั๊มพัง.pdf'],
            ['ฐานที่ 4 · AIoT', 'จากเลขชวนงง สู่ AI ช่วยดูแลฟาร์ม', 'การเปลี่ยนข้อมูลเซนเซอร์เป็นแดชบอร์ด กราฟแนวโน้ม ค่า VPD และการใช้ AI วิเคราะห์พืช', '../docs-pdf/จากเลขชวนงง_สู่_AI_ช่วยดูแลฟาร์ม.pdf'],
            ['ฐานที่ 4 · Safety AI', 'ทำไม AI เปิดปั๊มรดน้ำเองไม่ได้ (Human-in-the-Loop)', 'เหตุผลด้านวิศวกรรมและความปลอดภัยในการออกแบบระบบ AIoT ให้มนุษย์ร่วมกำกับดูแล', '../docs-pdf/ทำไม_AI_เปิดปั๊มรดน้ำเองไม่ได้_(2).pdf'],
        ];
        foreach ($staticMats as [$tag, $title, $desc, $href]) {
            $cardsHtml .= '<article class="material-card"><div class="material-meta"><span class="material-station-tag">' . $tag . '</span><span class="material-dl-count">PDF พร้อมโหลด</span></div><h3>' . $title . '</h3><p>' . $desc . '</p><div class="material-actions"><a class="button button-primary btn-sm" href="' . $href . '" target="_blank" rel="noopener">เปิดอ่าน PDF ↗</a></div></article>';
        }
        $cardsHtml .= '</div>';
        $matHtml = str_replace('<div class="portal-alert info">ไม่พบเอกสารในหมวดนี้</div>', $cardsHtml, $matHtml);
        file_put_contents($matFile, $matHtml);
        echo "  [OK] Injected 6 static PDF cards into dist/pages/materials.html\n";
    }
}

echo "Done! Built {$okCount} static pages into dist/\n";
