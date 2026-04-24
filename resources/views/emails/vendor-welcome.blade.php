<x-mail::message>
# Welcome to Losode, {{ $vendor->name }}!

Thank you for registering as a vendor on our platform.

Your account has been created successfully. You can now:
- Create and manage your products
- Receive order notifications
- Track your sales and revenue
- View generated invoices

<x-mail::button :url="config('app.frontend_url')">
Access Vendor Dashboard
</x-mail::button>

If you have any questions, feel free to contact our support team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>