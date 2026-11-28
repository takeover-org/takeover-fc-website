<x-mail::message>
# New {{ strtolower($enquiry->type) }} enquiry

**{{ $enquiry->name }}** wrote in through the website. Reply to this email to answer them directly.

<x-mail::table>
| | |
|:--|:--|
| Name | {{ $enquiry->name }} |
| Email | {{ $enquiry->email }} |
@if ($enquiry->phone)
| Phone | {{ $enquiry->phone }} |
@endif
@if ($enquiry->organisation)
| Organisation | {{ $enquiry->organisation }} |
@endif
| Type | {{ $enquiry->type }} |
| Received | {{ $enquiry->created_at->setTimezone('Africa/Kampala')->format('j M Y, H:i') }} |
</x-mail::table>

<x-mail::panel>
{{ $enquiry->message }}
</x-mail::panel>

<x-mail::button :url="url('/admin/enquiries/'.$enquiry->id)" color="success">
Open in the admin panel
</x-mail::button>

Takeover Creatives FC website
</x-mail::message>
