<?php
declare(strict_types=1);

if (currentAdmin() !== null) {
    header('Location: /admin');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = (string)($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        if (attemptAdminLogin($email, $password, $error)) {
            header('Location: /admin');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — AUTO IHSSEN</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:1.25rem;">
    <div class="card card-body" style="width:100%;max-width:420px;border-color:var(--border-gold);">
        <div class="brand-logo" style="margin-bottom:1.25rem;">
            <span class="brand-mark">AI</span>
            <span>AUTO IHSSEN</span>
        </div>
        <h1 style="margin:0 0 0.5rem;font-size:1.5rem;color:var(--ivory);">Admin Sign In</h1>
        <p style="margin:0 0 1.25rem;color:var(--text-secondary);font-size:0.9rem;">Demo credentials: <code>admin@autoihssen.dz</code> / <code>Admin@2026!</code></p>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="/admin/login">
            <?= csrfField() ?>
            <div class="form-group" style="margin-bottom:1rem;">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" required autofocus>
            </div>
            <div class="form-group" style="margin-bottom:1.5rem;">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
        </form>
        <div style="margin-top:1.25rem;text-align:center;">
            <a href="/" style="font-size:0.85rem;color:var(--text-secondary);">← Back to Public Website</a>
        </div>
    </div>
</body>
</html>
