/**
 * Exam blueprints used by the AI test writer.
 * Structures follow the published formats (number of parts, task types, question counts, timings).
 * Instructions are written in our own words. Picture-based tasks for young learners and A2 Key
 * are adapted to text (the picture is described in words) because tests here are text + audio.
 *
 * Part fields:
 *   key, title, skill (reading|use|listening|writing)
 *   task      – what the AI must write (sent to the model)
 *   instructions – shown to students
 *   source    – 'text' (one passage) | 'gapped' (passage with [[n]] gaps) | 'sections' (texts labelled A, B, C…) | 'short' (several short texts) | 'none'
 *   words     – approximate length of the passage / script
 *   shared    – size of the shared answer list (matching / gapped text), incl. extra distractors
 *   blocks    – questions: [{ qtype, count, options?, style?, points?, note? }]
 *   listening – true for audio parts; speakers = who talks
 *   writing   – { min, max, genre }
 */

const mc = (count, options = 4, note) => ({ qtype: 'mcq', count, options, note });
const gap = (count, note, points) => ({ qtype: 'gap', count, note, points });
const match = (count, note) => ({ qtype: 'match', count, note });
const tf = (count, style = 'tf', note) => ({ qtype: 'tf', count, style, note });
const write = (min, max, genre, points = 20) => ({ qtype: 'writing', count: 1, points, writing: { min, max, genre } });

const AUD = { yl: 'children aged 7–12', teen: 'teenagers and young adults', adult: 'adults' };

// ---------- Cambridge English: Young Learners ----------
const STARTERS = {
  key: 'starters', name: 'Pre A1 Starters', cefr: 'Pre A1', audience: AUD.yl, group: 'Young Learners',
  papers: {
    listening: { name: 'Listening', minutes: 20, parts: [
      { key: 'L1', title: 'Part 1 – Who is who?', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 160, shared: 7,
        task: 'Describe a picture of a park in one short sentence (put it in the instructions). A child and an adult talk about 5 people in the picture, naming them and saying what they are doing or wearing. Shared list = 7 short descriptions of people (e.g. "the boy with the kite"); 2 are extra.',
        instructions: 'Listen. Match each name to the right person. There are two extra people.', blocks: [match(5, 'prompt = the person\'s name (e.g. "Anna")')] },
      { key: 'L2', title: 'Part 2 – Write names or numbers', skill: 'listening', listening: true, speakers: 'an adult and a child', words: 140,
        task: 'A short conversation where the child spells a name and says numbers (1–20). Questions are short questions like "How old is Tom?" or "What is the dog\'s name?"', instructions: 'Listen and write a name or a number.', blocks: [gap(5, 'answers: one name (spelled in the script) or a number; accept the number as digits and as a word')] },
      { key: 'L3', title: 'Part 3 – Choose the right picture', skill: 'listening', pictures: 'options', listening: true, speakers: 'an adult and a child', words: 200,
        task: '5 very short dialogues. For each, a question with 3 options that describe simple pictures in words.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3, 'options describe pictures, e.g. "a red ball"')] },
      { key: 'L4', title: 'Part 4 – Listen and choose', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 160,
        task: 'An adult gives a child instructions about colouring things in a picture (e.g. "Colour the fish blue"). Questions ask what colour or which object.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3)] },
    ] },
    reading: { name: 'Reading & Writing', minutes: 20, parts: [
      { key: 'R1', title: 'Part 1 – Look and read', skill: 'reading', pictures: 'question', source: 'none',
        task: 'Simple statements about a picture of one object ("This is a guitar."). Each question has its own picture (image_prompt); about half the statements are wrong.', instructions: 'Look at the picture description and read. Is it right (Yes) or wrong (No)?', blocks: [tf(5, 'yn2')] },
      { key: 'R2', title: 'Part 2 – Read and answer', skill: 'reading', pictures: 'section', source: 'text', words: 60,
        task: 'Describe a simple scene (a living room, a beach) in 4–6 short sentences as the "picture". Statements about it.', instructions: 'Read about the picture and write Yes or No.', blocks: [tf(5, 'yn2')] },
      { key: 'R3', title: 'Part 3 – Spell the word', skill: 'reading', pictures: 'question', source: 'none',
        task: 'Each question has a picture of one thing (image_prompt) and its prompt is the jumbled letters, e.g. "m l o n e". Answer = the word (lemon).', instructions: 'Look at the letters and write the word.', blocks: [gap(5)] },
      { key: 'R4', title: 'Part 4 – Read and choose a word', skill: 'reading', source: 'gapped', words: 70, shared: 8,
        task: 'A short riddle-style text about an animal or thing with 5 gaps [[1]]–[[5]]. Shared list = 8 single words (3 extra).', instructions: 'Read the text. Choose the right word for each gap.', blocks: [match(5, 'prompt = empty (gap number)')] },
      { key: 'R5', title: 'Part 5 – Look and answer', skill: 'reading', pictures: 'section', source: 'text', words: 90,
        task: 'A very short picture story told in sentences ("Picture 1: …"). Questions with one-word answers.', instructions: 'Read the story and write one word.', blocks: [gap(5, 'one-word answers')] },
    ] },
  },
};
const MOVERS = {
  key: 'movers', name: 'A1 Movers', cefr: 'A1', audience: AUD.yl, group: 'Young Learners',
  papers: {
    listening: { name: 'Listening', minutes: 25, parts: [
      { key: 'L1', title: 'Part 1 – Who is who?', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 180, shared: 7, task: 'Two people talk about 5 people in a picture (describe the scene in one sentence in the instructions). Shared list = 7 descriptions, 2 extra.', instructions: 'Listen. Match each name to the right person. There are two extra people.', blocks: [match(5, 'prompt = name')] },
      { key: 'L2', title: 'Part 2 – Listen and write', skill: 'listening', listening: true, speakers: 'an adult and a child', words: 160, task: 'Conversation; questions are note lines ("Name of school: ____").', instructions: 'Listen and write a name, a number or a word.', blocks: [gap(5)] },
      { key: 'L3', title: 'Part 3 – Days and things', skill: 'listening', listening: true, speakers: 'an adult and a child', words: 200, shared: 7, task: 'Someone says what they did on each day of the week. Prompts are days; shared list = 7 activities (2 extra).', instructions: 'What did each person do? Listen and match.', blocks: [match(5)] },
      { key: 'L4', title: 'Part 4 – Choose the right answer', skill: 'listening', pictures: 'options', listening: true, speakers: 'adults and children', words: 220, task: '5 short dialogues, each with a question and 3 options.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3)] },
      { key: 'L5', title: 'Part 5 – Listen and choose', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 160, task: 'Instructions about colouring / drawing in a picture.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3)] },
    ] },
    reading: { name: 'Reading & Writing', minutes: 30, parts: [
      { key: 'R1', title: 'Part 1 – Read and choose the word', skill: 'reading', source: 'none', shared: 8, task: 'Definitions ("You can sleep in this.") matched to a list of 8 words (2 extra).', instructions: 'Read the sentence and choose the word it describes.', blocks: [match(6)] },
      { key: 'R2', title: 'Part 2 – Conversation', skill: 'reading', source: 'none', task: 'A conversation between two people; each prompt is what the first person says, options are replies.', instructions: 'Read the conversation and choose the best answer.', blocks: [mc(6, 3)] },
      { key: 'R3', title: 'Part 3 – Story gaps', skill: 'reading', source: 'gapped', words: 110, shared: 8, task: 'A short story with 5 gaps [[1]]–[[5]]; shared list of 8 words (3 extra).', instructions: 'Read the story and choose the right word for each gap.', blocks: [match(5)] },
      { key: 'R4', title: 'Part 4 – Choose the right words', skill: 'use', source: 'gapped', words: 100, task: 'A factual text for children with 5 gaps [[1]]–[[5]]; 3 options per gap (grammar).', instructions: 'Read the text and choose the right words.', blocks: [mc(5, 3, 'prompt = empty (gap number)')] },
      { key: 'R5', title: 'Part 5 – Complete the sentences', skill: 'reading', source: 'text', words: 180, task: 'A story; sentences with a gap to fill with 1–3 words from the story.', instructions: 'Read the story. Write 1, 2 or 3 words to complete each sentence.', blocks: [gap(7)] },
      { key: 'R6', title: 'Part 6 – Write about a picture', skill: 'writing', pictures: 'section', source: 'text', words: 50, task: 'Describe a picture in words. One writing task: write 3–4 sentences about the picture.', instructions: 'Read about the picture and write sentences.', blocks: [write(20, 40, 'sentences', 6)] },
    ] },
  },
};
const FLYERS = {
  key: 'flyers', name: 'A2 Flyers', cefr: 'A2', audience: AUD.yl, group: 'Young Learners',
  papers: {
    listening: { name: 'Listening', minutes: 25, parts: [
      { key: 'L1', title: 'Part 1 – Who is who?', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 200, shared: 7, task: 'Two people talk about 5 people at a party (describe it in the instructions). Shared list = 7 descriptions.', instructions: 'Listen and match the names to the people. There are two extra.', blocks: [match(5)] },
      { key: 'L2', title: 'Part 2 – Notes', skill: 'listening', listening: true, speakers: 'two people', words: 180, task: 'Information exchange; note-completion lines.', instructions: 'Listen and write a word or a number.', blocks: [gap(5)] },
      { key: 'L3', title: 'Part 3 – Matching', skill: 'listening', listening: true, speakers: 'an adult and a child', words: 220, shared: 8, task: 'Someone explains where/what each person got; shared list = 8 items (3 extra).', instructions: 'Listen and match.', blocks: [match(5)] },
      { key: 'L4', title: 'Part 4 – Choose the answer', skill: 'listening', pictures: 'options', listening: true, speakers: 'adults and children', words: 240, task: '5 short dialogues, 3 options each.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3)] },
      { key: 'L5', title: 'Part 5 – Listen and choose', skill: 'listening', pictures: 'section', listening: true, speakers: 'an adult and a child', words: 160, task: 'Colour / write / draw instructions about a picture.', instructions: 'Listen and choose the right answer.', blocks: [mc(5, 3)] },
    ] },
    reading: { name: 'Reading & Writing', minutes: 40, parts: [
      { key: 'R1', title: 'Part 1 – Definitions', skill: 'reading', source: 'none', shared: 15, task: 'Definitions matched to 15 words (5 extra).', instructions: 'Read the description and choose the word.', blocks: [match(10)] },
      { key: 'R2', title: 'Part 2 – Conversation', skill: 'reading', source: 'none', task: 'Prompts are lines from one person; options are replies.', instructions: 'Choose the best answer.', blocks: [mc(5, 4)] },
      { key: 'R3', title: 'Part 3 – Story gaps', skill: 'reading', source: 'gapped', words: 140, shared: 8, task: 'Story with 5 gaps; 8 words (3 extra).', instructions: 'Read the story and choose the right word.', blocks: [match(5)] },
      { key: 'R4', title: 'Part 4 – Grammar', skill: 'use', source: 'gapped', words: 120, task: 'Factual text with 5 gaps, 3 options each.', instructions: 'Read the text and choose the right words.', blocks: [mc(5, 3)] },
      { key: 'R5', title: 'Part 5 – Story', skill: 'reading', source: 'text', words: 220, task: 'A story; complete sentences using 1–4 words.', instructions: 'Read the story. Use 1, 2, 3 or 4 words to complete the sentences.', blocks: [gap(7)] },
      { key: 'R6', title: 'Part 6 – Diary gaps', skill: 'use', source: 'gapped', words: 90, task: 'A diary entry with 5 gaps, one word each (grammar words).', instructions: 'Read the diary and write one word in each gap.', blocks: [gap(5)] },
      { key: 'R7', title: 'Part 7 – Write a story', skill: 'writing', pictures: 'section', source: 'text', words: 60, task: 'Describe three pictures (a short story) in words; the student writes the story.', instructions: 'Look at the three picture descriptions and write the story.', blocks: [write(20, 60, 'story', 6)] },
    ] },
  },
};

// ---------- Cambridge English: A2 Key, B1 Preliminary ----------
const KEY = {
  key: 'a2key', name: 'A2 Key', cefr: 'A2', audience: AUD.teen, group: 'Cambridge English',
  papers: {
    reading: { name: 'Reading & Writing', minutes: 60, parts: [
      { key: 'R1', title: 'Part 1 – Short texts', skill: 'reading', source: 'short', words: 150, task: '6 short real-world texts (notices, messages, labels) — put each text in its question prompt, then ask what it says.', instructions: 'For each question, choose the correct answer.', blocks: [mc(6, 3, 'prompt = the short text, then the question')] },
      { key: 'R2', title: 'Part 2 – Three texts', skill: 'reading', source: 'sections', words: 300, shared: 3, task: 'Three short texts by three people (A, B, C) on the same topic. Questions "Who …?" Shared list = the 3 names.', instructions: 'For each question, choose the correct person.', blocks: [match(7)] },
      { key: 'R3', title: 'Part 3 – Long text', skill: 'reading', source: 'text', words: 280, task: 'Magazine article or story.', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 3)] },
      { key: 'R4', title: 'Part 4 – Multiple-choice cloze', skill: 'use', source: 'gapped', words: 160, task: 'Factual text with 6 gaps testing vocabulary.', instructions: 'For each question, choose the correct answer.', blocks: [mc(6, 3, 'prompt = empty')] },
      { key: 'R5', title: 'Part 5 – Open cloze', skill: 'use', source: 'gapped', words: 120, task: 'Email or message with 6 gaps for grammar words.', instructions: 'Write ONE word for each gap.', blocks: [gap(6)] },
      { key: 'R6', title: 'Part 6 – Short message', skill: 'writing', source: 'none', task: 'A short email / message task with 3 points to include.', instructions: 'Write 25 words or more.', blocks: [write(25, 45, 'email', 15)] },
      { key: 'R7', title: 'Part 7 – Picture story', skill: 'writing', pictures: 'section', source: 'text', words: 60, task: 'A 3-picture story: the picture (image_prompt) is a comic strip with 3 panels; also describe the 3 pictures briefly in the passage. The student writes the story.', instructions: 'Look at the three picture descriptions. Write the story. Write 35 words or more.', blocks: [write(35, 60, 'story', 15)] },
    ] },
    listening: { name: 'Listening', minutes: 35, parts: [
      { key: 'L1', title: 'Part 1', skill: 'listening', pictures: 'options', listening: true, speakers: 'two people per dialogue', words: 400, task: '5 short dialogues; each question has 3 options (originally pictures — describe in words).', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 3)] },
      { key: 'L2', title: 'Part 2', skill: 'listening', listening: true, speakers: 'one speaker', words: 250, task: 'A monologue giving information; note-completion lines.', instructions: 'For each question, write the correct answer. Write one word or a number or a date or a time.', blocks: [gap(5)] },
      { key: 'L3', title: 'Part 3', skill: 'listening', listening: true, speakers: 'two friends', words: 320, task: 'A longer conversation.', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 3)] },
      { key: 'L4', title: 'Part 4', skill: 'listening', listening: true, speakers: 'various', words: 400, task: '5 short monologues/dialogues, gist questions.', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 3)] },
      { key: 'L5', title: 'Part 5', skill: 'listening', listening: true, speakers: 'two people', words: 300, shared: 8, task: 'Conversation; match 5 people/days to 8 options (3 extra).', instructions: 'For each question, choose the correct answer.', blocks: [match(5)] },
    ] },
  },
};
const PET = {
  key: 'b1pet', name: 'B1 Preliminary', cefr: 'B1', audience: AUD.teen, group: 'Cambridge English',
  papers: {
    reading: { name: 'Reading', minutes: 45, parts: [
      { key: 'R1', title: 'Part 1 – Short texts', skill: 'reading', source: 'short', words: 200, task: '5 short real-world texts (put each text in its prompt) with a question about the main message.', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 3)] },
      { key: 'R2', title: 'Part 2 – Matching', skill: 'reading', source: 'sections', words: 450, shared: 8, task: '5 short descriptions of people (prompts) and 8 texts A–H (e.g. books, courses, places). Shared list = the 8 titles.', instructions: 'Choose the most suitable text for each person.', blocks: [match(5, 'prompt = a 2–3 sentence description of the person and what they want')] },
      { key: 'R3', title: 'Part 3 – Long text', skill: 'reading', source: 'text', words: 450, task: 'Article or personal account; attitude/opinion/detail questions.', instructions: 'For each question, choose the correct answer.', blocks: [mc(5, 4)] },
      { key: 'R4', title: 'Part 4 – Gapped text', skill: 'reading', source: 'gapped', words: 450, shared: 8, task: 'Text with 5 sentences removed [[1]]–[[5]]; shared list = the 5 sentences + 3 extra.', instructions: 'Five sentences have been removed. Choose the correct sentence for each gap. There are three extra sentences.', blocks: [match(5)] },
      { key: 'R5', title: 'Part 5 – Multiple-choice cloze', skill: 'use', source: 'gapped', words: 180, task: 'Text with 6 gaps (vocabulary: collocations, phrasal verbs).', instructions: 'For each question, choose the correct answer.', blocks: [mc(6, 4, 'prompt = empty')] },
      { key: 'R6', title: 'Part 6 – Open cloze', skill: 'use', source: 'gapped', words: 150, task: 'Text with 6 gaps for one word (grammar).', instructions: 'For each question, write the correct answer. Write ONE word for each gap.', blocks: [gap(6)] },
    ] },
    writing: { name: 'Writing', minutes: 45, parts: [
      { key: 'W1', title: 'Part 1 – Email', skill: 'writing', source: 'text', words: 90, task: 'An email received with 4 handwritten notes to respond to (write them as "Note: …").', instructions: 'Read the email and the notes. Write your email in about 100 words.', blocks: [write(90, 120, 'email', 20)] },
      { key: 'W2', title: 'Part 2 – Article or story', skill: 'writing', source: 'none', task: 'Either an article for a magazine (with questions to answer) or a story starting with a given sentence. Create ONE task.', instructions: 'Write your answer in about 100 words.', blocks: [write(90, 120, 'article or story', 20)] },
    ] },
    listening: { name: 'Listening', minutes: 36, parts: [
      { key: 'L1', title: 'Part 1', skill: 'listening', pictures: 'options', listening: true, speakers: 'various', words: 600, task: '7 short recordings; 3 options each (originally pictures — describe in words).', instructions: 'For each question, choose the correct answer.', blocks: [mc(7, 3)] },
      { key: 'L2', title: 'Part 2', skill: 'listening', listening: true, speakers: 'two friends per dialogue', words: 600, task: '6 short dialogues about everyday topics; feelings and opinions.', instructions: 'For each question, choose the correct answer.', blocks: [mc(6, 3)] },
      { key: 'L3', title: 'Part 3', skill: 'listening', listening: true, speakers: 'one speaker', words: 380, task: 'A monologue (radio, announcement); notes with gaps.', instructions: 'For each question, write the missing information. Write one or two words or a number or a date or a time.', blocks: [gap(6)] },
      { key: 'L4', title: 'Part 4', skill: 'listening', listening: true, speakers: 'an interviewer and a guest', words: 600, task: 'A radio interview.', instructions: 'For each question, choose the correct answer.', blocks: [mc(6, 3)] },
    ] },
  },
};

// ---------- B2 First, C1 Advanced, C2 Proficiency ----------
const UOE = (lvl) => ({
  mcCloze: { key: 'R1', title: 'Part 1 – Multiple-choice cloze', skill: 'use', source: 'gapped', words: lvl === 'b2' ? 200 : 230, task: 'Text with 8 gaps [[1]]–[[8]] testing vocabulary: collocations, fixed phrases, phrasal verbs, shades of meaning.', instructions: 'Read the text and decide which answer (A, B, C or D) best fits each gap.', blocks: [mc(8, 4, 'prompt = empty')] },
  openCloze: { key: 'R2', title: 'Part 2 – Open cloze', skill: 'use', source: 'gapped', words: 200, task: 'Text with 8 gaps testing grammar and structure words.', instructions: 'Read the text and think of the word which best fits each gap. Use only ONE word in each gap.', blocks: [gap(8, 'give every acceptable alternative')] },
  wordForm: { key: 'R3', title: 'Part 3 – Word formation', skill: 'use', source: 'gapped', words: 200, task: 'Text with 8 gaps; at the end of each line containing a gap the stem word is given in CAPITALS — put the stem in each question prompt instead, e.g. "COMPARE".', instructions: 'Use the word given in capitals to form a word that fits in the gap.', blocks: [gap(8, 'prompt = the stem word in CAPITALS')] },
  kwt: (n) => ({ key: 'R4', title: 'Part 4 – Key word transformation', skill: 'use', source: 'none', task: `${n} key word transformations. Prompt format exactly: first sentence, a new line with the KEY WORD in capitals, a new line with the second sentence containing ____ for the missing part. Answer = 2–5 words (${lvl === 'c2' ? '3–8' : '2–5'} including the key word); list every acceptable version.`, instructions: 'Complete the second sentence so that it has a similar meaning to the first sentence, using the word given. Do not change the word given.', blocks: [gap(n, 'answers must include the key word', 2)] }),
});
const FCE = {
  key: 'b2first', name: 'B2 First', cefr: 'B2', audience: AUD.teen, group: 'Cambridge English',
  papers: {
    reading: { name: 'Reading & Use of English', minutes: 75, parts: [
      UOE('b2').mcCloze, UOE('b2').openCloze, UOE('b2').wordForm, UOE('b2').kwt(6),
      { key: 'R5', title: 'Part 5 – Multiple choice', skill: 'reading', source: 'text', words: 650, task: 'A long article or fiction extract; detail, opinion, attitude, inference, vocabulary-in-context questions.', instructions: 'Read the text and choose the answer (A, B, C or D) which you think fits best according to the text.', blocks: [mc(6, 4)] },
      { key: 'R6', title: 'Part 6 – Gapped text', skill: 'reading', source: 'gapped', words: 650, shared: 7, task: 'Text with 6 sentences removed [[1]]–[[6]]; shared list = the 6 sentences + 1 extra, in mixed order.', instructions: 'Six sentences have been removed from the text. Choose the sentence which fits each gap. There is one extra sentence which you do not need.', blocks: [match(6)] },
      { key: 'R7', title: 'Part 7 – Multiple matching', skill: 'reading', source: 'sections', words: 650, shared: 4, task: 'One text in 4 sections A–D (e.g. four people talking about a job). Shared list = 4 section labels. Questions: "Which person …?" statements.', instructions: 'For each question, choose from the sections (A–D). The sections may be chosen more than once.', blocks: [match(10)] },
    ] },
    writing: { name: 'Writing', minutes: 80, parts: [
      { key: 'W1', title: 'Part 1 – Essay', skill: 'writing', source: 'none', task: 'Essay question after a class discussion with two given notes plus "your own idea".', instructions: 'You must answer this question. Write your answer in 140–190 words in an appropriate style.', blocks: [write(140, 190, 'essay')] },
      { key: 'W2', title: 'Part 2 – Article, email, letter, report or review', skill: 'writing', source: 'none', task: 'ONE task of the type chosen (article, informal email/letter, formal letter, report or review) with a clear context and reader.', instructions: 'Write your answer in 140–190 words in an appropriate style.', blocks: [write(140, 190, 'article / email / letter / report / review')] },
    ] },
    listening: { name: 'Listening', minutes: 40, parts: [
      { key: 'L1', title: 'Part 1 – Short extracts', skill: 'listening', listening: true, speakers: 'one or two speakers per extract', words: 900, task: '8 unrelated short extracts; each question starts with a one-line situation.', instructions: 'You will hear people talking in eight different situations. For questions 1–8, choose the best answer (A, B or C).', blocks: [mc(8, 3)] },
      { key: 'L2', title: 'Part 2 – Sentence completion', skill: 'listening', listening: true, speakers: 'one speaker', words: 550, task: 'A monologue (talk, radio). 10 sentences with a gap; answers are words heard in the recording.', instructions: 'Complete the sentences with a word or short phrase.', blocks: [gap(10)] },
      { key: 'L3', title: 'Part 3 – Multiple matching', skill: 'listening', listening: true, speakers: 'five different speakers (Speaker 1–5)', words: 700, shared: 8, task: '5 short monologues on one theme; shared list = 8 statements (3 extra). Prompts = "Speaker 1" … "Speaker 5".', instructions: 'You will hear five short extracts. Choose from the list (A–H) what each speaker says. Use the letters only once. There are three extra letters.', blocks: [match(5)] },
      { key: 'L4', title: 'Part 4 – Multiple choice', skill: 'listening', listening: true, speakers: 'an interviewer and a guest', words: 750, task: 'A longer interview.', instructions: 'You will hear an interview. Choose the best answer (A, B or C).', blocks: [mc(7, 3)] },
    ] },
  },
};
const CAE = {
  key: 'c1advanced', name: 'C1 Advanced', cefr: 'C1', audience: AUD.adult, group: 'Cambridge English',
  papers: {
    reading: { name: 'Reading & Use of English', minutes: 90, parts: [
      UOE('c1').mcCloze, UOE('c1').openCloze, UOE('c1').wordForm, UOE('c1').kwt(6),
      { key: 'R5', title: 'Part 5 – Multiple choice', skill: 'reading', source: 'text', words: 750, task: 'Long text; detail, opinion, tone, purpose, implication.', instructions: 'Read the text and choose the answer (A, B, C or D) which fits best according to the text.', blocks: [mc(6, 4)] },
      { key: 'R6', title: 'Part 6 – Cross-text multiple matching', skill: 'reading', source: 'sections', words: 700, shared: 4, task: 'Four short texts A–D by four writers giving opinions on one topic. Questions ask which writer shares / differs from another\'s view.', instructions: 'Read the four extracts. For each question, choose from the extracts A–D. The extracts may be chosen more than once.', blocks: [match(4)] },
      { key: 'R7', title: 'Part 7 – Gapped text', skill: 'reading', source: 'gapped', words: 800, shared: 7, task: 'Text with 6 paragraphs removed [[1]]–[[6]]; shared list = 6 paragraphs + 1 extra.', instructions: 'Six paragraphs have been removed. Choose the paragraph which fits each gap. There is one extra paragraph.', blocks: [match(6)] },
      { key: 'R8', title: 'Part 8 – Multiple matching', skill: 'reading', source: 'sections', words: 700, shared: 5, task: 'Text in sections A–E; 10 statements "In which section …?"', instructions: 'For each question, choose from the sections (A–E). The sections may be chosen more than once.', blocks: [match(10)] },
    ] },
    writing: { name: 'Writing', minutes: 90, parts: [
      { key: 'W1', title: 'Part 1 – Essay', skill: 'writing', source: 'text', words: 120, task: 'Seminar notes listing three points and three opinions; the student discusses two of the points.', instructions: 'You must answer this question. Write your answer in 220–260 words in an appropriate style.', blocks: [write(220, 260, 'essay')] },
      { key: 'W2', title: 'Part 2 – Email/letter, proposal, report or review', skill: 'writing', source: 'none', task: 'ONE task (email/letter, proposal, report or review) with a clear purpose and reader.', instructions: 'Write your answer in 220–260 words in an appropriate style.', blocks: [write(220, 260, 'email / letter / proposal / report / review')] },
    ] },
    listening: { name: 'Listening', minutes: 40, parts: [
      { key: 'L1', title: 'Part 1 – Three extracts', skill: 'listening', listening: true, speakers: 'two speakers per extract', words: 800, task: '3 unrelated conversations, 2 questions each (Extract One: Q1–2 etc.).', instructions: 'You will hear three different extracts. For each question, choose the answer (A, B or C) which fits best.', blocks: [mc(6, 3)] },
      { key: 'L2', title: 'Part 2 – Sentence completion', skill: 'listening', listening: true, speakers: 'one speaker', words: 650, task: 'A talk; 8 sentences with gaps.', instructions: 'Complete the sentences with a word or short phrase.', blocks: [gap(8)] },
      { key: 'L3', title: 'Part 3 – Interview', skill: 'listening', listening: true, speakers: 'an interviewer and one or two guests', words: 850, task: 'Discussion / interview; attitude and opinion.', instructions: 'Choose the answer (A, B, C or D) which fits best according to what you hear.', blocks: [mc(6, 4)] },
      { key: 'L4', title: 'Part 4 – Multiple matching', skill: 'listening', listening: true, speakers: 'five different speakers', words: 750, shared: 8, task: '5 speakers on one theme. Task: what each speaker says about one aspect (8 options). Prompts = "Speaker 1" … "Speaker 5". (Real exam has two tasks; here one.)', instructions: 'You will hear five short extracts. Choose from the list (A–H). There are three extra letters.', blocks: [match(5)] },
    ] },
  },
};
const CPE = {
  key: 'c2proficiency', name: 'C2 Proficiency', cefr: 'C2', audience: AUD.adult, group: 'Cambridge English',
  papers: {
    reading: { name: 'Reading & Use of English', minutes: 90, parts: [
      UOE('c2').mcCloze, UOE('c2').openCloze, UOE('c2').wordForm, UOE('c2').kwt(6),
      { key: 'R5', title: 'Part 5 – Multiple choice', skill: 'reading', source: 'text', words: 850, task: 'Long literary or journalistic text.', instructions: 'Read the text and choose the answer (A, B, C or D) which fits best.', blocks: [mc(6, 4)] },
      { key: 'R6', title: 'Part 6 – Gapped text', skill: 'reading', source: 'gapped', words: 900, shared: 8, task: 'Text with 7 paragraphs removed; shared list = 7 paragraphs + 1 extra.', instructions: 'Seven paragraphs have been removed. Choose the paragraph which fits each gap. There is one extra paragraph.', blocks: [match(7)] },
      { key: 'R7', title: 'Part 7 – Multiple matching', skill: 'reading', source: 'sections', words: 800, shared: 5, task: 'Text in sections A–E; 10 statements.', instructions: 'For each question, choose from the sections (A–E). The sections may be chosen more than once.', blocks: [match(10)] },
    ] },
    writing: { name: 'Writing', minutes: 90, parts: [
      { key: 'W1', title: 'Part 1 – Essay (summary of two texts)', skill: 'writing', source: 'text', words: 240, task: 'Two short texts (~100 words each) with different views on one topic; student summarises and evaluates both.', instructions: 'Read the two texts. Write an essay summarising and evaluating the key points from both texts. Use your own words. Write 240–280 words.', blocks: [write(240, 280, 'essay')] },
      { key: 'W2', title: 'Part 2 – Article, letter, report or review', skill: 'writing', source: 'none', task: 'ONE task (article, letter, report or review).', instructions: 'Write your answer in 280–320 words in an appropriate style.', blocks: [write(280, 320, 'article / letter / report / review')] },
    ] },
    listening: { name: 'Listening', minutes: 40, parts: [
      { key: 'L1', title: 'Part 1 – Three extracts', skill: 'listening', listening: true, speakers: 'one or two speakers per extract', words: 800, task: '3 extracts, 2 questions each.', instructions: 'Choose the answer (A, B or C) which fits best according to what you hear.', blocks: [mc(6, 3)] },
      { key: 'L2', title: 'Part 2 – Sentence completion', skill: 'listening', listening: true, speakers: 'one speaker', words: 700, task: 'A talk; 9 sentences with gaps.', instructions: 'Complete the sentences with a word or short phrase.', blocks: [gap(9)] },
      { key: 'L3', title: 'Part 3 – Multiple choice', skill: 'listening', listening: true, speakers: 'an interviewer and a guest', words: 850, task: 'Interview or discussion.', instructions: 'Choose the answer (A, B, C or D) which fits best.', blocks: [mc(5, 4)] },
      { key: 'L4', title: 'Part 4 – Multiple matching', skill: 'listening', listening: true, speakers: 'five different speakers', words: 750, shared: 8, task: '5 speakers; one matching task (real exam: two).', instructions: 'Choose from the list (A–H) what each speaker says. There are three extra letters.', blocks: [match(5)] },
    ] },
  },
};

// ---------- IELTS ----------
const IELTS_LISTENING = { name: 'Listening', minutes: 30, parts: [
  { key: 'L1', title: 'Part 1 – Conversation (everyday)', skill: 'listening', listening: true, speakers: 'two people (e.g. a caller and an assistant)', words: 650, task: 'Everyday social conversation, e.g. booking or enquiry. Form / note completion with names, numbers, dates.', instructions: 'Complete the notes. Write ONE WORD AND/OR A NUMBER for each answer.', blocks: [gap(10)] },
  { key: 'L2', title: 'Part 2 – Monologue (everyday)', skill: 'listening', listening: true, speakers: 'one speaker', words: 700, shared: 7, task: 'A talk about local facilities or an event. Questions 11–15 multiple choice; 16–20 matching places/features to a shared list of 7 options.', instructions: 'Questions 11–15: choose the correct letter. Questions 16–20: choose the correct option from the list.', blocks: [mc(5, 3), match(5)] },
  { key: 'L3', title: 'Part 3 – Discussion (study)', skill: 'listening', listening: true, speakers: 'two students (and a tutor)', words: 750, task: 'Students discussing an assignment. 5 multiple choice + 5 sentence completion.', instructions: 'Choose the correct letter, then complete the sentences. Write NO MORE THAN TWO WORDS.', blocks: [mc(5, 3), gap(5)] },
  { key: 'L4', title: 'Part 4 – Lecture', skill: 'listening', listening: true, speakers: 'one lecturer', words: 800, task: 'Academic lecture; note completion.', instructions: 'Complete the notes. Write ONE WORD ONLY for each answer.', blocks: [gap(10)] },
] };
const IELTS_AC = {
  key: 'ielts_ac', name: 'IELTS Academic', cefr: 'B1–C2', audience: AUD.adult, group: 'IELTS',
  papers: {
    listening: IELTS_LISTENING,
    reading: { name: 'Reading', minutes: 60, parts: [
      { key: 'R1', title: 'Passage 1', skill: 'reading', source: 'sections', words: 850, shared: 9, task: 'Academic passage in paragraphs A–G. Q1–6 matching headings (shared list = 9 headings, i–ix written as text); Q7–13 True/False/Not given.', instructions: 'Questions 1–6: choose the correct heading for each paragraph. Questions 7–13: TRUE, FALSE or NOT GIVEN?', blocks: [match(6, 'prompt = "Paragraph A" etc.'), tf(7, 'tf')] },
      { key: 'R2', title: 'Passage 2', skill: 'reading', source: 'text', words: 900, task: 'Academic passage. Q14–18 multiple choice (4 options); Q19–26 summary/sentence completion with words from the passage.', instructions: 'Choose the correct letter, then complete the summary using NO MORE THAN TWO WORDS from the passage.', blocks: [mc(5, 4), gap(8)] },
      { key: 'R3', title: 'Passage 3', skill: 'reading', source: 'text', words: 950, task: 'Argumentative academic passage. Q27–32 Yes/No/Not given (writer\'s views); Q33–36 multiple choice; Q37–40 sentence completion.', instructions: 'Do the statements agree with the views of the writer? YES, NO or NOT GIVEN. Then answer the remaining questions.', blocks: [tf(6, 'yn'), mc(4, 4), gap(4)] },
    ] },
    writing: { name: 'Writing', minutes: 60, parts: [
      { key: 'W1', title: 'Task 1 – Describe data', skill: 'writing', source: 'text', words: 150, task: 'Give the chart data as a clear text table (e.g. "Year | A | B"). The student summarises the main features.', instructions: 'Summarise the information by selecting and reporting the main features, and make comparisons where relevant. Write at least 150 words. (About 20 minutes.)', blocks: [write(150, 200, 'report on data', 15)] },
      { key: 'W2', title: 'Task 2 – Essay', skill: 'writing', source: 'none', task: 'Opinion / discussion / problem-solution essay question.', instructions: 'Write at least 250 words. Give reasons for your answer and include relevant examples. (About 40 minutes.)', blocks: [write(250, 320, 'essay', 30)] },
    ] },
  },
};
const IELTS_GT = {
  key: 'ielts_gt', name: 'IELTS General Training', cefr: 'B1–C2', audience: AUD.adult, group: 'IELTS',
  papers: {
    listening: IELTS_LISTENING,
    reading: { name: 'Reading', minutes: 60, parts: [
      { key: 'R1', title: 'Section 1 – Everyday texts', skill: 'reading', source: 'sections', words: 600, shared: 5, task: 'Several short everyday texts A–E (adverts, notices). Q1–6 matching information to texts; Q7–14 True/False/Not given.', instructions: 'Which text mentions…? Then TRUE, FALSE or NOT GIVEN?', blocks: [match(6), tf(8, 'tf')] },
      { key: 'R2', title: 'Section 2 – Work texts', skill: 'reading', source: 'text', words: 700, task: 'Workplace text (staff guide, job info). Sentence / note completion.', instructions: 'Complete the notes. Write NO MORE THAN TWO WORDS from the text.', blocks: [gap(13)] },
      { key: 'R3', title: 'Section 3 – Long text', skill: 'reading', source: 'sections', words: 900, shared: 9, task: 'General-interest passage in paragraphs; headings matching + multiple choice + completion.', instructions: 'Answer the questions.', blocks: [match(5), mc(4, 4), gap(4)] },
    ] },
    writing: { name: 'Writing', minutes: 60, parts: [
      { key: 'W1', title: 'Task 1 – Letter', skill: 'writing', source: 'none', task: 'A situation and three bullet points for a letter (formal, semi-formal or informal).', instructions: 'Write at least 150 words. Begin your letter appropriately. (About 20 minutes.)', blocks: [write(150, 200, 'letter', 15)] },
      { key: 'W2', title: 'Task 2 – Essay', skill: 'writing', source: 'none', task: 'Essay question on a general topic.', instructions: 'Write at least 250 words. (About 40 minutes.)', blocks: [write(250, 320, 'essay', 30)] },
    ] },
  },
};

const LEVELS = [STARTERS, MOVERS, FLYERS, KEY, PET, FCE, CAE, CPE, IELTS_AC, IELTS_GT];
const byKey = (k) => LEVELS.find(l => l.key === k) || null;
const partCount = (p) => p.blocks.reduce((a, b) => a + b.count, 0);

module.exports = { LEVELS, byKey, partCount };
