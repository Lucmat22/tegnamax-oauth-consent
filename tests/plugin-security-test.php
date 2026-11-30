<?php
$plugin = dirname(__DIR__) . '/tegnamax-oauth-consent.php';

if (!is_file($plugin)) {
    fwrite(STDERR, "FAIL: plugin file missing\n");
    exit(1);
}

$source = file_get_contents($plugin);
$checks = [
    'registers exact consent route' => "^oauth/consent/?$",
    'loads public config only' => "oauth-consent?config=1",
    'supports Supabase login' => "signInWithPassword",
    'supports authorization approval' => "approveAuthorization",
    'sets anti-framing policy' => "X-Frame-Options",
];

foreach ($checks as $label => $needle) {
    if (strpos($source, $needle) === false) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
}

$forbidden = ['TEGNAMAX_GATEWAY_KEY', 'CONSUMER_SECRET', 'service_role'];
foreach ($forbidden as $needle) {
    if (stripos($source, $needle) !== false) {
        fwrite(STDERR, "FAIL: forbidden secret reference {$needle}\n");
        exit(1);
    }
}

echo "PASS: OAuth consent plugin security contract\n";
