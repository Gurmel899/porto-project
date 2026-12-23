<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ContactReplyRequest;
use App\Models\ContactMessage;
use App\Services\ContactResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactReplyController
{
    public function show(ContactMessage $contact, ContactResponder $responder): View
    {
        return view('admin.contact', [
            'contact' => $contact,
            'replies' => $contact->replies()->latest('id')->simplePaginate(10),
            'enabled' => $responder->enabled(),
        ]);
    }

    public function store(ContactReplyRequest $request, ContactMessage $contact, ContactResponder $responder): RedirectResponse
    {
        $status = $responder->send($contact, $request->user()->id, $request->validated('body'), $request->validated('submission'));
        $redirect = to_route('admin.contact', $contact);

        if ($status === 'sent') {
            return $redirect->with('success', 'Server SMTP menerima balasan.');
        }

        return $redirect->withInput($request->only('body'))->withErrors(['body' => match ($status) {
            'disabled' => 'SMTP belum aktif. Email tidak dikirim.',
            'duplicate' => 'Permintaan ini sudah diproses. Periksa riwayat sebelum mengirim lagi.',
            default => 'Pengiriman gagal. Periksa SMTP dan riwayat sebelum mencoba lagi.',
        }]);
    }
}
