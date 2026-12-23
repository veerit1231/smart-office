<?php

return [

    'backup' => [

        /*
         * Name of the application
         */
        'name' => env('APP_NAME', 'smart-office'),

        'source' => [

            /*
             * สำรองไฟล์เอกสารและไฟล์แนบทั้งหมด (เมื่อไม่ได้ส่ง --only-db)
             */
            'files' => [
                'include' => [
                    storage_path('app/documents'),
                ],
                'exclude' => [],
                'follow_links' => false,
                'ignore_unreadable_directories' => true,
                'relative_path' => storage_path('app'),
            ],

            /*
             * Backup ฐานข้อมูล
             */
            'databases' => [
                env('DB_CONNECTION', 'mysql'),
            ],
        ],

        'database_dump_compressor' => null,

        'database_dump_file_timestamp_format' => null,

        'database_dump_filename_base' => 'database',

        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',

            'disks' => [
                'local',
            ],
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        'password' => null,
        'encryption' => false,

        'tries' => 1,
        'retry_delay' => 0,
    ],

    /*
     * ปิด notification ของ Spatie Backup
     */
    'notifications' => [
        'notifications' => [],
        'notifiable' => \Spatie\Backup\Notifications\Notifiable::class,
    ],

    'monitor_backups' => [],

    /*
     * นโยบายล้างไฟล์สำรองเก่าอัตโนมัติ (ใช้กับคำสั่ง backup:clean)
     */
    'cleanup' => [
        'strategy' => \Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy::class,

        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 16,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 4,
            'keep_yearly_backups_for_years' => 2,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ],

        'tries' => 1,
        'retry_delay' => 0,
    ],

];
