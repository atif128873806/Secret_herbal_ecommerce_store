@extends('admin.layout')

@section('title', 'Store settings')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Store settings</h1>
            <p class="admin-muted">Control delivery charges, store contact details, and order notifications.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($alertEmailMissing)
        <div class="admin-flash admin-flash-warning" role="status">No new-order alert email is set, so new orders are not emailed to you. Add one below.</div>
    @endif

    <form class="admin-settings-form" action="{{ route('admin.settings.update') }}" method="post">
        @csrf
        @method('PUT')

        <div class="admin-grid-two">
            <section class="admin-card">
                <div class="admin-card-head"><h2>Delivery charges</h2></div>
                <div class="admin-form">
                    <div class="admin-field">
                        <label for="delivery_fee">Delivery fee (PKR)</label>
                        <input id="delivery_fee" name="delivery_fee" type="number" min="0" step="1" value="{{ old('delivery_fee', $deliveryFee) }}" required>
                        <p class="admin-hint">Applies dynamically to new orders at checkout. Set 0 for free delivery. Existing orders keep the fee they were placed with.</p>
                    </div>
                    <div class="admin-field">
                        <label for="free_delivery_threshold">Free delivery from subtotal (PKR)</label>
                        <input id="free_delivery_threshold" name="free_delivery_threshold" type="number" min="0" step="1" value="{{ old('free_delivery_threshold', $freeDeliveryThreshold) }}">
                        <p class="admin-hint">Orders with a product subtotal at or above this amount get free delivery. Set 0 to disable.</p>
                    </div>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><h2>Order notifications</h2></div>
                <div class="admin-form">
                    <div class="admin-field">
                        <label for="admin_notification_email">New-order alert email</label>
                        <input id="admin_notification_email" name="admin_notification_email" type="email" value="{{ old('admin_notification_email', $adminNotificationEmail) }}" maxlength="150" placeholder="Your orders inbox">
                        <p class="admin-hint">Receives an email for every new order. If blank, a real mail address configured on the server is used; without one, no alert is sent. Customer updates are sent only when the order has an email address.</p>
                    </div>
                    <dl class="admin-detail-list">
                        <div><dt>Mail driver</dt><dd>{{ config('mail.default') }} — configure SMTP in <code>.env</code> for live delivery</dd></div>
                        <div><dt>Customer emails</dt><dd>Order confirmation plus confirmation, dispatch, delivery, failure, cancellation, and paid updates</dd></div>
                    </dl>
                </div>
            </section>
        </div>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Stock</h2></div>
            <div class="admin-form">
                <div class="admin-field">
                    <label for="low_stock_threshold">Low stock threshold</label>
                    <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" step="1" value="{{ old('low_stock_threshold', $lowStockThreshold) }}">
                    <p class="admin-hint">Products with tracked stock at or below this number are flagged as low. Default 5.</p>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Store contact &amp; policy details</h2></div>
            <p class="admin-hint">These details appear on the Contact page, footer, policy pages, order emails, and the optional WhatsApp help button. Leave a field blank to hide it.</p>
            <div class="admin-form admin-form-grid">
                <div class="admin-field">
                    <label for="store_contact_email">Public contact email</label>
                    <input id="store_contact_email" name="store_contact_email" type="email" value="{{ old('store_contact_email', $contact['email']) }}" maxlength="150">
                </div>
                <div class="admin-field">
                    <label for="store_phone">Phone number</label>
                    <input id="store_phone" name="store_phone" type="text" value="{{ old('store_phone', $contact['phone']) }}" maxlength="40">
                </div>
                <div class="admin-field">
                    <label for="store_whatsapp">WhatsApp number</label>
                    <input id="store_whatsapp" name="store_whatsapp" type="text" value="{{ old('store_whatsapp', $contact['whatsapp']) }}" maxlength="40" placeholder="e.g. 923001234567">
                    <p class="admin-hint">Include the country code. Also enables WhatsApp help links on the site.</p>
                </div>
                <div class="admin-field">
                    <label for="store_hours">Support hours</label>
                    <input id="store_hours" name="store_hours" type="text" value="{{ old('store_hours', $contact['hours']) }}" maxlength="200" placeholder="e.g. Mon–Sat, 10am–7pm">
                </div>
                <div class="admin-field admin-field-wide">
                    <label for="store_address">Business address</label>
                    <textarea id="store_address" name="store_address" rows="2" maxlength="300">{{ old('store_address', $contact['address']) }}</textarea>
                </div>
                <div class="admin-field admin-field-wide">
                    <label for="delivery_areas">Delivery areas</label>
                    <textarea id="delivery_areas" name="delivery_areas" rows="2" maxlength="500" placeholder="Cities or areas you deliver to">{{ old('delivery_areas', $contact['delivery_areas']) }}</textarea>
                    <p class="admin-hint">Shown on the Shipping &amp; Delivery page.</p>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Our story page</h2></div>
            <div class="admin-form">
                <div class="admin-field">
                    <label for="story_note">Letter from Shazia Saeed</label>
                    <textarea id="story_note" name="story_note" rows="8" maxlength="3000" aria-describedby="story-note-hint">{{ old('story_note', $storyNote) }}</textarea>
                    <p class="admin-hint" id="story-note-hint">Shown as a signed letter on the <a class="admin-link" href="{{ route('pages.story') }}">Our story page</a>. Leave an empty line between paragraphs. If it is blank, the letter is hidden once the sample products are gone.</p>
                </div>
            </div>
        </section>

        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Save settings</button>
        </div>
    </form>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Store rules</h2></div>
        <dl class="admin-detail-list">
            <div><dt>Payment method</dt><dd>Cash on Delivery only (no online gateway)</dd></div>
            <div><dt>Checkout</dt><dd>Guest checkout and customer accounts both supported</dd></div>
            <div><dt>Inventory</dt><dd>Optional stock quantity per product; blank means not tracked</dd></div>
            <div><dt>Reporting timezone</dt><dd>{{ $timezone }} — used for “today's” sales and deliveries</dd></div>
            <div><dt>Admin accounts</dt><dd>Single admin account</dd></div>
        </dl>
    </section>
@endsection
