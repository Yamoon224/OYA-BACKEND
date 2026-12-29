<?php

/**
 * Coverage required on the Domain and Application layers (spec section 10).
 * Usage: php tests/coverage-gate.php clover.xml 90
 */
[, $report, $minimum] = $argv;

$covered = $total = 0;
$missed = [];

foreach (simplexml_load_file($report)->xpath('//file') as $file) {
    $path = str_replace('\\', '/', (string) $file['name']);
    if (! preg_match('#/app/Modules/\w+/(Domain|Application)/#', $path)) {
        continue;
    }

    $statements = (int) $file->metrics['statements'];
    $done = (int) $file->metrics['coveredstatements'];
    $total += $statements;
    $covered += $done;

    if ($done < $statements) {
        $missed[substr($path, strpos($path, '/Modules/') + 9)] = ($statements - $done).'/'.$statements;
    }
}

$percent = $total === 0 ? 0 : 100 * $covered / $total;
printf("Domain and Application coverage: %.1f%% (minimum %s%%)\n", $percent, $minimum);

if ($percent < (float) $minimum) {
    foreach ($missed as $file => $lines) {
        echo "  {$file}: {$lines} lines not covered\n";
    }
    exit(1);
}
