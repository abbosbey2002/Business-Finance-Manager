Business Finance Manager
Hard
Context
Small and medium businesses in Uzbekistan manage their company cash flow through WhatsApp voice messages, paper notebooks, or scattered Excel files. There is no single place where the finance team or business owner can see what's coming in, what's going out, and where the money is actually going. Build a real product that solves this — a Telegram bot the team can speak to for logging transactions, connected to a proper company finance dashboard where management can monitor, analyze, and control business finances.
Part 1 — Telegram Bot
The bot accepts both voice messages and text
Voice must be transcribed and interpreted automatically
The bot identifies the intent: logging income, logging an expense, requesting a report, asking a question about past data
Every transaction is captured completely
Amount, type (income or expense), category, date
Optional note or comment if the user adds one
The bot responds in a natural, clear way — not robotic
Confirms what it recorded in a readable format
If something is unclear, it asks a follow-up — it does not silently fail
The team can query company financial data through the bot
"How much did we earn this week?" / "What did we spend on logistics this month?"
The bot replies with real numbers from saved data
The user can correct or delete a transaction they just added
The system supports multiple categories for both income and expenses, and the user can create custom ones
The bot handles ambiguous or incomplete input intelligently
If the user says something like "50,000 received today" without a category — the bot should decide how to handle it. Ask? Make a smart guess? That's your call.
It should never silently save wrong data or crash on unclear input
Part 2 — Web Dashboard
A multi-page web application — not a single scrollable page
Overview page with key metrics and recent activity
Transactions page — full list with filters and search
Analytics page — charts and breakdowns
Categories management page
The Overview page shows what matters at a glance
Total income, total expenses, and net for the current period
Comparison with the previous period (e.g. this month vs last month)
A quick-add form — the user should be able to log a transaction without opening Telegram
The Transactions page is fully functional
Filter by date range, category, and type
Inline edit and delete for any entry
The Analytics page should give the business owner a clear understanding of where their money is going and where it's coming from — how you present this is up to you
Data from the Telegram bot appears in the dashboard automatically — always in sync
The app has a proper onboarding experience for a brand new user
What does someone see when they open this for the very first time with no data?
Empty states should guide — not confuse
One feature we didn't ask for
— build something you think this type of business genuinely needs. It will be evaluated.
⚠ UX Warning
A dashboard that works but looks like a generic template will not pass review. We build products for real businesses. The interface should feel polished, intentional, and trustworthy. Pay attention to how information is organized, how data is presented, and how the layout guides the user — not just whether the numbers show up.
🌟 Bonus — We Highly Rate This
The requirements above are the minimum. You are not just allowed to go beyond them — we actively want you to. Any feature, detail, flow, or idea you add on top of what's written here will be rated separately and weighted heavily in our evaluation. The candidates who impress us most are always the ones who saw a problem we didn't mention and solved it anyway. Show us how you think when nobody is telling you what to build.
What We Leave Open to You
What language does the bot respond in? What default categories make sense for a small Uzbek business? How do you handle currency? How does the dashboard feel on first open — before any data exists? What is your one extra feature, and why did you choose it? These are your decisions. Make them deliberately.


## Texnik Stack
- **Framework:** php ilg'or.
- **Framework:** Laravel 12.
- **Bot:** Telegram Bot SDK (irazasyed/telegram-bot-sdk) + OpenAI API (Whisper uchun).
- **Frontend:** Laravel uchun mos tailwind yoki o'zingiz yaxshi bilgan templateni tanlang va uni qayd eting.
- **Database:** PostgreSQL.
- **Queue:** Redis (Ovozli xabarlarni qayta ishlash uchun).