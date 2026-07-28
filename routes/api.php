<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Internal API for Python backend (protected by secret)
Route::middleware('internal.api')->prefix('internal')->group(function () {

    Route::post('/send-notification', function (Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'title' => 'required|string',
            'message' => 'required|string',
            'type' => 'nullable|string',
            'data' => 'nullable|array',
        ]);

        $user = \App\Models\User::find($validated['user_id']);

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        try {
            $user->notify(new \App\Notifications\TradingNotification([
                'title' => $validated['title'],
                'message' => $validated['message'],
                'type' => $validated['type'] ?? 'info',
                'data' => $validated['data'] ?? [],
            ]));

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    });
});

// Internal API for Python backend
