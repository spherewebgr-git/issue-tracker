<?php

return [
    // Attachment limit in KB for uploads (issues, comments).
    'max_upload_kb' => (int) env('ISSUE_MAX_UPLOAD_KB', 10240),
];
