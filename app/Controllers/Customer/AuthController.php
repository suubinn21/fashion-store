<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

class AuthController
{
    public function showLogin(Request $request): Response
    {
        if (Auth::check()) {
            return Response::redirect($this->redirectTargetByRole());
        }
        return Response::view('customer/login', [
            'pageTitle' => 'Đăng nhập — Fashion Store',
            'redirect' => $request->query('redirect', ''),
        ], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        try {
            $identifier = (string) ($request->input('identifier') ?? '');
            $password = (string) ($request->input('password') ?? '');
            $user = (new AuthService())->login($identifier, $password);

            Session::flash('success', 'Chào mừng trở lại, ' . $user['full_name'] . '!');
            $redirect = trim((string) ($request->input('redirect') ?? ''));
            if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
                return Response::redirect($redirect);
            }
            return Response::redirect($this->redirectTargetByRole());
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/login');
        }
    }

    public function showRegister(Request $request): Response
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }
        return Response::view('customer/register', [
            'pageTitle' => 'Đăng ký tài khoản — Fashion Store',
        ], 'layouts/auth');
    }

    public function register(Request $request): Response
    {
        try {
            $user = (new AuthService())->register($request->all());
            Auth::loginUser((int) $user['id']);
            Session::flash('success', 'Tạo tài khoản thành công! Chào mừng bạn đến với Fashion Store.');
            return Response::redirect('/');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/register');
        }
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        return Response::redirect('/login');
    }

    public function showForgotPassword(Request $request): Response
    {
        return Response::view('customer/forgot_password', [
            'pageTitle' => 'Quên mật khẩu — Fashion Store',
        ], 'layouts/auth');
    }

    public function forgotPassword(Request $request): Response
    {
        (new AuthService())->requestPasswordReset((string) ($request->input('email') ?? ''));
        Session::flash('success', 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được tạo.');
        return Response::redirect('/forgot-password');
    }

    public function showResetPassword(Request $request): Response
    {
        return Response::view('customer/reset_password', [
            'pageTitle' => 'Đặt lại mật khẩu — Fashion Store',
            'token' => (string) ($request->query('token') ?? ''),
        ], 'layouts/auth');
    }

    public function resetPassword(Request $request): Response
    {
        try {
            (new AuthService())->resetPassword((string) ($request->input('token') ?? ''), (string) ($request->input('password') ?? ''));
            Session::flash('success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập.');
            return Response::redirect('/login');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/reset-password?token=' . urlencode((string) $request->input('token', '')));
        }
    }

    private function redirectTargetByRole(): string
    {
        return match (Auth::role()) {
            'admin' => '/admin',
            'cashier' => '/staff',
            default => '/',
        };
    }
}
