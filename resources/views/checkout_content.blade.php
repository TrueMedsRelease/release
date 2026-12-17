@php
    $phone_arr = [
        1 => 'US',
        2 => 'CA',
        3 => 'AU',
        4 => 'UK',
        5 => 'FR',
        6 => 'ES',
        7 => 'NZ',
        8 => 'DK',
        9 => 'SE',
        10 => 'CH',
        11 => 'CZ',
        12 => 'FI',
        13 => 'GR',
        14 => 'PT',
        15 => 'DE',
        16 => 'IT',
        17 => 'NL'
    ];

    $country_code = session('location.country', 'US');

    if ($country_code && in_array($country_code, $phone_arr)) {
        $target_key = array_search($country_code, $phone_arr);
        $target_value = $phone_arr[$target_key];
        unset($phone_arr[$target_key]);

        $phone_arr = [$target_key => $target_value] + $phone_arr;
    }

    $ckFlags = \App\Services\CheckoutSkin::flags();
    $ck = fn (string $flag) => in_array($flag, $ckFlags, true);
    $ckPlaceLabel = __('text.checkout_place');
    if ($ck('pay_total_button') && session('total.checkout_total_in_currency')) {
        $ckPlaceLabel .= ' · ' . session('total.checkout_total_in_currency');
    }

    if (!function_exists('asset_ver')) {
        function asset_ver(string $path): string {
            static $mtimes = [];
            $full = public_path($path);
            if (!isset($mtimes[$path])) {
                $mtimes[$path] = is_file($full) ? filemtime($full) : null;
            }
            $url = asset($path);
            $v = $mtimes[$path] ?? time();
            return $url . '?v=' . $v;
        }
    }
@endphp
<header class="header">
    {{-- @include('header_banner') --}}

    <input type="hidden" id="app_insur_on" value="{{env('APP_INSUR_ON', 1)}}">
    <input type="hidden" id="app_google_on" @if (env('APP_GOOGLE_ON', 0) && session('location.country') != 'US' && $service_enable) value="1" @else value="0" @endif>
    <input type="hidden" id="app_sepa_on" @if(env('APP_SEPA_ON', 0) && in_array(session('location.country'), ["AT", "BE", "BG", "HR", "CY", "CZ", "DK", "EE", "FI", "FR", "DE", "GR", "HU", "IE", "IT", "LV", "LT", "LU", "MT", "NL", "PL", "PT", "RO", "SK", "SI", "ES", "SE", "NO", "IS", "LI", "CH", "GB", "MC", "SM", "AD", "VA"])) value="1" @else value="0" @endif>
    <input type="hidden" id="app_zelle_on" @if(env('APP_ZELLE_ON', 0) && (session('location.country') == "US" || session('form.billing_country') == "US")) value="1" @else value="0" @endif>
    @include('checkout_parts.phones_bar')
    <div class="header__content">
        <div class="header__container">
            <div class="header__top">
                <a class="header__logo"><img loading="lazy" src="{{ asset('style_checkout/images/logo.svg') }}" alt=""></a>
                <div class="header__selects">
                    <div class="header__select currency">
                        <h2 class="header__caption">{{__('text.checkout_currency')}}</h2>
                        <select name="form[]" id="currency_select" class="form"
                            onclick="location.href=this.options[this.selectedIndex].value" data-scroll>
                            @foreach ($Currency::GetAllCurrency() as $item)
                                <option value="{{ route('home.currency', $item['code']) }}"
                                    @if (session('currency') == $item['code']) selected @endif> {{ Str::upper($item['code']) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="header__select header__select--language language">
                        <h2 class="header__caption">{{__('text.checkout_language')}}</h2>
                        <select name="form[]" id="language_select" class="form"
                            onchange="location.href=this.options[this.selectedIndex].value" data-scroll>
                            @foreach ($Language::GetAllLanuages() as $item)
                                <option value="{{ route('home.language', $item['code']) }}"
                                    @if (App::currentLocale() == $item['code']) selected @endif> {{ $item['name'] }} </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="header__bottom">
                <div class="header__inner">
                    <a href="{{ route('cart.index') }}" class="header__link-back" id="back_to_cart">
                        <svg width="18" height="18">
                            <use xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-right"></use>
                        </svg>
                        <span>{{__('text.checkout_back')}}</span>
                    </a>
                    <div class="header__partners">
                        <div class="header__partner">
                            <img loading="lazy" src="{{ asset('style_checkout/images/partners/geotrust.svg') }}" width="90"
                                height="30" alt="Awesome image">
                        </div>
                        <div class="header__partner">
                            <img loading="lazy" src="{{ asset('style_checkout/images/partners/norton.svg') }}" width="70"
                                height="40" alt="Awesome image">
                        </div>
                        <div class="header__partner">
                            <img loading="lazy" src="{{ asset('style_checkout/images/partners/comodo.svg') }}" width="90"
                                height="30" alt="Awesome image">
                        </div>
                        <div class="header__partner">
                            <img loading="lazy" src="{{ asset('style_checkout/images/partners/mcafee.svg') }}" width="80"
                                height="25" alt="Awesome image">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<main class="enter-info {{ \App\Services\CheckoutSkin::cssClasses() }}" data-checkout-skin="{{ \App\Services\CheckoutSkin::id() }}"
    @if ($ck('email_typo_hint')) data-ck-text-typo="{{ __('text.checkout_email_typo') }}" data-ck-text-typo-fix="{{ __('text.checkout_email_typo_fix') }}" @endif>
    <div class="enter-info__container">
        <form id="order_form" class="enter-info__form" novalidate>
            @csrf
            <aside class="enter-info__sidebar">
                <p class="timer1" style="font-weight: 800; font-size: 1.2rem; margin-bottom:10px;">
                    <span style="display: inline-block; width: 63px;" id="t1">
                    </span>
                    {{__('text.checkout_timer')}}
                </p>
                <div class="your-order">
                    <h2 class="your-order__title title">{{__('text.checkout_order')}}</h2>
                    <div class="your-order__table">
                        <div class="your-order__table-row your-order__table-row--top">
                            <div class="your-order__package">{{__('text.checkout_package')}}</div>
                            <div class="your-order__qty">{{__('text.checkout_qty')}}</div>
                            <div class="your-order__per-pack">{{__('text.checkout_per_pack')}}</div>
                            <div class="your-order__price">{{__('text.checkout_price')}}</div>
                        </div>
                        @foreach ($products as $product)
                            <div class="your-order__table-row">
                                <div class="your-order__package">{{ $product['pack_name'] }}</div>
                                <div class="your-order__qty">{{ $product['q'] }}</div>
                                <div class="your-order__per-pack">{{ $Currency::convert($product['price'], true) }}</div>
                                <div class="your-order__price" style="font-weight: 500;">
                                    @if ($product['dosage'] != '1card' && ceil(100 - ($product['price'] / ($product['max_pill_price'] * $product['num'])) * 100) != 0)
                                        <span style="color: var(--red);text-decoration: line-through;font-weight: 500;">
                                            {{ $Currency::convert($product['max_pill_price'] * $product['num'] * $product['q'], true) }}
                                        </span></br>
                                    @endif
                                    {{ $Currency::convert($product['price'] * $product['q'], true) }}
                                </div>
                            </div>
                        @endforeach
                        @if ($bonus != '')
                            <div class="your-order__table-row">
                                <div class="your-order__package">{{__('text.checkout_bonus')}}: {{ $bonus->name }} </div>
                                <div class="your-order__qty"></div>
                                <div class="your-order__per-pack"></div>
                                <div class="your-order__price" style="font-weight: 500;">
                                    {{ $Currency::convert($bonus->price) }} </div>
                            </div>
                        @endif
                    </div>
                    <div class="your-order__rows">
                        @if (!$card_only)
                            <div class="your-order__row">
                                <div class="your-order__checkbox checkbox">
                                    <input @if (session('cart_option.insurance')) checked="checked" @endif id="c_82"
                                        class="checkbox__input" type="checkbox" value="1" name="insurance"
                                        pop_show="true">
                                    <label for="c_82" class="checkbox__label"><span class="checkbox__text"><b
                                                style="font-weight: 500;">{{__('text.checkout_insurance')}}</b></span></label>
                                </div>
                                <div class="your-order__price" style="font-weight: 500;">
                                    {{ $Currency::convert(session('cart_option.insurance_price'), false, true) }}
                                </div>
                            </div>
                            <div class="your-order__row">
                                <div class="your-order__checkbox checkbox">
                                    <input @if (session('cart_option.secret_package')) checked @endif id="c_83"
                                        class="checkbox__input" type="checkbox" value="1" name="secret"
                                        onclick="secretPackage()">
                                    <label for="c_83" class="checkbox__label"><span class="checkbox__text"><b
                                                style="font-weight: 500;">{{__('text.checkout_secret')}}</b></span></label>
                                </div>
                                <div class="your-order__price" style="font-weight: 500;">
                                    {{ $Currency::convert(session('cart_option.secret_price'), false, true) }}
                                </div>
                            </div>
                            @if ($shipping['ems'] != 0)
                                <div class="your-order__row">
                                    <div class="your-order__checkbox checkbox">
                                        <input @if (session('cart_option.shipping') == 'ems') checked @endif id="c_86"
                                            class="checkbox__input" type="radio" value="ems" name="delivery"
                                            onclick="change_shipping('ems', {{ $product_total_check >= 300 ? 0 : $shipping['ems'] }})">
                                        <label for="c_86" class="checkbox__label"><span class="checkbox__text">
                                                <b style="font-weight: 500;">{{__('text.checkout_express')}}</b>

                                                <span class="checkbox__add-text">
                                                    @if ($product_total_check >= 300)
                                                    @else
                                                        <p>{{__('text.shipping_ems_discount')}}</p>
                                                    @endif
                                                    {{__('text.checkout_express_text')}}
                                                </span>
                                            </span></label>
                                    </div>
                                    <div style="font-size: 14px;font-weight: 500;"
                                        class="your-order__price @if ($product_total_check >= 300) totals-order__old-price @endif">
                                        <span>{{ $Currency::convert($shipping['ems']) }}</span>
                                        @if ($product_total_check >= 300)
                                            <p style="color: var(--green);">{{__('text.checkout_free')}}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if ($shipping['regular'] != 0)
                                <div class="your-order__row">
                                    <div class="your-order__checkbox checkbox">
                                        <input @if (session('cart_option.shipping') == 'regular') checked @endif id="c_85"
                                            class="checkbox__input" type="radio" value="regular" name="delivery"
                                            onclick="change_shipping('regular', {{ $product_total_check >= 200 ? 0 : $shipping['regular'] }})">
                                        <label for="c_85" class="checkbox__label"><span class="checkbox__text">
                                                <b style="font-weight: 500;">{{__('text.checkout_regular')}}</b>

                                                <span class="checkbox__add-text">
                                                    @if ($product_total_check >= 200)
                                                    @else
                                                        <p>{{__('text.shipping_regular_discount')}}</p>
                                                    @endif
                                                    {{__('text.checkout_regular_text')}}
                                                </span>
                                            </span></label>
                                    </div>
                                    <div style="font-size: 14px;font-weight: 500;"
                                        class="your-order__price @if ($product_total_check >= 200) totals-order__old-price @endif">
                                        <span>{{ $Currency::convert($shipping['regular']) }}</span>
                                        @if ($product_total_check >= 200)
                                            <p style="color: var(--green);">{{__('text.checkout_free')}}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if (session('total.bonus_checkout', 0) > 0)
                                <div class="your-order__row ck-payment-discount">
                                    <div class="your-order__checkbox checkbox">
                                        <span class="checkbox__text" style="padding-left: 0;"><b style="font-weight: 500; color: var(--red);">{{ __('text.checkout_payment_discount') }}</b></span>
                                    </div>
                                    <div class="your-order__price" style="color: var(--red); font-weight: 500;">
                                        -{{ $Currency::convert(session('total.bonus_checkout')) }}
                                    </div>
                                </div>
                            @endif
                        @endif

                        {{-- Reorder discount --}}
                        {{-- <div class="your-order__row">
                            <div class="your-order__checkbox checkbox">
                                <label style="color: var(--red);"><span
                                        class="checkbox__text"><b>{#discount2#}(-10%)</b></span></label>
                            </div>
                            <div style="color: var(--red); font-weight: 500;">-{$data.info.reorder_discount_sum}</div>
                        </div> --}}

                        {{-- Master Discount --}}
                        {{-- <div class="your-order__row">
                            <div class="your-order__checkbox checkbox">
                            <label style="color: var(--red); font-weight: 500;" ><span class="checkbox__text">{#master_discount#}(-5%)</span></label>
                            </div>
                            <div id="master_discount_sum" style="color: var(--red); font-weight: 500;"></div>
                        </div> --}}

                        @if (session('total.is_only_card', 0) != 1)
                            <div class="your-order__row bonuses_block">
                                <div class="top_bonuses_block">
                                    <div class="check_bonuses">
                                        <div class="discount_block @if (session('checked_bonus', 'discount') == 'discount' || session('total.is_only_card')) is_active @endif">{{ __('text.checkout_discount_code') }}</div>
                                        <div class="bonus_block @if (session('checked_bonus', 'discount') == 'bonus_card') is_active @endif"  @if (session('total.is_only_card', 0) == 1) style="display: none" @else style="display: flex" @endif>
                                            <div class="bonus_block_text">{{ __('text.checkout_bonus_card') }}</div>
                                            <div class="bonus_block_mark">
                                                ?
                                                <span class="hint__tooltip" id="bonus-tip" role="tooltip">
                                                    {{ __('text.bonus_card_info') }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="gift_card_block @if (session('checked_bonus', 'discount') == 'gift_card') is_active @endif" @if (session('total.is_only_card', 0) == 1) style="display: none" @else style="display: flex" @endif>{{ __('text.common_gift_card') }}</div>
                                    </div>
                                    <div class="discount_code_input" @if (session('checked_bonus', 'discount') == 'discount') style="display: flex" @else style="display: none" @endif>
                                        <input id="coupon" autocomplete="off" type="text" name="coupon" placeholder="{{ __('text.checkout_coupon') }}" value="{{ session('coupon.coupon','') }}">
                                        <div id="coupon_submit" class="coupon-button" onclick="Coupon()">
                                            <svg width="24" height="24">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                                </use>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="bonus_card_input" @if (session('checked_bonus', 'discount') == 'bonus_card') style="display: flex" @else style="display: none" @endif>
                                        <input id="bonus_card" autocomplete="off" type="text" name="bonus_card" placeholder="{{ __('text.checkout_bonus_card') }}" value="{{ session('bonus_card.card_number','') }}">
                                        <div id="bonus_card_submit" class="coupon-button" onclick="DiscountInfo()">
                                            <svg width="24" height="24">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                                </use>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="gift_card_input" @if (session('checked_bonus', 'discount') == 'gift_card') style="display: flex" @else style="display: none" @endif>
                                        <input style="background-color: white" id="gift_card" autocomplete="off" type="text" name="gift_card" placeholder="{{ __('text.common_gift_card') }}" value="{{ session('gift_card.gift_card_code','') }}">
                                        <div id="gift_card_submit" class="coupon-button" onclick="GiftCard()">
                                            <svg width="24" height="24">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                                </use>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                                @if (session('checked_bonus', 'discount') == 'bonus_card' && session('bonus_card'))
                                    <div class="bottom_bonuses_block">
                                        <div class="bottom_bonuses_block_body">
                                            <div class="bottom_bonuses_block_head">
                                                <div>{{ __('text.checkout_your_bonus_card') }}</div>
                                                <div class="delete_bonus_card">
                                                    <svg width="14" height="14">
                                                        <use xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-close"></use>
                                                    </svg>
                                                </div>
                                            </div>
                                            <div class="bottom_bonuses_block_text">
                                                <div>{{ __('text.checkout_available_amount') }} - <b>{{ $Currency::convert(session('bonus_card.balance'), true) }}</b></div>
                                            </div>
                                            {{-- @if (session('total.bonus_card_discount', 0) >= session('total.checkout_total'))
                                                <div class="bottom_bonuses_block_text">
                                                    <div>{{ __('text.checkout_bonus_text1') }}</div>
                                                    <div style="color: #ED4C54">-{{ $Currency::convert(session('total.checkout_total'), true) }}</div>
                                                </div>
                                            @else --}}
                                                <div class="bottom_bonuses_block_text">
                                                    <div>{{ __('text.checkout_bonus_text1') }}</div>
                                                    <div class="red_text">-&nbsp;{{ $Currency::convert(session('total.bonus_card_discount'), true) }}</div>
                                                </div>
                                            {{-- @endif --}}
                                        </div>
                                    </div>
                                @endif
                                @if (session('checked_bonus', 'discount') == 'discount' && session('coupon'))
                                    <div class="bottom_bonuses_block">
                                        <div class="bottom_bonuses_block_body">
                                            <div class="bottom_bonuses_block_head">
                                                <div>{{ __('text.checkout_your_discount_code') }}</div>
                                                <div class="delete_discount">
                                                    <svg width="14" height="14">
                                                        <use xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-close"></use>
                                                    </svg>
                                                </div>
                                            </div>
                                            <div class="bottom_bonuses_block_text">
                                                <div>{{ __('text.checkout_discount2') }} - <b>{{ round(session('coupon.percent')) }}%</b></div>
                                            </div>
                                            {{-- <div class="bottom_bonuses_block_text">
                                                <div>{{ __('text.checkout_bonus_text2') }}</div>
                                                <div class="red_text">-{{ $Currency::convert(session('total.coupon_discount'), true) }}</div>
                                            </div> --}}
                                        </div>
                                    </div>
                                @endif
                                @if (session('checked_bonus', 'discount') == 'gift_card' && session('gift_card'))
                                    <div class="bottom_bonuses_block">
                                        <div class="bottom_bonuses_block_body">
                                            <div class="bottom_bonuses_block_head">
                                                <div>Your Gift Card</div>
                                                <div class="delete_gift_card">
                                                    <svg width="14" height="14">
                                                        <use xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-close"></use>
                                                    </svg>
                                                </div>
                                            </div>
                                            <div class="bottom_bonuses_block_text">
                                                <div>{{ __('text.checkout_available_amount') }} - <b>{{ $Currency::convert(session('gift_card.gift_card_balance'), true) }}</b></div>
                                            </div>
                                            <div class="bottom_bonuses_block_text">
                                                <div>{{ __('text.checkout_bonus_text3') }}</div>
                                                <div class="red_text">-&nbsp;{{ $Currency::convert(session('total.gift_card_discount'), true) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- <div class="your-order__row">
                            <div class="your-order__input enter-info__input"
                                style="margin-bottom: 0; margin-right:0;">
                                <label for="coupon" class="enter-info__label">{{__('text.checkout_coupon_card')}}</label>
                                <input id="coupon" autocomplete="off" type="text" name="coupon" placeholder="" class="input" value="{{ session('coupon.coupon','') }}">
                            </div>
                            <button type="button" id="coupon_submit" class="your-order__coupon-button" style="right: 7px;" onclick="Coupon()">
                                <svg width="24" height="24">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div> --}}

                        <div class="your-order__bottom-row">
                            <div class="your-order__total totals-order" style="width: 100%;">
                                <h3 class="totals-order__title" style="width: 100%;">{{__('text.checkout_total')}}</h3>
                                <div style="display:flex; align-items: center; width: 100%; justify-content:space-between;">
                                    @php
                                        $total_discount = 0;
                                        foreach ($products as $product) {
                                            if ($product['dosage'] != '1card') {
                                                $total_discount += $product['max_pill_price'] * $product['num'] * $product['q'];
                                            } else {
                                                $total_discount += $product['price'];
                                            }
                                        }

                                        $total_discount_product = ceil($total_discount);

                                        $total_discount += session('cart_option.bonus_price');
                                        // $total_discount += $shipping[session('cart_option.shipping')];
                                        $total_discount += session('cart_option.shipping_price');
                                        $total_discount += session('total.coupon_discount');
                                        $total_discount += session('total.bonus_card_discount');
                                        $total_discount += session('total.insurance', 0);
                                        $total_discount += session('total.secret_package', 0);

                                        $saving = $total_discount - session('total.checkout_total') + session('total.gift_card_discount');

                                        $ckHasBase = session('total.bonus_checkout', 0) > 0;
                                        $ckTotalBase = session('total.checkout_total_base', session('total.checkout_total'));
                                        $ckPercent = function ($total) use ($total_discount) {
                                            $p = ceil(100 - ($total / $total_discount) * 100);
                                            return ($p < 0 ? '' : '-') . $p . '%';
                                        };
                                        $ckPrice = function ($pay, $base) use ($ckHasBase) {
                                            if (!$ckHasBase) {
                                                return e($pay);
                                            }
                                            return '<span class="ck-price"><span class="ck-price-pay">' . e($pay) . '</span><span class="ck-price-base">' . e($base) . '</span></span>';
                                        };
                                    @endphp

                                    @if (session('checked_bonus', 'discount') == 'gift_card' && session()->has('gift_card') && session('total.gift_card_discount', 0) > 0 && session('total.gift_card_discount', 0) >= session('total.checkout_total'))
                                        <div class="totals-order__total" style="color: var(--green); font-size:18px;">{{ $Currency::convert(0, true) }}</div>
                                    {{-- @elseif (session('checked_bonus', 'discount') == 'bonus_card' && session('total.bonus_card_discount', 0) >= session('total.checkout_total'))
                                        <div class="totals-order__total" style="color: var(--green); font-size:18px;">{{ $Currency::convert(0, true) }}</div> --}}
                                    @else
                                        @if ((int)$total_discount_product == ((int)session('total.product_total') - (int)session('total.bonus_total')))
                                            <div class="totals-order__total" style="color: var(--green); font-size:18px;">
                                                {!! $ckPrice(session('total.checkout_total_in_currency'), session('total.checkout_total_base_in_currency')) !!}
                                            </div>
                                        @else
                                            <p class="totals-order__old-price">
                                                <span id="total_old">
                                                    {{ $Currency::convert($total_discount) }}
                                                </span>
                                                <span id="discount_text" style="text-decoration: none;">
                                                    {!! $ckPrice($ckPercent(session('total.checkout_total')), $ckPercent($ckTotalBase)) !!}
                                                </span>
                                            </p>
                                            <div class="totals-order__savings" style="color: rgb(148, 148, 148);font-size: 13px;">
                                                {{__('text.checkout_savings')}}
                                                <span id="saving">{!! $ckPrice($Currency::convert($saving), $Currency::convert($saving - ($ckTotalBase - session('total.checkout_total')))) !!}</span>
                                            </div>
                                            <div class="totals-order__total" style="color: var(--green); font-size:18px;">
                                                {!! $ckPrice(session('total.checkout_total_in_currency'), session('total.checkout_total_base_in_currency')) !!}
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
            <div class="enter-info__sections">
                <p class="timer2" style="font-weight: 800; font-size: 1.2rem; margin-bottom: 20px;">
                    <span id="t2" style="display: inline-block; width: 63px;">
                    </span>
                    {{__('text.checkout_timer')}}
                </p>
                @if ($ck('journey_steps'))
                    {{-- Полоса прогресса: магазин и корзина уже пройдены, впереди ещё два шага --}}
                    <ol class="ck-journey" data-ck-steps>
                        <li class="ck-journey__item is_done">
                            <a class="ck-journey__link" href="{{ route('home.index') }}">
                                <span class="ck-journey__num">1</span><span class="ck-journey__label">{{ __('text.checkout_journey_shop') }}</span>
                            </a>
                        </li>
                        <li class="ck-journey__item is_done">
                            <a class="ck-journey__link" href="{{ route('cart.index') }}">
                                <span class="ck-journey__num">2</span><span class="ck-journey__label">{{ __('text.checkout_journey_cart') }}</span>
                            </a>
                        </li>
                        <li class="ck-journey__item" data-ck-goto="1">
                            <span class="ck-journey__num">3</span><span class="ck-journey__label">{{ __('text.checkout_journey_checkout') }}</span>
                        </li>
                        <li class="ck-journey__item" data-ck-goto="2">
                            <span class="ck-journey__num">4</span><span class="ck-journey__label">{{ __('text.checkout_step_payment') }}</span>
                        </li>
                    </ol>
                @elseif ($ck('multistep'))
                    <ol class="ck-steps" data-ck-steps>
                        <li class="ck-steps__item" data-ck-goto="1"><span class="ck-steps__num">1</span><span class="ck-steps__label">{{ __('text.checkout_step_details') }}</span></li>
                        <li class="ck-steps__item" data-ck-goto="2"><span class="ck-steps__num">2</span><span class="ck-steps__label">{{ __('text.checkout_step_payment') }}</span></li>
                    </ol>
                @endif
                <section class="enter-info__block" data-ck-step="1">
                    <h2 class="enter-info__title title">{{__('text.checkout_info')}}</h2>
                    <div class="enter-info__rows">
                        @if ($ck('email_first'))
                            @include('checkout_parts.contact_emails')
                            @include('checkout_parts.contact_phones')
                        @else
                            @include('checkout_parts.contact_phones')
                            @include('checkout_parts.contact_emails')
                        @endif
                        @if ($ck('collapse_optional'))
                            <button type="button" class="ck-optional-toggle" data-ck-optional-toggle>{{ __('text.checkout_add_alt_contacts') }}</button>
                        @endif
                    </div>
                </section>
                <section class="enter-info__block" data-ck-step="1">
                    <h2 class="enter-info__title title">{{__('text.checkout_billing_address')}}</h2>
                    <div class="enter-info__rows">
                        <div class="enter-info__row">
                            <div class="enter-info__input poopup">
                                <span class="poopuptext" id="error_firstname">{{__('text.checkout_required')}}</span>
                                <label for="firstname" class="enter-info__label">{{__('text.checkout_name')}}</label>
                                <input required id="firstname" autocomplete="off" type="text" name="firstname" class="input" value="{{ session('form.firstname') }}">
                            </div>
                            <div class="enter-info__input poopup">
                                <span class="poopuptext" id="error_lastname">{{__('text.checkout_required')}}</span>
                                <label for="lastname" class="enter-info__label">{{__('text.checkout_surname')}}</label>
                                <input required id="lastname" autocomplete="off" type="text" name="lastname" class="input" value="{{ session('form.lastname', '') }}">
                            </div>
                        </div>
                        <div class="enter-info__row">
                            <div class="enter-info__select select_billing_country">
                                <select required id="billing_country" name="billing_country" class="form" data-pseudo-label="{{__('text.checkout_country')}}" data-scroll="300" data-class-modif="search" data-search-placeholder="{{ __('text.checkout_select_search') }}" data-search-empty="{{ __('text.checkout_code_not_found') }}">
                                    @foreach ($countries as $country)
                                        <option @selected($country['country_iso2'] == session('form.billing_country', session('location.country', 'US'))) value="{{ $country['country_iso2'] }}">
                                            {{ $country['country_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if (in_array(session('form.billing_country', session('location.country', 'US')), array_keys($states)))
                            <div class="enter-info__select select_billing_state">
                                <select required id="billing_state" name="billing_state" class="form" data-pseudo-label="State" data-scroll="300" data-class-modif="search" data-search-placeholder="{{ __('text.checkout_select_search') }}" data-search-empty="{{ __('text.checkout_code_not_found') }}">
                                    @foreach ($states[session('form.billing_country', session('location.country', 'US'))] as $key => $state)
                                        <option value="{{ $key }}" @selected($key == session('form.billing_state', session('location.state', '')))>
                                            {{ $state }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="enter-info__input poopup">
                                <span class="poopuptext" id="error_billing_city">{{__('text.checkout_required')}}</span>
                                <label for="billing_city" class="enter-info__label">{{__('text.checkout_city')}}</label>
                                <input required id="billing_city" autocomplete="off" type="text" name="billing_city" class="input" value="{{ session('form.billing_city', session('location.city', '')) }}">
                            </div>
                        </div>
                        <div class="enter-info__row">
                            <div class="enter-info__input poopup">
                                <span class="poopuptext" id="error_billing_address">{{__('text.checkout_required')}}</span>
                                <label for="billing_address" class="enter-info__label">{{__('text.checkout_address')}}</label>
                                <input required id="billing_address" autocomplete="off" type="text" name="billing_address" class="input" value="{{ session('form.billing_address', '') }}">
                            </div>
                            <div class="enter-info__input poopup">
                                <span class="poopuptext" id="error_billing_zip">{{__('text.checkout_required')}}</span>
                                <label for="billing_zip" class="enter-info__label">{{__('text.checkout_zip')}}</label>
                                <input required id="billing_zip" autocomplete="off" type="text" name="billing_zip" class="input" value="{{ session('form.billing_zip', session('location.postal', '')) }}">
                            </div>
                        </div>
                    </div>
                </section>
                <section class="enter-info__block" data-ck-step="1">
                    <div class="enter-info__shiping">
                        <h2 class="enter-info__title title">{{__('text.checkout_shipping_address')}}</h2>
                        <div class="enter-info__checkbox checkbox">
                            <input id="c_1" class="checkbox__input"
                            @if (!filter_var(session('form.address_match', true), FILTER_VALIDATE_BOOLEAN))
                                checked
                            @endif
                            type="checkbox" value="false" name="address_match">
                            <label for="c_1" class="checkbox__label">
                                <span class="checkbox__text">
                                    {{__('text.checkout_shipping_info')}}
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="enter-info__rows">
                        <div
                        @if (filter_var(session('form.address_match', true), FILTER_VALIDATE_BOOLEAN))
                            hidden
                        @endif
                        class="enter-info__add-inputs add-info info-form__add-inputs">
                            <div class="enter-info__row">
                                <div class="enter-info__select select_shipping_country">
                                    <select required id="shipping_country" name="shipping_country" class="form" data-pseudo-label="{{__('text.checkout_country')}}" data-scroll="300" data-class-modif="search" data-search-placeholder="{{ __('text.checkout_select_search') }}" data-search-empty="{{ __('text.checkout_code_not_found') }}">
                                        @foreach ($countries as $country)
                                            <option @selected($country['country_iso2'] == session('form.shipping_country', session('location.country')))
                                                value="{{ $country['country_iso2'] }}">{{ $country['country_name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @if (in_array(session('form.shipping_country', session('location.country', 'US')), array_keys($states)))
                                    <div class="enter-info__select select_shipping_state">
                                        <select required id="shipping_state" name="shipping_state" class="form" data-pseudo-label="{{__('text.checkout_state')}}" data-scroll="300" data-class-modif="search" data-search-placeholder="{{ __('text.checkout_select_search') }}" data-search-empty="{{ __('text.checkout_code_not_found') }}">
                                            @foreach ($states[session('form.shipping_country', session('location.country', 'US'))] as $key => $state)
                                                <option value="{{ $key }}" @selected($key == session('form.shipping_state', session('location.state', '')))>
                                                    {{ $state }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="enter-info__input poopup">
                                    <label for="shipping_city" class="enter-info__label">{{__('text.checkout_city')}}</label>
                                    <span class="poopuptext" id="error_shipping_city">{{__('text.checkout_required')}}</span>
                                    <input id="shipping_city" autocomplete="off" type="text" name="shipping_city" class="input" value="{{ session('form.shipping_city', session('location.city', '')) }}">
                                </div>
                            </div>
                            <div class="enter-info__row">
                                <div class="enter-info__input poopup">
                                    <label for="shipping_address" class="enter-info__label">{{__('text.checkout_address')}}</label>
                                    <span class="poopuptext" id="error_shipping_address">{{__('text.checkout_required')}}</span>
                                    <input id="shipping_address" autocomplete="off" type="text" name="shipping_address" class="input" value="{{ session('form.shipping_address', '') }}">
                                </div>
                                <div class="enter-info__input poopup">
                                    <label for="shipping_zip" class="enter-info__label">{{__('text.checkout_zip')}}</label>
                                    <span class="poopuptext" id="error_shipping_zip">{{__('text.checkout_required')}}</span>
                                    <input id="shipping_zip" autocomplete="off" type="text" name="shipping_zip" class="input" value="{{ session('form.shipping_zip', session('location.postal', '')) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @if ($ck('multistep'))
                    <div class="ck-step-actions" data-ck-step="1">
                        <button type="button" class="enter-info__button button ck-step-next" data-ck-next="2">
                            <span>{{ __('text.checkout_step_next') }}</span>
                        </button>
                    </div>
                @endif
                <section class="enter-info__block" data-ck-step="2">
                    @if ($ck('multistep'))
                        <button type="button" class="ck-step-back ck-step-back--top" data-ck-goto="1">{{ __('text.checkout_step_back') }}</button>
                    @endif
                    <h2 class="enter-info__title title">{{__('text.checkout_payment')}}</h2>
                    @if ($ck('help_phone') && count($phone_arr))
                        @php $ckHelpPhoneId = array_key_first($phone_arr); @endphp
                        <div class="ck-help">
                            <svg class="ck-help__icon" width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1L6.6 10.8Z" fill="currentColor"/>
                            </svg>
                            <div class="ck-help__body">
                                <div class="ck-help__title">{{ __('text.checkout_help_call') }}</div>
                                <a class="ck-help__phone" href="tel:{{ __('text.phones_title_phone_' . $ckHelpPhoneId) }}">{{ __('text.phones_title_phone_' . $ckHelpPhoneId . '_code') }}{{ __('text.phones_title_phone_' . $ckHelpPhoneId) }}</a>
                                <div class="ck-help__note">{{ __('text.checkout_help_call_note') }}</div>
                            </div>
                        </div>
                    @endif
                    <div class="enter-info__rows">
                        @php
                            $currentPaymentType = session('form.payment_type', 'mastercard');

                            $giftCovers  = ($currentPaymentType === 'gift_card');
                            $bonusCovers = ($currentPaymentType === 'bonus_card');
                            $isPaymentLocked = ($giftCovers || $bonusCovers);

                            // Wallet / bank methods that collect card details via the standard
                            // card form. Set APP_WALLET_CARD_ON=0 in .env to fully restore the
                            // original wallet/open-banking flows (easy rollback, no code changes).
                            $walletCardMethods  = \App\Services\WalletCardPayment::walletCardMethods();
                            $cardFormMethods    = \App\Services\WalletCardPayment::cardFormMethods();
                            $openBankingMethods = \App\Services\WalletCardPayment::openBankingMethods();
                        @endphp
                        <div class="enter-info__row">
                            {{-- <div class="enter-info__line"> --}}
                                <div class="payment-methods-grid poopup @if($isPaymentLocked) is_locked @endif">
                                    <!-- MasterCard -->
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'mastercard') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="mastercard" @if(session('form.payment_type', 'mastercard') == 'mastercard') checked @endif>
                                        <img src="{{ asset('style_checkout/images/pay-systems/mastercard.svg') }}" class="payment-method-icon" alt="MasterCard">
                                        <span class="payment-method-title">MasterCard</span>
                                        @if (!in_array(session('form.billing_country', session('location.country')), ["US", "CA", "AU"]))
                                            <span class="payment-discount">-1% off</span>
                                        @endif
                                    </label>

                                    <!-- Apple Pay -->
                                    @if (env('APP_APPLE_PAY_ON', 0) && session('device') == 'apple' && session('wallet_available', true))
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'apple_pay') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="apple_pay" @if(session('form.payment_type', 'mastercard') == 'apple_pay') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/apple_pay.svg') }}" class="payment-method-icon" alt="Apple Pay">
                                        <span class="payment-method-title">Apple Pay</span>
                                    </label>
                                    @endif

                                    <!-- Google Pay -->
                                    @if (env('APP_GOOGLE_PAY_ON', 0) && session('device') == 'android' && session('wallet_available', true))
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'google_pay') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="google_pay" @if(session('form.payment_type', 'mastercard') == 'google_pay') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/google_pay.svg') }}" class="payment-method-icon" alt="Google Pay">
                                        <span class="payment-method-title">Google Pay</span>
                                    </label>
                                    @endif

                                    <!-- Revolut, Wise, N26, Open Banking -->
                                    @if (env('APP_OPEN_BANKING_ON', 0) && session('open_banking_available', true) && in_array(session('form.billing_country', session('location.country')), ["AT", "BE", "BG", "HR", "CY", "CZ", "DK", "EE", "FI", "FR", "DE", "GR", "HU", "IE", "IT", "LV", "LT", "LU", "MT", "NL", "PL", "PT", "RO", "SK", "SI", "ES", "SE"]))
                                        <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'revolut') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                            <input type="radio" name="payment_type" value="revolut" @if(session('form.payment_type', 'mastercard') == 'revolut') checked @endif>
                                            <img src="{{ asset('style_checkout/images/icons/revolut.svg') }}" class="payment-method-icon" alt="Revolut">
                                            <div class="payment-method-info">
                                                <span class="payment-method-title">Revolut</span>
                                                <span class="payment-discount">-5% off</span>
                                            </div>
                                        </label>

                                        <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'wise') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                            <input type="radio" name="payment_type" value="wise" @if(session('form.payment_type', 'mastercard') == 'wise') checked @endif>
                                            <img src="{{ asset('style_checkout/images/icons/wise.svg') }}" class="payment-method-icon" alt="Wise">
                                            <div class="payment-method-info">
                                                <span class="payment-method-title">Wise</span>
                                                <span class="payment-discount">-5% off</span>
                                            </div>
                                        </label>

                                        <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'n26') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                            <input type="radio" name="payment_type" value="n26" @if(session('form.payment_type', 'mastercard') == 'n26') checked @endif>
                                            <img src="{{ asset('style_checkout/images/icons/n26.svg') }}" class="payment-method-icon" alt="N26">
                                            <div class="payment-method-info">
                                                <span class="payment-method-title">N26</span>
                                                <span class="payment-discount">-5% off</span>
                                            </div>
                                        </label>

                                        <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'open_banking') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                            <input type="radio" name="payment_type" value="open_banking" @if(session('form.payment_type', 'mastercard') == 'open_banking') checked @endif>
                                            <img src="{{ asset('style_checkout/images/icons/de_rotating_40x40.gif') }}" class="payment-method-icon" alt="Instant Bank Transfer">
                                            <div class="payment-method-info">
                                                <span class="payment-method-title">Instant Bank Transfer</span>
                                                <span class="payment-discount">-5% off</span>
                                                <span class="payment-subtext">{{ __('text.checkout_open_banking_subtext') }}</span>
                                            </div>
                                        </label>
                                    @endif

                                    <!-- Cash App -->
                                    @if (env('APP_CASHAPP_ON', 0) == 1 && session('form.billing_country', session('location.country')) == "US")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'cashapp') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="cashapp" @if(session('form.payment_type', 'mastercard') == 'cashapp') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/cashapp.svg') }}" class="payment-method-icon" alt="Cash App">
                                        <span class="payment-method-title">Cash App</span>
                                    </label>
                                    @endif

                                    <!-- Zelle -->
                                    @if (env('APP_ZELLE_ON', 0) && session('form.billing_country', session('location.country')) == "US")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'zelle') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="zelle" @if(session('form.payment_type', 'mastercard') == 'zelle') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/zelle.svg') }}" class="payment-method-icon" alt="ZELLE">
                                        <span class="payment-method-title">ZELLE</span>
                                    </label>
                                    @endif

                                    <!-- PayPal -->
                                    @if (env('APP_PAYPAL_ON', 0) && session('form.billing_country', session('location.country')) == "US")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'paypal') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="paypal" @if(session('form.payment_type', 'mastercard') == 'paypal') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/paypal.svg') }}" class="payment-method-icon" alt="Paypal">
                                        <span class="payment-method-title">Paypal</span>
                                    </label>
                                    @endif

                                    <!-- SEPA Local -->
                                    @if (env('APP_SEPA_LOCAL_ON', 0) && in_array(session('form.billing_country', session('location.country')), ["AT", "BE", "BG", "HR", "CY", "CZ", "DK", "EE", "FI", "FR", "DE", "GR", "HU", "IE", "IT", "LV", "LT", "LU", "MT", "NL", "PL", "PT", "RO", "SK", "SI", "ES", "SE", "NO", "IS", "LI", "CH", "GB", "MC", "SM", "AD", "VA"]))
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'sepa_local') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="sepa_local" @if(session('form.payment_type', 'mastercard') == 'sepa_local') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/sepa.svg') }}" class="payment-method-icon" alt="SEPA">
                                        <span class="payment-method-title">SEPA</span>
                                    </label>
                                    @endif

                                    <!-- SWIFT USD -->
                                    @if (env('APP_USD_SWIFT_ON', 0))
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'usd_swift') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="usd_swift" @if(session('form.payment_type', 'mastercard') == 'usd_swift') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/swift.svg') }}" class="payment-method-icon" alt="SWIFT USD">
                                        <span class="payment-method-title">SWIFT USD</span>
                                    </label>
                                    @endif

                                    <!-- SWIFT GBP -->
                                    @if (env('APP_GBP_SWIFT_ON', 0) && session('form.billing_country', session('location.country')) ==  "GB")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'gbp_swift') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="gbp_swift" @if(session('form.payment_type', 'mastercard') == 'gbp_swift') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/swift.svg') }}" class="payment-method-icon" alt="SWIFT GBP">
                                        <span class="payment-method-title">SWIFT GBP</span>
                                    </label>
                                    @endif

                                    <!-- FPS -->
                                    @if (env('APP_FPS_ON', 0) && session('form.billing_country', session('location.country')) ==  "GB")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'fps') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="fps" @if(session('form.payment_type', 'mastercard') == 'fps') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/fps.svg') }}" class="payment-method-icon" alt="FPS">
                                        <span class="payment-method-title">FPS</span>
                                    </label>
                                    @endif

                                    <!-- Domestic -->
                                    @if (env('APP_DOMESTIC_ON', 0) && session('form.billing_country', session('location.country')) == "AU")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'domestic') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="domestic" @if(session('form.payment_type', 'mastercard') == 'domestic') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/domestic.svg') }}" class="payment-method-icon" alt="Domestic">
                                        <span class="payment-method-title">Domestic</span>
                                    </label>
                                    @endif

                                    <!-- ACH -->
                                    @if (env('APP_ACH_ON', 0) && session('form.billing_country', session('location.country')) == "US")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'ach') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="ach" @if(session('form.payment_type', 'mastercard') == 'ach') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/ach_wire.svg') }}" class="payment-method-icon" alt="ACH / Wire">
                                        <span class="payment-method-title">ACH / Wire</span>
                                    </label>
                                    @endif

                                    <!-- Interac -->
                                    @if (env('APP_INTERAC_ON', 0) && session('form.billing_country', session('location.country')) == "CA")
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'interac') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="interac" @if(session('form.payment_type', 'mastercard') == 'interac') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/interac.svg') }}" class="payment-method-icon" alt="Interac / EFT">
                                        <span class="payment-method-title">Interac / EFT</span>
                                    </label>
                                    @endif

                                    <!-- Crypto -->
                                    @if ($service_enable)
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'crypto') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="crypto" @if(session('form.payment_type', 'mastercard') == 'crypto') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/crypto.svg') }}" class="payment-method-icon" alt="Crypto">
                                        <div class="payment-method-info">
                                            <span class="payment-method-title">Crypto</span>
                                            <span class="payment-discount">-15% off</span>
                                        </div>
                                    </label>
                                    @endif

                                    <!-- Amex, Discover, Visa -->
                                    @if (in_array(session('form.billing_country', session('location.country')), ["US", "CA"]) && session('total.checkout_total') < 350)
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'amex') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="amex" @if(session('form.payment_type', 'mastercard') == 'amex') checked @endif>
                                        <img src="{{ asset('style_checkout/images/pay-systems/amex.svg') }}" class="payment-method-icon" alt="Amex">
                                        <span class="payment-method-title">Amex</span>
                                    </label>
                                    @endif

                                    @if (in_array(session('form.billing_country', session('location.country')), ["US", "CA"]) && session('total.checkout_total') < 350)
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'discover') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="discover" @if(session('form.payment_type', 'mastercard') == 'discover') checked @endif>
                                        <img src="{{ asset('style_checkout/images/pay-systems/discover.svg') }}" class="payment-method-icon" alt="Discover">
                                        <span class="payment-method-title">Discover</span>
                                    </label>
                                    @endif

                                    @if (session('visa_error', false) == false)
                                    <label class="payment-method-panel @if(session('form.payment_type', 'mastercard') == 'visa') is_selected @endif @if($isPaymentLocked && session('form.payment_type') !== 'mastercard') disabled @endif">
                                        <input type="radio" name="payment_type" value="visa" @if(session('form.payment_type', 'mastercard') == 'visa') checked @endif>
                                        <img src="{{ asset('style_checkout/images/pay-systems/visa.svg') }}" class="payment-method-icon" alt="Visa">
                                        <span class="payment-method-title">Visa</span>
                                    </label>
                                    @endif

                                    {{-- Gift Card --}}
                                    @if ($giftCovers)
                                    <label class="payment-method-panel @if($currentPaymentType == 'gift_card') is_selected @endif">
                                        <input type="radio" name="payment_type" value="gift_card" @if($currentPaymentType == 'gift_card') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/gift.svg') }}" class="payment-method-icon" alt="Gift Card">
                                        <span class="payment-method-title">{{ __('text.common_gift_card') }}</span>
                                    </label>
                                    @endif

                                    {{-- Bonus Card --}}
                                    @if ($bonusCovers)
                                    <label class="payment-method-panel @if($currentPaymentType == 'bonus_card') is_selected @endif">
                                        <input type="radio" name="payment_type" value="bonus_card" @if($currentPaymentType == 'bonus_card') checked @endif>
                                        <img src="{{ asset('style_checkout/images/icons/payment_type/bonus.svg') }}" class="payment-method-icon" alt="Bonus Card">
                                        <span class="payment-method-title">{{ __('text.checkout_bonus_card') }}</span>
                                    </label>
                                    @endif

                                    <span class="poopuptext" id="myPopup9">{{__('text.checkout_not_selected')}}</span>
                                    @if ($ck('soft_payments'))
                                        <span class="ck-pay-hint" role="tooltip">{{ __('text.checkout_fill_details_hint') }}</span>
                                    @endif
                                </div>


                            {{-- </div> --}}
                        </div>
                        <div class="wrap select_crypt_currency" @if (session('form.payment_type', 'mastercard') != 'crypto') hidden @endif>
                            <div class="token-select" id="tokenSelect" aria-haspopup="listbox">
                                {{-- Поиск по криптовалютам --}}
                                <div class="crypto-search">
                                    <label class="sr-only" for="selectSearch">{{ __('text.checkout_crypto_search') }}</label>
                                    <input id="selectSearch" type="text" placeholder="{{ __('text.checkout_crypto_search') }}" autocomplete="off" />
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                {{-- Сетка с плитками --}}
                                <div class="crypto-grid" role="listbox"></div>
                                <input type="hidden" name="crypto_currency" />
                            </div>
                        </div>
                        <div class="enter-info__card-content" @if (!in_array(session('form.payment_type', 'mastercard'), $cardFormMethods)) hidden @endif>
                            <div class="enter-info__row">
                                <div class="enter-info__input poopup">
                                    <label for="card_numb" class="enter-info__label">{{__('text.checkout_card_number')}}</label>
                                    <span class="poopuptext" id="error_card_numb">{{__('text.checkout_wrong_card')}}</span>
                                    <input id="card_numb" data-card autocomplete="off" type="text" name="card_numb" class="input" value="{{ session('form.card_numb', '') }}">
                                    <img loading="lazy" class="enter-info__pay-systems hide"
                                        src="{{ asset('style_checkout/images/pay-systems/amex.svg') }}"
                                        width="33" height="20" alt="Awesome image">
                                </div>
                                <div class="enter-info__input poopup">
                                    <span class="poopuptext" id="error_bank_name">{{__('text.checkout_required')}}</span>
                                    <label for="bank_name" class="enter-info__label">{{__('text.checkout_bank_name')}}</label>
                                    <input id="bank_name" autocomplete="off" type="text" name="bank_name" class="input" value="{{ session('form.bank_name', '') }}">
                                </div>
                            </div>
                            <div class="enter-info__row enter-info__row--no-wrap">
                                <div class="enter-info__card-date poopup">
                                    <span class="poopuptext" id="error_expire_date">{{__('text.checkout_wrong_exp_date')}}</span>
                                    <div class="enter-info__select card_month">
                                        <select name="card_month" id = "card_month" name="card_month" class="form" data-pseudo-label="{{__('text.checkout_exp_date')}}" data-scroll>
                                            <option value="">MM</option>
                                            @foreach (range(1, 12) as $l)
                                                <option @selected($l == session('form.card_month', '')) value="{{ $l < 10 ? '0' . $l : $l }}">
                                                    {{ $l < 10 ? '0' . $l : $l }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="enter-info__select card_year">
                                        <select autocomplete="off" id = "card_year" name="card_year" class="form" data-scroll>
                                            <option value="" selected>YY</option>
                                            @foreach (range(now()->year, now()->year + 15) as $l)
                                                <option @selected($l == session('form.card_year', '')) value="{{ $l }}">{{ $l }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="enter-info__input enter-info__input--has-icon poopup">
                                    <span class="poopuptext" id="error_cvc_2">{{__('text.checkout_wrong_cvc')}}</span>
                                    <label for="cvc_2" class="enter-info__label">{{__('text.checkout_cvv')}}</label>
                                    <input id="cvc_2" autocomplete="off" type="number" name="cvc_2" class="input" data-card-cvc value="{{ session('form.cvc_2', '') }}">
                                    <img loading="lazy" class="enter-info__icon-input"
                                        src="{{ asset('style_checkout/images/icons/cvc-other.svg') }}" width="60"
                                        height="28" alt="Awesome image">
                                </div>
                            </div>
                            <button id="proccess" name="proccess" class="enter-info__button button">
                                <span>{{ $ckPlaceLabel }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                            {{-- <button id="proccess_google_pay" name="proccess" class="enter-info__button button" style="display: none">
                                <span>{{ __('text.checkout_sepa_text') }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button> --}}
                            {{-- <button id="proccess_apple_pay" name="proccess" class="enter-info__button button" style="display: none">
                                <span>{{ __('text.checkout_sepa_text') }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button> --}}
                        </div>
                        <div class="enter-info__crypto-content"  @if (session('form.payment_type', 'mastercard') != 'crypto') hidden @endif>
                            <div class="content-crypto">
                                {{-- <div class="content-crypto__items">
                                    <div class="content-crypto__item">
                                        <input id="cr_01" @checked(session('crypto.currency', '') == 'ETH_ETHEREUM') value="ETH_ETHEREUM" type="radio"
                                            name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_01">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-eth">
                                                </use>
                                            </svg>
                                            <span>Ethereum</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_02" @checked(session('crypto.currency', '') == 'BTC_BITCOIN') value="BTC_BITCOIN" type="radio"
                                            name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_02">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-btc">
                                                </use>
                                            </svg>
                                            <span>Bitcoin</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_03" @checked(session('crypto.currency', '') == 'USDT_TRON') value="USDT_TRON" type="radio"
                                            name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_03">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-trc20">
                                                </use>
                                            </svg>
                                            <span>USDT(TRC20)</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_04" @checked(session('crypto.currency', '') == 'USDT_ETHEREUM') value="USDT_ETHEREUM" type="radio"
                                            name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_04">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-erc20">
                                                </use>
                                            </svg>
                                            <span>USDT(ERC20)</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_05" @checked(session('crypto.currency', '') == 'LTC_LITECOIN') value="LTC_LITECOIN" type="radio"
                                            name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_05">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-ltc">
                                                </use>
                                            </svg>
                                            <span>Litecoin</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_06" @checked(session('crypto.currency', '') == 'TRX_TRON') value="TRX_TRON" type="radio" name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_06">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-trx">
                                                </use>
                                            </svg>
                                            <span>Tron</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_07" @checked(session('crypto.currency', '') == 'BNB_BSC') value="BNB_BSC" type="radio" name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_07">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-bnb">
                                                </use>
                                            </svg>
                                            <span>Binance Coin</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_08" @checked(session('crypto.currency', '') == 'TON_TON') value="TON_TON" type="radio" name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_08">
                                            <picture style="margin-bottom: 3px;">
                                                <source srcset="{{ asset('style_checkout/images/icons/ton.png') }}"
                                                    type="image/png">
                                                <img loading="lazy" class="product-about__img"
                                                    src="{{ asset('style_checkout/images/icons/ton.png') }}"
                                                    alt="TON" width="40" height="40" loading="lazy">
                                            </picture>
                                            <span>TON</span>
                                        </label>
                                    </div>
                                    <div class="content-crypto__item">
                                        <input id="cr_09" @checked(session('crypto.currency', '') == 'BUSD_BSC') value="BUSD_BSC" type="radio" name="crypt_currency">
                                        <label class="content-crypto__label" for="cr_08">
                                            <svg width="40" height="40">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-bnbu">
                                                </use>
                                            </svg>
                                            <span>Binance USD</span>
                                        </label>
                                    </div>
                                </div> --}}
                                <input type="hidden" id="pay_yes" value="0">
                                <input type="hidden" id="invoiceId" value="">
                                <div class="info_text_crypto" id="info_text_crypto" style="line-height: 24px" hidden>
                                    <div>{{__('text.checkout_crypto_text_1')}}</div>
                                    <div>{{__('text.checkout_crypto_text_2')}}</div>
                                    <ul style="padding-left: 40px; line-height: 24px">
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_0')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_1')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_2')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_3')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_4')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_5')}}</li>
                                        <li style="list-style: disc">{{__('text.checkout_crypto_li_6')}}</li>
                                    </ul>
                                </div>
                                <div style="text-align: center;" id="requisites_load" hidden>
                                    <img loading="lazy" src="{{ asset('style_checkout/images/loading.gif') }}">
                                </div>
                                <div id="requisites" @if (empty(session('crypto'))) hidden @endif>
                                    <div class="enter-info__note">
                                        <svg width="18" height="18">
                                            <use
                                                xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-time">
                                            </use>
                                        </svg>
                                        <p>{{__('text.checkout_invoice')}} <b id="timer">30:00</b></p>
                                    </div>
                                    <div class="content-crypto__details details-payment">
                                        <div class="details-payment__qr-code">
                                            <picture><img loading="lazy" id="qr_code" src="{{ session('crypto.qr') }}" width="140"
                                                    height="140" alt="Awesome image"></picture>
                                        </div>
                                        <div class="details-payment__rows">
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{__('text.checkout_amount')}}</h3>
                                                    <div class="details-payment__cells">
                                                        <span class="details-payment__amount"
                                                            id="crypto_total">{{ session('crypto.amount') }}</span>
                                                        <span class="details-payment__old-price"
                                                            id="crypto_price"> {{ $Currency::Convert(session('total.checkout_total', 0)) }} </span>
                                                        <span class="details-payment__price"
                                                            id="crypto_discount_price">{{ $Currency::Convert(session('crypto.crypto_total')) }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{__('text.checkout_funds')}}</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">{{ session('crypto.purse') }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="enter-info__note enter-info__note--has-offset">
                                        <p>{{__('text.checkout_payment_id')}} <span id="invoce_p">{{ session('crypto.invoiceId') }}</span></p>
                                    </div>
                                </div>
                            </div>
                            <button style="display: none;" type="button" class="enter-info__button button" id="paid" disabled>
                                <span>{{__('text.checkout_paid')}}</span>
                            </button>
                        </div>

                        <div class="enter-info__local_payment-content"  @if (!in_array(session('form.payment_type', 'mastercard'), ['sepa_local', 'fps', 'domestic', 'ach', 'interac', 'usd_swift', 'gbp_swift'])) hidden @endif>
                            <div class="content-local-payment" @if (!session()->has('local_payment')) hidden @endif>
                                <div class="details-payment__rows">
                                    <div class="details-payment__row details-payment__row--amount">
                                        <div class="details-payment__data" style="line-height: 25px">
                                            <h3 class="details-payment__title">Amount to pay</h3>
                                            <div class="details-payment__cells">
                                                <span style="font-weight: 600">{{ session('local_payment.currency') }}</span>
                                                <span id="amount" class="details-payment__amount">{{ session('local_payment.amount') }}</span>
                                            </div>
                                            <span class="details-payment__note">
                                                {{ __('text.local_payment_amount') }}
                                            </span>
                                        </div>
                                        <button type="button" class="details-payment__copy-button">
                                            <svg width="18" height="18">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                </use>
                                            </svg>
                                        </button>
                                        <div class="details-payment__tip">
                                            <svg width="18" height="18">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                </use>
                                            </svg>
                                            <span>{{__('text.checkout_copy')}}</span>
                                        </div>
                                    </div>
                                    <div class="details-payment__row details-payment__row--reference">
                                        <div class="details-payment__data" style="line-height: 25px">
                                            <h3 class="details-payment__title">Reference (Invoice number) - Enter this only</h3>
                                            <div class="details-payment__cells">
                                                <span id="ref_id" class="details-payment__amount">{{ session('local_payment.referer_id') }}</span>
                                            </div>
                                            <div class="details-payment__chips" aria-label="Reference examples">
                                                <span class="details-payment__chip details-payment__chip--do">
                                                    <span class="details-payment__chip-icon">✓</span>
                                                    <span class="details-payment__chip-label">DO:</span>
                                                    <span class="details-payment__chip-value">{{ session('local_payment.referer_id') }}</span>
                                                </span>
                                                <span class="details-payment__chip details-payment__chip--dont">
                                                    <span class="details-payment__chip-icon">×</span>
                                                    <span class="details-payment__chip-label">DON'T:</span>
                                                    <span class="details-payment__chip-value">INV-123456</span>
                                                </span>
                                                <span class="details-payment__chip details-payment__chip--dont">
                                                    <span class="details-payment__chip-icon">×</span>
                                                    <span class="details-payment__chip-label">DON'T:</span>
                                                    <span class="details-payment__chip-value">123456&nbsp;PRODUCT&nbsp;NAME</span>
                                                </span>
                                            </div>
                                            <span class="details-payment__note">
                                                {{ __('text.local_payment_reference') }}
                                            </span>
                                        </div>
                                        <button type="button" class="details-payment__copy-button">
                                            <svg width="18" height="18">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                </use>
                                            </svg>
                                        </button>
                                        <div class="details-payment__tip">
                                            <svg width="18" height="18">
                                                <use
                                                    xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                </use>
                                            </svg>
                                            <span>{{__('text.checkout_copy')}}</span>
                                        </div>
                                    </div>
                                    @foreach (session('local_payment.instructions', []) as $title => $data)
                                        <div class="details-payment__row">
                                            <div class="details-payment__data">
                                                <h3 class="details-payment__title">{{ $title }}</h3>
                                                <div class="details-payment__cells">
                                                    <span id="{{ strtolower($title) }}" class="details-payment__amount">{{ $data }}</span>
                                                </div>
                                            </div>
                                            <button type="button" class="details-payment__copy-button">
                                                <svg width="18" height="18">
                                                    <use
                                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                    </use>
                                                </svg>
                                            </button>
                                            <div class="details-payment__tip">
                                                <svg width="18" height="18">
                                                    <use
                                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                    </use>
                                                </svg>
                                                <span>{{__('text.checkout_copy')}}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button style="margin-top: 20px;" type="button" class="enter-info__button button" name="proccess" id="proccess_local_payment">
                                    <span>{{__('text.checkout_paid')}}</span>
                                </button>
                            </div>
                        </div>

                        @if (env('APP_SEPA_ON', 0) == 1 && in_array(session('location.country'), ["AT", "BE", "BG", "HR", "CY", "CZ", "DK", "EE", "FI", "FR", "DE", "GR", "HU", "IE", "IT", "LV", "LT", "LU", "MT", "NL", "PL", "PT", "RO", "SK", "SI", "ES", "SE", "NO", "IS", "LI", "CH", "GB", "MC", "SM", "AD", "VA"]))
                            <div class="enter-info__sepa-content"  @if (session('form.payment_type', 'mastercard') != 'sepa') hidden @endif>
                                <div class="content-sepa">
                                    <div id="sepa_requisites">
                                        <div class="details-payment__rows" style="margin-bottom: 30px;">
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{__('text.checkout_amount')}}:</h3>
                                                    <div class="details-payment__cells">
                                                        <span class="details-payment__amount" id="sepa_total">{{ $Currency::ConvertInEur(session('total.checkout_total', 0)) }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">Bank:</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">ING Romania</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">Account number:</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">RO30INGB0000999915318999</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">Company:</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">REXPRESS S.R.L.</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{ __('text.checkout_address') }}</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">Intrare GHEORGHE SIMIONESCU, Nr 19, Apt B 26, 014155 Bucuresti Sectorul 1, Bucharest, Romania</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="enter-info__button button" id="proccess_sepa">
                                    <span>{{__('text.checkout_paid')}}</span>
                                </button>
                                <button style="display: none;" type="submit" class="enter-info__button button"
                                    id="waiting">
                                    {{__('text.checkout_approving')}} <img loading="lazy" src="{{ asset('style_checkout/images/131.gif') }}"
                                        width="30px" height="30px">
                                </button>
                            </div>
                        @endif

                        @if (env('APP_ZELLE_ON', 0) == 1 && (session('location.country') == "US" || session('form.billing_country') == "US"))
                            <div class="enter-info__zelle-content"  @if (session('form.payment_type', 'mastercard') != 'zelle') hidden @endif>
                                <div class="content-zelle">
                                    <div id="zelle_requisites" @if (empty(session('zelle'))) hidden @endif>
                                        <div class="details-payment__rows" style="margin-bottom: 30px;">
                                            <div class="details-payment__row">
                                                <div class="details-payment__data" style="line-height: 2">
                                                    <p>{{ __('text.checkout_zelle_steps') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step1') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step2') }}</p>
                                                    <p>
                                                        {{ __('text.checkout_zelle_step3') }} <span id='zelle_email_text'></span>.
                                                        <ul style="margin-left: 45px">
                                                            <li style="list-style: disc">{{ __('text.checkout_zelle_step31') }} <span id="zelle_recipient_text"></span>.</li>
                                                            <li style="list-style: disc">{{ __('text.checkout_zelle_step32') }}</li>
                                                        </ul>
                                                    </p>
                                                    <p>{{ __('text.checkout_zelle_step4') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step5') }} <span>{{ session('total.checkout_total', 0)}}</span> USD.</p>
                                                    <p>{{ __('text.checkout_zelle_step61') }} <span id="zelle_orderId_text"></span> {{ __('text.checkout_zelle_step62') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step7') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step8') }}</p>
                                                    <p>{{ __('text.checkout_zelle_step9') }}</p>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    {{-- <h3 class="details-payment__title">Zelle {{ __('text.contact_us_name') }}:</h3> --}}
                                                    <h3 class="details-payment__title">{{ __('text.checkout_zelle_recipient') }}</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="zelle_recipient" class="details-payment__amount">{{ session('zelle.recipient', '') }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    {{-- <h3 class="details-payment__title">Zelle {{ __('text.contact_us_email') }}:</h3> --}}
                                                    <h3 class="details-payment__title">{{ __('text.contact_us_email') }}:</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="zelle_email" class="details-payment__amount">{{ session('zelle.email', '') }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{ __('text.checkout_zelle_order') }}</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="zelle_orderId" class="details-payment__amount">{{ session('zelle.orderId', 0) }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                            <div class="details-payment__row">
                                                <div class="details-payment__data">
                                                    <h3 class="details-payment__title">{{__('text.checkout_amount')}}:</h3>
                                                    <div class="details-payment__cells">
                                                        <span id="purse"
                                                            class="details-payment__amount">{{ session('total.checkout_total', 0) }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="details-payment__copy-button">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-copy">
                                                        </use>
                                                    </svg>
                                                </button>
                                                <div class="details-payment__tip">
                                                    <svg width="18" height="18">
                                                        <use
                                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-checkmark">
                                                        </use>
                                                    </svg>
                                                    <span>{{__('text.checkout_copy')}}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="enter-info__button button" id="proccess_zelle">
                                            <span>{{__('text.checkout_paid')}}</span>
                                        </button>
                                    </div>
                                </div>
                                <button type="button" class="enter-info__button button" id="get_zelle_data" @if(session('zelle')) style="display: none" @endif>
                                    <span>{{ __('text.checkout_zelle_continue') }}</span>
                                </button>
                            </div>
                        @endif

                        <div class="enter-info__bonus-card-content" @if (session('form.payment_type', 'mastercard') != 'bonus_card') hidden @endif>
                            <button id="proccess_bonus_card" name="proccess" class="enter-info__button button">
                                <span>{{ $ckPlaceLabel }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div>

                        <div class="enter-info__gift-card-content" @if (session('form.payment_type', 'mastercard') != 'gift_card') hidden @endif>
                            <button id="proccess_gift_card" name="proccess" class="enter-info__button button">
                                <span>{{ $ckPlaceLabel }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div>

                        <div class="enter-info__open-banking-content" @if (!in_array(session('form.payment_type', 'mastercard'), $openBankingMethods)) hidden @endif>
                            <button id="proccess_open_banking" name="proccess" class="enter-info__button button">
                                <span>{{ $ckPlaceLabel }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div>

                        <div class="enter-info__apple_pay-content" @if (in_array('apple_pay', $walletCardMethods) || session('form.payment_type', 'mastercard') != 'apple_pay') hidden @endif>
                            <button id="proccess_apple_pay" name="proccess" class="enter-info__button button">
                                <span>{{ __('text.checkout_sepa_text') }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div>

                        <div class="enter-info__google_pay-content" @if (in_array('google_pay', $walletCardMethods) || session('form.payment_type', 'mastercard') != 'google_pay') hidden @endif>
                            <button id="proccess_google_pay" name="proccess" class="enter-info__button button">
                                <span>{{ __('text.checkout_sepa_text') }}</span>
                                <svg width="18" height="18">
                                    <use
                                        xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                    </use>
                                </svg>
                            </button>
                        </div>

                        @if (env('APP_CASHAPP_ON', 0) == 1 && session('form.billing_country') == "US")
                            <div class="enter-info__cashapp-content" @if (session('form.payment_type', 'mastercard') != 'cashapp') hidden @endif>
                                <button id="proccess_cashapp" name="proccess" class="enter-info__button button">
                                    <span>{{ $ckPlaceLabel }}</span>
                                    <svg width="18" height="18">
                                        <use
                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                        </use>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        @if (env('APP_PAYPAL_ON', 0) == 1 && session('form.billing_country') == "US")
                            <div class="enter-info__paypal-content" @if (session('form.payment_type', 'mastercard') != 'paypal') hidden @endif>
                                <button id="proccess_paypal" name="proccess" class="enter-info__button button">
                                    <span>{{ $ckPlaceLabel }}</span>
                                    <svg width="18" height="18">
                                        <use
                                            xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-arr-left">
                                        </use>
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                    @if ($ck('trust_badges'))
                        <div class="ck-trust">
                            <div class="ck-trust__head">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" fill="currentColor"/>
                                    <path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                                <span>{{ __('text.checkout_secure_title') }}</span>
                            </div>
                            <div class="ck-trust__note">{{ __('text.checkout_secure_note') }}</div>
                            <div class="ck-trust__logos">
                                <img loading="lazy" src="{{ asset('style_checkout/images/partners/geotrust.svg') }}" width="72" height="24" alt="GeoTrust">
                                <img loading="lazy" src="{{ asset('style_checkout/images/partners/norton.svg') }}" width="56" height="32" alt="Norton">
                                <img loading="lazy" src="{{ asset('style_checkout/images/partners/comodo.svg') }}" width="72" height="24" alt="Comodo">
                                <img loading="lazy" src="{{ asset('style_checkout/images/partners/mcafee.svg') }}" width="64" height="20" alt="McAfee">
                            </div>
                        </div>
                    @endif
                </section>
            </div>
            <div class="popup_warning">
                <div class="popup_block">
                    <div class="popup_close_button">
                        <svg width="20" height="20">
                            <use xlink:href="{{ asset('style_checkout/images/icons/icons.svg') }}#svg-close"></use>
                        </svg>
                    </div>
                    <div class="popup_text">
                        {{__('text.checkout_card_warning')}}
                    </div>
                </div>
            </div>
        </form>
    </div>
    <script src="{{ asset_ver('style_checkout/js/app.js') }}"></script>
    <script src="{{ asset_ver('style_checkout/js/checkout-skins.js') }}"></script>
</main>
@if (config('checkout.switcher'))
    @include('checkout_parts.skin_switcher')
@endif
<footer class="footer">
    <div class="footer__container">
        <p class="footer__text">{{__('text.checkout_copyright')}} <br> {{__('text.checkout_ltd')}}</p>
    </div>
</footer>

<style>
    .timer1 {
        display: none;
    }

    .timer2 {
        display: none;
    }

    .popup_warning {
        display: none;
        position: fixed;
        z-index: 1000;
        top: 0;
        left: 0;
        bottom: 0;
        right: 0;
        padding: 1.875rem 0.625rem;
        -webkit-transition: visibility 0.8s ease 0s;
        transition: visibility 0.8s ease 0s;
    }

    .popup_block {
        background-color: var(--green);
        color: white;
        -webkit-box-flex: 1;
        -ms-flex: 1 1 auto;
        flex: 1 1 auto;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-orient: vertical;
        -webkit-box-direction: normal;
        -ms-flex-direction: column;
        flex-direction: column;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
        min-height: 10%;
        width: 40%;
        position: fixed;
        top: 40%;
        left: 37%;
    }

    .popup_close_button {
        position: absolute;
        top: 10px;
        right: 15px;
        cursor: pointer;
    }


    @media (min-width: 992px) {
        .timer1 {
            display: none;
        }

        .timer2 {
            display: block;
        }
    }

    @media (max-width: 991px) {
        .timer1 {
            display: block;
        }

        .timer2 {
            display: none;
        }
    }

    .tooltip span {
        border-radius: 5px 5px 5px 5px;
        visibility: hidden;
        opacity: 0;
        position: absolute;
        border-radius: 5px;
        animation: 50s show ease;
        transition: 1s;
        bottom: 40px;
        /* top:50px; */
    }

    @media (min-width: 25.625em) {
        .tooltip span {
            left: 110%;
        }
    }

    @media (min-width: 995px) {
        .page__content {
            width: 740px;
        }
    }

    .tooltip:hover span {
        visibility: visible;
        opacity: 0.6;
    }
</style>
