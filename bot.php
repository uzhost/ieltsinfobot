<?php
// telegram_ielts_bot.php
// Single‑file PHP Telegram bot for IELTS & other English exams
// Features:
// 1) Info about exams (scores, format, fees* placeholders)
// 2) Writing tasks on demand (IELTS Task 1/2, General/Academic)
// 3) Advanced vocabulary with examples
// 4) Recommended prep sources
// 5) Force-subscribe to a given channel before usage
//
// How to use
// ----------
// 1) In BotFather: create a bot, get the token, and set commands (see $BOT_COMMANDS below).
// 2) Host this file on HTTPS. Example URL: https://yourdomain.com/bots/telegram_ielts_bot.php
// 3) Set environment variables in your server panel or .htaccess:
//    SetEnv BOT_TOKEN "123456:ABC..."
//    SetEnv CHANNEL_USERNAME "@YourChannel" // or use numeric channel ID like -1001234567890
// 4) Set webhook (replace URL and TOKEN):
//    curl -s "https://api.telegram.org/bot$TOKEN/setWebhook" \
//      -d "url=https://yourdomain.com/bots/telegram_ielts_bot.php"
// 5) Make sure allow_url_fopen or curl is available. This script uses curl.
//
// Notes
// -----
// * Fees vary by country/test center and change often. Update the placeholders in $EXAMS whenever needed.
// * Forcing subscription requires the bot to be an admin in the channel if it's private. For public channels, admin isn't mandatory.
// * If your channel is private, set CHANNEL_USERNAME to its numeric ID (e.g., -1001234567890) and add the bot as admin.
//
// ------------------------------------------------------------
// Config
// ------------------------------------------------------------
$BOT_TOKEN         = getenv('BOT_TOKEN');
$CHANNEL_USERNAME  = getenv('CHANNEL_USERNAME'); // e.g., "@IELTSPrepUz" or -1001234567890

if (!$BOT_TOKEN) {
  http_response_code(500);
  echo "BOT_TOKEN is not set";
  exit;
}

$API = "https://api.telegram.org/bot{$BOT_TOKEN}";

// Optional: register commands once (uncomment & run manually)
$BOT_COMMANDS = [
  ["command" => "start",     "description" => "Start the bot"],
  ["command" => "help",      "description" => "How to use the bot"],
  ["command" => "exams",     "description" => "Info about IELTS, TOEFL, PTE, DET"],
  ["command" => "writing",   "description" => "Get IELTS writing tasks"],
  ["command" => "vocab",     "description" => "Advanced vocabulary"],
  ["command" => "sources",   "description" => "Recommended resources"],
  ["command" => "check",     "description" => "Re-check channel subscription"],
];
// setMyCommands($BOT_COMMANDS);

// ------------------------------------------------------------
// Data: Exams (edit fees/info as needed)
// ------------------------------------------------------------
$EXAMS = [
  'IELTS Academic/General' => [
    'Scores'   => 'Band 0–9 (increments of 0.5). Overall band is average of Listening, Reading, Writing, Speaking.',
    'Format'   => "L: 40 Qs (30–40m) | R: 40 Qs (60m) | W: 2 tasks (60m) | S: 11–14m interview.",
    'Fees'     => 'Varies by country/test center (≈ $200–$300+). Check local center.',
    'Links'    => [
      ['IELTS official', 'https://www.ielts.org/'],
      ['Cambridge IELTS', 'https://www.cambridgeenglish.org/exams-and-tests/ielts/'],
    ],
  ],
  'TOEFL iBT' => [
    'Scores'   => '0–120 (30 per section).',
    'Format'   => 'Reading, Listening, Speaking, Writing. ~2 hours total (shortened format).',
    'Fees'     => 'Varies (≈ $195–$265).',
    'Links'    => [
      ['ETS TOEFL', 'https://www.ets.org/toefl'],
    ],
  ],
  'PTE Academic' => [
    'Scores'   => '10–90 (aligned to CEFR).',
    'Format'   => 'Speaking & Writing, Reading, Listening (single 2–3h sitting).',
    'Fees'     => 'Varies (≈ $170–$250).',
    'Links'    => [
      ['Pearson PTE', 'https://www.pearsonpte.com/'],
    ],
  ],
  'Duolingo English Test (DET)' => [
    'Scores'   => '10–160 (with subscores).',
    'Format'   => 'Adaptive test (~1 hour) + video interview.',
    'Fees'     => '≈ $65–$75.',
    'Links'    => [
      ['DET official', 'https://englishtest.duolingo.com/'],
    ],
  ],
];

// ------------------------------------------------------------
// Data: Writing tasks (sample bank)
// ------------------------------------------------------------
$WRITING_TASKS = [
  'Academic Task 1' => [
    "The line graph shows the percentage of households with Internet access in five countries from 2000 to 2020. Summarize the information by selecting and reporting the main features, and make comparisons where relevant.",
    "The bar chart compares the number of international students enrolled in STEM and non-STEM programs in four countries in 2010 and 2020. Summarize the data and highlight significant changes.",
    "The table provides information about average monthly household spending on five categories in three cities in 2015. Summarize the data and make comparisons.",
  ],
  'Academic Task 2' => [
    "Some people think governments should invest more in public transport than in building new roads. To what extent do you agree or disagree?",
    "Many believe that unpaid community service should be a compulsory part of high school programs. Do the advantages outweigh the disadvantages?",
    "In many countries, the proportion of older people is increasing. What problems might this cause, and what measures could be taken to address them?",
  ],
  'General Training Task 1' => [
    "You recently stayed at a hotel and had a problem with your room. Write a letter to the hotel manager explaining the issue and what you would like them to do.",
    "A friend has invited you to a special event, but you cannot attend. Write a letter to apologize and explain your reasons, suggesting an alternative plan.",
  ],
  'General Training Task 2' => [
    "Some people argue that it is better to live in a house than in an apartment. Discuss both views and give your own opinion.",
    "More and more people are working from home. Do the benefits of this trend outweigh its drawbacks?",
  ],
];

// ------------------------------------------------------------
// Data: Advanced vocabulary (word, definition, example)
// ------------------------------------------------------------
$VOCAB = [
  ['ubiquitous', 'present, appearing, or found everywhere', 'Smartphones have become ubiquitous in modern society.'],
  ['ameliorate', 'to make something better; improve', 'New policies were introduced to ameliorate traffic congestion.'],
  ['pragmatic', 'dealing with things sensibly and realistically', 'The committee took a pragmatic approach to budgeting.'],
  ['alleviate', 'to make suffering or a problem less severe', 'Planting trees can help alleviate urban heat.'],
  ['detrimental', 'tending to cause harm', 'Excessive screen time can be detrimental to sleep quality.'],
  ['meticulous', 'showing great attention to detail; very careful', 'She wrote a meticulous report with no errors.'],
  ['ephemeral', 'lasting for a very short time', 'Fame can be ephemeral in the digital age.'],
  ['inadvertent', 'not resulting from deliberate planning; unintentional', 'There was an inadvertent error in the dataset.'],
  ['paradigm', 'a typical example or pattern of something; a model', 'AI represents a new paradigm in healthcare.'],
  ['salient', 'most noticeable or important', 'He summarized the salient points of the debate.'],
  ['conundrum', 'a confusing and difficult problem or question', 'Balancing privacy and security is a conundrum.'],
  ['tenuous', 'very weak or slight', 'The evidence for the claim was tenuous.'],
  ['vindicate', 'to clear someone of blame or suspicion', 'The results vindicate the research team\'s hypothesis.'],
  ['scrutinize', 'examine closely and thoroughly', 'Regulators will scrutinize the merger proposal.'],
  ['ubiquity', 'the state of being everywhere', 'The ubiquity of Wi‑Fi has changed work habits.'],
];

// ------------------------------------------------------------
// Data: Recommended sources
// ------------------------------------------------------------
$SOURCES = [
  'Official' => [
    ['IELTS.org (official)', 'https://www.ielts.org/'],
    ['ETS TOEFL (official)', 'https://www.ets.org/toefl'],
    ['Pearson PTE (official)', 'https://www.pearsonpte.com/'],
    ['Duolingo English Test (official)', 'https://englishtest.duolingo.com/'],
  ],
  'Courses & Practice' => [
    ['Cambridge IELTS (books 9–18+)', 'https://www.cambridgeenglish.org/exams-and-tests/ielts/prepare/'],
    ['British Council – Road to IELTS', 'https://learnenglish.britishcouncil.org/ielts'],
    ['Magoosh IELTS/TOEFL', 'https://magoosh.com/'],
    ['E2 Test Prep', 'https://www.e2language.com/'],
  ],
  'Free Tips & Blogs' => [
    ['IELTS Liz', 'https://ieltsliz.com/'],
    ['IELTS Simon (archives)', 'https://www.ieltssimon.com/'],
    ['TOEFL Resources', 'https://www.toeflresources.com/'],
  ],
];

// ------------------------------------------------------------
// Helpers
// ------------------------------------------------------------
function tg_api($method, $params = []) {
  global $API;
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $API . '/' . $method);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
  $res = curl_exec($ch);
  if ($res === false) {
    error_log('curl error: ' . curl_error($ch));
  }
  curl_close($ch);
  return json_decode($res, true);
}

function sendMessage($chat_id, $text, $reply_markup = null, $parse_mode = 'HTML') {
  $params = [
    'chat_id' => $chat_id,
    'text' => $text,
    'parse_mode' => $parse_mode,
    'disable_web_page_preview' => true,
  ];
  if ($reply_markup) $params['reply_markup'] = json_encode($reply_markup);
  return tg_api('sendMessage', $params);
}

function answerCallback($cb_id, $text = '', $alert = false) {
  return tg_api('answerCallbackQuery', [
    'callback_query_id' => $cb_id,
    'text' => $text,
    'show_alert' => $alert ? true : false,
  ]);
}

function editMessageText($chat_id, $message_id, $text, $reply_markup = null, $parse_mode = 'HTML') {
  $params = [
    'chat_id' => $chat_id,
    'message_id' => $message_id,
    'text' => $text,
    'parse_mode' => $parse_mode,
    'disable_web_page_preview' => true,
  ];
  if ($reply_markup) $params['reply_markup'] = json_encode($reply_markup);
  return tg_api('editMessageText', $params);
}

function isUserSubscribed($user_id) {
  global $CHANNEL_USERNAME;
  if (!$CHANNEL_USERNAME) return true; // subscription check disabled
  $res = tg_api('getChatMember', [
    'chat_id' => $CHANNEL_USERNAME,
    'user_id' => $user_id,
  ]);
  if (isset($res['ok']) && $res['ok']) {
    $status = $res['result']['status'] ?? 'left';
    return in_array($status, ['member', 'administrator', 'creator']);
  }
  // If the chat is private or bot has no access, treat as not subscribed
  return false;
}

function requireSubscription($chat_id, $user_id) {
  global $CHANNEL_USERNAME;
  if (isUserSubscribed($user_id)) return false; // no block

  $kb = [
    'inline_keyboard' => [
      [ ['text' => '📣 Subscribe', 'url' => channelLink($CHANNEL_USERNAME)] ],
      [ ['text' => '✅ I Subscribed – Check', 'callback_data' => 'check_sub'] ],
    ]
  ];
  $msg = "<b>Join our channel first</b> to use this bot.\n\n".
         "Channel: <a href='" . htmlspecialchars(channelLink($CHANNEL_USERNAME), ENT_QUOTES) . "'>".
         htmlspecialchars($CHANNEL_USERNAME, ENT_QUOTES) . "</a>";
  sendMessage($chat_id, $msg, $kb);
  return true; // blocked until subscribed
}

function channelLink($username) {
  if (is_numeric($username)) {
    // No safe direct URL for private numeric IDs; return generic app link
    return 'https://t.me/';
  }
  // Ensure leading @ for display, but link should be https://t.me/<name>
  $name = ltrim($username, '@');
  return 'https://t.me/' . $name;
}

function mainMenuKb() {
  return [
    'keyboard' => [
      [ ['text' => '📚 Exams'], ['text' => '✍️ Writing'] ],
      [ ['text' => '🧠 Vocabulary'], ['text' => '🔗 Sources'] ],
      [ ['text' => '🔄 Check Subscription'] ],
    ],
    'resize_keyboard' => true,
    'one_time_keyboard' => false,
  ];
}

function examsKb() {
  return [
    'inline_keyboard' => [
      [ ['text' => 'IELTS', 'callback_data' => 'exam:IELTS Academic/General'] ],
      [ ['text' => 'TOEFL iBT', 'callback_data' => 'exam:TOEFL iBT'] ],
      [ ['text' => 'PTE Academic', 'callback_data' => 'exam:PTE Academic'] ],
      [ ['text' => 'Duolingo English Test', 'callback_data' => 'exam:Duolingo English Test (DET)'] ],
    ]
  ];
}

function writingKb() {
  return [
    'inline_keyboard' => [
      [ ['text' => 'Academic Task 1', 'callback_data' => 'w:Academic Task 1'] ],
      [ ['text' => 'Academic Task 2', 'callback_data' => 'w:Academic Task 2'] ],
      [ ['text' => 'General Task 1',  'callback_data' => 'w:General Training Task 1'] ],
      [ ['text' => 'General Task 2',  'callback_data' => 'w:General Training Task 2'] ],
      [ ['text' => '🔁 Another Task', 'callback_data' => 'w:random'] ],
    ]
  ];
}

function vocabKb($offset) {
  return [
    'inline_keyboard' => [
      [ ['text' => '⬅️ Prev', 'callback_data' => 'vocab:' . max(0, $offset - 5)],
        ['text' => '➡️ Next', 'callback_data' => 'vocab:' . ($offset + 5)] ],
      [ ['text' => '🔀 Random 5', 'callback_data' => 'vocab:rand'] ],
    ]
  ];
}

function sourcesKb() {
  return [
    'inline_keyboard' => [
      [ ['text' => 'Official', 'callback_data' => 'src:Official'] ],
      [ ['text' => 'Courses & Practice', 'callback_data' => 'src:Courses & Practice'] ],
      [ ['text' => 'Free Tips & Blogs', 'callback_data' => 'src:Free Tips & Blogs'] ],
    ]
  ];
}

function formatExam($title, $data) {
  $txt = "<b>" . htmlspecialchars($title, ENT_QUOTES) . "</b>\n\n";
  foreach ($data as $k => $v) {
    if ($k === 'Links') continue;
    $txt .= "<b>$k:</b> " . htmlspecialchars($v, ENT_QUOTES) . "\n";
  }
  if (!empty($data['Links'])) {
    $txt .= "\n<b>Links:</b>\n";
    foreach ($data['Links'] as $link) {
      $txt .= "• <a href='" . htmlspecialchars($link[1], ENT_QUOTES) . "'>" . htmlspecialchars($link[0], ENT_QUOTES) . "</a>\n";
    }
  }
  return $txt;
}

function pickWriting($type) {
  global $WRITING_TASKS;
  if ($type === 'random') {
    $groups = array_keys($WRITING_TASKS);
    $type = $groups[array_rand($groups)];
  }
  $arr = $WRITING_TASKS[$type] ?? [];
  if (!$arr) return ["type" => $type, "task" => 'No tasks found.'];
  $task = $arr[array_rand($arr)];
  return ["type" => $type, "task" => $task];
}

function formatVocabSlice($offset = 0, $count = 5) {
  global $VOCAB;
  $n = count($VOCAB);
  if ($offset >= $n) $offset = max(0, $n - $count);
  $slice = array_slice($VOCAB, $offset, $count);
  $i = $offset + 1;
  $txt = "<b>Advanced Vocabulary</b> (items $i–" . ($i + count($slice) - 1) . ")\n\n";
  foreach ($slice as $item) {
    [$w, $def, $ex] = $item;
    $txt .= "<b>$w</b> — $def\n<i>e.g.</i> $ex\n\n";
  }
  return [$txt, $offset];
}

function formatVocabRandom($count = 5) {
  global $VOCAB;
  $arr = $VOCAB;
  shuffle($arr);
  $arr = array_slice($arr, 0, $count);
  $txt = "<b>Advanced Vocabulary</b> (random)\n\n";
  foreach ($arr as $item) {
    [$w, $def, $ex] = $item;
    $txt .= "<b>$w</b> — $def\n<i>e.g.</i> $ex\n\n";
  }
  return $txt;
}

function formatSources($section) {
  global $SOURCES;
  $items = $SOURCES[$section] ?? [];
  if (!$items) return "No items.";
  $txt = "<b>$section</b>\n\n";
  foreach ($items as $s) {
    $txt .= "• <a href='".htmlspecialchars($s[1], ENT_QUOTES)."'>".htmlspecialchars($s[0], ENT_QUOTES)."</a>\n";
  }
  return $txt;
}

// ------------------------------------------------------------
// Update handling
// ------------------------------------------------------------
$update = json_decode(file_get_contents('php://input'), true);
if (!$update) { echo 'OK'; exit; }

if (isset($update['message'])) {
  $msg = $update['message'];
  $chat_id = $msg['chat']['id'];
  $user_id = $msg['from']['id'];
  $text = trim($msg['text'] ?? '');

  // Force-subscribe gate
  if (requireSubscription($chat_id, $user_id)) {
    exit; // stop further processing until subscribed
  }

  // Commands & keywords
  if (strpos($text, '/start') === 0) {
    $hello = "👋 Welcome! I\'m your English exams assistant.\n\n".
             "Use the menu or commands:\n".
             "/exams – info about IELTS/TOEFL/PTE/DET\n".
             "/writing – get IELTS writing tasks\n".
             "/vocab – advanced vocabulary\n".
             "/sources – recommended resources\n".
             "/check – re-check your subscription";
    sendMessage($chat_id, $hello, [ 'keyboard' => mainMenuKb()['keyboard'], 'resize_keyboard' => true ]);

  } elseif (strpos($text, '/help') === 0) {
    sendMessage($chat_id, "Need help? Use the menu buttons below.", mainMenuKb());

  } elseif (strpos($text, '/exams') === 0 || $text === '📚 Exams') {
    sendMessage($chat_id, "Choose an exam:", examsKb());

  } elseif (strpos($text, '/writing') === 0 || $text === '✍️ Writing') {
    sendMessage($chat_id, "Pick a writing task type:", writingKb());

  } elseif (strpos($text, '/vocab') === 0 || $text === '🧠 Vocabulary') {
    [$txt, $off] = formatVocabSlice(0, 5);
    sendMessage($chat_id, $txt, vocabKb($off));

  } elseif (strpos($text, '/sources') === 0 || $text === '🔗 Sources') {
    sendMessage($chat_id, "Recommended prep resources:", sourcesKb());

  } elseif (strpos($text, '/check') === 0 || $text === '🔄 Check Subscription') {
    if (isUserSubscribed($user_id)) {
      sendMessage($chat_id, "✅ You\'re subscribed. You can use all features now.", mainMenuKb());
    } else {
      requireSubscription($chat_id, $user_id);
    }

  } else {
    // Fallback
    sendMessage($chat_id, "I didn\'t get that. Use the menu below.", mainMenuKb());
  }
}

if (isset($update['callback_query'])) {
  $cb = $update['callback_query'];
  $data = $cb['data'] ?? '';
  $chat_id = $cb['message']['chat']['id'];
  $msg_id  = $cb['message']['message_id'];
  $user_id = $cb['from']['id'];

  // If user not subscribed, block
  if (requireSubscription($chat_id, $user_id)) {
    answerCallback($cb['id'], 'Please subscribe first.');
    exit;
  }

  if (strpos($data, 'exam:') === 0) {
    $exam = substr($data, 5);
    global $EXAMS;
    if (isset($EXAMS[$exam])) {
      $txt = formatExam($exam, $EXAMS[$exam]);
      editMessageText($chat_id, $msg_id, $txt, examsKb());
    } else {
      answerCallback($cb['id'], 'Not found');
    }

  } elseif (strpos($data, 'w:') === 0) {
    $type = substr($data, 2);
    $pick = pickWriting($type);
    $txt = "<b>" . htmlspecialchars($pick['type'], ENT_QUOTES) . "</b>\n\n".
           htmlspecialchars($pick['task'], ENT_QUOTES);
    editMessageText($chat_id, $msg_id, $txt, writingKb());

  } elseif (strpos($data, 'vocab:') === 0) {
    $arg = substr($data, 6);
    if ($arg === 'rand') {
      $txt = formatVocabRandom(5);
      editMessageText($chat_id, $msg_id, $txt, vocabKb(0));
    } else {
      $off = max(0, intval($arg));
      [$txt, $off2] = formatVocabSlice($off, 5);
      editMessageText($chat_id, $msg_id, $txt, vocabKb($off2));
    }

  } elseif (strpos($data, 'src:') === 0) {
    $section = substr($data, 4);
    $txt = formatSources($section);
    editMessageText($chat_id, $msg_id, $txt, sourcesKb());

  } elseif ($data === 'check_sub') {
    if (isUserSubscribed($user_id)) {
      answerCallback($cb['id'], '✅ Subscription confirmed!');
      editMessageText($chat_id, $msg_id, '✅ Thanks! You are subscribed. Use the menu below.', null);
      sendMessage($chat_id, 'Choose a section:', mainMenuKb());
    } else {
      answerCallback($cb['id'], '❌ Still not subscribed. Join the channel and tap Check again.', true);
    }

  } else {
    answerCallback($cb['id']);
  }
}

// ------------------------------------------------------------
// Optional: register bot commands (run once, then comment out)
// ------------------------------------------------------------
function setMyCommands($commands) {
  $params = [ 'commands' => json_encode($commands) ];
  tg_api('setMyCommands', $params);
}

?>
