{{-- Nothing is logged here: the use was counted on the click, app.js only resumes its countdown (and shows the code). --}}
<x-site-layout section="coupons" title="Iskoristi kupon" yellow>
    <div class="redeem" id="countdown" data-id="{{ $coupon->id }}" data-back="{{ route('coupon', $coupon->id) }}">
        <div>
            <h1 id="rd-h">Kupon je aktiviran</h1>
            <p class="sub" id="rd-sub" hidden>Vrati se na popis i odaberi novi kupon.</p>
            <p class="who">{{ $coupon->titular->name }}, {{ $coupon->discount }}</p>
        </div>
        <div class="rd-timer">
            <div class="pie" id="pie" role="img" aria-label="Preostalo vrijeme kupona"></div>
            <div>
                <p class="timer-l">Trajanje kupona</p>
                <p class="timer" id="left" aria-live="off">--:--</p>
            </div>
        </div>
        <div>
            <div class="promo" id="promo" hidden>
                <div>
                    <p class="promo-l">Promo kod</p>
                    <p class="promo-code" id="promo-code"></p>
                    <p class="promo-hint">Kupuješ online? Upiši ovaj kod.</p>
                </div>
                <button type="button" class="pill dark promo-copy" id="rd-copy">Kopiraj</button>
            </div>
            <p class="note" id="rd-note">Kupon je potrebno pokazati na blagajni.</p>
            <p id="rd-back" hidden style="margin-top:16px"><a class="pill dark" href="{{ route('coupons') }}">Natrag na kupone</a></p>
        </div>
    </div>
</x-site-layout>
