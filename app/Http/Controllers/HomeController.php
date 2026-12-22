<?php

namespace App\Http\Controllers;

use App\Helpers\RequestHelper;
use App\Models\Currency;
use App\Models\Language;
use App\Models\PhoneCodes;
use App\Models\ProductDesc;
use App\Services\ProductServices;
use App\Services\StatisticService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Phattarachai\LaravelMobileDetect\Agent;
use App\Services\CabinetService;
use App\Services\TrueServService;

class HomeController extends Controller
{
    public function index()
    {
        // $statisticPromise = StatisticService::SendStatistic('index');

        $design          = session('design') ? session('design') : config('app.design');
        $phone_codes     = PhoneCodes::all()->toArray();
        $page_properties = ProductServices::getPageProperties('main');
        $agent           = new Agent();

        $codes = $this->getAllCountryISO();
        $language_id = isset(Language::$languages[App::currentLocale()]) ? Language::$languages[App::currentLocale()] : Language::$languages['en'];

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $device = ProductServices::getDevice($agent);

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=main&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();


        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $first_letters = ProductServices::getFirstLetters();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        if (!in_array($design, ['design_7', 'design_8', 'design_17'])) {
            $bestsellers = ProductServices::GetBestsellers($design);
            $menu        = ProductServices::GetCategoriesWithProducts($design);

            return view(
                $design . '.index',
                [
                    'design'          => $design,
                    'bestsellers'     => $bestsellers,
                    'menu'            => $menu,
                    'phone_codes'     => $phone_codes,
                    'page_properties' => $page_properties,
                    'cur_category'    => '',
                    'agent'           => $agent,
                    'Language'        => Language::class,
                    'Currency'        => Currency::class,
                    'pixel'           => $pixel,
                    'first_letters'   => $first_letters,
                    'domain'          => $domain,
                    'web_statistic'   => $web_statistic,
                    'codes'           => json_encode($codes),
                ]
            );
        } elseif ($design == 'design_17') {
            return view(
                $design . '.index',
                [
                    'design'          => $design,
                    'phone_codes'     => $phone_codes,
                    'page_properties' => $page_properties,
                    'agent'           => $agent,
                    'Language'        => Language::class,
                    'Currency'        => Currency::class,
                    'pixel'           => $pixel,
                    'domain'          => $domain,
                    'web_statistic'   => $web_statistic,
                    'codes'           => json_encode($codes),
                ]
            );
        } elseif ($design == 'design_7') {
            $product_url = DB::table('product_desc')
                ->where('product_id', '=', 511)
                ->where('language_id', '=', $language_id)
                ->get(['url'])
                ->toArray();

            if (isset($product_url[0])) {
                $product = ProductServices::GetProductInfoByUrl($product_url[0]->url, $design);
            }

            return view(
                $design . '.index',
                [
                    'design'          => $design,
                    'product'         => $product,
                    'phone_codes'     => $phone_codes,
                    'page_properties' => $page_properties,
                    'cur_category'    => '',
                    'agent'           => $agent,
                    'Language'        => Language::class,
                    'Currency'        => Currency::class,
                    'pixel'           => $pixel,
                    'first_letters'   => $first_letters,
                    'domain'          => $domain,
                    'web_statistic'   => $web_statistic,
                    'codes'           => json_encode($codes),
                ]
            );
        } elseif ($design == 'design_8') {
            // $products_urls = ['viagra', 'cialis', 'levitra'];
            $product_ids = [285, 233, 255];

            $products_urls = DB::table('product_desc')
                ->whereIn('product_id', $product_ids)
                ->where('language_id', $language_id)
                ->orderByRaw("FIELD(product_id, " . implode(',', $product_ids) . ")")
                ->get(['url'])
                ->toArray();

            if (!empty($products_urls)) {
                foreach ($products_urls as $product_url) {
                    $products[$product_url->url] = ProductServices::GetProductInfoByUrl($product_url->url, $design);
                }
            }

            // $page_properties->title = 'EdSale - ' . $domain;
            return view(
                $design . '.index',
                [
                    'design'          => $design,
                    'products'        => $products,
                    'phone_codes'     => $phone_codes,
                    'page_properties' => $page_properties,
                    'cur_category'    => '',
                    'agent'           => $agent,
                    'Language'        => Language::class,
                    'Currency'        => Currency::class,
                    'pixel'           => $pixel,
                    'first_letters'   => $first_letters,
                    'domain'          => $domain,
                    'web_statistic'   => $web_statistic,
                    'codes'           => json_encode($codes),
                ]
            );
        }
    }

    public function first_letter($char)
    {
        $design      = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('first_letter');

        $products    = ProductServices::GetProductByFirstLetter($char, $design);
        $phone_codes = PhoneCodes::all()->toArray();
        $bestsellers = ProductServices::GetBestsellers($design);

        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('first_letter');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=first_letter&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.first_letter', [
            'design'          => $design,
            'products'        => $products,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'letter'          => $char,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function active($active)
    {
        $design      = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('active');

        if (in_array(App::currentLocale(), ['hant', 'hans', 'gr', 'arb', 'ja'])) {
            $active = str_replace(
                [__('text.text_aff_domain_1', [], 'en') . '_', '_' . __('text.text_aff_domain_2', [], 'en')],
                '',
                $active
            );
        } else {
            $active = str_replace([__('text.text_aff_domain_1') . '_', '_' . __('text.text_aff_domain_2')],
                '',
                $active);
        }


        $bestsellers = ProductServices::GetBestsellers($design);
        $phone_codes = PhoneCodes::all()->toArray();
        $menu        = ProductServices::GetCategoriesWithProducts($design);

        $products        = ProductServices::GetProductByActive($active, $design);
        $page_properties = ProductServices::getPageProperties('active');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        if (empty($products)) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        if (count($products) == 1) {
            foreach($products as $product) {
                return redirect(route('home.product', $product['url']));
            }
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=active&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        return view($design . '.active', [
            'design'          => $design,
            'products'        => $products,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'active'          => $active,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function category($category)
    {
        if (in_array(App::currentLocale(), ['hant', 'hans', 'gr', 'arb', 'ja'])) {
            $category = str_replace(
                [__('text.text_aff_domain_1', [], 'en') . '_', '_' . __('text.text_aff_domain_2', [], 'en')],
                '',
                $category
            );
        } else {
            $category = str_replace([__('text.text_aff_domain_1') . '_', '_' . __('text.text_aff_domain_2')],
                '',
                $category);
        }

        $design      = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('category');

        $bestsellers = ProductServices::GetBestsellers($design);
        $phone_codes = PhoneCodes::all()->toArray();
        $menu        = ProductServices::GetCategoriesWithProducts($design);

        $products      = ProductServices::GetCategoriesWithProducts($design, $category);

        if (empty($products)) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        $first_letters = ProductServices::getFirstLetters();
        $agent         = new Agent();
        $category      = str_replace('-', ' ', $category);

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        session(['category_name' => $category]);

        $page_properties = ProductServices::getPageProperties('category');

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=category&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.category', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'products'        => $products,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => $category,
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function disease($disease)
    {
        if (in_array(App::currentLocale(), ['hant', 'hans', 'gr', 'arb', 'ja'])) {
            $disease = str_replace(
                [__('text.text_aff_domain_1', [], 'en') . '_', '_' . __('text.text_aff_domain_2', [], 'en')],
                '',
                $disease
            );
        } else {
            $disease = str_replace([__('text.text_aff_domain_1') . '_', '_' . __('text.text_aff_domain_2')],
                '',
                $disease);
        }

        $design      = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('disease');

        $bestsellers = ProductServices::GetBestsellers($design);
        $phone_codes = PhoneCodes::all()->toArray();
        $menu        = ProductServices::GetCategoriesWithProducts($design);

        $products        = ProductServices::GetProductByDisease($disease, $design);
        $page_properties = ProductServices::getPageProperties('disease');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        if (empty($products)) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=disease&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.disease', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'products'        => $products,
            'disease'         => $disease,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function product($product)
    {
        $language_id = isset(Language::$languages[App::currentLocale()]) ? Language::$languages[App::currentLocale()] : Language::$languages['en'];

        if (is_numeric($product)) {
            $product_id = $product;

            $product_name_begin = DB::table('product_desc')
                ->where('product_id', '=', $product_id)
                ->where('language_id', '=', $language_id)
                ->get(['url'])
                ->toArray();

            if (empty($product_name_begin) || !isset($product_name_begin[0])) {
                if (env('APP_ERROR_PAGE')) {
                    return response()->view('404', ['design' => session('design', config('app.design'))], 404);
                } else {
                    return redirect(route('home.index'));
                }
            }

            $product = $product_name_begin[0]->url;
        }

        // if ($product == 'a-ret-gel') {
        //     $product = 'a-ret gel';
        // }

        if (request('landing', 0) == 1) {
            return $this->product_landing($product, 1);
        }

        // $statisticPromise = StatisticService::SendStatistic($product);

        $product_name = $product;

        if (in_array(App::currentLocale(), ['hant', 'hans', 'gr', 'arb', 'ja'])) {
            $product = str_replace(
                [__('text.text_aff_domain_1', [], 'en') . '_', '_' . __('text.text_aff_domain_2', [], 'en')],
                '',
                $product
            );
        } else {
            $product = str_replace([__('text.text_aff_domain_1') . '_', '_' . __('text.text_aff_domain_2')],
                '',
                $product);
        }

        $design          = session('design') ? session('design') : config('app.design');
        $page_properties = ProductServices::getProductProperties($product);

        $bestsellers = ProductServices::GetBestsellers($design);
        $menu        = ProductServices::GetCategoriesWithProducts($design);
        $phone_codes = PhoneCodes::all()->toArray();
        $product     = ProductServices::GetProductInfoByUrl($product, $design);

        if (in_array($design, ['design_7', 'design_8'])) {
            return redirect(route('home.index'));
        }

        if (empty($product['packs'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        if (!$product) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        $first_letters = ProductServices::getFirstLetters();
        $agent         = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $product_name = explode('-', $product_name);
        foreach ($product_name as $key => $val) {
            $product_name[$key] = ucfirst($val);
        }
        $product_name = implode(' ', $product_name);

        session(['product_name' => $product_name]);

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=product&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if ($product['id'] == 616 && ($design == 'design_15' || $design == 'design_16')) {
        if ($design == 'design_15' || $design == 'design_16') {
            $rec_dump = $bestsellers;
            array_shift($rec_dump);
            $recommendation = $rec_dump;
        } else {
            $recommendation = ProductServices::getProductRecommendation($product['id']);
        }

        return view($design . '.product', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'product'         => $product,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => $product['categories'][0]['name'] ?? '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
            'recommendation'  => $recommendation,
        ]);
    }

    public function product_landing($product, $landing)
    {
        if ($landing == 0) {
            return redirect()->route('home.product', $product);
        }

        $design = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            return redirect()->route('home.product', $product);
        }

        if (in_array(App::currentLocale(), ['hant', 'hans', 'gr', 'arb', 'ja'])) {
            $product = str_replace(
                [__('text.text_aff_domain_1', [], 'en') . '_', '_' . __('text.text_aff_domain_2', [], 'en')],
                '',
                $product
            );
        } else {
            $product = str_replace([__('text.text_aff_domain_1') . '_', '_' . __('text.text_aff_domain_2')],
                '',
                $product);
        }

        $product = ProductServices::GetProductInfoByUrl($product, $design);

        if (!$product) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        array_walk_recursive($product, function (&$value) {
            if (is_string($value)) {
                $value = str_replace("\\", "\\\\", $value);
                $value = str_replace("'", "\\'", $value);
                $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
            }
        });

        $agent   = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        // $product_name = explode('-', $product_name);
        // foreach ($product_name as $key => $val) {
        //     $product_name[$key] = ucfirst($val);
        // }
        // $product_name = implode(' ', $product_name);

        // session(['product_name' => $product_name]);

        // $page_properties = ProductServices::getPageProperties('product');
        // $product_properties_new = $product_properties_new[0];

        // if ($product_properties_new->title != '') {
        //     $page_properties->title = $product_properties_new->title;
        // }

        // if ($product_properties_new->keywords != '') {
        //     $page_properties->keyword = $product_properties_new->keywords;
        // }

        // if ($product_properties_new->description != '') {
        //     $page_properties->description = $product_properties_new->description;
        // }

        $queryParams = request()->only([
            'aff', 'saff', 'lang', 'curr', 'design',
            'keyword', 'refc', 'coupon', 'utm_source', 'utm_medium', 'utm_campaign', 'referer'
        ]);

        return response()
            ->view($design . '.landing', [
                'design'   => $design,
                'product'  => $product,
                'agent'    => $agent,
                'Currency' => Currency::class,
                'pixel'    => $pixel,
                'host'     => $_SERVER['SERVER_NAME'],
                'queryParams' => $queryParams ?? [],
            ])
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Content-Type', 'application/javascript');
    }

    public function about()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('about_us');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('about_us');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=about_us&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.about', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function help()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('faq');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('faq');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=faq&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.help', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function testimonials()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('testimonials');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('testimonials');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=testimonials&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.testimonials', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function delivery()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('shipping');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('shipping');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=shipping&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.delivery', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function moneyback()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('moneyback');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('moneyback');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=moneyback&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.moneyback', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function contact_us($default_subject = 0)
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('contact_us');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('contact_us');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $subjects = [
            0  => __('text.contact_us_subject_0'),
            1  => __('text.contact_us_subject_1'),
            2  => __('text.contact_us_subject_2'),
            3  => __('text.contact_us_subject_3'),
            4  => __('text.contact_us_subject_4'),
            5  => __('text.contact_us_subject_5'),
            6  => __('text.contact_us_subject_6'),
            7  => __('text.contact_us_subject_7'),
            8  => __('text.contact_us_subject_8'),
            9  => __('text.contact_us_subject_9'),
            10 => __('text.contact_us_subject_10'),
            11 => __('text.contact_us_subject_11'),
        ];

        $default_subject = 0;

        if (str_contains(request()->server('HTTP_REFERER'), 'search')) {
            $default_subject = 7;
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=contact_us&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.contact_us', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
            'subjects'        => $subjects,
            'default_subject' => $default_subject,
            'error_subject'   => __('text.contact_us_subject_0'),
        ]);
    }

    public function affiliate()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('affiliate');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('affiliate');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=affiliate&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.affiliate', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function login()
    {
        $design      = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // Встроенный кабинет включён — ведём покупателя в /account,
        // иначе старый флоу: login.blade.php → редирект на true-help.
        if (CabinetService::enabled()) {
            return redirect()->route('account.index');
        }

        // $statisticPromise = StatisticService::SendStatistic('login');

        $phone_codes = PhoneCodes::all()->toArray();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view('login', [
            'design'      => $design,
            'phone_codes' => $phone_codes,
            'Language'    => Language::class,
            'Currency'    => Currency::class,
            'pixel'       => $pixel
        ]);
    }

    public function language(Request $request, $locale)
    {
        $currentLocale = App::currentLocale();
        $lang = Language::GetLanguageByCountry($locale);

        session(['locale' => $lang]);

        $backUrl = $this->resolveRedirectUrl($request);

        if ($this->isAffDomainMode()) {
            $backUrl = $this->replaceAffDomainTexts($backUrl, $locale, $currentLocale);
        }

        return redirect()->to($backUrl);
    }

    public function language_with_url(Request $request, $url, $locale)
    {
        $currentLocale = App::currentLocale();
        $lang = Language::GetLanguageByCountry($locale);

        session(['locale' => $lang]);

        $backUrl = $this->resolveRedirectUrl($request, $url);

        if ($this->isAffDomainMode()) {
            $backUrl = $this->replaceAffDomainTexts($backUrl, $locale, $currentLocale);
        }

        return redirect()->to($backUrl);
    }

    public function currency(Request $request, $currency)
    {
        $currency = strtolower((string) $currency);
        $coef     = isset(Currency::$prefix[$currency]) ? Currency::GetCoef($currency) : null;

        if ($coef === null) {
            return redirect()->to($this->resolveRedirectUrl($request));
        }

        session([
            'currency'   => $currency,
            'currency_c' => $coef,
        ]);

        $backUrl = $this->resolveRedirectUrl($request);

        return redirect()->to($backUrl);
    }

    public function currency_with_url(Request $request, $url, $currency)
    {
        $currency = strtolower((string) $currency);
        $coef     = isset(Currency::$prefix[$currency]) ? Currency::GetCoef($currency) : null;

        if ($coef === null) {
            return redirect()->to($this->resolveRedirectUrl($request, $url));
        }

        session([
            'currency'   => $currency,
            'currency_c' => $coef,
        ]);

        $backUrl = $this->resolveRedirectUrl($request, $url);

        return redirect()->to($backUrl);
    }

    public function design($design)
    {
        if (in_array($design, [1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 15, 16, 17
        ])) {
            session(['design' => 'design_' . $design]);
        }

        return redirect()->route('home.index');
    }

    public function design_with_url($url, $design)
    {
        if (in_array($design, [1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 15, 16, 17
        ])) {
            session(['design' => 'design_' . $design]);
        }

        if ($url) {
            return redirect('/' . $url);
        } else {
            return redirect()->route('home.index');
        }
    }

    public function set_images($pill)
    {
        if ($pill) {
            $pill = str_replace('&', '-', (str_replace(' ', '-', strtolower(trim($pill)))));

            if (
                in_array(session('aff'), [1799, 1947, 1952, 1957]) ||
                in_array(env('APP_AFF'), [1799, 1947, 1952, 1957])
            ) {
                $parts = explode('_', $pill, 2);
                $pill  = $parts[1] ?? $pill;
            }

            $safari = false;

            $userAgent = request()->userAgent() ?? '';
            $water_string = request()->getHost();

            if (
                str_contains($userAgent, 'iPhone') ||
                str_contains($userAgent, 'iPad') ||
                str_contains($userAgent, 'iPod') ||
                str_contains($userAgent, 'Macintosh')
            ) {
                if (
                    file_exists(public_path() . "/images/" . $pill . ".png") &&
                    file_get_contents(public_path() . "/images/" . $pill . ".png") !== "error"
                ) {
                    $safari = true;

                    return response(
                        file_get_contents(public_path() . "/images/" . $pill . ".png")
                    )->header(
                        'Content-type',
                        'image/png'
                    );
                } else {
                    $server_answer = file_get_contents(
                        'https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' .
                        $pill .
                        '&img=png&url=' .
                        $water_string
                    );

                    file_put_contents(
                        public_path() . "/images/" . $pill . ".png",
                        $server_answer
                    );

                    $temp = file_get_contents(
                        public_path() . "/images/" . $pill . ".png"
                    );

                    if ($temp != "error") {
                        $safari = true;

                        return response($temp)->header(
                            'Content-type',
                            'image/png'
                        );
                    }
                }

                if (!$safari) {
                    if (
                        file_exists(public_path() . "/images/" . $pill . ".jpg") &&
                        file_get_contents(public_path() . "/images/" . $pill . ".jpg") !== "error"
                    ) {
                        $safari = true;

                        return response(
                            file_get_contents(public_path() . "/images/" . $pill . ".jpg")
                        )->header(
                            'Content-type',
                            'image/png'
                        );
                    } else {
                        $server_answer = file_get_contents(
                            'https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' .
                            $pill .
                            '&img=jpg&url=' .
                            $water_string
                        );

                        file_put_contents(
                            public_path() . "/images/" . $pill . ".jpg",
                            $server_answer
                        );

                        $temp = file_get_contents(
                            public_path() . "/images/" . $pill . ".jpg"
                        );

                        if ($temp != "error") {
                            $safari = true;

                            return response($temp)->header(
                                'Content-type',
                                'image/png'
                            );
                        }
                    }
                }

                if (!$safari) {
                    if (
                        file_exists(public_path() . "/images/" . $pill . ".jpeg") &&
                        file_get_contents(public_path() . "/images/" . $pill . ".jpeg") !== "error"
                    ) {
                        $safari = true;

                        return response(
                            file_get_contents(public_path() . "/images/" . $pill . ".jpeg")
                        )->header(
                            'Content-type',
                            'image/png'
                        );
                    } else {
                        $server_answer = file_get_contents(
                            'https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' .
                            $pill .
                            '&img=jpeg&url=' .
                            $water_string
                        );

                        file_put_contents(
                            public_path() . "/images/" . $pill . ".jpeg",
                            $server_answer
                        );

                        $temp = file_get_contents(
                            public_path() . "/images/" . $pill . ".jpeg"
                        );

                        if ($temp != "error") {
                            $safari = true;

                            return response($temp)->header(
                                'Content-type',
                                'image/png'
                            );
                        }
                    }
                }
            } else {
                if (
                    file_exists(public_path() . "/images/" . $pill . ".webp") &&
                    file_get_contents(public_path() . "/images/" . $pill . ".webp") !== "error"
                ) {
                    return response(
                        file_get_contents(public_path() . "/images/" . $pill . ".webp")
                    )->header(
                        'Content-type',
                        'image/png'
                    );
                } else {
                    $server_answer = file_get_contents(
                        'https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' .
                        $pill .
                        '&img=webp&url=' .
                        $water_string
                    );

                    file_put_contents(
                        public_path() . "/images/" . $pill . ".webp",
                        $server_answer
                    );

                    $temp = file_get_contents(
                        public_path() . "/images/" . $pill . ".webp"
                    );

                    if ($temp != "error") {
                        $safari = true;

                        return response($temp)->header(
                            'Content-type',
                            'image/png'
                        );
                    }
                }
            }
        } else {
            echo "SERVER ERROR";
        }
    }

    private function resolveRedirectUrl(Request $request, ?string $url = null): string
    {
        $homeUrl = route('home.index');

        if (!empty($url)) {
            $candidate = url('/' . ltrim($url, '/'));
        } else {
            $candidate = session('last_page', $homeUrl);
        }

        if (empty($candidate)) {
            return $homeUrl;
        }

        $candidate = $this->normalizeInternalUrl($candidate, $homeUrl);

        if ($candidate === $request->fullUrl()) {
            return $homeUrl;
        }

        $path = parse_url($candidate, PHP_URL_PATH) ?: '/';

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $blockedExtensions = [
            'svg',
            'png',
            'jpg',
            'jpeg',
            'webp',
            'gif',
            'ico',
            'css',
            'js',
            'map',
            'json',
            'xml',
            'txt',
        ];

        if (in_array($extension, $blockedExtensions, true)) {
            return $homeUrl;
        }

        $blockedParts = [
            '/lang=',
            '/curr=',
            '/design=',
            '/set_images/',

            '/login',
            '/svg/',
            '/.well-known/',
            '/sw.js',
            '/manifest.json',
            '/manifest.webmanifest',
            '/favicon',
            '/robots.txt',
            '/sitemap',
            '/push/save_push',
            '/pwa/install-event',
            '/debugbar/',
            '/vendor/',
            '/build/',
            '/assets/',
            '/css/',
            '/js/',
            '/storage/',
            '/pwa/install_page',
            '/checkup'
        ];

        foreach ($blockedParts as $part) {
            if (strpos($path, $part) !== false || strpos($candidate, $part) !== false) {
                return $homeUrl;
            }
        }

        return $candidate;
    }

    private function normalizeInternalUrl(string $url, string $fallback): string
    {
        if (!preg_match('#^https?://#i', $url)) {
            $url = url('/' . ltrim($url, '/'));
        }

        $targetHost = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url(url('/'), PHP_URL_HOST);

        if ($targetHost && $appHost && $targetHost !== $appHost) {
            return $fallback;
        }

        return $url;
    }

    private function isAffDomainMode(): bool
    {
        return in_array(session('aff'), [1799, 1947, 1952, 1957], true)
            || in_array((int) env('APP_AFF'), [1799, 1947, 1952, 1957], true);
    }

    private function replaceAffDomainTexts(string $backUrl, string $locale, string $currentLocale): string
    {
        if (in_array($locale, ['hant', 'hans', 'gr', 'arb', 'ja'], true)) {
            $newText1 = __('text.text_aff_domain_1', [], 'en');
            $newText2 = __('text.text_aff_domain_2', [], 'en');
        } else {
            $newText1 = __('text.text_aff_domain_1', [], $locale);
            $newText2 = __('text.text_aff_domain_2', [], $locale);
        }

        if (in_array($currentLocale, ['hant', 'hans', 'gr', 'arb', 'ja'], true)) {
            $oldText1 = __('text.text_aff_domain_1', [], 'en');
            $oldText2 = __('text.text_aff_domain_2', [], 'en');
        } else {
            $oldText1 = __('text.text_aff_domain_1', [], $currentLocale);
            $oldText2 = __('text.text_aff_domain_2', [], $currentLocale);
        }

        $backUrl = str_replace($oldText1, $newText1, $backUrl);
        $backUrl = str_replace($oldText2, $newText2, $backUrl);

        return $backUrl;
    }

    public function request_call(Request $request)
    {
        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $phone = $request->phone;

        $error = 0;
        if (empty($phone)) {
            $error = 1;
        }

        $data = [
            'method'     => 'send_request',
            'phone'      => $phone,
            'shop'       => $domain,
            'aff'        => session('aff', 0),
            'ip'         => request()->headers->get('cf-connecting-ip') ? request()->headers->get(
                'cf-connecting-ip'
            ) : $request->ip(),
            'user_agent' => $request->userAgent()
        ];

        if (!$error) {
            $response = [];
            if (TrueServService::available()) {
                try {
                    $response = Http::timeout(3)->post(
                        'http://' . TrueServService::host() . '/support/messages/phone_request.php',
                        $data
                    );

                    if ($response->successful()) {
                        // Обработка успешного ответа
                        $response = json_decode($response, true);
                    } else {
                        // Обработка ответа с ошибкой (4xx или 5xx)
                        Log::error("Сервис вернул ошибку: " . $response->status());
                        $responseData = ['error' => 'Service returned an error'];
                    }
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error("Ошибка подключения: " . $e->getMessage());
                } catch (\Illuminate\Http\Client\RequestException $e) {
                    // Обработка ошибок запроса, таких как таймаут или недоступность
                    Log::error("Ошибка HTTP-запроса: " . $e->getMessage());
                    $responseData = ['error' => 'Service unavailable'];
                }
            }
        } else {
            $response = [
                'status' => 'error',
                'text'   => __('text.errors_empty_field')
            ];
        }

        return json_encode($response);
    }

    public function request_subscribe(Request $request)
    {
        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $email = $request->email;

        $error = 0;
        if (empty($email)) {
            $error = 1;
        }

        if (!preg_match('|([a-z0-9_\.\-]{1,20})@([a-z0-9\.\-]{1,20})\.([a-z]{2,4})|is', $email)) {
            $error = 2;
        }

        $data = [
            'method'     => 'subscribe',
            'email'      => $email,
            'shop'       => $domain,
            'aff'        => session('aff', 0),
            'ip'         => request()->headers->get('cf-connecting-ip') ? request()->headers->get(
                'cf-connecting-ip'
            ) : $request->ip(),
            'user_agent' => $request->userAgent()
        ];

        if (!$error) {
            $response = [];
            if (TrueServService::available()) {
                try {
                    $response = Http::timeout(3)->post(
                        'http://' . TrueServService::host() . '/support/messages/subscribe.php',
                        $data
                    );

                    if ($response->successful()) {
                        // Обработка успешного ответа
                        $response = json_decode($response, true);
                    } else {
                        // Обработка ответа с ошибкой (4xx или 5xx)
                        Log::error("Сервис вернул ошибку: " . $response->status());
                        $responseData = ['error' => 'Service returned an error'];
                    }
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error("Ошибка подключения: " . $e->getMessage());
                } catch (\Illuminate\Http\Client\RequestException $e) {
                    // Обработка ошибок запроса, таких как таймаут или недоступность
                    Log::error("Ошибка HTTP-запроса: " . $e->getMessage());
                    $responseData = ['error' => 'Service unavailable'];
                }
            }
        } else {
            if ($error == 1) {
                $response = [
                    'status' => 'error',
                    'text'   => __('text.errors_empty_field')
                ];
            } else {
                if ($error == 2) {
                    $response = [
                        'status' => 'error',
                        'text'   => __('text.errors_wrong_email')
                    ];
                }
            }
        }

        return json_encode($response);
    }

    public function request_contact_us(Request $request)
    {
        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $name       = $request->name;
        $email      = $request->email;
        $subject_id = $request->subject;
        $message    = $request->message;
        $captcha    = $request->captcha;

        $error = 0;

        if (empty($name)) {
            $error = 1;
        }
        if (empty($email)) {
            $error = 1;
        } else {
            if (!preg_match('|([a-z0-9_\.\-]{1,20})@([a-z0-9\.\-]{1,20})\.([a-z]{2,4})|is', $email)) {
                $error = 2;
            }
        }
        if (empty($captcha)) {
            $error = 1;
        } elseif (!captcha_check($captcha)) {
            $error = 3;
        }

        $subject_text = [
            1  => 'Change Shipping Address',
            2  => 'Reprocess My Credit Card',
            3  => 'Unsubscribe',
            4  => 'Cancel Order',
            5  => 'Order Status',
            6  => 'Shipping Delay',
            7  => 'Add New Product',
            8  => 'Advertising',
            9  => 'Wholesale',
            10 => 'Affiliate program',
            11 => 'Other',
        ];

        $data = [
            'page'                => 'contact',
            'name'                => $name,
            'email'               => $email,
            'subject'             => in_array($subject_id, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
            ) ? $subject_text[$subject_id] : '',
            'message'             => $message,
            'url_from'            => $domain,
            'aff'                 => session('aff', 0),
            'customer_ip'         => request()->headers->get('cf-connecting-ip') ? request()->headers->get(
                'cf-connecting-ip'
            ) : $request->ip(),
            'customer_user_agent' => $request->userAgent(),
        ];

        if (!$error) {
            $response = [];
            if (TrueServService::available()) {
                try {
                    $response = Http::timeout(3)->post(
                        'http://' . TrueServService::host() . '/support/messages/messages_new.php',
                        $data
                    );

                    if ($response->successful()) {
                        // Обработка успешного ответа
                        $response = json_decode($response, true);
                    } else {
                        // Обработка ответа с ошибкой (4xx или 5xx)
                        Log::error("Сервис вернул ошибку: " . $response->status());
                        $responseData = ['error' => 'Service returned an error'];
                    }
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error("Ошибка подключения: " . $e->getMessage());
                } catch (\Illuminate\Http\Client\RequestException $e) {
                    // Обработка ошибок запроса, таких как таймаут или недоступность
                    Log::error("Ошибка HTTP-запроса: " . $e->getMessage());
                    $responseData = ['error' => 'Service unavailable'];
                }
            }
        } else {
            if ($error == 1) {
                $response = [
                    'status' => 'error',
                    'text'   => __('text.errors_empty_field')
                ];
            } else {
                if ($error == 2) {
                    $response = [
                        'status' => 'error',
                        'text'   => __('text.errors_wrong_email')
                    ];
                } else {
                    if ($error == 3) {
                        $response = [
                            'status' => 'error',
                            'text'   => __('text.errors_wrong_captcha_value')
                        ];
                    }
                }
            }
            $response['new_captcha'] = captcha_src();
        }

        return json_encode($response);
    }

    public function request_affiliate(Request $request)
    {
        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $name    = $request->name;
        $email   = $request->email;
        $jabber  = $request->jabber;
        $message = $request->message;
        $captcha = $request->captcha;

        $error = 0;

        if (empty($name)) {
            $error = 1;
        }

        if (empty($jabber)) {
            $error = 1;
        }

        if (empty($email)) {
            $error = 1;
        } else {
            if (!preg_match('|([a-z0-9_\.\-]{1,20})@([a-z0-9\.\-]{1,20})\.([a-z]{2,4})|is', $email)) {
                $error = 2;
            }
        }

        if (empty($captcha)) {
            $error = 1;
        } elseif (!captcha_check($captcha)) {
            $error = 3;
        }

        $data = [
            'page'                => 'affiliate',
            'name'                => $name,
            'email'               => $email,
            'jabber'              => $jabber,
            'message'             => $message,
            'url_from'            => $domain,
            'aff'                 => session('aff', 0),
            'customer_ip'         => request()->headers->get('cf-connecting-ip') ? request()->headers->get(
                'cf-connecting-ip'
            ) : $request->ip(),
            'customer_user_agent' => $request->userAgent(),
        ];

        if (!$error) {
            $response = [];
            if (TrueServService::available()) {
                try {
                    $response = Http::timeout(3)->post(
                        'http://' . TrueServService::host() . '/support/messages/messages_new.php',
                        $data
                    );

                    if ($response->successful()) {
                        // Обработка успешного ответа
                        $response = json_decode($response, true);
                    } else {
                        // Обработка ответа с ошибкой (4xx или 5xx)
                        Log::error("Сервис вернул ошибку: " . $response->status());
                        $responseData = ['error' => 'Service returned an error'];
                    }
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error("Ошибка подключения: " . $e->getMessage());
                } catch (\Illuminate\Http\Client\RequestException $e) {
                    // Обработка ошибок запроса, таких как таймаут или недоступность
                    Log::error("Ошибка HTTP-запроса: " . $e->getMessage());
                    $responseData = ['error' => 'Service unavailable'];
                }
            }
        } else {
            if ($error == 1) {
                $response = [
                    'status' => 'error',
                    'text'   => __('text.errors_empty_field')
                ];
            } else {
                if ($error == 2) {
                    $response = [
                        'status' => 'error',
                        'text'   => __('text.errors_wrong_email')
                    ];
                } else {
                    if ($error == 3) {
                        $response = [
                            'status' => 'error',
                            'text'   => __('text.errors_wrong_captcha_value')
                        ];
                    }
                }
            }
            $response['new_captcha'] = captcha_src();
        }

        return json_encode($response);
    }

    public function request_login(Request $request)
    {
        $captcha = $request->captcha;
        $email   = $request->email;
        $result  = [
            'status' => 'error',
            'text'   => __('text.errors_empty_field')
        ];

        if (!$captcha || !$email) {
            return json_encode($result);
        }

        $keyRow = DB::table('shop_keys')->where('name_key', '=', 'profile_key')->first('key_data');
        if (!$keyRow || empty($keyRow->key_data)) {
            Log::error('request_login: missing profile_key in shop_keys');
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if (!TrueServService::available()) {
            Log::warning('request_login: true-serv unavailable (DNS)');
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        try {
            $httpResponse = Http::timeout(10)->post('https://' . TrueServService::host() . '/api/customer_api_new.php', [
                "email"  => $email,
                'method' => 'login',
                'key'    => $keyRow->key_data
            ]);
            $response = json_decode($httpResponse, true);
        } catch (\Throwable $e) {
            Log::error('request_login HTTP error: ' . $e->getMessage());
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if (!is_array($response) || !isset($response['status'])) {
            Log::error('request_login: bad API response: ' . substr((string) $httpResponse, 0, 500));
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if ($response['status'] == 'ERROR') {
            if (($response['message'] ?? null) == 'Unknown customer!') {
                // $result = [
                //     'status' => 'error',
                //     'text'   => __('text.login_email_unknow')
                // ];
                $result = [
                    'status' => 'error',
                    'text'   => 'Error'
                ];
            } else {
                $result = [
                    'status' => 'error',
                    'text'   => $response['message'] ?? 'Error'
                ];
            }
        } elseif ($response['status'] == 'OK') {
            if (($response['message'] ?? null) == 'NEED_CODE') {
                $result = [
                    'status' => 'need_code',
                    'text'   => 'need code'
                ];
            }
            if (($response['message'] ?? null) == 'Access is allowed!') {
                $_SESSION['user'] = $response['uid'] ?? null;
                $lang             = App::currentLocale();
                if ($lang === 'gr') {
                    $lang = 'el';
                }
                if ($lang === 'arb') {
                    $lang = 'ar';
                }

                $result = [
                    'status' => 'success',
                    'url' => 'https://true-help.com/orders.php?eai=' . rawurlencode($response['uid'] ?? '') . '&lang=' . $lang,
                ];
            }
        }

        return json_encode($result);
    }

    public function verify_profile(Request $request)
    {
        $verify_code = $request->verify_code;
        $email   = $request->email;
        $result  = [
            'status' => 'error',
            'text'   => __('text.errors_empty_field')
        ];

        if (!$verify_code || !$email) {
            return json_encode($result);
        }

        $keyRow = DB::table('shop_keys')->where('name_key', '=', 'profile_key')->first('key_data');
        if (!$keyRow || empty($keyRow->key_data)) {
            Log::error('verify_profile: missing profile_key in shop_keys');
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if (!TrueServService::available()) {
            Log::warning('verify_profile: true-serv unavailable (DNS)');
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        try {
            $httpResponse = Http::timeout(10)->post('https://' . TrueServService::host() . '/api/customer_api_new.php', [
                "email"  => $email,
                'code' => $verify_code,
                'method' => 'verify_code',
                'key'    => $keyRow->key_data
            ]);
            $response = json_decode($httpResponse, true);
        } catch (\Throwable $e) {
            Log::error('verify_profile HTTP error: ' . $e->getMessage());
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if (!is_array($response) || !isset($response['status'])) {
            Log::error('verify_profile: bad API response: ' . substr((string) $httpResponse, 0, 500));
            $result['text'] = 'Service unavailable';

            return json_encode($result);
        }

        if ($response['status'] == 'ERROR') {
            $result = [
                'status' => 'error',
                'text'   => $response['message'] ?? 'Error'
            ];
        } elseif ($response['status'] == 'OK') {
            if (($response['message'] ?? null) == 'Access is allowed!') {
                $_SESSION['user'] = $response['uid'] ?? null;
                $lang             = App::currentLocale();
                if ($lang === 'gr') {
                    $lang = 'el';
                }
                if ($lang === 'arb') {
                    $lang = 'ar';
                }

                $result = [
                    'status' => 'success',
                    'url' => 'https://true-help.com/orders.php?eai=' . rawurlencode($response['uid'] ?? '') . '&lang=' . $lang,
                ];
            }
        }

        return json_encode($result);
    }

    public function check_code(Request $request)
    {
        $captcha = $request->input('captcha');

        $check = is_string($captcha) && $captcha !== '' && captcha_check($captcha);

        if ($check) {
            session(['captcha_passed_at' => time()]);

            $result = [
                'result' => $check
            ];
        } else {
            $result = [
                'result'      => $check,
                'new_captcha' => captcha_src()
            ];
        }

        return json_encode($result);
    }

    public function pwa_info(Request $request)
    {
        $fp = @fsockopen(TrueServService::host(), 80, $errno, $errstr, 30);
        if (!$fp) {
            // echo "$errstr ($errno)\n";
        } else {
            $out = "GET /stat/catalog?" . $request->params . " HTTP/1.1\r\n";
            $out .= "Host: " . TrueServService::host() . "\r\n";
            $out .= "User-Agent: " . $_SERVER['HTTP_USER_AGENT'] . "\r\n";
            $out .= "Connection: Close\r\n\r\n";
            fwrite($fp, $out);
            fclose($fp);
        }
    }

    public function save_push_data(Request $request)
    {
        $agent        = new Agent();
        $errors       = [];

        $ip           = RequestHelper::GetUserIp();
        $country_code = strtoupper(session('location.country', ''));
        $aff          = intval(session('aff') ? session('aff') : config('app.aff', 0));
        $saff         = intval(session('saff', 0));
        $user_agent   = $agent->getUserAgent();

        $method       = $request->method ? $request->method : 'save';

        $push_info    = $request->push_info;
        $shop_url     = $request->shop_url ?: $request->getHost();
        $lang         = $request->lang ?: session('lang', '');
        $curr         = $request->curr ?: session('curr', '');
        $push_date    = $request->date ?: date('Y-m-d H:i:s');
        $time_zone    = $request->time_zone;
        $fingerprint  = 'x';
        $customer_id  = $request->customer_id ?: 0;

        $order_info   = $request->order_info;
        $user_push    = $request->user_push;

        if ($method === 'save') {
            if (empty($user_agent) || empty($push_info) || empty($shop_url)) {
                $errors[] = __('text.errors_empty_field');
            } else {
                $push_info_decode = json_decode($push_info, true);

                if (
                    !is_array($push_info_decode) ||
                    empty($push_info_decode['keys']) ||
                    empty($push_info_decode['keys']['auth'])
                ) {
                    $errors[] = 'Invalid push_info';
                } else {
                    $user = $push_info_decode['keys']['auth'];
                }
            }
        } else {
            if ($user_push && $order_info) {
                $order_info_decode = json_decode($order_info, true);

                if (is_array($order_info_decode) && !empty($order_info_decode['order_id'])) {
                    $order_id = $order_info_decode['order_id'];
                } else {
                    $errors[] = 'Invalid order_info';
                }
            } else {
                $errors[] = __('text.errors_empty_field');
            }
        }

        if (count($errors)) {
            return response()->json([
                'status' => 'error',
                'text'   => $errors,
            ]);
        }

        if ($method === 'save') {
            $msg = [
                'method'       => $method,
                'user'         => $user,
                'ip'           => $ip,
                'country_code' => $country_code,
                'user_agent'   => $user_agent,
                'shop'         => $shop_url,
                'aff'          => $aff,
                'saff'         => $saff,
                'customer_id'  => $customer_id,
                'lang'         => $lang,
                'curr'         => $curr,
                'push_info'    => $push_info,
                'push_date'    => $push_date,
                'time_zone'    => $time_zone,
                'fingerprint'  => $fingerprint,

                'pwa_mode'      => $request->pwa_mode ?: 0,
                'source'        => $request->source ?: '',
                'old_push_info' => $request->old_push_info ?: '',
            ];
        } else {
            $msg = [
                'method'    => $method,
                'user_push' => $user_push,
                'order_id'  => $order_id,
            ];
        }

        try {
            $serviceResponse = Http::timeout(10)
                ->asJson()
                ->post('https://' . TrueServService::host() . '/subscribe/subscribe.php', $msg);

            if (!$serviceResponse->successful()) {
                return response()->json([
                    'status' => 'error',
                    'text'   => 'Subscribe service HTTP error',
                    'code'   => $serviceResponse->status(),
                ]);
            }

            $serviceResult = $serviceResponse->json();

            if (!is_array($serviceResult)) {
                return response()->json([
                    'status' => 'error',
                    'text'   => 'Invalid JSON response from subscribe service',
                    'raw'    => $serviceResponse->body(),
                ]);
            }

            return response()->json($serviceResult);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'text'   => 'Subscribe service request failed',
                'error'  => $e->getMessage(),
            ]);
        }
    }



    // public static function downloadImageFromWeb() {
    //     $products_images = Product::query()
    //         ->where('is_showed', '=', 1)
    //         ->get(['image'])
    //         ->toArray();

    //     $water_string = str_replace(['http://', 'https://'], '', env('APP_URL'));

    //     foreach ($products_images as $image) {
    //         if (!file_exists(public_path() . '/test_image/' . $image['image'] . '.webp')) {
    //             $server_answer = file_get_contents('https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' . $image['image'] .'&img=webp&url=' . $water_string);
    //             if ($server_answer != 'error') {
    //                 file_put_contents(public_path() . "/test_image/" . $image['image'] . ".webp", $server_answer);
    //             }
    //         }

    //         if (!file_exists(public_path() . '/test_image/' . $image['image'] . '.png')) {
    //             $server_answer = file_get_contents('https://' . TrueServService::host() . '/support/images_for_shops/image_return_new.php?pill=' . $image['image'] .'&img=png&url=' . $water_string);
    //             file_put_contents(public_path() . "/images/" . $image['image'] . ".png", $server_answer);
    //             if ($server_answer != 'error') {
    //                 file_put_contents(public_path() . "/test_image/" . $image['image'] . ".webp", $server_answer);
    //             }
    //         }

    //         echo $image['image'];
    //     }
    // }

    public function check_landing()
    {
        return view('check_landing', [

        ]);
    }

    public static function getAllCountryISO()
    {
        $codes = DB::table('phone_codes_cache')->get(['iso'])->toArray();

        return $codes;
    }

    public function checkup(): View
    {
        // $statisticPromise = StatisticService::SendStatistic('checkup');

        $design          = session('design') ? session('design') : config('app.design');
        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('checkup');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=affiliate&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view('checkup', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }
    public function sitemap()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('sitemap');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('sitemap');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();
        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=affiliate&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.sitemap', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }
    public function errorPage() {
        $design = session('design') ? session('design') : config('app.design');

        return view('404', [
            'design' => $design,
        ]);
    }

    public function bonus_referral_program()
    {
        $design          = session('design') ? session('design') : config('app.design');

        if (in_array($design, ['design_7', 'design_8'])) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        // $statisticPromise = StatisticService::SendStatistic('moneyback');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('bonus_referral_program');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=moneyback&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view($design . '.bonus_referral', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function pwa_install_page()
    {
        if (env('APP_PWA', 0) == 0) {
            if (env('APP_ERROR_PAGE')) {
                return response()->view('404', ['design' => session('design', config('app.design'))], 404);
            } else {
                return redirect(route('home.index'));
            }
        }

        $design = session('design') ? session('design') : config('app.design');

        // if (in_array($design, ['design_7', 'design_8'])) {
        //     if (env('APP_ERROR_PAGE')) {
        //         return response()->view('404', ['design' => session('design', config('app.design'))], 404);
        //     } else {
        //         return redirect(route('home.index'));
        //     }
        // }

        // $statisticPromise = StatisticService::SendStatistic('moneyback');

        $bestsellers     = ProductServices::GetBestsellers($design);
        $phone_codes     = PhoneCodes::all()->toArray();
        $menu            = ProductServices::GetCategoriesWithProducts($design);
        $page_properties = ProductServices::getPageProperties('bonus_referral_program');
        $first_letters   = ProductServices::getFirstLetters();
        $agent           = new Agent();

        $pixels = DB::select("SELECT * FROM `pixel` WHERE `page` = 'shop'");
        $pixel  = "";
        foreach ($pixels as $item) {
            $pixel .= stripcslashes($item->pixel) . "\n\n";
        }

        $domain    = str_replace(['http://', 'https://'], '', env('APP_URL'));
        $last_char = strlen($domain) - 1;
        if (isset($domain[$last_char]) && $domain[$last_char] == '/') {
            $domain = substr($domain, 0, -1);
        }

        $device = ProductServices::getDevice($agent);

        $codes = $this->getAllCountryISO();

        foreach ($codes as $i => $code) {
            $codes[$i] = strtolower($code->iso);
        }

        $web_statistic["params_string"] =
            "aff=" . session('aff', 0) .
            "&saff=" . session('saff', '') .
            "&is_uniq=" . session('uniq', 0) .
            "&keyword=" . session('keyword', '') .
            "&ref=" . session('referer', '') .
            "&domain_from=" . parse_url(config('app.url'), PHP_URL_HOST) .
            "&store_skin=" . str_replace('design_', '', $design) .
            "&page=moneyback&device=" . $device .
            "&timestamp=" . time() .
            "&user_ip=" . RequestHelper::GetUserIp();

        // if (!is_null($statisticPromise)) {
        //     $statisticPromise->wait();
        // }

        return view('install_store', [
            'design'          => $design,
            'bestsellers'     => $bestsellers,
            'menu'            => $menu,
            'phone_codes'     => $phone_codes,
            'page_properties' => $page_properties,
            'cur_category'    => '',
            'agent'           => $agent,
            'Language'        => Language::class,
            'Currency'        => Currency::class,
            'pixel'           => $pixel,
            'first_letters'   => $first_letters,
            'domain'          => $domain,
            'web_statistic'   => $web_statistic,
            'codes'           => json_encode($codes),
        ]);
    }

    public function pwa_install_event(Request $request)
    {
        $design = session('design') ? session('design') : config('app.design');

        $agent = new Agent();
        $device_type = $device_type = $this->detectDeviceType($agent);

        $api_key = DB::table('shop_keys')->where('name_key', '=', 'api_key')->get('key_data')->toArray()[0];

        $data = [
            'key' => $api_key->key_data,
            'shop_url' => $request->input('shop_url'),
            'shop_design' => str_replace('design_', '', $design),
            'referer' => session('referer', ''),
            'aff' => session('aff', env('APP_AFF')),
            'saff' => session('saff', ''),
            'country' => session('location.country', 'US'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device' => $device_type,
            'session_id' => session('tm_session_id'),
            'visit_id' => session('tm_visit_id'),
            'user_push' => $request->input('user_push', ''),
            'push_info' => $request->input('push_info', ''),
        ];

        Log::info('PWA install intent', $data);

        $response = Http::timeout(3)
            ->asJson()
            ->post('https://' . TrueServService::host() . '/install_pwa/pwa_install_info.php', $data);

        return response()->json([
            'status' => 'success',
        ]);
    }

    private function detectDeviceType($agent): string
    {
        $userAgent = strtolower($agent->getUserAgent());

        $isTablet  = $agent->isTablet();
        $isMobile  = $agent->isMobile();
        $isDesktop = $agent->isDesktop();

        $isAndroid = $agent->isAndroidOS();

        $isIphone = $agent->is('iPhone');
        $isIpad   = $agent->is('iPad');
        $isIpod   = $agent->is('iPod');

        $isIos = $isIphone || $isIpad || $isIpod;

        $isPossibleIpadOs = str_contains($userAgent, 'macintosh')
            && str_contains($userAgent, 'mobile');

        if ($isIpad || ($isTablet && $isIos) || $isPossibleIpadOs) {
            return 'tablet_ios';
        }

        if ($isTablet && $isAndroid) {
            return 'tablet_android';
        }

        if ($isTablet) {
            return 'tablet_unknown';
        }

        if (($isMobile && $isAndroid) || str_contains($userAgent, 'android')) {
            return 'mobile_android';
        }

        if ($isIphone || $isIpod || ($isMobile && $isIos)) {
            return 'mobile_ios';
        }

        if ($isMobile) {
            return 'mobile_unknown';
        }

        if ($isDesktop) {
            if (str_contains($userAgent, 'windows')) {
                return 'desktop_windows';
            }

            if (str_contains($userAgent, 'macintosh') || str_contains($userAgent, 'mac os')) {
                return 'desktop_macos';
            }

            if (str_contains($userAgent, 'linux')) {
                return 'desktop_linux';
            }

            if (str_contains($userAgent, 'cros')) {
                return 'desktop_chromeos';
            }

            return 'desktop_unknown';
        }

        return 'unknown';
    }
}
