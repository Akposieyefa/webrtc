# Gather

Gather is a two-person video meeting prototype built with Laravel, Blade, and browser WebRTC APIs. Laravel handles room membership and exchanges WebRTC signaling messages; audio and video travel directly between browsers when the network allows it.

## Requirements

- PHP 8.3+
- Composer
- Node.js and npm
- A current browser with camera and microphone access

## Run locally (Windows PowerShell)

From the project directory:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite | Out-Null }
php artisan migrate
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` in two independent browser sessions. If you already have a `.env`, keep it and set `APP_URL=http://127.0.0.1:8000`, `DB_CONNECTION=sqlite`, `DB_DATABASE=database/database.sqlite`, and `SESSION_DRIVER=file` (or configure a working database and session store). Do not commit `.env`.

Camera and microphone access requires a secure context: `localhost` is allowed for local demos; a custom local domain such as `webrtc.test` must use HTTPS, and a deployed site must also use HTTPS. For Laravel Herd, run `herd secure webrtc.test` once, then open `https://webrtc.test`. Allow both permissions when prompted. Some camera or microphone drivers allow only one browser/app to use a device at a time; if a second browser reports that the device is in use, close the other app or join from a second device. Use headphones to avoid audio feedback.

## Use the meeting

1. Enter a display name and a room name, then select **Join the room**.
2. Share **Copy invite** with the second participant. They enter the same name and room.
3. Use **Mic on/off** and **Camera on/off** to toggle local tracks. **Reconnect** leaves and rejoins; **Leave** stops local tracks and removes the participant.
4. To demonstrate refresh recovery, reload a joined page and rejoin the same room. The tab's `sessionStorage` reuses its participant ID; server-side join refreshes the seat and removes stale signaling messages.

Room names are identifiers, not access control. Do not use sensitive names or data.

## Architecture

- `MeetingController` handles HTTP validation and responses.
- `MeetingService` owns the two-seat room lifecycle, presence heartbeat, stale-seat expiry, and rejoin behavior.
- `SignalingService` validates same-room recipients and stores/retrieves offer, answer, and ICE-candidate messages.
- Eloquent models and migrations persist rooms, participants, and queued signaling messages.
- `resources/js/app.js` requests media, creates the `RTCPeerConnection`, exchanges SDP/ICE via Laravel polling, and releases tracks.
- Blade and `resources/css/app.css` provide the interface.

The first active participant creates the offer; the other answers. Polling is deliberately simple for this assessment. The Google public STUN endpoint helps peers discover network routes, but there is no TURN relay. Some restrictive or symmetric NATs/firewalls will prevent a connection. Media is not relayed or recorded by this application.

## Tests and checks

```powershell
php artisan test --compact
npm run build
```

The focused feature tests cover two-person admission, refusing a third active participant, signal delivery, rejoining with the same participant ID, and freeing a seat on leave. Browser-level camera/microphone tests still need to be run on the demonstration machines; see [test results](docs/TEST_RESULTS.md).

## Security and production limitations

- The prototype has no login or room authorization; room identifiers are guessable.
- Web app routes use Laravel's web middleware and CSRF protection. Participant UUIDs act as bearer identifiers, not identity verification.
- SDP and ICE candidates pass through and are stored by the Laravel signaling layer. Explicit leave/rejoin removes that participant's messages; stale records are cleaned when the room is joined again. A production service needs scheduled retention cleanup.
- HTTP polling and a relational database are suitable only for this small demo. Use authenticated signaling, rate limits, monitored storage cleanup, HTTPS, TURN, and a production WebRTC topology before deployment.
- The client uses a public STUN service; no API key or application secret is required.

## AI and external resources

AI assistance: Copilot SDK in VS Code was used to help implement and review the application. The candidate should be prepared to explain and personally validate all submitted code. No substantial application code was copied from an external example.

Resources consulted:

- [MDN: RTCPeerConnection](https://developer.mozilla.org/en-US/docs/Web/API/RTCPeerConnection)
- [MDN: MediaDevices.getUserMedia()](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)
- [MDN: WebRTC connectivity and signaling](https://developer.mozilla.org/en-US/docs/Web/API/WebRTC_API/Connectivity)
- Laravel Boost-generated project conventions and the Laravel framework installed in this project.

See the short [learning report](docs/LEARNING_REPORT.md) for design reasoning, scaling thoughts, and time-log notes.
