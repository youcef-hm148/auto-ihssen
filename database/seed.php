<?php
declare(strict_types=1);

/**
 * Idempotent database seeder for AUTO IHSSEN.
 * Seeds roles, default admin, categories, DEMO vehicles, settings, pages, services, and FAQs.
 */
function seedDatabase(PDO $pdo): void
{
    // 1. Roles
    $roles = [
        ['Super Admin', 'super_admin', json_encode(['*'])],
        ['Administrator', 'administrator', json_encode(['cars', 'categories', 'bookings', 'customers', 'reviews', 'messages', 'pages', 'media', 'settings'])],
        ['Booking Manager', 'booking_manager', json_encode(['bookings', 'customers', 'cars.view'])],
        ['Content Manager', 'content_manager', json_encode(['cars', 'categories', 'pages', 'media', 'reviews'])],
    ];
    $stmtRole = $pdo->prepare('INSERT OR IGNORE INTO roles (name, slug, permissions) VALUES (?, ?, ?)');
    foreach ($roles as $r) {
        $stmtRole->execute($r);
    }

    // 2. Default Super Admin
    $superAdminRoleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = 'super_admin'")->fetchColumn();
    $existingAdmin = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    if ((int)$existingAdmin === 0 && $superAdminRoleId > 0) {
        $hash = password_hash('Admin@2026!', PASSWORD_DEFAULT);
        $stmtAdmin = $pdo->prepare('INSERT INTO admin_users (role_id, name, email, password_hash, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmtAdmin->execute([$superAdminRoleId, 'AUTO IHSSEN Admin', 'admin@autoihssen.dz', $hash]);
    }

    // 3. Vehicle Categories
    $categories = [
        ['Economy', 'Économique', 'اقتصادية', 'economy', 1],
        ['Compact', 'Compacte', 'مدمجة', 'compact', 2],
        ['Sedan', 'Berline', 'سيدان', 'sedan', 3],
        ['SUV', 'SUV', 'دفع رباعي', 'suv', 4],
        ['Luxury', 'Luxe', 'فاخرة', 'luxury', 5],
        ['Family', 'Familiale', 'عائلية', 'family', 6],
        ['Van', 'Utilitaire / Van', 'نقل / فان', 'van', 7],
    ];
    $stmtCat = $pdo->prepare('INSERT OR IGNORE INTO vehicle_categories (name_en, name_fr, name_ar, slug, is_enabled, sort_order) VALUES (?, ?, ?, ?, 1, ?)');
    foreach ($categories as $c) {
        $stmtCat->execute($c);
    }

    // 4. Demo Vehicles (Clearly labeled as DEMO)
    $existingVehicles = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    if ($existingVehicles === 0) {
        $catMap = [];
        foreach ($pdo->query("SELECT id, slug FROM vehicle_categories") as $row) {
            $catMap[$row['slug']] = (int)$row['id'];
        }

        $demoVehicles = [
            [
                'category_id' => $catMap['compact'] ?? 1,
                'name' => 'Clio 5 Alpine Line (DEMO)',
                'brand' => 'Renault',
                'model' => 'Clio 5',
                'year' => 2024,
                'slug' => 'demo-renault-clio-5',
                'description_en' => 'DEMO VEHICLE — Agile urban compact with modern infotainment, refined interior, and fuel-efficient engine. Replace with real fleet inventory from the Admin Dashboard.',
                'description_fr' => 'VÉHICULE DÉMO — Citadine compacte agile avec système multimédia moderne et consommation maîtrisée. À remplacer par votre flotte réelle depuis le tableau de bord.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة مدينة مدمجة وعصرية، اقتصادية في استهلاك الوقود. يمكن استبدالها بأسطولكم الحقيقي من لوحة التحكم.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Valid driving license and national ID/passport required. Terms configurable in Admin.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — Permis de conduire valide et pièce d\'identité requis. Modifiable depuis l\'administration.',
                'rental_conditions_ar' => 'شروط تجريبية — رخصة سياقة سارية المفعول وبطاقة هوية. قابلة للتعديل من لوحة التحكم.',
                'daily_price' => 6500,
                'weekly_price' => 42000,
                'transmission' => 'Automatic',
                'fuel_type' => 'Petrol',
                'seats' => 5,
                'doors' => 5,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/car-compact-demo.jpg',
                'availability_status' => 'available',
                'is_featured' => 1,
            ],
            [
                'category_id' => $catMap['sedan'] ?? 3,
                'name' => 'Executive Sedan Titanium (DEMO)',
                'brand' => 'Volkswagen',
                'model' => 'Passat / Arteon',
                'year' => 2024,
                'slug' => 'demo-executive-sedan',
                'description_en' => 'DEMO VEHICLE — Refined executive sedan offering quiet highway cruising, generous legroom, and premium cabin comfort.',
                'description_fr' => 'VÉHICULE DÉMO — Berline exécutive raffinée offrant confort acoustique, espace généreux et finitions haut de gamme.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة سيدان فاخرة توفر راحة عالية في السفر ومساحة داخلية رحبة.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Minimum age and deposit requirements to be confirmed by agency.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — Âge minimum et caution à confirmer par l\'agence.',
                'rental_conditions_ar' => 'شروط تجريبية — السن الأدنى ومبلغ الضمان يتم تأكيدهما من الوكالة.',
                'daily_price' => 12000,
                'weekly_price' => 78000,
                'transmission' => 'Automatic',
                'fuel_type' => 'Diesel',
                'seats' => 5,
                'doors' => 4,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/car-sedan-demo.jpg',
                'availability_status' => 'available',
                'is_featured' => 1,
            ],
            [
                'category_id' => $catMap['suv'] ?? 4,
                'name' => 'Grand Touring SUV (DEMO)',
                'brand' => 'Dacia / Hyundai',
                'model' => 'Tucson / Duster',
                'year' => 2024,
                'slug' => 'demo-grand-suv',
                'description_en' => 'DEMO VEHICLE — Versatile SUV engineered for both Tipaza coastal drives and long-distance family travel.',
                'description_fr' => 'VÉHICULE DÉMO — SUV polyvalent idéal pour les trajets côtiers à Tipaza et les voyages longue distance en famille.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة دفع رباعي متعددة الاستخدامات مثالية للطرق الساحلية في تيبازة والسفر العائلي.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Standard agency rental agreement applies.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — Contrat de location standard de l\'agence.',
                'rental_conditions_ar' => 'شروط تجريبية — تطبق شروط عقد الإيجار القياسية للوكالة.',
                'daily_price' => 14500,
                'weekly_price' => 95000,
                'transmission' => 'Automatic',
                'fuel_type' => 'Diesel',
                'seats' => 5,
                'doors' => 5,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/car-suv-demo.jpg',
                'availability_status' => 'available',
                'is_featured' => 1,
            ],
            [
                'category_id' => $catMap['luxury'] ?? 5,
                'name' => 'Obsidian Prestige GT (DEMO)',
                'brand' => 'Mercedes-Benz / Audi',
                'model' => 'Class E / A6',
                'year' => 2025,
                'slug' => 'demo-obsidian-prestige',
                'description_en' => 'DEMO VEHICLE — Flagship luxury sedan crafted for VIP business trips, weddings, and executive transfers.',
                'description_fr' => 'VÉHICULE DÉMO — Berline de prestige conçue pour les déplacements VIP, cérémonies et voyages d\'affaires.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة فاخرة مخصصة لرحلات الأعمال والمناسبات الخاصة والتنقلات الراقية.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Prestige category verification required upon booking request.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — Vérification spécifique requise pour la catégorie prestige.',
                'rental_conditions_ar' => 'شروط تجريبية — تخضع الفئة الفاخرة للتحقق عند تأكيد الطلب.',
                'daily_price' => 22000,
                'weekly_price' => 140000,
                'transmission' => 'Automatic',
                'fuel_type' => 'Hybrid',
                'seats' => 5,
                'doors' => 4,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/hero-luxury-car.jpg',
                'availability_status' => 'available',
                'is_featured' => 1,
            ],
            [
                'category_id' => $catMap['economy'] ?? 1,
                'name' => 'City Swift Edition (DEMO)',
                'brand' => 'Suzuki / Kia',
                'model' => 'Swift / Picanto',
                'year' => 2024,
                'slug' => 'demo-city-swift',
                'description_en' => 'DEMO VEHICLE — Easy-to-park economy hatchback with low fuel consumption for everyday errands in Koléa and Algiers.',
                'description_fr' => 'VÉHICULE DÉMO — Citadine économique facile à garer avec faible consommation pour vos déplacements à Koléa et Alger.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة اقتصادية سهلة الركن وموفرة للوقود للتنقل اليومي في القليعة والجزائر.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Replace with verified agency terms.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — À remplacer par les conditions vérifiées.',
                'rental_conditions_ar' => 'شروط تجريبية — تستبدل بشروط الوكالة المعتمدة.',
                'daily_price' => 5500,
                'weekly_price' => 35000,
                'transmission' => 'Manual',
                'fuel_type' => 'Petrol',
                'seats' => 5,
                'doors' => 5,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/car-compact-demo.jpg',
                'availability_status' => 'reserved',
                'is_featured' => 0,
            ],
            [
                'category_id' => $catMap['family'] ?? 6,
                'name' => 'Tourer 7-Seat Family (DEMO)',
                'brand' => 'Peugeot / Renault',
                'model' => 'Rifter / Kangoo',
                'year' => 2023,
                'slug' => 'demo-family-tourer',
                'description_en' => 'DEMO VEHICLE — Spacious 7-seat family vehicle with modular luggage capacity for group excursions.',
                'description_fr' => 'VÉHICULE DÉMO — Véhicule familial spacieux 7 places avec grand coffre modulable.',
                'description_ar' => 'مركبة تجريبية (DEMO) — سيارة عائلية واسعة بـ 7 مقاعد ومساحة أمتعة كبيرة للرحلات.',
                'rental_conditions_en' => 'DEMO CONDITIONS — Replace with verified agency terms.',
                'rental_conditions_fr' => 'CONDITIONS DÉMO — À remplacer par les conditions vérifiées.',
                'rental_conditions_ar' => 'شروط تجريبية — تستبدل بشروط الوكالة المعتمدة.',
                'daily_price' => 11000,
                'weekly_price' => 70000,
                'transmission' => 'Manual',
                'fuel_type' => 'Diesel',
                'seats' => 7,
                'doors' => 5,
                'air_conditioning' => 1,
                'main_image' => '/assets/images/car-suv-demo.jpg',
                'availability_status' => 'available',
                'is_featured' => 0,
            ],
        ];

        $stmtVeh = $pdo->prepare('
            INSERT INTO vehicles (
                category_id, name, brand, model, year, slug,
                description_en, description_fr, description_ar,
                rental_conditions_en, rental_conditions_fr, rental_conditions_ar,
                daily_price, weekly_price, currency, transmission, fuel_type,
                seats, doors, air_conditioning, main_image,
                availability_status, is_featured, is_published, is_demo
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?,
                ?, ?, "DZD", ?, ?,
                ?, ?, ?, ?,
                ?, ?, 1, 1
            )
        ');
        $stmtImg = $pdo->prepare('INSERT INTO vehicle_images (vehicle_id, image_path, sort_order) VALUES (?, ?, 1)');

        foreach ($demoVehicles as $v) {
            $stmtVeh->execute([
                $v['category_id'], $v['name'], $v['brand'], $v['model'], $v['year'], $v['slug'],
                $v['description_en'], $v['description_fr'], $v['description_ar'],
                $v['rental_conditions_en'], $v['rental_conditions_fr'], $v['rental_conditions_ar'],
                $v['daily_price'], $v['weekly_price'], $v['transmission'], $v['fuel_type'],
                $v['seats'], $v['doors'], $v['air_conditioning'], $v['main_image'],
                $v['availability_status'], $v['is_featured'],
            ]);
            $vid = (int)$pdo->lastInsertId();
            $stmtImg->execute([$vid, $v['main_image']]);
        }
    }

    // 5. Business Settings
    $settings = [
        'business_name' => 'AUTO IHSSEN',
        'slogan_en' => 'Your Journey Starts With the Right Car.',
        'slogan_fr' => 'Votre voyage commence avec la bonne voiture.',
        'slogan_ar' => 'رحلتك تبدأ بالسيارة المناسبة.',
        'address' => 'JQP9+47R, Koléa, Tipaza, Algeria',
        'latitude' => '36.6353698',
        'longitude' => '2.7681451',
        'maps_url' => 'https://www.google.com/maps/place/AUTO+IHSSEN/',
        'opening_hours' => '10:00 – 23:00 (Dimanche – Samedi / To be confirmed)',
        'phone' => '',
        'whatsapp' => '',
        'email' => '',
        'facebook_url' => '',
        'instagram_url' => '',
        'tiktok_url' => '',
        'default_language' => 'fr',
        'currency' => 'DZD',
        'show_demo_vehicles' => '1',
        'booking_notice_en' => 'Submitting this form sends a reservation request. Our team will contact you to confirm availability and final terms.',
        'booking_notice_fr' => 'L\'envoi de ce formulaire constitue une demande de réservation. Notre équipe vous contactera pour confirmer la disponibilité.',
        'booking_notice_ar' => 'إرسال هذا النموذج يُعد طلب حجز مبدئي وليس تأكيداً تلقائياً. سيتواصل معك فريقنا لتأكيد التوفر والشروط.',
    ];
    $stmtSet = $pdo->prepare('INSERT OR IGNORE INTO business_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $stmtSet->execute([$k, $v]);
    }

    // 6. Services (Disabled by default until confirmed by business owner)
    $services = [
        ['daily-rental', 'car', 'Daily Car Rental', 'Location Journalière', 'كراء يومي', 'Flexible daily vehicle rentals tailored to your schedule.', 'Location flexible à la journée adaptée à votre emploi du temps.', 'تأجير سيارات يومي مرن يناسب جدولك.', 0, 1],
        ['weekly-rental', 'calendar', 'Weekly Rental', 'Location Hebdomadaire', 'كراء أسبوعي', 'Advantageous weekly packages for business or family stays.', 'Formules hebdomadaires avantageuses pour vos séjours.', 'باقات أسبوعية مناسبة لإقامات العمل والعائلة.', 0, 2],
        ['long-term-rental', 'clock', 'Long-Term Rental', 'Location Longue Durée', 'كراء طويل الأمد', 'Monthly and extended mobility solutions for individuals and companies.', 'Solutions de mobilité mensuelles pour particuliers et entreprises.', 'حلول تنقل شهرية وطويلة الأمد للأفراد والشركات.', 0, 3],
        ['airport-delivery', 'plane', 'Airport Delivery', 'Livraison Aéroport', 'التوصيل للمطار', 'Convenient vehicle handover upon your arrival (subject to confirmation).', 'Remise du véhicule à votre arrivée (sur confirmation).', 'تسليم السيارة عند وصولك إلى المطار (حسب التأكيد).', 0, 4],
        ['driver-service', 'user-check', 'Chauffeur Service', 'Voiture avec Chauffeur', 'سيارة مع سائق', 'Dedicated professional driver option upon request.', 'Option chauffeur professionnel sur demande.', 'خدمة سائق محترف عند الطلب.', 0, 5],
    ];
    $stmtSrv = $pdo->prepare('INSERT OR IGNORE INTO services (slug, icon, title_en, title_fr, title_ar, description_en, description_fr, description_ar, is_enabled, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($services as $s) {
        $stmtSrv->execute($s);
    }

    // 7. FAQs (Unpublished by default until verified answers are added)
    $existingFaqs = (int)$pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
    if ($existingFaqs === 0) {
        $faqs = [
            ['What documents are required to rent a car?', 'Quels documents sont requis pour louer une voiture ?', 'ما هي الوثائق المطلوبة لاستئجار سيارة؟', 'To be confirmed by AUTO IHSSEN management.', 'À confirmer par la direction d\'AUTO IHSSEN.', 'يتم تأكيدها من طرف إدارة AUTO IHSSEN.', 0, 1],
            ['What is the minimum rental age?', 'Quel est l\'âge minimum pour louer ?', 'ما هو الحد الأدنى للعمر؟', 'To be confirmed by AUTO IHSSEN management.', 'À confirmer par la direction d\'AUTO IHSSEN.', 'يتم تأكيده من طرف إدارة AUTO IHSSEN.', 0, 2],
            ['Is a security deposit required?', 'Une caution est-elle demandée ?', 'هل يُطلب مبلغ ضمان (Caution)؟', 'To be confirmed by AUTO IHSSEN management.', 'À confirmer par la direction d\'AUTO IHSSEN.', 'يتم تأكيده من طرف إدارة AUTO IHSSEN.', 0, 3],
            ['Can I extend my rental duration?', 'Puis-je prolonger la durée de ma location ?', 'هل يمكنني تمديد مدة الإيجار؟', 'To be confirmed by AUTO IHSSEN management.', 'À confirmer par la direction d\'AUTO IHSSEN.', 'يتم تأكيده من طرف إدارة AUTO IHSSEN.', 0, 4],
            ['Is insurance included?', 'L\'assurance est-elle incluse ?', 'هل التأمين مشمول؟', 'To be confirmed by AUTO IHSSEN management.', 'À confirmer par la direction d\'AUTO IHSSEN.', 'يتم تأكيده من طرف إدارة AUTO IHSSEN.', 0, 5],
            ['How do I confirm a booking request?', 'Comment confirmer une demande de réservation ?', 'كيف يتم تأكيد طلب الحجز؟', 'Submit your request online and our agency team will contact you directly to finalize confirmation.', 'Envoyez votre demande en ligne et notre équipe vous contactera directement pour finaliser la confirmation.', 'أرسل طلبك عبر الموقع وسيتواصل معك فريق الوكالة مباشرة لإتمام التأكيد.', 1, 6],
        ];
        $stmtFaq = $pdo->prepare('INSERT INTO faqs (question_en, question_fr, question_ar, answer_en, answer_fr, answer_ar, is_published, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($faqs as $f) {
            $stmtFaq->execute($f);
        }
    }

    // 8. Pages (About + Legal Templates)
    $pages = [
        [
            'about',
            'About AUTO IHSSEN',
            'À Propos d\'AUTO IHSSEN',
            'من نحن — AUTO IHSSEN',
            "AUTO IHSSEN is a car rental agency located in Koléa, Tipaza, Algeria.\n\nOur mission is to provide reliable, well-maintained vehicles and a transparent reservation experience for residents, travelers, and professionals.\n\n[Editable from Admin Dashboard -> Pages]",
            "AUTO IHSSEN est une agence de location de voitures située à Koléa, Tipaza, Algérie.\n\nNotre mission est d'offrir des véhicules fiables, entretenus avec soin, et une expérience de réservation transparente pour les particuliers, voyageurs et professionnels.\n\n[Modifiable depuis Administration -> Pages]",
            "AUTO IHSSEN هي وكالة لكراء السيارات تقع في القليعة، ولاية تيبازة، الجزائر.\n\nرسالتنا هي توفير مركبات موثوقة ومُعتنى بها جيداً مع تجربة حجز واضحة وشفافة للأفراد والمسافرين والمهنيين.\n\n[قابل للتعديل من لوحة التحكم -> الصفحات]",
            'Learn more about AUTO IHSSEN, car rental agency in Koléa, Tipaza, Algeria.',
            'Découvrez AUTO IHSSEN, agence de location de voitures à Koléa, Tipaza, Algérie.',
            'تعرف على وكالة AUTO IHSSEN لكراء السيارات في القليعة، تيبازة، الجزائر.'
        ],
        [
            'terms',
            'Terms & Conditions (Draft for Review)',
            'Conditions Générales (Brouillon à valider)',
            'الشروط والأحكام (مسودة للمراجعة)',
            "[PLACEHOLDER POLICY — REVIEW BEFORE PUBLICATION]\n\nThese Terms & Conditions govern vehicle rental requests submitted through AUTO IHSSEN. Final rental contracts, age limits, driving license requirements, and deposit terms are confirmed directly at the agency in Koléa, Tipaza.",
            "[POLITIQUE PROVISOIRE — À VALIDER AVANT PUBLICATION]\n\nLes présentes conditions régissent les demandes de location effectuées via AUTO IHSSEN. Le contrat final, l'âge minimum, les documents requis et la caution sont confirmés directement en agence à Koléa, Tipaza.",
            "[مسودة سياسة — للمراجعة قبل النشر]\n\nتنظم هذه الشروط والأحكام طلبات كراء السيارات المقدمة عبر موقع AUTO IHSSEN. يتم تأكيد بنود العقد النهائي والسن الأدنى والوثائق المطلوبة والضمان مباشرة لدى الوكالة في القليعة، تيبازة.",
            'Terms and conditions for AUTO IHSSEN car rental in Koléa, Tipaza.',
            'Conditions générales de location AUTO IHSSEN à Koléa, Tipaza.',
            'شروط وأحكام كراء السيارات لدى AUTO IHSSEN القليعة تيبازة.'
        ],
        [
            'privacy',
            'Privacy Policy (Draft for Review)',
            'Politique de Confidentialité (Brouillon à valider)',
            'سياسة الخصوصية (مسودة للمراجعة)',
            "[PLACEHOLDER POLICY — REVIEW BEFORE PUBLICATION]\n\nAUTO IHSSEN collects only the contact and reservation details necessary to process your vehicle rental inquiry. Customer information is never sold or shared with unauthorized third parties.",
            "[POLITIQUE PROVISOIRE — À VALIDER AVANT PUBLICATION]\n\nAUTO IHSSEN collecte uniquement les coordonnées nécessaires au traitement de votre demande de réservation. Vos données ne sont jamais vendues ni partagées à des tiers non autorisés.",
            "[مسودة سياسة — للمراجعة قبل النشر]\n\nتقوم AUTO IHSSEN بجمع بيانات الاتصال والحجز الضرورية فقط لمعالجة طلبك، ولا يتم بيع بيانات العملاء أو مشاركتها مع أي أطراف غير مصرح لها.",
            'Privacy policy of AUTO IHSSEN.',
            'Politique de confidentialité d\'AUTO IHSSEN.',
            'سياسة الخصوصية لوكالة AUTO IHSSEN.'
        ],
        [
            'cancellation',
            'Cancellation Policy (Draft for Review)',
            'Politique d\'Annulation (Brouillon à valider)',
            'سياسة الإلغاء (مسودة للمراجعة)',
            "[PLACEHOLDER POLICY — REVIEW BEFORE PUBLICATION]\n\nReservation requests submitted online are not binding until confirmed by AUTO IHSSEN. To modify or cancel a request, please contact the agency as early as possible.",
            "[POLITIQUE PROVISOIRE — À VALIDER AVANT PUBLICATION]\n\nLes demandes soumises en ligne ne deviennent définitives qu'après confirmation par AUTO IHSSEN. Pour modifier ou annuler une demande, veuillez contacter l'agence au plus tôt.",
            "[مسودة سياسة — للمراجعة قبل النشر]\n\nطلبات الحجز المرسلة عبر الإنترنت غير ملزمة إلا بعد تأكيدها من طرف AUTO IHSSEN. لتعديل أو إلغاء الطلب يرجى التواصل مع الوكالة في أقرب وقت.",
            'Cancellation policy for AUTO IHSSEN.',
            'Politique d\'annulation AUTO IHSSEN.',
            'سياسة الإلغاء لدى AUTO IHSSEN.'
        ],
    ];
    $stmtPage = $pdo->prepare('INSERT OR IGNORE INTO pages (slug, title_en, title_fr, title_ar, content_en, content_fr, content_ar, meta_description_en, meta_description_fr, meta_description_ar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($pages as $p) {
        $stmtPage->execute($p);
    }
}
