<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Raffle Draw · {{ $event->title }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --gold: #c9a24a; --navy: #101a35; }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            overflow: hidden;
            color: #fff;
            background:
                radial-gradient(circle at 50% 44%, rgba(201,162,74,.18), transparent 22%),
                linear-gradient(145deg, #0b1225 0%, #18294f 65%, #0b1225 100%);
            font-family: Georgia, 'Times New Roman', serif;
        }
        .display-shell {
            min-height: 100vh;
            display: grid;
            grid-template-rows: auto 1fr auto;
            padding: clamp(1rem, 3vw, 3rem);
            position: relative;
        }
        .display-shell::before,
        .display-shell::after {
            content: '';
            position: absolute;
            width: clamp(140px, 20vw, 320px);
            height: clamp(140px, 20vw, 320px);
            border: 1px solid rgba(255,255,255,.07);
            transform: rotate(45deg);
        }
        .display-shell::before { left: -12vw; top: -12vw; }
        .display-shell::after { right: -12vw; bottom: -12vw; }
        .display-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: relative;
            z-index: 1;
        }
        .event-name { color: var(--gold); font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .scope-badge {
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 999px;
            padding: .55rem .85rem;
            background: rgba(255,255,255,.06);
            font-family: Arial, sans-serif;
            font-size: clamp(.75rem, 1vw, 1rem);
        }
        .winner-stage {
            min-height: 0;
            display: grid;
            place-items: center;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        .winner-wrap { width: min(1100px, 92vw); }
        .winner-kicker {
            margin-bottom: clamp(.75rem, 2vw, 1.5rem);
            color: var(--gold);
            font-family: Arial, sans-serif;
            font-size: clamp(.85rem, 1.5vw, 1.25rem);
            font-weight: 800;
            letter-spacing: .18em;
            text-transform: uppercase;
        }
        .winner-number {
            min-height: clamp(120px, 18vh, 220px);
            display: grid;
            place-items: center;
            border: 2px solid rgba(201,162,74,.7);
            border-radius: 12px;
            background: rgba(255,255,255,.07);
            box-shadow: 0 30px 80px rgba(0,0,0,.28);
            font-family: Arial, sans-serif;
            font-size: clamp(2.5rem, 9vw, 8rem);
            font-weight: 900;
            letter-spacing: .06em;
            line-height: 1;
        }
        .winner-number.reveal { animation: reveal 900ms cubic-bezier(.2,.8,.2,1); }
        .winner-details { min-height: 70px; margin-top: clamp(.75rem, 2vw, 1.5rem); }
        .winner-details strong { display: block; font-size: clamp(1.25rem, 3vw, 2.5rem); }
        .winner-details span { color: #cbd4e7; font-family: Arial, sans-serif; font-size: clamp(.9rem, 1.5vw, 1.25rem); }
        .display-footer {
            display: flex;
            justify-content: center;
            position: relative;
            z-index: 1;
        }
        .drawn-count {
            border-radius: 999px;
            padding: .7rem 1.1rem;
            background: rgba(255,255,255,.08);
            font-family: Arial, sans-serif;
            font-weight: 700;
        }
        @keyframes reveal {
            0% { opacity: 0; transform: scale(.72) rotateX(30deg); }
            65% { transform: scale(1.04); }
            100% { opacity: 1; transform: scale(1); }
        }
        @media (max-width: 575px) {
            .display-header { align-items: flex-start; }
            .event-name { max-width: 65%; }
            .winner-number { border-radius: 8px; }
        }
    </style>
</head>
<body>
<div class="display-shell">
    <header class="display-header">
        <div class="event-name">{{ $event->platform_name }} · {{ $event->title }}</div>
        <div class="scope-badge" id="scopeBadge">Waiting to start</div>
    </header>

    <main class="winner-stage">
        <div class="winner-wrap">
            <div class="winner-kicker" id="winnerKicker">Raffle draw</div>
            <div class="winner-number" id="winnerNumber">Waiting</div>
            <div class="winner-details" id="winnerDetails"></div>
        </div>
    </main>

    <footer class="display-footer">
        <div class="drawn-count"><span id="drawnCount">0</span> tickets drawn</div>
    </footer>
</div>

<script>
(() => {
    const stateUrl = @json(route('raffle.display.state'));
    const winnerNumber = document.getElementById('winnerNumber');
    const winnerDetails = document.getElementById('winnerDetails');
    const winnerKicker = document.getElementById('winnerKicker');
    const scopeBadge = document.getElementById('scopeBadge');
    const drawnCount = document.getElementById('drawnCount');
    let lastTicket = '';

    async function poll() {
        try {
            const response = await fetch(stateUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!response.ok) return;

            const state = await response.json();
            scopeBadge.textContent = state.started
                ? (state.scope === 'checked_in' ? 'Checked-in tickets' : 'All tickets')
                : 'Waiting to start';
            drawnCount.textContent = state.drawn;

            if (!state.started) {
                if (lastTicket !== '') {
                    winnerNumber.textContent = 'Waiting';
                    winnerDetails.replaceChildren();
                    winnerKicker.textContent = 'Raffle draw';
                    lastTicket = '';
                }
                return;
            }

            if (state.latest) {
                if (lastTicket !== state.latest.ticket_number) {
                    winnerNumber.textContent = state.latest.ticket_number;
                    winnerDetails.replaceChildren();
                    const name = document.createElement('strong');
                    name.textContent = state.latest.holder_name || 'Guest';
                    const category = document.createElement('span');
                    category.textContent = state.latest.category;
                    winnerDetails.append(name, category);
                    winnerKicker.textContent = 'Winner selected';
                    winnerNumber.classList.remove('reveal');
                    void winnerNumber.offsetWidth;
                    winnerNumber.classList.add('reveal');
                    lastTicket = state.latest.ticket_number;
                }
            } else if (lastTicket !== '') {
                winnerNumber.textContent = 'Ready';
                winnerDetails.replaceChildren();
                winnerKicker.textContent = 'Raffle started';
                lastTicket = '';
            } else if (winnerNumber.textContent === 'Waiting') {
                winnerNumber.textContent = 'Ready';
                winnerKicker.textContent = 'Raffle started';
            }
        } catch (_) {}
    }

    poll();
    setInterval(poll, 1000);
})();
</script>
</body>
</html>
