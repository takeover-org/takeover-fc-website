<x-mail::message>
# Thanks, {{ $firstName }}. We've got it.

Your {{ strtolower($enquiry->type) }} enquiry has reached the club. Someone from Takeover Creatives FC will reply, usually within two working days.

If anything is urgent, reply to this email and it will come straight to us.

<x-mail::panel>
{{ $enquiry->message }}
</x-mail::panel>

Football with purpose,<br>
Takeover Creatives FC · Kampala

<small>You are receiving this because you sent a message through fc.takeovercreatives.com. We use your details only to answer it.</small>
</x-mail::message>
