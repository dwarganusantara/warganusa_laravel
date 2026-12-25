<?php

namespace App\Http\Controllers;

use App\Services\Commerce;
use App\Services\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class CheckoutController extends Controller
{
    public function __construct(private readonly Commerce $commerce, private readonly PublicContent $content) {}

    public function index(Request $request)
    {
        abort_unless($this->commerce->installed(), 503, 'Modul checkout belum diaktifkan.');
        $query = $request->query();
        if (array_key_exists('promo', $query)) {
            $package = $this->offer($query['promo']);
            if (!$package) {
                return redirect()->to(app_url('paket-promo/promo-terbaru'))
                    ->with('promo_checkout_notice', 'Promo ini sedang tidak tersedia untuk checkout.');
            }
            $product = $this->commerce->product($package->product_slug);
            abort_unless($product, 404);

            return $this->render($request, $product, $package, [$product], [$package]);
        }
        $products = $this->commerce->products();
        $slug = $query['product'] ?? '';
        $product = is_string($slug) && $slug !== '' ? $this->commerce->product($slug) : ($products[0] ?? null);
        abort_unless($product, 404);
        $packages = $this->commerce->packages($product->id)->get()->all();
        $slug = $query['package'] ?? '';
        $package = is_string($slug) && $slug !== '' ? $this->commerce->packages($product->id)->where('slug', $slug)->first() : ($packages[0] ?? null);
        if (!$this->available($package)) {
            return redirect()->to(page_url('kontak', ['product' => $product->name, 'package' => $package->name ?? 'Penawaran khusus']));
        }

        return $this->render($request, $product, $package, $products, $packages);
    }

    public function store(Request $request)
    {
        abort_unless($this->commerce->installed(), 503, 'Modul checkout belum diaktifkan.');
        $check = Validator::make($request->all(), [
            'name' => 'required|string|max:150', 'email' => 'required|email|max:190',
            'wa_number' => ['required', 'string', 'regex:/^(?:\+?62|0)8[0-9]{7,12}$/'],
            'organization' => 'nullable|string|max:190', 'city' => 'required|string|max:120',
            'notes' => 'nullable|string|max:1000', 'product' => 'required|string|max:120', 'package' => 'required|string|max:120',
            'idempotency_key' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'], 'consent' => 'accepted',
        ]);
        $errors = $check->errors();
        $key = $request->input('idempotency_key');
        if (!is_string($key) || !hash_equals((string) $request->session()->get('checkout_key'), $key)) {
            $errors->add('idempotency_key', 'Sesi checkout sudah berakhir. Muat ulang halaman.');
        }
        $productSlug = $request->input('product');
        $packageSlug = $request->input('package');
        $product = is_string($productSlug) ? $this->commerce->product($productSlug) : null;
        $quote = $request->session()->get('checkout_promo_quote');
        if (is_array($quote)) {
            [$promo, $price, $regular] = $quote;
            $target = app_url('checkout', ['promo' => $promo]);
            $package = $this->offer($promo);
            if (!$package) {
                $errors->add('promo', 'Promo ini sudah tidak tersedia untuk checkout.');
            } elseif ($package->product_slug !== $productSlug || $package->slug !== $packageSlug
                || $package->price !== $price || $package->regular_price !== $regular) {
                $errors->add('promo', 'Penawaran berubah. Periksa kembali ringkasan promo sebelum memesan.');
            }
        } else {
            $target = app_url('checkout', ['product' => (string) ($product?->slug ?? ''), 'package' => is_string($packageSlug) ? $packageSlug : '']);
            $package = $product && is_string($packageSlug) ? $this->commerce->packages($product->id)->where('slug', $packageSlug)->first() : null;
        }
        if (!$product) {
            $errors->add('product', 'Produk tidak tersedia.');
        }
        if (!$this->available($package)) {
            $errors->add('package', 'Paket tidak dapat dibeli langsung.');
        }
        $redirect = redirect()->to($target, 303);
        $old = array_filter($request->except(['_token', 'idempotency_key']), 'is_scalar');
        if ($errors->isNotEmpty()) {
            return $redirect->withErrors($errors)->withInput($old);
        }
        try {
            $token = $this->commerce->createOrder($check->validated(), $product, $package, $key);
            $request->session()->forget(['checkout_key', 'checkout_promo_quote']);

            return redirect()->to(app_url('invoice/'.$token), 303)->header('Referrer-Policy', 'no-referrer');
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->withErrors(['checkout' => 'Pesanan gagal disimpan. Silakan coba lagi.'])->withInput($old);
        }
    }

    private function render(Request $request, object $product, object $package, array $products, array $packages)
    {
        $key = bin2hex(random_bytes(32));
        $request->session()->put([
            'checkout_key' => $key,
            'checkout_promo_quote' => isset($package->promo_slug) ? [$package->promo_slug, $package->price, $package->regular_price] : null,
        ]);

        return response()->view('commerce.checkout', compact('product', 'package', 'products', 'packages') + [
            'idempotency_key' => $key, 'settings' => $this->content->settings(true),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function offer(mixed $slug): ?object
    {
        if (!is_string($slug) || !preg_match('/^[a-z0-9-]{1,80}$/', $slug)) {
            return null;
        }
        foreach ($this->content->promoOffers($this->content->settings()) as $offer) {
            if ($offer->promo_slug === $slug) {
                return $offer;
            }
        }

        return null;
    }

    private function available(?object $package): bool
    {
        return $package && $package->price !== null && $package->billing_type !== 'custom_quote';
    }
}
