#!/bin/sh
# Checks that Deptrac really catches layer violations. Run from a service directory.
set -eu
trap 'rm -rf src/Probe' EXIT
mkdir -p src/Probe/Domain src/Probe/Application src/Probe/Infrastructure
printf '<?php\nnamespace App\Probe\Infrastructure;\nfinal class Db {}\n' > src/Probe/Infrastructure/Db.php
printf '<?php\nnamespace App\Probe\Domain;\nfinal class Bad { public function f(\Symfony\Component\HttpFoundation\Request $r): void {} }\n' > src/Probe/Domain/Bad.php
printf '<?php\nnamespace App\Probe\Application;\n#[\Symfony\Component\Messenger\Attribute\AsMessageHandler]\nfinal class Worse { public function __construct(public \App\Probe\Infrastructure\Db $db) {} }\n' > src/Probe/Application/Worse.php

if output=$(vendor/bin/deptrac analyse --no-progress --no-cache 2>&1); then
    echo "FAIL: Deptrac did not notice the violation"
    exit 1
fi
echo "$output"
echo "$output" | grep -q 'Bad' || { echo "FAIL: Domain -> Framework was not caught"; exit 1; }
echo "$output" | grep -q 'Worse' || { echo "FAIL: Application -> Infrastructure was not caught"; exit 1; }
if echo "$output" | grep -q 'AsMessageHandler'; then
    echo "FAIL: the Messenger attribute must be allowed"
    exit 1
fi
echo "OK: layer violations fail the check"
