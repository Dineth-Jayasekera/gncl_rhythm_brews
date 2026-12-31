<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $event = Event::current();
        $payments = Payment::with('booking', 'recorder')
            ->whereHas('booking', fn ($q) => $q->where('event_id', $event->id))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', '%'.$request->q.'%')
                ->orWhereHas('booking', fn ($b) => $b->where('reference', 'like', '%'.$request->q.'%')->orWhere('customer_email', 'like', '%'.$request->q.'%'))))
            ->latest('id')->paginate(15)->withQueryString();

        $unpaid = Booking::where('event_id', $event->id)->whereIn('status', ['pending', 'approved'])
            ->whereIn('payment_status', ['unpaid', 'partial'])->latest('id')->limit(10)->get();

        return view('admin.payments.index', [
            'event' => $event, 'payments' => $payments, 'unpaid' => $unpaid,
            'totals' => [
                'received' => (float) Payment::whereHas('booking', fn ($q) => $q->where('event_id', $event->id))->sum('amount'),
                'outstanding' => (float) Booking::where('event_id', $event->id)->whereIn('status', ['pending', 'approved'])->selectRaw('COALESCE(SUM(total_amount - amount_paid),0) s')->value('s'),
            ],
        ]);
    }

    public function store(Request $request, Booking $booking, PaymentService $svc)
    {
        $methods = $booking->event->paymentMethods();
        $d = $request->validate([
            'method' => ['required', 'string', 'in:'.implode(',', array_map(fn ($m) => str_replace(',', '', $m), $methods))],
            'reference' => ['nullable', 'string', 'max:190'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $payment = $svc->record($booking, $d, $request->file('receipt'), Auth::guard('admin')->user());
        ActivityLogger::log('payment_recorded', $payment, "{$booking->reference}: {$payment->amount}");

        return back()->with('success', 'Payment recorded.');
    }

    public function destroy(Payment $payment, PaymentService $svc)
    {
        ActivityLogger::log('payment_deleted', $payment, "{$payment->booking->reference}: {$payment->amount}");
        $svc->delete($payment);

        return back()->with('success', 'Payment removed and balance recalculated.');
    }

    public function receipt(Payment $payment)
    {
        abort_unless($payment->receiptExists(), 404);

        return Storage::disk('local')->response($payment->receipt_path);
    }
}
