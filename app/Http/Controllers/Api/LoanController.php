<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // Menampilkan daftar peminjaman
    public function index()
    {
        $loans = Loan::with([
            'member',
            'user',
            'loanItems.book'
        ])->paginate(10);

        return LoanResource::collection($loans);
    }
    // Menampilkan detail satu peminjaman
public function show(string $id)
{
    $loan = Loan::with([
        'member',
        'user',
        'loanItems.book'
    ])->findOrFail($id);

    return new LoanResource($loan);
}
    public function report(Request $request)
{
    $body = ['data' => [], 'meta' => null];

    try {
        $response = Http::get(
            config('services.internal_api.base_url') . '/api/loans',
            [
                'page' => $request->query('page', 1),
            ]
        );

        if ($response->successful()) {
            $body = $response->json();
        }
    } catch (ConnectionException $e) {
        // Server API internal tidak bisa dihubungi.
    }

    return view('loans.report', [
        'loans' => $body['data'] ?? [],
        'meta' => $body['meta'] ?? null,
    ]);
}

    // Menambahkan peminjaman
    public function store(Request $request)
{
    $validated = $request->validate([
        'member_id' => 'required|integer|exists:members,id',
        'user_id' => 'required|integer|exists:users,id',
        'tanggal_pinjam' => 'required|date',
        'tanggal_kembali' => 'required|date|after_or_equal:tanggal_pinjam',
        'book_ids' => 'required|array|min:1',
        'book_ids.*' => 'required|integer|exists:books,id',
    ]);

    $loan = \DB::transaction(function () use ($validated) {

        $loan = Loan::create([
            'member_id' => $validated['member_id'],
            'user_id' => $validated['user_id'],
            'tanggal_pinjam' => $validated['tanggal_pinjam'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'status' => 'dipinjam',
        ]);

        foreach ($validated['book_ids'] as $bookId) {
            $book = \App\Models\Book::where('id', $bookId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($book->stok < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'book_ids' => "Stok buku {$book->judul} habis."
                ]);
            }

            $book->decrement('stok');

            $loan->loanItems()->create([
                'book_id' => $bookId,
            ]);
        }

        return $loan;
    });

    $loan->load([
        'member',
        'user',
        'loanItems.book'
    ]);

    return (new LoanResource($loan))
        ->response()
        ->setStatusCode(201);
}
// Memperbarui data peminjaman
public function update(Request $request, string $id)
{
    $validated = $request->validate([
        'member_id' => 'required|integer|exists:members,id',
        'user_id' => 'required|integer|exists:users,id',
        'tanggal_pinjam' => 'required|date',
        'tanggal_kembali' => 'required|date|after_or_equal:tanggal_pinjam',
        'book_ids' => 'required|array|min:1',
        'book_ids.*' => 'required|integer|exists:books,id',
    ]);

    $loan = Loan::with('loanItems')->findOrFail($id);

    if ($loan->status === 'dikembalikan') {
        return response()->json([
            'message' => 'Peminjaman yang sudah dikembalikan tidak dapat diubah.'
        ], 422);
    }

    DB::transaction(function () use ($loan, $validated) {

        // Kembalikan stok buku lama
        foreach ($loan->loanItems as $item) {
            $item->book()->increment('stok');
        }

        // Hapus daftar buku lama
        $loan->loanItems()->delete();

        // Periksa dan kurangi stok buku baru
        foreach ($validated['book_ids'] as $bookId) {
            $book = \App\Models\Book::where('id', $bookId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($book->stok < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'book_ids' => "Stok buku {$book->judul} habis."
                ]);
            }

            $book->decrement('stok');

            $loan->loanItems()->create([
                'book_id' => $bookId,
            ]);
        }

        $loan->update([
            'member_id' => $validated['member_id'],
            'user_id' => $validated['user_id'],
            'tanggal_pinjam' => $validated['tanggal_pinjam'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
        ]);
    });

    return new LoanResource(
        $loan->fresh()->load([
            'member',
            'user',
            'loanItems.book'
        ])
    );
}
// Menampilkan total seluruh denda
public function totalDenda()
{
    $totalDenda = Loan::where('status', 'dikembalikan')
        ->sum('denda');

    return response()->json([
        'total_denda' => $totalDenda,
    ]);
}

   public function kembalikan(string $id)
{
    $loan = Loan::with([
        'member',
        'user',
        'loanItems.book'
    ])->findOrFail($id);

    if ($loan->status === 'dikembalikan') {
        return response()->json([
            'message' => 'Buku sudah dikembalikan.'
        ], 422);
    }

    $tanggalKembali = \Carbon\Carbon::parse($loan->tanggal_kembali);
    $tanggalDikembalikan = now()->startOfDay();

    $hariTerlambat = max(
        0,
        (int) $tanggalKembali->startOfDay()
            ->diffInDays($tanggalDikembalikan, false)
    );

    $denda = $hariTerlambat * 1000;

    \DB::transaction(function () use ($loan, $tanggalDikembalikan, $denda) {
        foreach ($loan->loanItems as $item) {
            $item->book()->increment('stok');
        }

        $loan->update([
            'status' => 'dikembalikan',
            'tanggal_dikembalikan' => $tanggalDikembalikan->toDateString(),
            'denda' => $denda,
        ]);
    });

    return new LoanResource($loan->fresh()->load([
        'member',
        'user',
        'loanItems.book'
    ]));
}
}