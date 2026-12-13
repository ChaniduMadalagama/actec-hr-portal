<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminAccountController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::query()
            ->where('role', 'admin')
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'username', 'email']));
    }

    public function store(Request $request): JsonResponse
    {
        $details = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'username' => 'required|string|max:64|alpha_dash:ascii|unique:users,username',
        ]);

        $password = Str::password(24);
        $admin = User::create($details + [
            'password' => $password,
            'role' => 'admin',
            'current_status' => 'off_duty',
        ]);

        return response()->json([
            'admin' => $admin->only('id', 'name', 'username', 'email'),
            'initialPassword' => $password,
        ], 201)->header('Cache-Control', 'no-store');
    }
}
