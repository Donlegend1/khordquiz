import { namingAnswersMatch } from '@/lib/chordNaming';
import { FIND_THE_NOTE, REVIEW_ITEMS, activeMistakes, mistakeAnswerLabel, mistakeId, mistakeStorageKey, pianoSampleUrl, readClearedMistakes } from '@/lib/sampleMistakes';
import TonicButton from '@/Components/Quiz/TonicButton';
import AnswerBuilder, { answerLabelFor, answerTypeFor } from '@/Components/Quiz/AnswerBuilder';
import { CATEGORY_ANSWER_PRESETS, KEY_CHOICES } from '@/lib/quizAnswerPresets';
import AudioStimulus from '@/Components/Quiz/AudioStimulus';
import AppShell from '@/Layouts/AppShell';
import { Head, usePage } from '@inertiajs/react';
import { Fragment, useEffect, useRef, useState } from 'react';
import { createNotePlayer } from '@/lib/audio-engine';
import { useTrans } from '@/lib/i18n';

function RefreshIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M4 12a8 8 0 0113.7-5.7L20 8M20 4v4h-4" />
            <path d="M20 12a8 8 0 01-13.7 5.7L4 16M4 20v-4h4" />
        </svg>
    );
}

function HeadsetIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M4 13v-1a8 8 0 0116 0v1" />
            <rect x="3" y="13" width="4" height="6" rx="1.5" />
            <rect x="17" y="13" width="4" height="6" rx="1.5" />
        </svg>
    );
}

function CloseIcon(props) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}>
            <path d="M6 6l12 12M18 6L6 18" />
        </svg>
    );
}

// The displayed comparison pairs use the bundled octave-three piano samples.
const KEYBOARD_AUDIO = Object.fromEntries(KEY_CHOICES.map((note) => [note, pianoSampleUrl(note)]));
const KEY_LABELS = { Eb: 'D#/Eb', Bb: 'A#/Bb', 'C#': 'C#/Db', 'F#': 'F#/Gb', 'G#': 'G#/Ab' };

function comparisonAudio(item, side) {
    const chords = side === 'picked' ? item.pickedNotes : item.answerNotes;
    return chords
        ? { notes: chords.flatMap((chord, index) => chord.map((note) => ({ url: pianoSampleUrl(note), offset: index * 0.8 }))) }
        : { src: pianoSampleUrl(item[side]) };
}

function MistakeListenModal({ item, onClose, t = (text) => text }) {
    const playerRef = useRef(null);
    const playbackRequest = useRef(0);
    const [playing, setPlaying] = useState(null);
    const [selectedSide, setSelectedSide] = useState('picked');
    const [failed, setFailed] = useState(false);
    const isKeyboard = item.quiz.title === FIND_THE_NOTE.title;
    const isProgression = answerTypeFor(item.quiz.category, item.quiz.title) === 'progression';
    const pickedParts = isProgression ? item.picked.split(' - ') : [mistakeAnswerLabel(item.picked)];
    const correctParts = isProgression ? item.answer.split(' - ') : [mistakeAnswerLabel(item.answer)];

    useEffect(() => () => {
        playbackRequest.current++;
        playerRef.current?.destroy();
    }, []);

    async function play(side) {
        if (side !== 'tonic') setSelectedSide(side);
        const request = ++playbackRequest.current;
        playerRef.current?.destroy();
        playerRef.current = null;
        setFailed(false);
        if (side === playing) {
            setPlaying(null);
            return;
        }
        setPlaying(side);

        const audio = side === 'tonic' ? { notes: item.tonicNotes } : comparisonAudio(item, side);
        try {
            const player = await createNotePlayer(audio.notes ?? [{ url: audio.src, offset: 0 }], {
                onEnded: () => {
                    if (request === playbackRequest.current) setPlaying(null);
                },
            });
            if (request !== playbackRequest.current) {
                player.destroy();
                return;
            }
            playerRef.current = player;
            await player.play();
        } catch {
            if (request === playbackRequest.current) {
                setPlaying(null);
                setFailed(true);
            }
        }
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" onClick={(event) => event.target === event.currentTarget && onClose()}>
            <section role="dialog" aria-modal="true" aria-labelledby="mistake-comparison-heading" className="max-h-[90dvh] w-full max-w-3xl overflow-auto rounded-2xl border border-white/10 bg-[#18181b] p-5 text-white sm:p-8">
                <div className="flex items-center justify-between gap-3">
                    <h2 id="mistake-comparison-heading" className="text-xl font-bold">{t('Compare the mistake')}</h2>
                    <button type="button" onClick={onClose} aria-label={t('Close')} className="rounded-lg p-2 text-white/70 hover:bg-white/10 hover:text-white">
                        <CloseIcon className="h-5 w-5" />
                    </button>
                </div>
                <p className="mt-3 text-sm text-white/70">{t(item.quiz.title)}</p>

                {item.tonicNotes?.length > 0 && (
                    <button type="button" onClick={() => play('tonic')} className="mt-4 rounded-lg border border-white/20 px-3 py-2 text-sm hover:bg-white/10">
                        {playing === 'tonic' ? t('Stop home note') : t('Play home note (Do)')}
                    </button>
                )}

                <div className="mt-5 grid grid-cols-2 gap-3">
                    {[
                        { side: 'picked', heading: 'What you picked', playLabel: 'Play what you picked', stopLabel: 'Stop your answer' },
                        { side: 'answer', heading: 'Correct answer', playLabel: 'Play correct answer', stopLabel: 'Stop correct answer' },
                    ].map(({ side, heading, playLabel, stopLabel }) => {
                        const active = playing === side;
                        const label = t(active ? stopLabel : playLabel);
                        return (
                            <h3 key={side} className="min-w-0">
                                <button
                                    type="button"
                                    onClick={() => play(side)}
                                    aria-label={label}
                                    title={label}
                                    className={`relative inline-flex min-h-11 max-w-full items-center justify-center rounded-full px-3.5 text-center text-xs font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand before:absolute before:inset-x-0 before:inset-y-2 before:rounded-full before:content-[''] ${selectedSide === side ? 'text-white before:bg-brand' : 'text-white/75 hover:text-white hover:before:bg-white/10'}`}
                                >
                                    <span className="relative">{t(heading)}</span>
                                    {active && <svg viewBox="0 0 12 12" fill="currentColor" aria-hidden="true" className="relative ml-1.5 h-2.5 w-2.5 shrink-0"><rect x="2" y="2" width="8" height="8" rx="1" /></svg>}
                                </button>
                            </h3>
                        );
                    })}
                    {Array.from({ length: Math.max(pickedParts.length, correctParts.length) }, (_, index) => {
                        const differs = pickedParts[index] !== correctParts[index];
                        return (
                            <Fragment key={index}>
                                <div className={`rounded-lg px-3 py-2.5 text-sm ${differs ? 'bg-rose-400/15 text-rose-200' : 'bg-white/5'}`}>
                                    {isProgression && <span className="mr-2 text-white/60">{index + 1}</span>}{t(pickedParts[index] ?? '—')}
                                </div>
                                <div className={`rounded-lg px-3 py-2.5 text-sm ${differs ? 'bg-emerald-400/15 text-emerald-200' : 'bg-white/5'}`}>
                                    {isProgression && <span className="mr-2 text-white/60">{index + 1}</span>}{t(correctParts[index] ?? '—')}
                                </div>
                            </Fragment>
                        );
                    })}
                </div>
                {failed && <p role="status" className="mt-3 text-sm text-rose-300">{t('The sound could not play. Please try again.')}</p>}

                {isKeyboard && (
                    <div className="mt-5">
                        <AnswerBuilder
                            quiz={item.quiz}
                            choices={KEY_CHOICES}
                            chosen={KEY_LABELS[item.picked] ?? item.picked}
                            correctAnswer={KEY_LABELS[item.answer] ?? item.answer}
                            answered
                            review
                        />
                    </div>
                )}

            </section>
        </div>
    );
}

const PRACTICE_EXAMPLES = {
    'Melodic Third': { answer: 'Mi - So', answerNotes: [['E'], ['G']] },
    'Harmonic Third': { answer: 'Fa - La', answerNotes: [['F', 'A']] },
    'Basic Triads · Level 5': { answer: 'Minor · 1st Inversion', answerNotes: [['C', 'E', 'A']] },
    '3-Note Stepwise': { answer: 'Fa Mi Re', answerNotes: [['F'], ['E'], ['D']] },
    'Diatonic Progression #1': {
        answer: '1 Major - 2 Minor - 5 Major - 1 Major',
        answerNotes: [['C', 'E', 'G'], ['C'], ['C', 'E', 'G'], ['D', 'F', 'A'], ['D', 'G', 'B'], ['C', 'E', 'G']],
    },
};

function practiceExample(item, keyboard) {
    if (!keyboard) return { ...item, ...(item.practice ?? PRACTICE_EXAMPLES[item.quiz.title]) };

    const previousAnswer = KEY_LABELS[item.answer] ?? item.answer;
    const options = KEY_CHOICES.filter((note) => note !== previousAnswer);
    return { ...item, answer: options[Math.floor(Math.random() * options.length)] };
}

function MistakePractice({ item, onClose, onCorrect, onContinue, hasNext, t = (text) => text }) {
    const [picked, setPicked] = useState(null);
    const [submitted, setSubmitted] = useState(false);
    const { quiz } = item;
    const keyboard = quiz.title === FIND_THE_NOTE.title;
    const [example] = useState(() => practiceExample(item, keyboard));
    const expected = example.answer;
    const audio = comparisonAudio(example, 'answer');
    const correct = expected.startsWith('v2|') ? namingAnswersMatch(picked, expected) : picked === expected;

    function checkAnswer() {
        setSubmitted(true);
        if (correct) onCorrect(item);
    }

    return (
        <section className="mx-auto max-w-2xl rounded-2xl border border-black/5 bg-white p-5 text-neutral-900 sm:p-8" aria-labelledby="mistake-retry-heading">
            <button type="button" onClick={onClose} className="inline-flex min-h-11 items-center gap-2 rounded-lg text-left text-sm font-medium text-neutral-600 hover:text-neutral-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden="true" className="h-4 w-4 shrink-0">
                    <path d="m14 6-6 6 6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
                {t('Back to mistakes')}
            </button>
            <h2 id="mistake-retry-heading" className="mt-1 text-xl font-bold sm:text-2xl">{t(quiz.title)}</h2>
            <p className="mt-2 font-semibold">{t(answerLabelFor(quiz.category, quiz.title))}</p>
            <div className="mt-4">
                <AudioStimulus questionKey={expected} {...audio} />
            </div>
            {item.tonicNotes?.length > 0 && (
                <div className="mt-3">
                    <TonicButton notes={item.tonicNotes} />
                </div>
            )}
            <div className="mt-5">
                <AnswerBuilder
                    quiz={quiz}
                    choices={CATEGORY_ANSWER_PRESETS[quiz.category]?.[quiz.title] ?? []}
                    keyboardAudio={keyboard ? KEYBOARD_AUDIO : undefined}
                    answered={submitted}
                    chosen={picked}
                    correctAnswer={submitted ? expected : undefined}
                    onChange={setPicked}
                />
            </div>

            {submitted ? (
                <div className="mt-5">
                    {correct ? (
                        <p role="status" className="font-semibold text-emerald-700">{t('Correct! Cleared from Mistakes.')}</p>
                    ) : (
                        <p role="status" className="font-semibold">{t('Correct answer')} · <span className="text-emerald-700">{mistakeAnswerLabel(expected)}</span></p>
                    )}
                    <button type="button" onClick={onContinue} className="mt-4 rounded-xl bg-brand px-5 py-3 font-semibold text-white hover:bg-brand-dark">
                        {hasNext ? t('Next question') : t('Finish review')}
                    </button>
                </div>
            ) : (
                <button
                    type="button"
                    disabled={!picked}
                    onClick={checkAnswer}
                    className="mt-6 rounded-xl bg-brand px-5 py-3 font-semibold text-white hover:bg-brand-dark disabled:opacity-50"
                >
                    {t('Check answer')}
                </button>
            )}
        </section>
    );
}

export default function Mistakes() {
    const t = useTrans();
    const [reviewPosition, setReviewPosition] = useState(null);
    const memberId = usePage().props.auth?.user?.id;
    const storageKey = mistakeStorageKey(memberId);
    const [cleared, setCleared] = useState(() => readClearedMistakes(storageKey));
    const items = activeMistakes(cleared);
    const currentItem = reviewPosition === null ? null : REVIEW_ITEMS[reviewPosition];
    const nextItem = REVIEW_ITEMS.slice((reviewPosition ?? -1) + 1)
        .find((item) => !cleared.has(mistakeId(item)));

    function clearMistake(item) {
        const updated = new Set(cleared).add(mistakeId(item));
        setCleared(updated);
        try {
            localStorage.setItem(storageKey, JSON.stringify([...updated]));
        } catch {
            // Keep the queue usable when browser storage is disabled.
        }
    }

    const [openItem, setOpenItem] = useState(null);

    return (
        <AppShell eyebrow={t('Member')} title={t('Mistakes')} intro={t('Your most-confused pairs, ranked by how often it happens.')}>
            <Head title={t('Mistakes')} />

            {currentItem ? (
                <MistakePractice
                    key={reviewPosition}
                    item={currentItem}
                    onClose={() => setReviewPosition(null)}
                    onCorrect={clearMistake}
                    onContinue={() => setReviewPosition(nextItem ? REVIEW_ITEMS.indexOf(nextItem) : null)}
                    hasNext={Boolean(nextItem)}
                    t={t}
                />
            ) : (
                <section className="rounded-2xl border border-black/5 bg-white p-5 sm:p-6">
                    <h2 className="text-lg font-semibold">{t('Most confused')}</h2>


                    {items.length === 0 ? (
                        <div className="mt-4 flex flex-col items-center rounded-2xl border border-dashed border-neutral-300 px-5 py-10 text-center">
                            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400">
                                <RefreshIcon className="h-5 w-5" />
                            </span>
                            <p className="mt-3 text-sm font-medium text-neutral-700">{t('All caught up')}</p>
                            <p className="mt-1 max-w-xs text-sm text-neutral-500">
                                {t('You cleared all the mistakes in this review.')}
                            </p>
                        </div>
                    ) : (
                        <>
                            <ul className="mt-4 space-y-3">
                                {items.map((item) => (
                                    <li
                                        key={mistakeId(item)}
                                        className="flex items-center justify-between gap-3 rounded-2xl bg-[#FBEDEC] px-4 py-3.5 text-sm text-neutral-800 [.dark_&]:bg-[#202024] [.dark_&]:text-[#E4E4E7]"
                                    >
                                        <div className="min-w-0">
                                        <p className="mb-1 text-xs font-semibold">{t(item.quiz.title)}</p>
                                            {t('You picked :picked when it was :answer')
                                                .split(/(:picked|:answer)/)
                                                .map((part, i) =>
                                                    part === ':picked' ? (
                                                        <span key={i} className="font-semibold text-brand [.dark_&]:text-rose-300">{mistakeAnswerLabel(item.picked)}</span>
                                                    ) : part === ':answer' ? (
                                                        <span key={i} className="font-semibold text-emerald-700 [.dark_&]:text-emerald-300">{mistakeAnswerLabel(item.answer)}</span>
                                                    ) : (
                                                        part
                                                    ),
                                                )}
                                            <p className="mt-0.5 text-neutral-500 [.dark_&]:text-[#A1A1AA]">
                                                {item.count === 1 ? t(':count time', { count: item.count }) : t(':count times', { count: item.count })}
                                            </p>
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => setOpenItem(item)}
                                            className="flex shrink-0 items-center gap-1.5 rounded-full bg-neutral-900 px-3.5 py-1.5 text-xs font-semibold text-white"
                                        >
                                            <HeadsetIcon className="h-3.5 w-3.5" />
                                            {t('Listen')}
                                        </button>
                                    </li>
                                ))}
                            </ul>

                            <button
                                type="button"
                                onClick={() => setReviewPosition(REVIEW_ITEMS.indexOf(items[0]))}
                                className="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-neutral-900 px-5 py-3.5 text-sm font-semibold text-white [.dark_&]:bg-[#27272A]"
                            >
                                <RefreshIcon className="h-4 w-4" />
                                {t('Review mistakes')} ({items.length})
                            </button>
                        </>
                    )}
                </section>
            )}

            {openItem && <MistakeListenModal item={openItem} onClose={() => setOpenItem(null)} t={t} />}
        </AppShell>
    );
}
