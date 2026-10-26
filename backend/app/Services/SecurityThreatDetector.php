<?php

namespace App\Services;

use Illuminate\Http\Request;

class SecurityThreatDetector
{
    /**
     * Inspect an incoming HTTP request for known cyber attack signatures and malicious patterns.
     *
     * @param Request $request
     * @return array|null Null if clean, or associative array with threat details if detected.
     */
    public static function inspect(Request $request): ?array
    {
        // 1. Path & Malicious Scanner Probing
        $pathThreat = self::checkPathProbing($request);
        if ($pathThreat) return $pathThreat;

        // 2. User-Agent Scanner / Malicious Tooling
        $uaThreat = self::checkMaliciousUserAgent($request);
        if ($uaThreat) return $uaThreat;

        // Extract all incoming inputs (query parameters, request body, headers)
        $inputs = $request->all();
        $queryString = $request->getQueryString() ?? '';

        // Check query string directly for raw URL-encoded attacks
        $qsThreat = self::checkRawString($queryString, "URL Query String", $request);
        if ($qsThreat) return $qsThreat;

        // Recursively inspect inputs
        return self::inspectInputsRecursively($inputs, '', $request);
    }

    /**
     * Check for path traversal or well-known vulnerability probing.
     */
    protected static function checkPathProbing(Request $request): ?array
    {
        $uri = urldecode($request->getRequestUri());

        // Path Traversal
        if (preg_match('/(\.\.[\/\\\\]|\/etc\/(passwd|shadow)|boot\.ini|windows[\/\\\\]system32|php:\/\/)/i', $uri, $matches)) {
            return [
                'attack_type' => 'PATH_TRAVERSAL',
                'severity' => 'critical',
                'attack_vector' => "URL Path: " . $request->path(),
                'attack_payload' => $matches[0],
                'should_block' => true,
                'explanation' => "ការវាយប្រហារ Path Traversal (Directory Traversal)៖ ជនវាយប្រហារបានប្រើប្រាស់លំនាំចលនាថយក្រោយ `../` (Dot-Dot-Slash) ឬ System file path ក្នុងបំណងគេចផុតពី Web Directory ដើម្បីចូលទៅអាន File ប្រព័ន្ធប្រតិបត្តិការសម្ងាត់ (OS files) ដូចជា `.env` (Database credentials) ឬ `/etc/passwd`។",
                'mitigation' => "DormPay Security Engine បាន Block សំណើនេះភ្លាមៗ (403 Forbidden)។ លើសពីនេះ រាល់ File Upload/Download ទាំងអស់ត្រូវបានចាក់សោរក្នុង Isolated Storage Disk ដោយប្រើ UUID Hash មិនអនុញ្ញាតឱ្យប្រើប្រាស់ Direct Path ពី Client ឡើយ។",
            ];
        }

        // Suspicious file extension probing (e.g., .env, .git, config.php, wp-login, phpmyadmin)
        if (preg_match('/(\.env|\.git\/|wp-admin|wp-login|phpmyadmin|eval-stdin\.php|\.aws\/credentials|\.ssh\/)/i', $uri, $matches)) {
            return [
                'attack_type' => 'MALICIOUS_SCANNER',
                'severity' => 'high',
                'attack_vector' => "Target Probe: " . $request->path(),
                'attack_payload' => $matches[0],
                'should_block' => true,
                'explanation' => "ការស្កេនរកចន្លោះប្រហោងដោយស្វ័យប្រវត្តិ (Automated Vulnerability Probe)៖ Bot ឬជនវាយប្រហារកំពុងស្កេនរកឯកសារ Configuration សម្ងាត់ (ដូចជា `.env`, `.git`) ឬផ្ទាំងគ្រប់គ្រងដែលគ្មានការការពារ ដើម្បីស្វែងរក Credentials ឬ Backdoor។",
                'mitigation' => "សំណើត្រូវបានរារាំងដោយស្វ័យប្រវត្តិតាមរយៈ Security Shield Middleware។ Web Server និង Framework បានលាក់ឯកសារ Dot-files ទាំងអស់ជាអចិន្ត្រៃយ៍។",
            ];
        }

        return null;
    }

    /**
     * Check User Agent for hacking tools & scanners.
     */
    protected static function checkMaliciousUserAgent(Request $request): ?array
    {
        $ua = $request->header('User-Agent', '');
        if (empty($ua)) return null;

        if (preg_match('/(sqlmap|nikto|acunetix|nessus|nmap|masscan|dirbuster|gobuster|wpscan|havij)/i', $ua, $matches)) {
            return [
                'attack_type' => 'MALICIOUS_SCANNER',
                'severity' => 'high',
                'attack_vector' => "HTTP Header 'User-Agent'",
                'attack_payload' => $ua,
                'should_block' => true,
                'explanation' => "ឧបករណ៍ស្កេន និងវាយប្រហារស្វ័យប្រវត្តិ (Security Scanner / Exploitation Tool)៖ ការតភ្ជាប់នេះប្រើប្រាស់ Automated Tool `{$matches[0]}` ដែលជាឧបករណ៍ Hacker ពេញនិយមសម្រាប់ស្វែងរកចន្លោះប្រហោង និងរៀបចំការវាយប្រហារ Database។",
                'mitigation' => "ប្រព័ន្ធបានច្រោះ និងបដិសេធសំណើដែលមាន Malicious User-Agent Signatures ភ្លាមៗ (HTTP 403 Forbidden)។",
            ];
        }

        return null;
    }

    /**
     * Inspect a raw string for SQLi, XSS, or RCE.
     */
    protected static function checkRawString(string $val, string $paramName, Request $request): ?array
    {
        if (strlen($val) < 2) return null;

        $decoded = urldecode($val);

        // 1. SQL Injection Signatures
        $sqliPattern = '/(\b(union(\s+all)?\s+select|select\s+.*\s+from|insert\s+into|update\s+.*\s+set|delete\s+from|drop\s+(table|database)|information_schema|sleep\s*\(|benchmark\s*\(|waitfor\s+delay)\b|\b(or|and)\b\s+[\'"]?1[\'"]?\s*=\s*[\'"]?1|--\s*[\w\d]*|\/\*.*\*\/)/i';
        if (preg_match($sqliPattern, $decoded, $matches)) {
            return [
                'attack_type' => 'SQL_INJECTION',
                'severity' => 'critical',
                'attack_vector' => $paramName,
                'attack_payload' => $matches[0],
                'should_block' => true,
                'explanation' => "ការវាយប្រហារ SQL Injection (SQLi)៖ ជនវាយប្រហារព្យាយាមបញ្ចូលកូដបញ្ជា SQL `{$matches[0]}` ទៅក្នុង parameter `{$paramName}` ដើម្បីបំបែក Query Logic របស់ Database Engine ក្នុងគោលបំណងរំលងការត្រួតពិនិត្យសិទ្ធិ (Auth Bypass) ឬទាញយកទិន្នន័យសម្ងាត់ពីតារាង Users/Payments។",
                'mitigation' => "សំណើត្រូវបាន Block ភ្លាមៗ (403 Forbidden)។ លើសពីនេះ Backend ប្រើប្រាស់ Laravel Eloquent ORM និង PDO Parameterized Queries ដែលធ្វើឱ្យ Payload ក្លាយជា Data Literal មិនអាចក្លាយជា SQL Commands បានឡើយ។",
            ];
        }

        // 2. Cross-Site Scripting (XSS)
        $xssPattern = '/(<\s*script\b[^>]*>.*?<\s*\/\s*script\s*>|<\s*script\b|javascript\s*:|on(error|load|click|mouseover|focus|blur|submit)\s*=|<\s*(iframe|svg|object|embed|applet|meta|link)\b.*?>)/is';
        if (preg_match($xssPattern, $decoded, $matches)) {
            return [
                'attack_type' => 'XSS',
                'severity' => 'high',
                'attack_vector' => $paramName,
                'attack_payload' => $matches[0],
                'should_block' => true,
                'explanation' => "ការវាយប្រហារ Cross-Site Scripting (XSS)៖ ជនវាយប្រហារបានព្យាយាមបញ្ចូលកូដ Client-side Script (HTML / JavaScript) `{$matches[0]}` ក្នុងគោលបំណងឱ្យកូដនេះដំណើរការលើ Browser របស់អ្នកប្រើប្រាស់ផ្សេងទៀត ឬ Admin ដើម្បីលួច Session Token ឬ hijacking គណនី។",
                'mitigation' => "Payload ត្រូវបានចាប់បាន និងច្រោះទិន្នន័យ (Sanitized)។ ផ្នែក Frontend (Vue 3) អនុវត្ត Content Escaping ដោយស្វ័យប្រវត្តិដើម្បីទប់ស្កាត់ការដំណើរការកូដ Script។",
            ];
        }

        // 3. Remote Command Execution (RCE)
        $rcePattern = '/(;|\&\&|\|\|)\s*(cat\s+\/etc|whoami|id|uname\s+-a|powershell|cmd\.exe|nc\s+-e|bash\s+-i|curl\s+https?:\/\/.*\|\s*sh)/i';
        if (preg_match($rcePattern, $decoded, $matches)) {
            return [
                'attack_type' => 'COMMAND_INJECTION',
                'severity' => 'critical',
                'attack_vector' => $paramName,
                'attack_payload' => $matches[0],
                'should_block' => true,
                'explanation' => "ការវាយប្រហារ Command Injection (RCE)៖ ជនវាយប្រហារព្យាយាមបញ្ចូល Terminal Commands `{$matches[0]}` ដើម្បីបញ្ជាឱ្យ Server ប្រតិបត្តិពាក្យបញ្ជា Operating System ដោយផ្ទាល់ ក្នុងគោលបំណងដណ្តើមការគ្រប់គ្រង Server ទាំងមូល។",
                'mitigation' => "DormPay មិនអនុញ្ញាតឱ្យមាន System Shell Execution ពីសំណើសាធារណៈឡើយ ហើយសំណើត្រូវបានបដិសេធជាបន្ទាន់។",
            ];
        }

        return null;
    }

    /**
     * Recursively inspect input arrays and objects.
     */
    protected static function inspectInputsRecursively($data, string $prefix, Request $request): ?array
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $paramName = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

                // Check sensitive privilege tampering in payload (e.g. role=super_admin tampering)
                if (in_array(strtolower((string) $key), ['role', 'is_admin', 'is_super_admin']) && is_string($value)) {
                    if (in_array(strtolower($value), ['super_admin', 'admin']) && (!$request->user() || $request->user()->role !== 'super_admin')) {
                        // If not super-admin trying to elevate role
                        if ($request->path() !== 'api/login' && $request->path() !== 'api/register') {
                            return [
                                'attack_type' => 'UNAUTHORIZED_ACCESS',
                                'severity' => 'high',
                                'attack_vector' => "Parameter '{$paramName}'",
                                'attack_payload' => "{$key}={$value}",
                                'should_block' => true,
                                'explanation' => "ការប៉ុនប៉ងតម្លើងសិទ្ធិដោយខុសច្បាប់ (Privilege Escalation)៖ Client បានព្យាយាមផ្ញើ Parameter `{$key}={$value}` ក្នុងបំណងកែប្រែសិទ្ធិគណនីឱ្យក្លាយជា Admin ឬ Super Admin ដោយគ្មានការអនុញ្ញាត។",
                                'mitigation' => "ការផ្លាស់ប្តូរ Role ត្រូវបានការពារដោយ SuperAdminController និង Middleware `role:super_admin`។ ការប៉ុនប៉ងនេះត្រូវបាន Block ភ្លាមៗ។",
                            ];
                        }
                    }
                }

                if (is_array($value)) {
                    $res = self::inspectInputsRecursively($value, $paramName, $request);
                    if ($res) return $res;
                } elseif (is_string($value)) {
                    $res = self::checkRawString($value, "Parameter '{$paramName}'", $request);
                    if ($res) return $res;
                }
            }
        } elseif (is_string($data)) {
            return self::checkRawString($data, $prefix ?: 'Payload', $request);
        }

        return null;
    }
}
