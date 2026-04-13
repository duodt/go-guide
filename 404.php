<?php
http_response_code(404);
require_once __DIR__ . '/includes/error_page.php';

goguide_render_error_page([
    'status_code' => '404',
    'headline' => 'Route Lost',
    'message' => 'The page you were looking for is no longer here, or the link has changed.',
    'secondary' => 'You can jump back into the app and keep exploring from there.',
    'accent' => '#ec5f1e',
]);
