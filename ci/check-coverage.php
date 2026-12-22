<?php
/*
 * check-coverage.php
 * Quality gate of the CI pipeline: fails the build when test coverage is too low.
 * Usage: php ci/check-coverage.php coverage.xml 60
 */

if ($argc !== 3) {
    echo "Usage: php ci/check-coverage.php <coverage.xml> <minimum percent>\n";
    exit(1);
}

$file = $argv[1];
$minimum = (float) $argv[2];

// A missing or broken report must fail the build, not pass it
$report = is_file($file) ? simplexml_load_file($file) : false;

if ($report === false || !isset($report['line-rate'])) {
    echo "Could not read the coverage report: $file\n";
    exit(1);
}

// Cobertura stores the line coverage as a number from 0 to 1
$coverage = round((float) $report['line-rate'] * 100, 2);

echo "Line coverage: $coverage% (minimum $minimum%)\n";

// Exit code 1 makes the pipeline step fail
exit($coverage < $minimum ? 1 : 0);
