#!/bin/sh
# Перевіряє, що Deptrac справді ловить порушення шарів. Запускати з каталогу сервісу.
set -eu
trap 'rm -rf src/Probe' EXIT
mkdir -p src/Probe/Domain src/Probe/Application src/Probe/Infrastructure
printf '<?php\nnamespace App\Probe\Infrastructure;\nfinal class Db {}\n' > src/Probe/Infrastructure/Db.php
printf '<?php\nnamespace App\Probe\Domain;\nfinal class Bad { public function f(\Symfony\Component\HttpFoundation\Request $r): void {} }\n' > src/Probe/Domain/Bad.php
printf '<?php\nnamespace App\Probe\Application;\n#[\Symfony\Component\Messenger\Attribute\AsMessageHandler]\nfinal class Worse { public function __construct(public \App\Probe\Infrastructure\Db $db) {} }\n' > src/Probe/Application/Worse.php

if output=$(vendor/bin/deptrac analyse --no-progress --no-cache 2>&1); then
    echo "FAIL: Deptrac не помітив порушення"
    exit 1
fi
echo "$output"
echo "$output" | grep -q 'Bad' || { echo "FAIL: Domain -> Framework не спіймано"; exit 1; }
echo "$output" | grep -q 'Worse' || { echo "FAIL: Application -> Infrastructure не спіймано"; exit 1; }
if echo "$output" | grep -q 'AsMessageHandler'; then
    echo "FAIL: атрибут Messenger має бути дозволений"
    exit 1
fi
echo "OK: порушення шарів ламають перевірку"
