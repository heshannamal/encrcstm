<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class EncoreProfileApiService
{
    public function __construct(protected EncoreApiClient $api)
    {
    }

    public function countries(): array
    {
        return $this->api->get('v1/get_countries');
    }

    public function customerDetails(): array
    {
        return $this->api->get('v1/profile/get_customer_details');
    }

    public function orderSummary(): array
    {
        return $this->api->get('v1/profile/order_summary');
    }

    public function orderHistory(array $query = []): array
    {
        return $this->api->get('v1/profile/order_history', $query);
    }

    public function updateProfile(array $data, ?UploadedFile $file = null): array
    {
        if ($file !== null) {
            unset($data['profile_pic']);

            return $this->api->postMultipart(
                'v1/profile/update_profile',
                $data,
                ['profile_pic' => $file]
            );
        }

        return $this->api->post('v1/profile/update_profile', $data);
    }

    public function updateName(string $firstName, ?string $lastName = ''): array
    {
        return $this->updateProfile([
            'section' => 'name',
            'first_name' => $firstName,
            'last_name' => $lastName ?? '',
        ]);
    }

    public function updateDateOfBirth(string $dateOfBirth): array
    {
        return $this->updateProfile([
            'section' => 'dob',
            'date_of_birth' => $dateOfBirth,
        ]);
    }

    public function updateCountry(int $countryId): array
    {
        return $this->updateProfile([
            'section' => 'country',
            'country_id' => $countryId,
        ]);
    }

    public function updateLanguage(string $preferredLanguage): array
    {
        return $this->updateProfile([
            'section' => 'language',
            'preferred_language' => $preferredLanguage,
        ]);
    }

    public function updateContact(string $email, ?string $phoneNumber = null): array
    {
        return $this->updateProfile([
            'section' => 'contact',
            'email' => $email,
            'phone_number' => $phoneNumber ?? '',
        ]);
    }

    public function updateAvatar(UploadedFile $file): array
    {
        return $this->updateProfile([
            'section' => 'avatar',
        ], $file);
    }

    public function updateAddress(array $addressData): array
    {
        return $this->updateProfile([
            'section' => 'address',
            'address' => $addressData['address'] ?? '',
            'street' => $addressData['street'] ?? '',
            'city' => $addressData['city'] ?? '',
            'state' => $addressData['state'] ?? '',
            'postal_code' => $addressData['postal_code'] ?? '',
            'phone_number' => $addressData['phone_number'] ?? '',
        ]);
    }

    public function orderPaymentDetails(): array
    {
        return $this->api->get('v1/profile/get_order_payment_details');
    }
}
