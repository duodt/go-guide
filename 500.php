<?php
http_response_code(500);
require_once __DIR__ . '/includes/error_page.php';

goguide_render_error_page([
    'status_code' => '500',
    'headline' => 'Something Broke',
    'message' => 'The server hit a problem while loading this page. It is usually temporary, so another try may work.',
    'secondary' => 'If it keeps happening, we should check the server error log next.',
    'accent' => '#b94646',
]);
