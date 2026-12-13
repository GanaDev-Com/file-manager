<?php

return [
    'disk' => 'public',
    'private_disk' => 'file-manager-private',
    'root' => 'files/shares',
    'per_page' => 25,
    'picker_per_page' => 40,

    'filename_hyphenate' => true,
    'filename_max_length' => 180,
    'filename_preview_start' => 6,
    'filename_preview_end' => 4,
    'duplicate_upload' => 'number',
    'restore_collision' => 'replace',
    'largest_files_limit' => 20,
    'max_upload_kb' => 51200,
    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml',
        'zip', 'rar', '7z', 'mp4', 'webm', 'mp3', 'wav',
        'php', 'js', 'css', 'html', 'sql',
    ],
    'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
    'image_driver' => 'gd',
    'format' => 'webp',
    'quality' => 82,
    'max_width' => 1920,
    'max_height' => 1920,
    'thumb_folder' => 'thumbs',
    'trash_retention_days' => 30,
    'editable_extensions' => [
        'txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml',
        'php', 'js', 'css', 'html', 'sql',
    ],
    'editable_max_kb' => 2048,

    'user_model' => null,
    'usage_resolver' => null,
    'super_admin_attribute' => 'is_super_admin',

    'routes' => true,
    'route_prefix' => 'admin/file-manager',
    'route_name' => 'admin.file-manager',
    'middleware' => ['web', 'auth'],
    'super_admin_middleware' => [],

    'layout' => 'file-manager::layouts.app',
    'content_section' => 'content',
    'script_section' => 'scripts',

    'asset_path' => 'vendor/file-manager',
    'asset_version' => '1.0.0',
    'load_vendor_assets' => true,
];
