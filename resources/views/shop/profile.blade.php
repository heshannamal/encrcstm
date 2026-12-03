@extends('shop.layout')
@section('shop-title','My Account')
@section('shop-content')
@php
 $c=is_array($customer ?? null)?$customer:[];
 $u=is_array($user ?? null)?$user:[];
 $countriesList=is_array($countries ?? null)?$countries:[];
 $languageList=is_array($languages ?? null) && !empty($languages)
  ? $languages
  : ['English (US)','English (UK)','Spanish','French','German','Japanese','Chinese'];

 $savedFirst=(string)data_get($c,'first_name',data_get($c,'f_name',data_get($u,'first_name',data_get($u,'f_name',''))));
 $savedLast=(string)data_get($c,'last_name',data_get($c,'l_name',data_get($u,'last_name',data_get($u,'l_name',''))));
 $savedEmail=(string)data_get($c,'email',data_get($c,'user_detail.email',data_get($u,'email','')));
 $savedPhone=(string)data_get($c,'phone_number',data_get($c,'phone',data_get($u,'phone_number','')));
 $savedDob=(string)data_get($c,'date_of_birth','');
 $dobFormatted=(string)data_get($c,'dob_formatted','');
 $age=data_get($c,'age');
 $savedCountryId=data_get($c,'country_id','');
 $countryName=(string)data_get($c,'country_name',data_get($c,'country',''));
 $countryCode=(string)data_get($c,'country_code','');
 $countryFlag=(string)data_get($c,'country_flag','');
 $savedLanguage=(string)data_get($c,'preferred_language','English (US)');
 $avatarUrl=(string)data_get($c,'avatar_url','');
 $isSocial=(bool)data_get($c,'is_social',false);
 $memberSince=(string)data_get($c,'created_at_formatted','');

 $first=old('first_name',old('f_name',$savedFirst));
 $last=old('last_name',old('l_name',$savedLast));
 $email=old('email',$savedEmail);
 $phone=old('phone_number',$savedPhone);
 $dob=old('date_of_birth',$savedDob);
 $countryId=old('country_id',$savedCountryId);
 $language=old('preferred_language',$savedLanguage);

 $initial=mb_strtoupper(mb_substr(trim($savedFirst)!==''?$savedFirst:'E',0,1));
 $maxDob=now()->subDay()->format('Y-m-d');
 $settings=request('tab')==='settings';

 $countryDisplay=trim(implode(' ',array_filter([
  $countryFlag,
  $countryName,
  $countryCode!==''?'('.$countryCode.')':'',
 ])));

 $dobDisplay=$dobFormatted!==''
  ? ($dobFormatted.($age!==null?' · Age '.$age:''))
  : '';

 $stats=[
  'Total Orders'=>data_get($summary,'totalOrders',data_get($summary,'TotalOrders',data_get($summary,'total_orders',0))),
  'In Packing'=>data_get($summary,'inPacking',data_get($summary,'InPacking',data_get($summary,'in_packing',0))),
  'Delivered'=>data_get($summary,'delivered',data_get($summary,'Delivered',0)),
  'Refunds'=>data_get($summary,'refundAndCancel',data_get($summary,'RefundAndCancel',data_get($summary,'refund_and_cancel',0))),
 ];
@endphp
<section class="ec-shop-banner ec-account-banner"><div class="ec-banner-inner"><h1>My <span>Account</span></h1><p>Manage your profile, personal details, saved addresses and orders in one place.</p></div></section>
<div class="ec-account-grid">
 @include('shop.partials.account-sidebar')
 <div class="ec-account-main">
  <section class="ec-modern-card ec-account-intro">
   <div class="ec-account-avatar" id="ecIntroAvatar">
    @if($avatarUrl !== '')
     <img src="{{ $avatarUrl }}" alt="{{ trim($savedFirst.' '.$savedLast) ?: 'Encore Customer' }}" class="ec-account-avatar-img" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
     <span class="ec-account-avatar-fallback" hidden>{{ $initial }}</span>
    @else
     <span class="ec-account-avatar-fallback">{{ $initial }}</span>
    @endif
   </div>
   <div class="ec-account-intro-details">
    <h2>{{ trim($savedFirst.' '.$savedLast) ?: 'Encore Customer' }}</h2>
    <p>{{ $savedEmail }}</p>
    <div class="ec-account-intro-badges">
     <span>Customer Account</span>
     @if($memberSince !== '')
      <span>Member since {{ $memberSince }}</span>
     @endif
    </div>
   </div>
   <div class="ec-account-intro-art" aria-hidden="true"></div>
  </section>
  @if($settings)
   <section class="ec-modern-card ec-account-settings">
    <div class="ec-card-heading"><h2>Account Settings</h2><a href="{{ route('shop.profile') }}">← Back to Profile</a></div>
    <p class="ec-settings-info">Update your personal details, regional preferences, and contact information associated with your Encore customer account. Your saved billing and shipping addresses remain visible on the Profile page.</p>
    <form method="POST" action="{{ route('shop.profile.update') }}" enctype="multipart/form-data" class="ec-shop-form" id="ecProfileSettingsForm" data-original-email="{{ $savedEmail }}">
     @csrf
     @method('PATCH')

     <div class="ec-settings-avatar-row">
      <div class="ec-settings-avatar-preview" id="ecSettingsAvatarPreview">
       @if($avatarUrl !== '')
        <img src="{{ $avatarUrl }}" alt="Profile photo preview" class="ec-account-avatar-img" id="ecSettingsAvatarImg" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
        <span class="ec-account-avatar-fallback" id="ecSettingsAvatarInitial" hidden>{{ $initial }}</span>
       @else
        <img src="" alt="Profile photo preview" class="ec-account-avatar-img" id="ecSettingsAvatarImg" hidden>
        <span class="ec-account-avatar-fallback" id="ecSettingsAvatarInitial">{{ $initial }}</span>
       @endif
      </div>
      <div class="ec-settings-avatar-meta">
       <strong>Profile photo</strong>
       <span id="ecSettingsAvatarFileName">JPG, PNG, GIF or SVG up to 2 MB.</span>
       @error('profile_pic')<small class="ec-field-error">{{ $message }}</small>@enderror
      </div>
      <label for="settingAvatar" class="ec-edit-btn ec-avatar-upload-btn">Choose Photo</label>
      <input id="settingAvatar" type="file" name="profile_pic" accept="image/jpeg,image/png,image/jpg,image/gif,image/svg+xml" class="ec-visually-hidden">
     </div>

     <div class="ec-settings-group">
      <h3 class="ec-settings-section-title">Personal Information</h3>
      <div class="ec-fieldset">
       <div class="ec-field">
        <label for="settingFirst">First name</label>
        <input id="settingFirst" class="ec-input @error('first_name') is-invalid @enderror" name="first_name" value="{{ $first }}" autocomplete="given-name" required>
        @error('first_name')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
       <div class="ec-field">
        <label for="settingLast">Last name</label>
        <input id="settingLast" class="ec-input @error('last_name') is-invalid @enderror" name="last_name" value="{{ $last }}" autocomplete="family-name">
        @error('last_name')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
      </div>
      <div class="ec-fieldset">
       <div class="ec-field">
        <label for="settingDob">Date of birth</label>
        <input id="settingDob" type="date" class="ec-input @error('date_of_birth') is-invalid @enderror" name="date_of_birth" value="{{ $dob }}" max="{{ $maxDob }}" autocomplete="bday">
        @if($age !== null)<small>Current age: {{ $age }} years</small>@else<small>Your birthday (optional).</small>@endif
        @error('date_of_birth')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
       <div class="ec-field">
        <label for="settingLanguage">Preferred language</label>
        <select id="settingLanguage" class="ec-select @error('preferred_language') is-invalid @enderror" name="preferred_language">
         @foreach($languageList as $langOption)
          <option value="{{ $langOption }}" @selected((string)$language === (string)$langOption)>{{ $langOption }}</option>
         @endforeach
        </select>
        @error('preferred_language')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
      </div>
      <div class="ec-field">
       <label for="settingCountry">Country / Region</label>
       <select id="settingCountry" class="ec-select @error('country_id') is-invalid @enderror" name="country_id" autocomplete="country-name">
        <option value="">-- Choose Country / Region --</option>
        @foreach($countriesList as $country)
         @php
          $cId = data_get($country, 'id');
          $cName = data_get($country, 'name', data_get($country, 'country_name', ''));
          $cCode = data_get($country, 'code', '');
          $cFlag = data_get($country, 'flag', '');
         @endphp
         <option value="{{ $cId }}" @selected((string)$countryId === (string)$cId)>
          {{ trim(($cFlag ? $cFlag.' ' : '').$cName.($cCode ? ' ('.$cCode.')' : '')) }}
         </option>
        @endforeach
       </select>
       @error('country_id')<small class="ec-field-error">{{ $message }}</small>@enderror
      </div>
     </div>

     <div class="ec-settings-group">
      <h3 class="ec-settings-section-title">Contact Details</h3>
      <div class="ec-fieldset">
       <div class="ec-field">
        <label for="settingEmail">Email address</label>
        <input id="settingEmail" type="email" class="ec-input @error('email') is-invalid @enderror" name="email" value="{{ $email }}" autocomplete="email" required aria-describedby="emailHelp" @if($isSocial) readonly @endif>
        <small id="emailHelp">
         @if($isSocial)
          Your email address cannot be changed for social login accounts.
         @else
          Changing your email address will also update your sign-in credentials.
         @endif
        </small>
        @error('email')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
       <div class="ec-field">
        <label for="settingPhone">Phone number</label>
        <input id="settingPhone" type="tel" class="ec-input @error('phone_number') is-invalid @enderror" name="phone_number" value="{{ $phone }}" autocomplete="tel" placeholder="+1 (555) 000-0000">
        @error('phone_number')<small class="ec-field-error">{{ $message }}</small>@enderror
       </div>
      </div>
     </div>

     <div class="ec-settings-actions">
      <button type="submit" class="ec-btn ec-proceed">Save Account Details <span class="ec-arrow" aria-hidden="true">→</span></button>
      <a href="{{ route('shop.profile') }}" class="ec-outline-action ec-settings-cancel">Cancel</a>
     </div>
    </form>
   </section>

   <dialog id="ecEmailConfirmDialog" class="ec-clear-dialog" aria-labelledby="ecEmailConfirmTitle">
    <button type="button" class="ec-clear-close" id="ecEmailConfirmClose" aria-label="Close dialog">&times;</button>
    <h2 id="ecEmailConfirmTitle">Change email address?</h2>
    <p>Updating your email address will also change your Encore sign-in credentials. Are you sure you want to continue?</p>
    <div class="ec-clear-actions">
     <button type="button" class="ec-outline-action" id="ecEmailConfirmCancel">Cancel</button>
     <button type="button" class="ec-btn ec-proceed" id="ecEmailConfirmProceed">Yes, Continue</button>
    </div>
   </dialog>

   <script>
   (function(){
    const form=document.getElementById('ecProfileSettingsForm');
    if(!form)return;

    const avatarInput=document.getElementById('settingAvatar');
    const avatarImg=document.getElementById('ecSettingsAvatarImg');
    const avatarInitial=document.getElementById('ecSettingsAvatarInitial');
    const avatarFileName=document.getElementById('ecSettingsAvatarFileName');
    let previewObjectUrl=null;

    if(avatarInput){
     avatarInput.addEventListener('change',function(){
      const file=avatarInput.files && avatarInput.files[0];
      if(!file)return;
      if(file.size>2*1024*1024){
       if(window.EncoreToast)window.EncoreToast('Profile photo must be 2 MB or smaller.','error');
       avatarInput.value='';
       return;
      }
      if(previewObjectUrl){URL.revokeObjectURL(previewObjectUrl);}
      previewObjectUrl=URL.createObjectURL(file);
      if(avatarImg){
       avatarImg.src=previewObjectUrl;
       avatarImg.hidden=false;
      }
      if(avatarInitial){avatarInitial.hidden=true;}
      if(avatarFileName){avatarFileName.textContent='Selected: '+file.name;}
     });
    }

    const emailInput=document.getElementById('settingEmail');
    const dialog=document.getElementById('ecEmailConfirmDialog');
    const cancelBtn=document.getElementById('ecEmailConfirmCancel');
    const closeBtn=document.getElementById('ecEmailConfirmClose');
    const proceedBtn=document.getElementById('ecEmailConfirmProceed');
    const originalEmail=(form.dataset.originalEmail||'').trim().toLowerCase();
    let emailConfirmed=false;

    function closeEmailDialog(restore){
     if(restore && emailInput && originalEmail){
      emailInput.value=form.dataset.originalEmail||'';
     }
     if(dialog){
      if(typeof dialog.close==='function')dialog.close();
      else dialog.removeAttribute('open');
     }
    }

    form.addEventListener('submit',function(event){
     if(!form.checkValidity()||emailConfirmed||!emailInput||emailInput.readOnly)return;
     const nextEmail=(emailInput.value||'').trim().toLowerCase();
     if(originalEmail!=='' && nextEmail!=='' && nextEmail!==originalEmail){
      event.preventDefault();
      event.stopImmediatePropagation();
      if(window.EncoreLoading)window.EncoreLoading.hide();
      if(dialog){
       if(typeof dialog.showModal==='function')dialog.showModal();
       else dialog.setAttribute('open','open');
      }
     }
    });

    if(cancelBtn)cancelBtn.addEventListener('click',function(){closeEmailDialog(true);});
    if(closeBtn)closeBtn.addEventListener('click',function(){closeEmailDialog(false);});
    if(dialog){
     dialog.addEventListener('click',function(event){
      if(event.target===dialog)closeEmailDialog(false);
     });
    }
    if(proceedBtn){
     proceedBtn.addEventListener('click',function(){
      emailConfirmed=true;
      closeEmailDialog(false);
      if(window.EncoreLoading)window.EncoreLoading.show('Saving profile');
      form.submit();
     });
    }
   })();
   </script>
  @else
   <div class="ec-account-columns">
    <section class="ec-modern-card ec-personal-panel">
     <div class="ec-card-heading"><h2>Personal Details</h2><a class="ec-edit-btn" href="{{ route('shop.profile', ['tab'=>'settings']) }}">✎ Edit</a></div>
     <div class="ec-profile-details">
      <div><span>First name</span><strong>{{ $savedFirst ?: 'Not provided' }}</strong></div>
      <div><span>Last name</span><strong>{{ $savedLast ?: 'Not provided' }}</strong></div>
      <div><span>Date of birth</span><strong>{{ $dobDisplay ?: 'Not provided' }}</strong></div>
      <div><span>Country / Region</span><strong>{{ $countryDisplay ?: 'Not provided' }}</strong></div>
      <div><span>Preferred language</span><strong>{{ $savedLanguage ?: 'Not provided' }}</strong></div>
      <div><span>Phone</span><strong>{{ $savedPhone ?: 'Not provided' }}</strong></div>
      <div class="ec-profile-detail-full"><span>Email address</span><strong>{{ $savedEmail ?: 'Not provided' }}</strong></div>
     </div>
    </section>
    <section class="ec-modern-card ec-account-overview">
     <h2>Account Overview</h2><div class="ec-stats-grid">@foreach($stats as $label=>$value)<div><strong>{{ is_numeric($value)?$value:0 }}</strong><span>{{ $label }}</span></div>@endforeach</div>
     <a class="ec-btn ec-proceed" href="{{ route('shop.orders') }}">View Order History <span class="ec-arrow" aria-hidden="true">→</span></a>
    </section>
   </div>
   <div class="ec-account-columns ec-address-row">
    <section class="ec-modern-card ec-account-address">
     <div class="ec-card-heading"><h2>Shipping Address</h2><a class="ec-edit-btn" href="{{ route('shop.profile.address') }}">✎ Edit</a></div>
     @if(filled(data_get($c,'shipping_address')) && (int)data_get($c,'is_shipping_address_available',0)===1)
      <strong>{{ trim((string)data_get($c,'shipping_first_name','').' '.(string)data_get($c,'shipping_last_name','')) ?: trim($savedFirst.' '.$savedLast) }}</strong>
      <p>{{ data_get($c,'shipping_address') }} {{ data_get($c,'shipping_street') }}</p>
      <p>{{ data_get($c,'shipping_city') }}, {{ data_get($c,'shipping_state') }} {{ data_get($c,'shipping_postal_code') }}</p>
      <p>{{ data_get($c,'shipping_country') }}</p><span class="ec-address-tag">Default Shipping</span>
     @elseif(filled(data_get($c,'address')))
      <strong>{{ trim($savedFirst.' '.$savedLast) }}</strong>
      <p>{{ data_get($c,'address') }} {{ data_get($c,'street') }}</p><p>{{ data_get($c,'city') }}, {{ data_get($c,'state') }} {{ data_get($c,'postal_code') }}</p>@if($countryName !== '')<p>{{ $countryName }}</p>@endif<span class="ec-address-tag">Shipping uses your billing address unless you specify otherwise at checkout.</span>
     @else<p>No shipping address saved yet. <a href="{{ route('shop.profile.address') }}">Set your address</a> or add one during checkout.</p>@endif
    </section>
    <section class="ec-modern-card ec-account-address">
     <div class="ec-card-heading"><h2>Billing Address</h2><a class="ec-edit-btn" href="{{ route('shop.profile.address') }}">✎ Edit</a></div>
     @if(filled(data_get($c,'address')))
      <strong>{{ trim($savedFirst.' '.$savedLast) }}</strong>
      <p>{{ data_get($c,'address') }} {{ data_get($c,'street') }}</p>
      <p>{{ data_get($c,'city') }}, {{ data_get($c,'state') }} {{ data_get($c,'postal_code') }}</p>
      @if($countryName !== '')<p>{{ $countryName }}</p>@endif<span class="ec-address-tag">Default Billing</span>
     @else<p>No billing address saved yet. <a href="{{ route('shop.profile.address') }}">Set your address</a> or add one during checkout.</p>@endif
    </section>
   </div>
  @endif
 </div>
</div>
@endsection
