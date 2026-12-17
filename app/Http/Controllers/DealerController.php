<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DealerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** The public dealer registration form. Applications are reviewed in Admin → Dealers. */
class DealerController extends Controller
{
    public function show(): View
    {
        $customer = auth('customer')->user();

        return view('store.dealer', [
            'submitted' => session('dealer_submitted'),
            'prefill' => [
                'owner_name' => $customer?->name ?? '',
                'business_name' => $customer?->business_name ?? '',
                'mobile' => $customer?->phone ?? '',
                'email' => $customer?->email ?? '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Phone numbers are cleaned before validation, so "+91 98765 43210" is accepted.
        $phone = fn (string $key) => is_string($request->input($key)) ? (Customer::normalizePhone($request->input($key)) ?? $request->input($key)) : $request->input($key);
        $gstin = $request->input('gstin');
        $request->merge([
            'mobile' => $phone('mobile'),
            'whatsapp' => $phone('whatsapp'),
            'gstin' => is_string($gstin) ? strtoupper(preg_replace('/\s+/', '', $gstin)) : $gstin,
        ]);

        $data = $request->validate([
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', Rule::in(array_keys(DealerApplication::CATEGORIES))],
            'volume' => ['nullable', 'array'],
            'volume.*' => ['nullable', 'string', Rule::in(DealerApplication::VOLUMES)],
            'business_name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:100'],
            'business_type' => ['required', 'string', Rule::in(DealerApplication::BUSINESS_TYPES)],
            'gstin' => ['nullable', 'string', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'gst_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'shop_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'terms' => ['accepted'],
        ], [
            'categories.required' => 'Choose at least one category you want to deal in.',
            'categories.*.in' => 'Choose categories from the list.',
            'business_type.in' => 'Choose a business type from the list.',
            'gstin.regex' => 'Enter a valid 15-character GST number, e.g. 23ABCDE1234F1Z5, or leave it empty.',
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'whatsapp.regex' => 'Enter a valid 10-digit WhatsApp number, or leave it empty.',
            'gst_doc.mimes' => 'The GST certificate must be a PDF, JPG or PNG file.',
            'gst_doc.max' => 'The GST certificate must be 5 MB or smaller.',
            'shop_photo.mimes' => 'The shop photo must be a JPG or PNG file.',
            'shop_photo.max' => 'The shop photo must be 5 MB or smaller.',
            'terms.accepted' => 'Please agree to the dealer terms & conditions.',
        ]);

        // One open application per mobile number.
        $open = DealerApplication::where('mobile', $data['mobile'])->where('status', 'new')->first();
        if ($open) {
            return back()->withInput()->withErrors([
                'mobile' => "We already have application {$open->number()} from this number. We will contact you soon.",
            ]);
        }

        $volumes = $data['volume'] ?? [];
        $categories = array_map(
            fn ($key) => ['key' => $key, 'volume' => $volumes[$key] ?? null],
            array_values(array_unique($data['categories'])),
        );

        $saved = [];
        try {
            foreach (array_keys(DealerApplication::DOCUMENTS) as $field) {
                if ($request->hasFile($field)) {
                    // hashName() picks the extension from the file's content, not its name.
                    $saved[$field] = $request->file($field)->store('dealer-docs', DealerApplication::DOCUMENT_DISK);
                    if (! $saved[$field]) {
                        throw new \RuntimeException("Could not store {$field}.");
                    }
                }
            }

            $application = DealerApplication::create([
                'business_name' => trim($data['business_name']),
                'owner_name' => trim($data['owner_name']),
                'business_type' => $data['business_type'],
                'gstin' => $data['gstin'] ?: null,
                'mobile' => $data['mobile'],
                'whatsapp' => ($data['whatsapp'] ?? null) && $data['whatsapp'] !== $data['mobile'] ? $data['whatsapp'] : null,
                'email' => trim($data['email']),
                'city' => trim($data['city']),
                'address' => trim($data['address']),
                'categories' => $categories,
                'gst_doc' => $saved['gst_doc'] ?? null,
                'shop_photo' => $saved['shop_photo'] ?? null,
            ]);
        } catch (Throwable $error) {
            Storage::disk(DealerApplication::DOCUMENT_DISK)->delete(array_values(array_filter($saved)));
            Log::error('Dealer application failed', ['error' => $error->getMessage()]);

            return back()->withInput()->withErrors(['form' => 'Could not send your application. Please try again, or message us on WhatsApp.']);
        }

        return redirect()->route('dealer')->with('dealer_submitted', [
            'number' => $application->number(),
            'name' => $application->owner_name,
        ]);
    }
}
