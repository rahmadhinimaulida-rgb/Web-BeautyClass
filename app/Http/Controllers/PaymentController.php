<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function show(Request $request, CourseClass $courseClass): View|RedirectResponse
    {
        abort_unless($courseClass->price > 0, 404);

        $registration = $courseClass->registrations()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($registration->status === 'confirmed') {
            return redirect()->route('dashboard');
        }

        abort_unless($registration->status === 'pending', 404);

        return view('payments.show', [
            'courseClass' => $courseClass,
            'registration' => $registration,
            'bankName' => config('services.beautyclass.bank_name'),
            'bankAccount' => config('services.beautyclass.bank_account'),
            'bankHolder' => config('services.beautyclass.bank_holder'),
        ]);
    }

    public function submitProof(Request $request, CourseClass $courseClass): RedirectResponse
    {
        abort_unless($courseClass->price > 0, 404);

        $registration = $courseClass->registrations()
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $previousPath = $registration->payment_proof_path;
        $path = $data['proof']->store('payment-proofs', 'local');
        if ($path === false) {
            return back()->withErrors(['proof' => 'Bukti transfer gagal disimpan. Silakan coba lagi.']);
        }

        $registration->update(['payment_proof_path' => $path]);

        if ($previousPath) {
            Storage::disk('local')->delete($previousPath);
        }

        return redirect()->route('payments.show', $courseClass)
            ->with('success', 'Bukti transfer terkirim. Admin akan memverifikasi pembayaranmu.');
    }

    public function downloadProof(Request $request, Registration $registration): StreamedResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless(
            $registration->payment_proof_path
            && Storage::disk('local')->exists($registration->payment_proof_path),
            404,
        );

        return Storage::disk('local')->download($registration->payment_proof_path);
    }
}
