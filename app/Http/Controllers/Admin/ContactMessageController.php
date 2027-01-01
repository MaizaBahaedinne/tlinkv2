<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;
use App\Support\Showcases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Messages recus via le formulaire de contact du site public.
 */
class ContactMessageController extends AdminController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_merge(array_keys(ContactMessage::STATUSES), ['all']))],
            'page' => ['nullable', 'integer', 'min:1'],
            'vitrine' => ['nullable', 'string', 'max:50'],
        ]);

        $status = $filters['status'] ?? 'new';
        $showcase = $filters['vitrine'] ?? null;
        $names = Showcases::all();

        return view('admin.contact-messages.index', [
            'messages' => ContactMessage::query()
                ->when($showcase, fn ($query) => $query->where('showcase', $showcase))
                ->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'showcase' => $showcase,
            'showcases' => ContactMessage::query()->whereNotNull('showcase')->distinct()->pluck('showcase')->mapWithKeys(fn (string $key): array => [$key => $names[$key] ?? $key])->sort()->all(),
            'statuses' => ContactMessage::STATUSES,
            'counts' => ContactMessage::query()->when($showcase, fn ($query) => $query->where('showcase', $showcase))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
        ]);
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(ContactMessage::STATUSES))]]);

        $message->update([
            'status' => $data['status'],
            'read_at' => $data['status'] === 'new' ? null : ($message->read_at ?? now()),
        ]);

        $this->audit($request, 'admin.contact_message.updated', $message, ['status' => $data['status']]);

        return back()->with('status', 'Message mis à jour.');
    }

    public function destroy(Request $request, ContactMessage $message): RedirectResponse
    {
        $this->audit($request, 'admin.contact_message.deleted', $message, ['subject' => $message->subject]);
        $message->delete();

        return back()->with('status', 'Message supprimé.');
    }
}
