#!/bin/bash
# 重建示範內容：tools/reseed.sh a|b
cd "$(dirname "$0")"; S=${1:-a}
if [ "$S" = a ]; then node build-seed.js pages-zh.js content-zh.js pages-en.js content-en.js ../media/seed-a; W=hwp; else node build-seed.js b-pages-zh.js b-content-zh.js b-pages-en.js b-content-en.js ../media/seed-b; W=hwpb; fi
$W eval-file $PWD/seed.php $PWD/../media/seed-$S/zh.json $PWD/../media/$S 2>&1 | tail -2
$W eval-file $PWD/seed.php $PWD/../media/seed-$S/en.json $PWD/../media/$S --url=http://${2:-localhost}/en/ 2>&1 | tail -2
