<?php
declare(strict_types=1);
$siteName = getSetting('business_name', 'AUTO IHSSEN');
$waUrl = getWhatsAppUrl('Hello AUTO IHSSEN, I would like to inquire about renting a vehicle.');
?>
</main>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand-logo" style="margin-bottom: 1rem;">
                    <span class="brand-mark">AI</span>
                    <span><?= e($siteName) ?></span>
                </div>
                <p style="color: var(--text-secondary); font-size: 0.92rem; max-width: 320px;">
                    <?= e(t('hero_desc')) ?>
                </p>
            </div>
            <div>
                <h4 class="footer-heading"><?= e(t('nav_fleet')) ?></h4>
                <ul class="footer-links">
                    <li><a href="/"><?= e(t('nav_home')) ?></a></li>
                    <li><a href="/cars"><?= e(t('nav_fleet')) ?></a></li>
                    <li><a href="/booking"><?= e(t('nav_book')) ?></a></li>
                    <li><a href="/services"><?= e(t('nav_services')) ?></a></li>
                    <li><a href="/about"><?= e(t('nav_about')) ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-heading"><?= e(t('footer_legal')) ?></h4>
                <ul class="footer-links">
                    <li><a href="/faq"><?= e(t('nav_faq')) ?></a></li>
                    <li><a href="/terms"><?= e(t('footer_terms')) ?></a></li>
                    <li><a href="/privacy"><?= e(t('footer_privacy')) ?></a></li>
                    <li><a href="/cancellation"><?= e(t('footer_cancellation')) ?></a></li>
                    <li><a href="/admin"><?= e('Admin') ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-heading"><?= e(t('nav_contact')) ?></h4>
                <ul class="footer-links">
                    <li><?= e(getSetting('address', 'Koléa, Tipaza, Algeria')) ?></li>
                    <li><?= e(getSetting('opening_hours', '10:00 – 23:00')) ?></li>
                    <li><?= getSetting('phone') ? e(getSetting('phone')) : e(t('not_configured')) ?></li>
                    <li><a href="<?= e(getSetting('maps_url')) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--gold);"><?= e(t('open_maps')) ?> ↗</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> <?= e($siteName) ?> — Koléa, Tipaza, Algeria. <?= e(t('footer_rights')) ?></span>
            <span>Location voiture Koléa • Tipaza • كراء السيارات القليعة</span>
        </div>
    </div>
</footer>

<?php if ($waUrl): ?>
    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-float" aria-label="WhatsApp">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm5.82 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.93-4.37-.14-.19-1.18-1.57-1.18-3 0-1.43.75-2.13 1.01-2.42.26-.29.58-.36.77-.36.19 0 .38 0 .55.01.18.01.42-.07.66.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.31.38-.44.51-.14.14-.29.3-.13.59.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.41.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.69-.17 1.37z"/></svg>
    </a>
<?php endif; ?>

<script src="/assets/js/app.js"></script>
</body>
</html>
