<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::allAsArray();

        // Merge live PaymentMethod enabled states from the database
        $allMethods = PaymentMethod::all()->keyBy('code');
        foreach ($settings['payments'] as &$method) {
            $dbMethod = $allMethods->get($method['key']);
            if ($dbMethod !== null) {
                $method['enabled'] = (bool) $dbMethod->is_enable;
            }
        }
        unset($method);

        // Load saved logo path
        $settings['business']['logo'] = Setting::get('business.logo');

        return view('settings.index', ['settings' => $settings]);
    }

    public function update(Request $request): RedirectResponse
    {
        $currencies = config('vpos.currencies', ['USD', 'KHR']);
        $receiptPapers = config('vpos.receipt_papers', ['58mm', '80mm']);

        $validated = $request->validate([
            'business' => ['nullable', 'array'],
            'business.name' => ['required', 'string', 'max:255'],
            'business.phone' => ['nullable', 'string', 'max:50'],
            'business.email' => ['nullable', 'email', 'max:255'],
            'business.vat_number' => ['nullable', 'string', 'max:100'],
            'business.address' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'array'],
            'currency.primary' => ['required', 'string', Rule::in($currencies)],
            'currency.secondary' => ['nullable', 'string', Rule::in([...$currencies, ''])],
            'currency.rate' => ['required', 'numeric', 'min:1'],
            'currency.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency.vat_enabled' => ['nullable', 'boolean'],
            'currency.prices_include_vat' => ['nullable', 'boolean'],
            'receipt' => ['nullable', 'array'],
            'receipt.paper' => ['required', 'string', Rule::in($receiptPapers)],
            'receipt.header' => ['nullable', 'string', 'max:500'],
            'receipt.footer' => ['nullable', 'string', 'max:500'],
            'receipt.show_logo' => ['nullable', 'boolean'],
            'receipt.show_khr' => ['nullable', 'boolean'],
            'receipt.auto_print' => ['nullable', 'boolean'],
            'khqr' => ['nullable', 'array'],
            'khqr.account_name' => ['nullable', 'string', 'max:255'],
            'khqr.bakong_id' => ['nullable', 'string', 'max:255'],
            'khqr.merchant_city' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        // --- Business profile ---
        foreach ($validated['business'] ?? [] as $field => $value) {
            Setting::set("business.{$field}", (string) $value);
        }

        // --- Logo upload ---
        if ($request->hasFile('logo')) {
            $oldLogo = Setting::get('business.logo');
            if ($oldLogo && Storage::disk('public')->exists((string) $oldLogo)) {
                Storage::disk('public')->delete((string) $oldLogo);
            }
            $path = $request->file('logo')->store('settings', 'public');
            Setting::set('business.logo', $path);
        }

        // --- Currency & VAT ---
        $currency = $validated['currency'] ?? [];
        $currency['vat_enabled'] = $request->boolean('currency.vat_enabled');
        $currency['prices_include_vat'] = $request->boolean('currency.prices_include_vat');
        foreach ($currency as $field => $value) {
            Setting::set("currency.{$field}", $value);
        }

        // --- Receipt ---
        $receipt = $validated['receipt'] ?? [];
        $receipt['show_logo'] = $request->boolean('receipt.show_logo');
        $receipt['show_khr'] = $request->boolean('receipt.show_khr');
        $receipt['auto_print'] = $request->boolean('receipt.auto_print');
        foreach ($receipt as $field => $value) {
            Setting::set("receipt.{$field}", $value);
        }

        // --- Payment methods: sync PaymentMethod table ---
        $paymentToggles = $request->input('payments', []);
        $allMethods = config('vpos.payment_method_labels', []);
        foreach ($allMethods as $code => $name) {
            $enabled = isset($paymentToggles[$code]) && (bool) $paymentToggles[$code];
            PaymentMethod::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_enable' => $enabled]
            );
        }

        // --- KHQR ---
        foreach ($validated['khqr'] ?? [] as $field => $value) {
            Setting::set("khqr.{$field}", (string) $value);
        }

        Setting::flushCache();

        return back()->with('success', 'Settings saved successfully.');
    }
}
