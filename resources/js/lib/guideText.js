// Translates the illustrated guides (docs/guides/*.html). Works on the HTML
// source rather than the DOM so scripts/i18n-extract.mjs can collect exactly the
// same keys the page looks up.
//
// A key is the English text of one element. Sentences with bold words or line
// breaks are one key, tags included ("Do is <b>home</b>."), so translators can
// reorder the words.

const BLOCK = /<(p|h1|h2|h3|li|td|th)(\s[^>]*)?>((?:[^<]|<\/?(?:b|strong)>|<br\s*\/?>)*)<\/\1>/g;
const TEXT = />([^<>]+)</g;

const decode = (text) => text.replace(/&nbsp;/g, ' ').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
const encode = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const encodeKeepingTags = (text) => encode(text).replace(/&lt;(\/?(?:b|strong|br))&gt;/g, '<$1>');
const squash = (text) => text.replace(/<br\s*\/>/g, '<br>').replace(/\s+/g, ' ').trim();

// Solfège names, note names, chord symbols and page references read the same in
// every language, and match the quiz's answer buttons.
const SOLFEGE = /^(?:(?:Do|Re|Mi|Fa|So|La|Ti|Di|Ri|Fi|Si|Li|Ra|Me|Se|Le|Te)[′'…]?[\s,\-–→]*)+$/;
const CHORD_SYMBOL = /^(?:Dom|Major|Minor|Maj|Min)\s?(?:add\s)?[♭♯]?\d[\d\s♭♯,/()]*(?:add\s[\d♭♯,()\s]+)?$/;
const PAGE_REFERENCE = /^page\s+\d+$/i;

function isTranslatable(text) {
    const plain = text.replace(/<[^>]+>/g, ' ').trim();

    return /[A-Za-z]{2}/.test(plain) && !SOLFEGE.test(plain) && !CHORD_SYMBOL.test(plain) && !PAGE_REFERENCE.test(plain);
}

function translateText(raw, t, encoder) {
    const text = squash(decode(raw));
    // "01 / Find your starting point": the number isn't part of the key.
    const [, number, key] = text.match(/^(\d+\s*\/\s*)?(.*)$/);
    if (!isTranslatable(key)) return raw;

    const lead = raw.match(/^\s*/)[0];
    const trail = raw.match(/\s*$/)[0];

    return lead + encoder((number ?? '') + translateKey(key, t)) + trail;
}

// "Major Chord Extensions · Level 3" and "Chord pool · Group 2" repeat for every
// level and group, so the name and the numbered part are looked up separately.
function translateKey(key, t) {
    const numbered = key.match(/^(.+) · (Level|Group) (\d+)$/);
    if (!numbered) return t(key);

    const [, name, kind, number] = numbered;

    return `${t(name)} · ${t(`${kind} :number`, { number })}`;
}

export function translateGuideHtml(source, t) {
    const body = source.slice(Math.max(0, source.search(/<body[\s>]/)));
    const blocks = [];

    // Finished blocks are parked behind a marker so the second pass, for text in
    // any other element, doesn't translate them again.
    const parked = body
        .replace(/<(header|footer)(?:\s[^>]*)?>[\s\S]*?<\/\1>/g, '')
        .replace(BLOCK, (match, tag, attributes = '', inner) => {
            blocks.push(`<${tag}${attributes}>${translateText(inner, t, encodeKeepingTags)}</${tag}>`);

            return `<!--block:${blocks.length - 1}-->`;
        })
        .replace(TEXT, (match, text) => `>${translateText(text, t, encode)}<`);

    return parked.replace(/<!--block:(\d+)-->/g, (match, index) => blocks[Number(index)]);
}
