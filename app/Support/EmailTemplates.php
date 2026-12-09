<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\EmailTemplate;
use App\Models\User;

/**
 * Ready-made emails for the admin Send emails page, and the {placeholders} filled in for each recipient.
 */
class EmailTemplates
{
    /** Placeholder that gives each recipient a new password (and sets it on their account). */
    public const PASSWORD = '{password}';

    /** @var list<string> */
    public const PLACEHOLDERS = ['{name}', '{email}', '{login_url}', self::PASSWORD];

    /**
     * Built-in templates, each in English and Arabic.
     *
     * @return list<array{key: string, en: array{name: string, subject: string, body: string}, ar: array{name: string, subject: string, body: string}}>
     */
    public static function builtIn(): array
    {
        return [
            [
                'key' => 'login_details',
                'en' => [
                    'name' => 'Login details (new password)',
                    'subject' => 'Your Vertex Academy login details',
                    'body' => "Your account on Vertex International Academy is ready.\n\nEmail: {email}\nPassword: {password}\n\nSign in here: {login_url}\n\nFor your safety, please change this password from your profile after you sign in.",
                ],
                'ar' => [
                    'name' => 'بيانات الدخول (كلمة مرور جديدة)',
                    'subject' => 'بيانات الدخول إلى أكاديمية فيرتكس',
                    'body' => "حسابك على أكاديمية فيرتكس الدولية جاهز.\n\nالبريد الإلكتروني: {email}\nكلمة المرور: {password}\n\nسجّل الدخول من هنا: {login_url}\n\nحفاظًا على أمان حسابك، غيّر كلمة المرور من صفحتك الشخصية بعد تسجيل الدخول.",
                ],
            ],
            [
                'key' => 'announcement',
                'en' => [
                    'name' => 'General announcement',
                    'subject' => 'Important announcement from Vertex Academy',
                    'body' => "We would like to let you know that [write the announcement here].\n\nIf you have any questions, reply to this email or contact the academy.",
                ],
                'ar' => [
                    'name' => 'إعلان عام',
                    'subject' => 'إعلان مهم من أكاديمية فيرتكس',
                    'body' => "نود إبلاغكم بأن [اكتب الإعلان هنا].\n\nلأي استفسار، تواصلوا مع الأكاديمية.",
                ],
            ],
            [
                'key' => 'schedule_change',
                'en' => [
                    'name' => 'Schedule change',
                    'subject' => 'Change to your course schedule',
                    'body' => "Please note that the session of [course name] has moved from [old date and time] to [new date and time].\n\nThe place / link: [place or link].\n\nWe apologise for any inconvenience.",
                ],
                'ar' => [
                    'name' => 'تغيير موعد',
                    'subject' => 'تغيير في موعد الكورس',
                    'body' => "نحيطكم علمًا بأن محاضرة [اسم الكورس] تم نقلها من [الموعد القديم] إلى [الموعد الجديد].\n\nالمكان / الرابط: [المكان أو الرابط].\n\nنعتذر عن أي إزعاج.",
                ],
            ],
            [
                'key' => 'payment_reminder',
                'en' => [
                    'name' => 'Payment reminder',
                    'subject' => 'Reminder: course fees',
                    'body' => "This is a friendly reminder that the fees for [course name] are due by [date].\n\nYou can pay at the academy or through [payment method].\n\nIf you have already paid, please ignore this email.",
                ],
                'ar' => [
                    'name' => 'تذكير بالدفع',
                    'subject' => 'تذكير: رسوم الكورس',
                    'body' => "نذكّركم بأن رسوم [اسم الكورس] مستحقة قبل [التاريخ].\n\nيمكنكم الدفع في الأكاديمية أو عن طريق [طريقة الدفع].\n\nإذا كنتم قد دفعتم بالفعل، يرجى تجاهل هذه الرسالة.",
                ],
            ],
            [
                'key' => 'certificate_ready',
                'en' => [
                    'name' => 'Certificate ready',
                    'subject' => 'Your certificate is ready',
                    'body' => "Congratulations! Your certificate for [course name] is ready.\n\nSign in to download it: {login_url}",
                ],
                'ar' => [
                    'name' => 'الشهادة جاهزة',
                    'subject' => 'شهادتك جاهزة',
                    'body' => "مبروك! شهادتك في [اسم الكورس] أصبحت جاهزة.\n\nسجّل الدخول لتحميلها: {login_url}",
                ],
            ],
            [
                'key' => 'welcome',
                'en' => [
                    'name' => 'Welcome',
                    'subject' => 'Welcome to Vertex International Academy',
                    'body' => "Welcome to Vertex International Academy! We are glad to have you with us.\n\nYou can sign in any time with {email}: {login_url}",
                ],
                'ar' => [
                    'name' => 'ترحيب',
                    'subject' => 'أهلًا بك في أكاديمية فيرتكس الدولية',
                    'body' => "أهلًا بك في أكاديمية فيرتكس الدولية! يسعدنا انضمامك إلينا.\n\nيمكنك تسجيل الدخول في أي وقت بالبريد {email}: {login_url}",
                ],
            ],
        ];
    }

    /**
     * Templates admins saved themselves.
     *
     * @return list<array{id: int, name: string, subject: string, body: string}>
     */
    public static function saved(): array
    {
        return EmailTemplate::query()
            ->latest()
            ->get(['id', 'name', 'subject', 'body'])
            ->map(fn (EmailTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'subject' => $template->subject,
                'body' => $template->body,
            ])
            ->all();
    }

    public static function needsPassword(string ...$texts): bool
    {
        foreach ($texts as $text) {
            if (str_contains($text, self::PASSWORD)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fill the placeholders in a text for one recipient.
     */
    public static function render(string $text, User $user, ?string $password = null): string
    {
        return strtr($text, [
            '{name}' => (string) $user->name,
            '{email}' => (string) $user->email,
            '{login_url}' => self::loginUrl($user),
            self::PASSWORD => $password ?? '',
        ]);
    }

    public static function loginUrl(User $user): string
    {
        return match ($user->role) {
            UserRole::Admin => route('admin.login'),
            UserRole::Instructor => route('instructor.login'),
            default => route('student.login'),
        };
    }
}
