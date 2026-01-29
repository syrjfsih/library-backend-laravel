<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowingController extends Controller
{
    // USER: pinjam buku
    public function store(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $user = $request->user();

        $book = Book::lockForUpdate()->findOrFail($request->book_id);

        if ($book->stok <= 0) {
            return response()->json([
                'message' => 'Stok buku habis'
            ], 400);
        }

        DB::transaction(function () use ($user, $book) {
            Borrowing::create([
                'user_id'      => $user->id,
                'book_id'      => $book->id,
                'borrowed_at'  => now(),
                'due_date'     => now()->addDays(7),
                'status'       => 'borrowed',
            ]);

            $book->decrement('stok');
        });

        return response()->json([
            'message' => 'Buku berhasil dipinjam'
        ]);
    }

    // USER: riwayat peminjaman
    public function myBorrowings(Request $request)
    {
        return $request->user()
            ->borrowings()
            ->with('book')
            ->latest()
            ->get();
    }

    // USER: kembalikan buku (FINAL FIX)
    public function returnBook(Request $request, $id)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        $borrowing = Borrowing::with('book')
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->whereNull('returned_at')
            ->first();

        if (! $borrowing) {
            return response()->json([
                'message' => 'Data peminjaman tidak ditemukan'
            ], 404);
        }

        if (! $borrowing->book) {
            return response()->json([
                'message' => 'Data buku tidak valid'
            ], 422);
        }

        DB::transaction(function () use ($borrowing) {
            $borrowing->update([
                'returned_at' => now(),
                'status'      => 'returned',
            ]);

            // IMPORTANT: pakai relation method
            $borrowing->book()->increment('stok');
        });

        return response()->json([
            'message' => 'Buku berhasil dikembalikan'
        ]);
    }

    // ADMIN: semua peminjaman
    public function index()
    {
        return Borrowing::with(['user', 'book'])
            ->latest()
            ->get();
    }
}
