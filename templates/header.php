<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'helpers.php';
$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Cổng đăng ký học Codestar';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; color: #1f2937; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; }
        .form-control { background: #ffffff; border-color: #cbd5e1; color: #1f2937; }
        .form-control:focus { background: #ffffff; color: #1f2937; }
        .form-control::file-selector-button { background: #e9eef5; color: #1f2937; }
        .muted, .form-text, .detail-label { color: #64748b; }
        .table { --bs-table-bg: transparent; --bs-table-color: #1f2937; --bs-table-border-color: #dee2e6; }
    </style>
</head>
<body>
