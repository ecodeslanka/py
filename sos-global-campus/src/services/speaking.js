/**
 * AI speaking-test trial (admin only). An AI "examiner" runs a Cambridge-style Speaking test:
 * 4 levels, each with its parts and timings (Cambridge English Qualifications handbook formats).
 * The candidate can be the admin (speaking / typing) or an AI "sample student".
 */
const gemini = require('./gemini');

// seconds are the published timing for each part (per pair, shown here for one candidate + examiner)
const LEVELS = {
  ket: {
    key: 'ket', name: 'A2 Key', cefr: 'A2', total: '8–10 min',
    parts: [
      { title: 'Part 1 – Interview', secs: 330, kind: 'interview', brief: 'Examiner asks short personal questions: name, where you live, daily life, family, likes, free time. Simple present, short answers (plus a follow-up why/what).' },
      { title: 'Part 2 – Discussion from prompts', secs: 210, kind: 'prompts', brief: 'A topic with picture/word prompts (e.g. "Weekend activities": cinema, shopping, sports centre). Examiner asks questions around the prompts ("Do you like…?", "Why / why not?"), then asks the candidate to talk about the topic.' },
    ],
  },
  pet: {
    key: 'pet', name: 'B1 Preliminary', cefr: 'B1', total: '10–12 min',
    parts: [
      { title: 'Part 1 – Interview', secs: 150, kind: 'interview', brief: 'Personal questions on daily life, past experiences and future plans.' },
      { title: 'Part 2 – Simulated situation', secs: 150, kind: 'situation', brief: 'Examiner sets a situation (e.g. planning a birthday party / choosing a gift) with 4–5 prompt ideas; candidate discusses and suggests, agrees and decides with the examiner acting as partner.' },
      { title: 'Part 3 – Long turn (photograph)', secs: 180, kind: 'longturn', longSecs: 60, brief: 'Candidate describes a photograph (people, place, what is happening) for about 1 minute; examiner then asks one brief follow-up question.' },
      { title: 'Part 4 – Discussion', secs: 180, kind: 'discussion', brief: 'General discussion related to the Part 3 topic: likes/dislikes, habits, experiences, opinions.' },
    ],
  },
  fce: {
    key: 'fce', name: 'B2 First', cefr: 'B2', total: '14 min',
    parts: [
      { title: 'Part 1 – Interview', secs: 120, kind: 'interview', brief: 'Questions about work, studies, hobbies, interests, future plans.' },
      { title: 'Part 2 – Long turn (two photographs)', secs: 240, kind: 'longturn2', longSecs: 60, brief: 'Candidate compares two photographs and answers a question about them for 1 minute; examiner then asks the "partner" a short question (30 seconds). Candidate speaks first.' },
      { title: 'Part 3 – Collaborative task', secs: 240, kind: 'collab', discussSecs: 120, brief: 'A written question with 5 prompts (e.g. "How could the town encourage more people to cycle?"). Discuss the prompts for 2 minutes, then decide which one is best (1 minute).' },
      { title: 'Part 4 – Discussion', secs: 240, kind: 'discussion', brief: 'Further abstract questions linked to the Part 3 topic: opinions, comparisons, speculation, agreeing and disagreeing.' },
    ],
  },
  cae: {
    key: 'cae', name: 'C1 Advanced', cefr: 'C1', total: '15 min',
    parts: [
      { title: 'Part 1 – Interview', secs: 120, kind: 'interview', brief: 'Wide-ranging personal and general questions (work, travel, ambitions, technology, lifestyle).' },
      { title: 'Part 2 – Long turn (three photographs)', secs: 240, kind: 'longturn3', longSecs: 60, brief: 'Three photographs on a theme; the candidate speculates on two of them and answers a question for 1 minute; the examiner then asks a short question to the partner.' },
      { title: 'Part 3 – Collaborative task', secs: 240, kind: 'collab', discussSecs: 120, brief: 'A mind-map style task with a central question and 5 ideas. Discuss for 2 minutes, then decide on a conclusion (1 minute).' },
      { title: 'Part 4 – Discussion', secs: 300, kind: 'discussion', brief: 'In-depth, abstract discussion of the Part 3 theme: evaluate, justify, speculate, challenge ideas.' },
    ],
  },
};

const CRITERIA = ['Grammar and vocabulary', 'Discourse management', 'Pronunciation', 'Interactive communication'];

const fmtHist = (h) => (h || []).slice(-24).map(m => `${m.role === 'examiner' ? 'EXAMINER' : 'CANDIDATE'}: ${m.text}`).join('\n') || '(nothing said yet)';

function examinerPrompt(level, partIdx, history, { opening, timeUp, nextPart, candidate }) {
  const L = LEVELS[level], P = L.parts[partIdx];
  return `You are a friendly, professional Cambridge English Speaking examiner running the ${L.name} (CEFR ${L.cefr}) Speaking test with ONE candidate${candidate ? ' named ' + candidate : ''}.
Current part: ${P.title} (${Math.round(P.secs / 60 * 10) / 10} minutes). What this part is: ${P.brief}
Follow Cambridge interlocutor-frame style: short, clear, natural spoken English at a level the candidate can follow. Never give the candidate corrections or marks. Ask ONE question or give ONE instruction at a time (max 45 words). Do not answer for the candidate.
${opening ? `This is the START of the part: ${partIdx === 0 ? 'greet the candidate, introduce yourself briefly, ask their name and begin.' : 'say a short transition ("Now, in this part…"), then start the task exactly as in the real test.'} If the part needs pictures/prompts, put them in "material".` : ''}
${timeUp ? `Time for this part is UP: finish politely with "Thank you." and nothing else${nextPart ? ' (the next part starts afterwards)' : ' (this was the last part: say "Thank you. That is the end of the test.")'}.` : ''}
Conversation so far:
${fmtHist(history)}

Reply ONLY with JSON: {"say":"<exactly what the examiner says aloud>","material":null or {"title":"<short heading>","items":["<3-5 short prompts, or a picture description like 'Photo 1: two children cooking in a kitchen'>"]}}`;
}

async function examiner(level, partIdx, history, o = {}) {
  if (!LEVELS[level] || !LEVELS[level].parts[partIdx]) throw new Error('Unknown level or part');
  const j = await gemini.json(examinerPrompt(level, partIdx, history, o), { temperature: 0.7, maxTokens: 2048 });
  return { say: String(j.say || '').slice(0, 600), material: j.material && Array.isArray(j.material.items) ? { title: String(j.material.title || '').slice(0, 80), items: j.material.items.slice(0, 6).map(x => String(x).slice(0, 160)) } : null };
}

/** AI "sample student": answers like a typical candidate of that level. */
async function sampleStudent(level, partIdx, history, { name = 'Nimali', strength = 'average' } = {}) {
  const L = LEVELS[level], P = L.parts[partIdx];
  const q = { weak: 'weaker than typical for the level (a few grammar slips, shorter answers)', average: 'typical for the level (some small errors, reasonable range)', strong: 'strong for the level (accurate, wide vocabulary, develops ideas)' }[strength] || 'typical';
  const j = await gemini.json(`You role-play a Sri Lankan student called ${name} taking the Cambridge ${L.name} (${L.cefr}) Speaking test. Your English is ${q}. Current part: ${P.title} – ${P.brief}
Answer the examiner's last turn naturally and ${P.kind.startsWith('longturn') ? 'speak for about 45–60 seconds (100–140 words)' : 'in 1–3 sentences'}. Stay in character, no stage directions.
Conversation so far:
${fmtHist(history)}
Reply ONLY with JSON: {"say":"<what the student says>"}`, { temperature: 0.9, maxTokens: 1024 });
  return { say: String(j.say || '').slice(0, 900) };
}

async function assess(level, history, { name } = {}) {
  const L = LEVELS[level];
  const j = await gemini.json(`You are a Cambridge Speaking assessor. Assess ${name || 'the candidate'} for ${L.name} (${L.cefr}) from this transcript (speech-to-text or typed, so ignore punctuation and cannot judge real pronunciation precisely — give a cautious estimate and say so).
Transcript:
${fmtHist(history)}
Score each criterion from 0 to 5 (Cambridge band scale) for: ${CRITERIA.join(', ')}.
Reply ONLY with JSON: {"scores":{"Grammar and vocabulary":0,"Discourse management":0,"Pronunciation":0,"Interactive communication":0},"overall":0,"cefr_estimate":"A2|B1|B2|C1|below A2","strengths":["..."],"improve":["..."],"comment":"<2-3 encouraging sentences for the student>"}`, { temperature: 0.3, maxTokens: 2048 });
  return j;
}

module.exports = { LEVELS, CRITERIA, examiner, sampleStudent, assess };
