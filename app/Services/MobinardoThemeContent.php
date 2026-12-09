<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MobinardoThemeContent
{
    public static function normalizeLang(?string $lang): string
    {
        $l = strtolower(substr(trim((string) $lang), 0, 2));
        return in_array($l, ['fr', 'en', 'ar'], true) ? $l : 'fr';
    }

    /**
     * Authentic Mobi-Nardo content (from https://mobi-nardo.com/accueil) in FR, EN, and AR.
     */
    public static function defaultContent(string $lang = 'fr'): array
    {
        $lang = self::normalizeLang($lang);

        $data = [
            'fr' => [
                'phone'      => '+212 664351312',
                'whatsapp'   => '+212 664351312',
                'email'      => 'info@mobi-nardo.ma / contact@mobi-nardo.ma',
                'top_bar'    => 'Nouvelles Expériences Mobinardo • Livraison rapide partout au Maroc • +212 664351312',
                'hero_title' => 'Nouvelles Expériences : Découvrez le Monde Mobinardo',
                'hero_sub'   => 'Profitez de prix compétitifs, d’une livraison rapide et d’une large sélection pour votre prochain projet de mobilité.',
                'hero_btn'   => 'Explorez Notre Gamme',

                'nav_home'     => 'Accueil',
                'nav_store'    => 'Store',
                'nav_motos'    => 'Moto',
                'nav_brands'   => 'Marques',
                'nav_toys'     => 'Gadgets & Jouets',
                'nav_acc'      => 'Accessoires',
                'nav_contact'  => 'Contact',
                'hero_cta_discover' => "Découvrir l'univers",
                'btn_testride' => 'Demander un essai',
                'btn_call'     => 'Appelez-Nous',
                'btn_discover' => 'Découvrir',
                'btn_all_cat'  => 'Tout le catalogue',

                'brands_kicker' => 'Des marques de référence',
                'brands_title'  => 'Nos Marques',
                'brands_link'   => 'Découvrir les gammes',
                'gamme_kicker'  => 'La Gamme',
                'gamme_title'   => 'Motos, Scooters & Modèles',
                'stats_kicker'  => 'Performance & Confiance',
                'stats_title'   => 'en chiffres',
                'stat_1_lbl'    => 'Modèles & familles',
                'stat_2_lbl'    => 'Marques partenaires',
                'stat_3_lbl'    => 'Motos livrées',
                'stat_4_lbl'    => 'Garantie & SAV',

                'featured_kicker' => 'Découvrez nos Motos',
                'featured_title'  => 'Explorez Notre Collection Exaltante de Motos',
                'featured_sub'    => 'Découvrez notre large gamme de motos de haute qualité conçues pour tous les pilotes, des débutants aux passionnés expérimentés.',

                'univers_kicker' => 'Spécialiste de la Mobilité',
                'univers_title'  => 'Vélos, Motos, Gadgets et Accessoires Mobinardo',
                'univers_sub'    => 'Trouvez tout ce dont vous avez besoin pour vos déplacements, des motos aux jouets et accessoires pour les petits et les grands.',
                'univers' => [
                    [
                        'tag'    => 'Découvrez nos Motos',
                        'title'  => 'Explorez Notre Collection Exaltante de Motos',
                        'desc'   => 'Découvrez notre large gamme de motos de haute qualité conçues pour tous les pilotes, des débutants aux passionnés expérimentés.',
                        'btn'    => 'Explorer les Motos',
                        'image'  => 'assets/storefront/category-1.jpeg',
                        'points' => ['Excellence en Performance', 'Conception Innovante', 'Priorité à la Sécurité', 'Esprit d’Aventure'],
                    ],
                    [
                        'tag'    => 'Découvrez nos Gadgets et Jouets',
                        'title'  => 'Plaisir en Miniature : Les Jouets de Mobi Nardo',
                        'desc'   => 'Plongez dans un monde de gadgets innovants, de jouets amusants et de trottinettes électriques pour des moments de divertissement sans fin.',
                        'btn'    => 'Explorer les Jouets',
                        'image'  => 'assets/storefront/category-2.jpeg',
                        'points' => ['Innovation Ludique', 'Sécurité Enfantine', 'Aventure Urbaine', 'Qualité et Fiabilité'],
                    ],
                    [
                        'tag'    => 'Explorez nos Accessoires',
                        'title'  => 'Style Sur Deux Roues : Accessoires Signés Mobi Nardo',
                        'desc'   => 'Trouvez les accessoires parfaits pour améliorer votre expérience de conduite : casques, pièces de rechange et équipements de protection.',
                        'btn'    => 'Découvrir les Accessoires',
                        'image'  => 'assets/storefront/category-3.jpeg',
                        'points' => ['Protection Maximale', 'Confort Optimal', 'Style Personnalisé', 'Fonctionnalités Pratiques'],
                    ],
                ],

                'about_kicker' => 'À Propos de Mobinardo',
                'about_title'  => 'À Propos de Mobinardo',
                'about_text'   => 'Depuis de nombreuses années, Mobinardo s’engage à fournir des solutions de mobilité de qualité supérieure, adaptées aux besoins de chacun. Grâce à notre expertise et notre passion pour l’innovation, nous nous efforçons de garantir la satisfaction de nos clients à chaque étape de leur parcours.',
                'about_btn'    => 'Contactez-Nous Maintenant',
                'about_pillars' => [
                    ['title' => 'Qualité et Fiabilité', 'desc' => 'Des produits conçus pour durer, sans compromis sur la qualité.'],
                    ['title' => 'Diversité et Innovation', 'desc' => 'Une gamme variée de produits innovants pour répondre à tous les besoins de mobilité.'],
                    ['title' => 'Service Client Exceptionnel', 'desc' => 'Une équipe dévouée prête à vous accompagner et à répondre à toutes vos questions.'],
                    ['title' => 'Satisfaction Client', 'desc' => 'Nous nous engageons à dépasser vos attentes à chaque interaction.'],
                ],

                'testimonial_title' => 'Témoignages De Nos Clients Fidèles',
                'testimonial_quote' => '« Conduite fluide, performances imbattables. Mon choix privilégié pour les déplacements en ville. »',
                'cta_title'         => 'Prêt à Vivre l’Aventure Mobinardo ?',
                'cta_text'          => 'Parcourez notre gamme complète de produits de mobilité pour trouver celui qui correspond le mieux à votre style de vie.',
                'cta_btn'           => 'Découvrez Nos Produits',

                'news_title'   => 'Restez informé de nos arrivages et offres exclusives',
                'news_btn'     => "S'inscrire",
                'footer_desc'  => 'Mobi Nardo propose une large gamme de motos, vélos, gadgets et accessoires de mobilité pour toute la famille. Qualité, choix et service client exceptionnel sont au rendez-vous pour des déplacements en toute sécurité et style.',
                'footer_note'  => '© ' . date('Y') . ' Mobi-Nardo. Tous droits réservés.',
                'footer_tags'  => '#MotoMaroc #MobinardoMoto #MobinardoAccessoires #Mobinardo #MotoAcheter',
                'ql1_title'    => 'LIENS RAPIDES',
                'ql2_title'    => 'NOS UNIVERS',
                'ql3_title'    => 'CONTACT',
            ],

            'en' => [
                'phone'      => '+212 664351312',
                'whatsapp'   => '+212 664351312',
                'email'      => 'info@mobi-nardo.ma / contact@mobi-nardo.ma',
                'top_bar'    => 'New Experiences with Mobinardo • Fast delivery across Morocco • +212 664351312',
                'hero_title' => 'New Experiences: Discover the World of Mobinardo',
                'hero_sub'   => 'Enjoy competitive prices, fast delivery, and a wide selection for your next mobility project.',
                'hero_btn'   => 'Explore Our Range',

                'nav_home'     => 'Home',
                'nav_store'    => 'Store',
                'nav_motos'    => 'Motorcycles',
                'nav_brands'   => 'Brands',
                'nav_toys'     => 'Gadgets & Toys',
                'nav_acc'      => 'Accessories',
                'nav_contact'  => 'Contact',
                'hero_cta_discover' => 'Discover the universe',
                'btn_testride' => 'Book a Test Ride',
                'btn_call'     => 'Call Us',
                'btn_discover' => 'Discover',
                'btn_all_cat'  => 'Full Catalog',

                'brands_kicker' => 'Leading Brands',
                'brands_title'  => 'Our Brands',
                'brands_link'   => 'Explore lineups',
                'gamme_kicker'  => 'The Lineup',
                'gamme_title'   => 'Motorcycles, Scooters & Models',
                'stats_kicker'  => 'Performance & Trust',
                'stats_title'   => 'in numbers',
                'stat_1_lbl'    => 'Models & families',
                'stat_2_lbl'    => 'Partner brands',
                'stat_3_lbl'    => 'Bikes delivered',
                'stat_4_lbl'    => 'Warranty & support',

                'featured_kicker' => 'Discover Our Motorcycles',
                'featured_title'  => 'Explore Our Exciting Motorcycle Collection',
                'featured_sub'    => 'Discover our wide range of high-quality motorcycles designed for every rider, from beginners to seasoned enthusiasts.',

                'univers_kicker' => 'Mobility Specialist',
                'univers_title'  => 'Bikes, Motorcycles, Gadgets & Mobinardo Accessories',
                'univers_sub'    => 'Find everything you need for your daily rides, from motorcycles and e-scooters to fun gadgets and protective gear for the whole family.',
                'univers' => [
                    [
                        'tag'    => 'Discover Our Motorcycles',
                        'title'  => 'Explore Our Exciting Motorcycle Collection',
                        'desc'   => 'Discover our wide range of high-quality motorcycles designed for every rider. Speed, style, and reliable performance await.',
                        'btn'    => 'Explore Motorcycles',
                        'image'  => 'assets/storefront/category-1.jpeg',
                        'points' => ['Performance Excellence', 'Innovative Design', 'Safety First', 'Spirit of Adventure'],
                    ],
                    [
                        'tag'    => 'Discover Our Gadgets & Toys',
                        'title'  => 'Miniature Fun: Mobi Nardo Toys & E-Scooters',
                        'desc'   => 'Dive into a world of innovative gadgets, exciting toys, and electric scooters built for endless urban fun.',
                        'btn'    => 'Explore Toys',
                        'image'  => 'assets/storefront/category-2.jpeg',
                        'points' => ['Playful Innovation', 'Child Safety', 'Urban Adventure', 'Quality & Reliability'],
                    ],
                    [
                        'tag'    => 'Explore Our Accessories',
                        'title'  => 'Style On Two Wheels: Mobi Nardo Accessories',
                        'desc'   => 'Find the perfect accessories to upgrade your ride — helmets, spare parts, protective gear, and practical add-ons.',
                        'btn'    => 'Discover Accessories',
                        'image'  => 'assets/storefront/category-3.jpeg',
                        'points' => ['Maximum Protection', 'Optimal Comfort', 'Custom Style', 'Practical Features'],
                    ],
                ],

                'about_kicker' => 'About Mobinardo',
                'about_title'  => 'About Mobinardo',
                'about_text'   => 'For years, Mobinardo has been committed to providing superior mobility solutions tailored to everyone. Through our expertise and passion for innovation, we strive to guarantee customer satisfaction at every step.',
                'about_btn'    => 'Contact Us Now',
                'about_pillars' => [
                    ['title' => 'Quality & Reliability', 'desc' => 'Products built to last with zero compromise on quality.'],
                    ['title' => 'Diversity & Innovation', 'desc' => 'A wide range of innovative products for every mobility need.'],
                    ['title' => 'Exceptional Service', 'desc' => 'A dedicated team ready to assist and answer all your questions.'],
                    ['title' => 'Customer Satisfaction', 'desc' => 'Committed to exceeding your expectations at every interaction.'],
                ],

                'testimonial_title' => 'What Our Loyal Customers Say',
                'testimonial_quote' => '“Smooth ride, unbeatable performance. My top choice for getting around the city.”',
                'cta_title'         => 'Ready to Live the Mobinardo Adventure?',
                'cta_text'          => 'Browse our complete range of mobility products to find the one that best fits your lifestyle.',
                'cta_btn'           => 'Discover Our Products',

                'news_title'   => 'Stay updated on new arrivals and exclusive offers',
                'news_btn'     => 'Subscribe',
                'footer_desc'  => 'Mobi Nardo offers a wide range of motorcycles, bikes, gadgets, and mobility accessories for the whole family. Quality, choice, and exceptional customer service for safe and stylish rides.',
                'footer_note'  => '© ' . date('Y') . ' Mobi-Nardo. All rights reserved.',
                'footer_tags'  => '#MotoMaroc #MobinardoMoto #MobinardoAccessoires #Mobinardo',
                'ql1_title'    => 'QUICK LINKS',
                'ql2_title'    => 'OUR UNIVERSES',
                'ql3_title'    => 'CONTACT US',
            ],

            'ar' => [
                'phone'      => '+212 664351312',
                'whatsapp'   => '+212 664351312',
                'email'      => 'info@mobi-nardo.ma / contact@mobi-nardo.ma',
                'top_bar'    => 'تجارب جديدة مع موبيناردو • توصيل سريع في جميع أنحاء المغرب • 664351312 212+',
                'hero_title' => 'تجارب جديدة: اكتشف عالم موبيناردو',
                'hero_sub'   => 'استفد من أسعار تنافسية وتوصيل سريع وتشكيلة واسعة لمشروع التنقل القادم الخاص بك.',
                'hero_btn'   => 'استكشف مجموعتنا',

                'nav_home'     => 'الرئيسية',
                'nav_store'    => 'المتجر',
                'nav_motos'    => 'الدراجات النارية',
                'nav_brands'   => 'العلامات التجارية',
                'nav_toys'     => 'الألعاب والأجهزة',
                'nav_acc'      => 'الإكسسوارات',
                'nav_contact'  => 'اتصل بنا',
                'hero_cta_discover' => 'اكتشف عالم',
                'btn_testride' => 'اطلب تجربة قيادة',
                'btn_call'     => 'اتصل بنا',
                'btn_discover' => 'اكتشف',
                'btn_all_cat'  => 'الكتالوج الكامل',

                'brands_kicker' => 'علامات تجارية رائدة',
                'brands_title'  => 'علاماتنا التجارية',
                'brands_link'   => 'اكتشف المجموعات',
                'gamme_kicker'  => 'المجموعة',
                'gamme_title'   => 'الدراجات النارية، السكوتر والموديلات',
                'stats_kicker'  => 'الأداء والثقة',
                'stats_title'   => 'بالأرقام',
                'stat_1_lbl'    => 'موديل وفئة',
                'stat_2_lbl'    => 'علامة تجارية شريكة',
                'stat_3_lbl'    => 'دراجة تم تسليمها',
                'stat_4_lbl'    => 'ضمان وخدمة ما بعد البيع',

                'featured_kicker' => 'اكتشف دراجاتنا النارية',
                'featured_title'  => 'استكشف تشكيلتنا المميزة من الدراجات النارية',
                'featured_sub'    => 'اكتشف مجموعتنا الواسعة من الدراجات النارية عالية الجودة المصممة لجميع السائقين، من المبتدئين إلى المحترفين.',

                'univers_kicker' => 'متخصص التنقل',
                'univers_title'  => 'الدراجات النارية، الألعاب وإكسسوارات موبيناردو',
                'univers_sub'    => 'اعثر على كل ما تحتاجه لتنقلاتك اليومية، من الدراجات النارية والسكوتر الكهربائي إلى الألعاب والإكسسوارات لجميع أفراد العائلة.',
                'univers' => [
                    [
                        'tag'    => 'اكتشف دراجاتنا النارية',
                        'title'  => 'استكشف تشكيلتنا المميزة من الدراجات النارية',
                        'desc'   => 'مجموعة واسعة من الدراجات النارية عالية الجودة المصممة للأداء والأناقة والاعتمادية على الطريق.',
                        'btn'    => 'استكشف الدراجات',
                        'image'  => 'assets/storefront/category-1.jpeg',
                        'points' => ['التميز في الأداء', 'تصميم مبتكر', 'الأولوية للسلامة', 'روح المغامرة'],
                    ],
                    [
                        'tag'    => 'اكتشف الألعاب والأجهزة',
                        'title'  => 'متعة مصغرة: ألعاب وسكوتر موبيناردو',
                        'desc'   => 'اكتشف عالماً من الأجهزة المبتكرة والألعاب الممتعة والسكوتر الكهربائي لأوقات ترفيه لا تنتهي.',
                        'btn'    => 'استكشف الألعاب',
                        'image'  => 'assets/storefront/category-2.jpeg',
                        'points' => ['ابتكار ممتع', 'سلامة الأطفال', 'مغامرة حضرية', 'الجودة والموثوقية'],
                    ],
                    [
                        'tag'    => 'استكشف إكسسواراتنا',
                        'title'  => 'أناقة على عجلتين: إكسسوارات موبيناردو',
                        'desc'   => 'أفضل الإكسسوارات لتحسين تجربة القيادة: خوذات عالية الجودة، قطع غيار، ومعدات حماية وعملية.',
                        'btn'    => 'اكتشف الإكسسوارات',
                        'image'  => 'assets/storefront/category-3.jpeg',
                        'points' => ['حماية قصوى', 'راحة مثالية', 'أسلوب مخصص', 'ميزات عملية'],
                    ],
                ],

                'about_kicker' => 'حول موبيناردو',
                'about_title'  => 'حول موبيناردو',
                'about_text'   => 'منذ سنوات عديدة، تلتزم موبيناردو بتقديم حلول تنقل عالية الجودة تتناسب مع احتياجات الجميع. بفضل خبرتنا وشغفنا بالابتكار، نحرص على ضمان رضا عملائنا في كل خطوة.',
                'about_btn'    => 'تواصل معنا الآن',
                'about_pillars' => [
                    ['title' => 'الجودة والموثوقية', 'desc' => 'منتجات مصممة لتدوم طويلاً دون أي تنازل عن الجودة.'],
                    ['title' => 'التنوع والابتكار', 'desc' => 'تشكيلة متنوعة من المنتجات المبتكرة لتلبية جميع احتياجات التنقل.'],
                    ['title' => 'خدمة عملاء استثنائية', 'desc' => 'فريق متفانٍ جاهز لمرافقتك والإجابة على جميع استفساراتك.'],
                    ['title' => 'رضا العملاء', 'desc' => 'نلتزم بتجاوز توقعاتك في كل تجربة وتعامل.'],
                ],

                'testimonial_title' => 'آراء عملائنا الأوفياء',
                'testimonial_quote' => '« قيادة سلسة وأداء لا يُضاهى. خياري المفضل للتنقل داخل المدينة. »',
                'cta_title'         => 'هل أنت مستعد لعيش مغامرة موبيناردو؟',
                'cta_text'          => 'تصفح مجموعتنا الكاملة من منتجات التنقل لتجد ما يناسب أسلوب حياتك بأفضل شكل.',
                'cta_btn'           => 'اكتشف منتجاتنا',

                'news_title'   => 'ابقَ على اطلاع بآخر الوصولات والعروض الحصرية',
                'news_btn'     => 'اشترك',
                'footer_desc'  => 'تقدم موبيناردو تشكيلة واسعة من الدراجات النارية والدراجات والألعاب وإكسسوارات التنقل لجميع أفراد العائلة، مع الجودة والاختيار وخدمة العملاء الاستثنائية.',
                'footer_note'  => '© ' . date('Y') . ' موبيناردو. جميع الحقوق محفوظة.',
                'footer_tags'  => '#MotoMaroc #MobinardoMoto #MobinardoAccessoires #Mobinardo',
                'ql1_title'    => 'روابط سريعة',
                'ql2_title'    => 'عوالمنا',
                'ql3_title'    => 'اتصل بنا',
            ],
        ];

        return $data[$lang] ?? $data['fr'];
    }

    /**
     * Replace legacy placeholder strings (Lorem Ipsum, Car Parts, etc.) in theme10 JSON with Mobi-Nardo content.
     */
    public static function hydrateThemeJson(array $json, string $lang = 'fr'): array
    {
        $c = self::defaultContent($lang);
        $isPlaceholder = function ($val): bool {
            $s = strtolower(trim((string) $val));
            if ($s === '') return true;
            foreach (['lorem ipsum', 'car parts', 'contrary to popular', 'check the latest', 'most purchased product', 'trusted forever', '2025 my store', 'subscribe to us', 'introducing our latest'] as $needle) {
                if (str_contains($s, $needle)) return true;
            }
            return false;
        };

        $setIfPlaceholder = function (&$json, $sIdx, $fIdx, $replacement) use ($isPlaceholder) {
            if (isset($json[$sIdx]['inner-list'][$fIdx])) {
                if ($isPlaceholder($json[$sIdx]['inner-list'][$fIdx]['field_default_text'] ?? '')) {
                    $json[$sIdx]['inner-list'][$fIdx]['field_default_text'] = $replacement;
                }
            }
        };

        // 0: Home-Header
        $setIfPlaceholder($json, 0, 0, $c['hero_title']);
        $setIfPlaceholder($json, 0, 1, $c['hero_sub']);
        $setIfPlaceholder($json, 0, 2, $c['hero_btn']);
        // 1: Latest-Category
        $setIfPlaceholder($json, 1, 0, $c['univers_title']);
        $setIfPlaceholder($json, 1, 1, $c['univers_sub']);
        $setIfPlaceholder($json, 1, 2, $c['btn_all_cat']);
        // 2: Latest-Products
        $setIfPlaceholder($json, 2, 0, $c['featured_title']);
        $setIfPlaceholder($json, 2, 1, $c['featured_sub']);
        $setIfPlaceholder($json, 2, 2, $c['btn_all_cat']);
        $setIfPlaceholder($json, 2, 3, 'Mobi-Nardo');
        // 3: Home-Categories
        $setIfPlaceholder($json, 3, 0, $c['brands_title']);
        $setIfPlaceholder($json, 3, 1, $c['univers_sub']);
        $setIfPlaceholder($json, 3, 2, $c['brands_link']);
        // 4: Top-Purchased / About
        $setIfPlaceholder($json, 4, 0, $c['about_title']);
        $setIfPlaceholder($json, 4, 1, $c['about_text']);
        $setIfPlaceholder($json, 4, 2, $c['about_btn']);
        // 5: Testimonials
        $setIfPlaceholder($json, 5, 0, $c['testimonial_title']);
        // 6: Brand Logo / Social
        $setIfPlaceholder($json, 6, 1, $c['cta_title']);
        $setIfPlaceholder($json, 6, 2, $c['cta_text']);
        // 7: Email Subscriber
        $setIfPlaceholder($json, 7, 0, $c['news_title']);
        $setIfPlaceholder($json, 7, 1, $c['news_btn']);
        // 8: Footer 1
        $setIfPlaceholder($json, 8, 1, $c['footer_desc']);
        // 9, 11, 13: Quick link headers
        if (isset($json[9]['inner-list'][1]) && strtoupper(trim((string)($json[9]['inner-list'][1]['field_default_text'] ?? ''))) === 'STORE') {
            $json[9]['inner-list'][1]['field_default_text'] = $c['ql1_title'];
        }
        if (isset($json[11]['inner-list'][1]) && strtoupper(trim((string)($json[11]['inner-list'][1]['field_default_text'] ?? ''))) === 'ABOUT') {
            $json[11]['inner-list'][1]['field_default_text'] = $c['ql2_title'];
        }
        if (isset($json[13]['inner-list'][1]) && strtoupper(trim((string)($json[13]['inner-list'][1]['field_default_text'] ?? ''))) === 'ORDERS') {
            $json[13]['inner-list'][1]['field_default_text'] = $c['ql3_title'];
        }
        // 15: Footer Note
        $setIfPlaceholder($json, 15, 0, $c['footer_note']);

        return $json;
    }

    /**
     * Auto-translate an associative array of [key => text] from sourceLang to targetLang.
     */
    public static function autoTranslateTexts(array $texts, string $sourceLang, string $targetLang): array
    {
        $sourceLang = self::normalizeLang($sourceLang);
        $targetLang = self::normalizeLang($targetLang);

        if ($sourceLang === $targetLang) {
            return $texts;
        }

        // Build instant lookup map from our curated FR/EN/AR Mobi-Nardo dictionary
        $srcDict = self::defaultContent($sourceLang);
        $tgtDict = self::defaultContent($targetLang);
        $knownMap = [];
        foreach ($srcDict as $k => $v) {
            if (is_string($v) && isset($tgtDict[$k]) && is_string($tgtDict[$k])) {
                $knownMap[mb_strtolower(trim($v))] = $tgtDict[$k];
            }
        }

        $translated = [];
        foreach ($texts as $key => $value) {
            $text = trim((string) $value);
            if ($text === '' || is_numeric($text) || preg_match('/^(https?:\/\/|#|\/|<i\s)/i', $text)) {
                $translated[$key] = $value;
                continue;
            }

            $lower = mb_strtolower($text);
            if (isset($knownMap[$lower])) {
                $translated[$key] = $knownMap[$lower];
                continue;
            }

            $res = self::translateSingle($text, $sourceLang, $targetLang);
            $translated[$key] = $res !== null ? $res : $value;
        }

        return $translated;
    }

    protected static function translateSingle(string $text, string $from, string $to): ?string
    {
        // Primary: Google Translate public gtx endpoint
        try {
            $resp = Http::timeout(6)->get('https://translate.googleapis.com/translate_a/single', [
                'client' => 'gtx',
                'sl'     => $from,
                'tl'     => $to,
                'dt'     => 't',
                'q'      => $text,
            ]);
            if ($resp->successful()) {
                $body = $resp->json();
                if (is_array($body) && !empty($body[0]) && is_array($body[0])) {
                    $out = '';
                    foreach ($body[0] as $seg) {
                        if (isset($seg[0])) $out .= $seg[0];
                    }
                    if (trim($out) !== '') {
                        return trim($out);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        // Fallback: MyMemory API
        try {
            $resp = Http::timeout(6)->get('https://api.mymemory.translated.net/get', [
                'q'        => $text,
                'langpair' => $from . '|' . $to,
            ]);
            if ($resp->successful()) {
                $t = $resp->json('responseData.translatedText');
                if (is_string($t) && trim($t) !== '') {
                    return html_entity_decode(trim($t), ENT_QUOTES, 'UTF-8');
                }
            }
        } catch (\Throwable $e) {
            // Keep original text
        }

        return null;
    }
}
