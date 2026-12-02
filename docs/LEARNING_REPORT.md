# WebRTC learning report

> Draft for the candidate to review and personalize before submission. In particular, replace the starting-knowledge and time-log placeholders with your own truthful account.

## Starting point and learning

My starting familiarity with WebRTC: **[candidate to describe honestly]**. During this implementation, the key concept I applied was that WebRTC does not define the signaling transport: applications exchange an SDP offer/answer and ICE candidates through a separate channel, then `RTCPeerConnection` attempts to establish the media path. I consulted the MDN pages listed in the README and used the browser API state model (`connectionState`, `signalingState`, and remote/local descriptions) to shape the call flow.

I chose a Laravel service layer rather than putting membership and signaling persistence in the controller. `MeetingService` owns room capacity, heartbeat, and refresh recovery; `SignalingService` restricts messages to a live participant in the same room. The browser uses a simple HTTP polling queue to exchange signaling, while media is peer-to-peer. This keeps the prototype runnable without purchasing a signaling service, but is not a high-throughput production design.

## Hardest problem and investigation

The hardest WebRTC bug was a receiver rejecting an offer as invalid SDP even though the browser-generated offer parsed locally. I compared the outgoing request with the exact SDP returned by polling and found that Laravel's default `TrimStrings` middleware had removed the final CRLF from the nested `payload.sdp`. Exempting that field from trimming and adding an exact round-trip regression assertion fixed the parse failure. Afterward, two synthetic browser sessions reached Connected and received live remote audio/video tracks. The test did not use physical devices, and rendered playback still needs candidate verification.

An earlier service-layer issue was a rejoin response that did not include the participant UUID. Focused feature tests exposed it; I corrected the response shape and verified that rejoin returns the same ID. To support refresh recovery, the client retains that UUID in per-tab `sessionStorage`, refreshes its heartbeat on rejoin, and the earliest active participant is the sole offer initiator. A two-minute stale-seat expiry provides recovery if the tab closes before its leave request completes.

The browser's `getUserMedia()` promise can fail or remain pending until the user responds. The UI requests it before reserving a room seat, shows permission/device errors, and stops tracks when joining fails or when a participant leaves. The client also displays polling and peer-connection errors and offers an explicit reconnect action.

## How I would scale to 500 participants

This prototype is strictly a two-person peer-to-peer call. A full mesh with 500 clients is not viable: each client would upload to many peers, increasing bandwidth and connection count approximately with the number of participants. I would use an SFU (Selective Forwarding Unit), such as a self-hosted mediasoup/Janus/LiveKit deployment, so each client publishes a small number of tracks and subscribes only to selected tracks. I would shard rooms across SFU nodes, use a TURN fleet for restrictive networks, and put signaling behind authenticated WebSockets with shared room presence/pub-sub. The system would need admission limits, reconnect/re-subscribe logic, backpressure, regional placement, load tests, metrics for join/ICE/packet-loss latency, and operational alerting. I would validate the 500-participant target with realistic bitrate and subscription assumptions rather than promise it from this prototype.

## Limitations and honest test status

The automated Laravel feature tests verify server-side membership and signaling contracts, including exact SDP preservation. Synthetic two-browser checks verified successful negotiation, Connected states, live remote audio/video tracks, and mute/camera track toggles. These checks do not prove playback of real camera/microphone media; physical-device testing and audible bidirectional audio remain candidate validation. A simulated `NotAllowedError` verified the permission-denied message. STUN-only connectivity will fail on some NAT/firewall combinations; a TURN server is the main missing recovery path. There is no authentication, room access control, signaling retention job, or large-room support.

## Time spent

This AI-assisted implementation session did not track the candidate's personal time. Replace the entries below with your actual time before submission; do not present estimates as measured results.

- Research: **[candidate to enter]**
- Implementation: **[candidate to enter]**
- Debugging: **[candidate to enter]**
- Testing: **[candidate to enter]**
