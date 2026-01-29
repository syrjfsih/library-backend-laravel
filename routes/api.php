<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BorrowingController;
use App\Http\Controllers\Admin\BookController;
use App\Models\User;
use App\Models\Book;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Semua route API aplikasi
|--------------------------------------------------------------------------
*/

// =====================
// AUTH ROUTES
// =====================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// =====================
// AUTHENTICATED ROUTES
// =====================
Route::middleware('auth:sanctum')->group(function () {

    // =====================
    // USER PROFILE
    // =====================
    Route::get('/me', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => [
                'id'    => $request->user()->id,
                'name'  => $request->user()->name,
                'email' => $request->user()->email,
                'role'  => $request->user()->role,
            ]
        ]);
    });

    // =====================
    // USERS (testing / dev)
    // =====================
    Route::get('/users', function () {
        return response()->json([
            'success' => true,
            'data' => User::select('id', 'name', 'email', 'role')->get()
        ]);
    });

    // =====================
    // USER BOOK ROUTES
    // =====================
    // Lihat semua buku
    Route::get('/books', function () {
        return response()->json([
            'success' => true,
            'data' => Book::all()
        ]);
    });

    // =====================
    // BORROWING (USER)
    // =====================
    Route::post('/borrow', [BorrowingController::class, 'store']);          // pinjam buku
    Route::get('/borrow/my', [BorrowingController::class, 'myBorrowings']); // riwayat user
    Route::post('/borrow/{id}/return', [BorrowingController::class, 'returnBook']); // kembalikan buku
});

// =====================
// ADMIN ROUTES
// =====================
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        // CRUD buku (admin)
        Route::apiResource('books', BookController::class);

        // Semua data peminjaman
        Route::get('/borrowings', [BorrowingController::class, 'index']);

        // Dashboard admin
        Route::get('/dashboard', function (Request $request) {
            return response()->json([
                'success' => true,
                'message' => 'Welcome Admin',
                'data' => [
                    'id'    => $request->user()->id,
                    'name'  => $request->user()->name,
                    'email' => $request->user()->email,
                ]
            ]);
        });
    });
