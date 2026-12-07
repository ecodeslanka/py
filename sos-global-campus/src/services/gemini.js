/**
 * Small Gemini API client (REST, no SDK) — text/JSON generation, model list, speech (TTS) → MP3.
 * Model names change often, so they are chosen in Settings → AI (with "Load models").
 */
const settings = require('./settings');

const BASE = () => (process.env.GEMINI_BASE_URL || 'https://generativelanguage.googleapis.com').replace(/\/$/, '');
const VOICES = ['Kore', 'Puck', 'Charon', 'Aoede', 'Fenrir', 'Leda', 'Orus', 'Zephyr', 'Callirrhoe', 'Autonoe', 'Enceladus', 'Iapetus', 'Umbriel', 'Algieba', 'Despina', 'Erinome', 'Algenib', 'Rasalgethi', 'Laomedeia', 'Achernar', 'Alnilam', 'Schedar', 'Gacrux', 'Pulcherrima', 'Achird', 'Zubenelgenubi', 'Vindemiatrix', 'Sadachbia', 'Sadaltager', 'Sulafat'];

async function cfg() {
  const S = await settings.all();
  if (!S.gemini_api_key) throw new Error('Add your Gemini API key in Settings → AI (Gemini)');
  return S;
}

async function call(path, body, { timeoutMs = 180000, method = 'POST' } = {}) {
  const S = await cfg();
  const ctl = new AbortController(); const t = setTimeout(() => ctl.abort(), timeoutMs);
  try {
    const r = await fetch(`${BASE()}/v1beta/${path}`, { method, signal: ctl.signal, headers: { 'Content-Type': 'application/json', 'x-goog-api-key': S.gemini_api_key }, body: body ? JSON.stringify(body) : undefined });
    const text = await r.text();
    let j = null; try { j = JSON.parse(text); } catch {}
    if (!r.ok) {
      const msg = (j && j.error && j.error.message) || text.slice(0, 300) || r.statusText;
      const e = new Error(`Gemini ${r.status}: ${msg}`); e.status = r.status; throw e;
    }
    return j;
  } catch (e) {
    if (e.name === 'AbortError') throw new Error('Gemini did not answer in time — try again');
    throw e;
  } finally { clearTimeout(t); }
}
const sleep = (ms) => new Promise(r => setTimeout(r, ms));
async function withRetry(fn, tries = 3) {
  let last;
  for (let i = 0; i < tries; i++) {
    try { return await fn(i); } catch (e) {
      last = e;
      if (e.status && ![429, 500, 502, 503, 504].includes(e.status) && !e.retry) throw e;
      await sleep(2000 * (i + 1) * (e.status === 429 ? 3 : 1));
    }
  }
  throw last;
}

function textOf(j) {
  const c = j && j.candidates && j.candidates[0];
  if (!c) throw new Error('Gemini returned no answer' + (j && j.promptFeedback && j.promptFeedback.blockReason ? ' (blocked: ' + j.promptFeedback.blockReason + ')' : ''));
  const parts = (c.content && c.content.parts) || [];
  const t = parts.filter(p => !p.thought && typeof p.text === 'string').map(p => p.text).join('');
  if (!t) throw new Error('Gemini returned an empty answer (' + (c.finishReason || 'unknown') + ')');
  return { text: t, finish: c.finishReason };
}
function parseJson(t) {
  let s = String(t).trim().replace(/^```(?:json)?\s*/i, '').replace(/```\s*$/, '').trim();
  try { return JSON.parse(s); } catch {}
  const a = s.indexOf('{'), b = s.lastIndexOf('}');
  if (a >= 0 && b > a) { try { return JSON.parse(s.slice(a, b + 1)); } catch {} }
  const e = new Error('Gemini answer was not valid JSON'); e.retry = true; throw e;
}

/** Generate JSON from a prompt */
async function json(prompt, { temperature, model, maxTokens = 32768, fast = false } = {}) {
  const S = await cfg();
  const m = model || S.gemini_model || 'gemini-flash-latest';
  return withRetry(async () => {
    const gc = { responseMimeType: 'application/json', temperature: temperature != null ? temperature : Number(S.ai_temperature || 0.9), maxOutputTokens: maxTokens };
    const req = (cfgx) => call(`models/${encodeURIComponent(m)}:generateContent`, { contents: [{ role: 'user', parts: [{ text: prompt }] }], generationConfig: cfgx });
    let j;
    if (fast) { // no "thinking" = much quicker replies (falls back if the model does not accept it)
      try { j = await req({ ...gc, thinkingConfig: { thinkingBudget: 0 } }); } catch (e) { if (e.status === 400) j = await req(gc); else throw e; }
    } else j = await req(gc);
    const { text, finish } = textOf(j);
    if (finish === 'MAX_TOKENS') { const e = new Error('Answer was too long and got cut off'); e.retry = true; throw e; }
    return parseJson(text);
  });
}

async function listModels() {
  const out = [];
  let token = '';
  for (let i = 0; i < 5; i++) {
    const j = await call(`models?pageSize=200${token ? '&pageToken=' + encodeURIComponent(token) : ''}`, null, { method: 'GET', timeoutMs: 30000 });
    for (const m of j.models || []) if ((m.supportedGenerationMethods || []).includes('generateContent')) out.push({ name: String(m.name).replace(/^models\//, ''), label: m.displayName || m.name });
    if (!j.nextPageToken) break; token = j.nextPageToken;
  }
  return { text: out.filter(m => !/tts|image|embedding|aqa|live|audio|veo|imagen/i.test(m.name)), tts: out.filter(m => /tts/i.test(m.name)), images: out.filter(m => /image/i.test(m.name) && !/imagen/i.test(m.name)) };
}

// ---------- Speech ----------
function pcmFromInline(b64, mime) {
  let buf = Buffer.from(b64, 'base64');
  if (buf.slice(0, 4).toString() === 'RIFF') { // WAV -> find "data" chunk
    let o = 12;
    while (o + 8 <= buf.length) { const id = buf.slice(o, o + 4).toString(); const len = buf.readUInt32LE(o + 4); if (id === 'data') return { pcm: buf.slice(o + 8, o + 8 + len), rate: buf.readUInt32LE(24) }; o += 8 + len; }
  }
  const m = /rate=(\d+)/.exec(mime || '');
  return { pcm: buf, rate: m ? Number(m[1]) : 24000 };
}

/** One TTS call. turns = [{ speaker, text }], at most 2 distinct speakers. Returns { pcm, rate } */
async function speakChunk(turns, voiceMap, style) {
  const S = await cfg();
  const model = S.gemini_tts_model || 'gemini-3.1-flash-tts-preview';
  const speakers = [...new Set(turns.map(t => t.speaker))];
  const script = turns.map(t => (speakers.length > 1 ? `${t.speaker}: ` : '') + t.text).join('\n');
  const prompt = `${style || 'Read this exam listening recording naturally, at a clear, moderate pace, like a professional recording.'}\n\n${script}`;
  const classic = speakers.length > 1
    ? { multiSpeakerVoiceConfig: { speakerVoiceConfigs: speakers.map(s => ({ speaker: s, voiceConfig: { prebuiltVoiceConfig: { voiceName: voiceMap[s] } } })) } }
    : { voiceConfig: { prebuiltVoiceConfig: { voiceName: voiceMap[speakers[0]] } } };
  const modern = speakers.length > 1
    ? { multiSpeakerVoiceConfig: { speakerVoiceConfigs: speakers.map(s => ({ speaker: s, voiceConfig: { voice: voiceMap[s] } })) } }
    : { voiceConfig: { voice: voiceMap[speakers[0]] } };
  const body = (sc) => ({ contents: [{ role: 'user', parts: [{ text: prompt }] }], generationConfig: { responseModalities: ['AUDIO'], speechConfig: sc } });
  return withRetry(async () => {
    let j;
    try { j = await call(`models/${encodeURIComponent(model)}:generateContent`, body(classic), { timeoutMs: 240000 }); }
    catch (e) { if (e.status === 400) j = await call(`models/${encodeURIComponent(model)}:generateContent`, body(modern), { timeoutMs: 240000 }); else throw e; }
    const parts = (j.candidates && j.candidates[0] && j.candidates[0].content && j.candidates[0].content.parts) || [];
    const audio = parts.find(p => p.inlineData && p.inlineData.data) || parts.find(p => p.inline_data && p.inline_data.data);
    if (!audio) throw Object.assign(new Error('No audio in Gemini answer'), { retry: true });
    const d = audio.inlineData || audio.inline_data;
    return pcmFromInline(d.data, d.mimeType || d.mime_type);
  });
}

/** Pick voices for speakers: narrator voice, then alternating A / B voices (male/female-ish) */
function voicesFor(speakers, S) {
  const narrator = S.gemini_voice_narrator || 'Charon';
  const pool = [S.gemini_voice_a || 'Kore', S.gemini_voice_b || 'Puck', 'Aoede', 'Orus', 'Leda', 'Fenrir', 'Zephyr', 'Iapetus'];
  const map = {}; let i = 0;
  for (const s of speakers) {
    if (/narrat|announcer|presenter|examiner|instruction/i.test(s)) { map[s] = narrator; continue; }
    if (/\b(woman|girl|mother|mum|grandma|mrs|ms|miss|female|she)\b/i.test(s)) { map[s] = [S.gemini_voice_a || 'Kore', 'Aoede', 'Leda'][i++ % 3]; continue; }
    if (/\b(man|boy|father|dad|grandpa|mr|male|he)\b/i.test(s)) { map[s] = [S.gemini_voice_b || 'Puck', 'Orus', 'Fenrir'][i++ % 3]; continue; }
    map[s] = pool[i++ % pool.length];
  }
  return map;
}

/** Whole recording: split into chunks with ≤ 2 speakers and ≤ ~2500 characters, join with short pauses */
async function speak(turns, opts = {}) {
  const S = await cfg();
  turns = turns.filter(t => t && t.text && String(t.text).trim()).map(t => ({ speaker: String(t.speaker || 'Narrator').replace(/[^\w ]/g, '').trim() || 'Narrator', text: String(t.text).trim() }));
  if (!turns.length) throw new Error('Empty script');
  const voiceMap = voicesFor([...new Set(turns.map(t => t.speaker))], S);
  const chunks = []; let cur = [];
  const size = (c) => c.reduce((a, t) => a + t.text.length, 0);
  for (const t of turns) {
    const sp = new Set(cur.map(x => x.speaker)); sp.add(t.speaker);
    if (cur.length && (sp.size > 2 || size(cur) + t.text.length > 2500)) { chunks.push(cur); cur = []; }
    cur.push(t);
  }
  if (cur.length) chunks.push(cur);
  const pieces = []; let rate = 24000;
  for (let i = 0; i < chunks.length; i++) {
    const r = await speakChunk(chunks[i], voiceMap, opts.style);
    rate = r.rate; pieces.push(r.pcm, Buffer.alloc(Math.round(rate * 0.7) * 2)); // 0.7 s pause
    if (opts.onProgress) opts.onProgress(i + 1, chunks.length);
  }
  return { pcm: Buffer.concat(pieces), rate, voiceMap };
}

/** 16-bit mono PCM -> MP3 (pure JavaScript encoder, works on shared hosting) */
async function toMp3(pcm, rate, kbps = 48) {
  const L = await import('@breezystack/lamejs');
  const Enc = L.Mp3Encoder || (L.default && L.default.Mp3Encoder);
  const enc = new Enc(1, rate, kbps);
  const n = Math.floor(pcm.length / 2); const ab = new ArrayBuffer(n * 2); new Uint8Array(ab).set(pcm.subarray(0, n * 2));
  const samples = new Int16Array(ab);
  const out = [];
  for (let i = 0; i < samples.length; i += 1152) { const b = enc.encodeBuffer(samples.subarray(i, i + 1152)); if (b.length) out.push(Buffer.from(b)); }
  const f = enc.flush(); if (f.length) out.push(Buffer.from(f));
  return Buffer.concat(out);
}

/** Make one picture. Returns { buf, mime, ext } */
async function image(prompt, { aspect = '4:3', model } = {}) {
  const S = await cfg();
  const m = model || S.gemini_image_model || 'gemini-3.1-flash-image';
  const body = (withCfg) => ({ contents: [{ role: 'user', parts: [{ text: prompt }] }], generationConfig: { responseModalities: ['TEXT', 'IMAGE'], ...(withCfg ? { imageConfig: { aspectRatio: aspect } } : {}) } });
  return withRetry(async () => {
    let j;
    try { j = await call(`models/${encodeURIComponent(m)}:generateContent`, body(true), { timeoutMs: 180000 }); }
    catch (e) { if (e.status === 400 && !/key/i.test(e.message)) j = await call(`models/${encodeURIComponent(m)}:generateContent`, body(false), { timeoutMs: 180000 }); else throw e; }
    const parts = (j.candidates && j.candidates[0] && j.candidates[0].content && j.candidates[0].content.parts) || [];
    const p = parts.find(x => (x.inlineData || x.inline_data) && /^image\//.test((x.inlineData || x.inline_data).mimeType || (x.inlineData || x.inline_data).mime_type || 'image/png'));
    if (!p) {
      const why = (j.candidates && j.candidates[0] && j.candidates[0].finishReason) || (j.promptFeedback && j.promptFeedback.blockReason) || 'no image returned';
      throw Object.assign(new Error('Gemini did not make a picture (' + why + ')'), { retry: true });
    }
    const d = p.inlineData || p.inline_data; const mime = d.mimeType || d.mime_type || 'image/png';
    return { buf: Buffer.from(d.data, 'base64'), mime, ext: mime.includes('jpeg') || mime.includes('jpg') ? 'jpg' : mime.includes('webp') ? 'webp' : 'png' };
  }, 2);
}

module.exports = { json, listModels, speak, toMp3, image, VOICES, voicesFor };
