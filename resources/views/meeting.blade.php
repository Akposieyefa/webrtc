<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gather — a simple meeting room</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="app-shell" data-meeting-app data-api-base="{{ url('/meetings') }}">
        <header class="topbar">
            <a class="brand" href="{{ route('home') }}" aria-label="Gather home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M5 19.5c4.2-8.8 7.5-8.8 11 0s6.8 8.8 11 0" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/>
                        <path d="M5 11.5c4.2-8.8 7.5-8.8 11 0s6.8 8.8 11 0" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" opacity=".55"/>
                    </svg>
                </span>
                <span>gather<span class="brand-period">.</span></span>
            </a>
            <div class="topbar-note"><span class="secure-dot"></span> No account needed</div>
        </header>

        <section class="welcome-layout" id="welcome-screen">
            <div class="welcome-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> GOOD TO SEE YOU</p>
                <h1>Make room<br>for a <span>real</span> conversation.</h1>
                <p class="welcome-description">A little space to catch up, think out loud, and see each other. No account needed.</p>
                <div class="welcome-footnote">
                    <span class="footnote-icon" aria-hidden="true">✳</span>
                    <span>Just you, your people, and a good connection.</span>
                </div>
            </div>

            <div class="join-card">
                <div class="card-topline"><span>YOUR NEXT MEETING</span><span class="live-pill"><i></i> READY</span></div>
                <div class="join-card-heading">
                    <h2>Step into a room</h2>
                    <p>Enter a room name to start or join a conversation.</p>
                </div>
                <form id="join-form">
                    <label for="display-name">Your name</label>
                    <input id="display-name" name="name" type="text" maxlength="40" placeholder="How should we call you?" autocomplete="name" required>

                    <label for="room-name">Room name</label>
                    <div class="room-input-wrap">
                        <span class="room-hash" aria-hidden="true">#</span>
                        <input id="room-name" name="room" type="text" maxlength="64" placeholder="e.g. friday-coffee" autocomplete="off" required>
                    </div>
                    <p class="field-hint">Use letters, numbers, dashes, or underscores.</p>

                    <button class="primary-button" id="join-button" type="submit">
                        <span>Join the room</span>
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
                <p class="form-message" id="form-message" role="status" aria-live="polite"></p>
                <div class="card-bottom"><span>Two seats. One conversation.</span><span class="seat-mark">01 <i></i> 02</span></div>
            </div>
        </section>

        <section class="meeting-screen" id="meeting-screen" hidden>
            <div class="meeting-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> YOU'RE IN THE ROOM</p>
                    <h1 id="meeting-title">Room</h1>
                </div>
                <div class="meeting-heading-actions">
                    <button class="quiet-button" id="copy-invite" type="button">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="7" y="7" width="9" height="10" rx="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M13 7V5.5A1.5 1.5 0 0 0 11.5 4h-6A1.5 1.5 0 0 0 4 5.5v7A1.5 1.5 0 0 0 5.5 14H7" stroke="currentColor" stroke-width="1.5"/></svg>
                        <span>Copy invite</span>
                    </button>
                    <div class="connection-chip" id="connection-chip" data-state="waiting">
                        <span class="connection-indicator"></span>
                        <span id="connection-label">Waiting for someone</span>
                    </div>
                </div>
            </div>

            <div class="video-stage">
                <article class="video-tile remote-tile" id="remote-tile">
                    <video id="remote-video" autoplay playsinline></video>
                    <div class="video-placeholder is-visible" id="remote-placeholder">
                        <div class="avatar avatar-remote" id="remote-avatar">?</div>
                        <strong id="remote-placeholder-title">Your room is ready</strong>
                        <span id="remote-placeholder-copy">Share the invite and meet someone here.</span>
                    </div>
                    <div class="participant-label"><span class="participant-dot"></span><span id="remote-name">Waiting for a guest</span></div>
                    <span class="video-status" id="remote-status">Waiting</span>
                </article>
                <article class="video-tile local-tile" id="local-tile">
                    <video id="local-video" autoplay muted playsinline></video>
                    <div class="video-placeholder local-placeholder" id="local-placeholder">
                        <div class="avatar avatar-local" id="local-avatar">Y</div>
                        <strong>Your camera is off</strong>
                        <span>Turn it on whenever you're ready.</span>
                    </div>
                    <div class="participant-label"><span class="participant-dot local-dot"></span><span id="local-name">You</span></div>
                    <span class="video-status">You</span>
                </article>
            </div>

            <div class="meeting-footer">
                <div class="meeting-tip"><span class="tip-sparkle">✳</span><span id="meeting-tip-text">Your room is ready when they are.</span></div>
                <div class="meeting-controls">
                    <button class="control-button" id="microphone-button" type="button" aria-label="Mute microphone" aria-pressed="false">
                        <span class="control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="9" y="3" width="6" height="12" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3m-4 0h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                        <span>Mic on</span>
                    </button>
                    <button class="control-button" id="camera-button" type="button" aria-label="Turn camera off" aria-pressed="false">
                        <span class="control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="6" width="13" height="12" rx="2.5" stroke="currentColor" stroke-width="1.7"/><path d="m16 10 5-3v10l-5-3v-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
                        <span>Camera on</span>
                    </button>
                    <button class="control-button reconnect-button" id="reconnect-button" type="button" title="Leave and rejoin this room">
                        <span class="control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M20 7v5h-5M4 17v-5h5m8.8-2A6.5 6.5 0 0 0 6.7 8.2L4 12m16 0-2.7 3.8A6.5 6.5 0 0 1 6.2 14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span>Reconnect</span>
                    </button>
                    <button class="control-button leave-button" id="leave-button" type="button">
                        <span class="control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M10 5H5.5A1.5 1.5 0 0 0 4 6.5v11A1.5 1.5 0 0 0 5.5 19H10m4-4 4-3-4-3m4 3H9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span>Leave</span>
                    </button>
                </div>
                <div class="room-code"><span>ROOM</span><strong id="room-code">—</strong></div>
            </div>
            <p class="meeting-error" id="meeting-error" role="status" aria-live="polite"></p>
        </section>

        <footer class="page-footer">
            <span>Gather is made for moments, not meetings that could've been emails.</span>
            <span>Built with a little WebRTC magic <b>✳</b></span>
        </footer>
    </main>
</body>
</html>
