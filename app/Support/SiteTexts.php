<?php

namespace App\Support;

use App\Models\SiteContent;

/**
 * Editable page texts. Defaults live here; rows in `site_contents` override them.
 */
class SiteTexts
{
    /**
     * @return array<string, array{group: string, label: string, multiline: bool, en: string, ar: string}>
     */
    public static function definitions(): array
    {
        return [
            'hero.eyebrow' => self::text('Hero', 'Eyebrow line', 'VERTEX International Medical Education & Professional Development Academy', 'أكاديمية VERTEX الدولية للتعليم الطبي والتطوير المهني'),
            'hero.title_a' => self::text('Hero', 'Title (first line)', 'Where Medical Knowledge', 'حيث تتحول المعرفة الطبية'),
            'hero.title_b' => self::text('Hero', 'Title (highlighted line)', 'Becomes Excellence.', 'إلى تميّز.'),
            'hero.lead' => self::text('Hero', 'Intro paragraph', 'The educational arm of the Egyptian Society for Laboratory Quality and Patient Safety (ELQS), advancing medical education and professional competence.', 'الذراع التعليمي للجمعية المصرية لجودة المختبرات وسلامة المرضى (ELQS)، للارتقاء بالتعليم الطبي والكفاءة المهنية.', true),

            'about.eyebrow' => self::text('About us', 'Eyebrow', 'Who are we?', 'من نحن'),
            'about.title' => self::text('About us', 'Title', 'VERTEX International Academy', 'أكاديمية VERTEX الدولية'),
            'about.p1' => self::text('About us', 'Paragraph 1', 'VERTEX International Medical Education & Professional Development Academy is the educational arm of the Egyptian Society for Laboratory Quality and Patient Safety (ELQS), established to advance medical education, elevate professional competence, and shape the future of healthcare through knowledge, innovation, and excellence.', 'تُعد أكاديمية VERTEX (الأكاديمية الدولية للتعليم الطبي والتطوير المهني) الذراع التعليمي للجمعية المصرية لجودة المختبرات وسلامة المرضى (ELQS) — وهي عضو في الاتحاد الدولي للكيمياء السريرية (IFCC)، والاتحاد الأفريقي للكيمياء السريرية (AFCC)، والاتحاد العربي للبيولوجيا السريرية (AFCB) — وقد أُنشئت بهدف تعزيز التعليم الطبي، والارتقاء بالكفاءة المهنية، وصياغة مستقبل الرعاية الصحية من خلال المعرفة والابتكار والتميز.', true),
            'about.p2' => self::text('About us', 'Paragraph 2', 'We believe that exceptional healthcare performance begins with exceptional professionals. That is why VERTEX Academy goes beyond traditional education, transforming scientific knowledge into practical expertise, professional competence, a continuous education journey and measurable impact on healthcare practice.', 'نؤمن بأن الأداء الاستثنائي في الرعاية الصحية يبدأ بوجود كوادر مهنية استثنائية؛ لذا تتجاوز أكاديمية VERTEX أساليب التعليم التقليدية، حيث تعمل على تحويل المعرفة العلمية إلى خبرة عملية وكفاءة مهنية، وتدعم رحلة التعلم المستمر، مما يترك أثراً ملموساً وقابلاً للقياس على ممارسات الرعاية الصحية.', true),
            'about.p3' => self::text('About us', 'Paragraph 3', 'Through evidence-based education, Continuing Medical Education (CME), Continuing Professional Development (CPD), hands-on training, and innovative learning experiences, we empower healthcare professionals to grow beyond their current capabilities, embrace evolving standards, and translate learning into better clinical practice and safer patient care.', 'ومن خلال التعليم القائم على الأدلة، والتعليم الطبي المستمر (CME)، والتطوير المهني المستمر (CPD)، والتدريب العملي، وتجارب التعلم المبتكرة؛ نمكّن المتخصصين في الرعاية الصحية من تجاوز قدراتهم الحالية، ومواكبة المعايير المتطورة، وتحويل ما تعلموه إلى ممارسات سريرية أفضل ورعاية أكثر أماناً للمرضى.', true),
            'about.p4' => self::text('About us', 'Paragraph 4', 'Our educational philosophy is built on the integration of knowledge, competence, quality, and innovation — moving from the foundation level to masterclasses and professional certification in different medical fields.', 'ترتكز فلسفتنا التعليمية على دمج المعرفة والكفاءة والجودة والابتكار، بدءاً من المستويات التأسيسية وصولاً إلى الدورات المتقدمة (Masterclasses) والحصول على الشهادات المهنية في مختلف المجالات الطبية.', true),
            'about.closing' => self::text('About us', 'Closing statement', "We don't simply educate healthcare professionals. We empower them to redefine excellence.", 'نحن لا نكتفي بتقديم التعليم للمتخصصين في الرعاية الصحية فحسب، بل نمكّنهم من إعادة تعريف مفهوم التميز.', true),
            'about.tagline' => self::text('About us', 'Tagline', 'VERTEX .. Educate. Innovate. Excel.', 'VERTEX .. تعليم. ابتكار. تميّز.'),

            'objectives.eyebrow' => self::text('Core objectives', 'Eyebrow', 'What drives us', 'ما الذي يحرّكنا'),
            'objectives.title' => self::text('Core objectives', 'Title', 'Core objectives', 'أهداف الأكاديمية'),

            'mission.title' => self::text('Mission & vision', 'Mission title', 'Mission', 'الرسالة'),
            'vision.title' => self::text('Mission & vision', 'Vision title', 'Vision', 'الرؤية'),
            'vision.text' => self::text('Mission & vision', 'Vision text', 'Bridging the gap between academic science and advanced scientific practice, and building generations of practitioners capable of leading the diagnostic transformation with competence and professionalism.', 'سد الفجوة بين العلوم الأكاديمية والممارسة العلمية المتقدمة، وبناء أجيال من الممارسين القادرين على قيادة التحول التشخيصي بكفاءة واحترافية.', true),

            'leadership.founder_label' => self::text('Leadership', "Founder's card label", "Founder's Message", 'كلمة المؤسِّسة'),
            'leadership.ceo_label' => self::text('Leadership', "CEO's card label", "CEO's Message", 'كلمة الرئيسة التنفيذية'),
            'leadership.watch_video' => self::text('Leadership', 'Video button label', 'Watch the message', 'شاهد الكلمة'),

            'advisory.eyebrow' => self::text('Advisory board', 'Eyebrow', 'Guidance', 'الإرشاد العلمي'),
            'advisory.title' => self::text('Advisory board', 'Title', 'Advisory board', 'المجلس الاستشاري'),
            'advisory.placeholder' => self::text('Advisory board', 'Empty spot label', 'To be announced', 'يُعلن قريبًا'),

            'experience.eyebrow' => self::text('Previous experiences', 'Eyebrow', 'Track record', 'خبراتنا السابقة'),
            'experience.title' => self::text('Previous experiences', 'Title', 'Our previous experiences', 'خبراتنا السابقة'),
            'experience.certifications' => self::text('Previous experiences', 'Certification programs heading', 'Professional certification programs', 'برامج الشهادات المهنية'),
            'experience.training' => self::text('Previous experiences', 'Training programs heading', 'Training and capacity building programs', 'برامج التدريب وبناء القدرات'),
            'experience.collaboration' => self::text('Previous experiences', '"In collaboration with" label', 'In collaboration with', 'بالتعاون مع'),
            'experience.reserve' => self::text('Previous experiences', 'Reservation button label', 'Reserve your seat', 'احجز مقعدك'),
            'experience.visit' => self::text('Previous experiences', 'Program link label', 'View program', 'عرض البرنامج'),

            'recognition.eyebrow' => self::text('International recognition', 'Eyebrow', 'Affiliations', 'العضويات'),
            'recognition.title' => self::text('International recognition', 'Title', 'International recognition', 'الاعتراف الدولي'),

            'partners.eyebrow' => self::text('Success partners', 'Eyebrow', 'Together', 'معًا'),
            'partners.title' => self::text('Success partners', 'Title', 'Success partners', 'شركاء النجاح'),

            'news.label' => self::text('News bar', 'Bar label', 'Latest news', 'آخر الأخبار'),

            'programs.eyebrow' => self::text('Programs page', 'Eyebrow', 'Education & development programs', 'برامج التعليم والتطوير'),
            'programs.title' => self::text('Programs page', 'Title', 'Our education and development programs', 'برامجنا التعليمية والتطويرية'),
            'programs.lead' => self::text('Programs page', 'Lead', 'Four specialized schools, focused short courses and free expert webinars.', 'أربع مدارس متخصصة، ودورات قصيرة مركّزة، وندوات مجانية مع الخبراء.', true),
            'programs.schools_title' => self::text('Programs page', 'Schools heading', 'Our schools and educational programs', 'مدارسنا وبرامجنا التعليمية'),
            'programs.short_courses_title' => self::text('Programs page', 'Short courses heading', 'Short courses', 'الدورات القصيرة'),
            'programs.webinars_title' => self::text('Programs page', 'Webinars heading', 'Experts free webinars', 'ندوات مجانية مع الخبراء'),
            'programs.webinars_empty' => self::text('Programs page', 'Webinars empty message', 'Upcoming webinars will be announced here soon.', 'سيتم الإعلان عن الندوات القادمة هنا قريبًا.', true),
            'programs.divisions_title' => self::text('Programs page', 'Divisions heading', 'Divisions', 'الأقسام'),
            'programs.divisions_empty' => self::text('Programs page', 'Divisions empty message', 'Divisions for this school will be published soon.', 'سيتم نشر أقسام هذه المدرسة قريبًا.', true),
            'programs.director' => self::text('Programs page', 'Scientific director label', 'Scientific director', 'المدير العلمي'),
            'programs.board' => self::text('Programs page', 'Scientific board label', 'Scientific board', 'المجلس العلمي'),
            'programs.online' => self::text('Programs page', 'Online education label', 'Online education (prerecorded courses)', 'التعليم عبر الإنترنت (دورات مسجلة)'),
            'programs.live' => self::text('Programs page', 'Live education label', 'Live virtual education (online webinars)', 'التعليم الافتراضي المباشر (ندوات عبر الإنترنت)'),
            'programs.diplomas' => self::text('Programs page', 'Diplomas label', 'Professional certification diplomas', 'دبلومات الشهادات المهنية'),

            'contact.eyebrow' => self::text('Contact', 'Eyebrow', 'Contact us', 'تواصل معنا'),
            'contact.title' => self::text('Contact', 'Title', 'Begin your VERTEX journey', 'ابدأ رحلتك مع VERTEX'),
            'contact.text' => self::text('Contact', 'Text', 'Enrollment guidance, partnerships, workshops, or accreditation support.', 'إرشاد للتسجيل والشراكات وورش العمل أو دعم الاعتماد.', true),
            'contact.email_1' => self::text('Contact', 'Email 1', 'admissions@vertex-academy.com', 'admissions@vertex-academy.com'),
            'contact.email_2' => self::text('Contact', 'Email 2', 'experts@vertex-academy.com', 'experts@vertex-academy.com'),
        ];
    }

    /**
     * Resolved texts for a locale (database value, then the other language, then the default).
     *
     * @return array<string, string>
     */
    public static function forLocale(string $locale): array
    {
        $stored = SiteContent::query()->get()->keyBy('key');
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $other = $locale === 'ar' ? 'en' : 'ar';
        $resolved = [];

        foreach (self::definitions() as $key => $definition) {
            $row = $stored->get($key);

            $resolved[$key] = match (true) {
                filled($row?->{"value_{$locale}"}) => $row->{"value_{$locale}"},
                $row !== null && blank($row->{"value_{$locale}"}) && filled($row->{"value_{$other}"}) => $row->{"value_{$other}"},
                default => $definition[$locale],
            };
        }

        return $resolved;
    }

    /**
     * Texts for the admin editor, grouped for display.
     *
     * @return list<array{group: string, fields: list<array{key: string, label: string, multiline: bool, value_en: string, value_ar: string}>}>
     */
    public static function forAdmin(): array
    {
        $stored = SiteContent::query()->get()->keyBy('key');
        $groups = [];

        foreach (self::definitions() as $key => $definition) {
            $row = $stored->get($key);

            $groups[$definition['group']][] = [
                'key' => $key,
                'label' => $definition['label'],
                'multiline' => $definition['multiline'],
                'value_en' => $row?->value_en ?? $definition['en'],
                'value_ar' => $row?->value_ar ?? $definition['ar'],
            ];
        }

        return collect($groups)
            ->map(fn (array $fields, string $group) => ['group' => $group, 'fields' => $fields])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array{en?: ?string, ar?: ?string}>  $values
     */
    public static function save(array $values): void
    {
        $definitions = self::definitions();

        foreach ($values as $key => $pair) {
            if (! isset($definitions[$key])) {
                continue;
            }

            SiteContent::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value_en' => $pair['en'] ?? null,
                    'value_ar' => $pair['ar'] ?? null,
                ],
            );
        }
    }

    /**
     * @return array{group: string, label: string, multiline: bool, en: string, ar: string}
     */
    private static function text(string $group, string $label, string $en, string $ar, bool $multiline = false): array
    {
        return [
            'group' => $group,
            'label' => $label,
            'multiline' => $multiline,
            'en' => $en,
            'ar' => $ar,
        ];
    }
}
