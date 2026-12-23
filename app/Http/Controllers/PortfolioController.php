<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(): View
    {
        // Sample content until the portfolio has a persistent data source.
        $projects = [
            ['title' => 'Ruang Baca', 'category' => 'Web', 'description' => 'Katalog buku dengan pencarian judul, daftar bacaan dan riwayat pinjaman.', 'stack' => 'Laravel / MySQL'],
            ['title' => 'Langkah', 'published' => false, 'category' => 'Mobile', 'description' => 'Jurnal perjalanan untuk mencatat rute, foto dan lokasi favorit.', 'stack' => 'Flutter / SQLite'],
            ['title' => 'Studio Senja', 'category' => 'Web', 'description' => 'Kalender reservasi studio dengan pilihan paket dan jadwal yang tersedia.', 'stack' => 'Laravel / Tailwind'],
        ];

        $projects = array_values(array_filter($projects, fn (array $project): bool => $project['published'] ?? true));

        return view('portfolio.index', [
            'hasCv' => CvController::path() !== null,
            'portraitUrl' => is_file(public_path('profile.webp')) ? asset('profile.webp') : null,
            'roles' => ['Full-stack Developer', 'Laravel Developer', 'Web Developer'],
            'projects' => $projects,
            'categories' => array_unique(array_column($projects, 'category')),
            'skills' => config('skills'),
            'certificates' => [],
            'footer' => config('footer'),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $target = route('portfolio.index').'#contact';

        try {
            ContactMessage::create($request->validated());
        } catch (QueryException $exception) {
            report($exception->getPrevious() ?? $exception);

            return redirect($target)->withInput()->with('contact_error', 'Pesan belum tersimpan. Silakan coba lagi.');
        }

        return redirect($target)->with('contact_success', 'Terima kasih, pesan Anda sudah tersimpan.');
    }
}
