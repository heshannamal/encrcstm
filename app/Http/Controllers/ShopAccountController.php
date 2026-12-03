<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\EncoreApiClient;
use App\Services\EncoreAuthApiService;
use App\Services\EncoreCartMergeService;
use App\Services\EncoreSessionGuard;
use App\Services\EncoreOrderApiService;
use App\Services\EncoreProfileApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

final class ShopAccountController extends Controller
{
    private const PREFERRED_LANGUAGES = [
        'English (US)',
        'English (UK)',
        'Spanish',
        'French',
        'German',
        'Japanese',
        'Chinese',
    ];

    public function __construct(
        private EncoreApiClient $api,
        private EncoreAuthApiService $auth,
        private EncoreSessionGuard $guard,
        private EncoreCartMergeService $merge,
        private EncoreProfileApiService $profileApi,
        private EncoreOrderApiService $orders
    ) {}

    public function loginForm()
    {
        return view('shop.auth', ['mode' => 'login']);
    }

    public function registerForm()
    {
        return view('shop.auth', ['mode' => 'register']);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $response = $this->auth->login($data['email'], $data['password']);
            if (!($response['success'] ?? false) || !filled(data_get($response, 'data.token'))) {
                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => $response['message'] ?? 'Invalid login credentials.']);
            }

            $this->setAuthSession($request, $response['data']);
            if (!$this->guard->valid()) {
                return redirect()->route('shop.login')->withErrors(['email' => 'Unable to verify this account.']);
            }

            $merge = $this->merge->claimGuestCart();
            return redirect()->intended(route('shop.profile'))
                ->with(($merge['success'] ?? false) ? 'success' : 'warning',
                    ($merge['success'] ?? false) ? 'Signed in successfully.' : 'Signed in. Please review your cart before checkout.');
        } catch (Throwable $exception) {
            return back()->withErrors(['email' => 'Unable to sign in. Please try again.']);
        }
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'f_name' => ['required', 'string', 'max:255'],
            'l_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $response = $this->auth->register($data + [
                'inventory_id' => (int) config('services.encore.inventory_type_id', 2),
            ]);
            if (!($response['success'] ?? false) || !filled(data_get($response, 'data.token'))) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['email' => $response['message'] ?? 'Unable to create account.']);
            }

            $this->setAuthSession($request, $response['data']);
            $merge = $this->merge->claimGuestCart();
            return redirect()->intended(route('shop.profile'))
                ->with(($merge['success'] ?? false) ? 'success' : 'warning',
                    ($merge['success'] ?? false) ? 'Your account is ready.' : 'Account created. Please review your cart.');
        } catch (Throwable $exception) {
            return back()->withErrors(['email' => 'Unable to register right now.']);
        }
    }

    private function setAuthSession(Request $request, array $data): void
    {
        $temp = $request->session()->get('encore_cart_temp_id');
        $request->session()->regenerate();
        $request->session()->put([
            'encore_cart_temp_id' => $temp,
            'encore_user_token' => $data['token'],
            'auth_api_token' => $data['token'],
            'encore_user_token_type' => $data['token_type'] ?? 'Bearer',
            'encore_user' => $data['user'] ?? [],
            'auth_user_id' => data_get($data, 'user.id'),
        ]);
    }

    public function logout(Request $request)
    {
        try {
            $this->auth->logout();
        } catch (Throwable $exception) {
        }
        $this->guard->clear();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('shop.catalog')->with('success', 'You are signed out.');
    }

    private function requireLogin(Request $request): ?\Illuminate\Http\RedirectResponse
    {
        if (!session('encore_user_token')) {
            return redirect()->guest(route('shop.login'));
        }
        try {
            if ($this->guard->valid()) {
                return null;
            }
        } catch (Throwable $exception) {
        }
        return redirect()->guest(route('shop.login'))->with('error', 'Please sign in again.');
    }

    public function profile(Request $request)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }

        $user = session('encore_user', []);
        if (!is_array($user)) {
            $user = [];
        }

        $rawCustomer = [];
        $summary = [];
        $countries = [];

        try {
            $customerResponse = $this->profileApi->customerDetails();
            if (($customerResponse['success'] ?? false) && is_array($customerResponse['data'] ?? null)) {
                $rawCustomer = $customerResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        try {
            $summaryResponse = $this->profileApi->orderSummary();
            if (($summaryResponse['success'] ?? false) && is_array($summaryResponse['data'] ?? null)) {
                $summary = $summaryResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        try {
            $countriesResponse = $this->profileApi->countries();
            if (($countriesResponse['success'] ?? false) && is_array($countriesResponse['data'] ?? null)) {
                $countries = array_values(array_filter(
                    $countriesResponse['data'],
                    fn ($row) => is_array($row)
                ));
            }
        } catch (Throwable $exception) {
        }

        $customer = $this->normalizeCustomerProfile($rawCustomer, $user, $countries);

        $languages = self::PREFERRED_LANGUAGES;
        $currentLanguage = trim((string) ($customer['preferred_language'] ?? ''));
        if ($currentLanguage !== '' && !in_array($currentLanguage, $languages, true)) {
            $languages[] = $currentLanguage;
        }

        return view('shop.profile', compact('user', 'customer', 'summary', 'countries', 'languages'));
    }

    public function updateProfile(Request $request)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }

        // Accept legacy f_name / l_name aliases alongside first_name / last_name.
        if (!$request->has('first_name') && $request->has('f_name')) {
            $request->merge(['first_name' => $request->input('f_name')]);
        }
        if (!$request->has('last_name') && $request->has('l_name')) {
            $request->merge(['last_name' => $request->input('l_name')]);
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'country_id' => ['nullable', 'integer', 'min:1'],
            'preferred_language' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'profile_pic' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        $sessionUser = $request->session()->get('encore_user', []);
        if (!is_array($sessionUser)) {
            $sessionUser = [];
        }

        $rawCustomer = [];
        $countries = [];

        try {
            $customerResponse = $this->profileApi->customerDetails();
            if (($customerResponse['success'] ?? false) && is_array($customerResponse['data'] ?? null)) {
                $rawCustomer = $customerResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        $submittedCountryId = isset($data['country_id']) && $data['country_id'] !== ''
            ? (int) $data['country_id']
            : null;

        if ($submittedCountryId !== null) {
            try {
                $countriesResponse = $this->profileApi->countries();
                if (($countriesResponse['success'] ?? false) && is_array($countriesResponse['data'] ?? null)) {
                    $countries = array_values(array_filter(
                        $countriesResponse['data'],
                        fn ($row) => is_array($row)
                    ));
                }
            } catch (Throwable $exception) {
            }

            if (!empty($countries)) {
                $validCountry = collect($countries)->first(
                    fn (array $row) => (int) data_get($row, 'id') === $submittedCountryId
                );
                if (!$validCountry) {
                    return redirect()
                        ->route('shop.profile', ['tab' => 'settings'])
                        ->withInput($request->except('profile_pic'))
                        ->withErrors(['country_id' => 'Please select a valid country or region.']);
                }
            }
        }

        $current = $this->normalizeCustomerProfile($rawCustomer, $sessionUser, $countries);

        $firstName = trim((string) $data['first_name']);
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $dob = trim((string) ($data['date_of_birth'] ?? ''));
        $preferredLanguage = trim((string) ($data['preferred_language'] ?? ''));
        $email = trim((string) $data['email']);
        $phoneNumber = trim((string) ($data['phone_number'] ?? ''));

        $currentFirst = trim((string) ($current['first_name'] ?? ''));
        $currentLast = trim((string) ($current['last_name'] ?? ''));
        $currentDob = trim((string) ($current['date_of_birth'] ?? ''));
        $currentCountryId = filled($current['country_id'] ?? null) ? (int) $current['country_id'] : null;
        $currentLanguage = trim((string) ($current['preferred_language'] ?? ''));
        $currentEmail = trim((string) ($current['email'] ?? ''));
        $currentPhone = trim((string) ($current['phone_number'] ?? ''));
        $isSocial = (bool) ($current['is_social'] ?? false);

        if ($isSocial && $currentEmail !== '' && strcasecmp($email, $currentEmail) !== 0) {
            return redirect()
                ->route('shop.profile', ['tab' => 'settings'])
                ->withInput($request->except('profile_pic'))
                ->withErrors(['email' => 'Email address cannot be changed for social login accounts.']);
        }

        $updatedSections = [];
        $errors = [];

        try {
            // 1. Profile Picture (section = avatar)
            if ($request->hasFile('profile_pic')) {
                $res = $this->profileApi->updateAvatar($request->file('profile_pic'));
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'avatar';
                    $avatarUrl = data_get($res, 'data.profile_pic_url');
                    if (filled($avatarUrl)) {
                        $sessionUser['profile_pic_url'] = (string) $avatarUrl;
                    }
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update profile picture.';
                }
            }

            // 2. Full Name (section = name)
            if ($firstName !== $currentFirst || $lastName !== $currentLast) {
                $res = $this->profileApi->updateName($firstName, $lastName);
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'name';
                    $fullName = trim((string) data_get($res, 'data.full_name', trim($firstName . ' ' . $lastName)));
                    $sessionUser['name'] = $fullName;
                    $sessionUser['first_name'] = $firstName;
                    $sessionUser['f_name'] = $firstName;
                    $sessionUser['last_name'] = $lastName;
                    $sessionUser['l_name'] = $lastName;
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update name.';
                }
            }

            // 3. Date of Birth (section = dob)
            if ($dob !== '' && $dob !== $currentDob) {
                $res = $this->profileApi->updateDateOfBirth($dob);
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'dob';
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update date of birth.';
                }
            }

            // 4. Country / Region (section = country)
            if ($submittedCountryId !== null && $submittedCountryId !== $currentCountryId) {
                $res = $this->profileApi->updateCountry($submittedCountryId);
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'country';
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update country or region.';
                }
            }

            // 5. Preferred Language (section = language)
            if ($preferredLanguage !== '' && $preferredLanguage !== $currentLanguage) {
                $res = $this->profileApi->updateLanguage($preferredLanguage);
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'language';
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update preferred language.';
                }
            }

            // 6. Contact Details: Email & Phone Number (section = contact)
            $emailChanged = $currentEmail === '' ? ($email !== '') : (strcasecmp($email, $currentEmail) !== 0);
            $phoneChanged = $phoneNumber !== $currentPhone;
            if ($emailChanged || $phoneChanged) {
                $contactEmail = $email !== '' ? $email : $currentEmail;
                $res = $this->profileApi->updateContact($contactEmail, $phoneNumber);
                if ($res['success'] ?? false) {
                    $updatedSections[] = 'contact';
                    $sessionUser['email'] = (string) data_get($res, 'data.email', $contactEmail);
                    $sessionUser['phone_number'] = (string) data_get($res, 'data.phone_number', $phoneNumber);
                } else {
                    $errors[] = $res['message'] ?? 'Unable to update contact details.';
                }
            }
        } catch (Throwable $exception) {
            if (!empty($updatedSections)) {
                $request->session()->put('encore_user', $sessionUser);
            }

            return redirect()
                ->route('shop.profile', ['tab' => 'settings'])
                ->withInput($request->except('profile_pic'))
                ->with('error', 'Profile service is temporarily unavailable. Please try again.');
        }

        if (!empty($updatedSections)) {
            $request->session()->put('encore_user', $sessionUser);
        }

        if (empty($updatedSections) && empty($errors)) {
            return redirect()
                ->route('shop.profile', ['tab' => 'settings'])
                ->with('status', 'No changes detected. Your account details are already up to date.');
        }

        if (!empty($errors) && !empty($updatedSections)) {
            return redirect()
                ->route('shop.profile', ['tab' => 'settings'])
                ->withInput($request->except('profile_pic'))
                ->with('warning', 'Some profile details were updated, but an issue occurred: ' . implode(' ', array_unique($errors)));
        }

        if (!empty($errors)) {
            return redirect()
                ->route('shop.profile', ['tab' => 'settings'])
                ->withInput($request->except('profile_pic'))
                ->with('error', implode(' ', array_unique($errors)));
        }

        return redirect()
            ->route('shop.profile')
            ->with('success', 'Profile details updated successfully.');
    }

    public function address(Request $request)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }

        $user = session('encore_user', []);
        if (!is_array($user)) {
            $user = [];
        }

        $rawCustomer = [];
        $countries = [];

        try {
            $customerResponse = $this->profileApi->customerDetails();
            if (($customerResponse['success'] ?? false) && is_array($customerResponse['data'] ?? null)) {
                $rawCustomer = $customerResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        try {
            $countriesResponse = $this->profileApi->countries();
            if (($countriesResponse['success'] ?? false) && is_array($countriesResponse['data'] ?? null)) {
                $countries = array_values(array_filter(
                    $countriesResponse['data'],
                    fn ($row) => is_array($row)
                ));
            }
        } catch (Throwable $exception) {
        }

        $customer = $this->normalizeCustomerProfile($rawCustomer, $user, $countries);

        return view('shop.address', compact('user', 'customer', 'countries'));
    }

    public function updateAddress(Request $request)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }

        $data = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:50'],
            'country_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $sessionUser = $request->session()->get('encore_user', []);
        if (!is_array($sessionUser)) {
            $sessionUser = [];
        }

        $rawCustomer = [];
        $countries = [];

        try {
            $customerResponse = $this->profileApi->customerDetails();
            if (($customerResponse['success'] ?? false) && is_array($customerResponse['data'] ?? null)) {
                $rawCustomer = $customerResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        $submittedCountryId = isset($data['country_id']) && $data['country_id'] !== ''
            ? (int) $data['country_id']
            : null;

        if ($submittedCountryId !== null) {
            try {
                $countriesResponse = $this->profileApi->countries();
                if (($countriesResponse['success'] ?? false) && is_array($countriesResponse['data'] ?? null)) {
                    $countries = array_values(array_filter(
                        $countriesResponse['data'],
                        fn ($row) => is_array($row)
                    ));
                }
            } catch (Throwable $exception) {
            }

            if (!empty($countries)) {
                $validCountry = collect($countries)->first(
                    fn (array $row) => (int) data_get($row, 'id') === $submittedCountryId
                );
                if (!$validCountry) {
                    return redirect()
                        ->route('shop.profile.address')
                        ->withInput()
                        ->withErrors(['country_id' => 'Please select a valid country or region.']);
                }
            }
        }

        $current = $this->normalizeCustomerProfile($rawCustomer, $sessionUser, $countries);
        $currentCountryId = filled($current['country_id'] ?? null) ? (int) $current['country_id'] : null;

        $addressPayload = [
            'address' => trim((string) $data['address']),
            'street' => trim((string) ($data['street'] ?? '')),
            'city' => trim((string) $data['city']),
            'state' => trim((string) $data['state']),
            'postal_code' => trim((string) $data['postal_code']),
            'phone_number' => trim((string) $data['phone_number']),
        ];

        $updatedSections = [];
        $errors = [];

        try {
            $addressRes = $this->profileApi->updateAddress($addressPayload);
            if ($addressRes['success'] ?? false) {
                $updatedSections[] = 'address';
                $sessionUser['phone_number'] = (string) data_get($addressRes, 'data.phone_number', $addressPayload['phone_number']);
            } else {
                $errors[] = $addressRes['message'] ?? 'Unable to update address.';
            }

            if ($submittedCountryId !== null && $submittedCountryId !== $currentCountryId) {
                $countryRes = $this->profileApi->updateCountry($submittedCountryId);
                if ($countryRes['success'] ?? false) {
                    $updatedSections[] = 'country';
                } else {
                    $errors[] = $countryRes['message'] ?? 'Unable to update country or region.';
                }
            }
        } catch (Throwable $exception) {
            if (!empty($updatedSections)) {
                $request->session()->put('encore_user', $sessionUser);
                $request->session()->forget(['encore_checkout_billing', 'encore_billing_saved']);
            }

            return redirect()
                ->route('shop.profile.address')
                ->withInput()
                ->with('error', 'Address service is temporarily unavailable. Please try again.');
        }

        if (!empty($updatedSections)) {
            $request->session()->put('encore_user', $sessionUser);
            $request->session()->forget(['encore_checkout_billing', 'encore_billing_saved']);
        }

        if (!empty($errors) && !empty($updatedSections)) {
            return redirect()
                ->route('shop.profile.address')
                ->withInput()
                ->with('warning', 'Address was partially updated, but an issue occurred: ' . implode(' ', array_unique($errors)));
        }

        if (!empty($errors)) {
            return redirect()
                ->route('shop.profile.address')
                ->withInput()
                ->with('error', implode(' ', array_unique($errors)));
        }

        return redirect()
            ->route('shop.profile')
            ->with('success', 'Address updated successfully.');
    }

    /**
     * Normalize customer profile fields from Encore API responses + session user fallback.
     *
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $user
     * @param  array<int, array<string, mixed>>  $countries
     * @return array<string, mixed>
     */
    private function normalizeCustomerProfile(array $customer, array $user, array $countries = []): array
    {
        $firstName = trim((string) (
            data_get($customer, 'first_name')
            ?? data_get($customer, 'f_name')
            ?? data_get($user, 'first_name')
            ?? data_get($user, 'f_name')
            ?? ''
        ));

        $lastName = trim((string) (
            data_get($customer, 'last_name')
            ?? data_get($customer, 'l_name')
            ?? data_get($user, 'last_name')
            ?? data_get($user, 'l_name')
            ?? ''
        ));

        if ($firstName === '' && filled(data_get($user, 'name'))) {
            $parts = preg_split('/\s+/', trim((string) data_get($user, 'name')), 2) ?: [];
            $firstName = $parts[0] ?? '';
            if ($lastName === '' && isset($parts[1])) {
                $lastName = $parts[1];
            }
        }

        $email = trim((string) (
            data_get($customer, 'email')
            ?? data_get($customer, 'user_detail.email')
            ?? data_get($user, 'email')
            ?? ''
        ));

        $phone = trim((string) (
            data_get($customer, 'phone_number')
            ?? data_get($customer, 'phone')
            ?? data_get($user, 'phone_number')
            ?? ''
        ));

        $dobRaw = trim((string) data_get($customer, 'date_of_birth', ''));
        $dobCarbon = $this->parseDate($dobRaw);
        $dobInput = $dobCarbon ? $dobCarbon->format('Y-m-d') : '';
        $dobFormatted = $dobCarbon ? $dobCarbon->format('F d, Y') : '';
        $age = $dobCarbon ? $dobCarbon->age : null;

        $countryId = filled(data_get($customer, 'country_id')) ? (int) data_get($customer, 'country_id') : null;
        $countryName = trim((string) data_get($customer, 'country', ''));
        $countryCode = trim((string) data_get($customer, 'country_code', ''));
        $countryFlag = trim((string) data_get($customer, 'country_detail.flag', data_get($customer, 'countryDetail.flag', '')));

        if (!empty($countries)) {
            $matchedCountry = null;

            if ($countryId !== null) {
                $matchedCountry = collect($countries)->first(
                    fn (array $row) => (int) data_get($row, 'id') === $countryId
                );
            } elseif ($countryName !== '') {
                $matchedCountry = collect($countries)->first(
                    fn (array $row) => mb_strtolower((string) data_get($row, 'name', data_get($row, 'country_name', ''))) === mb_strtolower($countryName)
                );
            }

            if (is_array($matchedCountry)) {
                $countryId = (int) data_get($matchedCountry, 'id');
                if ($countryName === '') {
                    $countryName = trim((string) data_get($matchedCountry, 'name', data_get($matchedCountry, 'country_name', '')));
                }
                if ($countryCode === '') {
                    $countryCode = trim((string) data_get($matchedCountry, 'code', ''));
                }
                if ($countryFlag === '') {
                    $countryFlag = trim((string) data_get($matchedCountry, 'flag', ''));
                }
            }
        }

        $preferredLanguage = trim((string) data_get($customer, 'preferred_language', '')) ?: 'English (US)';

        $createdRaw = (string) (
            data_get($customer, 'user_detail.created_at')
            ?? data_get($customer, 'created_at')
            ?? data_get($user, 'created_at')
            ?? ''
        );
        $createdCarbon = $this->parseDate($createdRaw);

        $isSocial = (int) data_get($customer, 'user_detail.is_social', data_get($user, 'is_social', 0)) === 1;
        $avatarUrl = $this->resolveAvatarUrl($customer, $user);

        $customer['first_name'] = $firstName;
        $customer['f_name'] = $firstName;
        $customer['last_name'] = $lastName;
        $customer['l_name'] = $lastName;
        $customer['email'] = $email;
        $customer['phone_number'] = $phone;
        $customer['date_of_birth'] = $dobInput;
        $customer['dob_formatted'] = $dobFormatted;
        $customer['age'] = $age;
        $customer['country_id'] = $countryId;
        $customer['country_name'] = $countryName;
        $customer['country_code'] = $countryCode;
        $customer['country_flag'] = $countryFlag;
        $customer['preferred_language'] = $preferredLanguage;
        $customer['address'] = trim((string) data_get($customer, 'address', ''));
        $customer['street'] = trim((string) data_get($customer, 'street', ''));
        $customer['city'] = trim((string) data_get($customer, 'city', ''));
        $customer['state'] = trim((string) data_get($customer, 'state', ''));
        $customer['postal_code'] = trim((string) data_get($customer, 'postal_code', ''));
        $customer['created_at_formatted'] = $createdCarbon ? $createdCarbon->format('F d, Y') : '';
        $customer['is_social'] = $isSocial;
        $customer['avatar_url'] = $avatarUrl;

        return $customer;
    }

    /**
     * Resolve custom uploaded profile picture URL if present (ignoring default placeholder image).
     *
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $user
     */
    private function resolveAvatarUrl(array $customer, array $user): string
    {
        $rawPic = trim((string) (
            data_get($customer, 'user_detail.profile_pic')
            ?? data_get($user, 'profile_pic')
            ?? ''
        ));

        $rawUrl = trim((string) (
            data_get($customer, 'user_detail.profile_pic_url')
            ?? data_get($user, 'profile_pic_url')
            ?? ''
        ));

        if ($rawUrl !== '' && !str_ends_with(strtolower($rawUrl), 'assets/img/user/default.png')) {
            return preg_match('#^https?://#i', $rawUrl) === 1
                ? $rawUrl
                : $this->api->asset($rawUrl);
        }

        if ($rawPic !== '' && !str_ends_with(strtolower($rawPic), 'assets/img/user/default.png')) {
            return $this->api->asset($rawPic);
        }

        return '';
    }

    public function orderHistory(Request $request)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }

        $orders = [];
        $summary = [];
        $error = null;

        try {
            $summaryResponse = $this->profileApi->orderSummary();
            if (($summaryResponse['success'] ?? false) && is_array($summaryResponse['data'] ?? null)) {
                $summary = $summaryResponse['data'];
            }
        } catch (Throwable $exception) {
        }

        try {
            $response = $this->profileApi->orderHistory();
            if ($response['success'] ?? false) {
                $rawOrders = data_get($response, 'data.orders', data_get($response, 'data', []));
                if (is_array($rawOrders)) {
                    $rawOrders = array_values(array_filter($rawOrders, fn ($row) => is_array($row)));
                    $rawOrders = $this->enrichOrdersWithShippingLabels($rawOrders);
                    $orders = collect($rawOrders)
                        ->map(fn (array $row) => $this->normalizeOrder($row))
                        ->values()
                        ->all();
                }
            } else {
                $error = $response['message'] ?? 'Unable to load your orders.';
            }
        } catch (Throwable $exception) {
            $error = 'Order history is temporarily unavailable. Please try again.';
        }

        $stats = $this->resolveOrderStats($summary, $orders);

        return view('shop.orders', [
            'orders' => $orders,
            'stats' => $stats,
            'error' => $error,
        ]);
    }

    public function order(Request $request, int $id)
    {
        if ($redirect = $this->requireLogin($request)) {
            return $redirect;
        }
        $response = $this->orders->order($id);
        abort_unless(($response['success'] ?? false) && !empty($response['data']) && is_array($response['data']), 404);

        return view('shop.order', [
            'order' => $this->normalizeOrder($response['data']),
        ]);
    }

    public function orderDetailsModal(Request $request, int $id)
    {
        $validSession = false;
        if (session('encore_user_token')) {
            try {
                $validSession = $this->guard->valid();
            } catch (Throwable $exception) {
                $validSession = false;
            }
        }
        if (!$validSession) {
            return response()->json([
                'success' => false,
                'message' => 'Please sign in to view order details.',
            ], 401);
        }

        try {
            $response = $this->orders->order($id);
            if (!($response['success'] ?? false) || empty($response['data']) || !is_array($response['data'])) {
                return response()->json([
                    'success' => false,
                    'message' => $response['message'] ?? 'Order details could not be found.',
                ], 404);
            }

            $order = $this->normalizeOrder($response['data']);

            return response()->json([
                'success' => true,
                'order_number' => $order['formatted_id'],
                'html' => view('shop.partials.order-details-modal-body', ['order' => $order])->render(),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load order details. Please try again.',
            ], 500);
        }
    }

    private function resolveOrderStats(array $summary, array $orders): array
    {
        $collection = collect($orders);

        $total = data_get($summary, 'totalOrders', data_get($summary, 'TotalOrders', data_get($summary, 'total_orders')));
        $inPacking = data_get($summary, 'inPacking', data_get($summary, 'InPacking', data_get($summary, 'in_packing')));
        $delivered = data_get($summary, 'delivered', data_get($summary, 'Delivered'));
        $refundAndCancel = data_get($summary, 'refundAndCancel', data_get($summary, 'RefundAndCancel', data_get($summary, 'refund_and_cancel')));

        return [
            'total_orders' => is_numeric($total) ? (int) $total : $collection->count(),
            'in_packing' => is_numeric($inPacking) ? (int) $inPacking : $collection->where('fulfillment_status', 0)->count(),
            'delivered' => is_numeric($delivered) ? (int) $delivered : $collection->where('fulfillment_status', 1)->count(),
            'refund_and_cancel' => is_numeric($refundAndCancel) ? (int) $refundAndCancel : $collection->where('payment_status', 3)->count(),
        ];
    }

    /**
     * Enrich order history rows with shipping_label (and packing_slip / item colors) from
     * get_customer_order_by_id when the order_history endpoint does not include shipping_label.
     *
     * @param  array<int, array<string, mixed>>  $rawOrders
     * @return array<int, array<string, mixed>>
     */
    private function enrichOrdersWithShippingLabels(array $rawOrders): array
    {
        $idsToFetch = [];

        foreach ($rawOrders as $row) {
            $hasShippingKey = array_key_exists('shipping_label', $row) || array_key_exists('shippingLabel', $row);
            $id = (int) data_get($row, 'id', data_get($row, 'order_id', 0));

            if (!$hasShippingKey && $id > 0) {
                $idsToFetch[] = $id;
            }
        }

        if (empty($idsToFetch)) {
            return $rawOrders;
        }

        try {
            $detailsById = $this->orders->ordersByIds($idsToFetch);
        } catch (Throwable $exception) {
            return $rawOrders;
        }

        if (empty($detailsById)) {
            return $rawOrders;
        }

        return array_map(function (array $row) use ($detailsById): array {
            $id = (int) data_get($row, 'id', data_get($row, 'order_id', 0));
            $detail = $detailsById[$id] ?? null;

            if (!is_array($detail)) {
                return $row;
            }

            if (array_key_exists('shipping_label', $detail) || array_key_exists('shippingLabel', $detail)) {
                $row['shipping_label'] = data_get($detail, 'shipping_label') ?? data_get($detail, 'shippingLabel');
            }

            if (!array_key_exists('packing_slip', $row) && !array_key_exists('packingSlip', $row)) {
                $packingSlip = data_get($detail, 'packing_slip') ?? data_get($detail, 'packingSlip');
                if ($packingSlip !== null) {
                    $row['packing_slip'] = $packingSlip;
                }
            }

            $detailItems = data_get($detail, 'order_items', data_get($detail, 'orderItems', []));
            $rowItems = data_get($row, 'order_items');

            if (is_array($rowItems) && is_array($detailItems) && !empty($detailItems)) {
                $detailItemsById = [];
                foreach ($detailItems as $detailItem) {
                    if (is_array($detailItem) && isset($detailItem['id'])) {
                        $detailItemsById[(int) $detailItem['id']] = $detailItem;
                    }
                }

                foreach ($rowItems as $idx => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $matched = isset($item['id'])
                        ? ($detailItemsById[(int) $item['id']] ?? null)
                        : ($detailItems[$idx] ?? null);

                    if (is_array($matched) && empty($item['color_detail']) && !empty($matched['color_detail'])) {
                        $rowItems[$idx]['color_detail'] = $matched['color_detail'];
                    }
                }

                $row['order_items'] = $rowItems;
            }

            return $row;
        }, $rawOrders);
    }

    private function normalizeOrder(array $order): array
    {
        $id = (int) data_get($order, 'id', data_get($order, 'order_id', 0));
        $formattedId = str_pad((string) $id, 4, '0', STR_PAD_LEFT);

        $fulfillmentStatus = (int) data_get($order, 'fulfillment_status', 0);
        $rawPaymentStatus = data_get($order, 'payment_status', 0);
        $paymentStatus = is_numeric($rawPaymentStatus) ? (int) $rawPaymentStatus : 0;

        $packingSlip = data_get($order, 'packing_slip') ?? data_get($order, 'packingSlip');
        $hasPackingSlip = !empty($packingSlip);

        $shippingLabel = data_get($order, 'shipping_label') ?? data_get($order, 'shippingLabel');
        if (!is_array($shippingLabel) || (int) data_get($shippingLabel, 'is_shipping_removed', 0) === 1) {
            $shippingLabel = null;
        }
        $hasShippingLabel = !empty($shippingLabel);
        $isShipped = $hasShippingLabel && (int) data_get($shippingLabel, 'is_shipped', 0) === 1;

        $trackingNumber = trim((string) (
            data_get($shippingLabel, 'tracking_number')
            ?? data_get($shippingLabel, 'tracking_code')
            ?? ''
        ));
        $carrier = trim((string) (
            data_get($shippingLabel, 'carrier')
            ?? data_get($shippingLabel, 'provider')
            ?? ($hasShippingLabel ? 'USPS' : '')
        ));
        $rawTrackingUrl = trim((string) (
            data_get($shippingLabel, 'tracking_url')
            ?? ''
        ));
        if ($rawTrackingUrl === '' && $trackingNumber !== '') {
            $rawTrackingUrl = 'https://tools.usps.com/go/TrackConfirmAction?tLabels=' . urlencode($trackingNumber);
        }
        $trackingUrl = ($rawTrackingUrl !== '' && preg_match('#^https?://#i', $rawTrackingUrl) === 1)
            ? $rawTrackingUrl
            : '';

        $statusKey = 'production';
        $statusLabel = 'In Packing';
        if ($paymentStatus === 3) {
            $statusKey = 'refunded';
            $statusLabel = 'Refunded';
        } elseif ($isShipped) {
            $statusKey = 'shipped';
            $statusLabel = 'Shipped';
        } elseif ($fulfillmentStatus === 1) {
            $statusKey = 'delivered';
            $statusLabel = 'Delivered';
        }

        $createdRaw = (string) data_get($order, 'created_at', '');
        $updatedRaw = (string) data_get($order, 'updated_at', '');
        $shippedRaw = (string) data_get($shippingLabel, 'updated_at', '');
        $createdCarbon = $this->parseDate($createdRaw);
        $updatedCarbon = $this->parseDate($updatedRaw);
        $shippedCarbon = $this->parseDate($shippedRaw) ?? $updatedCarbon ?? $createdCarbon;

        if ($paymentStatus === 3) {
            $deliveryLabel = '';
            $deliveryDate = '';
        // } elseif ($isShipped) {
        //     $deliveryLabel = 'Shipped';
        //     $deliveryDate = $shippedCarbon ? $shippedCarbon->format('F d, Y') : '';
        // } elseif ($fulfillmentStatus === 1) {
        //     $deliveryLabel = 'Delivered';
        //     $deliveryDate = $updatedCarbon ? $updatedCarbon->format('F d, Y') : ($createdCarbon ? $createdCarbon->format('F d, Y') : '');
        } else {
            $deliveryLabel = 'Est. Delivery';
            $estimatedDays = $this->parseEstimatedDays(data_get($shippingLabel, 'estimated_days'));
            $deliveryDate = $createdCarbon ? $createdCarbon->copy()->addDays($estimatedDays)->format('F d, Y') : '';
        }

        $rawItems = data_get($order, 'order_items', data_get($order, 'orderItems', data_get($order, 'items', [])));
        $items = [];
        $totalQty = 0;
        $itemsSubtotal = 0.0;

        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $subProduct = data_get($item, 'sub_product')
                    ?? data_get($item, 'sub_product_detail')
                    ?? data_get($item, 'subProduct')
                    ?? data_get($item, 'subProductDetail')
                    ?? [];
                if (!is_array($subProduct)) {
                    $subProduct = [];
                }

                $rawImage = data_get($subProduct, 'display_main_image')
                    ?? data_get($subProduct, 'main_image')
                    ?? data_get($item, 'image');
                $image = filled($rawImage)
                    ? $this->api->asset($rawImage)
                    : asset('images/product-placeholder.svg');

                $name = trim((string) (
                    data_get($subProduct, 'display_product_name')
                    ?? data_get($subProduct, 'name')
                    ?? data_get($item, 'product_name')
                    ?? data_get($item, 'name')
                    ?? 'Custom Apparel'
                ));
                if ($name === '') {
                    $name = 'Custom Apparel';
                }

                $rawDesc = (string) (
                    data_get($subProduct, 'description')
                    ?? data_get($item, 'description')
                    ?? ''
                );
                $description = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($rawDesc, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
                if ($description === '') {
                    $description = 'Custom colorway and corporate specifications.';
                }

                $size = trim((string) (
                    data_get($item, 'size_detail.size_name')
                    ?? data_get($item, 'sizeDetail.size_name')
                    ?? data_get($item, 'size_name')
                    ?? 'N/A'
                ));
                if ($size === '') {
                    $size = 'N/A';
                }

                $color = trim((string) (
                    data_get($item, 'color_detail.pantone_code')
                    ?? data_get($item, 'color_detail.color_name')
                    ?? data_get($item, 'color_detail.name')
                    ?? data_get($item, 'colorDetail.pantone_code')
                    ?? data_get($item, 'color_name')
                    ?? ''
                ));

                $colorHex = trim((string) (
                    data_get($item, 'color_detail.hex')?? ''
                ));

                $qty = max(1, (int) data_get($item, 'quantity', data_get($item, 'qty', 1)));
                $unitPrice = (float) data_get($item, 'unit_price', 0);
                $lineTotal = (float) data_get($item, 'total_price', $unitPrice * $qty);

                $totalQty += $qty;
                $itemsSubtotal += $lineTotal;

                $items[] = [
                    'image' => $image,
                    'name' => $name,
                    'description' => $description,
                    'size' => $size,
                    'color' => $color,
                    'color_hex' => $colorHex,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }
        }

        $sessionUser = session('encore_user', []);
        $sessionName = trim((string) (
            data_get($sessionUser, 'name')
            ?: trim((string) data_get($sessionUser, 'f_name', '') . ' ' . (string) data_get($sessionUser, 'l_name', ''))
        ));

        $billingName = trim((string) (
            data_get($order, 'user_details.name')
            ?? data_get($order, 'userDetails.name')
            ?? $sessionName
        ));

        $paymentMethod = trim((string) (
            data_get($order, 'payment_method_detail.name')
            ?? data_get($order, 'paymentMethodDetail.name')
            ?? data_get($order, 'payment_method')
            ?? ''
        ));

        $shippingMethod = trim((string) (
            data_get($order, 'shipping_method_detail.name')
            ?? data_get($order, 'shippingMethodDetail.name')
            ?? ''
        ));

        $addressLines = array_values(array_filter([
            trim(implode(' ', array_filter([
                filled(data_get($order, 'shipping_address')) ? trim((string) data_get($order, 'shipping_address')) . ',' : '',
                filled(data_get($order, 'shipping_street')) ? trim((string) data_get($order, 'shipping_street')) . ',' : '',
            ]))),
            trim(implode(' ', array_filter([
                filled(data_get($order, 'shipping_city')) ? trim((string) data_get($order, 'shipping_city')) . ',' : '',
                filled(data_get($order, 'shipping_state')) ? trim((string) data_get($order, 'shipping_state')) . ',' : '',
            ]))),
            trim(implode(' ', array_filter([
                filled(data_get($order, 'shipping_postal_code')) ? trim((string) data_get($order, 'shipping_postal_code')) . ',' : '',
                trim((string) data_get($order, 'shipping_country', '')),
            ]))),
            trim((string) data_get($order, 'shipping_phone', '')),
        ], fn (string $line) => $line !== ''));

        $paymentStatusMap = [
            0 => 'Not Paid',
            1 => 'Paid',
            2 => 'Partially Paid',
            3 => 'Refunded',
        ];
        $paymentStatusLabel = is_numeric($rawPaymentStatus)
            ? ($paymentStatusMap[$paymentStatus] ?? 'Pending')
            : (string) $rawPaymentStatus;

        $invoiceTotal = data_get($order, 'invoice_total', data_get($order, 'total'));
        $invoiceTotalFloat = is_numeric($invoiceTotal) ? (float) $invoiceTotal : $itemsSubtotal;

        return [
            'id' => $id,
            'formatted_id' => $formattedId,
            'created_at_raw' => $createdRaw,
            'created_at_iso' => $createdCarbon ? $createdCarbon->toIso8601String() : '',
            'created_at_formatted' => $createdCarbon ? $createdCarbon->format('F d, Y') : $createdRaw,
            'created_at_modal' => $createdCarbon ? $createdCarbon->format('d M Y (h:i a)') : $createdRaw,
            'fulfillment_status' => $fulfillmentStatus,
            'payment_status' => $paymentStatus,
            'payment_status_label' => $paymentStatusLabel,
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'has_packing_slip' => $hasPackingSlip,
            'has_shipping_label' => $hasShippingLabel,
            'is_shipped' => $isShipped,
            'tracking_number' => $trackingNumber,
            'tracking_url' => $trackingUrl,
            'carrier' => $carrier,
            'shipping_service' => trim((string) (data_get($shippingLabel, 'service') ?? data_get($shippingLabel, 'selected_rate') ?? '')),
            'estimated_days' => trim((string) (data_get($shippingLabel, 'estimated_days') ?? '')),
            'show_progress' => $fulfillmentStatus === 0 && $paymentStatus !== 3 && !$isShipped,
            'can_track' => $fulfillmentStatus === 0 && $paymentStatus !== 3 && !$isShipped,
            'delivery_label' => $deliveryLabel,
            'delivery_date' => $deliveryDate,
            'billing_name' => $billingName,
            'payment_method' => $paymentMethod,
            'shipping_method' => $shippingMethod,
            'shipping_address_lines' => $addressLines,
            'items' => $items,
            'total_qty' => $totalQty > 0 ? $totalQty : (int) data_get($order, 'items_count', 0),
            'items_subtotal' => $itemsSubtotal,
            'sub_total' => is_numeric(data_get($order, 'sub_total')) ? (float) data_get($order, 'sub_total') : null,
            'sales_tax' => is_numeric(data_get($order, 'sales_tax')) ? (float) data_get($order, 'sales_tax') : null,
            'shipping_fee' => is_numeric(data_get($order, 'shipping_fee')) ? (float) data_get($order, 'shipping_fee') : null,
            'other_fee' => is_numeric(data_get($order, 'other_fee')) ? (float) data_get($order, 'other_fee') : null,
            'discount_amount' => is_numeric(data_get($order, 'discount_amount')) ? (float) data_get($order, 'discount_amount') : null,
            'processing_fee' => is_numeric(data_get($order, 'processing_fee')) ? (float) data_get($order, 'processing_fee') : null,
            'invoice_total' => $invoiceTotalFloat,
        ];
    }

    private function parseEstimatedDays(mixed $value, int $default = 10): int
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return $default;
        }

        if (preg_match_all('/\d+/', $raw, $matches) && !empty($matches[0])) {
            $days = (int) end($matches[0]);
            if ($days > 0) {
                return $days;
            }
        }

        return $default;
    }

    private function parseDate(string $value): ?Carbon
    {
        if (trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable $exception) {
            return null;
        }
    }
}
