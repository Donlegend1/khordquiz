import { buildNamedChord, decodeNamingAnswer, encodeNamingAnswer } from './chordNaming.js';

// Sample mistakes used by the local review flow and its dashboard badge.
const PIANO_SAMPLE_NAMES = { Eb: 'dsharp', Bb: 'asharp' };

const PIANO_STORAGE_NOTES = ['do', 'csharp', 're', 'dsharp', 'mi', 'fa', 'fsharp', 'so', 'gsharp', 'la', 'asharp', 'ti'];

export function pianoSampleUrl(note) {
    if (typeof note === 'number') {
        const octave = Math.floor(note / 12) - 1;
        const suffix = octave === 3 ? '' : `-c${octave}`;
        return `/storage/notes/piano/${PIANO_STORAGE_NOTES[note % 12]}${suffix}.wav`;
    }

    const name = PIANO_SAMPLE_NAMES[note] ?? note.split('/')[0].toLowerCase().replace('#', 'sharp');
    return `/audio/piano/${name}3.wav`;
}

export const FIND_THE_NOTE = { category: 'Relative Pitch', title: 'Find the Note' };

const confusions = [
    { picked: 'Eb', answer: 'E', count: 4 },
    { picked: 'F', answer: 'F#', count: 3 },
    { picked: 'A', answer: 'G#', count: 3 },
    { picked: 'Bb', answer: 'B', count: 2 },
    { picked: 'C', answer: 'C#', count: 1 },
];

const C_TONIC = [{ url: pianoSampleUrl('C'), offset: 0 }];

export const REVIEW_ITEMS = [
    { quiz: FIND_THE_NOTE, items: confusions },
    {
        quiz: { category: 'Relative Pitch', title: 'Melodic Third' },
        items: [{ picked: 'Re - Fa', answer: 'Do - Mi', count: 2, tonicNotes: C_TONIC, pickedNotes: [['D'], ['F']], answerNotes: [['C'], ['E']] }],
    },
    {
        quiz: { category: 'Relative Pitch', title: 'Harmonic Third' },
        items: [{ picked: 'Mi - So', answer: 'Re - Fa', count: 2, tonicNotes: C_TONIC, pickedNotes: [['E', 'G']], answerNotes: [['D', 'F']] }],
    },
    {
        quiz: { category: 'Basic Triads', title: 'Basic Triads · Level 5' },
        items: [{ picked: 'Minor · Root Position', answer: 'Major · Root Position', count: 2, pickedNotes: [['C', 'Eb', 'G']], answerNotes: [['C', 'E', 'G']] }],
    },
    {
        quiz: { category: 'Melodic Dictation', title: '3-Note Stepwise' },
        items: [{ picked: 'Mi Re Do', answer: 'Do Re Mi', count: 2, tonicNotes: C_TONIC, pickedNotes: [['E'], ['D'], ['C']], answerNotes: [['C'], ['D'], ['E']] }],
    },
    {
        quiz: { category: 'Chord Progressions', title: 'Diatonic Progression #1' },
        items: [{
            picked: '1 Major - 4 Major - 5 Major - 1 Major',
            answer: '1 Major - 5 Major - 6 Minor - 4 Major',
            count: 2,
            pickedNotes: [['C', 'E', 'G'], ['C'], ['C', 'E', 'G'], ['C', 'F', 'A'], ['D', 'G', 'B'], ['C', 'E', 'G']],
            answerNotes: [['C', 'E', 'G'], ['C'], ['C', 'E', 'G'], ['D', 'G', 'B'], ['C', 'E', 'A'], ['C', 'F', 'A']],
        }],
    },
    {
        quiz: { category: 'Chord Naming', title: 'Chord Naming · Level 1' },
        items: [{
            picked: encodeNamingAnswer('Major', ['♭7'], 'No 5'),
            answer: encodeNamingAnswer('Major', ['7'], 'No 5'),
            count: 2,
            pickedNotes: [[48, 52, 58]],
            answerNotes: [[48, 52, 59]],
            practice: { answer: encodeNamingAnswer('Minor', ['7'], 'No 5'), answerNotes: [[48, 51, 59]] },
        }],
    },
    {
        quiz: { category: 'Modal Voicings', title: 'Lydian Mode #1' },
        items: [{
            picked: 'Lydian Dominant',
            answer: 'Lydian',
            count: 3,
            pickedNotes: [[48, 52, 55, 58, 62, 66]],
            answerNotes: [[48, 52, 55, 59, 62, 66]],
            practice: { answer: 'Lydian Augmented', answerNotes: [[48, 52, 56, 59, 62, 66]] },
        }],
    },
    {
        quiz: { category: '7th Degree Chords', title: '7th Degree Chords · Level 1' },
        items: [{
            picked: 'Dominant 7th',
            answer: 'Major 7th',
            count: 3,
            pickedNotes: [[48, 52, 55, 58]],
            answerNotes: [[48, 52, 55, 59]],
            practice: { answer: 'Minor 7th', answerNotes: [[48, 51, 55, 58]] },
        }],
    },
    {
        quiz: { category: 'Secondary 7th Chords', title: 'Secondary 7th Chords · Level 1' },
        items: [{
            picked: 'Diminished-Major 7th',
            answer: 'Minor-Major 7th',
            count: 2,
            pickedNotes: [[48, 51, 54, 59]],
            answerNotes: [[48, 51, 55, 59]],
            practice: { answer: 'Major 7(♯5)', answerNotes: [[48, 52, 56, 59]] },
        }],
    },
    {
        quiz: { category: 'Chord Progressions', title: 'Progression Recognition #1' },
        items: [{
            picked: '2 Minor 7th - 5 Minor 7th - 1 Major 7th',
            answer: '2 Minor 7th - 5 Dominant 7th - 1 Major 7th',
            count: 2,
            pickedNotes: [[55, 58, 62, 65], [55, 58, 60, 63], [53, 57, 60, 64]],
            answerNotes: [[55, 58, 62, 65], [55, 58, 60, 64], [53, 57, 60, 64]],
            practice: {
                answer: '2 Minor 7(♭5) - 5 Dominant 7th - 1 Minor 6',
                answerNotes: [[55, 58, 61, 65], [55, 58, 60, 64], [53, 56, 60, 62]],
            },
        }],
    },
].flatMap(({ quiz, items }) => items.map((item) => ({ ...item, quiz })))
    .sort((first, second) => second.count - first.count);

export function mistakeAnswerLabel(answer) {
    if (!answer.startsWith('v2|')) return answer;
    const { quality, degrees, exclude } = decodeNamingAnswer(answer);
    return buildNamedChord(quality, degrees, exclude);
}

export function mistakeId(item) {
    return JSON.stringify([item.quiz.category, item.quiz.title, item.picked, item.answer]);
}

export function readClearedMistakes(storageKey) {
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey));
        return new Set(Array.isArray(saved) ? saved : []);
    } catch {
        return new Set();
    }
}

export function mistakeStorageKey(memberId) {
    return `khordquiz:sample-mistakes:cleared:${memberId}`;
}

export function activeMistakes(cleared) {
    return REVIEW_ITEMS.filter((item) => !cleared.has(mistakeId(item)));
}
