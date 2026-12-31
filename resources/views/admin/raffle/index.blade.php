@extends('layouts.admin')
@section('title', 'Raffle draw')

@push('head')
<style>
    .raffle-page {
        min-height: calc(100vh - 140px);
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(260px, .45fr);
        gap: 1.25rem;
    }

    .raffle-stage,
    .raffle-history {
        background: #fff;
        border: 1px solid #e8e6df;
        border-radius: 8px;
    }

    .raffle-stage {
        position: relative;
        overflow: hidden;
        min-height: 520px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        background:
            radial-gradient(circle at 50% 42%, rgba(201, 162, 74, .16), transparent 24%),
            linear-gradient(145deg, #101a35 0%, #18294f 65%, #101a35 100%);
        color: #fff;
    }

    .raffle-stage::before,
    .raffle-stage::after {
        content: '';
        position: absolute;
        width: 180px;
        height: 180px;
        border: 1px solid rgba(255, 255, 255, .08);
        transform: rotate(45deg);
    }

    .raffle-stage::before {
        left: -110px;
        top: -110px;
    }

    .raffle-stage::after {
        right: -110px;
        bottom: -110px;
    }

    .raffle-controls {
        position: absolute;
        z-index: 2;
        top: 1.25rem;
        left: 1.25rem;
        right: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .scope-switch {
        display: inline-flex;
        padding: 4px;
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 8px;
        background: rgba(255, 255, 255, .08);
    }

    .scope-switch label {
        margin: 0;
        cursor: pointer;
    }

    .scope-switch input {
        position: absolute;
        opacity: 0;
    }

    .scope-switch span {
        display: block;
        padding: .55rem .75rem;
        border-radius: 5px;
        color: #dbe3f5;
        font-size: .82rem;
        font-weight: 700;
    }

    .scope-switch input:checked+span {
        background: #c9a24a;
        color: #111827;
    }

    .raffle-counts {
        display: flex;
        gap: .5rem;
    }

    .raffle-count {
        min-width: 82px;
        padding: .55rem .65rem;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 6px;
        background: rgba(8, 15, 34, .38);
    }

    .raffle-count strong {
        display: block;
        font-size: 1.25rem;
        line-height: 1;
    }

    .raffle-count small {
        color: #b9c4dc;
    }

    .winner-card {
        position: relative;
        z-index: 1;
        width: min(520px, 100%);
        text-align: center;
    }

    .winner-kicker {
        margin-bottom: .75rem;
        color: #c9a24a;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .ticket-number {
        min-height: 112px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem 1.25rem;
        border: 1px solid rgba(201, 162, 74, .55);
        border-radius: 8px;
        background: rgba(255, 255, 255, .07);
        box-shadow: 0 18px 50px rgba(0, 0, 0, .22);
        font-size: clamp(2rem, 5vw, 4.25rem);
        font-weight: 900;
        line-height: 1;
        letter-spacing: .06em;
    }

    .ticket-number.spinning {
        animation: ticketPulse .16s linear infinite;
    }

    .winner-details {
        min-height: 54px;
        margin-top: 1rem;
    }

    .winner-details strong {
        display: block;
        font-size: 1.05rem;
    }

    .winner-details span {
        color: #cbd4e7;
    }

    .raffle-actions {
        display: flex;
        justify-content: center;
        gap: .75rem;
        margin-top: 1.25rem;
    }

    .raffle-action {
        min-width: 145px;
        min-height: 48px;
        border-radius: 6px;
        font-weight: 800;
    }

    .raffle-history {
        padding: 1rem;
    }

    .raffle-history h2 {
        font-size: 1rem;
        margin: 0 0 1rem;
    }

    .winner-list {
        display: grid;
        gap: .65rem;
    }

    .winner-row {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .75rem;
        border: 1px solid #eceaf2;
        border-radius: 6px;
    }

    .winner-order {
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: #f4edda;
        color: #806520;
        font-weight: 800;
    }

    .winner-row strong {
        display: block;
        font-size: .9rem;
    }

    .winner-row small {
        color: #7a8293;
    }

    @keyframes ticketPulse {
        50% {
            transform: scale(.985);
            opacity: .72;
        }
    }

    @media (max-width: 991px) {
        .raffle-page {
            grid-template-columns: 1fr;
        }

        .raffle-history {
            min-height: 180px;
        }
    }

    @media (max-width: 575px) {
        .raffle-stage {
            min-height: 560px;
            padding: 1rem;
        }

        .raffle-controls {
            top: .75rem;
            left: .75rem;
            right: .75rem;
            flex-direction: column;
        }

        .raffle-counts {
            width: 100%;
        }

        .raffle-count {
            flex: 1;
        }

        .winner-card {
            margin-top: 110px;
        }

        .raffle-actions {
            flex-direction: column;
        }

        .raffle-action {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="raffle-page">
    <section class="raffle-stage">
        <div class="raffle-controls">
            <div class="scope-switch" aria-label="Raffle ticket scope">
                <label>
                    <input type="radio" name="scope" value="all" @checked($scope==='all' )>
                    <span>All tickets</span>
                </label>
                <label>
                    <input type="radio" name="scope" value="checked_in" @checked($scope==='checked_in' )>
                    <span>Checked-in</span>
                </label>
            </div>
            <a href="{{ route('raffle.display') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light text-nowrap">
                <i class="bi bi-display me-1"></i>Open display window
            </a>
            <div class="raffle-counts">
                <div class="raffle-count"><strong id="eligibleCount">{{ $eligibleCount }}</strong><small>Eligible</small></div>
                <div class="raffle-count"><strong id="remainingCount">{{ $remainingCount }}</strong><small>Remaining</small></div>
            </div>
        </div>

        <div class="winner-card">
            <div class="winner-kicker" id="winnerKicker">Raffle draw</div>
            <div class="ticket-number" id="ticketNumber">Ready</div>
            <div class="winner-details" id="winnerDetails"></div>
            <div class="raffle-actions">
                <button type="button" class="btn btn-gold raffle-action" id="drawButton" disabled>
                    <i class="bi bi-shuffle me-2"></i>Draw winner
                </button>
                <button type="button" class="btn btn-outline-light raffle-action" id="startButton">
                    <i class="bi bi-play-fill me-2"></i>Start raffle
                </button>
                <button type="button" class="btn btn-outline-light raffle-action" id="resetButton">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>Reset
                </button>
            </div>
        </div>
    </section>

    <aside class="raffle-history">
        <h2>Drawn tickets <span class="badge text-bg-secondary" id="drawnCount">{{ $winners->count() }}</span></h2>
        <div class="winner-list" id="winnerList">
            @forelse($winners as $index => $winner)
            <div class="winner-row">
                <div class="winner-order">{{ $winners->count() - $index }}</div>
                <div>
                    <strong>{{ $winner->ticket_number }}</strong>
                    <small>{{ $winner->holder_name ?: 'Guest' }} · {{ $winner->categoryLabel() }}</small>
                </div>
            </div>
            @empty
            <p class="text-muted small mb-0" id="emptyHistory">No tickets drawn yet.</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    (() => {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const drawButton = document.getElementById('drawButton');
            const startButton = document.getElementById('startButton');
            const resetButton = document.getElementById('resetButton');
            const ticketNumber = document.getElementById('ticketNumber');
            const winnerDetails = document.getElementById('winnerDetails');
            const winnerKicker = document.getElementById('winnerKicker');
            const winnerList = document.getElementById('winnerList');
            const eligibleCount = document.getElementById('eligibleCount');
            const remainingCount = document.getElementById('remainingCount');
            const drawnCount = document.getElementById('drawnCount');

            const post = async (url, body = {}) => {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(body),
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Unable to complete raffle action.');
                return data;
            };

            const selectedScope = () => document.querySelector('input[name="scope"]:checked').value;

            startButton.addEventListener('click', async () => {
                startButton.disabled = true;
                try {
                    const data = await post(@json(route('admin.raffle.start')), {
                        scope: selectedScope()
                    });
                    eligibleCount.textContent = data.eligible;
                    remainingCount.textContent = data.eligible;
                    drawnCount.textContent = '0';
                    winnerList.innerHTML = '<p class="text-muted small mb-0">No tickets drawn yet.</p>';
                    ticketNumber.textContent = 'Ready';
                    ticketNumber.classList.remove('spinning');
                    winnerDetails.innerHTML = '';
                    winnerKicker.textContent = 'Raffle started';
                    drawButton.disabled = data.eligible === 0;
                } catch (error) {
                    alert(error.message);
                } finally {
                    startButton.disabled = false;
                }
            });

            resetButton.addEventListener('click', async () => {
                try {
                    const data = await post(@json(route('admin.raffle.reset')));
                    eligibleCount.textContent = data.eligible;
                    remainingCount.textContent = data.eligible;
                    drawnCount.textContent = '0';
                    winnerList.innerHTML = '<p class="text-muted small mb-0">No tickets drawn yet.</p>';
                    ticketNumber.textContent = 'Ready';
                    winnerDetails.innerHTML = '';
                    winnerKicker.textContent = 'Raffle reset';
                    drawButton.disabled = data.eligible === 0;
                } catch (error) {
                    alert(error.message);
                }
            });

            drawButton.addEventListener('click', async () => {
                drawButton.disabled = true;
                ticketNumber.classList.add('spinning');
                winnerKicker.textContent = 'Selecting winner';

                try {
                    await new Promise(resolve => setTimeout(resolve, 900));
                    const data = await post(@json(route('admin.raffle.draw')));
                    ticketNumber.textContent = data.ticket_number;
                    winnerDetails.replaceChildren();
                    const winnerName = document.createElement('strong');
                    winnerName.textContent = data.holder_name || 'Guest';
                    const winnerCategory = document.createElement('span');
                    winnerCategory.textContent = data.category;
                    winnerDetails.append(winnerName, winnerCategory);
                    winnerKicker.textContent = 'Winner selected';
                    eligibleCount.textContent = data.drawn + data.remaining;
                    remainingCount.textContent = data.remaining;
                    drawnCount.textContent = data.drawn;

                    const empty = winnerList.querySelector('p');
                    if (empty) empty.remove();
                    const winnerRow = document.createElement('div');
                    winnerRow.className = 'winner-row';
                    const winnerOrder = document.createElement('div');
                    winnerOrder.className = 'winner-order';
                    winnerOrder.textContent = data.drawn;
                    const winnerMeta = document.createElement('div');
                    const winnerTicket = document.createElement('strong');
                    winnerTicket.textContent = data.ticket_number;
                    const winnerSubtitle = document.createElement('small');
                    winnerSubtitle.textContent = `${data.holder_name || 'Guest'} · ${data.category}`;
                    winnerMeta.append(winnerTicket, document.createElement('br'), winnerSubtitle);
                    winnerRow.append(winnerOrder, winnerMeta);
                    winnerList.prepend(winnerRow);

                    if (data.remaining === 0) drawButton.disabled = true;
                    else drawButton.disabled = false;
                } catch (error) {
                    alert(error.message);
                    drawButton.disabled = false;
                } finally {
                    ticketNumber.classList.remove('spinning');
                }
            });

            drawButton.disabled = @json(! $raffleStarted || $winners->count() >= $eligibleCount);
        })();
</script>
@endpush