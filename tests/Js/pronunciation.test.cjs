const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('resources/js/dictionary-service.js', 'utf8');

function pronunciation(initialVoices = [], supported = true) {
  const spoken = [];
  const notices = [];
  const timers = new Set();
  let voices = initialVoices;
  let canceled = 0;
  const window = {
    HoaNguUI: { showToast: message => notices.push(message) },
  };
  if (supported) {
    window.SpeechSynthesisUtterance = class {
      constructor(text) { this.text = text; }
    };
    window.speechSynthesis = {
      getVoices: () => voices,
      speak: utterance => spoken.push(utterance),
      cancel: () => { canceled++; },
    };
  }
  vm.runInNewContext(source, {
    window,
    setTimeout(callback) { timers.add(callback); return callback; },
    clearTimeout(callback) { timers.delete(callback); },
  });
  const button = () => {
    const classes = new Set();
    return {
      classList: { add: name => classes.add(name), remove: name => classes.delete(name) },
      get playing() { return classes.has('playing'); },
    };
  };
  return {
    player: window.dictionaryService,
    spoken,
    notices,
    button,
    timers,
    setVoices(value) { voices = value; },
    get canceled() { return canceled; },
  };
}

test('speaks the supplied Hanzi and prefers an installed mainland Mandarin voice', () => {
  const localMandarin = { lang: 'zh-CN', localService: true };
  const app = pronunciation([{ lang: 'en-US' }, { lang: 'zh-CN' }, localMandarin]);
  const button = app.button();
  app.player.playAudio('  出生  ', 'zh', button);
  const [word] = app.spoken;
  assert.equal(word.text, '出生');
  assert.equal(word.lang, 'zh-CN');
  assert.equal(word.voice, localMandarin);
  word.onstart();
  assert.equal(button.playing, true);
  word.onend();
  assert.equal(button.playing, false);
  assert.equal(app.timers.size, 0);
});

test('a second click replaces the old reading and ignores stale callbacks', () => {
  const app = pronunciation([{ lang: 'zh-TW' }]);
  const firstButton = app.button();
  const secondButton = app.button();
  app.player.playAudio('出生', 'zh', firstButton);
  const [word] = app.spoken;
  word.onstart();

  app.player.playAudio('我于一九九五年出生在中国。', 'zh', secondButton);
  const sentence = app.spoken[1];
  assert.equal(app.canceled, 1);
  assert.equal(firstButton.playing, false);
  assert.equal(sentence.text, '我于一九九五年出生在中国。');
  assert.equal(sentence.lang, 'zh-TW');
  sentence.onstart();
  word.onend();
  word.onerror({ error: 'interrupted' });
  assert.equal(secondButton.playing, true);
  assert.deepEqual(app.notices, []);

  app.player.stopAudio();
  assert.equal(app.canceled, 2);
  assert.equal(secondButton.playing, false);
});

test('the first click can use the browser default while its voice list loads', () => {
  const app = pronunciation();
  app.player.playAudio('你好');
  assert.equal(app.spoken[0].lang, 'zh-CN');
  assert.equal(app.spoken[0].voice, null);

  const voice = { lang: 'cmn-Hans-CN' };
  app.setVoices([voice]);
  app.player.playAudio('学习');
  assert.equal(app.spoken[1].voice, voice);
});

test('reports unavailable speech or missing Mandarin without speaking in another language', () => {
  const unsupported = pronunciation([], false);
  unsupported.player.playAudio('学习');
  assert.match(unsupported.notices[0], /chưa hỗ trợ phát âm/);

  const withoutMandarin = pronunciation([{ lang: 'en-US' }, { lang: 'zh-HK' }]);
  withoutMandarin.player.playAudio('学习');
  assert.equal(withoutMandarin.spoken.length, 0);
  assert.match(withoutMandarin.notices[0], /chưa có giọng đọc tiếng Trung phổ thông/);
});

test('clears the playing state after an error or when speech fails to start', () => {
  const app = pronunciation([{ lang: 'zh-CN' }]);
  const button = app.button();
  app.player.playAudio('学习', 'zh', button);
  app.spoken[0].onstart();
  app.spoken[0].onerror({ error: 'voice-unavailable' });
  assert.equal(button.playing, false);
  assert.match(app.notices[0], /chưa có giọng đọc tiếng Trung phổ thông/);

  app.player.playAudio('学习', 'zh', button);
  const [timeout] = app.timers;
  timeout();
  assert.equal(app.canceled, 1);
  assert.equal(app.timers.size, 0);
  assert.match(app.notices[1], /Chưa phát được âm thanh/);
});
