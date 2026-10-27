<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FeatureManager
{
    private const CACHE_KEY = 'system_features_config';

    /**
     * Predefined system functions / modules available in GSCDorm.
     */
    public static function defaultFeatures(): array
    {
        return [
            [
                'key' => 'chat',
                'name' => 'Chat & Messaging (ការជជែក និងផ្ញើសារ)',
                'description' => 'Real-time and persistent 1-to-1 and group messaging between students, floor leaders, and administrators.',
                'icon' => 'MessageSquare',
                'category' => 'Communication',
                'routes' => ['api/chat*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'មុខងារជជែក និងផ្ញើសារត្រូវបានបិទដំណើរការជាបណ្ដោះអាសន្នដោយ Super Admin (Chat & Messaging is temporarily disabled by Super Admin).',
            ],
            [
                'key' => 'bakong_payment',
                'name' => 'Bakong KHQR Payments (ការទូទាត់ប្រាក់ KHQR)',
                'description' => 'National Bank of Cambodia KHQR mobile banking QR generation and payment verification.',
                'icon' => 'QrCode',
                'category' => 'Finance',
                'routes' => ['api/bakong*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'ប្រព័ន្ធទូទាត់ KHQR ត្រូវបានផ្អាកដំណើរការជាបណ្ដោះអាសន្នសម្រាប់ការថែទាំ (Bakong KHQR payment service is temporarily disabled for maintenance).',
            ],
            [
                'key' => 'student_registration',
                'name' => 'Student Self-Registration (ការចុះឈ្មោះនិស្សិតថ្មី)',
                'description' => 'Public portal allowing new dormitory applicants to self-register their accounts and profiles.',
                'icon' => 'UserPlus',
                'category' => 'Onboarding',
                'routes' => ['api/register'],
                'methods' => ['POST'],
                'enabled' => true,
                'disabled_message' => 'ការចុះឈ្មោះនិស្សិតថ្មីត្រូវបានបិទជាបណ្ដោះអាសន្ន។ សូមទាក់ទងមកការិយាល័យអន្តេវាសិកដ្ឋានផ្ទាល់ (Online registration is temporarily closed. Please contact the office directly).',
            ],
            [
                'key' => 'google_auth',
                'name' => 'Continue with Google (ការចូលប្រើដោយ Google)',
                'description' => 'OAuth 2.0 Single Sign-On allowing students and residents to sign in with their Google account.',
                'icon' => 'Globe',
                'category' => 'Authentication',
                'routes' => ['api/auth/google*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'ការចូលប្រើតាមរយៈ Google ត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន (Google Sign-In is temporarily disabled).',
            ],
            [
                'key' => 'maintenance',
                'name' => 'Maintenance Requests (ការស្នើសុំជួសជុល)',
                'description' => 'Submitting, updating, and reviewing room repair and maintenance tickets.',
                'icon' => 'Wrench',
                'category' => 'Operations',
                'routes' => ['api/maintenance*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'ការស្នើសុំជួសជុលត្រូវបានបិទដំណើរការជាបណ្ដោះអាសន្ន (Maintenance request system is temporarily unavailable).',
            ],
            [
                'key' => 'meetings',
                'name' => 'Meetings & QR Attendance (ការប្រជុំ និងស្កេនវត្តមាន)',
                'description' => 'QR code attendance scanning, landing checks, and meeting management.',
                'icon' => 'Calendar',
                'category' => 'Administration',
                'routes' => ['api/meetings*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'ប្រព័ន្ធគ្រប់គ្រងការប្រជុំ និងស្កេនវត្តមានត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន (Meeting attendance system is temporarily disabled).',
            ],
            [
                'key' => 'documents',
                'name' => 'Documents & Agreements (ឯកសារ និងកិច្ចសន្យា)',
                'description' => 'Uploading and downloading dormitory guidelines, agreements, and student identity documents.',
                'icon' => 'FileText',
                'category' => 'Resources',
                'routes' => ['api/documents*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'សេវាកម្មឯកសារត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន (Document service is temporarily offline).',
            ],
            [
                'key' => 'announcements',
                'name' => 'Announcements System (សេចក្តីជូនដំណឹង)',
                'description' => 'Publishing and viewing official campus announcements.',
                'icon' => 'Megaphone',
                'category' => 'Communication',
                'routes' => ['api/announcements*'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'ប្រព័ន្ធសេចក្តីជូនដំណឹងត្រូវបានបិទជាបណ្ដោះអាសន្ន (Announcements are temporarily disabled).',
            ],
            [
                'key' => 'billing_generation',
                'name' => 'Billing & Invoice Generation (ការចេញវិក្កយបត្រ)',
                'description' => 'Auto-generation of monthly student invoices and room utility charge calculation.',
                'icon' => 'Receipt',
                'category' => 'Finance',
                'routes' => ['api/bills/generate', 'api/bills'],
                'methods' => ['POST', 'PUT', 'DELETE'],
                'enabled' => true,
                'disabled_message' => 'ការបង្កើត និងកែប្រែវិក្កយបត្រត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន (Billing operations are temporarily locked).',
            ],
            [
                'key' => 'room_discounts',
                'name' => 'Room & Student Discounts (ការបញ្ចុះតម្លៃ)',
                'description' => 'Applying room-wide monthly discounts and custom student scholarship reductions.',
                'icon' => 'Tag',
                'category' => 'Finance',
                'routes' => ['api/rooms/*/discount', 'api/students/*/discount'],
                'methods' => ['*'],
                'enabled' => true,
                'disabled_message' => 'មុខងារបញ្ចុះតម្លៃត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន (Discount adjustments are temporarily disabled).',
            ],
        ];
    }

    /**
     * Get all features and custom rules, merged from database settings.
     */
    public static function getConfig(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $setting = Setting::where('key', 'system_features_config')->first();
            $saved = $setting && !empty($setting->value) ? json_decode($setting->value, true) : [];

            $defaultFeatures = self::defaultFeatures();
            $features = [];

            // Index saved features by key
            $savedFeatures = [];
            foreach (($saved['features'] ?? []) as $sf) {
                if (!empty($sf['key'])) {
                    $savedFeatures[$sf['key']] = $sf;
                }
            }

            foreach ($defaultFeatures as $df) {
                $key = $df['key'];
                if (isset($savedFeatures[$key])) {
                    $df['enabled'] = (bool) $savedFeatures[$key]['enabled'];
                    if (!empty($savedFeatures[$key]['disabled_message'])) {
                        $df['disabled_message'] = $savedFeatures[$key]['disabled_message'];
                    }
                    if (isset($savedFeatures[$key]['disabled_at'])) {
                        $df['disabled_at'] = $savedFeatures[$key]['disabled_at'];
                    }
                }
                $features[] = $df;
            }

            $customRules = $saved['custom_rules'] ?? [];

            return [
                'features' => $features,
                'custom_rules' => $customRules,
            ];
        });
    }

    /**
     * Save configuration to settings and flush cache.
     */
    public static function saveConfig(array $config): void
    {
        Setting::updateOrCreate(
            ['key' => 'system_features_config'],
            [
                'value' => json_encode($config),
                'group' => 'system',
            ]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Toggle a feature enabled/disabled.
     */
    public static function toggleFeature(string $key, ?bool $enabled = null, ?string $message = null): array
    {
        $config = self::getConfig();
        $found = false;
        $updatedFeature = null;

        foreach ($config['features'] as &$feature) {
            if ($feature['key'] === $key) {
                $feature['enabled'] = $enabled !== null ? $enabled : !$feature['enabled'];
                if ($message !== null && trim($message) !== '') {
                    $feature['disabled_message'] = trim($message);
                }
                $feature['disabled_at'] = $feature['enabled'] ? null : now()->toIso8601String();
                $found = true;
                $updatedFeature = $feature;
                break;
            }
        }

        if ($found) {
            self::saveConfig($config);
            return $updatedFeature;
        }

        throw new \InvalidArgumentException("Feature with key '{$key}' not found.");
    }

    /**
     * Add a custom route kill-switch rule.
     */
    public static function addCustomRule(array $rule): array
    {
        $config = self::getConfig();
        $id = (string) Str::uuid();

        $newRule = [
            'id' => $id,
            'name' => $rule['name'] ?? 'Custom Route Rule',
            'pattern' => ltrim($rule['pattern'] ?? '', '/'),
            'methods' => !empty($rule['methods']) ? (array) $rule['methods'] : ['*'],
            'enabled' => true,
            'disabled_message' => $rule['disabled_message'] ?? 'This endpoint has been disabled by Super Admin.',
            'created_at' => now()->toIso8601String(),
        ];

        $config['custom_rules'][] = $newRule;
        self::saveConfig($config);

        return $newRule;
    }

    /**
     * Toggle a custom rule.
     */
    public static function toggleCustomRule(string $id, ?bool $enabled = null): array
    {
        $config = self::getConfig();
        $updated = null;

        foreach ($config['custom_rules'] as &$rule) {
            if ($rule['id'] === $id) {
                $rule['enabled'] = $enabled !== null ? $enabled : !$rule['enabled'];
                $updated = $rule;
                break;
            }
        }

        if ($updated) {
            self::saveConfig($config);
            return $updated;
        }

        throw new \InvalidArgumentException("Custom rule with id '{$id}' not found.");
    }

    /**
     * Delete a custom rule.
     */
    public static function deleteCustomRule(string $id): void
    {
        $config = self::getConfig();
        $config['custom_rules'] = array_values(array_filter(
            $config['custom_rules'],
            fn($r) => ($r['id'] ?? '') !== $id
        ));

        self::saveConfig($config);
    }

    /**
     * Check if a request matches any disabled feature or route.
     * Returns blocking details or null if allowed.
     */
    public static function checkBlocked(Request $request): ?array
    {
        $config = self::getConfig();
        $path = $request->path(); // e.g. "api/chat/conversations"
        $method = strtoupper($request->method());

        // 1. Check predefined features
        foreach ($config['features'] as $feature) {
            if ($feature['enabled'] === false) {
                // Check methods
                $methods = $feature['methods'] ?? ['*'];
                $methodMatches = in_array('*', $methods, true) || in_array($method, $methods, true);

                if ($methodMatches) {
                    foreach ($feature['routes'] as $pattern) {
                        $pattern = ltrim($pattern, '/');
                        if (Str::is($pattern, $path) || $request->is($pattern)) {
                            return [
                                'blocked' => true,
                                'type' => 'feature',
                                'feature_key' => $feature['key'],
                                'feature_name' => $feature['name'],
                                'message' => $feature['disabled_message'] ?: 'This feature is temporarily disabled by Super Admin.',
                                'disabled_at' => $feature['disabled_at'] ?? null,
                            ];
                        }
                    }
                }
            }
        }

        // 2. Check custom rules
        foreach ($config['custom_rules'] as $rule) {
            if (($rule['enabled'] ?? true) === false || !($rule['enabled'] ?? true)) {
                continue;
            }

            // In custom rules, 'enabled' being true means the kill-switch rule is ACTIVE (i.e. blocked)
            $methods = $rule['methods'] ?? ['*'];
            $methodMatches = in_array('*', $methods, true) || in_array($method, $methods, true);

            if ($methodMatches) {
                $pattern = ltrim($rule['pattern'] ?? '', '/');
                if (!empty($pattern) && (Str::is($pattern, $path) || $request->is($pattern))) {
                    return [
                        'blocked' => true,
                        'type' => 'custom_rule',
                        'rule_id' => $rule['id'] ?? null,
                        'feature_name' => $rule['name'] ?? 'Custom Route Block',
                        'message' => $rule['disabled_message'] ?: 'This route is temporarily disabled by Super Admin.',
                    ];
                }
            }
        }

        return null;
    }
}
