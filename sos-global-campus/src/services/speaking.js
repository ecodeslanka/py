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
  const j = await gemini.json(examinerPrompt(level, partIdx, history, o), { temperature: 0.7, maxTokens: 400, fast: true });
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
Reply ONLY with JSON: {"say":"<what the student says>"}`, { temperature: 0.9, maxTokens: 500, fast: true });
  return { say: String(j.say || '').slice(0, 900) };
}

async function assess(level, history, { name } = {}) {
  const L = LEVELS[level];
  const j = await gemini.json(`You are a Cambridge Speaking assessor. Assess ${name || 'the candidate'} for ${L.name} (${L.cefr}) from this transcript (speech-to-text or typed, so ignore punctuation and cannot judge real pronunciation precisely — give a cautious estimate and say so).
Transcript:
${fmtHist(history)}
Score each criterion from 0 to 5 (Cambridge band scale) for: ${CRITERIA.join(', ')}.
Reply ONLY with JSON: {"scores":{"Grammar and vocabulary":0,"Discourse management":0,"Pronunciation":0,"Interactive communication":0},"overall":0,"cefr_estimate":"A2|B1|B2|C1|below A2","strengths":["..."],"improve":["..."],"comment":"<2-3 encouraging sentences for the student>"}`, { temperature: 0.3, maxTokens: 1200, fast: true });
  return j;
}

// ---------------------------------------------------------------------------------------------
// Standard scripted test (Cambridge interlocutor-frame style). No AI call is needed to run it,
// so every examiner line appears instantly. AI is used only for the optional sample student,
// optional smart follow-ups and the final marking.
const M = (title, items) => ({ title, items });
const SCRIPTS = {
  ket: [
    [ { say: "Good morning. My name is Mrs Silva, and this is a short speaking test. First, I'd like to ask you some questions. What's your name?" },
      { say: 'Where do you live?' }, { say: 'Do you work or are you a student?' }, { say: 'Tell me about your family.' },
      { say: 'What do you usually do in the evenings?' }, { say: 'What did you do last weekend?' }, { say: 'What kind of food do you like?' },
      { say: 'Tell me about your best friend.' }, { say: 'What are you going to do next weekend?' }, { say: 'Do you like sport? Why, or why not?' } ],
    [ { say: "Now, let's talk about free time. Here are some ideas to help you.", material: M('Free time – what do you like?', ['the cinema', 'shopping', 'playing sport', 'reading', 'watching TV']) },
      { say: 'Do you like going to the cinema? Why, or why not?' }, { say: 'Do you like shopping? Why, or why not?' }, { say: 'Do you like playing sport?' },
      { say: 'Do you like reading? What do you read?' }, { say: 'Which of these do you like best? Tell me why.' }, { say: 'What do you do in your free time at the weekend?' } ],
  ],
  pet: [
    [ { say: "Good afternoon. My name is Mr Perera. Can I have your name, please? And where are you from?" },
      { say: 'What do you like about the place where you live?' }, { say: 'Tell me about a typical day for you.' }, { say: 'What did you do last weekend?' },
      { say: 'What do you enjoy doing in your free time?' }, { say: 'Tell me about a holiday you enjoyed.' }, { say: 'What would you like to do next year?' } ],
    [ { say: "Now I'm going to describe a situation. A friend of yours is having a birthday. You want to organise a surprise party. Talk together about the things you could do. Here are some ideas.", material: M('Birthday surprise party', ['Where to have it', 'What food to serve', 'Which music to play', 'Who to invite', 'What present to buy']) },
      { say: "What do you think is the best place for the party?" }, { say: 'What food would your friend like?' }, { say: 'Who should we invite?' }, { say: 'What present could we buy? Why?' }, { say: "Which of these ideas is the most important? Let's decide together." } ],
    [ { say: "Now, I'm going to give you a photograph. Please tell me what you can see in it. You have about a minute.", material: M('Photograph', ['A family having a picnic in a park on a sunny day. Two children are playing with a ball while the parents unpack food from a basket.']) },
      { say: 'Thank you. Do you like having picnics? Why, or why not?' } ],
    [ { say: "Now let's talk about eating and spending time outdoors. Do you prefer to eat at home or in a restaurant? Why?" }, { say: 'How often do you spend time outside with your family or friends?' },
      { say: 'What is your favourite kind of weather for a day out? Why?' }, { say: 'Tell me about the best meal you have ever had.' }, { say: 'Do you think people eat healthily these days? Why, or why not?' }, { say: 'What do you like to do on a sunny day?' } ],
  ],
  fce: [
    [ { say: "Good morning. My name is Mrs Fernando. Could you tell me your name, please? And where are you from?" },
      { say: 'What do you enjoy most about your studies or your work?' }, { say: 'How do you usually spend your free time?' }, { say: 'Tell me about a place you would like to visit one day.' },
      { say: 'Do you prefer to spend time with friends or on your own? Why?' }, { say: 'What are your plans for the next few years?' } ],
    [ { say: "Now, I'm going to give you two photographs. They show people studying in different places. I'd like you to compare the photographs, and say why you think the people have chosen to study in these places. You have about one minute.", material: M('Studying in different places', ['Photo 1: students studying quietly in a large university library', 'Photo 2: a group of young people studying together on the grass in a park']) },
      { say: 'Thank you. Now, which of the two places would you prefer to study in? Why?' } ],
    [ { say: "Now I'd like you to talk about something together for about two minutes. Here are some ideas. Talk about how each of these things could encourage more people to cycle in a town. Then you will decide which two would be most effective.", material: M('How could a town encourage more people to cycle?', ['Build more cycle lanes', 'Offer cheaper bikes', 'Secure bike parking', 'Free cycling lessons', 'Charge for car parking']) },
      { say: 'What do you think about building more cycle lanes?' }, { say: 'Would cheaper bikes persuade more people to cycle?' }, { say: 'How important is secure bike parking?' }, { say: 'Could charging for car parking make a difference?' } ],
    [ { say: 'Do you think more people will cycle in the future? Why, or why not?' }, { say: 'What are the advantages of cycling to work or school compared to using a car or bus?' },
      { say: 'Some people say cities should ban cars from the centre. What do you think?' }, { say: 'How can governments encourage people to live healthier lives?' }, { say: 'Do you agree that technology makes our lives easier? Why?' }, { say: 'How do you think transport will change in the next twenty years?' } ],
  ],
  cae: [
    [ { say: "Good morning. My name is Mr De Alwis. Could you tell me your name, please? And where are you from?" },
      { say: 'What do you find most interesting about the work or studies you do?' }, { say: 'How has technology changed the way you spend your time?' }, { say: 'Tell me about a trip or experience that has influenced you.' },
      { say: 'What is the most important ambition you have at the moment?' }, { say: 'How do you usually deal with stress or pressure?' } ],
    [ { say: "Now, I'm going to give you three photographs. They show people working in different environments. I'd like you to talk about two of them, and say what the challenges of working in these environments might be, and how the people might be feeling. You have about one minute.", material: M('Working in different environments', ['Photo 1: a surgeon operating in a busy hospital theatre', 'Photo 2: a writer working alone in a quiet cabin in the mountains', 'Photo 3: a team of engineers working on a building site in the rain']) },
      { say: 'Thank you. Which of these jobs would you find the most difficult? Why?' } ],
    [ { say: "Now, I'd like you to talk about something together for about two minutes. Here is a question for you to discuss, and some ideas to help you. Talk about how each of these could affect the way we learn. Then you will have a minute to decide which would be the most valuable.", material: M('How might these changes affect the way people learn in the future?', ['Online classes', 'Artificial intelligence tutors', 'Shorter school weeks', 'Learning through games', 'Studying abroad']) },
      { say: 'How could online classes change education?' }, { say: 'What are the benefits and risks of artificial intelligence tutors?' }, { say: 'Would learning through games really be effective?' }, { say: 'How valuable is it to study abroad?' } ],
    [ { say: 'To what extent do you think technology has improved education?' }, { say: 'Some people believe that learning a language is only possible by living in a country where it is spoken. What is your view?' },
      { say: 'Do you think exams are the best way to measure what a person has learned?' }, { say: 'How important is it for people to keep learning throughout their lives?' }, { say: 'What responsibility do you think governments have for the quality of education?' }, { say: 'How might the role of teachers change over the next few decades?' } ],
  ],
};
const GENERIC_FOLLOWUPS = ['Can you tell me a little more about that?', 'Why do you think that?', 'And what about other people — would they agree?', 'Can you give me an example?', 'How do you feel about that?'];
const DECISION = { fce: 'Thank you. Now you have about a minute to decide which two of these ideas would be most effective.', cae: 'Thank you. Now you have about a minute to decide which of these would be the most valuable, and why.', pet: "Thank you. Now please decide together which idea is the most important." };

function script(level, name) {
  const L = LEVELS[level]; if (!L) throw new Error('Unknown level');
  return { level: L, parts: SCRIPTS[level].map((items, i) => ({ items, decision: L.parts[i].kind === 'collab' || L.parts[i].kind === 'situation' ? DECISION[level] || null : null, discussSecs: L.parts[i].discussSecs || null, longSecs: L.parts[i].longSecs || null })), followups: GENERIC_FOLLOWUPS, closing: { next: 'Thank you.', last: 'Thank you. That is the end of the test.' } };
}

module.exports = { script, LEVELS, CRITERIA, examiner, sampleStudent, assess };
