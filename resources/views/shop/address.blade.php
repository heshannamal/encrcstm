@extends('shop.layout')
@section('shop-title', 'My Address')
@section('shop-content')
@php
    $c = is_array($customer ?? null) ? $customer : [];
    $u = is_array($user ?? null) ? $user : [];
    $countriesList = is_array($countries ?? null) ? $countries : [];

    $savedFirst = (string) data_get($c, 'first_name', data_get($c, 'f_name', data_get($u, 'first_name', '')));
    $savedLast = (string) data_get($c, 'last_name', data_get($c, 'l_name', data_get($u, 'last_name', '')));
    $recipientName = trim($savedFirst . ' ' . $savedLast) ?: trim((string) data_get($u, 'name', '')) ?: 'Encore Customer';

    $savedAddress = (string) data_get($c, 'address', '');
    $savedStreet = (string) data_get($c, 'street', '');
    $savedCity = (string) data_get($c, 'city', '');
    $savedState = (string) data_get($c, 'state', '');
    $savedPostal = (string) data_get($c, 'postal_code', '');
    $savedPhone = (string) data_get($c, 'phone_number', data_get($u, 'phone_number', ''));
    $savedCountryId = data_get($c, 'country_id', '');
    $countryName = (string) data_get($c, 'country_name', data_get($c, 'country', ''));
    $countryCode = (string) data_get($c, 'country_code', '');
    $countryFlag = (string) data_get($c, 'country_flag', '');

    $address = old('address', $savedAddress);
    $street = old('street', $savedStreet);
    $city = old('city', $savedCity);
    $state = old('state', $savedState);
    $postalCode = old('postal_code', $savedPostal);
    $phone = old('phone_number', $savedPhone);
    $countryId = old('country_id', $savedCountryId);

    $hasAddress = $savedAddress !== '' || $savedCity !== '' || $savedState !== '' || $savedPostal !== '';

    $line1 = trim(implode(', ', array_filter([$savedAddress, $savedStreet], fn ($v) => $v !== '')));
    $line2 = trim(
        ($savedCity !== '' ? $savedCity . ($savedState !== '' || $savedPostal !== '' ? ', ' : '') : '')
        . trim($savedState . ' ' . $savedPostal)
    );
    $countryDisplay = trim(implode(' ', array_filter([
        $countryFlag,
        $countryName,
        $countryCode !== '' ? '(' . $countryCode . ')' : '',
    ])));
@endphp

<section class="ec-shop-banner ec-account-banner">
    <div class="ec-banner-inner">
        <h1>My <span>Address</span></h1>
        <p>Set and update your default billing and shipping address for faster checkout.</p>
    </div>
</section>

<div class="ec-account-grid">
    @include('shop.partials.account-sidebar')

    <div class="ec-account-main">
        <section class="ec-modern-card ec-account-settings">
            <div class="ec-card-heading">
                <h2>{{ $hasAddress ? 'Update Address' : 'Set Address' }}</h2>
                <a href="{{ route('shop.profile') }}">← Back to Profile</a>
            </div>
            <p class="ec-settings-info">Your saved address is used as your default billing address and pre-filled for shipping at checkout. You can still enter a separate shipping address during checkout if needed.</p>

            <form method="POST" action="{{ route('shop.profile.address.update') }}" class="ec-shop-form" id="ecAddressForm">
                @csrf
                @method('PATCH')

                <div class="ec-settings-group ec-settings-group--first">
                    <h3 class="ec-settings-section-title">Street Address</h3>
                    <div class="ec-field">
                        <label for="addrLine1">Address line 1</label>
                        <input id="addrLine1" type="text" class="ec-input @error('address') is-invalid @enderror" name="address" value="{{ $address }}" placeholder="House number and street name" autocomplete="address-line1" required>
                        @error('address')<small class="ec-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="ec-field">
                        <label for="addrLine2">Address line 2 (street / suite / apt)</label>
                        <input id="addrLine2" type="text" class="ec-input @error('street') is-invalid @enderror" name="street" value="{{ $street }}" placeholder="Apartment, suite, unit, building (optional)" autocomplete="address-line2">
                        @error('street')<small class="ec-field-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="ec-settings-group">
                    <h3 class="ec-settings-section-title">Location &amp; Contact</h3>
                    <div class="ec-fieldset">
                        <div class="ec-field">
                            <label for="addrCity">City</label>
                            <input id="addrCity" type="text" class="ec-input @error('city') is-invalid @enderror" name="city" value="{{ $city }}" autocomplete="address-level2" required>
                            @error('city')<small class="ec-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ec-field">
                            <label for="addrState">State / Province</label>
                            <input id="addrState" type="text" class="ec-input @error('state') is-invalid @enderror" name="state" value="{{ $state }}" autocomplete="address-level1" required>
                            @error('state')<small class="ec-field-error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="ec-fieldset">
                        <div class="ec-field">
                            <label for="addrPostal">Postal / ZIP code</label>
                            <input id="addrPostal" type="text" class="ec-input @error('postal_code') is-invalid @enderror" name="postal_code" value="{{ $postalCode }}" autocomplete="postal-code" required>
                            @error('postal_code')<small class="ec-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ec-field">
                            <label for="addrPhone">Phone number</label>
                            <input id="addrPhone" type="tel" class="ec-input @error('phone_number') is-invalid @enderror" name="phone_number" value="{{ $phone }}" placeholder="+1 (555) 000-0000" autocomplete="tel" required>
                            @error('phone_number')<small class="ec-field-error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    @if(!empty($countriesList))
                        <div class="ec-field">
                            <label for="addrCountry">Country / Region</label>
                            <select id="addrCountry" class="ec-select @error('country_id') is-invalid @enderror" name="country_id" autocomplete="country-name">
                                <option value="">-- Choose Country / Region --</option>
                                @foreach($countriesList as $country)
                                    @php
                                        $cId = data_get($country, 'id');
                                        $cName = data_get($country, 'name', data_get($country, 'country_name', ''));
                                        $cCode = data_get($country, 'code', '');
                                        $cFlag = data_get($country, 'flag', '');
                                    @endphp
                                    <option value="{{ $cId }}" @selected((string) $countryId === (string) $cId)>
                                        {{ trim(($cFlag ? $cFlag . ' ' : '') . $cName . ($cCode ? ' (' . $cCode . ')' : '')) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country_id')<small class="ec-field-error">{{ $message }}</small>@enderror
                        </div>
                    @endif
                </div>

                <div class="ec-settings-actions">
                    <button type="submit" class="ec-btn ec-proceed">{{ $hasAddress ? 'Save Address Changes' : 'Save Address' }} <span class="ec-arrow" aria-hidden="true">→</span></button>
                    <a href="{{ route('shop.profile') }}" class="ec-outline-action ec-settings-cancel">Cancel</a>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
