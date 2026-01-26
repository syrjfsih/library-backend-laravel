<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Admin\BookController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Tempat mendefinisikan semua route API.
|
*/

// =====================
// AUTH ROUTES
// =====================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// =====================
// USER ROUTES (authenticated)
// =====================
Route::middleware('auth:sanctum')->group(function () {

    // Info user yang sedang login
    Route::get('/me', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ]
        ]);
    });

    // List semua user (testing)
    Route::get('/users', function () {
        return response()->json([
            'success' => true,
            'data' => User::all(['id', 'name', 'email', 'role'])
        ]);
    });

    // =====================
    // USER BOOK ROUTES
    // =====================
    // Lihat semua buku
    Route::get('/books', function () {
        return response()->json([
            'success' => true,
            'data' => \App\Models\Book::all()
        ]);
    });

    // Pinjam buku
    Route::post('/books/{id}/borrow', function ($id, Request $request) {
        $book = \App\Models\Book::find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak ditemukan'
            ], 404);
        }

        if ($book->stok < 1) {
            return response()->json([
                'success' => false,
                'message' => 'Stok buku habis'
            ], 400);
        }

        // Kurangi stok
        $book->stok -= 1;
        $book->save();

        // Simpan info peminjaman (opsional, butuh relasi loans di model User)
        if (method_exists($request->user(), 'loans')) {
            $request->user()->loans()->create([
                'book_id' => $book->id,
                'status' => 'dipinjam',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dipinjam',
            'data' => $book
        ]);
    });
});

// =====================
// ADMIN ROUTES
// =====================
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        // CRUD buku (admin only)
        Route::apiResource('books', BookController::class);

        // Dashboard admin
        Route::get('/dashboard', function (Request $request) {
            return response()->json([
                'success' => true,
                'message' => 'Welcome Admin',
                'data' => [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                ]
            ]);
        });
});
