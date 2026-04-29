<?php

declare(strict_types=1);

namespace Modules\Bot\Services;

use App\Support\Money;
use Modules\Bot\DTOs\PendingTransaction;

/**
 * Pre-baked, localised user-facing strings.
 *
 * Lives as a flat class instead of resource files because we only need a
 * couple dozen strings and tight coupling between key and surface (e.g.
 * "summary line under a confirm prompt" is a paragraph, not a sentence). When
 * the catalog grows past ~50 strings, switch to standard `__('bot.foo')` and
 * load `lang/{uz,ru,en}/bot.php`.
 */
final class ReplyFormatter
{
    public function welcomeUnknown(string $locale): string
    {
        return match ($locale) {
            'ru' => "Привет 👋\nЧтобы пользоваться ботом, поделитесь номером телефона, к которому привязан ваш аккаунт.",
            'en' => "Hi 👋\nTo use this bot, share the phone number linked to your account.",
            default => "Salom 👋\nBotdan foydalanish uchun akkauntingizga bog'langan telefon raqamini ulashing.",
        };
    }

    public function shareContactButton(string $locale): string
    {
        return match ($locale) {
            'ru' => '📱 Поделиться номером',
            'en' => '📱 Share my number',
            default => '📱 Raqamni ulashish',
        };
    }

    public function welcomeKnown(string $locale, string $name): string
    {
        return match ($locale) {
            'ru' => "С возвращением, {$name}! Можете писать, говорить голосом или присылать чеки фотографиями.",
            'en' => "Welcome back, {$name}! Type, send a voice message, or photograph a receipt.",
            default => "Xush kelibsiz, {$name}! Yozishingiz, ovozli xabar yuborishingiz yoki chek rasmini jo'natishingiz mumkin.",
        };
    }

    public function phoneNotRecognised(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Этого номера нет в системе. Обратитесь к владельцу компании, чтобы вас добавили.',
            'en' => 'This number is not in the system. Ask your company owner to add you.',
            default => "Bu raqam tizimda topilmadi. Sizni qo'shishlari uchun kompaniya egasiga murojaat qiling.",
        };
    }

    public function pleaseShareContact(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Сначала поделитесь номером телефона.',
            'en' => 'Please share your phone number first.',
            default => 'Avval telefon raqamingizni ulashing.',
        };
    }

    public function clarificationRequired(string $locale, string $question): string
    {
        return match ($locale) {
            'ru' => "Уточните, пожалуйста: {$question}",
            'en' => "Could you clarify: {$question}",
            default => "Aniqlashtiring: {$question}",
        };
    }

    public function couldNotUnderstand(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Не понял. Напишите сумму и категорию, например: «Аренда 5 млн».',
            'en' => "Sorry, I didn't get that. Try: \"Rent 5 mln\" or ask a question like \"how much did we spend this month?\".",
            default => 'Tushunmadim. Masalan: "Ijara 5 mln" yoki savol bering: "Bu oy qancha sarfladik?".',
        };
    }

    public function transactionConfirmPrompt(string $locale, PendingTransaction $tx): string
    {
        $money = Money::fromMinor($tx->amountMinor, $tx->currency);
        $kind = $tx->type === 'income' ? $this->incomeWord($locale) : $this->expenseWord($locale);
        $category = $tx->categoryHint !== null ? "\n• {$this->categoryWord($locale)}: {$tx->categoryHint}" : '';
        $note = $tx->note !== null ? "\n• {$this->noteWord($locale)}: {$tx->note}" : '';
        $when = $tx->occurredOn !== null ? "\n• {$this->dateWord($locale)}: {$tx->occurredOn}" : '';

        return match ($locale) {
            'ru' => "Записать как {$kind}?\n• Сумма: {$money->format()}{$category}{$note}{$when}",
            'en' => "Save as {$kind}?\n• Amount: {$money->format()}{$category}{$note}{$when}",
            default => "{$kind} sifatida saqlaymi?\n• Summa: {$money->format()}{$category}{$note}{$when}",
        };
    }

    public function transactionSaved(string $locale, PendingTransaction $tx, int $transactionId): string
    {
        $money = Money::fromMinor($tx->amountMinor, $tx->currency);

        return match ($locale) {
            'ru' => "✅ Сохранено #{$transactionId} · {$money->format()}",
            'en' => "✅ Saved #{$transactionId} · {$money->format()}",
            default => "✅ Saqlandi #{$transactionId} · {$money->format()}",
        };
    }

    public function transactionCancelled(string $locale): string
    {
        return match ($locale) {
            'ru' => '🗑 Отменено.',
            'en' => '🗑 Cancelled.',
            default => '🗑 Bekor qilindi.',
        };
    }

    public function confirmLabel(string $locale): string
    {
        return match ($locale) {
            'ru' => '✅ Сохранить',
            'en' => '✅ Save',
            default => '✅ Tasdiqlash',
        };
    }

    public function cancelLabel(string $locale): string
    {
        return match ($locale) {
            'ru' => '🗑 Отмена',
            'en' => '🗑 Cancel',
            default => '🗑 Bekor qilish',
        };
    }

    public function processing(string $locale): string
    {
        return match ($locale) {
            'ru' => '⏳ Минутку…',
            'en' => '⏳ One moment…',
            default => '⏳ Bir soniya…',
        };
    }

    public function tooLong(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Сообщение слишком длинное. Попробуйте короче.',
            'en' => "That's too long. Try a shorter message.",
            default => 'Xabar juda uzun. Qisqaroq yuboring.',
        };
    }

    public function budgetExhausted(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Дневной лимит ИИ исчерпан. Завтра снова буду на связи.',
            'en' => "Today's AI budget is exhausted. I'll be back tomorrow.",
            default => 'Bugungi AI limiti tugadi. Ertaga yana xizmatdaman.',
        };
    }

    public function settingsHint(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Настройки доступны на сайте. Скоро добавим прямо в боте.',
            'en' => 'Settings live on the dashboard for now. Coming to the bot soon.',
            default => "Sozlamalar hozircha veb-sayt orqali. Botga ham tez orada qo'shamiz.",
        };
    }

    public function addExpenseHint(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Напишите или скажите голосом: «Аренда 5 млн», «Кофе 30 тыс».',
            'en' => 'Type or say it: "Rent 5 mln", "Coffee 30k".',
            default => 'Yozing yoki ovoz yuboring: "Ijara 5 mln", "Choy 30 ming".',
        };
    }

    public function addIncomeHint(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Напишите или скажите: «Поступление 1 млн», «Продажа 500 тыс».',
            'en' => 'Type or say: "Sale 500k", "Cash in 1 mln".',
            default => 'Yozing yoki ayting: "Tushum 1 mln", "Sotuv 500 ming".',
        };
    }

    public function genericError(string $locale): string
    {
        return match ($locale) {
            'ru' => 'Что-то пошло не так. Попробуйте ещё раз.',
            'en' => 'Something went wrong. Please try again.',
            default => "Xatolik yuz berdi. Iltimos qaytadan urinib ko'ring.",
        };
    }

    private function expenseWord(string $locale): string
    {
        return match ($locale) {
            'ru' => 'расход',
            'en' => 'expense',
            default => 'harajat',
        };
    }

    private function incomeWord(string $locale): string
    {
        return match ($locale) {
            'ru' => 'доход',
            'en' => 'income',
            default => 'daromad',
        };
    }

    private function categoryWord(string $locale): string
    {
        return match ($locale) {
            'ru' => 'категория',
            'en' => 'category',
            default => 'kategoriya',
        };
    }

    private function noteWord(string $locale): string
    {
        return match ($locale) {
            'ru' => 'примечание',
            'en' => 'note',
            default => 'izoh',
        };
    }

    private function dateWord(string $locale): string
    {
        return match ($locale) {
            'ru' => 'дата',
            'en' => 'date',
            default => 'sana',
        };
    }
}
