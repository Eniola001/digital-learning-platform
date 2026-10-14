<?php

return [
    'backup' => [
        'disk' => env('LMS_BACKUP_DISK', 'local'),
        'path' => env('LMS_BACKUP_PATH', 'backups'),
        'mysqldump_path' => env('LMS_BACKUP_MYSQLDUMP_PATH'),
    ],
];
