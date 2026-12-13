import type { IScannerControls } from '@zxing/browser';
import { Camera, ScanLine, Square } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { FieldSelect } from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';

type Capture = {
    version: number;
    stream?: MediaStream;
    controls?: IScannerControls;
};

function release(capture: Capture) {
    capture.version++;
    capture.controls?.stop();
    capture.controls = undefined;
    capture.stream?.getTracks().forEach((track) => track.stop());
    capture.stream = undefined;
}

export default function CameraScanner({
    onCode,
    busy,
    selection,
    onSelection,
}: {
    onCode: (identifier: string) => void;
    busy: boolean;
    selection: string;
    onSelection: (value: string) => void;
}) {
    const video = useRef<HTMLVideoElement>(null);
    const capture = useRef<Capture>({ version: 0 });
    const [status, setStatus] = useState<'idle' | 'starting' | 'scanning'>(
        'idle',
    );
    const [cameras, setCameras] = useState<MediaDeviceInfo[]>([]);
    const [error, setError] = useState('');

    useEffect(() => {
        const current = capture.current;
        const stop = () => release(current);
        window.addEventListener('pagehide', stop);
        let mounted = true;
        void navigator.mediaDevices
            ?.enumerateDevices()
            .then((devices) => {
                if (mounted)
                    setCameras(
                        devices.filter(
                            (device) =>
                                device.kind === 'videoinput' && device.deviceId,
                        ),
                    );
            })
            .catch(() => {
                /* A camera can still be chosen after permission is granted. */
            });

        return () => {
            window.removeEventListener('pagehide', stop);
            mounted = false;
            stop();
        };
    }, []);

    const stop = () => {
        release(capture.current);
        if (video.current) video.current.srcObject = null;
        setStatus('idle');
    };

    const start = async () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            setError(
                'Camera access requires HTTPS or a trusted localhost address. Use member-number lookup or a USB scanner here.',
            );
            return;
        }

        const target = video.current;
        if (!target) return;

        const current = capture.current;
        release(current);
        const version = current.version;
        setError('');
        setStatus('starting');

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: selection
                    ? { deviceId: { exact: selection } }
                    : { facingMode: { ideal: 'environment' } },
            });

            if (version !== current.version) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }

            current.stream = stream;
            for (const track of stream.getVideoTracks()) {
                track.addEventListener(
                    'ended',
                    () => {
                        if (version !== current.version) return;
                        stop();
                        setError(
                            'The camera disconnected. Reconnect it or use a member number or USB scanner.',
                        );
                        onSelection('');
                    },
                    { once: true },
                );
            }
            void navigator.mediaDevices
                .enumerateDevices()
                .then((devices) => {
                    if (version === current.version)
                        setCameras(
                            devices.filter(
                                (device) =>
                                    device.kind === 'videoinput' &&
                                    device.deviceId,
                            ),
                        );
                })
                .catch(() => {
                    /* The active camera can work without device labels. */
                });

            const { BrowserQRCodeReader } = await import('@zxing/browser');
            if (version !== current.version) return;

            const reader = new BrowserQRCodeReader();
            const controls = await reader.decodeFromStream(
                stream,
                target,
                (result, _, activeControls) => {
                    if (!result || version !== current.version) return;
                    current.controls = activeControls;
                    stop();
                    onCode(result.getText());
                },
            );

            if (version !== current.version) {
                controls.stop();
                return;
            }

            current.controls = controls;
            setStatus('scanning');
        } catch (exception) {
            if (version !== current.version) return;
            stop();
            const reason =
                exception instanceof DOMException || exception instanceof Error
                    ? exception.name
                    : '';

            if (reason === 'NotAllowedError' || reason === 'SecurityError') {
                setError(
                    'Camera permission was denied. Allow access in browser settings, then try Start camera again.',
                );
            } else if (
                reason === 'NotFoundError' ||
                reason === 'OverconstrainedError'
            ) {
                setError(
                    'The selected camera is unavailable. Connect a camera or use member-number lookup.',
                );
                onSelection('');
            } else {
                setError(
                    'The camera could not start. Close other apps using it, or use member-number lookup.',
                );
            }
        }
    };

    return (
        <div className="space-y-4">
            <div className="relative aspect-video overflow-hidden rounded-lg border border-panel-border bg-panel text-panel-foreground">
                <video
                    ref={video}
                    muted
                    playsInline
                    aria-label="Local QR scanner camera preview"
                    className="h-full w-full object-contain"
                />
                {status !== 'scanning' && (
                    <div className="absolute inset-0 flex flex-col items-center justify-center gap-3 px-4 text-center">
                        <ScanLine className="size-9 text-brand" aria-hidden />
                        <p className="text-sm">
                            {status === 'starting'
                                ? 'Waiting for camera access'
                                : 'Camera off'}
                        </p>
                    </div>
                )}
            </div>
            {cameras.length > 1 && (
                <FieldSelect
                    id="scanner-camera"
                    label="Camera"
                    value={selection}
                    disabled={status !== 'idle'}
                    onChange={(event) => onSelection(event.currentTarget.value)}
                >
                    <option value="">Browser default</option>
                    {cameras.map((camera, index) => (
                        <option key={camera.deviceId} value={camera.deviceId}>
                            {camera.label || 'Camera ' + (index + 1)}
                        </option>
                    ))}
                </FieldSelect>
            )}
            <div className="flex flex-wrap items-center gap-3">
                {status === 'idle' ? (
                    <Button
                        className="min-h-11"
                        disabled={busy}
                        onClick={() => void start()}
                    >
                        <Camera aria-hidden /> Start camera
                    </Button>
                ) : (
                    <Button
                        className="min-h-11"
                        variant="outline"
                        onClick={stop}
                    >
                        <Square aria-hidden /> Stop camera
                    </Button>
                )}
                <p role="status" className="text-sm text-muted-foreground">
                    {status === 'scanning'
                        ? 'Show one membership QR to the camera.'
                        : 'Camera frames stay on this device.'}
                </p>
            </div>
            {error && (
                <p
                    role="alert"
                    className="rounded-md border border-destructive/30 p-3 text-sm"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
