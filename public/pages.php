<?php
declare(strict_types=1);

$pdo = getDB();

function renderCmsPage(string $slug): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE slug = ?');
    $stmt->execute([$slug]);
    $page = $stmt->fetch();

    if (!$page) {
        http_response_code(404);
        require dirname(__DIR__) . '/includes/header.php';
        echo '<section class="section"><div class="container"><h1>404</h1></div></section>';
        require dirname(__DIR__) . '/includes/footer.php';
        return;
    }

    $pageTitle = localized($page, 'title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
    $pageDesc = localized($page, 'meta_description');
    require dirname(__DIR__) . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container" style="max-width: 860px;">
            <span class="section-eyebrow">AUTO IHSSEN</span>
            <h1 class="section-title"><?= e(localized($page, 'title')) ?></h1>
            <div class="card card-body" style="color: var(--ivory); line-height: 1.8;">
                <?= nl2br(e(localized($page, 'content'))) ?>
            </div>
            <?php if ($slug === 'about'): ?>
                <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="/cars" class="btn btn-primary"><?= e(t('cta_explore')) ?></a>
                    <a href="/contact" class="btn btn-outline"><?= e(t('cta_contact')) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
    require dirname(__DIR__) . '/includes/footer.php';
}

function renderServicesPage(): void
{
    $pdo = getDB();
    $services = $pdo->query('SELECT * FROM services WHERE is_enabled = 1 ORDER BY sort_order ASC')->fetchAll();
    $pageTitle = t('services_title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
    require dirname(__DIR__) . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow"><?= e(t('services_eyebrow')) ?></span>
                <h1 class="section-title"><?= e(t('services_title')) ?></h1>
            </div>
            <?php if (count($services) > 0): ?>
                <div class="grid-3">
                    <?php foreach ($services as $srv): ?>
                        <div class="card card-body">
                            <h3 style="margin:0 0 0.5rem;color:var(--ivory);"><?= e(localized($srv, 'title')) ?></h3>
                            <p style="margin:0;color:var(--text-secondary);"><?= e(localized($srv, 'description')) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <?= e(t('services_disabled_note')) ?>
                    <div style="margin-top:1rem;"><a href="/contact" class="btn btn-primary btn-sm"><?= e(t('cta_contact')) ?></a></div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
    require dirname(__DIR__) . '/includes/footer.php';
}

function renderFaqPage(): void
{
    $pdo = getDB();
    $faqs = $pdo->query('SELECT * FROM faqs WHERE is_published = 1 ORDER BY sort_order ASC')->fetchAll();
    $pageTitle = t('faq_title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
    require dirname(__DIR__) . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container" style="max-width: 860px;">
            <div class="section-header">
                <span class="section-eyebrow"><?= e(t('faq_eyebrow')) ?></span>
                <h1 class="section-title"><?= e(t('faq_title')) ?></h1>
            </div>
            <?php if (count($faqs) === 0): ?>
                <div class="alert alert-info"><?= e(t('not_configured')) ?></div>
            <?php else: ?>
                <?php foreach ($faqs as $faq): ?>
                    <div class="faq-item">
                        <button type="button" class="faq-trigger">
                            <span><?= e(localized($faq, 'question')) ?></span>
                            <span style="color:var(--gold);">+</span>
                        </button>
                        <div class="faq-body"><?= e(localized($faq, 'answer')) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php
    require dirname(__DIR__) . '/includes/footer.php';
}

function renderContactPage(): void
{
    $pdo = getDB();
    $error = '';
    $success = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
            $error = t('err_csrf');
        } elseif (!checkRateLimit('contact_submit', 8, 300)) {
            $error = 'Too many messages. Please wait.';
        } elseif ($name === '' || $phone === '' || $message === '') {
            $error = t('err_required');
        } elseif (!preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
            $error = t('err_phone');
        } else {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (full_name, phone, email, subject, message) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $phone, $email !== '' ? $email : null, $subject, $message]);
            $success = true;
        }
    }

    $pageTitle = t('contact_title') . ' — ' . getSetting('business_name', 'AUTO IHSSEN');
    require dirname(__DIR__) . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow"><?= e(t('location_eyebrow')) ?></span>
                <h1 class="section-title"><?= e(t('contact_title')) ?></h1>
                <p class="section-subtitle"><?= e(t('contact_subtitle')) ?></p>
            </div>

            <div class="grid-2" style="align-items: start; gap: 2rem;">
                <div class="card card-body">
                    <?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
                    <?php if ($success): ?><div class="alert alert-success"><?= e(t('contact_success')) ?></div><?php endif; ?>
                    <form method="POST" action="/contact">
                        <?= csrfField() ?>
                        <div class="form-group" style="margin-bottom:1rem;">
                            <label class="form-label"><?= e(t('booking_name')) ?> *</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom:1rem;">
                            <label class="form-label"><?= e(t('booking_phone')) ?> *</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom:1rem;">
                            <label class="form-label"><?= e(t('booking_email')) ?></label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:1rem;">
                            <label class="form-label"><?= e(t('contact_subject')) ?></label>
                            <input type="text" name="subject" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:1.25rem;">
                            <label class="form-label"><?= e(t('contact_message')) ?> *</label>
                            <textarea name="message" class="form-control" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;"><?= e(t('contact_send')) ?></button>
                    </form>
                </div>

                <div style="display:flex;flex-direction:column;gap:1.25rem;">
                    <div class="card card-body">
                        <h3 style="margin:0 0 1rem;color:var(--gold);"><?= e(getSetting('business_name', 'AUTO IHSSEN')) ?></h3>
                        <p style="margin:0 0 0.6rem;"><strong>Address:</strong> <?= e(getSetting('address')) ?></p>
                        <p style="margin:0 0 0.6rem;"><strong>Hours:</strong> <?= e(getSetting('opening_hours')) ?></p>
                        <p style="margin:0 0 0.6rem;"><strong>Phone:</strong> <?= getSetting('phone') ? e(getSetting('phone')) : e(t('not_configured')) ?></p>
                        <p style="margin:0 0 1rem;"><strong>Email:</strong> <?= getSetting('email') ? e(getSetting('email')) : e(t('not_configured')) ?></p>
                        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                            <a href="<?= e(getSetting('maps_url')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"><?= e(t('open_maps')) ?> ↗</a>
                            <?php if ($wa = getWhatsAppUrl('Hello AUTO IHSSEN')): ?>
                                <a href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">WhatsApp ↗</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card" style="height:280px;">
                        <iframe title="AUTO IHSSEN Map" width="100%" height="100%" style="border:0;filter:grayscale(20%) invert(90%) contrast(92%);" loading="lazy" src="https://maps.google.com/maps?q=36.6353698,2.7681451&z=15&output=embed"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
    require dirname(__DIR__) . '/includes/footer.php';
}
