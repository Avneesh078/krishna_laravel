<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TeamMember;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Orders in admin. Owners assign orders to team members; a member set to "only orders assigned
 * to them" sees, opens and changes only those, and anyone else's order is "not found" for them.
 */
class OrderController extends Controller
{
    public const PER_PAGE = 25;

    /** Admin pages show and filter dates in India time; the database stores UTC. */
    public const TIMEZONE = 'Asia/Kolkata';

    /** Number of orders in each status, with every status present; only their own for members limited to assigned orders. */
    public static function countsByStatus(?TeamMember $member = null): array
    {
        $rows = self::scoped(Order::query(), $member)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return collect(Order::STATUSES)->mapWithKeys(fn ($status) => [$status => (int) ($rows[$status] ?? 0)])->all();
    }

    /** Limits a query to the member's assigned orders when they see only those. */
    public static function scoped(Builder $query, ?TeamMember $member): Builder
    {
        return $member?->onlyAssignedOrders() ? $query->where('assigned_to', $member->id) : $query;
    }

    /** Team members who can be given orders: switched on, with access to Orders. */
    public static function assignable(): Collection
    {
        return TeamMember::where('active', true)->orderBy('name')->get()->filter(fn ($member) => $member->allows('orders'))->values();
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.orders', [
            'orders' => $this->filtered($filters, $request)->with(['items', 'assignee'])->paginate(self::PER_PAGE)->withQueryString(),
            'counts' => self::countsByStatus(TeamMember::current($request)),
            'team' => self::assignable(),
            ...$filters,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->guard($request, $order);
        $order->load(['items', 'assignee']);

        return view('admin.order', [
            'order' => $order,
            'invoices' => \App\Models\Invoice::where('order_id', $order->id)->orderBy('id')->get(['id', 'number', 'status']),
            // Other orders from the same phone number, newest first.
            'history' => self::scoped(Order::query(), TeamMember::current($request))->where('phone', $order->phone)->where('id', '<>', $order->id)
                ->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get(),
            'team' => self::assignable(),
        ]);
    }

    /** A clean page for printing or saving as PDF, for the shop counter or the customer. */
    public function receipt(Request $request, Order $order): View
    {
        $this->guard($request, $order);

        return view('admin.receipt', ['order' => $order->load('items')]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->guard($request, $order);
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->update($data);

        return back()->with('notice', "Order {$order->number()} is now {$data['status']}.");
    }

    public function updateNote(Request $request, Order $order): RedirectResponse
    {
        $this->guard($request, $order);
        $note = trim(request_text('admin_note', ''));
        if (mb_strlen($note) > 1000) {
            return back()->withInput()->with('notice', 'The note must be under 1000 characters.');
        }
        $order->update(['admin_note' => $note !== '' ? $note : null]);

        return back()->with('notice', 'Note saved.');
    }

    /** Owners give an order to a team member, or take it back (empty choice). */
    public function assign(Request $request, Order $order): RedirectResponse
    {
        $raw = request_text('assigned_to', '');
        $member = $raw === '' ? null : self::assignable()->firstWhere('id', (int) $raw);
        if ($raw !== '' && ! $member) {
            return back()->with('notice', 'Choose a team member who is switched on and can open Orders.');
        }
        $order->update(['assigned_to' => $member?->id]);

        return back()->with('notice', $member ? "Order {$order->number()} is assigned to {$member->name}." : "Order {$order->number()} is no longer assigned.");
    }

    /** Someone who may not see this order gets "not found", as if it did not exist. */
    private function guard(Request $request, Order $order): void
    {
        $member = TeamMember::current($request);
        abort_if($member?->onlyAssignedOrders() && $order->assigned_to !== $member->id, 404);
    }

    /** The orders matching the current filters, as a spreadsheet file (opens in Excel). */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($this->filters($request), $request)->with(['items', 'assignee']);
        $name = 'orders-'.now(self::TIMEZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Lets Excel read ₹ and Hindi names correctly.
            fputcsv($out, ['Order', 'Date', 'Status', 'Type', 'Assigned to', 'Customer', 'Phone', 'Method', 'Address', 'Customer note', 'Shop note', 'Items', 'Total (Rs)']);
            $query->chunk(200, function ($orders) use ($out) {
                foreach ($orders as $order) {
                    fputcsv($out, [
                        $order->number(),
                        $order->created_at->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                        $order->status,
                        $order->channel === 'dealer' ? 'Dealer' : 'Store',
                        $order->assignee?->name ?? '',
                        $order->customer_name,
                        $order->phone,
                        Order::METHOD_LABELS[$order->method] ?? $order->method,
                        $order->address,
                        $order->note,
                        $order->admin_note,
                        $order->items->map(fn ($item) => "{$item->qty} x {$item->product_name}")->implode('; '),
                        $order->subtotal,
                    ]);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Status, search text, date range, assignment and order type from the query string, checked. */
    private function filters(Request $request): array
    {
        $date = function (string $key) use ($request): ?string {
            $value = request_text($key, '');

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : null;
        };
        $assigned = request_text('assigned', '');

        return [
            'status' => in_array($request->query('status'), Order::STATUSES, true) ? $request->query('status') : null,
            'q' => trim(request_text('q', '')),
            'from' => $date('from'),
            'to' => $date('to'),
            // "mine", "none", a team member id, or null for everyone.
            'assigned' => preg_match('/^(mine|none|\d{1,9})$/', $assigned) ? $assigned : null,
            'channel' => $request->query('channel') === 'dealer' ? 'dealer' : null,
        ];
    }

    private function filtered(array $filters, Request $request): Builder
    {
        $member = TeamMember::current($request);
        $query = self::scoped(Order::query(), $member)->orderByDesc('created_at')->orderByDesc('id');
        match ($filters['assigned']) {
            null => null,
            'mine' => $query->where('assigned_to', $member?->id ?: -1),
            'none' => $query->whereNull('assigned_to'),
            default => $query->where('assigned_to', (int) $filters['assigned']),
        };
        if ($filters['channel']) {
            $query->where('channel', $filters['channel']);
        }
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }
        // Whole days in India time, converted to the UTC the database stores.
        if ($filters['from']) {
            $query->where('created_at', '>=', CarbonImmutable::parse($filters['from'], self::TIMEZONE)->startOfDay()->utc());
        }
        if ($filters['to']) {
            $query->where('created_at', '<=', CarbonImmutable::parse($filters['to'], self::TIMEZONE)->endOfDay()->utc());
        }
        $q = $filters['q'];
        if ($q !== '') {
            // Matches an order number (KE0012 or 12), a phone number, or part of a name.
            $id = Order::idFromNumber($q) ?? 0;
            $digits = preg_replace('/\D/', '', $q);
            $query->where(function ($where) use ($id, $digits, $q) {
                $where->where('id', $id)->orWhere('customer_name', 'like', '%'.addcslashes($q, '%_\\').'%');
                if ($digits !== '') {
                    $where->orWhere('phone', 'like', "%{$digits}%");
                }
            });
        }

        return $query;
    }
}
