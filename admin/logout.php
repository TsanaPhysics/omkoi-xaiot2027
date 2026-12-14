<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';
tr_logout_admin();
header('Location: login.php', true, 302);
exit;
