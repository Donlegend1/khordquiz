import ScaleGuide from '@/Components/Quiz/ScaleGuide';
import scaleGuides from '@/data/scaleGuides.json';
import modalVoicingGuides from '@/data/modalVoicingGuides.json';
import ModalHarmonyGuide from '@/Components/Quiz/ModalHarmonyGuide';
import modalHarmonyGuides from '@/data/modalHarmonyGuides.json';
import ProgressionGuide from '@/Components/Quiz/ProgressionGuide';
import progressionGuides from '@/data/progressionGuides.json';
import chordNamingGuides from '@/data/chordNamingGuides.json';
import dominantExtensionGuides from '@/data/dominantExtensionGuides.json';
import minorExtensionGuides from '@/data/minorExtensionGuides.json';
import ChordExtensionGuide from '@/Components/Quiz/ChordExtensionGuide';
import majorExtensionGuides from '@/data/majorExtensionGuides.json';
import ChordToneGuide from '@/Components/Quiz/ChordToneGuide';
import chordToneGuides from '@/data/chordToneGuides.json';
import thirteenthChordGuides from '@/data/thirteenthChordGuides.json';
import secondaryEleventhGuides from '@/data/secondaryEleventhGuides.json';
import eleventhChordGuides from '@/data/eleventhChordGuides.json';
import secondaryNinthGuides from '@/data/secondaryNinthGuides.json';
import ninthChordGuides from '@/data/ninthChordGuides.json';
import secondarySeventhGuides from '@/data/secondarySeventhGuides.json';
import seventhChordGuides from '@/data/seventhChordGuides.json';
import addNineGuides from '@/data/addNineGuides.json';
import BasicTriadGuide from '@/Components/Quiz/BasicTriadGuide';
import basicTriadGuides from '@/data/basicTriadGuides.json';
import IntervalGuide from '@/Components/Quiz/IntervalGuide';
import intervalGuides from '@/data/intervalGuides.json';
import MelodicDictationGuide from '@/Components/Quiz/MelodicDictationGuide';
import melodicDictationGuides from '@/data/melodicDictationGuides.json';
import ChordNamingGuide from '@/Components/Quiz/ChordNamingGuide';
import PitchQuizGuide from '@/Components/Quiz/PitchQuizGuide';
import RelativeTonePitchGuide from '@/Components/Quiz/RelativeTonePitchGuide';
import NotePairGuide from '@/Components/Quiz/NotePairGuide';
import KeyFindingGuide from '@/Components/Quiz/KeyFindingGuide';

/**
 * Picks a quiz's quick-guide data by title (and category, where titles repeat
 * across categories).
 */
function guidesFor(quiz) {
    const chordQualityGuide = basicTriadGuides[quiz.title] ?? addNineGuides[quiz.title] ?? seventhChordGuides[quiz.title] ?? ninthChordGuides[quiz.title] ?? eleventhChordGuides[quiz.title] ?? thirteenthChordGuides[quiz.title]
        ?? (quiz.category === 'Secondary 7th Chords' ? secondarySeventhGuides[quiz.title] : null)
        ?? (quiz.category === 'Secondary 9th Chords' ? secondaryNinthGuides[quiz.title] : null)
        ?? (quiz.category === 'Secondary 11th Chords' ? secondaryEleventhGuides[quiz.title] : null);
    const scaleGuide = scaleGuides[quiz.title];
    const modalHarmonyGuide = modalHarmonyGuides[quiz.title] ?? modalVoicingGuides[quiz.title];
    const progressionGuide = quiz.category === 'Chord Progressions' ? progressionGuides[quiz.title] : null;
    const extensionGuide = majorExtensionGuides[quiz.title] ?? minorExtensionGuides[quiz.title] ?? dominantExtensionGuides[quiz.title];
    const hasChordToneGuide = Object.hasOwn(chordToneGuides, quiz.title);
    const hasBasicTriadGuide = Boolean(chordQualityGuide);
    const hasIntervalGuide = Object.hasOwn(intervalGuides, quiz.title);
    const hasMelodicDictationGuide = Object.hasOwn(melodicDictationGuides, quiz.title);
    const hasNamingGuide = Object.hasOwn(chordNamingGuides, quiz.title);
    const hasPitchGuide = ['Find the Note', 'Find the Pitch'].includes(quiz.title);
    const hasRelativeTonePitchGuide = ['Relative Tone Pitch #1', 'Relative Tone Pitch #2'].includes(quiz.title);
    const hasNotePairGuide = /^(Melodic|Harmonic) (Second|Third|Fourth|Fifth|Sixth|Seventh)$/.test(quiz.title);
    const hasKeyFindingGuide = ['Find the Key #1', 'Find the Key #2'].includes(quiz.title);

    return { chordQualityGuide, scaleGuide, modalHarmonyGuide, progressionGuide, extensionGuide, hasChordToneGuide, hasBasicTriadGuide, hasIntervalGuide, hasMelodicDictationGuide, hasNamingGuide, hasPitchGuide, hasRelativeTonePitchGuide, hasNotePairGuide, hasKeyFindingGuide };
}

/** Whether this quiz has a written quick guide (as opposed to only a video). */
export function hasQuizGuide(quiz) {
    return Object.values(guidesFor(quiz)).some(Boolean);
}

/**
 * A quiz's illustrated quick guide, shared by the quiz preview and the
 * category's Illustrated guide page. Renders nothing for a quiz without one.
 */
export default function QuizGuide({ quiz, onListen, listenAvailable = false, listenDisabled = false }) {
    const { chordQualityGuide, scaleGuide, modalHarmonyGuide, progressionGuide, extensionGuide, hasChordToneGuide, hasBasicTriadGuide, hasIntervalGuide, hasMelodicDictationGuide, hasNamingGuide, hasPitchGuide, hasRelativeTonePitchGuide, hasNotePairGuide, hasKeyFindingGuide } = guidesFor(quiz);

    return scaleGuide ? (
            <ScaleGuide
                guide={scaleGuide}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : modalHarmonyGuide ? (
            <ModalHarmonyGuide
                guide={modalHarmonyGuide}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : progressionGuide ? (
            <ProgressionGuide
                guide={progressionGuide}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : extensionGuide ? (
            <ChordExtensionGuide
                guide={extensionGuide}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasChordToneGuide ? (
            <ChordToneGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasBasicTriadGuide ? (
            <BasicTriadGuide
                guide={chordQualityGuide}
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasIntervalGuide ? (
            <IntervalGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasMelodicDictationGuide ? (
            <MelodicDictationGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasNamingGuide ? (
            <ChordNamingGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasPitchGuide ? (
            <PitchQuizGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasRelativeTonePitchGuide ? (
            <RelativeTonePitchGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasNotePairGuide ? (
            <NotePairGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : hasKeyFindingGuide ? (
            <KeyFindingGuide
                quizTitle={quiz.title}
                difficulty={quiz.difficulty}
                onListen={onListen}
                listenAvailable={listenAvailable}
                listenDisabled={listenDisabled}
            />
        ) : null;
}
