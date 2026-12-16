<?php

header('Content-Type: text/plain; charset=utf-8');
echo 'Node: '.shell_exec('node -v 2>&1')."\n";
echo 'Which node: '.shell_exec('which node 2>&1')."\n";
echo 'Path: '.getenv('PATH')."\n";
echo 'Exec test: '.(function_exists('exec') ? 'enabled' : 'disabled')."\n";
