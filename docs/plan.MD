                                                                                                                                                             
  🔴 Phase 5 — Telegram Bot + AI pipeline (asosiy spec talabi)                                                                                                
                                                                                                                                                              
  Bot moduli:                                                                                                                                                 
  - Webhook controller (signature verification, raw payload persist, queue-only)                                                                              
  - ProcessTelegramMessage job (queued)                                                                                                                       
  - State machine: awaiting amount / awaiting category / confirmed / cancelled                                                                              
  - Voice download → temp storage → Whisper                                                                                                                   
  - Inline keyboard yordamchilari (✅ Confirm, ✏️  Edit, 🗑 Delete, kategoriya tanlash)                                                                         
  - Reply formatter (uz/ru/en, lokalga qarab)                                                                                                                 
                                                                                                                                                              
  Ai moduli:                                                                                                                                                  
  - WhisperClient (audio → matn)                                                                                                                              
  - IntentClassifier (matn → {intent, slots})                                                                                                                 
  - AnswerGenerator (tool-calling Q&A)                                                                                                                      
  - Tools: GetTotalTool, ListTransactionsTool, BreakdownTool, ComparePeriodsTool                                                                              
  - Per-company kunlik OpenAI budget guard                                                                                                                    
                                                                                                                                                              
  Notification moduli:                                                                                                                                        
  - Telegram alert routing                                                                                                                                    
  - In-app notifications (forecast alert uchun)                                                                                                               
                                                                                                                                                            
  🟠 Phase 6 — Dashboard'dagi yetishmagan funksionallik                                                                                                       
                                                                                                                                                              
  - Quick-add transaction modal (kerak — spec'da KPI'da bor)                                                                                                  
  - Onboarding flow (Telegram bog'lash → kategoriya → birinchi tranzaksiya, ≤60 soniya)                                                                       
  - Custom category CRUD UI (hozir faqat ko'rinadi, qo'shish/o'chirish yo'q)                                                                                  
  - Inline transaction edit/delete + bulk actions                                                                                                             
  - CSV/Excel export (Transactions sahifasida)                                                                                                                
  - Member invitation UI (backend ready, view yo'q)                                                                                                           
  - Password reset + email verification (Laravel default'lari yo'q)                                                                                         
  - Dark mode toggle (TailAdmin'da bor, biz ulamadik)                                                                                                         
  - Mobile sidebar polish                                                                                                                                     
  - Overview empty state (yangi user uchun "sample data toggle")                                                                                              
                                                                                                                                                              
  🟡 Phase 7 — Cash-flow Forecast (bonus, spec'da og'ir baholaniydi)                                                                                          
                                                                                                                                                              
  - Recurring tranzaksiya detektor (oylik ijara, maosh, …)                                                                                                    
  - 30/60/90 kunlik proyeksiya                                                                                                                              
  - Min-balans porog'i + Telegram alert                                                                                                                       
  - Daily background job                                                                                                                                      
  - Overview'ga widget (line chart + confidence band)                                                                                                         
                                                                                                                                                              
  🟢 Phase 8 — Hardening & docs                                                                                                                             
                                                                                                                                                              
  - PHPStan level 8 — hali ishlatmadik, Eloquent generic'larga annotatsiya kerak                                                                              
  - docs/DB_SCHEMA.md yozilmagan (har bir jadval, FK, sample row, Mermaid ER)
  - Per-module docs docs/modules/*.md (Auth, Company, Category, Transaction, Analytics)                                                                       
  - API docs (Scribe, agar API ochilsa)                                                                                                                       
  - docs/DEPLOYMENT.md (VPS + Caddy + Let's Encrypt + GitHub Actions CI)                                                                                      
  - docs/CONTRIBUTING.md                                                                                                                                      
  - README.md                                                                                                                                                 
  - Security pass: webhook rate limit, signed Telegram updates, SQLi/XSS audit, CSRF                                                                          
  - Performance pass: Telescope/eager loading, slow query log                                                                                                 
  - Pre-commit hook (Pint + PHPStan + Pest)                                                                                                                   
                                                                                                                                                              
  ⚙️  Texnik qarz (hozir bor narsadan)                                                                                                                         
                                                                                                                                                            
  - tests/Pest.php da OpenAI::fake() va Telegram::fake() kommentlangan — Phase 5 da ulash kerak                                                               
  - Settings sahifasidagi Telegram deep-link config('services.telegram_bot.username') ga bog'liq, lekin config/services.php da o'sha kalit qo'shilmagan     
  - Form Request'lar yo'q — controller'lar inline validate() ishlatadi                                                                                        
  - API Resource class'lar yo'q (API hali ochilmagan, kerak emas)                                                                                             
                                                                                                                                                              
  ---                                                                                                                                                         
  Tavsiya: Phase 5 dan boshlash — bu spec'ning markaziy talabi (voice + matn → tranzaksiya). Bonus Forecast (Phase 7) ham og'ir baholanadi, lekin Bot         
  ishlamasa, demoda assesor uchun tushunarsiz bo'ladi. Phase 8 (PHPStan, DEPLOYMENT.md, README) — eng oxirida, deliverable holatga keltirish uchun.           
   
  Qaysi Phase'dan boshlayin?  



  ////


  1. Auth (Autentifikatsiya va Kirish)
[ ] Magic Link Login: Parolsiz, faqat email yoki Telegram orqali dashboardga kirish imkoniyati.

[ ] Telegram Identity Binding: Telegram foydalanuvchisini dashboarddagi profil bilan uzil-kesil bog‘lash (UUID orqali).

[ ] Session Management: Foydalanuvchi qaysi qurilmalardan kirganini ko‘rish va ularni masofadan chiqarib yuborish.

[ ] 2FA via Telegram: Dashboardga kirishda Telegram botga tasdiqlash kodi yuborish.

2. Company (Kompaniya va Jamoa)
[ ] Role-based Permissions: Accountant (faqat o‘qish/qo‘shish), Staff (faqat o‘zi qo‘shganini ko‘rish), Owner (full access).

[ ] Activity Log: Kompaniya sozlamalarini yoki tranzaksiyalarni kim o‘zgartirganini kuzatish (Audit trail).

[ ] Invite Links: Email orqali emas, maxsus link orqali jamoaga qo‘shilish (expiration date bilan).

[ ] Multi-Company Toggle: Bir foydalanuvchi bir necha biznesni bitta profildan boshqarishi.

3. Category (Kategoriyalar)
[ ] Category Mapping (AI): Noaniq xarajatlarni (masalan: "Lazzat oshi") avtomatik "Hospitality" kategoriyasiga biriktirish qoidalarini yaratish.

[ ] Parent/Child Categories: "Marketing" ostida "Instagram Ads", "Facebook Ads" kabi sub-kategoriyalar.

[ ] Icon & Color Picker: Har bir kategoriya uchun vizual identifikatorlar.

[ ] Archiving Categories: O‘chirish o‘rniga arxivlash (eski tranzaksiyalar tarixini buzmaslik uchun).

4. Transaction (Asosiy Ledger)
[ ] Attachment Support: Chek rasmlarini yoki PDF invoice'larni tranzaksiyaga biriktirish (S3 storage).

[ ] Soft Deletes: O‘chirilgan tranzaksiyalarni "Savat" (Trash) bo‘limidan qayta tiklash.

[ ] Bulk Actions: Bir vaqtning o‘zida bir nechta tranzaksiyani kategoriyasini o‘zgartirish yoki o‘chirish.

[ ] Currency Auto-conversion: Agar dollar bo‘lsa, o‘sha kundagi kurs bo‘yicha avtomat hisoblash (NBU API orqali).

5. Bot (Telegram Interfeysi)
[ ] Idempotency Guard: update_id orqali bir xil xabar ikki marta kelishining oldini olish.

[ ] Interactive Confirmation: Tranzaksiya qo‘shilgandan keyin "To‘g‘rimi?" deb so‘rab turuvchi Inline Buttonlar.

[ ] Progress Indicator: Ovoz yuklanayotgan yoki AI o‘ylayotgan vaqtda "Typing..." yoki "Uploading voice..." statusi.

[ ] Fallback Commands: /help, /report, /cancel (state'ni tozalash uchun).

6. Ai (OpenAI/Whisper/LLM)
[ ] Context-Aware Processing: "Bugun shunga yana 200 ming qo‘sh" desa, oxirgi tranzaksiyani context sifatida olish.

[ ] Multi-language Intent: Bir jumlaning o‘zida o‘zbek/rus/ingliz so‘zlari aralashsa ham tushunish (Code-switching).

[ ] Cost Logging: Har bir foydalanuvchi qancha token ishlatganini hisoblab borish (API xarajatlari nazorati).

[ ] Correction Learning: Foydalanuvchi "Yo‘q, bu maosh emas, ijara edi" desa, AI intent'ni qayta o‘rganishi.

7. Analytics (Tahlil va Grafika)
[ ] Advanced Filtering: Sana diapazoni, kategoriya, xodim va miqdor bo‘yicha murakkab filtrlar.

[ ] Comparison View: O‘tgan oyning shu sanasiga nisbatan xarajatlar dinamikasi.

[ ] Top Spenders/Sources: Qaysi kategoriya eng ko‘p "yeyapti" va qaysi manba eng ko‘p foyda keltiryapti.

[ ] Heatmap: Haftaning qaysi kunlari yoki soatlarida pul oqimi eng faol bo‘lishi.

8. Forecast (Bashorat qilish - Phase 7)
[ ] Subscription Detector: Takrorlanuvchi to‘lovlarni (ijara, internet, litsenziyalar) avtomat aniqlash.

[ ] Runway Calculator: Hozirgi xarajatlar tezligi (burn rate) bilan pul qachon tugashini hisoblash.

[ ] Goal Tracking: Masalan, "Mashina sotib olish" uchun har oy qancha tejash kerakligini ko‘rsatish.

[ ] Predictive Chart: Kelgusi 30 kunlik pul oqimini grafikda ko‘rsatish (Confidence interval bilan).

9. Notification (Bildirishnomalar)
[ ] Smart Alerts: Budjetning 80% qismi sarflanib bo‘lganda ogohlantirish.

[ ] Daily/Weekly Digest: Har kuni ertalab yoki yakshanba kuni kechqurun umumiy hisobotni Telegramga yuborish.

[ ] Login Alerts: Yangi qurilmadan kirilganda bildirishnoma.

[ ] Anomaly Detection: Kutilmagan katta xarajat (oddiy kundan 3-4 barobar ko‘p) bo‘lsa, darhol xabar berish.

10. Dashboard (Web UI/UX)
[ ] Quick-Add Shortcut: Klaviaturadagi bitta tugma (masalan: N) orqali tranzaksiya oynasini ochish.

[ ] Empty State Experience: Ma'lumot yo‘q joyda "Sample Data"ni yoqib ko‘rish imkoniyati (Demo uchun).

[ ] Skeleton Loaders: Ma'lumotlar yuklanguncha chiroyli ko‘rinib turishi.

[ ] Dark/Light Mode: Foydalanuvchi ko‘zini charchatmaslik uchun avtomatik o‘zgaruvchan mavzu.