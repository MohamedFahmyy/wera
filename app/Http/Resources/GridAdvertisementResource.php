<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GridAdvertisementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // The admin's own copy only. A generated discount headline is not
            // repeated here: the storefront already renders `offer` as a
            // badge, and sending both printed "50% OFF" twice on one card.
            'title' => $this->title,
            // What a caption should read when there is no title and no offer
            // badge to carry the card -- kept separate for the same reason.
            'headline' => $this->headline(),
            'description' => $this->description,
            // Kept alongside `slides` so a storefront build that predates the
            // slider keeps rendering the first image.
            'thumbnail' => $this->thumbnail,
            'mobile_thumbnail' => $this->mobile_thumbnail,
            'slides' => $this->slides(),
            'cta_text' => $this->cta_text,
            // Defaults to the advertised product's own page, so a click
            // always lands where the discounted price is shown.
            'cta_url' => $this->destination(),
            // The real discount behind this ad, or null for a plain banner.
            // The storefront renders the badge and price from this rather
            // than from anything typed into the creative.
            'offer' => $this->offer(),
            // How many product cards precede it, and how many cells it covers.
            'position' => $this->position,
            'column_span' => $this->column_span,
            'row_span' => $this->row_span,
        ];
    }
}
