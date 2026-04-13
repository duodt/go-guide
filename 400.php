<?php
http_response_code(400);
require_once __DIR__ . '/includes/error_page.php';

goguide_render_error_page([
    'status_code' => '400',
    'headline' => 'Bad Request',
    'message' => 'That request could not be understood. The link may be incomplete or a required value might be missing.',
    'secondary' => 'Try refreshing the page or reopening it from the app.',
    'accent' => '#e28f24',
]);
