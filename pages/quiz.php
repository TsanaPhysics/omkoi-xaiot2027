<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

$pdo = tr_pdo();
$settings = tr_get_settings($pdo);

$requestedMode = $forcedQuizMode ?? ($_GET['mode'] ?? $_POST['quiz_type'] ?? 'pretest');
$quizType = in_array($requestedMode, ['pretest', 'posttest'], true) ? $requestedMode : 'pretest';
$isQuizOpen = ($quizType === 'pretest')
    ? (($settings['pretest_open'] ?? '1') === '1')
    : (($settings['posttest_open'] ?? '1') === '1');

$errors = [];
$loginMsg = null;
$result = null;
$submittedAnswers = [];
$autoCertIssued = null;

// Quick inline PIN login inside quiz page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_pin_login' && $pdo) {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่';
    } else {
        $res = tr_login_student($pdo, (string) ($_POST['student_code'] ?? ''), (string) ($_POST['pin_code'] ?? ''));
        if ($res['ok']) {
            $loginMsg = 'ยืนยันตัวตนสำเร็จ: ' . tr_display_name($res['student']) . ' (' . $res['student']['student_code'] . ')';
        } else {
            $errors[] = $res['error'];
        }
    }
}

$student = tr_current_student($pdo);

// Load questions from DB
$questions = [];
if ($pdo) {
    $rows = $pdo->query('SELECT * FROM tr_quiz_questions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    foreach ($rows as $r) {
        $questions[(int) $r['id']] = [
            'id' => (int) $r['id'],
            'station' => (string) $r['station_label'],
            'prompt' => (string) $r['prompt'],
            'options' => [
                'A' => (string) $r['option_a'],
                'B' => (string) $r['option_b'],
                'C' => (string) $r['option_c'],
                'D' => (string) $r['option_d'],
            ],
            'answer' => strtoupper((string) $r['correct_option']),
            'explanation' => (string) $r['explanation'],
        ];
    }
}

// Check existing attempt for logged-in student
$existingAttempt = null;
if ($pdo && $student) {
    $stmtEx = $pdo->prepare('SELECT * FROM tr_quiz_attempts WHERE participant_id = ? AND quiz_type = ? LIMIT 1');
    $stmtEx->execute([(int) $student['id'], $quizType]);
    $existingAttempt = $stmtEx->fetch() ?: null;
    if ($existingAttempt) {
        $stmtAns = $pdo->prepare('SELECT question_id, selected_option FROM tr_quiz_answers WHERE attempt_id = ?');
        $stmtAns->execute([(int) $existingAttempt['id']]);
        foreach ($stmtAns->fetchAll() as $a) {
            $submittedAnswers[(int) $a['question_id']] = (string) $a['selected_option'];
        }
        $result = [
            'score' => (int) $existingAttempt['score'],
            'total' => (int) $existingAttempt['total_questions'],
            'percent' => (int) round(((int) $existingAttempt['score'] / max(1, (int) $existingAttempt['total_questions'])) * 100),
            'submitted_at' => (string) $existingAttempt['submitted_at'],
        ];
    }
}

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_quiz') {
    if (!tr_verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'เซสชันหมดอายุ กรุณาโหลดหน้าใหม่แล้วส่งคำตอบอีกครั้ง';
    } elseif (!$isQuizOpen) {
        $errors[] = 'ขณะนี้วิทยากรปิดรับส่งแบบทดสอบชุดนี้ชั่วคราว';
    } elseif (!$student) {
        $errors[] = 'กรุณายืนยันตัวตนด้วยรหัสประจำตัวและ PIN 4 หลักก่อนส่งคำตอบ';
    } elseif ($existingAttempt) {
        $errors[] = 'คุณได้ส่งแบบทดสอบชุดนี้ไปแล้ว (หากต้องการทำใหม่กรุณาแจ้งวิทยากรรีเซ็ตในระบบหลังบ้าน)';
    } elseif ($questions === []) {
        $errors[] = 'ไม่พบข้อสอบในระบบ';
    } else {
        $qIndex = 0;
        foreach ($questions as $qId => $qData) {
            $qIndex++;
            $ans = $_POST['q'][$qId] ?? '';
            if (!is_string($ans) || !array_key_exists($ans, $qData['options'])) {
                $errors[] = "กรุณาเลือกคำตอบข้อที่ {$qIndex}";
            } else {
                $submittedAnswers[$qId] = $ans;
            }
        }

        if ($errors === [] && $pdo) {
            $score = 0;
            $total = count($questions);
            foreach ($questions as $qId => $qData) {
                if (($submittedAnswers[$qId] ?? '') === $qData['answer']) {
                    $score++;
                }
            }

            try {
                $pdo->beginTransaction();
                $stmtIns = $pdo->prepare(
                    'INSERT INTO tr_quiz_attempts (participant_id, quiz_type, score, total_questions)
                     VALUES (:pid, :qtype, :score, :total)'
                );
                $stmtIns->execute([
                    'pid' => (int) $student['id'],
                    'qtype' => $quizType,
                    'score' => $score,
                    'total' => $total,
                ]);
                $attemptId = (int) $pdo->lastInsertId();

                $stmtAnsIns = $pdo->prepare(
                    'INSERT INTO tr_quiz_answers (attempt_id, question_id, selected_option, is_correct)
                     VALUES (:aid, :qid, :sel, :ok)'
                );
                foreach ($questions as $qId => $qData) {
                    $sel = $submittedAnswers[$qId];
                    $stmtAnsIns->execute([
                        'aid' => $attemptId,
                        'qid' => $qId,
                        'sel' => $sel,
                        'ok' => ($sel === $qData['answer']) ? 1 : 0,
                    ]);
                }

                // Also write summary to legacy table if exists for backward compatibility
                try {
                    $pdo->prepare(
                        'INSERT INTO workshop_quiz_results (quiz_type, participant_name, student_group, score, total_questions)
                         VALUES (:t, :n, :g, :s, :tot)'
                    )->execute([
                        't' => $quizType,
                        'n' => tr_display_name($student),
                        'g' => (int) $student['group_no'],
                        's' => $score,
                        'tot' => $total,
                    ]);
                } catch (Throwable $ignore) {
                }

                $pdo->commit();

                $autoCertIssued = tr_check_and_issue_certificate($pdo, (int) $student['id']);
                $student = tr_current_student($pdo);
                $existingAttempt = ['id' => $attemptId];
                $result = [
                    'score' => $score,
                    'total' => $total,
                    'percent' => (int) round(($score / max(1, $total)) * 100),
                    'submitted_at' => date('Y-m-d H:i:s'),
                ];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Quiz save failed: ' . $e->getMessage());
                $errors[] = 'บันทึกผลสอบไม่สำเร็จ กรุณาลองอีกครั้ง';
            }
        }
    }
}

$isHomePage = false;
$pageTitle = ($quizType === 'pretest' ? 'แบบทดสอบก่อนเรียน (Pre-test)' : 'แบบทดสอบหลังเรียน (Post-test)') . ' | GLOBE xAIoT';
$pageStylesheet = '../assets/css/learning.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="learning-page quiz-page">
  <section class="learning-hero quiz-hero">
    <span class="kicker">GLOBE xAIoT Assessment · <?= count($questions) ?> ข้อ ครอบคลุม 4 ฐาน + HandySense &amp; ความปลอดภัยไฟฟ้า</span>
    <h1><?= $quizType === 'pretest' ? 'แบบทดสอบก่อนเรียน (Pre-test)' : 'แบบทดสอบหลังเรียน (Post-test)' ?></h1>
    <p>ระบบเชื่อมผลคะแนนกับรหัสผู้เข้าอบรมรายบุคคลเพื่อวิเคราะห์ความก้าวหน้าและปลดล็อกเกียรติบัตรอัตโนมัติเมื่อทำครบตามเงื่อนไข</p>
    <div class="quiz-mode-switch" role="navigation" aria-label="เลือกประเภทแบบทดสอบ">
      <a class="quiz-mode-pill <?= $quizType === 'pretest' ? 'is-active' : '' ?>" href="pretest.php">แบบทดสอบก่อนเรียน (Pre-test)</a>
      <a class="quiz-mode-pill <?= $quizType === 'posttest' ? 'is-active' : '' ?>" href="posttest.php">แบบทดสอบหลังเรียน (Post-test)</a>
    </div>
  </section>

  <?php if ($loginMsg): ?>
    <div class="portal-alert success"><?= tr_e($loginMsg) ?></div>
  <?php endif; ?>

  <?php if ($autoCertIssued): ?>
    <div class="portal-alert success">
      🎉 ยินดีด้วย! คุณทำครบ Pre-test + Post-test + แบบประเมินแล้ว ระบบปลดล็อกเกียรติบัตรเลขที่ <strong><?= tr_e($autoCertIssued['cert_no']) ?></strong> ให้อัตโนมัติ → <a href="certificate.php" style="text-decoration:underline;font-weight:800;">คลิกรับเกียรติบัตรทันที 🎓</a>
    </div>
  <?php endif; ?>

  <?php if (!$isQuizOpen && $result === null): ?>
    <div class="portal-alert warning">ขณะนี้วิทยากรยังปิดรับส่ง <?= $quizType === 'pretest' ? 'Pre-test' : 'Post-test' ?> กรุณารอสัญญาณเปิดสอบจากวิทยากร</div>
  <?php endif; ?>

  <?php if (!$student): ?>
    <section class="portal-card">
      <h2 style="margin-top:0;">🔑 ยืนยันตัวตนก่อนทำแบบทดสอบ</h2>
      <p style="margin-top:0;color:rgba(22,53,43,.75);">กรอกรหัสประจำตัว (เช่น <code>OM01</code>) และ PIN 4 หลัก หรือ <a href="participants.php" style="color:var(--green);font-weight:700;text-decoration:underline;">ลงทะเบียนเพิ่มหน้างานที่นี่ →</a></p>
      <?php if ($errors !== []): ?>
        <div class="portal-alert error"><?= tr_e(implode(' · ', $errors)) ?></div>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
        <input type="hidden" name="action" value="quick_pin_login" />
        <div class="portal-form-row">
          <div class="portal-field">
            <label for="q-code">รหัสผู้เข้าอบรม</label>
            <input id="q-code" name="student_code" type="text" required placeholder="เช่น OM01" />
          </div>
          <div class="portal-field">
            <label for="q-pin">รหัส PIN 4 หลัก</label>
            <input id="q-pin" name="pin_code" type="password" inputmode="numeric" required placeholder="PIN 4 หลัก" />
          </div>
        </div>
        <button type="submit" class="button button-primary btn-sm">ยืนยันตัวตนเพื่อเริ่มทำแบบทดสอบ →</button>
      </form>
    </section>
  <?php else: ?>
    <section class="student-banner">
      <div>
        <strong>ผู้ทำแบบทดสอบ: <?= tr_e($student['student_code']) ?> · <?= tr_e(tr_display_name($student)) ?> (กลุ่มที่ <?= (int) $student['group_no'] ?>)</strong>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="button button-ghost btn-sm" href="participants.php">ดูความคืบหน้า</a>
        <?php if ($quizType === 'pretest' && $result !== null): ?>
          <a class="button button-primary btn-sm" href="materials.php">ไปหน้าเอกสาร 4 ฐาน →</a>
        <?php elseif ($quizType === 'posttest' && $result !== null): ?>
          <a class="button button-primary btn-sm" href="evaluation.php">ทำแบบประเมินต่อ →</a>
        <?php endif; ?>
      </div>
    </section>

    <section class="quiz-card" aria-labelledby="quiz-form-title">
      <div class="sheet-heading">
        <span><?= $quizType === 'pretest' ? 'PRE-TEST · ก่อนเริ่มฐานปฏิบัติการ' : 'POST-TEST · หลังจบฐานปฏิบัติการ' ?> · โรงเรียนอมก๋อยวิทยาคม</span>
        <h2 id="quiz-form-title"><?= $quizType === 'pretest' ? 'แบบทดสอบก่อนเรียน' : 'แบบทดสอบหลังเรียน' ?> (<?= count($questions) ?> ข้อ)</h2>
      </div>

      <?php if ($errors !== []): ?>
        <div class="portal-alert error">
          <strong>กรุณาตรวจสอบคำตอบ:</strong>
          <ul style="margin:6px 0 0;padding-left:18px;">
            <?php foreach ($errors as $err): ?><li><?= tr_e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($result !== null): ?>
        <div class="quiz-result-banner" role="status">
          <div>
            <span class="lesson-label">บันทึกผลสอบลงฐานข้อมูลแล้ว · <?= tr_e($student['student_code']) ?></span>
            <h3>ได้คะแนน <?= $result['score'] ?> / <?= $result['total'] ?> คะแนน (<?= $result['percent'] ?>%)</h3>
            <p>
              <?php if ($quizType === 'pretest'): ?>
                บันทึกคะแนน Pre-test เรียบร้อยแล้ว! เชิญเรียนรู้ทั้ง 4 ฐานและกลับมาทำ Post-test หลังจบกิจกรรม
              <?php else: ?>
                บันทึกคะแนน Post-test เรียบร้อยแล้ว! ขั้นตอนต่อไปคือทำ <a href="evaluation.php" style="text-decoration:underline;font-weight:700;">แบบประเมินความพึงพอใจ</a> เพื่อปลดล็อกเกียรติบัตรอัตโนมัติ
              <?php endif; ?>
            </p>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" class="quiz-form">
        <input type="hidden" name="csrf_token" value="<?= tr_e(tr_csrf_token()) ?>" />
        <input type="hidden" name="action" value="submit_quiz" />
        <input type="hidden" name="quiz_type" value="<?= tr_e($quizType) ?>" />

        <?php $num = 0; foreach ($questions as $qId => $q): $num++; $sel = $submittedAnswers[$qId] ?? ''; ?>
          <fieldset class="quiz-question" style="border:1px solid rgba(22,53,43,.12);border-radius:16px;padding:18px;margin-bottom:16px;background:#fff;">
            <legend style="font-size:12.5px;font-weight:700;color:var(--green);padding:0 8px;">ข้อที่ <?= $num ?> · <?= tr_e($q['station']) ?></legend>
            <p style="font-weight:700;margin:6px 0 12px;font-size:15.5px;line-height:1.6;"><?= tr_e($q['prompt']) ?></p>
            <div style="display:grid;gap:8px;">
              <?php foreach ($q['options'] as $optKey => $optText): ?>
                <?php
                  $isChecked = ($sel === $optKey);
                  $rowStyle = 'display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:12px;border:1px solid rgba(22,53,43,.14);cursor:pointer;';
                  if ($result !== null) {
                      if ($optKey === $q['answer']) {
                          $rowStyle .= 'background:#ecfdf5;border-color:#10b981;font-weight:700;';
                      } elseif ($isChecked && $optKey !== $q['answer']) {
                          $rowStyle .= 'background:#fef2f2;border-color:#ef4444;';
                      }
                  }
                ?>
                <label style="<?= $rowStyle ?>">
                  <input type="radio" name="q[<?= $qId ?>]" value="<?= $optKey ?>" <?= $isChecked ? 'checked' : '' ?> <?= $result !== null ? 'disabled' : 'required' ?> />
                  <span><strong><?= $optKey ?>.</strong> <?= tr_e($optText) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <?php if ($result !== null): ?>
              <div style="margin-top:10px;padding:10px 12px;border-radius:10px;background:#f8f7f1;font-size:13.5px;line-height:1.6;">
                <strong>เฉลย (<?= tr_e($q['answer']) ?>):</strong> <?= tr_e($q['explanation']) ?>
              </div>
            <?php endif; ?>
          </fieldset>
        <?php endforeach; ?>

        <?php if ($result === null && $isQuizOpen): ?>
          <button type="submit" class="button button-primary" style="width:100%;">ส่งคำตอบและตรวจคะแนนทันที →</button>
        <?php endif; ?>
      </form>
    </section>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
