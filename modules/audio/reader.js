(function(){
const forgeT = k => (window.forgeLmsStrings || {})[k] || k;
(function () {
 'use strict';
 const synth = window.speechSynthesis;
 const cards = Array.from(document.querySelectorAll('.nvs-forge-reader'));
 let active = null;

 function setControls(card, playing, paused = false) {
  const play = card.querySelector('.nvs-forge-reader-play');
  const pause = card.querySelector('.nvs-forge-reader-pause');
  const end = card.querySelector('.nvs-forge-reader-stop');
  const focused = document.activeElement;
  play.disabled = playing;
  pause.disabled = end.disabled = !playing;
  pause.textContent = paused ? forgeT("▶ Resume") : forgeT("⏸ Pause");
  if (playing && focused === play) pause.focus({preventScroll:true});
  if (!playing && (focused === pause || focused === end)) play.focus({preventScroll:true});
 }

 function stop() {
  const old = active;
  active = null;
  if (synth) synth.cancel();
  if (old) setControls(old.card, false);
 }

 function availableVoices(card) {
  const all = synth ? synth.getVoices() : [];
  const lang = (card.dataset.language || 'en-US').toLowerCase();
  const exact = all.filter(v => v.lang.toLowerCase().replace(/_/g,'-') === lang);
  const base = all.filter(v => v.lang.toLowerCase().split(/[-_]/)[0] === lang.split('-')[0]);
  return exact.length ? exact : base;
 }

 function voiceScore(v) {
  const s = (v.name + ' ' + v.voiceURI).toLowerCase();
  return (/natural|neural|premium|enhanced/.test(s) ? 100 : 0) +
         (/google|microsoft|samantha|ava|aria|jenny/.test(s) ? 20 : 0) +
         (v.localService ? 0 : 3);
 }

 function selectVoices(card) {
  const voices = availableVoices(card);
  const selects = [card.querySelector('.nvs-forge-reader-voice-a select'), card.querySelector('.nvs-forge-reader-voice-b select')];
  const prior = selects.map(s => s.value);
  const sorted = voices.map((v, i) => ({v, i})).sort((a, b) => voiceScore(b.v) - voiceScore(a.v));
  const first = sorted[0] && sorted[0].i;
  const second = sorted.find(item => item.i !== first);
  selects.forEach((sel, n) => {
   sel.replaceChildren();
   voices.forEach((v, i) => {
    const opt = document.createElement('option');
    opt.value = String(i);
    opt.textContent = v.name + ' (' + v.lang + ')';
    sel.appendChild(opt);
   });
   if (voices.length) {
    const desired = prior[n] !== '' && Number(prior[n]) < voices.length
     ? prior[n] : String(n === 0 ? first : (second ? second.i : first));
    sel.value = desired;
   } else {
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = forgeT("Default browser voice");
    sel.appendChild(opt);
   }
  });
  card._epVoices = voices;
 }

 // Keep playback checkpoints independent of browser speech boundary events.
 function speechParts(parts, language) {
  let segmenter;
  try { if (typeof Intl.Segmenter === 'function') segmenter = new Intl.Segmenter(language, {granularity: 'sentence'}); } catch (e) {}
  return parts.flatMap(part => {
   const text = part.text.trim();
   const sentences = segmenter ? Array.from(segmenter.segment(text), item => item.segment) : text.match(/[^.!?。！？]+[.!?。！？]*|[.!?。！？]+/gu) || [];
   return sentences.flatMap(sentence => {
    // Also checkpoint long sentences at whitespace where possible.
    const chunks = sentence.match(/.{1,100}(?:\s+|$)|\S+\s*/gu) || [];
    return chunks.map(chunk => ({...part, text: chunk.trim()})).filter(chunk => chunk.text);
   });
  });
 }

 function speakPart(state, index) {
  if (active !== state || state.paused) return;
  if (index >= state.parts.length) {
   stop();
   state.card.querySelector('.nvs-forge-reader-status').textContent = forgeT("Playback finished.");
   return;
  }
  state.index = index;
  const part = state.parts[index];
  const utterance = new SpeechSynthesisUtterance(part.text);
  state.utterance = utterance;
  utterance.lang = state.card.dataset.language || 'en-US';
  utterance.rate = Number(state.card.querySelector('.nvs-forge-reader-speed').value) || 0.9;
  const speakerIndex = state.speakers.indexOf(part.speaker);
  const which = speakerIndex === 1 ? 1 : 0;
  const select = state.card.querySelector(which === 0 ? '.nvs-forge-reader-voice-a select' : '.nvs-forge-reader-voice-b select');
  const voice = state.card._epVoices && state.card._epVoices[Number(select.value)];
  if (voice) utterance.voice = voice;
  state.card.querySelector('.nvs-forge-reader-status').textContent = part.speaker ? forgeT("Playing: ") + part.speaker : forgeT("Playing…");
  utterance.onend = () => {
   if (active !== state || state.utterance !== utterance) return;
   if (state.paused) return;
   speakPart(state, index + 1);
  };
  utterance.onerror = e => {
   if (active !== state || state.utterance !== utterance) return;
   if (e.error === 'canceled' || e.error === 'interrupted') return;
   stop();
   state.card.querySelector('.nvs-forge-reader-status').textContent = forgeT("Playback interrupted: ") + e.error;
  };
  synth.speak(utterance);
 }

 cards.forEach(card => {
  let data = {parts: [], speakers: []};
  try { data = JSON.parse(card.dataset.dialogue); } catch (e) {}
  const play = card.querySelector('.nvs-forge-reader-play');
  const pause = card.querySelector('.nvs-forge-reader-pause');
  const end = card.querySelector('.nvs-forge-reader-stop');
  const speed = card.querySelector('.nvs-forge-reader-speed');
  const requested = String(Number(card.dataset.speed));
  if (Array.from(speed.options).some(o => o.value === requested)) speed.value = requested;
  const speakers = data.speakers || [];
  card.querySelector('.ep-speaker-a').textContent = speakers[0] || forgeT("Voice 1");
  card.querySelector('.ep-speaker-b').textContent = speakers[1] || forgeT("Voice 2");
  if (speakers.length < 2) card.querySelector('.nvs-forge-reader-voice-b').hidden = true;
  if (!synth || !window.SpeechSynthesisUtterance) {
   play.disabled = true;
   card.querySelector('.nvs-forge-reader-status').textContent = forgeT("Speech playback is unavailable in this browser.");
   return;
  }
  selectVoices(card);
  play.addEventListener('click', () => {
   stop();
   if (!data.parts || !data.parts.length) return;
   const state = {card, parts: speechParts(data.parts, card.dataset.language || "en-US"), index: 0, speakers, paused: false, utterance: null};
   active = state;
   setControls(card, true);
   speakPart(state, 0);
  });
  pause.addEventListener('click', () => {
   const state = active;
   if (!state || state.card !== card) return;
   if (!state.paused) {
    state.paused = true;
    state.utterance = null;
    synth.cancel();
    setControls(card, true, true);
    card.querySelector('.nvs-forge-reader-status').textContent = forgeT("Playback paused.");
   } else {
    state.paused = false;
    setControls(card, true, false);
    speakPart(state, state.index);
   }
  });
  end.addEventListener('click', () => {
   stop();
   card.querySelector('.nvs-forge-reader-status').textContent = forgeT("Playback stopped.");
  });
 });
 if (synth) synth.addEventListener('voiceschanged', () => cards.forEach(card => {
  if (card._epVoices) selectVoices(card);
 }));
 window.addEventListener('pagehide', stop);
})();

})();
