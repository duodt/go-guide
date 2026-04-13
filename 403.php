<?php
http_response_code(403);
require_once __DIR__ . '/includes/error_page.php';

goguide_render_error_page([
    'status_code' => '403',
    'headline' => 'Access Blocked',
    'message' => 'You do not have permission to view this page or resource.',
    'secondary' => 'If this should be available to you, try signing in again.',
    'accent' => '#cf5d2c',
]);
