<?php

namespace App\Http\Requests;

use App\Models\GridAdvertisement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GridAdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'nullable';

        return [
            'section_key' => ['required', Rule::in(array_keys(GridAdvertisement::homeSections()))],
            // The discounted product this ad promotes. Optional: a plain
            // banner with no offer behind it is still valid.
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'require_discount' => ['nullable', 'boolean'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'banner' => [$required, 'string', 'max:255'],
            'mobile_banner' => ['nullable', 'string', 'max:255'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:500'],

            // Blank means "after the products" -- the repository resolves it.
            'position' => ['nullable', 'integer', 'min:0', 'max:200'],
            'column_span' => ['nullable', 'integer', 'min:1', 'max:'.GridAdvertisement::MAX_COLUMN_SPAN],
            'row_span' => ['nullable', 'integer', 'min:1', 'max:'.GridAdvertisement::MAX_ROW_SPAN],

            'status' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],

            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],

            // Extra slides, posted as parallel arrays.
            'slide_banner' => ['nullable', 'array', 'max:10'],
            'slide_banner.*' => ['nullable', 'string', 'max:255'],
            'slide_mobile_banner' => ['nullable', 'array', 'max:10'],
            'slide_mobile_banner.*' => ['nullable', 'string', 'max:255'],
            'slide_cta_url' => ['nullable', 'array', 'max:10'],
            'slide_cta_url.*' => ['nullable', 'string', 'max:500'],
            'remove_slides' => ['nullable', 'array'],
            'remove_slides.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        $request = request();
        if ($request->is('api/*')) {
            $header = strtolower($request->header('accept-language'));
            $lan = (preg_match('/^[a-z]+$/', $header)) ? $header : 'en';
            app()->setLocale($lan);
        }

        return [
            'banner.required' => __('The banner field is required.'),
            'end_date.after_or_equal' => __('The end date must not be before the start date.'),
        ];
    }
}
