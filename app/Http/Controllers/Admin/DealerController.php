<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DealerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin → Dealers: review dealer applications and their documents. */
class DealerController extends Controller
{
    public function index(): View
    {
        $status = request_text('status');
        $status = in_array($status, DealerApplication::STATUSES, true) ? $status : null;
        $q = trim(request_text('q'));

        $counts = DealerApplication::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $applications = DealerApplication::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $digits = preg_replace('/\D/', '', $q);
                $query->where(function ($query) use ($q, $digits) {
                    $query->where('business_name', 'like', "%{$q}%")->orWhere('owner_name', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%");
                    if ($digits !== '') {
                        $query->orWhere('mobile', 'like', "%{$digits}%")->orWhere('id', (int) ltrim($digits, '0'));
                    }
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.dealers.index', [
            'applications' => $applications,
            'status' => $status,
            'q' => $q,
            'counts' => collect(DealerApplication::STATUSES)->mapWithKeys(fn ($value) => [$value => (int) ($counts[$value] ?? 0)])->all(),
        ]);
    }

    public function show(DealerApplication $application): View
    {
        return view('admin.dealers.show', [
            'application' => $application,
            // The store account they sign in with to open the dealer panel (same mobile number), if made.
            'account' => \App\Models\Customer::where('phone', $application->mobile)->first(),
        ]);
    }

    public function update(Request $request, DealerApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(DealerApplication::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $application->update(['status' => $data['status'], 'admin_note' => trim($data['admin_note'] ?? '') ?: null]);

        return back()->with('saved', "Saved {$application->number()}.");
    }

    /** Downloads an uploaded document. Only admins reach this; the files are never public. */
    public function document(DealerApplication $application, string $field): StreamedResponse
    {
        abort_unless($application->hasDocument($field), 404);
        $path = $application->{$field};
        $name = $application->number().'-'.str_replace('_', '-', $field).'.'.pathinfo($path, PATHINFO_EXTENSION);

        // Always a download, so a file is never rendered inside the admin site.
        return Storage::disk(DealerApplication::DOCUMENT_DISK)->download($path, $name);
    }
}
