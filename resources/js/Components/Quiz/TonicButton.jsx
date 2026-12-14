import { useTrans } from '@/lib/i18n';
import { playNotes } from '@/lib/audio-engine';
import { useEffect, useRef, useState } from 'react';

function TonicIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <circle cx="7" cy="17" r="3" />
            <path d="M10 17V5l8-2v12" />
            <circle cx="18" cy="15" r="3" />
        </svg>
    );
}

// Lets a member re-sound the tonic ("Do") in supported quizzes before
// answering, the same way a teacher sounds the tonic before a dictation
// exercise. The quiz never writes out a key, so without this there's
// nothing establishing one. One-shot playback, no transport controls —
// reuses the same live-mixing engine AudioStimulus and the admin's
// LiveMixButton both already play through (resources/js/lib/audio-engine.js).
export default function TonicButton({ notes }) {
    const t = useTrans();
    const [playing, setPlaying] = useState(false);
    const [failed, setFailed] = useState(false);
    const playerRef = useRef(null);
    const mounted = useRef(true);

    useEffect(() => {
        mounted.current = true;
        return () => {
            mounted.current = false;
            playerRef.current?.destroy();
        };
    }, []);

    async function play() {
        setPlaying(true);
        setFailed(false);
        try {
            const player = await playNotes(notes, { onEnded: () => {
                if (mounted.current) setPlaying(false);
            } });
            if (!mounted.current) player.destroy();
            else playerRef.current = player;
        } catch {
            if (mounted.current) {
                setPlaying(false);
                setFailed(true);
            }
        }
    }

    return (
        <div className="text-center">
            <button
                type="button"
                onClick={play}
                disabled={playing}
                aria-busy={playing}
                className="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 transition-colors duration-150 hover:bg-emerald-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-60"
            >
                <TonicIcon aria-hidden="true" className="h-4 w-4" />
                {playing ? t('Playing Do…') : t('Play home note (Do)')}
            </button>
            {failed && <p role="status" className="mt-2 text-xs text-red-700">{t('The sound could not play. Please try again.')}</p>}
        </div>
    );
}
