@extends('admin.layout')

@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.products.index') }}">← Back to products</a></p>
            <h1>{{ $product->exists ? 'Edit product' : 'Add product' }}</h1>
            <p class="admin-muted">{{ $product->exists ? 'Update product details, images, and storefront visibility.' : 'Create a new product with a primary image and optional gallery.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="admin-form admin-form-wide" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <section class="admin-card">
            <div class="admin-card-head"><h2>Product details</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="name">Product name <span aria-hidden="true">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required maxlength="150">
                </div>
                <div class="admin-field">
                    <label for="slug">Slug</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $product->slug) }}" maxlength="180" placeholder="Generated from name if left blank">
                    <p class="admin-hint">Used in the product URL. Duplicate slugs get a number suffix.</p>
                </div>
                <div class="admin-field">
                    <label for="category_id">Category <span aria-hidden="true">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-field">
                    <label for="concern">Concern / label</label>
                    <input id="concern" name="concern" type="text" value="{{ old('concern', $product->concern) }}" maxlength="120" placeholder="e.g. Dry skin, Hair fall">
                </div>
                <div class="admin-field">
                    <label for="price">Price (PKR) <span aria-hidden="true">*</span></label>
                    <input id="price" name="price" type="number" min="0" step="1" value="{{ old('price', $product->price) }}" required>
                </div>
                <div class="admin-field">
                    <label for="compare_at_price">Compare-at price (PKR)</label>
                    <input id="compare_at_price" name="compare_at_price" type="number" min="0" step="1" value="{{ old('compare_at_price', $product->compare_at_price) }}">
                    <p class="admin-hint">Optional. Must be higher than the selling price.</p>
                </div>
                <div class="admin-field">
                    <label for="stock_quantity">Stock quantity</label>
                    <input id="stock_quantity" name="stock_quantity" type="number" min="0" step="1" value="{{ old('stock_quantity', $product->stock_quantity) }}" aria-describedby="stock-hint" @error('stock_quantity') aria-invalid="true" @enderror>
                    <p class="admin-hint" id="stock-hint">Leave blank to sell without tracking stock. 0 shows the product as out of stock.</p>
                    @if ($product->exists)
                        <input type="hidden" name="stock_loaded" value="{{ old('stock_loaded', $product->stock_quantity) }}">
                    @endif
                </div>
                <div class="admin-field">
                    <label for="size">Size</label>
                    <input id="size" name="size" type="text" value="{{ old('size', $product->size) }}" maxlength="60" placeholder="e.g. 30 ml, 100 g, Pack of 2">
                </div>
                <div class="admin-field admin-field-full">
                    <label for="description">Description <span aria-hidden="true">*</span></label>
                    <textarea id="description" name="description" rows="6" required maxlength="5000">{{ old('description', $product->description) }}</textarea>
                </div>
                <div class="admin-field admin-field-full">
                    <label for="how_to_use">How to use</label>
                    <textarea id="how_to_use" name="how_to_use" rows="4" maxlength="2000" aria-describedby="how-to-use-hint">{{ old('how_to_use', $product->how_to_use) }}</textarea>
                    <p class="admin-hint" id="how-to-use-hint">Write one step per line, as printed on the label. The steps are numbered for you. Leave blank to hide this section.</p>
                </div>
                <div class="admin-field admin-field-full">
                    <label for="full_ingredients">Full ingredient list</label>
                    <textarea id="full_ingredients" name="full_ingredients" rows="4" maxlength="5000" aria-describedby="full-ingredients-hint">{{ old('full_ingredients', $product->full_ingredients) }}</textarea>
                    <p class="admin-hint" id="full-ingredients-hint">Copy it exactly from the label. Leave blank to hide it.</p>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Visibility &amp; ordering</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $product->sort_order ?? 0) }}">
                </div>
                <div class="admin-checkbox-stack">
                    <input type="hidden" name="is_active" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active — visible on storefront</label>
                    <input type="hidden" name="is_featured" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> Featured — highlighted on home/catalog</label>
                    <input type="hidden" name="is_demo" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_demo" value="1" @checked(old('is_demo', $product->is_demo))> Demo content — sample data label</label>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Images</h2></div>
            <div class="admin-image-upload">
                <div class="admin-field">
                    <label for="image">Primary image {{ $product->exists ? '' : '*' }}</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @if (! $product->exists) required @endif>
                    <p class="admin-hint">JPG, PNG, or WebP, up to {{ \App\Support\UploadLimit::label() }} per image. {{ $product->exists ? 'Upload a new file to replace the current primary image.' : 'Required for new products.' }}</p>
                    @if ($product->image_path)
                        <div class="admin-current-image">
                            <img src="{{ $product->imageUrl() }}" alt="Current primary image for {{ $product->name }}" width="120" height="120">
                            <span>Current primary image</span>
                        </div>
                    @endif
                </div>
                <div class="admin-field">
                    <label for="gallery_files">Gallery images</label>
                    <input id="gallery_files" name="gallery_files[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                    <p class="admin-hint">Optional. Select up to 8 images at a time, {{ \App\Support\UploadLimit::label() }} per image. All files in one save must together stay under the server's {{ ini_get('post_max_size') }} limit.</p>
                </div>
            </div>
        </section>

        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">{{ $product->exists ? 'Save product' : 'Create product' }}</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.products.index') }}">Cancel</a>
        </div>
    </form>

    @if ($product->exists && $product->images->isNotEmpty())
        <section class="admin-card">
            <div class="admin-card-head"><h2>Existing gallery</h2></div>
            <ul class="admin-gallery-list">
                @foreach ($product->images as $galleryImage)
                    <li>
                        <img src="{{ $galleryImage->url() }}" alt="{{ $galleryImage->alt_text ?: $product->name }}" width="96" height="96">
                        <form class="admin-gallery-edit" action="{{ route('admin.products.images.update', [$product, $galleryImage]) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <label for="alt-{{ $galleryImage->id }}">Alt text</label>
                            <input id="alt-{{ $galleryImage->id }}" name="alt_text" type="text" value="{{ $galleryImage->alt_text }}" maxlength="200">
                            <button class="admin-btn admin-btn-small admin-btn-secondary" type="submit">Save alt text</button>
                        </form>
                        <form action="{{ route('admin.products.images.destroy', [$product, $galleryImage]) }}" method="post" data-confirm="Remove this gallery image?">
                            @csrf
                            @method('DELETE')
                            <button class="admin-btn admin-btn-small admin-btn-danger" type="submit">Remove image</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
