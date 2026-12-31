@extends('layouts.customer')

@section('content')
<section class="hero" @if($event->posterUrl()) style="--poster:url('{{ $event->posterUrl() }}')" @endif>
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 order-2 order-lg-1">
                <span class="eyebrow">{{ $event->platform_name }} presents</span>
                <h1 class="hero-title">{{ $event->title }}</h1>
                <ul class="hero-meta list-unstyled">
                    @if($event->event_date)
                        <li><i class="bi bi-calendar-event"></i>
                            {{ $event->event_date->format('l, d F Y') }}
                            @if($event->start_time)· {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}@if($event->end_time) – {{ \Carbon\Carbon::parse($event->end_time)->format('h:i A') }}@endif @endif
                        </li>
                    @endif
                    @if($event->venue)<li><i class="bi bi-geo-alt"></i> {{ $event->venue }}@if($event->address), {{ $event->address }}@endif</li>@endif
                </ul>
                @if($closedReason)
                    <div class="alert alert-warning d-inline-block"><i class="bi bi-info-circle me-1"></i>{{ $closedReason }}</div>
                @else
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('book') }}" class="btn btn-gold btn-lg"><i class="bi bi-ticket-perforated me-2"></i>Book Tickets</a>
                        <a href="{{ route('book') }}?type=table" class="btn btn-outline-gold btn-lg"><i class="bi bi-grid-3x3-gap me-2"></i>Reserve a Table</a>
                    </div>
                @endif
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <div class="poster-frame">
                    @if($event->posterUrl())
                        <img src="{{ $event->posterUrl() }}" alt="{{ $event->title }} poster" class="poster-img">
                    @else
                        <div class="poster-fallback"><i class="bi bi-music-note-list"></i><span>{{ $event->title }}</span></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@if($event->description)
<section class="section">
    <div class="container narrow">
        <h2 class="section-title">About the Event</h2>
        <div class="prose">{!! nl2br(e($event->description)) !!}</div>
    </div>
</section>
@endif

<section class="section section-alt" id="tickets">
    <div class="container">
        <h2 class="section-title text-center">Tickets &amp; Tables</h2>
        <p class="text-center text-muted-soft mb-3">Choose individual tickets or reserve an entire table for your group.</p>
        <div class="d-flex justify-content-center gap-2 mb-5 flex-wrap">
            <span class="badge badge-soft-gold">{{ $availableTickets }} tickets available</span>
            <span class="badge badge-soft-gold">{{ $availableTables }} tables available</span>
        </div>
        <div class="row g-4 justify-content-center">
            @foreach($categories as $c)
                <div class="col-sm-6 col-lg-4">
                    <div class="ticket-card h-100">
                        <div class="ticket-card-top">
                            <h3>{{ $c->name }}</h3>
                            <div class="price">{{ $event->money($c->price) }}</div>
                        </div>
                        <div class="ticket-card-body">
                            <p>{{ $c->description }}</p>
                            @php($sold = $c->soldCount())
                            @php($left = $c->availableCount())
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge badge-soft-gold">{{ $c->quantity }} total</span>
                                <span class="badge badge-soft-gold">{{ $sold }} held / sold</span>
                                <span class="badge {{ $left > 0 ? 'badge-soft-green' : 'badge-soft-red' }}">{{ $left > 0 ? $left.' available' : 'Sold out' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            @if($tableRange && $tableRange->n > 0)
                <div class="col-sm-6 col-lg-4">
                    <div class="ticket-card ticket-card-feature h-100">
                        <div class="ticket-card-top">
                            <h3>Full Table</h3>
                            <div class="price">
                                @if($tableRange->lo == $tableRange->hi){{ $event->money($tableRange->lo) }}@else{{ $event->money($tableRange->lo) }} – {{ number_format($tableRange->hi, 2) }}@endif
                            </div>
                        </div>
                        <div class="ticket-card-body">
                            <p>Reserve a whole table for your group and pick it on the interactive seating plan.</p>
                            <span class="badge badge-soft-gold">{{ $availableTables }} available</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

@if($event->booking_instructions)
<section class="section">
    <div class="container narrow">
        <h2 class="section-title">How to Book</h2>
        <div class="prose">{!! nl2br(e($event->booking_instructions)) !!}</div>
    </div>
</section>
@endif

<section class="section section-alt">
    <div class="container narrow text-center">
        <h2 class="section-title">Contact &amp; Venue</h2>
        <div class="row g-3 justify-content-center">
            @if($event->venue)<div class="col-md-4"><div class="info-tile"><i class="bi bi-geo-alt"></i><strong>{{ $event->venue }}</strong><span>{{ $event->address }}</span></div></div>@endif
            @if($event->contact_phone)<div class="col-md-4"><div class="info-tile"><i class="bi bi-telephone"></i><strong>Phone</strong><span>{{ $event->contact_phone }}</span></div></div>@endif
            @if($event->contact_email)<div class="col-md-4"><div class="info-tile"><i class="bi bi-envelope"></i><strong>Email</strong><span>{{ $event->contact_email }}</span></div></div>@endif
        </div>
        @if($event->terms)
            <details class="terms mt-4 text-start"><summary>Terms &amp; Conditions</summary><div class="prose mt-2">{!! nl2br(e($event->terms)) !!}</div></details>
        @endif
    </div>
</section>
@endsection
