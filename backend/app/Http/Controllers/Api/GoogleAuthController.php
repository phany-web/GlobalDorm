<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Support\RouteCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Continue with Google" - OAuth 2.0 authorization-code flow.
 *
 * GSCDorm's SPA authenticates with Sanctum bearer tokens, so the flow is:
 *
 *   SPA   --(1) full page navigation-->  GET /api/auth/google/redirect
 *         --(2) Google consent screen--> Google
 *         --(3) redirect with ?code---->  GET /api/auth/google/callback
 *         --(4) find-or-create the student, issue a Sanctum token
 *         --(5) 302 back to the SPA ---->  /x7k2mq9/<scrambled>?token=...
 *
 * Implemented against Google's public OAuth 2.0 endpoints with Laravel's
 * HTTP client (Guzzle, already in the project) - no extra package needed.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    private const USERINFO_ENDPOINT = 'https://www.googleapis.com/oauth2/v3/userinfo';

    private const SCOPE = 'openid email profile';

    /** How long a started sign-in attempt stays valid (seconds). */
    private const STATE_TTL = 600;

    /**
     * GET /api/auth/google/status
     *
     * Tells the SPA whether the "Continue with Google" button can start a
     * real flow, so it can explain what is missing instead of bouncing the
     * user through a broken redirect.
     */
    public function status(): JsonResponse
    {
        $configured = $this->configured();

        return response()->json([
            'enabled' => $configured,
            'message' => $configured ? null : $this->notConfiguredMessage(),
        ]);
    }

    /**
     * GET /api/auth/google/redirect
     *
     * Sends the browser to Google's consent screen.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return $this->backToApp(['error' => $this->notConfiguredMessage()]);
        }

        // Stateless, tamper-proof CSRF state (the API has no session).
        $state = Crypt::encryptString(json_encode([
            'ts' => now()->timestamp,
            'intent' => $request->query('intent', 'login'),
            'next' => $request->query('next'),
        ]));

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'include_granted_scopes' => 'true',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return redirect()->away(self::AUTH_ENDPOINT.'?'.$query);
    }

    /**
     * GET /api/auth/google/callback
     *
     * Google sends the user back here. We verify the code, read the profile,
     * find-or-create the student account, then hand a Sanctum token back to
     * the SPA.
     */
    public function callback(Request $request): RedirectResponse
    {
        // The user pressed "Cancel" on the consent screen.
        if ($request->filled('error')) {
            return $this->backToApp(['error' => 'Google sign-in was cancelled.']);
        }

        if (! $this->configured()) {
            return $this->backToApp(['error' => $this->notConfiguredMessage()]);
        }

        $state = $this->decodeState((string) $request->query('state', ''));

        if (! $state) {
            return $this->backToApp(['error' => 'This sign-in link has expired. Please try again.']);
        }

        if (! $request->filled('code')) {
            return $this->backToApp(['error' => 'Google did not return an authorization code.']);
        }

        $profile = $this->fetchProfile((string) $request->query('code'));

        if (isset($profile['error'])) {
            return $this->backToApp(['error' => $profile['error']]);
        }

        [$user, $isNew] = $this->resolveUser($profile);

        // A new Google student also needs an admin to confirm the account.
        if (! $user->isApproved()) {
            return $this->backToApp([
                'pending' => '1',
                'email' => $user->email,
                'status' => $user->approval_status,
            ]);
        }

        // Suspended accounts cannot sign in
        if ($user->isSuspended()) {
            $untilFormatted = $user->suspended_until
                ? $user->suspended_until->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('d/m/Y H:i')
                : 'Further notice';
            $diffForHumans = $user->suspended_until ? $user->suspended_until->diffForHumans() : '';
            $reason = $user->suspended_reason ?: 'គ្មានមូលហេតុជាក់លាក់';

            return $this->backToApp([
                'error' => "គណនីរបស់អ្នកត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន។ មូលហេតុ៖ {$reason}។ ពេលវេលាបើកដំណើរការឡើងវិញ៖ {$untilFormatted} ({$diffForHumans})",
                'code' => 'account_suspended',
            ]);
        }

        $token = $user->createToken('dormpay-token')->plainTextToken;

        return $this->backToApp([
            'token' => $token,
            'new' => $isNew ? '1' : null,
            'next' => $state['next'] ?? null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Google API
    |--------------------------------------------------------------------------
    */

    /**
     * Exchange the authorization code for an access token and read the
     * Google profile from the userinfo endpoint.
     *
     * @return array<string, mixed>  either ['error' => '...'] or the profile
     */
    private function fetchProfile(string $code): array
    {
        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_ENDPOINT, [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->callbackUrl(),
                'grant_type' => 'authorization_code',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'Could not reach Google. Please check your connection and try again.'];
        }

        if ($token->failed() || ! $token->json('access_token')) {
            return ['error' => 'Google rejected the sign-in request. Please try again.'];
        }

        try {
            $profile = Http::withToken($token->json('access_token'))
                ->acceptJson()
                ->timeout(15)
                ->get(self::USERINFO_ENDPOINT);
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'Could not reach Google. Please check your connection and try again.'];
        }

        $data = $profile->json();

        if ($profile->failed() || empty($data['sub'])) {
            return ['error' => 'Could not read your Google profile.'];
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | Account handling
    |--------------------------------------------------------------------------
    */

    /**
     * Match the Google profile to an existing user, linking the Google
     * account when the e-mail already exists. Otherwise create a new
     * student account.
     *
     * @param  array<string, mixed>  $profile
     * @return array{0: User, 1: bool}  [user, wasCreated]
     */
    private function resolveUser(array $profile): array
    {
        $googleId = (string) $profile['sub'];
        $email = $profile['email'] ?? null;
        $name = $profile['name'] ?? ($email ? Str::before($email, '@') : 'GSCDorm Student');
        $avatar = $profile['picture'] ?? null;

        $user = User::where('google_id', $googleId)->first();

        if (! $user && $email) {
            $user = User::where('email', $email)->first();
        }

        $isNew = false;

        if (! $user) {
            $user = $this->createStudentAccount($googleId, $email, $name);
            $isNew = true;
        }

        // Link the Google identity / keep the avatar fresh.
        $attributes = [];
        if (empty($user->google_id)) {
            $attributes['google_id'] = $googleId;
        }
        if ($avatar && empty($user->photo)) {
            $attributes['photo'] = $avatar;
        }
        if ($attributes) {
            $user->fill($attributes)->save();
        }

        return [$user, $isNew];
    }

    /**
     * Create a brand-new student account from a Google profile.
     *
     * Google only gives us name / e-mail / avatar, so the study details are
     * left empty for the student to complete on their Profile page.
     */
    private function createStudentAccount(string $googleId, ?string $email, string $name): User
    {
        return DB::transaction(function () use ($googleId, $email, $name) {
            $user = User::create([
                'name' => $name,
                // Google accounts always carry an e-mail; fall back to a
                // deterministic address in case it is withheld.
                'email' => $email ?: $googleId.'@google.dormpay.local',
                'password' => null,
                'role' => 'student',
                'google_id' => $googleId,
                // New Google students wait for admin confirmation too.
                'approval_status' => 'pending',
            ]);

            $user->student()->create([
                'student_id' => $this->generateStudentId(),
                'full_name' => $name,
                'gender' => 'male',
                'study_type' => 'study',
                'check_in_date' => now()->toDateString(),
                'status' => 'active',
            ]);

            // Let the admins know there is a new Google sign-up to review.
            \App\Models\Notification::toAdmins(
                'New student registration',
                $name.' signed up with Google and is waiting for approval.',
            );

            return $user;
        });
    }

    /**
     * Students created through Google get a temporary, unique student ID
     * (they can have it corrected by an admin).
     */
    private function generateStudentId(): string
    {
        do {
            $candidate = 'GGL-'.now()->format('y')
                .str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (Student::where('student_id', $candidate)->exists());

        return $candidate;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function configured(): bool
    {
        return ! empty(config('services.google.client_id'))
            && ! empty(config('services.google.client_secret'));
    }

    private function notConfiguredMessage(): string
    {
        return 'Google Sign-In is not configured yet. Add GOOGLE_CLIENT_ID and '
            .'GOOGLE_CLIENT_SECRET to backend/.env, then run: php artisan config:clear';
    }

    /**
     * The redirect URI registered in Google Cloud Console.
     */
    private function callbackUrl(): string
    {
        $redirect = config('services.google.redirect');

        if (is_string($redirect) && Str::startsWith($redirect, ['http://', 'https://'])) {
            return $redirect;
        }

        return url('/api/auth/google/callback');
    }

    /**
     * Decrypt + validate the CSRF state we handed to Google.
     *
     * @return array<string, mixed>|null
     */
    private function decodeState(string $state): ?array
    {
        if ($state === '') {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($state), true);
        } catch (\Throwable $e) {
            return null;
        }

        if (! is_array($data) || ! isset($data['ts'])) {
            return null;
        }

        if (now()->timestamp - (int) $data['ts'] > self::STATE_TTL) {
            return null;
        }

        return $data;
    }

    /**
     * Send the browser back to the Vue app with the result in the query
     * string (null / empty values are dropped).
     *
     * @param  array<string, string|null>  $params
     */
    private function backToApp(array $params): RedirectResponse
    {
        $base = rtrim((string) (config('services.google.frontend_url') ?: config('app.url')), '/');

        $clean = array_filter($params, fn ($value) => $value !== null && $value !== '');

        // The landing page is scrambled like every other one (RouteCodes), so
        // the browser is not told it is returning to a page called "callback".
        return redirect()->away($base.RouteCodes::path('/auth/google/callback').'?'.http_build_query($clean));
    }
}



