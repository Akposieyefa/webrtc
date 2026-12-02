const app = document.querySelector('[data-meeting-app]');

if (app) {
    const apiBase = app.dataset.apiBase;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const welcomeScreen = document.querySelector('#welcome-screen');
    const meetingScreen = document.querySelector('#meeting-screen');
    const joinForm = document.querySelector('#join-form');
    const joinButton = document.querySelector('#join-button');
    const formMessage = document.querySelector('#form-message');
    const nameInput = document.querySelector('#display-name');
    const roomInput = document.querySelector('#room-name');
    const localVideo = document.querySelector('#local-video');
    const remoteVideo = document.querySelector('#remote-video');
    const localPlaceholder = document.querySelector('#local-placeholder');
    const remotePlaceholder = document.querySelector('#remote-placeholder');
    const connectionChip = document.querySelector('#connection-chip');
    const connectionLabel = document.querySelector('#connection-label');
    const meetingError = document.querySelector('#meeting-error');
    const microphoneButton = document.querySelector('#microphone-button');
    const cameraButton = document.querySelector('#camera-button');
    const copyInviteButton = document.querySelector('#copy-invite');

    let activeRoom = null;
    let participantId = null;
    let localStream = null;
    let peerConnection = null;
    let remoteParticipant = null;
    let isInitiator = false;
    let lastSignalId = 0;
    let pollTimer = null;
    let pollGeneration = 0;
    let failedPolls = 0;
    let offerStarted = false;
    let pendingCandidates = [];

    class RequestError extends Error {
        constructor(message, status) {
            super(message);
            this.status = status;
        }
    }

    function roomEndpoint(room, action) {
        return `${apiBase}/${encodeURIComponent(room)}/${action}`;
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                'X-CSRF-TOKEN': csrfToken,
                ...options.headers,
            },
        });

        if (response.status === 204) {
            return null;
        }

        const body = await response.json();

        if (!response.ok) {
            const validationMessage = body.errors
                ? Object.values(body.errors).flat()[0]
                : null;
            throw new RequestError(validationMessage || body.message || 'The request could not be completed.', response.status);
        }

        return body;
    }

    function setConnectionState(state, label) {
        connectionChip.dataset.state = state;
        connectionLabel.textContent = label;
    }

    function setFormMessage(message, isError = true) {
        formMessage.textContent = message;
        formMessage.classList.toggle('is-error', isError);
        formMessage.classList.toggle('is-success', !isError);
    }

    function setMeetingError(message) {
        meetingError.textContent = message;
        meetingError.classList.toggle('is-visible', Boolean(message));
    }

    function setLocalPreview(stream) {
        localStream = stream;
        localVideo.srcObject = stream;
        updateLocalControls();
    }

    function updateLocalControls() {
        const audioTrack = localStream?.getAudioTracks()[0];
        const videoTrack = localStream?.getVideoTracks()[0];
        const microphoneEnabled = Boolean(audioTrack?.enabled);
        const cameraEnabled = Boolean(videoTrack?.enabled);

        microphoneButton.querySelector('span:last-child').textContent = microphoneEnabled ? 'Mic on' : 'Mic off';
        microphoneButton.setAttribute('aria-label', microphoneEnabled ? 'Mute microphone' : 'Unmute microphone');
        microphoneButton.setAttribute('aria-pressed', String(!microphoneEnabled));
        microphoneButton.classList.toggle('is-off', !microphoneEnabled);

        cameraButton.querySelector('span:last-child').textContent = cameraEnabled ? 'Camera on' : 'Camera off';
        cameraButton.setAttribute('aria-label', cameraEnabled ? 'Turn camera off' : 'Turn camera on');
        cameraButton.setAttribute('aria-pressed', String(!cameraEnabled));
        cameraButton.classList.toggle('is-off', !cameraEnabled);
        localPlaceholder.classList.toggle('is-visible', !cameraEnabled);
    }

    function setRemoteParticipant(peer) {
        const nextId = peer?.id ?? null;

        if (!peer) {
            remotePlaceholder.classList.add('is-visible');
            document.querySelector('#remote-name').textContent = 'Waiting for a guest';
            document.querySelector('#remote-placeholder-title').textContent = 'Your room is ready';
            document.querySelector('#remote-placeholder-copy').textContent = 'Share the invite and meet someone here.';
            document.querySelector('#remote-avatar').textContent = '?';
            document.querySelector('#remote-status').textContent = 'Waiting';
        }

        if (nextId !== remoteParticipant?.id) {
            closePeerConnection();
            remoteParticipant = peer;
            remoteVideo.srcObject = null;
            remotePlaceholder.classList.add('is-visible');
            document.querySelector('#remote-name').textContent = peer?.name || 'Waiting for a guest';
            document.querySelector('#remote-placeholder-title').textContent = peer ? 'Connecting your video…' : 'Your room is ready';
            document.querySelector('#remote-placeholder-copy').textContent = peer
                ? 'A secure connection is being set up.'
                : 'Share the invite and meet someone here.';
            document.querySelector('#remote-avatar').textContent = peer?.name?.trim()?.[0]?.toUpperCase() || '?';
            document.querySelector('#remote-status').textContent = peer ? 'Connecting' : 'Waiting';
            offerStarted = false;
            pendingCandidates = [];
        } else if (peer) {
            remoteParticipant = peer;
            document.querySelector('#remote-name').textContent = peer.name;
        }

        if (!peer) {
            setConnectionState('waiting', 'Waiting for someone');
            document.querySelector('#meeting-tip-text').textContent = 'Your room is ready when they are.';
            return;
        }

        ensurePeerConnection();

        if (isInitiator && !offerStarted) {
            void createOffer();
        }
    }

    function closePeerConnection() {
        if (peerConnection) {
            peerConnection.onicecandidate = null;
            peerConnection.ontrack = null;
            peerConnection.onconnectionstatechange = null;
            peerConnection.close();
            peerConnection = null;
        }
    }

    function ensurePeerConnection() {
        if (peerConnection || !remoteParticipant) {
            return;
        }

        peerConnection = new RTCPeerConnection({
            iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
        });

        localStream.getTracks().forEach((track) => {
            peerConnection.addTrack(track, localStream);
        });

        peerConnection.onicecandidate = (event) => {
            if (event.candidate && remoteParticipant) {
                void sendSignal('candidate', event.candidate.toJSON()).catch(showSignalingError);
            }
        };

        peerConnection.ontrack = (event) => {
            if (event.streams[0]) {
                remoteVideo.srcObject = event.streams[0];
            } else {
                const stream = remoteVideo.srcObject || new MediaStream();
                stream.addTrack(event.track);
                remoteVideo.srcObject = stream;
            }
            remotePlaceholder.classList.remove('is-visible');
            document.querySelector('#meeting-tip-text').textContent = 'A little face-to-face goes a long way.';
        };

        peerConnection.onconnectionstatechange = () => {
            const state = peerConnection?.connectionState;

            if (state === 'connected') {
                setConnectionState('connected', 'Connected');
                document.querySelector('#remote-status').textContent = 'Connected';
                setMeetingError('');
            } else if (state === 'disconnected') {
                setConnectionState('connecting', 'Reconnecting…');
                document.querySelector('#remote-status').textContent = 'Reconnecting';
            } else if (state === 'failed') {
                setConnectionState('failed', 'Connection failed');
                document.querySelector('#remote-status').textContent = 'Connection failed';
                setMeetingError('The connection could not be restored. Try reconnecting, or check your network and browser permissions.');
            }
        };
    }

    async function createOffer() {
        if (!peerConnection || offerStarted || !remoteParticipant) {
            return;
        }

        offerStarted = true;
        setConnectionState('connecting', 'Connecting…');

        try {
            const offer = await peerConnection.createOffer();
            await peerConnection.setLocalDescription(offer);
            await sendSignal('offer', peerConnection.localDescription.toJSON());
        } catch (error) {
            offerStarted = false;
            showSignalingError(error);
        }
    }

    async function sendSignal(type, payload) {
        if (!participantId || !remoteParticipant) {
            return;
        }

        await request(roomEndpoint(activeRoom, 'signals'), {
            method: 'POST',
            body: JSON.stringify({
                participant_id: participantId,
                recipient_id: remoteParticipant.id,
                type,
                payload,
            }),
        });
    }

    async function applySignal(signal) {
        if (!peerConnection || signal.sender_id !== remoteParticipant?.id) {
            return;
        }

        if (signal.type === 'offer') {
            await peerConnection.setRemoteDescription(new RTCSessionDescription(signal.payload));
            await flushCandidates();
            const answer = await peerConnection.createAnswer();
            await peerConnection.setLocalDescription(answer);
            await sendSignal('answer', peerConnection.localDescription.toJSON());
            setConnectionState('connecting', 'Connecting…');
            return;
        }

        if (signal.type === 'answer') {
            if (peerConnection.signalingState === 'have-local-offer') {
                await peerConnection.setRemoteDescription(new RTCSessionDescription(signal.payload));
                await flushCandidates();
            }
            return;
        }

        if (signal.type === 'candidate') {
            const candidate = new RTCIceCandidate(signal.payload);

            if (peerConnection.remoteDescription) {
                await peerConnection.addIceCandidate(candidate);
            } else {
                pendingCandidates.push(candidate);
            }
        }
    }

    async function flushCandidates() {
        const candidates = pendingCandidates;
        pendingCandidates = [];

        for (const candidate of candidates) {
            await peerConnection.addIceCandidate(candidate);
        }
    }

    function showSignalingError(error) {
        console.error('Meeting signaling failed:', error);
        setConnectionState('failed', 'Connection problem');
        setMeetingError(error.message || 'A signaling message could not be delivered. Try reconnecting.');
    }

    async function pollMeeting() {
        if (!participantId || !activeRoom) {
            return;
        }

        const generation = pollGeneration;
        const room = activeRoom;
        const id = participantId;

        try {
            const query = new URLSearchParams({
                participant_id: id,
                after: String(lastSignalId),
            });
            const state = await request(`${roomEndpoint(room, 'poll')}?${query}`);

            if (generation !== pollGeneration) {
                return;
            }

            failedPolls = 0;
            isInitiator = state.is_initiator;
            setRemoteParticipant(state.peers[0] || null);

            for (const signal of state.signals) {
                lastSignalId = Math.max(lastSignalId, signal.id);
                try {
                    await applySignal(signal);
                } catch (error) {
                    showSignalingError(error);
                    break;
                }
            }
        } catch (error) {
            if (generation !== pollGeneration) {
                return;
            }

            failedPolls += 1;
            if (error.status === 404) {
                void recoverMembership();
            } else {
                setConnectionState('connecting', 'Reconnecting…');
                if (failedPolls >= 3) {
                    setMeetingError('Connection to the meeting was interrupted. We will keep trying; use Reconnect if it does not recover.');
                }
            }
        } finally {
            if (participantId && generation === pollGeneration) {
                pollTimer = window.setTimeout(pollMeeting, 1200);
            }
        }
    }

    async function recoverMembership() {
        if (!activeRoom || !participantId) {
            return;
        }

        try {
            const membership = await request(roomEndpoint(activeRoom, 'join'), {
                method: 'POST',
                body: JSON.stringify({
                    name: nameInput.value.trim(),
                    participant_id: participantId,
                }),
            });
            isInitiator = membership.is_initiator;
            lastSignalId = 0;
            setRemoteParticipant(membership.peers[0] || null);
            setMeetingError('');
        } catch (error) {
            setMeetingError(error.message);
            setConnectionState('failed', 'Could not rejoin');
        }
    }

    async function startMeeting(room, name) {
        joinButton.disabled = true;
        setFormMessage('');
        pollGeneration += 1;

        try {
            if (!window.isSecureContext) {
                throw new Error(`Camera and microphone access requires HTTPS. This page (${window.location.origin}) is not a secure context. With Laravel Herd, run "herd secure ${window.location.hostname}" and open https://${window.location.host}. On this computer, http://localhost:8000 also works.`);
            }

            if (typeof navigator.mediaDevices?.getUserMedia !== 'function') {
                throw new Error('Chrome did not make its camera and microphone APIs available to this page. Open the site in a normal browser tab and check whether browser or organization policies restrict camera access.');
            }

            const stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
            setLocalPreview(stream);

            const savedParticipantId = sessionStorage.getItem(`gather:${room}`);
            const membership = await request(roomEndpoint(room, 'join'), {
                method: 'POST',
                body: JSON.stringify({
                    name,
                    ...(savedParticipantId ? { participant_id: savedParticipantId } : {}),
                }),
            });

            activeRoom = room;
            participantId = membership.participant_id;
            isInitiator = membership.is_initiator;
            lastSignalId = 0;
            failedPolls = 0;
            sessionStorage.setItem(`gather:${room}`, participantId);

            document.querySelector('#meeting-title').textContent = `#${room}`;
            document.querySelector('#room-code').textContent = room;
            document.querySelector('#local-name').textContent = name;
            document.querySelector('#local-avatar').textContent = name.trim()[0].toUpperCase();
            document.querySelector('#remote-name').textContent = membership.peers[0]?.name || 'Waiting for a guest';
            welcomeScreen.hidden = true;
            meetingScreen.hidden = false;
            setMeetingError('');
            setConnectionState('waiting', 'Waiting for someone');
            setRemoteParticipant(membership.peers[0] || null);
            window.history.replaceState({}, '', `/?room=${encodeURIComponent(room)}`);
            void pollMeeting();
        } catch (error) {
            localStream?.getTracks().forEach((track) => track.stop());
            localStream = null;
            localVideo.srcObject = null;
            updateLocalControls();

            const joinErrorMessage = error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError'
                ? 'Camera or microphone access was denied. Allow access in your browser settings, then try again.'
                : error.name === 'NotFoundError'
                    ? 'No camera or microphone was found. Connect a device and try again.'
                    : error.name === 'NotReadableError'
                        ? 'Chrome could not open your camera or microphone. Another browser or app may already be using the device. Close it there and retry, or join from a second device.'
                    : error.message;
            setFormMessage(joinErrorMessage);
        } finally {
            joinButton.disabled = false;
        }
    }

    async function leaveMeeting({ notifyServer = true, showWelcome = true } = {}) {
        const room = activeRoom;
        const id = participantId;
        let leaveError = null;

        window.clearTimeout(pollTimer);
        pollGeneration += 1;
        pollTimer = null;
        participantId = null;
        activeRoom = null;
        remoteParticipant = null;
        offerStarted = false;
        pendingCandidates = [];
        closePeerConnection();
        localStream?.getTracks().forEach((track) => track.stop());
        localStream = null;
        localVideo.srcObject = null;
        remoteVideo.srcObject = null;

        if (notifyServer && room && id) {
            try {
                await request(roomEndpoint(room, 'leave'), {
                    method: 'DELETE',
                    body: JSON.stringify({ participant_id: id }),
                });
            } catch (error) {
                console.warn('Could not notify the meeting that you left:', error);
                leaveError = error;
            }
        }

        if (room && id) {
            sessionStorage.removeItem(`gather:${room}`);
        }

        if (showWelcome) {
            meetingScreen.hidden = true;
            welcomeScreen.hidden = false;
            window.history.replaceState({}, '', '/');
            setFormMessage(
                leaveError ? 'You left locally, but the server could not release the room yet. The seat will expire automatically.' : 'You have left the room.',
                Boolean(leaveError),
            );
        }
    }

    joinForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const room = roomInput.value.trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^[_-]+|[_-]+$/g, '').slice(0, 64);
        const name = nameInput.value.trim();

        if (!room) {
            setFormMessage('Enter a room name using letters, numbers, dashes, or underscores.');
            return;
        }

        roomInput.value = room;
        void startMeeting(room, name);
    });

    microphoneButton.addEventListener('click', () => {
        const track = localStream?.getAudioTracks()[0];
        if (track) {
            track.enabled = !track.enabled;
            updateLocalControls();
        }
    });

    cameraButton.addEventListener('click', () => {
        const track = localStream?.getVideoTracks()[0];
        if (track) {
            track.enabled = !track.enabled;
            updateLocalControls();
        }
    });

    document.querySelector('#leave-button').addEventListener('click', () => {
        void leaveMeeting();
    });

    document.querySelector('#reconnect-button').addEventListener('click', async () => {
        if (!activeRoom || !participantId) {
            return;
        }

        const room = activeRoom;
        const id = participantId;
        window.clearTimeout(pollTimer);
        pollTimer = null;
        pollGeneration += 1;
        closePeerConnection();
        remoteParticipant = null;
        offerStarted = false;
        pendingCandidates = [];
        lastSignalId = 0;
        setConnectionState('connecting', 'Reconnecting…');
        setMeetingError('');

        try {
            const membership = await request(roomEndpoint(room, 'join'), {
                method: 'POST',
                body: JSON.stringify({
                    name: nameInput.value.trim(),
                    participant_id: id,
                }),
            });
            isInitiator = membership.is_initiator;
            setRemoteParticipant(membership.peers[0] || null);
            void pollMeeting();
        } catch (error) {
            setConnectionState('failed', 'Could not reconnect');
            setMeetingError(error.message);
        }
    });

    copyInviteButton.addEventListener('click', async () => {
        const invite = `${window.location.origin}/?room=${encodeURIComponent(activeRoom)}`;

        try {
            await navigator.clipboard.writeText(invite);
            copyInviteButton.querySelector('span').textContent = 'Copied!';
            window.setTimeout(() => {
                copyInviteButton.querySelector('span').textContent = 'Copy invite';
            }, 1800);
        } catch {
            setMeetingError('Could not copy the invite. Copy this link from your browser address bar instead.');
        }
    });

    const requestedRoom = new URLSearchParams(window.location.search).get('room');
    if (requestedRoom) {
        roomInput.value = requestedRoom;
        nameInput.focus();
    }
}
