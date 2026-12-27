<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminHomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Home', [
            'staff' => [
                'name' => $user->name,
                'role' => $user->admin_role->value,
            ],
        ]);
    }
}
