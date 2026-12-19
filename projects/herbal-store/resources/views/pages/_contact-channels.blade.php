@if ($contact['email'] || $contact['phone'] || $contact['whatsapp'] || $contact['address'] || $contact['hours'])
    <ul class="contact-list">
        @if ($contact['email'])
            <li><span>Email</span><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>
        @endif
        @if ($contact['phone'])
            <li><span>Phone</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></li>
        @endif
        @if ($contact['whatsapp'])
            <li><span>WhatsApp</span><a href="{{ $whatsappUrl ?? '#' }}" target="_blank" rel="noopener">{{ $contact['whatsapp'] }}</a></li>
        @endif
        @if ($contact['address'])
            <li><span>Address</span><p>{{ $contact['address'] }}</p></li>
        @endif
        @if ($contact['hours'])
            <li><span>Hours</span><p>{{ $contact['hours'] }}</p></li>
        @endif
    </ul>
    @if ($whatsappUrl)
        <a class="button button-primary" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Chat with us on WhatsApp</a>
    @endif
@else
    <p class="page-note">Contact details are being finalised and will be published here before launch. In the meantime, you can use the <a href="{{ route('pages.faq') }}">FAQ</a> for common ordering questions.</p>
@endif
