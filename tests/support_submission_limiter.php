<?php

require __DIR__ . '/../app/Services/SupportSubmissionLimiter.php';

use App\Services\SupportSubmissionLimiter;

$cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'eventlyy-support-limit-' . bin2hex(random_bytes(6));
$limiter = new SupportSubmissionLimiter($cacheDirectory);

try {
    if (!$limiter->isAllowed('192.0.2.10', 'person@example.test')) {
        throw new RuntimeException('The first support request should be accepted.');
    }
    if (!$limiter->isAllowed('192.0.2.10', 'person@example.test')) {
        throw new RuntimeException('The second request from an email should be accepted.');
    }
    if ($limiter->isAllowed('192.0.2.10', 'person@example.test')) {
        throw new RuntimeException('A third request from the same email should be blocked.');
    }
    if (!$limiter->isAllowed('192.0.2.10', 'other@example.test')) {
        throw new RuntimeException('A second email from the same IP should be accepted under the IP limit.');
    }
    if (!$limiter->isAllowed('192.0.2.10', 'other@example.test')) {
        throw new RuntimeException('The second request from another email should be accepted.');
    }
    if ($limiter->isAllowed('192.0.2.10', 'third@example.test')) {
        throw new RuntimeException('A sixth request from the same IP should be blocked.');
    }
    if ($limiter->isAllowed('192.0.2.11', 'person@example.test')) {
        throw new RuntimeException('The email limit should apply across different IPs.');
    }

    echo "Support submission limiter tests passed.\n";
} finally {
    $keys = [
        'ip:192.0.2.10',
        'email:person@example.test',
        'email:other@example.test',
        'ip:192.0.2.11',
    ];
    foreach ($keys as $key) {
        $file = $cacheDirectory . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.limit';
        if (is_file($file)) {
            unlink($file);
        }
    }
    if (is_dir($cacheDirectory)) {
        rmdir($cacheDirectory);
    }
}
