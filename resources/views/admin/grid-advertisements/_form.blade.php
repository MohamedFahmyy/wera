@push('css')
    <style>
        /* The image picker renders a fixed 300 x 500 preview -- the creative's
           true 3:5 shape, but half the form's height. Scaled down here only,
           so other admin pages keep the size they were built around. */
        .ga-picker .image-container,
        .ga-picker .holder { width: 150px; height: 250px; max-width: 150px; }
        /* The empty-state placeholder sizes from the label, not the image, so
           the holder is bounded too -- otherwise a new ad's blank picker still
           reserved the full 500px. */
        .ga-picker .holder { display: flex; align-items: center; justify-content: center; }
        .ga-picker img { width: 150px !important; height: 250px !important; object-fit: cover; }

        /* Section heading. The form carries four unrelated groups (placement,
           copy, schedule, artwork); unlabelled they read as one long wall of
           inputs, which is what made the page hard to scan. */
        .ga-legend {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; font-weight: 600; text-transform: uppercase;
            letter-spacing: .04em; color: #667085;
            margin: 0 0 16px;
        }
        .ga-legend + .row { margin-bottom: 4px; }
        .ga-legend:not(:first-child) { margin-top: 28px; }
        .ga-legend::after {
            content: ""; flex: 1 1 auto; height: 1px;
            background: var(--bs-border-color, #e8eaee);
        }
        .ga-legend i { color: var(--theme-color); font-size: 14px; }
        .ga-hint { display: block; margin-top: 4px; font-size: 12px; color: #98a2b3; line-height: 1.3; }

        /* Bootstrap's switch is hardcoded blue; every other accent on the
           panel follows the configured primary colour, so these do too. */
        .ga-switches .form-check-input:checked {
            background-color: var(--theme-color);
            border-color: var(--theme-color);
        }
        .ga-switches .form-check-input:focus {
            border-color: var(--theme-color);
            box-shadow: 0 0 0 .2rem var(--theme-hover-bg);
        }
        /* A switch and its label on one line, boxed so the pair reads as a
           single control rather than loose text beside a toggle. */
        .ga-switch {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; margin: 0;
            border: 1px solid var(--bs-border-color, #e8eaee);
            border-radius: 10px; min-height: 52px;
        }
        /* .form-check indents for a floated input; this row is flex, so the
           indent is cancelled and the switch keeps its own box. */
        .ga-switch.form-check { padding-left: 14px; }
        .ga-switch .form-check-input {
            margin: 0 !important; flex: none; cursor: pointer; float: none;
        }
        .ga-switch .form-check-label { margin: 0; cursor: pointer; line-height: 1.25; }

        .ga-banner-box {
            border: 1px dashed var(--bs-border-color, #e8eaee);
            border-radius: 12px; padding: 14px;
        }

        /* --- Dark theme: same tokens the board uses. --- */
        .app-theme-dark .ga-legend { color: #98a2b3; }
        .app-theme-dark .ga-legend::after { background: var(--dark-border-color); }
        .app-theme-dark .ga-switch,
        .app-theme-dark .ga-banner-box { border-color: var(--dark-border-color); }
    </style>
@endpush

@php
    $ad = $ad ?? null;
    $slideRows = old('slide_banner')
        ? collect(old('slide_banner'))->map(fn ($banner, $i) => [
            'banner' => $banner,
            'cta_url' => old('slide_cta_url')[$i] ?? null,
        ])->all()
        : [];
    $slideRows = array_pad(array_slice($slideRows, 0, 3), 3, ['banner' => '', 'cta_url' => '']);
@endphp

<div class="card">
    <div class="card-body">

        {{-- 1. Placement ------------------------------------------------- --}}
        <p class="ga-legend"><i class="bi bi-grid-1x2"></i>{{ __('Placement') }}</p>

        <div class="row">
            <div class="col-12 col-lg-5 mb-3">
                <x-select label="Home page section" name="section_key" required="true" id="section_key">
                    @foreach (\App\Models\GridAdvertisement::homeSections() as $key => $label)
                        <option value="{{ $key }}" @selected(old('section_key', $ad?->section_key) === $key)>
                            {{ __($label) }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            {{-- The three numbers describe one thing -- where the card sits and
                 how big it is -- so they stay together instead of each taking a
                 grid column of its own and squeezing to an unreadable width. --}}
            <div class="col-12 col-lg-7 mb-3">
                <label class="form-label">{{ __('Size & position') }}</label>
                <div class="row g-2">
                    <div class="col-4">
                        <x-input name="position" type="number" onlyNumber="true"
                            :value="old('position', $ad?->position)" placeholder="{{ __('End of grid') }}" />
                        <small class="ga-hint">{{ __('Position') }}</small>
                    </div>
                    <div class="col-4">
                        <x-input name="column_span" type="number" onlyNumber="true"
                            :value="old('column_span', $ad?->column_span ?? 1)" placeholder="1" />
                        <small class="ga-hint">{{ __('Width in columns') }}</small>
                    </div>
                    <div class="col-4">
                        <x-input name="row_span" type="number" onlyNumber="true"
                            :value="old('row_span', $ad?->row_span ?? 1)" placeholder="1" />
                        <small class="ga-hint">{{ __('Height in rows') }}</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Offer & copy ----------------------------------------------- --}}
        <p class="ga-legend"><i class="bi bi-tag"></i>{{ __('Offer & copy') }}</p>

        <div class="row">
            <div class="col-12 col-lg-6 mb-3">
                {{-- Only discounted products are listed: an ad whose product has no
                     discount has no offer to announce. --}}
                <x-select label="Discounted product" name="product_id" id="product_id">
                    <option value="">{{ __('None — plain banner') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}"
                            @selected((int) old('product_id', $ad?->product_id) === $product->id)>
                            {{ $product->name }} &mdash;
                            @if ($product->discount_type)
                                {{ showCurrency($product->discount) }} {{ __('off') }}
                            @else
                                {{ (int) round(\App\Models\Product::getDiscountPercentage($product->price, $product->discount_price)) }}% {{ __('off') }}
                            @endif
                            ({{ showCurrency($product->discount_price) }})
                        </option>
                    @endforeach
                </x-select>
                <small class="ga-hint">
                    {{ __('Leave the title and link blank and both are taken from the product.') }}
                </small>
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="Title" name="title" type="text" :value="old('title', $ad?->title)"
                    placeholder="{{ __('Optional') }}" />
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="Description" name="description" type="text"
                    :value="old('description', $ad?->description)" placeholder="{{ __('Optional') }}" />
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="Button text" name="cta_text" type="text"
                    :value="old('cta_text', $ad?->cta_text)" placeholder="{{ __('Shop now') }}" />
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="Button link" name="cta_url" type="text"
                    :value="old('cta_url', $ad?->cta_url)" placeholder="{{ __('Optional') }}" />
            </div>
        </div>

        {{-- 3. Schedule & visibility --------------------------------------- --}}
        <p class="ga-legend"><i class="bi bi-clock-history"></i>{{ __('Schedule & visibility') }}</p>

        <div class="row ga-switches">
            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="Start date" name="start_date" type="datetime-local"
                    :value="old('start_date', $ad?->start_date?->format('Y-m-d\TH:i'))" />
                <small class="ga-hint">{{ __('Blank starts right away.') }}</small>
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3">
                <x-input label="End date" name="end_date" type="datetime-local"
                    :value="old('end_date', $ad?->end_date?->format('Y-m-d\TH:i'))" />
                <small class="ga-hint">{{ __('Blank runs until switched off.') }}</small>
            </div>

            {{-- Aligned to the inputs beside them, not to their labels. --}}
            <div class="col-12 col-md-6 col-lg-3 mb-3 mt-lg-4 pt-lg-1">
                <label class="ga-switch form-check form-switch" for="status">
                    <input type="hidden" name="status" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status"
                        value="1" @checked(old('status', $ad?->status ?? true))>
                    <span class="form-check-label">{{ __('Active') }}</span>
                </label>
            </div>

            <div class="col-12 col-md-6 col-lg-3 mb-3 mt-lg-4 pt-lg-1">
                <label class="ga-switch form-check form-switch" for="require_discount">
                    <input type="hidden" name="require_discount" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="require_discount"
                        name="require_discount" value="1"
                        @checked(old('require_discount', $ad?->require_discount ?? true))>
                    <span class="form-check-label">{{ __('Hide when the discount ends') }}</span>
                </label>
            </div>
        </div>

        {{-- 4. Artwork ------------------------------------------------------ --}}
        <p class="ga-legend"><i class="bi bi-image"></i>{{ __('Artwork') }}</p>

        {{-- The creatives are 3:5 portrait, so an unconstrained picker grows
             as tall as its column is wide. Both previews sit side by side on
             one row instead of each claiming half the form. --}}
        <div class="ga-banner-box">
            <div class="d-flex flex-wrap gap-4">
                <div>
                    <label class="form-label">
                        {{ __('Desktop banner') }} <span class="text-danger">*</span>
                    </label>
                    <div class="ga-picker">
                        <x-image-picker name="banner" :value="$ad?->banner" />
                    </div>
                    <small class="ga-hint d-block">{{ __('600 × 1000px, like a product card.') }}</small>
                    @error('banner') <p class="text text-danger m-0">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">{{ __('Mobile banner') }}</label>
                    <div class="ga-picker">
                        <x-image-picker name="mobile_banner" :value="$ad?->mobile_banner" />
                    </div>
                    <small class="ga-hint d-block">{{ __('520 × 900px, optional.') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Collapsed by default: most ads are a single image, so the slider
         belongs out of the way rather than as three empty slots up front. --}}
    <div class="card-body border-top pt-3">
        <a class="text-decoration-none d-inline-flex align-items-center gap-2" data-bs-toggle="collapse"
            href="#extraSlides" role="button" aria-expanded="false" aria-controls="extraSlides">
            <i class="bi bi-images"></i>
            {{ __('Extra slides') }}
            <span class="text-muted small">
                ({{ __('optional') }}@if ($ad && $ad->images->isNotEmpty()), {{ $ad->images->count() }} {{ __('added') }}@endif)
            </span>
        </a>

        <div class="collapse @error('slide_banner.*') show @enderror" id="extraSlides">
            <div class="row mt-3">
                @if ($ad && $ad->images->isNotEmpty())
                    <div class="col-12 mb-3 d-flex flex-wrap gap-3">
                        @foreach ($ad->images as $slide)
                            <div class="text-center">
                                <img src="{{ $slide->thumbnail }}" class="rounded border" height="70">
                                <div class="form-check mt-1">
                                    <input type="checkbox" name="remove_slides[]" value="{{ $slide->id }}"
                                        id="remove_slide_{{ $slide->id }}" class="form-check-input">
                                    <label for="remove_slide_{{ $slide->id }}"
                                        class="form-check-label text-muted small">{{ __('Remove') }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @for ($i = 0; $i < 3; $i++)
                    <div class="col-12 col-md-4 mb-3">
                        <label class="form-label">{{ __('Slide') }} {{ $i + 1 }}</label>
                        <x-image-picker :name="'slide_banner[' . $i . ']'"
                            :value="$slideRows[$i]['banner'] ?: null" />
                        <input type="text" name="slide_cta_url[{{ $i }}]" class="form-control mt-2"
                            value="{{ $slideRows[$i]['cta_url'] }}" placeholder="{{ __('Link (optional)') }}">
                    </div>
                @endfor
            </div>
        </div>
    </div>

    <div class="card-footer py-3 d-flex justify-content-between flex-wrap gap-2">
        <a href="{{ route('admin.grid-advertisement.index') }}" class="btn btn-light px-4 py-2">
            {{ __('Cancel') }}
        </a>
        <button type="submit" class="btn btn-primary px-5 py-2">{{ $submitLabel }}</button>
    </div>
</div>
