<?php
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/../includes/database/connection.php';
if (is_file(__DIR__ . '/../includes/database/evaluation_schema.php')) {
    require_once __DIR__ . '/../includes/database/evaluation_schema.php';
}

$pageTitle = 'แบบประเมินกิจกรรม (5 หัวใจ) | GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม';
$pageStylesheet = '../assets/css/evaluation.css';

if (empty($_SESSION['evaluation_csrf'])) {
    $_SESSION['evaluation_csrf'] = bin2hex(random_bytes(32));
}

$defaultQuestions = [
    ['id' => 1, 'question_text' => 'ความพึงพอใจโดยรวมต่อโครงการอบรมเชิงปฏิบัติการ', 'category' => 'ความพึงพอใจโดยรวม'],
    ['id' => 2, 'question_text' => 'ความชัดเจนและความน่าสนใจของเนื้อหาและสื่อการสอนทั้ง 4 ฐาน', 'category' => 'เนื้อหาและสื่อการสอน'],
    ['id' => 3, 'question_text' => 'ความเหมาะสมของอุปกรณ์และกิจกรรมฝึกปฏิบัติจริง', 'category' => 'กิจกรรมฝึกปฏิบัติ'],
    ['id' => 4, 'question_text' => 'การถ่ายทอดความรู้และการดูแลของทีมวิทยากร LEQS', 'category' => 'วิทยากร'],
    ['id' => 5, 'question_text' => 'ความมั่นใจในการนำความรู้ GLOBE xAIoT ไปประยุกต์ใช้จริง', 'category' => 'การนำไปประยุกต์ใช้'],
];

$heartLabels = [
    1 => '1 หัวใจ · น้อยที่สุด',
    2 => '2 หัวใจ · น้อย',
    3 => '3 หัวใจ · ปานกลาง',
    4 => '4 หัวใจ · มาก',
    5 => '5 หัวใจ · มากที่สุด',
];

$roles = [
    'นักเรียน' => 'นักเรียน',
    'ครู / บุคลากร' => 'ครู / บุคลากร',
    'ผู้สังเกตการณ์ / อื่น ๆ' => 'ผู้สังเกตการณ์ / อื่น ๆ',
];

$databaseConfigured = isDatabaseConfigured();
$questions = $defaultQuestions;
$pdo = null;
$systemMessage = null;

if ($databaseConfigured) {
    try {
        $pdo = getDatabaseConnection();
        if (function_exists('ensureEvaluationSchema')) {
            ensureEvaluationSchema($pdo);
        }
        $qStmt = $pdo->query(
            'SELECT id, question_text, category
             FROM eval_questions
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $dbQuestions = $qStmt->fetchAll();
        if ($dbQuestions !== []) {
            $questions = $dbQuestions;
        }
    } catch (Throwable $exception) {
        error_log('Could not load evaluation questions: ' . $exception->getMessage());
        $systemMessage = 'ไม่สามารถเชื่อมต่อฐานข้อมูลคำถามแบบประเมินได้ชั่วคราว (แสดงคำถามมาตรฐาน)';
    }
}

$errors = [];
$success = isset($_GET['submitted']);
$participantName = '';
$participantRole = 'นักเรียน';
$submittedRatings = [];
$feedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['evaluation_csrf'], $submittedToken)) {
        http_response_code(403);
        $errors[] = 'เซสชันหมดอายุหรือแบบฟอร์มไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วส่งอีกครั้ง';
    } else {
        $rawName = $_POST['participant_name'] ?? '';
        $participantName = is_string($rawName) ? trim($rawName) : '';
        if (mb_strlen($participantName, 'UTF-8') > 120) {
            $errors[] = 'ชื่อผู้ประเมินต้องมีความยาวไม่เกิน 120 ตัวอักษร';
        }

        $rawRole = $_POST['participant_role'] ?? 'นักเรียน';
        $participantRole = is_string($rawRole) && array_key_exists($rawRole, $roles) ? $rawRole : 'นักเรียน';

        $rawRatings = $_POST['ratings'] ?? [];
        if (!is_array($rawRatings)) {
            $rawRatings = [];
        }

        foreach ($questions as $q) {
            $qId = (int) $q['id'];
            $val = $rawRatings[$qId] ?? $rawRatings[(string) $qId] ?? '';
            if (!is_string($val) || !in_array($val, ['1', '2', '3', '4', '5'], true)) {
                $errors[] = 'กรุณาให้คะแนนหัวใจข้อ: ' . $q['question_text'];
                continue;
            }
            $submittedRatings[$qId] = (int) $val;
        }

        $rawFeedback = $_POST['feedback'] ?? '';
        if (!is_string($rawFeedback)) {
            $errors[] = 'รูปแบบข้อเสนอแนะไม่ถูกต้อง';
        } else {
            $feedback = trim($rawFeedback);
            if (mb_strlen($feedback, 'UTF-8') > 1000) {
                $errors[] = 'ข้อเสนอแนะต้องมีความยาวไม่เกิน 1,000 ตัวอักษร';
            }
        }

        if ($errors === []) {
            try {
                if (!$pdo) {
                    $pdo = getDatabaseConnection();
                    if (function_exists('ensureEvaluationSchema')) {
                        ensureEvaluationSchema($pdo);
                    }
                }

                $ratingValues = array_values($submittedRatings);
                $avgRating = (int) max(1, min(5, round(array_sum($ratingValues) / max(1, count($ratingValues)))));

                // Inspect columns on activity_evaluations for full backward compatibility
                $colRows = $pdo->query('SHOW COLUMNS FROM activity_evaluations')->fetchAll();
                $existingCols = [];
                foreach ($colRows as $col) {
                    $existingCols[(string) $col['Field']] = true;
                }

                $insertCols = [];
                $insertParams = [];

                $legacyMap = [
                    'organization' => $ratingValues[0] ?? $avgRating,
                    'learning' => $ratingValues[1] ?? $avgRating,
                    'hands_on' => $ratingValues[2] ?? $avgRating,
                    'overall' => $ratingValues[0] ?? $avgRating,
                    'overall_rating' => $ratingValues[0] ?? $avgRating,
                    'content_rating' => $ratingValues[1] ?? $avgRating,
                    'hands_on_rating' => $ratingValues[2] ?? $avgRating,
                    'instructor_rating' => $ratingValues[3] ?? $avgRating,
                    'confidence_rating' => $ratingValues[4] ?? $avgRating,
                ];
                foreach ($legacyMap as $colName => $colVal) {
                    if (isset($existingCols[$colName])) {
                        $insertCols[] = $colName;
                        $insertParams[$colName] = $colVal;
                    }
                }
                if (isset($existingCols['participant_name'])) {
                    $insertCols[] = 'participant_name';
                    $insertParams['participant_name'] = $participantName !== '' ? $participantName : 'ผู้เข้าร่วมไม่ระบุชื่อ';
                }
                if (isset($existingCols['participant_role'])) {
                    $insertCols[] = 'participant_role';
                    $insertParams['participant_role'] = $participantRole;
                }
                if (isset($existingCols['feedback'])) {
                    $insertCols[] = 'feedback';
                    $insertParams['feedback'] = $feedback === '' ? null : $feedback;
                }
                if (isset($existingCols['comment'])) {
                    $insertCols[] = 'comment';
                    $insertParams['comment'] = $feedback === '' ? null : $feedback;
                }

                $pdo->beginTransaction();
                $placeholders = array_map(static fn(string $c): string => ':' . $c, $insertCols);
                $stmt = $pdo->prepare(
                    'INSERT INTO activity_evaluations (' . implode(', ', $insertCols) . ')
                     VALUES (' . implode(', ', $placeholders) . ')'
                );
                $stmt->execute($insertParams);
                $evaluationId = (int) $pdo->lastInsertId();

                $ansStmt = $pdo->prepare(
                    'INSERT INTO eval_answers (evaluation_id, question_id, rating)
                     VALUES (:evaluation_id, :question_id, :rating)'
                );
                foreach ($submittedRatings as $qId => $score) {
                    $ansStmt->execute([
                        'evaluation_id' => $evaluationId,
                        'question_id' => $qId,
                        'rating' => $score,
                    ]);
                }
                $pdo->commit();

                $_SESSION['evaluation_csrf'] = bin2hex(random_bytes(32));
                header('Location: evaluation.php?submitted=1', true, 303);
                exit;
            } catch (Throwable $exception) {
                if ($pdo && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Activity evaluation could not be saved: ' . $exception->getMessage());
                $systemMessage = 'บันทึกแบบประเมินไม่สำเร็จ ระบบไม่สามารถเชื่อมต่อหรือบันทึกลงฐานข้อมูลได้ กรุณาลองใหม่ภายหลัง';
            }
        }
    }
}

if (!$databaseConfigured && $systemMessage === null && !$success) {
    $systemMessage = 'ระบบจัดเก็บผลประเมินยังไม่ได้ตั้งค่า กรุณาติดต่อผู้ดูแลเว็บไซต์';
}

$isHomePage = false;
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="evaluation-page">
  <section class="evaluation-hero">
    <span class="kicker">5-Heart Workshop Evaluation · GLOBE xAIoT</span>
    <h1>แบบประเมินกิจกรรม</h1>
    <p>ให้คะแนนความประทับใจด้วย <strong>5 หัวใจ</strong> เพื่อช่วยให้ทีมวิทยากร LEQS มหาวิทยาลัยราชภัฏรำไพพรรณี พัฒนากิจกรรม GLOBE xAIoT โรงเรียนอมก๋อยวิทยาคม ให้ดียิ่งขึ้น</p>
    <div class="eval-hero-links">
      <a class="eval-admin-link" href="evaluation_admin.php">จัดการคำถามแบบประเมิน / ดูผลสรุป (วิทยากร) →</a>
    </div>
  </section>

  <section class="evaluation-card" aria-labelledby="evaluation-form-title">
    <h2 id="evaluation-form-title">ให้คะแนนหัวใจในแต่ละหัวข้อ</h2>
    <p class="scale-hint">ระดับคะแนน: ♥ 1 น้อยที่สุด · ♥♥ 2 น้อย · ♥♥♥ 3 ปานกลาง · ♥♥♥♥ 4 มาก · ♥♥♥♥♥ 5 มากที่สุด</p>

    <?php if ($success): ?>
      <div class="form-notice success" role="status">ขอบคุณสำหรับทุกดวงใจและข้อเสนอแนะ! ระบบบันทึกแบบประเมินของคุณเรียบร้อยแล้ว ♥</div>
    <?php endif; ?>
    <?php if ($systemMessage !== null): ?>
      <div class="form-notice warning" role="alert"><?= htmlspecialchars($systemMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
      <div class="form-notice warning" role="alert">
        <strong>กรุณาตรวจสอบข้อมูล</strong>
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="evaluation.php" id="evaluation-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['evaluation_csrf'], ENT_QUOTES, 'UTF-8') ?>" />

      <div class="eval-meta-grid">
        <label>ชื่อผู้ประเมิน <span>(ไม่บังคับ — เว้นว่างได้หากต้องการไม่ระบุชื่อ)</span>
          <input type="text" name="participant_name" maxlength="120" placeholder="เช่น นักเรียนกลุ่มที่ 1 หรือเว้นว่าง" value="<?= htmlspecialchars($participantName, ENT_QUOTES, 'UTF-8') ?>" />
        </label>
        <label>สถานะผู้เข้าร่วม
          <select name="participant_role">
            <?php foreach ($roles as $rKey => $rLabel): ?>
              <option value="<?= htmlspecialchars($rKey, ENT_QUOTES, 'UTF-8') ?>" <?= $participantRole === $rKey ? 'selected' : '' ?>>
                <?= htmlspecialchars($rLabel, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <?php foreach ($questions as $idx => $q): ?>
        <?php
        $qId = (int) $q['id'];
        $selectedVal = $submittedRatings[$qId] ?? 0;
        ?>
        <fieldset class="rating-field heart-field" data-heart-group>
          <span class="eval-cat-tag"><?= htmlspecialchars((string) ($q['category'] ?? 'ความพึงพอใจ'), ENT_QUOTES, 'UTF-8') ?></span>
          <legend><?= ($idx + 1) ?>. <?= htmlspecialchars((string) $q['question_text'], ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">*</span></legend>

          <div class="heart-rating-row">
            <div class="heart-options" role="radiogroup" aria-label="<?= htmlspecialchars((string) $q['question_text'], ENT_QUOTES, 'UTF-8') ?>">
              <?php for ($score = 1; $score <= 5; $score++): ?>
                <?php $inputId = "q-{$qId}-heart-{$score}"; ?>
                <label
                  class="heart-btn <?= $selectedVal >= $score ? 'is-filled' : '' ?>"
                  for="<?= $inputId ?>"
                  data-heart-value="<?= $score ?>"
                  title="<?= htmlspecialchars($heartLabels[$score], ENT_QUOTES, 'UTF-8') ?>"
                >
                  <input
                    id="<?= $inputId ?>"
                    class="sr-only"
                    type="radio"
                    name="ratings[<?= $qId ?>]"
                    value="<?= $score ?>"
                    required
                    <?= $selectedVal === $score ? 'checked' : '' ?>
                    aria-label="<?= htmlspecialchars($heartLabels[$score], ENT_QUOTES, 'UTF-8') ?>"
                  />
                  <svg class="heart-svg" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                  </svg>
                </label>
              <?php endfor; ?>
            </div>
            <span class="heart-live-label" data-heart-label aria-live="polite">
              <?= $selectedVal > 0 ? htmlspecialchars($heartLabels[$selectedVal], ENT_QUOTES, 'UTF-8') : 'แตะที่หัวใจเพื่อให้คะแนน' ?>
            </span>
          </div>
        </fieldset>
      <?php endforeach; ?>

      <label class="feedback-field" for="feedback">ข้อเสนอแนะเพิ่มเติม <span>(ไม่บังคับ)</span></label>
      <textarea id="feedback" name="feedback" rows="4" maxlength="1000" placeholder="เขียนข้อเสนอแนะ สิ่งที่ประทับใจ หรือหัวข้อที่อยากให้เพิ่มเติม"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></textarea>

      <div class="form-footer">
        <a class="eval-admin-link" href="evaluation_admin.php">จัดการคำถามแบบประเมิน / ดูผลสรุป (วิทยากร) →</a>
        <button class="button button-primary" type="submit" <?= !$databaseConfigured ? 'disabled' : '' ?>>ส่งแบบประเมินหัวใจ <span>♥</span></button>
      </div>
    </form>
  </section>
</main>

<script src="../assets/js/evaluation.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
