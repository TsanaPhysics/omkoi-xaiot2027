<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');

session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

require_once __DIR__ . '/../includes/database/connection.php';
require_once __DIR__ . '/../includes/database/evaluation_schema.php';

function evalJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function evalReadJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        evalJson(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
    }
    return $decoded;
}

function evalGetCsrfToken(): string
{
    if (empty($_SESSION['eval_admin_csrf']) || !is_string($_SESSION['eval_admin_csrf'])) {
        $_SESSION['eval_admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['eval_admin_csrf'];
}

function evalRequireCsrf(array $body): void
{
    $sessionToken = $_SESSION['eval_admin_csrf'] ?? '';
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($provided) || $provided === '' || !hash_equals($sessionToken, $provided)) {
        evalJson(['ok' => false, 'error' => 'เซสชันหมดอายุหรือ CSRF token ไม่ถูกต้อง กรุณาโหลดหน้าใหม่'], 403);
    }
}

function evalIsAdmin(): bool
{
    return isset($_SESSION['eval_admin_user'])
        && is_array($_SESSION['eval_admin_user'])
        && isset($_SESSION['eval_admin_user']['id'], $_SESSION['eval_admin_user']['username']);
}

function evalCurrentAdmin(): ?array
{
    if (!evalIsAdmin()) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['eval_admin_user']['id'],
        'username' => (string) $_SESSION['eval_admin_user']['username'],
        'display_name' => (string) ($_SESSION['eval_admin_user']['display_name'] ?? $_SESSION['eval_admin_user']['username']),
    ];
}

function evalRequireAdmin(): void
{
    if (!evalIsAdmin()) {
        evalJson(['ok' => false, 'error' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนดำเนินการ'], 401);
    }
}

function evalFormatQuestion(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'question_text' => (string) $row['question_text'],
        'category' => (string) $row['category'],
        'sort_order' => (int) $row['sort_order'],
        'is_active' => (int) $row['is_active'],
        'created_at' => (string) $row['created_at'],
        'updated_at' => (string) $row['updated_at'],
    ];
}

function evalFetchAllQuestions(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM eval_questions ORDER BY sort_order ASC, id ASC')->fetchAll();
    return array_map('evalFormatQuestion', $rows);
}

$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($action === 'me' && $method === 'GET') {
    evalJson([
        'ok' => true,
        'authenticated' => evalIsAdmin(),
        'admin' => evalCurrentAdmin(),
        'csrf_token' => evalGetCsrfToken(),
    ]);
}

try {
    $pdo = getDatabaseConnection();
    ensureEvaluationSchema($pdo);
} catch (Throwable $exception) {
    error_log('Evaluation Admin API DB error: ' . $exception->getMessage());
    evalJson(['ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้'], 503);
}

try {
    if ($action === 'login' && $method === 'POST') {
        $body = evalReadJson();
        evalRequireCsrf($body);

        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            evalJson(['ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, username, password_hash, display_name FROM sf_admin_users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        $envOverride = getenv('SMARTFARM_ADMIN_PASS');
        $valid = $user !== false && password_verify($password, (string) $user['password_hash']);
        if (!$valid && $user !== false && $username === 'admin' && $envOverride !== false && $envOverride !== '' && hash_equals($envOverride, $password)) {
            $valid = true;
        }

        if (!$valid) {
            evalJson(['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['eval_admin_user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'display_name' => (string) $user['display_name'],
        ];
        $_SESSION['eval_admin_csrf'] = bin2hex(random_bytes(32));

        evalJson([
            'ok' => true,
            'admin' => evalCurrentAdmin(),
            'csrf_token' => $_SESSION['eval_admin_csrf'],
        ]);
    }

    if ($action === 'logout' && $method === 'POST') {
        $body = evalReadJson();
        evalRequireCsrf($body);
        unset($_SESSION['eval_admin_user']);
        session_regenerate_id(true);
        $_SESSION['eval_admin_csrf'] = bin2hex(random_bytes(32));
        evalJson(['ok' => true, 'csrf_token' => $_SESSION['eval_admin_csrf']]);
    }

    evalRequireAdmin();

    if ($action === 'question_list' && $method === 'GET') {
        evalJson([
            'ok' => true,
            'questions' => evalFetchAllQuestions($pdo),
        ]);
    }

    if ($action === 'question_save' && $method === 'POST') {
        $body = evalReadJson();
        evalRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        $questionText = trim((string) ($body['question_text'] ?? ''));
        $category = trim((string) ($body['category'] ?? 'ความพึงพอใจโดยรวม'));
        $sortOrder = isset($body['sort_order']) && is_numeric($body['sort_order'])
            ? max(1, min(999, (int) $body['sort_order']))
            : 1;
        $isActive = array_key_exists('is_active', $body) ? ((int) (bool) $body['is_active']) : 1;

        if ($questionText === '') {
            evalJson(['ok' => false, 'error' => 'กรุณาระบุข้อความคำถามแบบประเมิน'], 422);
        }
        if ($category === '') {
            $category = 'ความพึงพอใจโดยรวม';
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE eval_questions
                 SET question_text = :question_text,
                     category = :category,
                     sort_order = :sort_order,
                     is_active = :is_active
                 WHERE id = :id'
            );
            $stmt->execute([
                'question_text' => mb_substr($questionText, 0, 255, 'UTF-8'),
                'category' => mb_substr($category, 0, 80, 'UTF-8'),
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
                'id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO eval_questions (question_text, category, sort_order, is_active)
                 VALUES (:question_text, :category, :sort_order, :is_active)'
            );
            $stmt->execute([
                'question_text' => mb_substr($questionText, 0, 255, 'UTF-8'),
                'category' => mb_substr($category, 0, 80, 'UTF-8'),
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
            ]);
            $id = (int) $pdo->lastInsertId();
        }

        $qStmt = $pdo->prepare('SELECT * FROM eval_questions WHERE id = :id LIMIT 1');
        $qStmt->execute(['id' => $id]);
        $saved = $qStmt->fetch();

        evalJson([
            'ok' => true,
            'question' => $saved !== false ? evalFormatQuestion($saved) : null,
            'questions' => evalFetchAllQuestions($pdo),
        ]);
    }

    if ($action === 'question_delete' && $method === 'POST') {
        $body = evalReadJson();
        evalRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            evalJson(['ok' => false, 'error' => 'ระบุ ID คำถามไม่ถูกต้อง'], 422);
        }

        $pdo->prepare('DELETE FROM eval_questions WHERE id = :id')->execute(['id' => $id]);

        evalJson([
            'ok' => true,
            'questions' => evalFetchAllQuestions($pdo),
        ]);
    }

    if ($action === 'summary' && $method === 'GET') {
        $totalResponses = (int) $pdo->query('SELECT COUNT(*) FROM activity_evaluations')->fetchColumn();

        $avgRow = $pdo->query('SELECT AVG(rating) AS avg_ans, COUNT(*) AS cnt_ans FROM eval_answers')->fetch();
        $overallAvg = 0.0;
        if ($avgRow !== false && (int) $avgRow['cnt_ans'] > 0) {
            $overallAvg = round((float) $avgRow['avg_ans'], 2);
        } elseif ($totalResponses > 0) {
            $legacyAvg = $pdo->query('SELECT AVG(COALESCE(overall_rating, overall)) FROM activity_evaluations')->fetchColumn();
            $overallAvg = $legacyAvg !== false ? round((float) $legacyAvg, 2) : 0.0;
        }

        $statsRows = $pdo->query(
            'SELECT
               q.id,
               q.question_text,
               q.category,
               COUNT(a.id) AS response_count,
               AVG(a.rating) AS avg_rating,
               STDDEV_SAMP(a.rating) AS sd_rating
             FROM eval_questions q
             LEFT JOIN eval_answers a ON a.question_id = q.id
             GROUP BY q.id, q.question_text, q.category, q.sort_order
             ORDER BY q.sort_order ASC, q.id ASC'
        )->fetchAll();

        $questionsStats = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'question_text' => (string) $row['question_text'],
                'category' => (string) $row['category'],
                'response_count' => (int) $row['response_count'],
                'avg_rating' => $row['avg_rating'] !== null ? round((float) $row['avg_rating'], 2) : 0.0,
                'sd_rating' => $row['sd_rating'] !== null ? round((float) $row['sd_rating'], 2) : 0.0,
            ];
        }, $statsRows);

        $commentRows = $pdo->query(
            "SELECT
               COALESCE(NULLIF(participant_name, ''), 'ผู้เข้าร่วมอบรม (ไม่ระบุชื่อ)') AS participant_name,
               COALESCE(NULLIF(participant_role, ''), 'นักเรียน') AS participant_role,
               COALESCE(NULLIF(comment, ''), feedback) AS comment_text,
               created_at
             FROM activity_evaluations
             WHERE COALESCE(NULLIF(comment, ''), NULLIF(feedback, '')) IS NOT NULL
             ORDER BY created_at DESC, id DESC
             LIMIT 25"
        )->fetchAll();

        $recentComments = array_map(static function (array $row): array {
            return [
                'participant_name' => (string) $row['participant_name'],
                'participant_role' => (string) $row['participant_role'],
                'comment' => (string) $row['comment_text'],
                'created_at' => (string) $row['created_at'],
            ];
        }, $commentRows);

        evalJson([
            'ok' => true,
            'total_responses' => $totalResponses,
            'overall_avg' => $overallAvg,
            'questions_stats' => $questionsStats,
            'recent_comments' => $recentComments,
        ]);
    }

    if ($action === 'export_csv' && $method === 'GET') {
        $questions = evalFetchAllQuestions($pdo);
        $evals = $pdo->query('SELECT * FROM activity_evaluations ORDER BY created_at DESC, id DESC LIMIT 1000')->fetchAll();

        $answersByEval = [];
        $ansRows = $pdo->query('SELECT evaluation_id, question_id, rating FROM eval_answers')->fetchAll();
        foreach ($ansRows as $a) {
            $answersByEval[(int) $a['evaluation_id']][(int) $a['question_id']] = (int) $a['rating'];
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="omkoi-evaluation-hearts.csv"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            $headers = ['id', 'created_at', 'participant_name', 'participant_role', 'overall_rating'];
            foreach ($questions as $q) {
                $headers[] = 'Q' . $q['sort_order'] . ': ' . $q['question_text'];
            }
            $headers[] = 'comment';
            fputcsv($out, $headers);

            foreach ($evals as $ev) {
                $eid = (int) $ev['id'];
                $line = [
                    $eid,
                    $ev['created_at'],
                    $ev['participant_name'] ?? '',
                    $ev['participant_role'] ?? '',
                    $ev['overall_rating'] ?? $ev['overall'] ?? '',
                ];
                foreach ($questions as $q) {
                    $line[] = $answersByEval[$eid][$q['id']] ?? '';
                }
                $line[] = ($ev['comment'] !== null && $ev['comment'] !== '') ? $ev['comment'] : ($ev['feedback'] ?? '');
                fputcsv($out, $line);
            }
            fclose($out);
        }
        exit;
    }

    evalJson(['ok' => false, 'error' => 'Unknown action or HTTP method'], 400);
} catch (Throwable $exception) {
    error_log('Evaluation Admin API error: ' . $exception->getMessage());
    evalJson(['ok' => false, 'error' => 'เกิดข้อผิดพลาดภายในระบบ'], 500);
}
