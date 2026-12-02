# Test results

## Automated checks run

| Check | Expected | Actual |
|---|---|---|
| `php artisan test --filter=test_signals_are_delivered_to_the_selected_peer_and_not_to_the_sender` | SDP survives signal storage and polling without losing its final CRLF | **Passed: 1 test, 10 assertions** |
| `php artisan test` | Full project suite passes | **Passed: 7 tests, 39 assertions** |
| Fresh SQLite migration | All base and meeting tables are created | **Passed: all six migrations completed** |
| `npm run build` | Vite creates production assets | **Passed** |
| `php artisan route:list --path=meetings --except-vendor` | Join, poll, signal, and leave routes are registered | **Passed: all four routes listed** |
| Local page request in browser | Page returns successfully and renders its join form and built assets | **Passed: HTTP 200; title and join form present** |
| Browser secure-context check on Herd domain | HTTP custom `.test` origin explains HTTPS requirement; HTTPS enables camera API | **Passed: `http://webrtc.test` was insecure with no `getUserMedia`; after `herd secure webrtc.test`, `https://webrtc.test` loaded as secure and exposed the API** |
| Camera/microphone unavailable (`NotReadableError`) | Show a useful device-in-use message and do not reserve a room seat | **Passed with a simulated browser error; the UI recommended closing the other app or joining from another device, and sent no meeting requests** |
| Browser join/reconnect/leave smoke test using an empty synthetic `MediaStream` | Join, polling, same-ID reconnect, and leave work through the UI | **Passed; join/poll/reconnect returned 200 and leave returned 204** |
| Browser page reload using an empty synthetic `MediaStream` | Rejoin uses the same tab's participant ID | **Passed; both join responses returned the same participant UUID** |
| Two browser sessions using synthetic audio/video tracks | SDP negotiation completes and each peer receives the other's tracks | **Passed; both sessions showed Connected and received live audio/video tracks. Synthetic streams only; rendered playback and physical devices were not verified** |
| Microphone and camera controls with synthetic tracks | Track enabled states change and restore with the controls | **Passed; both tracks changed to disabled and back to enabled** |

## Feature test cases

| Test case | Expected | Actual |
|---|---|---|
| First and second participant join one room | First participant is the offer initiator; second sees the first as its peer | **Passed** |
| A third active participant tries to join | Request is rejected with a validation error and the room still has two participants | **Passed** |
| First participant sends an SDP offer ending in CRLF | Offer is returned unchanged to the addressed peer, including its final CRLF, and not to the sender | **Passed; regression test confirms exact SDP round-trip** |
| Participant rejoins with the same UUID | Same UUID and one database participant record are retained | **Passed** |
| Participant leaves | Participant is removed and a new participant can take the open seat | **Passed** |

## Manual browser checklist

These browser scenarios are not covered by the automated test suite. Synthetic browser evidence is recorded below; run the physical-device scenarios before presenting the prototype.

| Scenario | Expected | Actual |
|---|---|---|
| Two people join the same room | Both connection states become Connected and remote media arrives | **Passed with synthetic audio/video tracks; each browser received live audio and video tracks. Visible video playback, bidirectional audible audio, and physical devices remain unverified** |
| Toggle microphone and camera | Local media track is disabled/enabled and the UI reflects its state | **Passed with synthetic tracks; both controls disabled and restored their tracks** |
| Deny camera/microphone permission | A clear error is shown; no room seat is reserved; user can retry after changing permissions | **Passed with simulated `NotAllowedError`; physical browser permission prompt not verified** |
| Refresh one participant's page and rejoin | The same tab reuses its participant ID; the room does not count it twice and signaling restarts | **Passed in browser with empty synthetic `MediaStream`; same participant UUID returned. Real media restart pending** |
| Leave and rejoin | Local tracks stop, server seat is released, and the participant can join again | **Passed with synthetic tracks: both local tracks ended and both room seats were released; automated test confirms seat re-admission** |

### Environment note

The current local `.env` uses a MySQL connection that is unavailable in this environment, and its `APP_URL` contains a duplicated port. The feature tests use the project's in-memory SQLite test configuration and passed. For a local demo, use the SQLite and valid URL values documented in the README rather than committing local environment credentials.
