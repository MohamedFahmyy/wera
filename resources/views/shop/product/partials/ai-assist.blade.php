{{-- "Fill with AI": second language, SEO and category (ProductContentAi). The seller checks the
     filled form before saving; nothing is saved by this button. --}}
@if (\App\Support\Automations::enabled('seller_ai_product_content'))
@hasPermission('shop.product.ai.assist')
    <button class="btn btn-sm btn-outline-primary rounded mb-1" id="aiAssist" type="button"
        title="{{ __('Fills the 2nd language fields, SEO fields and category from the name, descriptions and main image') }}">
        ✨ {{ __('Fill translation, SEO & category with AI') }}
    </button>

    @once
        @push('scripts')
            <script>
                $(document).on('click', '#aiAssist', function () {
                    const btn = $(this);
                    const name = $('#product_name').val();
                    if (!name) {
                        toastr.error(@json(__('Write the product name first.')));
                        return;
                    }

                    const label = btn.html();
                    btn.prop('disabled', true).html(@json('⏳ '.__('AI is filling the form...')));

                    $.ajax({
                        url: @json(route('shop.product.ai.assist')),
                        method: 'POST',
                        data: {
                            _token: @json(csrf_token()),
                            name: name,
                            short_description: $('#short_description').val(),
                            description: $('#description').val(),
                            thumbnail: $('input[name="thumbnail"]').val(),
                        },
                        success: function (r) {
                            const filled = [];
                            // Only empty fields are filled, so nothing the seller typed is lost.
                            const fill = (sel, value, label) => {
                                const el = $(sel);
                                if (value && el.length && !String(el.val() || '').trim()) {
                                    el.val(value).trigger('input');
                                    filled.push(label);
                                }
                            };

                            fill('#product_name_ar', r.name_ar, @json(__('name (2nd language)')));
                            fill('#short_description_ar', r.short_description_ar, @json(__('short description (2nd language)')));
                            if (r.description_ar && typeof quillAr !== 'undefined' && quillAr.getText().trim() === '') {
                                quillAr.clipboard.dangerouslyPasteHTML(r.description_ar);
                                filled.push(@json(__('description (2nd language)')));
                            }
                            fill('input[name="meta_title"]', r.meta_title, @json(__('meta title')));
                            fill('textarea[name="meta_description"]', r.meta_description, @json(__('meta description')));

                            const tags = $('#tags');
                            if (r.meta_keywords && r.meta_keywords.length && !(tags.val() || []).length) {
                                r.meta_keywords.forEach((k) => {
                                    if (!tags.find('option').filter((i, o) => o.value === k).length) {
                                        tags.append(new Option(k, k, true, true));
                                    }
                                });
                                tags.val(r.meta_keywords).trigger('change');
                                filled.push(@json(__('keywords')));
                            }

                            const category = $('select[name="category"]');
                            if (r.category_id && category.length && !category.val()) {
                                category.val(String(r.category_id)).trigger('change');
                                filled.push(@json(__('category')) + ': ' + r.category_name);
                            }

                            if (filled.length) {
                                toastr.success(@json(__('Filled')) + ': ' + filled.join(', ') + '. ' + @json(__('Please check before saving.')));
                            } else {
                                toastr.info(@json(__('Those fields already have text; nothing was changed.')));
                            }
                        },
                        error: function (e) {
                            toastr.error((e.responseJSON && e.responseJSON.message) || @json(__('AI could not fill the form. Please try again.')));
                        },
                        complete: function () {
                            btn.prop('disabled', false).html(label);
                        },
                    });
                });
            </script>
        @endpush
    @endonce
@endhasPermission
@endif
