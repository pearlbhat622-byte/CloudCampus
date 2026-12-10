<?php

$localEnv = __DIR__ . '/local_env.php';

if (file_exists($localEnv)) {
    require_once $localEnv;
}

define('SUPABASE_URL', 'https://troauubszijgeslhhkls.supabase.co');

define('SUPABASE_SECRET_KEY', getenv('SUPABASE_SECRET_KEY'));

define('SUPABASE_BUCKET', 'cloudcampus-documents');

?>