<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Agency extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'parent_id',
        'owner_name',
        'email',
        'phone',
        'logo',
        'logo_dark',
        'footer_logo',
        'favicon',
        'custom_domain',
        'primary_color',
        'secondary_color',
        'accent_color',
        'bg_color',
        'text_color',
        'status',
        'max_clients',
        'max_products',
        'hero_badge',
        'hero_title',
        'hero_subtitle',
        'hero_description',
        'hero_secondary_cta_text',
        'hero_secondary_cta_url',
        'hero_metrics_data',
        'hero_floating_badges',
        'cta_text',
        'cta_url',
        'hero_image',
        'cta_image',
        'cta_section_title',
        'cta_section_subtitle',
        'cta_features_data',
        'cta_button_text',
        'cta_button_url',
        'about_section_badge',
        'about_title',
        'about_mission',
        'about_content',
        'about_image',
        'about_features_data',
        'why_choose_title',
        'why_choose_subtitle',
        'products_section_badge',
        'products_section_title',
        'products_section_subtitle',
        'products_showcase_data',
        'products_cta_text',
        'products_cta_url',
        'how_it_works_title',
        'how_it_works_subtitle',
        'how_it_works_steps',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'linkedin_url',
        'twitter_url',
        'services_data',
        'features_data',
        'testimonials_data',
        'faq_data',
        'pricing_plans_data',
        'pricing_section_title',
        'pricing_section_subtitle',
        'pricing_trust_bar',
        'contact_email',
        'contact_phone',
        'contact_address',
        'social_links',
        'footer_content',
        'privacy_policy',
        'terms_conditions',
        'cookie_policy',
        'shipping_policy',
        'refund_policy',
        'disclaimer',
        'meta_title',
        'meta_description',
        'og_image',
        'sections_enabled',
        'gemini_api_key',
        'openai_api_key',
        'is_gemini_active',
        'is_openai_active',
        'whatsapp_gateway_url',
        'whatsapp_access_token',
        'whatsapp_instance_id',
        'whatsapp_database',
        'is_whatsapp_active',
        'is_whatsapp_otp_active',
        'is_whatsapp_credentials_active',
        'is_whatsapp_invoice_active',
        'whatsapp_otp_template',
        'whatsapp_credentials_template',
        'whatsapp_invoice_template',
        'trusted_businesses_title',
        'categories_data',
        'pricing_badge_text',
        'pricing_yearly_discount',
        'trust_elements_data',
        'smtp_settings',
        'recaptcha_settings',
        'hide_developer_attribution',
        'billing_hold',
        'billing_hold_until',
        'billing_hold_reason',
        'suspended_reason',
        'auto_suspended_at',
    ];

    protected $casts = [
        'billing_hold' => 'boolean',
        'billing_hold_until' => 'datetime',
        'auto_suspended_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::retrieved(function ($model) {
            self::ensureAttributionColumn();
            self::ensureBillingHoldColumns();
        });
        static::saving(function ($model) {
            self::ensureAttributionColumn();
            self::ensureBillingHoldColumns();
        });
    }

    public static function ensureBillingHoldColumns()
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('agencies') && !\Illuminate\Support\Facades\Schema::hasColumn('agencies', 'billing_hold')) {
                \Illuminate\Support\Facades\Schema::table('agencies', function ($table) {
                    $table->boolean('billing_hold')->default(false)->after('status');
                    $table->timestamp('billing_hold_until')->nullable()->after('billing_hold');
                    $table->string('billing_hold_reason')->nullable()->after('billing_hold_until');
                    $table->string('suspended_reason')->nullable()->after('billing_hold_reason');
                    $table->timestamp('auto_suspended_at')->nullable()->after('suspended_reason');
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureAttributionColumn()
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('agencies', 'hide_developer_attribution')) {
                \Illuminate\Support\Facades\Schema::table('agencies', function ($table) {
                    $table->tinyInteger('hide_developer_attribution')->default(0);
                });
            }
        } catch (\Throwable $e) {}
    }

    public function getParsedServicesAttribute()
    {
        if (empty($this->services_data)) {
            return [
                ['title' => 'AI Reviews + CRM', 'desc' => 'Get more 5-star reviews & manage customers easily', 'icon' => 'star', 'link' => '#'],
                ['title' => 'Website Builder', 'desc' => 'Create stunning websites with AI', 'icon' => 'globe', 'link' => '#'],
                ['title' => 'Digital V-Card', 'desc' => 'Share your business digitally, smartly', 'icon' => 'credit-card', 'link' => '#'],
                ['title' => 'QR Menu & Ordering', 'desc' => 'Contactless menu for restaurants & cafes', 'icon' => 'qr-code', 'link' => '#'],
                ['title' => 'Loyalty Program', 'desc' => 'Reward your customers and increase repeat sales', 'icon' => 'gift', 'link' => '#'],
                ['title' => 'Business Analytics', 'desc' => 'Track growth with real-time insights', 'icon' => 'bar-chart', 'link' => '#'],
            ];
        }
        return is_array($this->services_data) ? $this->services_data : (json_decode($this->services_data, true) ?: []);
    }

    public function getParsedFeaturesAttribute()
    {
        if (empty($this->features_data)) {
            return [
                ['title' => 'Get More Customers', 'desc' => 'Build trust with reviews, smart websites and digital presence.'],
                ['title' => 'Save Time & Effort', 'desc' => 'Automate repetitive tasks and focus on what matters most.'],
                ['title' => 'Increase Revenue', 'desc' => 'Drive repeat business with loyalty programs & digital tools.'],
                ['title' => 'Reliable & Secure', 'desc' => 'Your business data is safe with enterprise-grade security.'],
            ];
        }
        return is_array($this->features_data) ? $this->features_data : (json_decode($this->features_data, true) ?: []);
    }

    public function getParsedTestimonialsAttribute()
    {
        if (empty($this->testimonials_data)) {
            return [
                [
                    'name' => 'Rahul Sharma',
                    'role' => 'Restaurant Owner, Delhi',
                    'rating' => 5,
                    'comment' => "{$this->name} helped us get 3x more online orders in just 2 months. The QR menu and reviews feature is amazing!",
                    'avatar' => null
                ],
                [
                    'name' => 'Priya Mehta',
                    'role' => 'Salon Owner, Mumbai',
                    'rating' => 5,
                    'comment' => "Super easy to use and really effective. Our customer engagement has never been better!",
                    'avatar' => null
                ],
                [
                    'name' => 'Amit Verma',
                    'role' => 'Clinic Owner, Bengaluru',
                    'rating' => 5,
                    'comment' => "The digital tools, CRM and reminders have saved us hours of work every week.",
                    'avatar' => null
                ],
            ];
        }
        return is_array($this->testimonials_data) ? $this->testimonials_data : (json_decode($this->testimonials_data, true) ?: []);
    }

    public function getParsedFaqAttribute()
    {
        if (empty($this->faq_data)) {
            return [
                ['q' => 'How does the platform work?', 'a' => 'Our platform provides an all-in-one suite of growth tools designed to help local businesses manage orders, reviews, websites, and customer retention from a single place.'],
                ['q' => 'Can I customize the features for my business?', 'a' => 'Yes, you can enable and configure the exact tools you need in just a few clicks from your dashboard.'],
                ['q' => 'Is technical knowledge required?', 'a' => 'Not at all! Our software is built for non-technical business owners with clean, easy-to-use interfaces.'],
            ];
        }
        return is_array($this->faq_data) ? $this->faq_data : (json_decode($this->faq_data, true) ?: []);
    }

    public function getParsedSectionsAttribute()
    {
        $defaults = [
            'hero' => true,
            'trust_bar' => true,
            'why_choose' => true,
            'products' => true,
            'how_it_works' => true,
            'testimonials' => true,
            'cta_banner' => true,
            'faq' => true,
            'footer' => true,
        ];
        if (empty($this->sections_enabled)) {
            return $defaults;
        }
        $decoded = is_array($this->sections_enabled) ? $this->sections_enabled : (json_decode($this->sections_enabled, true) ?: []);
        return array_merge($defaults, $decoded);
    }

    public function getParsedHeroMetricsAttribute()
    {
        if (!empty($this->hero_metrics_data)) {
            $val = is_array($this->hero_metrics_data) ? $this->hero_metrics_data : json_decode($this->hero_metrics_data, true);
            if (is_array($val) && count($val) > 0) {
                return $val;
            }
        }
        return [
            ['icon' => 'package',    'text' => '3 Products',   'border' => '#e0e7ff', 'bg' => 'linear-gradient(135deg,#6366f1,#4f46e5)', 'textColor' => '#1e1b4b'],
            ['icon' => 'activity',   'text' => '99.9% Uptime', 'border' => '#d1fae5', 'bg' => 'linear-gradient(135deg,#10b981,#059669)', 'textColor' => '#064e3b'],
            ['icon' => 'headphones', 'text' => '24/7 Support', 'border' => '#ffedd5', 'bg' => 'linear-gradient(135deg,#f97316,#ea580c)', 'textColor' => '#7c2d12'],
        ];
    }

    public function getParsedHeroFloatingBadgesAttribute()
    {
        if (!empty($this->hero_floating_badges)) {
            $val = is_array($this->hero_floating_badges) ? $this->hero_floating_badges : json_decode($this->hero_floating_badges, true);
            if (is_array($val) && !empty($val['float1']['title'])) {
                return $val;
            }
        }
        return [
            'float1' => ['title' => 'AI Powered',   'subtitle' => 'Smart automation', 'icon' => 'sparkles'],
            'float2' => ['title' => 'Growth Ready', 'subtitle' => 'Scale instantly',   'icon' => 'trending-up'],
        ];
    }

    public function getCleanDomainAttribute()
    {
        if (empty($this->custom_domain)) {
            return 'saasreselling.com';
        }
        $domain = preg_replace('#^https?://#i', '', trim($this->custom_domain));
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        return strtolower(trim($domain));
    }

    public function getWhitelabelLoginUrlAttribute()
    {
        $domain = $this->clean_domain;
        return "https://{$domain}/whitelabel-panel/login";
    }

    public function getProductSubdomainUrl($productSlug)
    {
        $domain = $this->clean_domain;
        if (empty($domain) || $domain === 'saasreselling.com') {
            $currentHost = function_exists('request') && request() ? strtolower(request()->getHost()) : '';
            if ($currentHost && !in_array($currentHost, ['127.0.0.1', 'localhost'])) {
                $domain = $currentHost;
            }
        }
        $cleanProductSlug = Str::slug($productSlug);
        $rootDomain = preg_replace('/^(app|www|checkout|launchshop|ecombuilder|ecom-builder|websitebuilder|website-builder|whatsappbulk)\./i', '', $domain);

        if ($cleanProductSlug === 'website-builder' || $cleanProductSlug === 'websitebuilder') {
            return "https://websitebuilder.{$rootDomain}";
        }

        if ($cleanProductSlug === 'whatsappbulk' || $cleanProductSlug === 'whatsapp-bulk' || $cleanProductSlug === 'whatsapp') {
            return "https://whatsappbulk.{$rootDomain}";
        }

        if ($cleanProductSlug === 'launchshop' || $cleanProductSlug === 'ecombuilder' || str_contains($cleanProductSlug, 'ecom') || str_contains($cleanProductSlug, 'shop')) {
            return "https://ecombuilder.{$rootDomain}";
        }

        return "https://{$cleanProductSlug}.{$rootDomain}";
    }

    /**
     * Resolve the active Agency strictly from the incoming request domain first,
     * then fall back to the authenticated user's assigned agency or impersonated agency.
     */
    public static function resolveCurrent($request = null, $user = null): ?self
    {
        $req = $request ?: (function_exists('request') ? request() : null);
        $usr = $user ?: (\Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user() : null);

        // 1. Resolve strictly by incoming HTTP host if accessed via custom agency domain
        $resolvedByHost = false;
        if ($req && method_exists($req, 'getHost')) {
            $host = strtolower($req->getHost());
            // Strip common infrastructure subdomains so the agency root domain is what we match on
            $cleanHost = preg_replace('/^(www|app|checkout|launchshop|websitebuilder|website-builder|whatsappbulk)\./i', '', $host);

            $mainSuperAdminHosts = [
                'saasreselling.com',
                'www.saasreselling.com',
                'localhost',
                '127.0.0.1',
            ];
            $configuredAdminHost = strtolower((string) config('services.cpanel.main_admin_host', parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'saasreselling.com'));
            if (!empty($configuredAdminHost)) {
                $mainSuperAdminHosts[] = $configuredAdminHost;
                $mainSuperAdminHosts[] = 'www.' . $configuredAdminHost;
            }

            $isMainDomain = in_array($cleanHost, $mainSuperAdminHosts, true) || in_array($host, $mainSuperAdminHosts, true);
            if (!$isMainDomain) {
                foreach ($mainSuperAdminHosts as $pHost) {
                    if ($pHost !== 'localhost' && $pHost !== '127.0.0.1' && str_ends_with($host, '.' . $pHost)) {
                        $isMainDomain = true;
                        break;
                    }
                }
            }

            if ($isMainDomain) {
                // On the main super admin domain — skip the white_label fallback in step 4.
                // User/impersonation resolution (steps 2 & 3) will still run below.
                $resolvedByHost = true;
            } elseif (!empty($cleanHost)) {
                // Use ONLY precise matches — no broad LIKE substring matching to prevent cross-domain bleed
                // (e.g. "agency1" matching inside "subagency1" or similar)
                $domainAgency = static::where(function ($q) use ($cleanHost, $host) {
                    $q->where('custom_domain', $cleanHost)
                      ->orWhere('custom_domain', $host)
                      ->orWhere('custom_domain', 'www.' . $cleanHost)
                      ->orWhere('custom_domain', 'https://' . $cleanHost)
                      ->orWhere('custom_domain', 'http://' . $cleanHost)
                      ->orWhere('custom_domain', 'https://www.' . $cleanHost)
                      ->orWhere('custom_domain', 'http://www.' . $cleanHost)
                      ->orWhere('slug', $cleanHost);
                })->first();

                if ($domainAgency) {
                    return $domainAgency;
                }
                $resolvedByHost = true; // We attempted host resolution but found no match
            }
        }

        // 2. Resolve by impersonated agency if active
        if (session()->has('impersonated_agency_id')) {
            $impAgency = static::find(session('impersonated_agency_id'));
            if ($impAgency) return $impAgency;
        }

        // 3. Resolve by authenticated user
        if ($usr) {
            if ($usr->agency) {
                return $usr->agency;
            }
            if (!empty($usr->agency_id)) {
                $uAgency = static::find($usr->agency_id);
                if ($uAgency) return $uAgency;
            }
        }

        // 4. Fallback — only if we are NOT on a custom-domain request that resolved to nothing.
        // When $resolvedByHost is true it means we came in on a non-main-domain but found no DB match:
        // returning null prevents the wrong agency's domain from leaking into SSO URLs or whitelabel panels.
        if ($resolvedByHost) {
            return null;
        }

        return static::where('type', 'white_label')->where('status', 'active')->first()
            ?? static::where('type', 'white_label')->first()
            ?? static::first();
    }

    // Master agency has sub-agencies
    public function subAgencies()
    {
        return $this->hasMany(Agency::class, 'parent_id');
    }

    // Sub agency belongs to parent master agency
    public function parentAgency()
    {
        return $this->belongsTo(Agency::class, 'parent_id');
    }

    // Users linked to this agency
    public function users()
    {
        return $this->hasMany(User::class);
    }

    // Active subscription
    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    // Products directly entitled to this agency
    public function products()
    {
        $pivotColumns = ['status'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('agency_products', 'db_name')) {
            $pivotColumns[] = 'db_name';
            $pivotColumns[] = 'db_status';
        }
        return $this->belongsToMany(Product::class, 'agency_products')->withPivot($pivotColumns)->withTimestamps();
    }

    public function getEnabledProductsAttribute()
    {
        $enabled = $this->products()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('agency_products.status')
                  ->orWhere('agency_products.status', 'enabled');
            })
            ->get();

        if ($enabled->isNotEmpty()) {
            return $enabled;
        }

        return Product::where('is_active', true)->get();
    }

    public function getParsedPricingPlansAttribute()
    {
        $productDefaults = [
            'launchshop'       => [
                'color' => '#ea580c',
                'gradient' => 'linear-gradient(135deg, #f97316 0%, #ea580c 100%)',
                'left_bg' => '#fff5ee',
                'product_logo' => 'assets/landing_page/ecom_logo.png',
                'product_image' => 'assets/landing_page/ecombuilder_image.png',
                'product_tagline' => 'Build • Sell • Grow',
                'product_title' => 'Complete E-Commerce Solution',
                'product_subtitle' => 'Launch your online store, manage products, payments, and customers — all in one place.',
                'icon' => 'shopping-bag',
                'plan_badge' => 'ALL-IN-ONE ECOMMERCE',
                'plan_subbadge' => 'Instant Setup',
                'plan_badge_bg' => '#ffedd5',
                'plan_badge_color' => '#c2410c',
                'plan_name' => 'Starter Growth',
                'plan_subtitle' => 'Everything you need to start your online business.',
                'price_monthly' => '499',
                'price_yearly' => '4999',
                'trust_count' => '',
                'is_popular' => false,
                'features' => ['1 Online Store (Product Module)', 'Up to 1,000 Orders / Customers', 'Inventory & Order Management', 'Basic Analytics & Reports', 'Standard Email Support', 'Custom Domain Setup'],
                'cta_text' => 'Launch Product &rarr;',
                'cta_subnote' => 'No credit card required • Setup in minutes',
            ],
            'websitebuilder'    => [
                'color' => '#2563eb',
                'gradient' => 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
                'left_bg' => '#f0f6ff',
                'product_logo' => 'assets/landing_page/websitebuilder_logo.png',
                'product_image' => 'assets/landing_page/websitebuilder_image.png',
                'product_tagline' => 'Design • Build • Grow',
                'product_title' => 'Professional Website Solution',
                'product_subtitle' => 'Create stunning websites with ease, no coding required.',
                'icon' => 'layout',
                'plan_badge' => 'DRAG & DROP BUILDER',
                'plan_subbadge' => 'No Coding Needed',
                'plan_badge_bg' => '#dbeafe',
                'features' => ['Drag & Drop Page Builder', 'Custom Domains & SSL Enabled', 'Ready-Made Responsive Themes', 'SEO & Speed Optimized', 'Priority 24/7 Support'],
                'cta_text' => 'Launch Product &rarr;',
                'cta_subnote' => 'No credit card required • Setup in minutes',
            ],
            'website-builder'  => [
                'color' => '#2563eb',
                'gradient' => 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
                'left_bg' => '#f0f6ff',
                'product_logo' => 'assets/landing_page/websitebuilder_logo.png',
                'product_image' => 'assets/landing_page/websitebuilder_image.png',
                'product_tagline' => 'Design • Build • Grow',
                'product_title' => 'Professional Website Solution',
                'product_subtitle' => 'Create stunning websites with ease, no coding required.',
                'icon' => 'monitor',
                'plan_badge' => 'DRAG & DROP BUILDER',
                'plan_subbadge' => 'No Coding Needed',
                'plan_badge_bg' => '#dbeafe',
                'plan_badge_color' => '#1d4ed8',
                'plan_name' => 'Professional Pro',
                'plan_subtitle' => 'All the tools to create, manage, and grow your professional website.',
                'price_monthly' => '1499',
                'price_yearly' => '14999',
                'trust_count' => '',
                'is_popular' => true,
                'features' => ['Unlimited Pages & Websites', 'Drag & Drop Website Builder', 'Custom Domain & SSL', 'SEO Tools & Analytics', 'Priority Email & Live Support', 'AI Templates & Widgets'],
                'cta_text' => 'Launch Product &rarr;',
                'cta_subnote' => 'No credit card required • Cancel anytime',
            ],
            'whatsappbulk'     => [
                'color' => '#25d366',
                'gradient' => 'linear-gradient(135deg, #25d366 0%, #128c7e 100%)',
                'left_bg' => '#f0fdf4',
                'product_logo' => 'assets/landing_page/whatsapp_logo.png',
                'product_image' => 'assets/landing_page/whatsapp_image.png',
                'product_tagline' => 'Automate • Broadcast • Convert',
                'product_title' => 'WhatsApp Automation & Bulk Marketing',
                'product_subtitle' => 'Scale your business with AI WhatsApp chatbots, bulk sender & autoresponder.',
                'icon' => 'message-square',
                'plan_badge' => '⚡ AUTOMATION PRO',
                'plan_subbadge' => 'High ROI',
                'plan_badge_bg' => '#dcfce7',
                'plan_badge_color' => '#15803d',
                'plan_name' => 'WhatsApp Enterprise',
                'plan_subtitle' => 'Unlimited WhatsApp messaging, AI chatbot builder, contact management & auto-responder.',
                'price_monthly' => '1999',
                'price_yearly' => '19999',
                'trust_count' => '',
                'is_popular' => false,
                'features' => ['Multi-Device WhatsApp Connect', 'Bulk Messaging Campaigns', 'AI Chatbot & Flow Builder', 'Auto Responder & Keywords', 'Contact Lists & CSV Import', 'API & Webhook Integrations'],
                'cta_text' => 'Launch Product &rarr;',
                'cta_subnote' => 'Safe interval delays • High inbox rate',
            ],
            'websitebuilder'   => [
                'color' => '#2563eb',
                'gradient' => 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
                'left_bg' => '#f0f6ff',
                'product_logo' => 'assets/landing_page/websitebuilder_logo.png',
                'product_image' => 'assets/landing_page/websitebuilder_image.png',
                'product_tagline' => 'Design • Build • Grow',
                'product_title' => 'Professional Website Solution',
                'product_subtitle' => 'Create stunning websites with ease, no coding required.',
                'icon' => 'monitor',
                'plan_badge' => 'DRAG & DROP BUILDER',
                'plan_subbadge' => 'No Coding Needed',
                'plan_badge_bg' => '#dbeafe',
                'plan_badge_color' => '#1d4ed8',
                'plan_name' => 'Professional Pro',
                'plan_subtitle' => 'All the tools to create, manage, and grow your professional website.',
                'price_monthly' => '1499',
                'price_yearly' => '14999',
                'trust_count' => '',
                'is_popular' => true,
                'features' => ['Unlimited Pages & Websites', 'Drag & Drop Website Builder', 'Custom Domain & SSL', 'SEO Tools & Analytics', 'Priority Email & Live Support', 'AI Templates & Widgets'],
                'cta_text' => 'Launch Product &rarr;',
                'cta_subnote' => 'No credit card required • Cancel anytime',
            ],
            'ai-reviews'       => ['color' => '#7c3aed', 'gradient' => 'linear-gradient(135deg,#7c3aed,#6d28d9)', 'icon' => 'star', 'plan_badge' => 'GROWTH PLAN', 'plan_badge_bg' => '#ede9fe', 'plan_badge_color' => '#6d28d9', 'plan_name' => 'Growth Plan', 'price_monthly' => '999', 'price_yearly' => '9999', 'trust_count' => '', 'is_popular' => false, 'features' => ['AI Review Responses', 'Multi-Platform Reviews', 'Customer CRM', 'Reputation Reports', 'Smart Automations'], 'cta_text' => 'Launch Product &rarr;', 'cta_subnote' => 'No setup fees'],
            'vcard'            => ['color' => '#059669', 'gradient' => 'linear-gradient(135deg,#059669,#047857)', 'icon' => 'user', 'plan_badge' => 'STARTER TIER', 'plan_badge_bg' => '#d1fae5', 'plan_badge_color' => '#059669', 'plan_name' => 'Business Card Pro', 'price_monthly' => '299', 'price_yearly' => '2999', 'trust_count' => '', 'is_popular' => false, 'features' => ['Digital V-Card', 'QR Code Sharing', 'Analytics Dashboard', 'Custom Branding', 'Unlimited Shares'], 'cta_text' => 'Launch Product &rarr;', 'cta_subnote' => 'Setup in 2 minutes'],
        ];

        if (!empty($this->pricing_plans_data)) {
            $decoded = is_array($this->pricing_plans_data)
                ? $this->pricing_plans_data
                : (json_decode($this->pricing_plans_data, true) ?: []);
            if (!empty($decoded)) {
                foreach ($decoded as $idx => &$plan) {
                    $slug = strtolower(trim($plan['product_slug'] ?? Str::slug($plan['product_name'] ?? ($plan['plan_name'] ?? ''))));
                    if (empty($slug)) {
                        $slug = ($idx === 0) ? 'launchshop' : (($idx === 1) ? 'websitebuilder' : 'whatsappbulk');
                    }
                    $isEcom = ($slug === 'launchshop' || str_contains($slug, 'ecom') || str_contains(strtolower($plan['plan_name'] ?? ($plan['product_name'] ?? '')), 'ecom'));
                    $isWeb  = ($slug === 'websitebuilder' || str_contains($slug, 'web') || str_contains(strtolower($plan['plan_name'] ?? ($plan['product_name'] ?? '')), 'web'));
                    $isWa   = ($slug === 'whatsappbulk' || str_contains($slug, 'whatsapp') || str_contains($slug, 'bulk') || str_contains(strtolower($plan['plan_name'] ?? ($plan['product_name'] ?? '')), 'whatsapp'));

                    if (empty($plan['product_logo'])) {
                        $plan['product_logo'] = $isEcom ? 'assets/landing_page/ecom_logo.png' : ($isWeb ? 'assets/landing_page/websitebuilder_logo.png' : 'assets/landing_page/whatsapp_logo.png');
                    }
                    if (empty($plan['plan_name'])) {
                        $plan['plan_name'] = $isEcom ? 'Ecom Basic Plan' : ($isWeb ? 'Web builder Basic Plan' : 'WhatsApp Plan');
                    }
                    if (empty($plan['plan_badge'])) {
                        $plan['plan_badge'] = $isEcom ? 'ALL-IN-ONE ECOMMERCE' : ($isWeb ? 'WEB BUILDER' : 'SEND MSG');
                    }
                    if (empty($plan['cta_text']) || $plan['cta_text'] === 'Launch Product &rarr;' || $plan['cta_text'] === 'Get Started Free' || $plan['cta_text'] === 'Get Started') {
                        $plan['cta_text'] = 'View More Plans &rarr;';
                    }
                    if (empty($plan['cta_subnote'])) {
                        $plan['cta_subnote'] = '⚡ Instant Activation • Zero Setup Fees';
                    }
                }
                return $decoded;
            }
        }

        // Default 3 Flagship Pricing Plans
        return [
            [
                'plan_name'     => 'Ecom Basic Plan',
                'product_name'  => 'Ecom Basic Plan',
                'product_slug'  => 'launchshop',
                'product_logo'  => 'assets/landing_page/ecom_logo.png',
                'plan_badge'    => 'ALL-IN-ONE ECOMMERCE',
                'plan_subtitle' => 'Everything you need to start your online business.',
                'price_monthly' => '250',
                'price_yearly'  => '2400',
                'color'         => '#ea580c',
                'gradient'      => 'linear-gradient(135deg,#f97316,#ea580c)',
                'is_popular'    => false,
                'features'      => [
                    '1 Online Store (Product Module)',
                    'Up to 1,000 Orders / Customers',
                    'Inventory & Order Management',
                    'Basic Analytics & Reports',
                    'Standard Email Support',
                    'Custom Domain Setup'
                ],
                'cta_text'      => 'View More Plans &rarr;',
                'cta_subnote'   => '⚡ Instant Activation • Zero Setup Fees',
                'cta_url'       => rtrim($this->getProductSubdomainUrl('ecombuilder'), '/') . '/#pricing',
            ],
            [
                'plan_name'     => 'Web builder Basic Plan',
                'product_name'  => 'Web builder Basic Plan',
                'product_slug'  => 'websitebuilder',
                'product_logo'  => 'assets/landing_page/websitebuilder_logo.png',
                'plan_badge'    => 'WEB BUILDER',
                'plan_subtitle' => 'All the tools to create, manage, and grow your professional website.',
                'price_monthly' => '350',
                'price_yearly'  => '3500',
                'color'         => '#2563eb',
                'gradient'      => 'linear-gradient(135deg,#2563eb,#1d4ed8)',
                'is_popular'    => true,
                'features'      => [
                    'Unlimited Pages & Websites',
                    'Custom Domain & SSL',
                    'SEO Tools & Analytics',
                    'Priority Email & Live Support',
                    'AI Templates & Widgets'
                ],
                'cta_text'      => 'View More Plans &rarr;',
                'cta_subnote'   => '⚡ Instant Activation • Zero Setup Fees',
                'cta_url'       => rtrim($this->getProductSubdomainUrl('websitebuilder'), '/') . '/#pricing',
            ],
            [
                'plan_name'     => 'WhatsApp Plan',
                'product_name'  => 'WhatsApp Plan',
                'product_slug'  => 'whatsappbulk',
                'product_logo'  => 'assets/landing_page/whatsapp_logo.png',
                'plan_badge'    => 'SEND MSG',
                'plan_subtitle' => 'Unlimited WhatsApp messaging, AI chatbot builder, contact management & auto-responder.',
                'price_monthly' => '650',
                'price_yearly'  => '6500',
                'color'         => '#059669',
                'gradient'      => 'linear-gradient(135deg,#059669,#047857)',
                'is_popular'    => false,
                'features'      => [
                    'Multi-Device WhatsApp Connect',
                    'Bulk Messaging Campaigns',
                    'AI Chatbot & Flow Builder',
                    'Auto Responder & Keywords',
                    'Contact Lists & CSV Import',
                    'API & Webhook Integrations'
                ],
                'cta_text'      => 'View More Plans &rarr;',
                'cta_subnote'   => '⚡ Instant Activation • Zero Setup Fees',
                'cta_url'       => rtrim($this->getProductSubdomainUrl('whatsappbulk'), '/') . '/#pricing',
            ],
        ];
    }

    public function getParsedProductsShowcaseAttribute()
    {
        if (isset($this->attributes['products_showcase_data']) && !empty($this->attributes['products_showcase_data'])) {
            $decoded = is_array($this->attributes['products_showcase_data'])
                ? $this->attributes['products_showcase_data']
                : (json_decode($this->attributes['products_showcase_data'], true) ?: []);
            if (!empty($decoded)) {
                return $decoded;
            }
        }

        // Fallback to the 3 flagship products showcase with laptop mockups and taglines
        return [
            [
                'product_name'     => 'ECOM BUILDER',
                'product_slug'     => 'launchshop',
                'product_logo'     => 'assets/landing_page/ecom_logo.png',
                'product_image'    => 'assets/landing_page/ecombuilder_image.png',
                'product_tagline'  => 'Build • Sell • Grow',
                'product_title'    => 'Complete E-Commerce Solution',
                'product_subtitle' => 'Launch your online store, manage products, payments, and customers — all in one place.',
                'left_bg'          => '#fff5ee',
                'color'            => '#ea580c',
                'gradient'         => 'linear-gradient(135deg,#f97316,#ea580c)',
                'icon'             => 'shopping-bag',
                'solution_badge'   => 'ALL-IN-ONE ECOMMERCE',
                'solution_subbadge'=> 'Instant Setup',
                'features'         => ['Unlimited Store Products', 'Razorpay & UPI Payment Gateways', 'Inventory & Order Tracking', 'Discount Coupons & Abandoned Cart Recovery', 'Custom Domain & Free SSL Certificate', 'Mobile Friendly Storefront & Fast Checkout'],
                'cta_text'         => 'Launch Product &rarr;',
                'cta_url'          => $this->getProductSubdomainUrl('launchshop'),
                'trust_count'      => 'Trusted by 10,000+ Sellers',
            ],
            [
                'product_name'     => 'Website Builder',
                'product_slug'     => 'websitebuilder',
                'product_logo'     => 'assets/landing_page/websitebuilder_logo.png',
                'product_image'    => 'assets/landing_page/websitebuilder_image.png',
                'product_tagline'  => 'Design • Build • Grow',
                'product_title'    => 'Professional Website Solution',
                'product_subtitle' => 'Create stunning websites with ease, no coding required.',
                'left_bg'          => '#f0f6ff',
                'color'            => '#2563eb',
                'gradient'         => 'linear-gradient(135deg,#2563eb,#1d4ed8)',
                'icon'             => 'monitor',
                'solution_badge'   => 'DRAG & DROP BUILDER',
                'solution_subbadge'=> 'No Coding Needed',
                'features'         => ['Visual Drag & Drop Block Editor', '50+ Niche Business & Portfolio Templates', 'Custom Domain Mapping with Automatic SSL', 'Built-in Lead Generation & Contact Forms', 'Lightning-Fast CDN & Mobile-Responsive Design', 'SEO Metadata & Google Analytics Integration'],
                'cta_text'         => 'Launch Product &rarr;',
                'cta_url'          => $this->getProductSubdomainUrl('websitebuilder'),
                'trust_count'      => 'Trusted by 50,000+ Creators',
            ],
            [
                'product_name'     => 'WhatsApp Enterprise',
                'product_slug'     => 'whatsappbulk',
                'product_logo'     => 'assets/landing_page/whatsapp_logo.png',
                'product_image'    => 'assets/landing_page/whatsapp_image.png',
                'product_tagline'  => 'Automate • Broadcast • Convert',
                'product_title'    => 'WhatsApp Automation & Bulk Marketing',
                'product_subtitle' => 'Scale your business with AI WhatsApp chatbots, bulk sender & autoresponder.',
                'left_bg'          => '#f0fdf4',
                'color'            => '#25d366',
                'gradient'         => 'linear-gradient(135deg,#25d366,#128c7e)',
                'icon'             => 'message-square',
                'solution_badge'   => 'MARKETING AUTOMATION',
                'solution_subbadge'=> 'High ROI',
                'features'         => ['Multi-Device WhatsApp Web Connection', 'High-Speed Automated Bulk Messaging Campaigns', 'Visual AI Chatbot & Conversational Flow Builder', 'Instant Auto-Responder with Keyword Triggers', 'Contact Group Segmentation & CSV Bulk Import', 'Advanced Delivery Analytics & Message Tracking'],
                'cta_text'         => 'Launch Product &rarr;',
                'cta_url'          => $this->getProductSubdomainUrl('whatsappbulk'),
                'trust_count'      => 'Safe Interval delays • High Inbox',
            ],
        ];

        return $plans;
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function contactSubmissions()
    {
        return $this->hasMany(\App\Models\AgencyContactSubmission::class, 'agency_id');
    }

    public function getParsedCategoriesAttribute()
    {
        if (empty($this->categories_data)) {
            return [
                ['label' => 'Restaurants',    'icon' => '🍽️'],
                ['label' => 'Clinics',        'icon' => '🏥'],
                ['label' => 'Salons & Spas',  'icon' => '💇'],
                ['label' => 'Retail Shops',   'icon' => '🛍️'],
                ['label' => 'Hotels',         'icon' => '🏨'],
                ['label' => 'Gyms & Fitness', 'icon' => '🏋️'],
                ['label' => 'Real Estate',    'icon' => '🏠'],
                ['label' => '& Many More',    'icon' => '✨'],
            ];
        }
        return is_array($this->categories_data) ? $this->categories_data : (json_decode($this->categories_data, true) ?: []);
    }

    public function getParsedTrustElementsAttribute()
    {
        if (empty($this->trust_elements_data)) {
            return [
                ['icon' => 'shield-check', 'title' => 'Secure & Reliable', 'desc' => 'Your data is always safe with us', 'bg' => '#d1fae5', 'color' => '#059669'],
                ['icon' => 'headphones',   'title' => '24/7 Support',       'desc' => "We're here whenever you need help",  'bg' => '#ede9fe', 'color' => '#7c3aed'],
                ['icon' => 'heart',        'title' => 'Trusted by 10,000+ Businesses', 'desc' => 'Growing together, every day', 'bg' => '#fee2e2', 'color' => '#dc2626'],
            ];
        }
        return is_array($this->trust_elements_data) ? $this->trust_elements_data : (json_decode($this->trust_elements_data, true) ?: []);
    }
}
