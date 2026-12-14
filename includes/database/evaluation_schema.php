<?php

declare(strict_types=1);

function sfEvalColumnExists(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name
         LIMIT 1'
    );
    $stmt->execute([
        'table_name' => $tableName,
        'column_name' => $columnName,
    ]);
    return $stmt->fetchColumn() !== false;
}

function getDefaultEvaluationQuestions(): array
{
    return [
        [
            'id' => 1,
            'question_text' => 'ความพึงพอใจโดยรวมต่อโครงการอบรมเชิงปฏิบัติการ',
            'category' => 'ความพึงพอใจโดยรวม',
            'sort_order' => 1,
            'is_active' => 1,
        ],
        [
            'id' => 2,
            'question_text' => 'ความชัดเจนและความน่าสนใจของเนื้อหาและสื่อการสอนทั้ง 4 ฐาน',
            'category' => 'เนื้อหาและสื่อการสอน',
            'sort_order' => 2,
            'is_active' => 1,
        ],
        [
            'id' => 3,
            'question_text' => 'ความเหมาะสมของอุปกรณ์และกิจกรรมฝึกปฏิบัติจริง',
            'category' => 'อุปกรณ์และภาคปฏิบัติ',
            'sort_order' => 3,
            'is_active' => 1,
        ],
        [
            'id' => 4,
            'question_text' => 'การถ่ายทอดความรู้และการดูแลของทีมวิทยากร LEQS',
            'category' => 'ทีมวิทยากร',
            'sort_order' => 4,
            'is_active' => 1,
        ],
        [
            'id' => 5,
            'question_text' => 'ความมั่นใจในการนำความรู้ GLOBE xAIoT ไปประยุกต์ใช้จริง',
            'category' => 'การนำไปประยุกต์ใช้',
            'sort_order' => 5,
            'is_active' => 1,
        ],
    ];
}

function ensureEvaluationSchema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS activity_evaluations (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
          organization TINYINT UNSIGNED NOT NULL DEFAULT 5,
          learning TINYINT UNSIGNED NOT NULL DEFAULT 5,
          hands_on TINYINT UNSIGNED NOT NULL DEFAULT 5,
          overall TINYINT UNSIGNED NOT NULL DEFAULT 5,
          feedback VARCHAR(1000) NULL,
          participant_name VARCHAR(150) NULL,
          participant_role VARCHAR(80) NULL,
          overall_rating TINYINT UNSIGNED NULL,
          content_rating TINYINT UNSIGNED NULL,
          hands_on_rating TINYINT UNSIGNED NULL,
          instructor_rating TINYINT UNSIGNED NULL,
          confidence_rating TINYINT UNSIGNED NULL,
          comment VARCHAR(1000) NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id)
        ) ENGINE=InnoDB"
    );

    // Safe migration for existing activity_evaluations table
    $migrations = [
        'participant_name' => 'ALTER TABLE activity_evaluations ADD COLUMN participant_name VARCHAR(150) NULL AFTER feedback',
        'participant_role' => 'ALTER TABLE activity_evaluations ADD COLUMN participant_role VARCHAR(80) NULL AFTER participant_name',
        'overall_rating' => 'ALTER TABLE activity_evaluations ADD COLUMN overall_rating TINYINT UNSIGNED NULL AFTER participant_role',
        'content_rating' => 'ALTER TABLE activity_evaluations ADD COLUMN content_rating TINYINT UNSIGNED NULL AFTER overall_rating',
        'hands_on_rating' => 'ALTER TABLE activity_evaluations ADD COLUMN hands_on_rating TINYINT UNSIGNED NULL AFTER content_rating',
        'instructor_rating' => 'ALTER TABLE activity_evaluations ADD COLUMN instructor_rating TINYINT UNSIGNED NULL AFTER hands_on_rating',
        'confidence_rating' => 'ALTER TABLE activity_evaluations ADD COLUMN confidence_rating TINYINT UNSIGNED NULL AFTER instructor_rating',
        'comment' => 'ALTER TABLE activity_evaluations ADD COLUMN comment VARCHAR(1000) NULL AFTER confidence_rating',
    ];
    foreach ($migrations as $col => $sql) {
        if (!sfEvalColumnExists($pdo, 'activity_evaluations', $col)) {
            $pdo->exec($sql);
        }
    }

    // Ensure legacy columns have default 5 so new inserts never fail on strict mode
    $pdo->exec(
        'ALTER TABLE activity_evaluations
         MODIFY COLUMN organization TINYINT UNSIGNED NOT NULL DEFAULT 5,
         MODIFY COLUMN learning TINYINT UNSIGNED NOT NULL DEFAULT 5,
         MODIFY COLUMN hands_on TINYINT UNSIGNED NOT NULL DEFAULT 5,
         MODIFY COLUMN overall TINYINT UNSIGNED NOT NULL DEFAULT 5'
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS eval_questions (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          question_text VARCHAR(255) NOT NULL,
          category VARCHAR(80) NOT NULL DEFAULT 'ความพึงพอใจโดยรวม',
          sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (id)
        ) ENGINE=InnoDB"
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS eval_answers (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          evaluation_id BIGINT UNSIGNED NOT NULL,
          question_id INT UNSIGNED NOT NULL,
          rating TINYINT UNSIGNED NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY idx_eval_answers_eval (evaluation_id),
          KEY idx_eval_answers_question (question_id),
          CONSTRAINT chk_eval_answer_rating CHECK (rating BETWEEN 1 AND 5),
          CONSTRAINT fk_eval_answers_eval FOREIGN KEY (evaluation_id) REFERENCES activity_evaluations(id) ON DELETE CASCADE,
          CONSTRAINT fk_eval_answers_question FOREIGN KEY (question_id) REFERENCES eval_questions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sf_admin_users (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          username VARCHAR(64) NOT NULL,
          password_hash VARCHAR(255) NOT NULL,
          display_name VARCHAR(120) NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uniq_sf_admin_username (username)
        ) ENGINE=InnoDB'
    );

    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM sf_admin_users')->fetchColumn();
    if ($adminCount === 0) {
        $envPass = getenv('SMARTFARM_ADMIN_PASS');
        $plain = ($envPass !== false && $envPass !== '') ? $envPass : 'Omkoi2027!';
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO sf_admin_users (username, password_hash, display_name)
             VALUES (:username, :password_hash, :display_name)'
        );
        $stmt->execute([
            'username' => 'admin',
            'password_hash' => password_hash($plain, PASSWORD_BCRYPT),
            'display_name' => 'ผู้ดูแลระบบ ร.ร.อมก๋อยวิทยาคม',
        ]);
    }

    $qCount = (int) $pdo->query('SELECT COUNT(*) FROM eval_questions')->fetchColumn();
    if ($qCount === 0) {
        $insStmt = $pdo->prepare(
            'INSERT INTO eval_questions (question_text, category, sort_order, is_active)
             VALUES (:question_text, :category, :sort_order, 1)'
        );
        foreach (getDefaultEvaluationQuestions() as $q) {
            $insStmt->execute([
                'question_text' => $q['question_text'],
                'category' => $q['category'],
                'sort_order' => $q['sort_order'],
            ]);
        }
    }
}
