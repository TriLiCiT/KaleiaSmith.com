// Kaleia Bot page: all the content (commands, features, games, settings) in one place.
// Edit this file to update the page. The logic that draws it lives in kaleia-bot.js.

/* ================= SETTINGS =================
   Paste your bot's invite link here to show an "Add Kaleia to Discord" button:
   https://discord.com/oauth2/authorize?client_id=YOUR_APP_ID&scope=bot+applications.commands&permissions=8 */
const INVITE_URL = '';

const CATS = {
  ai:      { e:'🧠', n:'Gemini AI' },
  threads: { e:'🧵', n:'Threads' },
  econ:    { e:'💰', n:'Economy' },
  games:   { e:'🎮', n:'Games' },
  tools:   { e:'⏰', n:'Reminders & Birthdays' },
  comm:    { e:'💡', n:'Community' },
  fun:     { e:'🎉', n:'Fun & Info' },
  support: { e:'🎫', n:'Support' },
  mod:     { e:'🛡️', n:'Moderation' }
};

// s = slash form, p = prefix forms, d = description, staff/dm flags
const COMMANDS = [
  {c:'ai', s:'/ask <question> [image]', p:['!ask <question>','@Kaleia <question>'], d:'Ask Kaleia anything, with live Google Search built in. Attach up to 3 images and she\'ll look at them.', dm:1},
  {c:'ai', s:null, p:['!search <question>'], d:'Ask with a live Google Search. Answers list what was searched and link the top sources.'},
  {c:'ai', s:'/forget', p:['!forget'], d:'Wipes Kaleia\'s memory of your conversation (or the whole question thread) so you can start fresh.', dm:1},
  {c:'ai', s:'Right-click → Apps → Explain this', p:[], d:'Breaks down any message, including slang, jokes, code, or jargon. Only you see the answer.'},
  {c:'ai', s:'Right-click → Apps → Fact-check this', p:[], d:'Checks a message\'s claims with Google Search and says what\'s accurate, wrong, or unverifiable.'},
  {c:'ai', s:'Right-click → Apps → Translate to English', p:[], d:'Translates a message and names the language it was written in.'},
  {c:'ai', s:'Right-click → Apps → Ask Kaleia about this', p:[], d:'Opens a box where you type any question about a message.'},
  {c:'threads', s:'/done', p:['!done','✅ Done button'], d:'Inside a question thread: locks and archives it. Only the person who asked (or staff) can close it.'},
  {c:'threads', s:'/thread create <name> [message] [private]', p:['!thread <name>'], d:'Start a thread in the current channel. private:True makes it invite-only.'},
  {c:'threads', s:'/thread edit [name] [slowmode] [archive_after]', p:[], d:'Rename a thread or change its settings. Slowmode needs Manage Threads.'},
  {c:'threads', s:'/thread archive', p:[], d:'Archive a thread you created (or any thread, for staff).'},
  {c:'threads', s:'/thread lock  •  /thread unlock', p:[], d:'Lock a thread so only staff can post, or reopen it.', staff:1},
  {c:'threads', s:'/thread join  •  /thread leave', p:[], d:'Add Kaleia to a thread or remove her.'},
  {c:'threads', s:'/thread add <user>', p:[], d:'Add a member to a thread.'},
  {c:'econ', s:'/daily', p:['!daily'], d:'Claim coins every 24 hours. Come back within 48 hours to grow your streak for bigger rewards.'},
  {c:'econ', s:'/work', p:['!work'], d:'Work a quick shift once an hour for 50-150 coins.'},
  {c:'econ', s:'/weekly', p:['!weekly'], d:'Claim a 750-coin bonus once every 7 days.'},
  {c:'econ', s:'/balance [user]', p:['!balance','!bal'], d:'Check a coin balance.', dm:1},
  {c:'econ', s:'/pay <user> <amount>', p:['!pay @user <amount>'], d:'Send coins to another member.'},
  {c:'econ', s:'/gift <user> <amount> [message]', p:['!gift @user <amount> [message]'], d:'Like pay, but with a note. The recipient gets a DM about it.'},
  {c:'econ', s:'/rank [user]', p:['!rank','!level'], d:'Level, XP progress, coin balance, and daily streak.', dm:1},
  {c:'econ', s:'/leaderboard', p:['!leaderboard','!lb'], d:'The top 10 chatters by level and XP.'},
  {c:'econ', s:'/shop', p:['!shop'], d:'Browse the server shop.'},
  {c:'games', s:'/blackjack <bet>', p:['!blackjack <bet>','!bj <bet>'], d:'Hit, Stand, and Double Down buttons. Blackjack pays 3:2, wins 1:1, ties push.'},
  {c:'games', s:'/trivia [topic] [difficulty]', p:['!trivia [topic] [easy|medium|hard]'], d:'A fresh AI-written question on any topic. First correct answer wins 25 / 40 / 75 coins.'},
  {c:'games', s:'/slots <amount>', p:['!slots <amount>'], d:'Two matching symbols return your bet, three of a kind win 10×.'},
  {c:'games', s:'/coinflip [amount] [choice]', p:['!cf <amount> <heads|tails>','!coinflip'], d:'Flip for fun, or bet coins on heads or tails.'},
  {c:'games', s:'/guess', p:['!guess'], d:'Guess a number from 1-100 in 6 tries. Pays up to 100 coins for a first-try win.'},
  {c:'games', s:'/rps <choice>', p:['!rps <rock|paper|scissors>'], d:'Rock, paper, scissors against Kaleia.'},
  {c:'tools', s:'/remind <time> <message> [private]', p:['!remind <time> <message>'], d:'Reminders from 30 seconds to 90 days out. Use times like 30m, 2h, 1d, or 1h30m.', dm:1},
  {c:'tools', s:'/reminders', p:[], d:'See your pending reminders (up to 10). Only you can see the list.', dm:1},
  {c:'tools', s:'/cancelreminder <number>', p:[], d:'Cancel a reminder using its number from /reminders.', dm:1},
  {c:'tools', s:'/summarize [messages]', p:['!summarize [5-100]'], d:'A quick recap of the recent conversation in a channel.'},
  {c:'tools', s:'/birthday set <month> <day>', p:[], d:'Save your birthday for a shout-out and 500 coins on your day (announced 9 AM Central).'},
  {c:'tools', s:'/birthday view [user]', p:['!birthday','!bday'], d:'See a birthday and how many days away it is.'},
  {c:'tools', s:'/birthday upcoming  •  /birthday remove', p:[], d:'The next 10 birthdays in the server, or delete yours.'},
  {c:'comm', s:'/suggest <idea>', p:['!suggest <idea>'], d:'Post an idea to #suggestions with 👍/👎 vote buttons and a discussion thread. You get a DM when staff review it.'},
  {c:'comm', s:'Role picker buttons', p:[], d:'Click a role button to add that role, and click again to remove it. Pick-one panels swap your choice.'},
  {c:'comm', s:'/roles create  •  add  •  remove', p:[], d:'Build button role pickers with up to 25 roles. Admin-level roles are blocked automatically.', staff:1},
  {c:'comm', s:'/suggestion approve|deny|consider <number> [reason]', p:[], d:'Review a suggestion. The author gets a DM with your note.', staff:1},
  {c:'fun', s:'/8ball <question>', p:['!8ball <question>'], d:'Ask the magic 8-ball.'},
  {c:'fun', s:'/roll [sides]', p:['!roll'], d:'Roll a die (2-1000 sides, default 6).'},
  {c:'fun', s:'/avatar [user]', p:['!avatar'], d:'Show someone\'s avatar.'},
  {c:'fun', s:'/poll <question>', p:['!poll <question>'], d:'Start a 👍 / 👎 poll.'},
  {c:'fun', s:'/weather [location]', p:['!weather [city]'], d:'Current weather and local time for a city or zip code.', dm:1},
  {c:'fun', s:'/serverinfo', p:['!serverinfo'], d:'Server stats: owner, members, channels, and creation date.'},
  {c:'fun', s:'/userinfo [user]', p:['!userinfo'], d:'Member info: ID, join date, and account age.'},
  {c:'fun', s:'/help', p:['!help','!about'], d:'Everything Kaleia can do, in one card.', dm:1},
  {c:'support', s:'DM Kaleia', p:[], d:'Send a normal message (no !) to open a private support ticket. Attachments work too.', dm:1},
  {c:'support', s:null, p:['!close'], d:'In DMs: closes your support ticket and sends you a copy of the conversation.', dm:1},
  {c:'support', s:'/reply <message> [user_id]', p:['!reply <message>'], d:'Answer a ticket from its thread. The member receives it by DM.', staff:1},
  {c:'support', s:'/ticket close [reason]', p:['🔒 Close button'], d:'Close a ticket. A full transcript is saved, and the member gets their copy.', staff:1},
  {c:'support', s:'/ticket list', p:['🙋 Claim button'], d:'Every open ticket and who claimed it. Claim a ticket so everyone knows who\'s on it.', staff:1},
  {c:'support', s:'/ticket block  •  /ticket unblock', p:[], d:'Stop (or allow again) someone opening support tickets.', staff:1},
  {c:'mod', s:'/warn <user> <reason>', p:['!warn @user <reason>'], d:'Warn a member (they get a DM). Every 3rd warning = automatic 1-hour timeout.', staff:1},
  {c:'mod', s:'/warnings <user>  •  /clearwarnings <user> [number]', p:['!warnings @user'], d:'See a member\'s warnings, or remove one or all of them.', staff:1},
  {c:'mod', s:'/timeout <user> <duration> [reason]', p:['!timeout','!mute'], d:'Time out a member for 10 seconds up to 28 days.', staff:1},
  {c:'mod', s:'/untimeout <user>', p:['!untimeout','!unmute'], d:'End a timeout early.', staff:1},
  {c:'mod', s:'/kick <user> [reason]', p:['!kick @user'], d:'Kick a member.', staff:1},
  {c:'mod', s:'/ban <user> [reason] [delete_messages]', p:['!ban @user'], d:'Ban a member, even one who already left, and optionally clear their recent messages.', staff:1},
  {c:'mod', s:'/unban <user_id>', p:[], d:'Unban someone by their user ID.', staff:1},
  {c:'mod', s:'/clear <1-99>', p:['!clear <1-99>'], d:'Bulk delete recent messages (14 days old max).', staff:1},
  {c:'mod', s:'/say <message> [channel]', p:['!say [#channel] <message>'], d:'Post a message as Kaleia.', staff:1}
];

const FEATURES = [
  {c:'ai', e:'🧠', t:'Gemini AI', d:'Ask anything with live Google Search, image understanding, and short-term memory for follow-ups.'},
  {c:'threads', e:'🧵', t:'Question Threads', d:'Every question gets its own thread. Close it with ✅ Done, or it closes itself after 2 quiet hours.'},
  {c:'ai', e:'🖱️', t:'Right-Click Actions', d:'Explain, fact-check, or translate any message, privately, from the Apps menu.'},
  {c:'econ', e:'💰', t:'Economy', d:'Daily streaks, hourly work, weekly bonuses, payments, and gifts with notes.'},
  {c:'econ', e:'🎵', t:'Leveling', d:'Earn XP by chatting, level up for bonus coins, and climb the leaderboard.'},
  {c:'games', e:'🎮', t:'Mini-Games', d:'Blackjack, AI trivia on any topic, slots, coin flips, number guessing, and RPS.'},
  {c:'tools', e:'⏰', t:'Reminders', d:'From 30 seconds to 90 days out, in the channel or by DM. They survive restarts.'},
  {c:'tools', e:'🎂', t:'Birthdays', d:'A daily shout-out and 500 coins on your special day.'},
  {c:'comm', e:'💡', t:'Suggestions', d:'Vote with buttons, discuss in threads, and get a DM when staff respond.'},
  {c:'comm', e:'🎭', t:'Role Pickers', d:'Members click buttons to give themselves roles, with built-in safety checks.'},
  {c:'support', e:'🎫', t:'DM Support', d:'Private tickets with claim, close, transcripts, and spam protection.'},
  {c:'mod', e:'🛡️', t:'Moderation', d:'Warnings with auto-timeouts, kicks, bans, bulk delete, and a private mod log.'}
];

const GAMES = [
  {e:'🃏', t:'Blackjack', d:'Hit, Stand, Double Down. Blackjack pays 3:2.'},
  {e:'🧠', t:'AI Trivia', d:'Any topic, 3 difficulties, up to 75 coins.'},
  {e:'🎰', t:'Slots', d:'Three of a kind pays 10×.'},
  {e:'🪙', t:'Coin Flip', d:'Free flip, or bet on heads or tails.'},
  {e:'🔢', t:'Guess', d:'1-100 in 6 tries for up to 100 coins.'},
  {e:'✊', t:'Rock Paper Scissors', d:'Can you beat Kaleia?'}
];

const CONFIG = [
  ['ASK_IN_THREADS','answers.js','Questions open a thread in #kaleia-answers (true), or get answered in the same channel (false).'],
  ['ANSWER_THREAD_IDLE_CLOSE_MINUTES','answers.js','Close quiet question threads after this many minutes (default 120, 0 = never).'],
  ['ANSWER_THREAD_IDLE_WARN_MINUTES','answers.js','How early to post the "closing soon" warning (default 15).'],
  ['GEMINI_MODEL','ai.js','Which Gemini model answers questions and writes summaries.'],
  ['KALEIA_SYSTEM_PROMPT','ai.js','Kaleia\'s personality and answer length.'],
  ['SEARCH_BY_DEFAULT','ai.js','Run Google Search on every question (billed per search).'],
  ['ASK_COOLDOWN_MS','ai.js','Time between AI questions per person (default 5 s).'],
  ['ASK_KALEIA_PRIVATE','askKaleia.js','Right-click answers are only visible to the person who clicked.'],
  ['DAILY_* / STREAK_*','economy.js','Daily reward and streak bonuses.'],
  ['WORK_* / WEEKLY_*','economy.js','/work cooldown and pay, /weekly reward.'],
  ['STAFF_ROLE_NAMES','staff.js','Which roles count as staff.'],
  ['MOD_LOG_CHANNEL_NAME','moderation.js','Where mod actions and tickets go (kaleia-modlog).'],
  ['WARN_AUTO_TIMEOUT_EVERY','moderation.js','Every Nth warning auto-times out the member (default 3).'],
  ['TICKET_* ','tickets.js','Ticket cooldowns, attachment limits, and transcripts.'],
  ['SUGGESTIONS_CHANNEL_NAME','suggestions.js','Where suggestions are posted.'],
  ['WELCOME_CHANNEL_NAME','welcome.js','Where new members are welcomed if their DMs are closed.'],
  ['BIRTHDAY_*','birthdays.js','Birthday channel, time, timezone, and reward.'],
  ['AUTO_JOIN_NEW_THREADS','threads.js','Kaleia joins new threads automatically.']
];

const DATAFILES = [
  ['userData.json','XP, levels, coins, daily claims, and streaks'],
  ['answers.json','Question threads, who asked, last activity, and who closed them'],
  ['reminders.json','Pending reminders'],
  ['threads.json','Who asked Kaleia to create each thread'],
  ['warnings.json','Moderation warnings, per server'],
  ['birthdays.json','Saved birthdays and the last announcement date'],
  ['tickets.json','Open support tickets and blocked members'],
  ['suggestions.json','Every suggestion, its votes, and its status']
];
