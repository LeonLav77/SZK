<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CouponResource extends JsonResource
{
    private bool $redeemed = false;

    /** For the redeem response: the only place that gives out the promo code of a coupon. */
    public function redeemed(): static
    {
        $this->redeemed = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'discount' => $this->discount,
            'description' => $this->description,
            'conditions' => $this->conditions,
            // Partner ads can't be redeemed, so their code is simply shown.
            'code' => $this->redeemed || ! $this->isRedeemable() ? $this->code : null,
            'has_code' => filled($this->code),
            'redeemable' => $this->isRedeemable(),
            'visual_url' => $this->visual_path ? Storage::disk('public')->url($this->visual_path) : null,
            'requires_login' => $this->requires_login,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'titular' => new TitularResource($this->whenLoaded('titular')),
        ];
    }
}
