<?php
$pattern = "/'(?:\\\\.|''|[^'])*'/s";

$test1 = "SELECT * FROM oc_customer WHERE email = 'john@example.com'";
$res1 = preg_replace($pattern, "'[REDACTED]'", $test1);
if ($res1 !== "SELECT * FROM oc_customer WHERE email = '[REDACTED]'") {
    echo "Failed Test 1: $res1\n";
    exit(1);
}

$test2 = "SELECT * FROM oc_customer WHERE name = 'O\\'Reilly'";
$res2 = preg_replace($pattern, "'[REDACTED]'", $test2);
if ($res2 !== "SELECT * FROM oc_customer WHERE name = '[REDACTED]'") {
    echo "Failed Test 2: $res2\n";
    exit(1);
}

echo "SQL Sanitization Regex tests passed successfully!\n";
