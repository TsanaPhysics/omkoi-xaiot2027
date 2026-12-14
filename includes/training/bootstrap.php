<?php
declare(strict_types=1);

require_once __DIR__ . '/../database/connection.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

const TR_EVAL_SALT = 'OMKOI-XAIOT-2570-ANON-EVAL-v1';

function tr_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function tr_csrf_token(): string
{
    if (empty($_SESSION['tr_csrf']) || !is_string($_SESSION['tr_csrf'])) {
        $_SESSION['tr_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['tr_csrf'];
}

function tr_verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['tr_csrf'])
        && is_string($_SESSION['tr_csrf'])
        && hash_equals($_SESSION['tr_csrf'], $token);
}

function tr_pdo(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    if (!isDatabaseConfigured()) {
        return null;
    }

    try {
        $pdo = getDatabaseConnection();
        tr_ensure_schema($pdo);
        return $pdo;
    } catch (Throwable $e) {
        error_log('Training DB connection/bootstrap error: ' . $e->getMessage());
        $pdo = null;
        return null;
    }
}

function tr_ensure_schema(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $check = $pdo->query("SHOW TABLES LIKE 'tr_settings'");
    $hasTables = $check && $check->fetchColumn() !== false;

    if (!$hasTables) {
        $schemaPath = __DIR__ . '/../../database/schema_training.sql';
        if (is_file($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            if (is_string($sql)) {
                $statements = preg_split('/;\s*[\r\n]+/', $sql);
                if (is_array($statements)) {
                    foreach ($statements as $stmt) {
                        $stmt = trim($stmt);
                        if ($stmt === '' || str_starts_with($stmt, '--')) {
                            continue;
                        }
                        if (stripos($stmt, 'CREATE DATABASE') === 0 || stripos($stmt, 'USE ') === 0) {
                            continue;
                        }
                        $pdo->exec($stmt);
                    }
                }
            }
        }
    }

    tr_seed_defaults($pdo);
}

function tr_seed_defaults(PDO $pdo): void
{
    // 1. Default settings
    $defaultSettings = [
        'pretest_open' => '1',
        'posttest_open' => '1',
        'onsite_reg_open' => '1',
        'eval_open' => '1',
        'cert_auto_unlock' => '1',
        'event_title' => 'โครงการอบรมเชิงปฏิบัติการ GLOBE xAIoT · โรงเรียนอมก๋อยวิทยาคม',
        'event_date_th' => '31 มกราคม พ.ศ. 2570',
        'event_venue' => 'ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่',
        'director_name' => 'นายทัณฑธร อินทะวงศ์',
        'director_title' => 'ผู้อำนวยการโรงเรียนอมก๋อยวิทยาคม',
        'leqs_signer_name' => 'ผศ.ดร.ชีวะ ทัศนา',
        'leqs_signer_title' => 'หัวหน้าหน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) มรภ.รำไพพรรณี',
    ];
    $stmtSet = $pdo->prepare('INSERT IGNORE INTO tr_settings (setting_key, setting_value) VALUES (:k, :v)');
    foreach ($defaultSettings as $k => $v) {
        $stmtSet->execute(['k' => $k, 'v' => $v]);
    }

    // 2. Default Admin user
    $defaultPass = getDatabaseEnv('TRAINING_ADMIN_PASS');
    if ($defaultPass === null || trim($defaultPass) === '') {
        $defaultPass = 'admin2027';
    }
    $adminRow = $pdo->query("SELECT id, password_hash FROM tr_users WHERE username = 'admin' LIMIT 1")->fetch();
    if (!$adminRow) {
        $stmtUser = $pdo->prepare(
            'INSERT INTO tr_users (username, password_hash, full_name, role, is_active)
             VALUES (:u, :p, :n, :r, 1)'
        );
        $stmtUser->execute([
            'u' => 'admin',
            'p' => password_hash($defaultPass, PASSWORD_DEFAULT),
            'n' => 'ผู้ดูแลระบบอบรม LEQS RBRU',
            'r' => 'admin',
        ]);
    } elseif ($defaultPass === 'admin2027' && password_verify('Omkoi2027!', (string) $adminRow['password_hash'])) {
        $pdo->prepare('UPDATE tr_users SET password_hash = :p WHERE id = :id')->execute([
            'p' => password_hash($defaultPass, PASSWORD_DEFAULT),
            'id' => (int) $adminRow['id'],
        ]);
    }

    // 3. Seed 10 Quiz Questions
    $qCount = (int) $pdo->query('SELECT COUNT(*) FROM tr_quiz_questions')->fetchColumn();
    if ($qCount === 0) {
        $questions = [
            [1, 'ฐานที่ 1 · ระบบสมาร์ทฟาร์มในโรงเรือน', 'องค์ประกอบใดต่อไปนี้ทำหน้าที่รับค่าสภาพแวดล้อมจริงในโรงเรือนเพื่อส่งเข้าสู่ไมโครคอนโทรลเลอร์?', 'เซนเซอร์ตรวจวัด (Sensors) เช่น เซนเซอร์ความชื้นดินและอุณหภูมิ', 'โซลินอยด์วาล์วและปั๊มน้ำ (Actuators)', 'โครงหลังคาและตาข่ายพรางแสง', 'หน้าจอแสดงผลแดชบอร์ดบนเว็บเบราว์เซอร์', 'A', 'เซนเซอร์ (Sensors) ทำหน้าที่แปลงปริมาณทางกายภาพ เช่น ความชื้นดิน อุณหภูมิ หรือแสง ให้เป็นสัญญาณไฟฟ้าส่งไปยังบอร์ดควบคุม ส่วนปั๊มน้ำ/วาล์วคืออุปกรณ์ทำงาน (Actuators)'],
            [1, 'ฐานที่ 1 · ระบบสมาร์ทฟาร์มในโรงเรือน', 'ข้อใดเป็นหลักความปลอดภัยที่สำคัญที่สุดในการติดตั้งระบบไฟฟ้าและเซนเซอร์ในโรงเรือนเพาะปลูก?', 'วางกล่องควบคุมไฟฟ้าไว้บนพื้นดินใกล้ท่อน้ำเพื่อเดินสายสั้นที่สุด', 'แยกส่วนไฟฟ้ากำลังออกจากความชื้น ใส่กล่องกันน้ำ และตรวจสายไฟก่อนจ่ายไฟ', 'เสียบปลั๊กปั๊มน้ำทิ้งไว้ตลอดเวลาขณะต่อสายเซนเซอร์', 'ใช้สายไฟขนาดเล็กที่สุดกับปั๊มน้ำแรงดันสูงเพื่อประหยัดพื้นที่', 'B', 'โรงเรือนมีความชื้นและละอองน้ำสูง จึงต้องป้องกันความชื้นด้วยกล่องกันน้ำ แยกวงจรไฟฟ้ากำลัง และตรวจสอบการต่อสายก่อนจ่ายไฟทุกครั้ง'],
            [2, 'ฐานที่ 2 · การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE', 'เหตุใดการตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE จึงเน้นมาตรฐานวิธีการวัดและเวลาบันทึกข้อมูลที่สม่ำเสมอ?', 'เพื่อให้ได้ตัวเลขที่สวยและเท่ากันทุกวัน', 'เพื่อให้ข้อมูลมีความน่าเชื่อถือ สามารถเปรียบเทียบแนวโน้มการเปลี่ยนแปลงสภาพภูมิอากาศข้ามช่วงเวลาและพื้นที่ได้', 'เพื่อให้ไม่ต้องใช้เซนเซอร์อิเล็กทรอนิกส์', 'เพื่อลดจำนวนครั้งในการวัดให้เหลือปีละ 1 ครั้ง', 'B', 'มาตรฐาน GLOBE ช่วยให้ข้อมูลที่เก็บจากโรงเรียนและชุมชนต่าง ๆ มีความถูกต้องและเทียบเคียงกันได้ สำหรับติดตามการเปลี่ยนแปลงสภาพภูมิอากาศในระยะยาว'],
            [2, 'ฐานที่ 2 · การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE', 'ในพื้นที่สูงอย่างอำเภออมก๋อย การเปลี่ยนแปลงอุณหภูมิกลางวัน–กลางคืนและความชื้นสัมพัทธ์ส่งผลต่อพืชอย่างไร?', 'ไม่ส่งผลต่อการคายน้ำหรือการเกิดโรคพืช', 'ส่งผลต่ออัตราการคายน้ำ การสังเคราะห์แสง และความเสี่ยงโรคเชื้อราเมื่อความชื้นสูง', 'ทำให้ดินมีความชื้นคงที่ 100% ตลอดทั้งวัน', 'ส่งผลเฉพาะกับพืชที่ปลูกในน้ำเท่านั้น', 'B', 'อุณหภูมิและความชื้นสัมพัทธ์กำหนดอัตราการคายน้ำของพืช และหากความชื้นอากาศสูงต่อเนื่องจะเพิ่มความเสี่ยงของโรคพืชจากเชื้อรา'],
            [3, 'ฐานที่ 3 · การควบคุมสภาพแวดล้อมและระบบน้ำ', 'หากตั้งเกณฑ์ความชื้นดินขั้นต่ำไว้ที่ 40% และเซนเซอร์อ่านค่าความชื้นดินได้ 32% ระบบรดน้ำอัตโนมัติควรทำงานอย่างไร?', 'ปิดปั๊มน้ำทันทีเพราะค่าต่ำกว่าเกณฑ์', 'เปิดระบบรดน้ำเพื่อเพิ่มความชื้นดินจนถึงช่วงที่เหมาะสม แล้วจึงหยุดตามเกณฑ์', 'เปิดพัดลมระบายอากาศแทนการรดน้ำเพียงอย่างเดียว', 'ลบข้อมูลเซนเซอร์ทิ้งทั้งหมด', 'B', 'เมื่อความชื้นดิน (32%) ต่ำกว่าเกณฑ์ (40%) ระบบควบคุมแบบมีเงื่อนไขจะสั่งเปิดวาล์ว/ปั๊มน้ำ และควรมีช่วงเผื่อ (Hysteresis) เพื่อป้องกันปั๊มเปิด-ปิดถี่เกินไป'],
            [3, 'ฐานที่ 3 · การควบคุมสภาพแวดล้อมและระบบน้ำ', 'ข้อใดคือข้อดีของการใช้ระบบควบคุมน้ำแบบอัตโนมัติร่วมกับข้อมูลเซนเซอร์เมื่อเทียบกับการรดน้ำตามเวลาตายตัว?', 'ใช้น้ำมากขึ้นแม้ในวันที่ฝนตก', 'ประหยัดน้ำและพลังงาน โดยรดน้ำเฉพาะเมื่อพืชและดินต้องการจริง', 'ไม่ต้องตรวจสอบสภาพอุปกรณ์อีกเลยตลอดอายุการใช้งาน', 'ทำให้พืชไม่ต้องใช้แสงแดดในการเจริญเติบโต', 'B', 'การรดน้ำตามค่าเซนเซอร์จริงช่วยลดการสูญเสียน้ำในวันที่อากาศชื้นหรือฝนตก และให้ปริมาณน้ำสอดคล้องกับความต้องการของพืช'],
            [4, 'ฐานที่ 4 · GLOBE xAIoT แดชบอร์ดและปัญญาประดิษฐ์', 'ลำดับเส้นทางข้อมูล (Data Pipeline) ของระบบ GLOBE xAIoT ข้อใดถูกต้องที่สุด?', 'แดชบอร์ด → ปั๊มน้ำ → เซนเซอร์ → คลาวด์', 'เซนเซอร์ตรวจวัด → ไมโครคอนโทรลเลอร์/เกตเวย์ → ฐานข้อมูลและแดชบอร์ด → การวิเคราะห์ด้วย AI และแจ้งเตือน', 'AI แจ้งเตือน → ติดตั้งโรงเรือน → ลบค่าเซนเซอร์', 'กราฟย้อนหลัง → สายไฟ → อากาศภายนอก', 'B', 'ระบบ AIoT เริ่มจากการเก็บข้อมูลจากเซนเซอร์ ส่งผ่านบอร์ดควบคุมไปยังฐานข้อมูล/แดชบอร์ด แล้วนำข้อมูลมาวิเคราะห์ด้วย AI เพื่อสร้างคำแนะนำหรือสั่งงาน'],
            [4, 'ฐานที่ 4 · GLOBE xAIoT แดชบอร์ดและปัญญาประดิษฐ์', 'เมื่อนำปัญญาประดิษฐ์ (AI) มาช่วยวิเคราะห์ข้อมูลสมาร์ทฟาร์ม สิ่งสำคัญที่ผู้ใช้งานต้องตระหนักคือข้อใด?', 'AI ถูกต้อง 100% เสมอ แม้เซนเซอร์จะเสียหรือไม่ได้สอบเทียบ', 'คุณภาพคำแนะนำของ AI ขึ้นอยู่กับความถูกต้องของข้อมูลเซนเซอร์และบริบทพื้นที่ ควรตรวจสอบร่วมกับการสังเกตจริง', 'AI สามารถทำงานได้โดยไม่ต้องมีข้อมูลใด ๆ เลย', 'เมื่อมี AI แล้วไม่จำเป็นต้องเรียนรู้หลักวิทยาศาสตร์หรือสิ่งแวดล้อม', 'B', 'หลักสำคัญของ AI คือ Garbage In, Garbage Out — ข้อมูลเซนเซอร์ที่แม่นยำและความเข้าใจบริบทพื้นที่ของมนุษย์ยังจำเป็นต่อการตัดสินใจเสมอ'],
            [5, 'ระบบสมาร์ทฟาร์มเดิม · HandySense (NECTEC)', 'บนบอร์ด HandySense ESP32 หากพบว่าเวลาตั้งรดน้ำ (Timer) เพี้ยนหรือรีเซ็ตทุกครั้งหลังไฟดับ ควรตรวจสอบอุปกรณ์ใดเป็นอันดับแรก?', 'ถ่านสำรองวงจรนาฬิกาจริง (RTC) รุ่น Panasonic CR1220 3V', 'หลังคาพลาสติกของโรงเรือน', 'หัวพ่นหมอกปลายสายน้ำหยด', 'รหัสผ่านของหน้าเว็บเบราว์เซอร์เท่านั้น', 'A', 'ถ่าน Panasonic CR1220 3V ทำหน้าที่จ่ายไฟเลี้ยงวงจรนาฬิกาจริง (RTC) ขณะไฟดับ หากถ่านอ่อนหรือหมดจะทำให้เวลาตั้งรดน้ำเพี้ยนหลังไฟดับ'],
            [5, 'ความปลอดภัยไฟฟ้า · ตู้ควบคุม AC 220V', 'ก่อนตรวจสอบขั้วต่อสายไฟในตู้ควบคุมปั๊มน้ำหลัก (RMMADE DZ47-63 C32 / Mitsubishi S-T12) หรือถอดวาล์ว BV2012-32 AC 220V ข้อใดปฏิบัติถูกต้องที่สุด?', 'เปิดฝาตู้แล้วใช้มือเปล่าแตะสายไฟขณะเปิดเบรกเกอร์เพื่อเช็กความร้อน', 'ตัดเบรกเกอร์หลัก (OFF) ติดป้ายเตือน ตรวจวัดว่าไม่มีไฟ AC 220V และดำเนินการโดยช่างไฟฟ้าหรือผู้มีคุณสมบัติเท่านั้น', 'ดูภาพถ่ายภาคสนามแทนผังวงจรแล้วต่อสายใหม่ขณะมีไฟทันที', 'รดน้ำพื้นหน้าตู้ควบคุมให้เปียกก่อนเริ่มงานเพื่อให้เย็นลง', 'B', 'ระบบปั๊มน้ำและวาล์ว BV2012-32 ใช้ไฟ AC 220V ซึ่งมีอันตรายถึงชีวิต ต้องตัดเบรกเกอร์หลัก ยืนยันว่าไม่มีไฟ และให้ผู้มีคุณสมบัติเท่านั้นดำเนินการ'],
        ];
        $stmtQ = $pdo->prepare(
            'INSERT INTO tr_quiz_questions
             (station_no, station_label, prompt, option_a, option_b, option_c, option_d, correct_option, explanation, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($questions as $idx => $q) {
            $stmtQ->execute([$q[0], $q[1], $q[2], $q[3], $q[4], $q[5], $q[6], $q[7], $q[8], $idx + 1]);
        }
    }

    // 4. Seed Master Workshop Manual + 5 existing PDFs from docs-pdf/
    $mCount = (int) $pdo->query('SELECT COUNT(*) FROM tr_materials')->fetchColumn();
    if ($mCount === 0) {
        $materials = [
            [0, 'คู่มือปฏิบัติการเกษตรอัจฉริยะ GLOBE xAIoT (ฉบับสมบูรณ์ B5)', 'คู่มือประกอบกิจกรรมอบรมเชิงปฏิบัติการครบทั้ง 4 ฐาน บูรณาการชัยพฤกษ์โมเดล ฟิสิกส์เกษตรดิจิทัล และแผนผัง TikZ โดยคณะวิทยากร LEQS ทั้ง 4 ท่าน', 'pdf', 'docs-pdf/คู่มือปฏิบัติการเกษตรอัจฉริยะ_GLOBE_xAIoT_โรงเรียนอมก๋อยวิทยาคม.pdf', 0],
            [1, 'สมาร์ทฟาร์มปลอดภัย ต่ออย่างไรไม่ให้ช็อต', 'คู่มือความปลอดภัยไฟฟ้า การติดตั้งกล่องกันน้ำ เบรกเกอร์ คอนแทคเตอร์ และเดินสายเซนเซอร์ในโรงเรือน', 'pdf', 'docs-pdf/สมาร์ทฟาร์มปลอดภัย_ต่ออย่างไรไม่ให้ช็อต.pdf', 1],
            [2, 'วัดให้เป๊ะ รู้ทันอากาศเปลี่ยนบนดอย', 'แนวทางการตรวจวัดสิ่งแวดล้อมตามมาตรฐาน GLOBE สำหรับพื้นที่สูง อ.อมก๋อย อุณหภูมิ ความชื้น และสภาพอากาศ', 'pdf', 'docs-pdf/วัดให้เป๊ะ_รู้ทันอากาศเปลี่ยนบนดอย_(2).pdf', 2],
            [3, 'คุมโรงเรือนอัตโนมัติยังไง ไม่ให้ปั๊มพัง', 'หลักการตั้งเกณฑ์ Hysteresis, การควบคุมวาล์วไฟฟ้า BV2012-32 และป้องกันปั๊มน้ำทำงานหนักเกินจำเป็น', 'pdf', 'docs-pdf/คุมโรงเรือนอัตโนมัติยังไง_ไม่ให้ปั๊มพัง.pdf', 3],
            [4, 'จากเลขชวนงง สู่ AI ช่วยดูแลฟาร์ม', 'การเปลี่ยนข้อมูลเซนเซอร์เป็นแดชบอร์ด กราฟแนวโน้ม ค่า VPD และการใช้ปัญญาประดิษฐ์วิเคราะห์สุขภาพพืช', 'pdf', 'docs-pdf/จากเลขชวนงง_สู่_AI_ช่วยดูแลฟาร์ม.pdf', 4],
            [4, 'ทำไม AI เปิดปั๊มรดน้ำเองไม่ได้ (Safety & Human-in-the-Loop)', 'เหตุผลด้านวิศวกรรมและความปลอดภัยในการออกแบบระบบ AIoT ให้มนุษย์ร่วมกำกับดูแลก่อนสั่งงานอุปกรณ์กำลังสูง', 'pdf', 'docs-pdf/ทำไม_AI_เปิดปั๊มรดน้ำเองไม่ได้_(2).pdf', 5],
        ];
        $stmtM = $pdo->prepare(
            'INSERT INTO tr_materials (station_no, title, description, category, file_path, sort_order, is_published)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($materials as $m) {
            $stmtM->execute($m);
        }
    }

    // 5. Seed 6 real field photos from assets/images/field/
    $gCount = (int) $pdo->query('SELECT COUNT(*) FROM tr_gallery')->fetchColumn();
    if ($gCount === 0) {
        $gallery = [
            ['ภาพรวมระบบ Smart Farm โรงเรียนอมก๋อยวิทยาคม', 'การสำรวจพื้นที่และโครงสร้างโรงเรือนเกษตรประณีตจริงก่อนการอบรม', 'assets/images/field/system-overview.jpg', 1, 1],
            ['บอร์ดควบคุม ESP32 HandySense (NECTEC)', 'ตรวจสอบบอร์ดควบคุมเดิม ถ่าน RTC และขั้วต่อสัญญาณเซนเซอร์', 'assets/images/field/esp32-handysense-board.jpg', 1, 2],
            ['ตู้ควบคุมปั๊มน้ำหลัก AC 220V', 'ตรวจสอบเบรกเกอร์ RMMADE DZ47-63 และคอนแทคเตอร์ Mitsubishi S-T12', 'assets/images/field/pump-control-cabinet.jpg', 1, 3],
            ['รายละเอียดภายในตู้ควบคุมไฟฟ้า', 'ตรวจเช็กการเดินสายไฟและความปลอดภัยภายในตู้ควบคุมหลัก', 'assets/images/field/control-cabinet-detail.jpg', 1, 4],
            ['ตู้รีเลย์ควบคุมย่อย (Sub-Control Relay Box)', 'จุดเชื่อมต่อรีเลย์สั่งงานโซนให้น้ำในโรงเรือน', 'assets/images/field/sub-control-relay-box.jpg', 3, 5],
            ['ตู้และชุดวาล์วไฟฟ้า Motorized Ball Valve', 'จุดติดตั้งวาล์วไฟฟ้า BV2012-32 สำหรับควบคุมการจ่ายน้ำแต่ละโซน', 'assets/images/field/valve-enclosure.jpg', 3, 6],
        ];
        $stmtG = $pdo->prepare(
            'INSERT INTO tr_gallery (title, caption, file_path, station_no, sort_order, is_published)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        foreach ($gallery as $g) {
            $stmtG->execute($g);
        }
    }
}

function tr_get_settings(?PDO $pdo = null): array
{
    $pdo = $pdo ?? tr_pdo();
    $defaults = [
        'pretest_open' => '1',
        'posttest_open' => '1',
        'onsite_reg_open' => '1',
        'eval_open' => '1',
        'cert_auto_unlock' => '1',
        'event_title' => 'โครงการอบรมเชิงปฏิบัติการ GLOBE xAIoT · โรงเรียนอมก๋อยวิทยาคม',
        'event_date_th' => '31 มกราคม พ.ศ. 2570',
        'event_venue' => 'ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่',
        'director_name' => 'นายทัณฑธร อินทะวงศ์',
        'director_title' => 'ผู้อำนวยการโรงเรียนอมก๋อยวิทยาคม',
        'leqs_signer_name' => 'ผศ.ดร.ชีวะ ทัศนา',
        'leqs_signer_title' => 'หัวหน้าหน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) มรภ.รำไพพรรณี',
    ];
    if (!$pdo) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM tr_settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = (string) $row['setting_value'];
        }
    } catch (Throwable $e) {
        // fallback to defaults
    }
    return $defaults;
}

function tr_set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO tr_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['k' => $key, 'v' => $value]);
}

function tr_eval_token(int $participantId): string
{
    return hash('sha256', TR_EVAL_SALT . '|' . $participantId);
}

function tr_participant_progress(PDO $pdo, int $participantId): array
{
    $stmtQ = $pdo->prepare('SELECT quiz_type, score, total_questions, submitted_at FROM tr_quiz_attempts WHERE participant_id = ?');
    $stmtQ->execute([$participantId]);
    $pretest = null;
    $posttest = null;
    foreach ($stmtQ->fetchAll() as $row) {
        if ($row['quiz_type'] === 'pretest') {
            $pretest = $row;
        } elseif ($row['quiz_type'] === 'posttest') {
            $posttest = $row;
        }
    }

    $token = tr_eval_token($participantId);
    $stmtE = $pdo->prepare('SELECT id, created_at FROM tr_evaluations WHERE anonymous_token = ? LIMIT 1');
    $stmtE->execute([$token]);
    $evaluation = $stmtE->fetch() ?: null;

    $stmtA = $pdo->prepare('SELECT station_no FROM tr_attendance WHERE participant_id = ?');
    $stmtA->execute([$participantId]);
    $stations = array_map('intval', $stmtA->fetchAll(PDO::FETCH_COLUMN));

    $stmtC = $pdo->prepare('SELECT * FROM tr_certificates WHERE participant_id = ? LIMIT 1');
    $stmtC->execute([$participantId]);
    $certificate = $stmtC->fetch() ?: null;

    $doneSteps = 1; // logged in / checked in
    if ($pretest) $doneSteps++;
    if ($posttest) $doneSteps++;
    if ($evaluation) $doneSteps++;
    if ($certificate && $certificate['status'] === 'approved') $doneSteps++;

    return [
        'pretest' => $pretest,
        'posttest' => $posttest,
        'has_pretest' => $pretest !== null,
        'has_posttest' => $posttest !== null,
        'has_evaluation' => $evaluation !== null,
        'stations_checked' => $stations,
        'certificate' => $certificate,
        'eligible_for_cert' => ($pretest !== null && $posttest !== null && $evaluation !== null),
        'progress_percent' => (int) round(($doneSteps / 5) * 100),
    ];
}

function tr_check_and_issue_certificate(PDO $pdo, int $participantId, ?int $issuedBy = null, bool $force = false): ?array
{
    $stmtExist = $pdo->prepare('SELECT * FROM tr_certificates WHERE participant_id = ? LIMIT 1');
    $stmtExist->execute([$participantId]);
    $existing = $stmtExist->fetch();
    if ($existing) {
        return $existing;
    }

    $settings = tr_get_settings($pdo);
    $progress = tr_participant_progress($pdo, $participantId);

    if (!$force) {
        if (($settings['cert_auto_unlock'] ?? '1') !== '1') {
            return null;
        }
        if (!$progress['eligible_for_cert']) {
            return null;
        }
    }

    $maxId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM tr_certificates')->fetchColumn();
    $seq = $maxId + 1;
    $certNo = sprintf('LEQS-OMKOI-2570-%03d', $seq);
    $verifyToken = strtoupper(bin2hex(random_bytes(8)));

    $stmtIns = $pdo->prepare(
        'INSERT INTO tr_certificates (participant_id, cert_no, verify_token, status, issued_by)
         VALUES (:pid, :cno, :tok, \'approved\', :by)'
    );
    $stmtIns->execute([
        'pid' => $participantId,
        'cno' => $certNo,
        'tok' => $verifyToken,
        'by' => $issuedBy,
    ]);

    $pdo->prepare("UPDATE tr_participants SET status = 'completed' WHERE id = ?")->execute([$participantId]);

    $stmtExist->execute([$participantId]);
    return $stmtExist->fetch() ?: null;
}

function tr_current_student(?PDO $pdo = null): ?array
{
    $sid = $_SESSION['tr_student_id'] ?? null;
    if (!is_int($sid) && !ctype_digit((string) $sid)) {
        return null;
    }
    $pdo = $pdo ?? tr_pdo();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM tr_participants WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $sid]);
    $student = $stmt->fetch();
    if (!$student) {
        unset($_SESSION['tr_student_id']);
        return null;
    }
    $student['progress'] = tr_participant_progress($pdo, (int) $student['id']);
    return $student;
}

function tr_login_student(PDO $pdo, string $studentCode, string $pinCode): array
{
    $code = strtoupper(trim($studentCode));
    $pin = trim($pinCode);
    if ($code === '' || $pin === '') {
        return ['ok' => false, 'error' => 'กรุณากรอกรหัสผู้เข้าอบรมและรหัส PIN 4 หลัก'];
    }

    $stmt = $pdo->prepare('SELECT * FROM tr_participants WHERE UPPER(student_code) = ? LIMIT 1');
    $stmt->execute([$code]);
    $student = $stmt->fetch();
    if (!$student || !hash_equals((string) $student['pin_code'], $pin)) {
        return ['ok' => false, 'error' => 'รหัสผู้เข้าอบรมหรือ PIN 4 หลักไม่ถูกต้อง'];
    }

    $pid = (int) $student['id'];
    if ($student['status'] === 'registered') {
        $pdo->prepare("UPDATE tr_participants SET status = 'checked_in', checked_in_at = NOW() WHERE id = ?")->execute([$pid]);
    }
    $pdo->prepare('INSERT IGNORE INTO tr_attendance (participant_id, station_no) VALUES (?, 0)')->execute([$pid]);

    $_SESSION['tr_student_id'] = $pid;
    return ['ok' => true, 'student' => tr_current_student($pdo)];
}

function tr_generate_next_student_code(PDO $pdo): string
{
    $rows = $pdo->query("SELECT student_code FROM tr_participants WHERE student_code LIKE 'OM%'")->fetchAll(PDO::FETCH_COLUMN);
    $maxNum = 0;
    foreach ($rows as $code) {
        if (preg_match('/^OM(\d+)$/i', (string) $code, $m)) {
            $n = (int) $m[1];
            if ($n > $maxNum) {
                $maxNum = $n;
            }
        }
    }
    return sprintf('OM%02d', $maxNum + 1);
}

function tr_register_onsite(PDO $pdo, string $prefix, string $fullName, string $classLevel, int $groupNo, string $pinCode): array
{
    $settings = tr_get_settings($pdo);
    if (($settings['onsite_reg_open'] ?? '1') !== '1') {
        return ['ok' => false, 'error' => 'ระบบปิดรับลงทะเบียนเพิ่มหน้างานชั่วคราว กรุณาติดต่อวิทยากร'];
    }

    $prefix = trim($prefix);
    $fullName = trim($fullName);
    $classLevel = trim($classLevel) !== '' ? trim($classLevel) : 'ม.ปลาย';
    $groupNo = in_array($groupNo, [1, 2], true) ? $groupNo : 1;
    $pinCode = trim($pinCode);

    if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 140) {
        return ['ok' => false, 'error' => 'กรุณากรอกชื่อ-นามสกุลให้ถูกต้อง (ไม่เกิน 140 ตัวอักษร)'];
    }
    if (!preg_match('/^\d{4}$/', $pinCode)) {
        return ['ok' => false, 'error' => 'กรุณาตั้งรหัส PIN เป็นตัวเลข 4 หลัก (เช่น 2570)'];
    }

    $studentCode = tr_generate_next_student_code($pdo);
    $stmt = $pdo->prepare(
        "INSERT INTO tr_participants (student_code, pin_code, prefix, full_name, class_level, group_no, registration_source, status, checked_in_at)
         VALUES (:code, :pin, :prefix, :name, :cls, :grp, 'onsite', 'checked_in', NOW())"
    );
    $stmt->execute([
        'code' => $studentCode,
        'pin' => $pinCode,
        'prefix' => $prefix,
        'name' => $fullName,
        'cls' => $classLevel,
        'grp' => $groupNo,
    ]);
    $pid = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT IGNORE INTO tr_attendance (participant_id, station_no) VALUES (?, 0)')->execute([$pid]);

    $_SESSION['tr_student_id'] = $pid;
    return [
        'ok' => true,
        'student_code' => $studentCode,
        'pin_code' => $pinCode,
        'student' => tr_current_student($pdo),
    ];
}

function tr_logout_student(): void
{
    unset($_SESSION['tr_student_id']);
}

// --- Admin Auth Helpers ---

function tr_current_admin(?PDO $pdo = null): ?array
{
    $aid = $_SESSION['tr_admin_id'] ?? null;
    if (!is_int($aid) && !ctype_digit((string) $aid)) {
        return null;
    }
    $pdo = $pdo ?? tr_pdo();
    if (!$pdo) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, username, full_name, role, is_active, last_login_at FROM tr_users WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int) $aid]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['tr_admin_id']);
        return null;
    }
    return $admin;
}

function tr_require_admin(string $loginUrl = 'login.php'): array
{
    $admin = tr_current_admin();
    if (!$admin) {
        header('Location: ' . $loginUrl, true, 302);
        exit;
    }
    return $admin;
}

function tr_login_admin(PDO $pdo, string $username, string $password): array
{
    $u = trim($username);
    if ($u === '' || $password === '') {
        return ['ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'];
    }
    $stmt = $pdo->prepare('SELECT * FROM tr_users WHERE username = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$u]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }
    session_regenerate_id(true);
    $_SESSION['tr_admin_id'] = (int) $user['id'];
    $pdo->prepare('UPDATE tr_users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);
    return ['ok' => true, 'admin' => tr_current_admin($pdo)];
}

function tr_logout_admin(): void
{
    unset($_SESSION['tr_admin_id']);
}

function tr_display_name(array $participant): string
{
    $prefix = trim((string) ($participant['prefix'] ?? ''));
    $name = trim((string) ($participant['full_name'] ?? ''));
    return $prefix !== '' ? ($prefix . $name) : $name;
}
