<?php

namespace App\Http\Controllers\Admin;

use App\AdminSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/Login');
    }

    public function store(Request $request, AdminSession $session, string $language): RedirectResponse
    {
        $validator = Validator::make($request->only('email', 'password'), [
            'email' => ['bail', 'required', 'string', 'max:255', 'email'],
            'password' => ['bail', 'required', 'string', AdminSession::PASSWORD_FORMAT],
        ], [
            'email.required' => __('admin.email_required'),
            'email.*' => __('admin.email_invalid'),
            'password.required' => __('admin.password_required'),
            'password.*' => __('admin.failed'),
        ]);

        if ($validator->fails()) {
            return to_route('admin.login', $language)->withErrors($validator);
        }

        if ($error = $session->attempt($validator->validated(), $request->ip())) {
            return to_route('admin.login', $language)->withErrors(['credentials' => $error]);
        }

        return to_route('admin.home', $language);
    }

    public function destroy(Request $request, AdminSession $session, string $language): RedirectResponse
    {
        $session->end($request);

        return to_route('admin.login', $language);
    }
}
