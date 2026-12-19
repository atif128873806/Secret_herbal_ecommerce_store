@extends('layouts.storefront')

@section('title', 'Privacy policy')
@section('meta_description', 'How Secret Herbals collects, uses, and protects the information you share when you shop or use the skin analysis quiz.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Policies</p>
            <h1>Privacy policy</h1>
            <p>We only collect the information we need to take and deliver your order and run your account.</p>
        </div>

        <article class="legal-card legal-prose">
            <h2>Information we collect</h2>
            <ul>
                <li><strong>Order details:</strong> your name, phone number, optional email address, delivery address, city, order notes, products ordered, and order totals.</li>
                <li><strong>Account details:</strong> if you create a customer account, your name, email address, and a securely hashed password.</li>
                <li><strong>Quiz answers:</strong> the answers you submit in the skin analysis quiz and the recommended categories shown to you. If you are signed in, the submission is linked to your account.</li>
                <li><strong>Technical information:</strong> cookies and session data needed to keep your cart, sign-in state, and security protections working.</li>
            </ul>
            <p>We do not collect card details or online payment information because all orders are Cash on Delivery.</p>

            <h2>How we use your information</h2>
            <ul>
                <li>To create, confirm, pack, deliver, and support your orders.</li>
                <li>To contact you about your order by phone, WhatsApp, or email.</li>
                <li>To send order confirmation and status update emails when you provide an email address.</li>
                <li>To show your order history when you sign in to your account.</li>
                <li>To generate product recommendations from your quiz answers.</li>
                <li>To protect the website against abuse, fraud, and excessive automated requests.</li>
            </ul>

            <h2>Sharing your information</h2>
            <p>We share delivery details with the courier or rider fulfilling your order. We may use service providers for hosting, email delivery, and messaging, acting on our behalf. We do not sell your personal information.</p>

            <h2>Cookies and sessions</h2>
            <p>We use session cookies to keep your shopping cart, remember your sign-in, and protect forms from cross-site request forgery. If you request a password reset, a temporary security token is stored on the server until it expires or is used.</p>

            <h2>Data retention</h2>
            <p>We keep order records as needed to operate the store, handle returns, and meet applicable accounting and legal obligations. Account information is kept while your account is active. You can ask us to correct or delete personal information where we are not required to keep it.</p>

            <h2>Security</h2>
            <p>Passwords are stored in hashed form, forms are CSRF-protected, and login attempts are rate limited. No system can guarantee complete security, so please use a strong, unique password for your account and keep your sign-in details private.</p>

            <h2>Your choices</h2>
            <p>You can update your delivery details at checkout, ask us to correct account or order information, or request deletion of information we do not need to retain. Contact us using the details on the <a href="{{ route('pages.contact') }}">Contact page</a>.</p>

            <h2>Changes to this policy</h2>
            <p>We may update this policy as the store grows. The current version will always be available on this page.</p>

            <h2>Contact</h2>
            <p>For privacy questions, visit the <a href="{{ route('pages.contact') }}">Contact page</a>.</p>
        </article>
    </section>
@endsection
