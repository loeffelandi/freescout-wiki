<?php

spl_autoload_register(function ($class) {
    $prefix = 'Modules\\Wiki\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $path = dirname(__DIR__).'/'.$relative.'.php';
    if (is_file($path)) {
        require $path;
    }
});

$failed = 0;

function expect($label, $condition)
{
    global $failed;
    if ($condition) {
        echo "ok  $label\n";

        return;
    }
    echo "FAIL $label\n";
    $failed++;
}
