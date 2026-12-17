<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Services\GstStates;
use App\Services\InvoiceMath;
use Carbon\CarbonImmutable;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** GST tax invoices: make, edit, print, cancel, and a register for filing returns. */
class InvoiceController extends Controller
{
    public const GST_RATES = [0, 0.25, 3, 5, 12, 18, 28, 40];

    private const GSTIN = '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    private const RUPEES = '/^\d{1,9}(\.\d{1,2})?$/';

    public function index(Request $request): View
    {
        $q = trim(request_text('q', ''));
        $fy = request_text('fy', '');
        $query = Invoice::query()->orderByDesc('invoice_date')->orderByDesc('id');
        if (preg_match('/^\d{4}-\d{2}$/', $fy)) {
            $query->where('fy', $fy);
        } else {
            $fy = '';
        }
        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($where) => $where->where('number', 'like', $like)->orWhere('bill_name', 'like', $like)
                ->orWhere('bill_phone', 'like', $like)->orWhere('bill_gstin', 'like', $like));
        }
        $issued = (clone $query)->where('status', 'issued');

        return view('admin.invoices.index', [
            'invoices' => $query->paginate(25)->withQueryString(),
            'years' => Invoice::distinct()->orderByDesc('fy')->pluck('fy'),
            'summary' => ['count' => (clone $issued)->count(), 'total' => (int) (clone $issued)->sum('total'),
                'due' => (int) (clone $issued)->sum(DB::raw('GREATEST(CAST(total AS SIGNED) - CAST(received AS SIGNED), 0)'))],
            'q' => $q,
            'fy' => $fy,
        ]);
    }

    public function create(Request $request): View
    {
        $order = ctype_digit(request_text('order')) ? Order::with('items')->find((int) request_text('order')) : null;

        return view('admin.invoices.form', $this->formData(null, $order ? $this->fromOrder($order) : null));
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if ($invoice->status === 'cancelled') {
            return redirect()->route('admin.invoices.show', $invoice)->with('notice', 'A cancelled invoice cannot be changed.');
        }

        return view('admin.invoices.form', $this->formData($invoice->load('items'), null));
    }

    public function store(Request $request): RedirectResponse
    {
        [$fields, $items] = $this->read($request, null);

        // The next number in the financial year. The lock and the unique key keep two invoices
        // saved at the same moment from getting the same number.
        for ($try = 1; ; $try++) {
            try {
                $invoice = DB::transaction(function () use ($fields, $items) {
                    $seq = (int) Invoice::where('fy', $fields['fy'])->lockForUpdate()->max('seq') + 1;
                    $invoice = Invoice::create([...$fields, 'seq' => $seq, 'number' => Invoice::numberFor($fields['fy'], $seq)]);
                    $invoice->items()->createMany($items);

                    return $invoice;
                });
                break;
            } catch (QueryException $error) {
                if ($try >= 3 || ($error->errorInfo[1] ?? null) !== 1062) {
                    throw $error;
                }
            }
        }

        return redirect()->route('admin.invoices.show', $invoice)->with('notice', "Invoice {$invoice->number} saved.");
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'cancelled') {
            return redirect()->route('admin.invoices.show', $invoice)->with('notice', 'A cancelled invoice cannot be changed.');
        }
        [$fields, $items] = $this->read($request, $invoice);

        DB::transaction(function () use ($invoice, $fields, $items) {
            $invoice->update($fields);
            $invoice->items()->delete();
            $invoice->items()->createMany($items);
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('notice', "Invoice {$invoice->number} updated.");
    }

    /** Cancelled invoices keep their number (GST needs an unbroken series) but count as zero. */
    public function cancel(Invoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => 'cancelled']);

        return back()->with('notice', "Invoice {$invoice->number} is cancelled.");
    }

    /** The printable invoice. ?copy=duplicate prints the shop's copy. */
    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load('items');
        $upi = $invoice->upiLink();

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'business' => config('site.business'),
            'copy' => $request->query('copy') === 'duplicate' ? 'Duplicate for Supplier' : 'Original for Recipient',
            'qr' => $upi ? (new QRCode(new QROptions([
                'outputType' => QROutputInterface::MARKUP_SVG,
                'eccLevel' => EccLevel::M,
                'addQuietzone' => false,
            ])))->render($upi) : null,
        ]);
    }

    /** Invoices in a financial year as a spreadsheet, for the accountant and GST returns. */
    public function export(Request $request): StreamedResponse
    {
        $fy = request_text('fy', '');
        $query = Invoice::query()->orderBy('fy')->orderBy('seq');
        if (preg_match('/^\d{4}-\d{2}$/', $fy)) {
            $query->where('fy', $fy);
        }
        $rupees = fn (int $paise) => number_format($paise / 100, 2, '.', '');

        return response()->streamDownload(function () use ($query, $rupees) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice No', 'Date', 'Status', 'Customer', 'GSTIN', 'Phone', 'Place of supply', 'Taxable value',
                'CGST', 'SGST', 'IGST', 'Round off', 'Invoice total', 'Received', 'Payment mode']);
            $query->chunk(200, function ($invoices) use ($out, $rupees) {
                foreach ($invoices as $invoice) {
                    // A cancelled invoice is listed so the series stays complete, with zero values.
                    $zero = $invoice->status === 'cancelled';
                    fputcsv($out, [
                        $invoice->number, $invoice->invoice_date->format('d-m-Y'), $invoice->status, $invoice->bill_name,
                        $invoice->bill_gstin, $invoice->bill_phone, $invoice->placeOfSupplyLabel(),
                        ...array_map(fn ($key) => $rupees($zero ? 0 : $invoice->{$key}), ['taxable', 'cgst', 'sgst', 'igst', 'round_off', 'total', 'received']),
                        $invoice->payment_mode,
                    ]);
                }
            });
            fclose($out);
        }, 'invoices'.($fy ? "-{$fy}" : '').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formData(?Invoice $invoice, ?array $prefill): array
    {
        $values = $invoice ? [
            ...$invoice->only(['invoice_date', 'payment_mode', 'prices_include_tax', 'place_of_supply', 'order_id', 'notes',
                'bill_name', 'bill_address', 'bill_phone', 'bill_gstin', 'ship_name', 'ship_address', 'ship_phone', 'ship_gstin']),
            'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
            'received' => self::rupeesText($invoice->received),
            'previous_balance' => self::rupeesText($invoice->previous_balance),
            'items' => $invoice->items->map(fn ($item) => [
                'description' => $item->description, 'serial_no' => $item->serial_no, 'hsn' => $item->hsn, 'qty' => $item->qtyLabel(),
                'unit' => $item->unit, 'price' => self::rupeesText($item->price), 'gst_rate' => InvoiceMath::rateKey($item->gst_rate),
            ])->all(),
        ] : ($prefill ?? []);

        $defaults = [
            'invoice_date' => now(OrderController::TIMEZONE)->format('Y-m-d'),
            'payment_mode' => 'Cash',
            'prices_include_tax' => true,
            'place_of_supply' => config('site.business.state_code'),
            'items' => [['description' => '', 'serial_no' => '', 'hsn' => '', 'qty' => '1', 'unit' => 'Nos', 'price' => '', 'gst_rate' => '18']],
        ];
        // After a failed save, what was typed comes back.
        $values = array_merge($defaults, $values, session()->getOldInput());
        $values['prices_include_tax'] = session()->hasOldInput() ? (bool) old('prices_include_tax') : (bool) $values['prices_include_tax'];

        return [
            'invoice' => $invoice,
            'values' => $values,
            'states' => GstStates::ALL,
            'rates' => self::GST_RATES,
            'shopState' => config('site.business.state_code'),
            'products' => Product::orderBy('name')->get(['name', 'price', 'hsn', 'gst_rate'])
                ->map(fn ($p) => ['name' => $p->name, 'price' => (string) $p->price, 'hsn' => $p->hsn, 'gst_rate' => InvoiceMath::rateKey((float) $p->gst_rate)])->values(),
            // Earlier customers, so a repeat customer's details fill in from the name.
            'customers' => Invoice::orderByDesc('id')->limit(300)->get(['bill_name', 'bill_address', 'bill_phone', 'bill_gstin'])
                ->unique(fn ($c) => mb_strtolower($c->bill_name))->values(),
        ];
    }

    /** A new invoice's details from a website order; prices there already include GST. */
    private function fromOrder(Order $order): array
    {
        $products = Product::whereIn('slug', $order->items->pluck('product_slug'))->get()->keyBy('slug');

        return [
            'order_id' => $order->id,
            'bill_name' => $order->customer_name,
            'bill_phone' => $order->phone,
            'bill_address' => $order->address,
            'prices_include_tax' => true,
            'items' => $order->items->map(fn ($item) => [
                'description' => $item->product_name, 'serial_no' => '', 'hsn' => $products->get($item->product_slug)?->hsn ?? '',
                'qty' => (string) $item->qty, 'unit' => 'Nos', 'price' => (string) $item->unit_price,
                'gst_rate' => InvoiceMath::rateKey((float) ($products->get($item->product_slug)?->gst_rate ?? 18)),
            ])->all(),
        ];
    }

    /**
     * Checks the form and works out the tax. Returns [invoice fields, item rows].
     * Throws a ValidationException that sends the admin back to the form with the messages.
     */
    private function read(Request $request, ?Invoice $existing): array
    {
        // Rupee amounts may be typed as "₹1,450.50".
        $money = fn ($value) => is_string($value) ? preg_replace('/[₹,\s]/u', '', $value) : $value;
        $request->merge([
            'bill_gstin' => strtoupper(trim(request_text('bill_gstin'))),
            'ship_gstin' => strtoupper(trim(request_text('ship_gstin'))),
            'received' => $money($request->input('received')),
            'previous_balance' => $money($request->input('previous_balance')),
            'items' => array_values(array_filter(array_map(function ($item) use ($money) {
                if (! is_array($item)) {
                    return null;
                }
                $item['price'] = $money($item['price'] ?? '');
                $item['hsn'] = is_string($item['hsn'] ?? null) ? preg_replace('/\s/', '', $item['hsn']) : '';
                $item['description'] = is_string($item['description'] ?? null) ? $item['description'] : '';

                return $item;
            }, (array) $request->input('items', [])), fn ($item) => $item && trim($item['description']) !== '')),
        ]);

        $data = $request->validate([
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'payment_mode' => ['required', Rule::in(Invoice::PAYMENT_MODES)],
            'place_of_supply' => ['required', Rule::in(array_keys(GstStates::ALL))],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'bill_name' => ['required', 'string', 'min:2', 'max:120'],
            'bill_address' => ['nullable', 'string', 'max:300'],
            'bill_phone' => ['nullable', 'regex:/^\+?[0-9 -]{6,15}$/'],
            'bill_gstin' => ['nullable', 'regex:'.self::GSTIN],
            'ship_name' => ['nullable', 'string', 'max:120'],
            'ship_address' => ['nullable', 'string', 'max:300'],
            'ship_phone' => ['nullable', 'regex:/^\+?[0-9 -]{6,15}$/'],
            'ship_gstin' => ['nullable', 'regex:'.self::GSTIN],
            'received' => ['nullable', 'regex:'.self::RUPEES],
            'previous_balance' => ['nullable', 'regex:'.self::RUPEES],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.serial_no' => ['nullable', 'string', 'max:200'],
            'items.*.hsn' => ['nullable', 'regex:/^\d{4,8}$/'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999', 'decimal:0,2'],
            'items.*.unit' => ['nullable', 'string', 'max:10'],
            'items.*.price' => ['required', 'regex:'.self::RUPEES],
            'items.*.gst_rate' => ['required', Rule::in(array_map('strval', self::GST_RATES))],
        ], [
            'bill_name.required' => 'Enter the customer name.',
            'bill_gstin.regex' => 'The customer GSTIN does not look right. It has 15 characters, like 23AYIPT6210D1ZP.',
            'ship_gstin.regex' => 'The ship-to GSTIN does not look right. It has 15 characters.',
            'items.required' => 'Add at least one item.',
            'items.*.hsn.regex' => 'HSN codes are 4 to 8 digits.',
            'items.*.price.regex' => 'Rate must be in rupees, like 1450 or 1450.50.',
            'items.*.qty.*' => 'Quantity must be more than 0, with up to 2 decimals.',
            'received.regex' => 'Received must be in rupees, like 500.',
            'previous_balance.regex' => 'Previous balance must be in rupees, like 500.',
        ]);

        $date = CarbonImmutable::parse($data['invoice_date']);
        $fy = InvoiceMath::financialYear($date);
        if ($existing && $existing->fy !== $fy) {
            throw ValidationException::withMessages(['invoice_date' => "This invoice belongs to financial year {$existing->fy}; keep its date inside that year."]);
        }

        $paise = fn (?string $rupees) => (int) round(((float) ($rupees ?: 0)) * 100);
        $inclusive = $request->boolean('prices_include_tax');
        $rows = array_map(fn ($item) => [
            'description' => trim($item['description']),
            'serial_no' => trim((string) ($item['serial_no'] ?? '')) ?: null,
            'hsn' => $item['hsn'] ?: null,
            'qty' => round((float) $item['qty'], 2),
            'unit' => trim((string) ($item['unit'] ?? '')) ?: 'Nos',
            'price' => $paise($item['price']),
            'gst_rate' => (float) $item['gst_rate'],
        ], $data['items']);

        $math = InvoiceMath::totals($rows, $inclusive, $data['place_of_supply'] === config('site.business.state_code'));
        foreach ($rows as $index => &$row) {
            $row += $math['lines'][$index];
        }
        unset($row);

        $received = $paise($data['received'] ?? null);
        if ($received > $math['total']) {
            throw ValidationException::withMessages(['received' => 'Received is more than the invoice total ('.format_money($math['total']).').']);
        }

        $fields = [
            'fy' => $fy,
            'invoice_date' => $date->format('Y-m-d'),
            'order_id' => $data['order_id'] ?? null,
            'payment_mode' => $data['payment_mode'],
            'prices_include_tax' => $inclusive,
            'place_of_supply' => $data['place_of_supply'],
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'received' => $received,
            'previous_balance' => $paise($data['previous_balance'] ?? null),
            ...array_intersect_key($math, array_flip(['taxable', 'cgst', 'sgst', 'igst', 'round_off', 'total'])),
        ];
        foreach (['bill_name', 'bill_address', 'bill_phone', 'bill_gstin', 'ship_name', 'ship_address', 'ship_phone', 'ship_gstin'] as $key) {
            $fields[$key] = trim((string) ($data[$key] ?? '')) ?: null;
        }

        return [$fields, $rows];
    }

    /** Paise → "1450" or "1450.50" for a form field. */
    private static function rupeesText(int $paise): string
    {
        return $paise % 100 === 0 ? (string) intdiv($paise, 100) : number_format($paise / 100, 2, '.', '');
    }
}
