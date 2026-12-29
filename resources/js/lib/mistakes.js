import { buildNamedChord, decodeNamingAnswer } from './chordNaming.js';

// Chord Naming answers are stored encoded ("v2|…"); every other answer is already readable.
export function mistakeAnswerLabel(answer) {
    if (!answer?.startsWith('v2|')) return answer ?? '';
    const { quality, degrees, exclude } = decodeNamingAnswer(answer);
    return buildNamedChord(quality, degrees, exclude);
}
