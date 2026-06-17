<?php
$brand = $brand ?? \App\Models\Setting::branding();
$pageTitle = $pageTitle ?? 'Sign In';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($brand['company_name']) ?></title>
    <?php if (!empty($brand['favicon'])): ?>
        <link rel="icon" href="<?= e(uploaded($brand['favicon'])) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <style>
        :root {
            --maroon: <?= e($brand['primary_color']) ?>;
            --maroon-dark: <?= e($brand['dark_color']) ?>;
            --maroon-light: <?= e($brand['light_color']) ?>;
            --gold: <?= e($brand['accent_color']) ?>;
        }
    </style>
</head>
<body>
    <?= $content ?? '' ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
<?php clear_old(); ?>
