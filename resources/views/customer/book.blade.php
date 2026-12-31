@extends('layouts.customer')
@section('title', 'Book tickets – '.$event->title)

@section('content')
<section class="book-page">
<div class="container book-container">
    <div class="text-center mb-4">
        <h1 class="book-title">{{ $event->title }}</h1>
        <p class="text-muted-soft mb-0">Secure your place in a few simple steps</p>
    </div>

    <ol class="stepper" id="stepper" aria-label="Booking progress">
        <li data-step="1"><span>1</span><em>Email</em></li>
        <li data-step="2"><span>2</span><em>Verify</em></li>
        <li data-step="3"><span>3</span><em>Type</em></li>
        <li data-step="4"><span>4</span><em>Select</em></li>
        <li data-step="5"><span>5</span><em>Details</em></li>
        <li data-step="6"><span>6</span><em>Confirm</em></li>
    </ol>

    <div class="alert alert-warning d-none" id="closedBanner"></div>

    <div class="panel" id="loading"><div class="text-center py-5"><div class="spinner-border text-gold" role="status"></div></div></div>

    {{-- Step 1 --}}
    <div class="panel d-none" data-panel="1">
        <h2 class="panel-title">Verify your email</h2>
        <p class="text-muted-soft">Enter your email address and we'll send you a 6-digit verification code.</p>
        <form id="emailForm" novalidate>
            <label for="emailInput" class="form-label">Email address</label>
            <input type="email" id="emailInput" class="form-control form-control-lg" autocomplete="email" placeholder="you@example.com" required>
            <div class="invalid-feedback" id="emailError"></div>
            <button class="btn btn-gold btn-lg w-100 mt-3" id="sendOtpBtn" type="submit">Send verification code</button>
        </form>
    </div>

    {{-- Step 2 --}}
    <div class="panel d-none" data-panel="2">
        <h2 class="panel-title">Enter the code</h2>
        <p class="text-muted-soft">We sent a 6-digit code to <strong id="otpEmailLabel"></strong>.</p>
        <form id="otpForm" novalidate>
            <label for="otpInput" class="form-label">Verification code</label>
            <input type="text" id="otpInput" class="form-control form-control-lg otp-input" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="••••••" required>
            <div class="invalid-feedback" id="otpError"></div>
            <div class="d-flex justify-content-between small mt-2">
                <span>Expires in <strong id="otpCountdown">--:--</strong></span>
                <button type="button" class="btn btn-link p-0 small" id="resendBtn" disabled>Resend code</button>
            </div>
            <button class="btn btn-gold btn-lg w-100 mt-3" id="verifyOtpBtn" type="submit">Verify &amp; continue</button>
            <button type="button" class="btn btn-link w-100 mt-1" id="changeEmailBtn">Use a different email</button>
        </form>
    </div>

    {{-- Step 3 --}}
    <div class="panel d-none" data-panel="3">
        <div class="verified-chip"><i class="bi bi-patch-check-fill"></i> <span id="verifiedEmail"></span>
            <button class="btn btn-link btn-sm p-0 ms-2" id="signOutBtn" type="button">Change</button></div>
        <h2 class="panel-title">What would you like to book?</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <button class="type-card" type="button" data-type="individual">
                    <i class="bi bi-ticket-perforated"></i><strong>Individual Tickets</strong>
                    <span>Choose a ticket category and quantity.</span>
                </button>
            </div>
            <div class="col-md-6">
                <button class="type-card" type="button" data-type="table" id="tableTypeCard">
                    <i class="bi bi-grid-3x3-gap"></i><strong>Reserve a Table</strong>
                    <span>Book an entire table from the seating plan.</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Step 4: individual --}}
    <div class="panel d-none" data-panel="4" data-variant="individual">
        <h2 class="panel-title">Choose your tickets</h2>
        <div id="categoryList" class="d-grid gap-3"></div>
        <div class="total-bar"><span>Total</span><strong id="ticketTotal">—</strong></div>
        <div class="nav-row"><button class="btn btn-outline-light" data-back>Back</button><button class="btn btn-gold" id="ticketNext" disabled>Continue</button></div>
    </div>

    {{-- Step 4: table --}}
    <div class="panel d-none" data-panel="4" data-variant="table">
        <h2 class="panel-title">Pick your table</h2>
        <div class="legend" aria-label="Legend">
            <span><i class="dot s-available"></i>Available</span>
            <span><i class="dot s-partial"></i>Partially booked (some seats taken)</span>
            <span><i class="dot s-pending"></i>Pending approval</span>
            <span><i class="dot s-booked"></i>Booked</span>
            <span><i class="dot s-disabled"></i>Unavailable</span>
        </div>
        <div class="plan-tools">
            <button class="btn btn-sm btn-outline-light" id="zoomOut" aria-label="Zoom out"><i class="bi bi-zoom-out"></i></button>
            <button class="btn btn-sm btn-outline-light" id="zoomIn" aria-label="Zoom in"><i class="bi bi-zoom-in"></i></button>
            <small class="text-muted-soft ms-2"><i class="bi bi-arrow-repeat me-1"></i>Updates automatically</small>
        </div>
        <div class="plan-scroll" id="planScroll"><div class="plan" id="plan"></div></div>
        <div class="selection-card" id="selectionCard" hidden>
            <div><span class="small text-muted-soft">Selected table</span>
                <h3 id="selName"></h3>
                <p class="mb-0"><i class="bi bi-people me-1"></i><span id="selCapacity"></span> seats · <strong id="selPrice"></strong></p></div>
            <button class="btn btn-gold" id="confirmTable">Confirm selection</button>
        </div>
        <p class="text-muted-soft mt-3 mb-0 small" id="planHint">Tap a green table to select it.</p>
        <div class="nav-row"><button class="btn btn-outline-light" data-back>Back</button></div>
    </div>

    {{-- Step 5 --}}
    <div class="panel d-none" data-panel="5">
        <h2 class="panel-title">Your details</h2>
        <form id="detailsForm" novalidate>
            <div class="mb-3"><label class="form-label" for="fName">Full name</label>
                <input class="form-control" id="fName" autocomplete="name" maxlength="120" required><div class="invalid-feedback">Please enter your full name.</div></div>
            <div class="mb-3"><label class="form-label" for="fEmail">Email (verified)</label>
                <input class="form-control" id="fEmail" readonly></div>
            <div class="mb-3"><label class="form-label" for="fMobile">Mobile number</label>
                <input class="form-control" id="fMobile" type="tel" autocomplete="tel" placeholder="+94 7X XXX XXXX" required><div class="invalid-feedback">Please enter a valid mobile number.</div></div>
            <div class="mb-3"><label class="form-label" for="fSpecial">Special requirements <span class="text-muted-soft">(optional)</span></label>
                <textarea class="form-control" id="fSpecial" rows="2" maxlength="1000"></textarea></div>
            <div id="attendeesBox" class="mb-3 d-none">
                <label class="form-label">Attendee details <span class="text-muted-soft">(optional)</span></label>
                <div id="attendeeList" class="row g-2"></div>
            </div>
            <div class="nav-row"><button type="button" class="btn btn-outline-light" data-back>Back</button><button class="btn btn-gold" type="submit">Review booking</button></div>
        </form>
    </div>

    {{-- Step 6 --}}
    <div class="panel d-none" data-panel="6">
        <h2 class="panel-title">Review &amp; submit</h2>
        <div class="summary" id="summary"></div>
        <div class="selection-card mt-3" aria-label="Payment bank details">
            <div class="w-100">
                <h3 class="mb-2">Bank details</h3>
                <dl class="row mb-0 small">
                    <dt class="col-4 col-md-3">Name</dt><dd class="col-8 col-md-9">Lions Club of Gothatuwa New Century Leo</dd>
                    <dt class="col-4 col-md-3">Account number</dt><dd class="col-8 col-md-9"><strong>1009 6100 5201</strong></dd>
                    <dt class="col-4 col-md-3">Bank</dt><dd class="col-8 col-md-9">Sampath Bank</dd>
                    <dt class="col-4 col-md-3">Branch</dt><dd class="col-8 col-md-9">Nawam Mawatha Branch</dd>
                </dl>
                <p class="small mb-0 mt-2"><strong>Note:</strong> Please use your booking reference as the payment reference when making the payment.</p>
            </div>
        </div>
        <div class="form-check my-3">
            <input class="form-check-input" type="checkbox" id="agree">
            <label class="form-check-label" for="agree">I confirm the details above are correct{!! $event->terms ? ' and accept the <a href="#" id="termsLink">terms &amp; conditions</a>' : '' !!}.</label>
        </div>
        <div class="nav-row"><button class="btn btn-outline-light" data-back>Back</button><button class="btn btn-gold btn-lg" id="submitBooking" disabled>Submit booking request</button></div>
    </div>

    {{-- Success --}}
    <div class="panel d-none text-center" data-panel="done">
        <div class="success-icon"><i class="bi bi-check2-circle"></i></div>
        <h2 class="panel-title">Request submitted</h2>
        <p class="ref-chip">Reference: <strong id="doneRef"></strong></p>
        <p id="doneMessage" class="mb-4"></p>
        <a href="{{ route('home') }}" class="btn btn-outline-light">Back to event page</a>
        <a href="{{ route('book') }}" class="btn btn-gold">Make another booking</a>
    </div>
</div>
</section>
@endsection

@push('scripts')
<script>window.BOOKING = { terms: @json($event->terms), initialType: @json(request('type')) };</script>
<script src="{{ asset('js/book.js') }}?v={{ filemtime(public_path('js/book.js')) }}"></script>
@endpush
