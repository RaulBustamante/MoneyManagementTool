<?php

// Turns the failures of a JUnit report into annotations, so a red build says which test failed and why.
$report = @simplexml_load_file($argv[1]);
if ($report === false) {
    exit(0);
}

$escape = fn (string $text): string => strtr($text, ['%' => '%25', "\r" => '%0D', "\n" => '%0A']);
foreach ($report->xpath('//testcase[failure or error]') as $case) {
    $problem = $case->failure[0] ?? $case->error[0];
    $title = strtr($escape((string) $case['name']), [':' => '%3A', ',' => '%2C']);
    echo "::error title={$title}::".$escape(mb_substr(trim((string) $problem), 0, 1500)).PHP_EOL;
}
