@component('mail::message')
# Welcome {{ $user->name }}!

Thank you for registering on our platform.

Your account has been created successfully. You can now place orders, track your purchases and manage your profile.

@component('mail::button', ['url' => url('/dashboard')])
Access Your Account
@endcomponent

If you have any questions, feel free to contact our support team.

Thanks,<br>
{{ config('app.name') }}
@endcomponent