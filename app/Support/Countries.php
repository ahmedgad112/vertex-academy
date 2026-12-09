<?php

namespace App\Support;

class Countries
{
    /**
     * @return list<array{code: string, name: string, name_ar: string, dial_code: string}>
     */
    public static function all(): array
    {
        return [
            ['code' => 'EG', 'name' => 'Egypt', 'name_ar' => 'مصر', 'dial_code' => '+20'],
            ['code' => 'SA', 'name' => 'Saudi Arabia', 'name_ar' => 'السعودية', 'dial_code' => '+966'],
            ['code' => 'AE', 'name' => 'United Arab Emirates', 'name_ar' => 'الإمارات', 'dial_code' => '+971'],
            ['code' => 'KW', 'name' => 'Kuwait', 'name_ar' => 'الكويت', 'dial_code' => '+965'],
            ['code' => 'QA', 'name' => 'Qatar', 'name_ar' => 'قطر', 'dial_code' => '+974'],
            ['code' => 'BH', 'name' => 'Bahrain', 'name_ar' => 'البحرين', 'dial_code' => '+973'],
            ['code' => 'OM', 'name' => 'Oman', 'name_ar' => 'عُمان', 'dial_code' => '+968'],
            ['code' => 'JO', 'name' => 'Jordan', 'name_ar' => 'الأردن', 'dial_code' => '+962'],
            ['code' => 'LB', 'name' => 'Lebanon', 'name_ar' => 'لبنان', 'dial_code' => '+961'],
            ['code' => 'IQ', 'name' => 'Iraq', 'name_ar' => 'العراق', 'dial_code' => '+964'],
            ['code' => 'SY', 'name' => 'Syria', 'name_ar' => 'سوريا', 'dial_code' => '+963'],
            ['code' => 'PS', 'name' => 'Palestine', 'name_ar' => 'فلسطين', 'dial_code' => '+970'],
            ['code' => 'SD', 'name' => 'Sudan', 'name_ar' => 'السودان', 'dial_code' => '+249'],
            ['code' => 'LY', 'name' => 'Libya', 'name_ar' => 'ليبيا', 'dial_code' => '+218'],
            ['code' => 'TN', 'name' => 'Tunisia', 'name_ar' => 'تونس', 'dial_code' => '+216'],
            ['code' => 'DZ', 'name' => 'Algeria', 'name_ar' => 'الجزائر', 'dial_code' => '+213'],
            ['code' => 'MA', 'name' => 'Morocco', 'name_ar' => 'المغرب', 'dial_code' => '+212'],
            ['code' => 'TR', 'name' => 'Turkey', 'name_ar' => 'تركيا', 'dial_code' => '+90'],
            ['code' => 'GB', 'name' => 'United Kingdom', 'name_ar' => 'المملكة المتحدة', 'dial_code' => '+44'],
            ['code' => 'US', 'name' => 'United States', 'name_ar' => 'الولايات المتحدة', 'dial_code' => '+1'],
            ['code' => 'CA', 'name' => 'Canada', 'name_ar' => 'كندا', 'dial_code' => '+1'],
            ['code' => 'DE', 'name' => 'Germany', 'name_ar' => 'ألمانيا', 'dial_code' => '+49'],
            ['code' => 'FR', 'name' => 'France', 'name_ar' => 'فرنسا', 'dial_code' => '+33'],
            ['code' => 'IN', 'name' => 'India', 'name_ar' => 'الهند', 'dial_code' => '+91'],
            ['code' => 'PK', 'name' => 'Pakistan', 'name_ar' => 'باكستان', 'dial_code' => '+92'],
            ['code' => 'NG', 'name' => 'Nigeria', 'name_ar' => 'نيجيريا', 'dial_code' => '+234'],
            ['code' => 'KE', 'name' => 'Kenya', 'name_ar' => 'كينيا', 'dial_code' => '+254'],
            ['code' => 'ZA', 'name' => 'South Africa', 'name_ar' => 'جنوب أفريقيا', 'dial_code' => '+27'],
            ['code' => 'AU', 'name' => 'Australia', 'name_ar' => 'أستراليا', 'dial_code' => '+61'],
            ['code' => 'AF', 'name' => 'Afghanistan', 'name_ar' => 'أفغانستان', 'dial_code' => '+93'],
            ['code' => 'AL', 'name' => 'Albania', 'name_ar' => 'ألبانيا', 'dial_code' => '+355'],
            ['code' => 'AD', 'name' => 'Andorra', 'name_ar' => 'أندورا', 'dial_code' => '+376'],
            ['code' => 'AO', 'name' => 'Angola', 'name_ar' => 'أنغولا', 'dial_code' => '+244'],
            ['code' => 'AR', 'name' => 'Argentina', 'name_ar' => 'الأرجنتين', 'dial_code' => '+54'],
            ['code' => 'AM', 'name' => 'Armenia', 'name_ar' => 'أرمينيا', 'dial_code' => '+374'],
            ['code' => 'AT', 'name' => 'Austria', 'name_ar' => 'النمسا', 'dial_code' => '+43'],
            ['code' => 'AZ', 'name' => 'Azerbaijan', 'name_ar' => 'أذربيجان', 'dial_code' => '+994'],
            ['code' => 'BD', 'name' => 'Bangladesh', 'name_ar' => 'بنغلاديش', 'dial_code' => '+880'],
            ['code' => 'BY', 'name' => 'Belarus', 'name_ar' => 'بيلاروسيا', 'dial_code' => '+375'],
            ['code' => 'BE', 'name' => 'Belgium', 'name_ar' => 'بلجيكا', 'dial_code' => '+32'],
            ['code' => 'BJ', 'name' => 'Benin', 'name_ar' => 'بنين', 'dial_code' => '+229'],
            ['code' => 'BO', 'name' => 'Bolivia', 'name_ar' => 'بوليفيا', 'dial_code' => '+591'],
            ['code' => 'BA', 'name' => 'Bosnia and Herzegovina', 'name_ar' => 'البوسنة والهرسك', 'dial_code' => '+387'],
            ['code' => 'BW', 'name' => 'Botswana', 'name_ar' => 'بوتسوانا', 'dial_code' => '+267'],
            ['code' => 'BR', 'name' => 'Brazil', 'name_ar' => 'البرازيل', 'dial_code' => '+55'],
            ['code' => 'BN', 'name' => 'Brunei', 'name_ar' => 'بروناي', 'dial_code' => '+673'],
            ['code' => 'BG', 'name' => 'Bulgaria', 'name_ar' => 'بلغاريا', 'dial_code' => '+359'],
            ['code' => 'BF', 'name' => 'Burkina Faso', 'name_ar' => 'بوركينا فاسو', 'dial_code' => '+226'],
            ['code' => 'BI', 'name' => 'Burundi', 'name_ar' => 'بوروندي', 'dial_code' => '+257'],
            ['code' => 'KH', 'name' => 'Cambodia', 'name_ar' => 'كمبوديا', 'dial_code' => '+855'],
            ['code' => 'CM', 'name' => 'Cameroon', 'name_ar' => 'الكاميرون', 'dial_code' => '+237'],
            ['code' => 'TD', 'name' => 'Chad', 'name_ar' => 'تشاد', 'dial_code' => '+235'],
            ['code' => 'CL', 'name' => 'Chile', 'name_ar' => 'تشيلي', 'dial_code' => '+56'],
            ['code' => 'CN', 'name' => 'China', 'name_ar' => 'الصين', 'dial_code' => '+86'],
            ['code' => 'CO', 'name' => 'Colombia', 'name_ar' => 'كولومبيا', 'dial_code' => '+57'],
            ['code' => 'KM', 'name' => 'Comoros', 'name_ar' => 'جزر القمر', 'dial_code' => '+269'],
            ['code' => 'CG', 'name' => 'Congo', 'name_ar' => 'الكونغو', 'dial_code' => '+242'],
            ['code' => 'CD', 'name' => 'DR Congo', 'name_ar' => 'الكونغو الديمقراطية', 'dial_code' => '+243'],
            ['code' => 'CR', 'name' => 'Costa Rica', 'name_ar' => 'كوستاريكا', 'dial_code' => '+506'],
            ['code' => 'CI', 'name' => "Côte d'Ivoire", 'name_ar' => 'ساحل العاج', 'dial_code' => '+225'],
            ['code' => 'HR', 'name' => 'Croatia', 'name_ar' => 'كرواتيا', 'dial_code' => '+385'],
            ['code' => 'CU', 'name' => 'Cuba', 'name_ar' => 'كوبا', 'dial_code' => '+53'],
            ['code' => 'CY', 'name' => 'Cyprus', 'name_ar' => 'قبرص', 'dial_code' => '+357'],
            ['code' => 'CZ', 'name' => 'Czechia', 'name_ar' => 'التشيك', 'dial_code' => '+420'],
            ['code' => 'DK', 'name' => 'Denmark', 'name_ar' => 'الدنمارك', 'dial_code' => '+45'],
            ['code' => 'DJ', 'name' => 'Djibouti', 'name_ar' => 'جيبوتي', 'dial_code' => '+253'],
            ['code' => 'DO', 'name' => 'Dominican Republic', 'name_ar' => 'جمهورية الدومينيكان', 'dial_code' => '+1'],
            ['code' => 'EC', 'name' => 'Ecuador', 'name_ar' => 'الإكوادور', 'dial_code' => '+593'],
            ['code' => 'ER', 'name' => 'Eritrea', 'name_ar' => 'إريتريا', 'dial_code' => '+291'],
            ['code' => 'EE', 'name' => 'Estonia', 'name_ar' => 'إستونيا', 'dial_code' => '+372'],
            ['code' => 'ET', 'name' => 'Ethiopia', 'name_ar' => 'إثيوبيا', 'dial_code' => '+251'],
            ['code' => 'FI', 'name' => 'Finland', 'name_ar' => 'فنلندا', 'dial_code' => '+358'],
            ['code' => 'GA', 'name' => 'Gabon', 'name_ar' => 'الغابون', 'dial_code' => '+241'],
            ['code' => 'GM', 'name' => 'Gambia', 'name_ar' => 'غامبيا', 'dial_code' => '+220'],
            ['code' => 'GE', 'name' => 'Georgia', 'name_ar' => 'جورجيا', 'dial_code' => '+995'],
            ['code' => 'GH', 'name' => 'Ghana', 'name_ar' => 'غانا', 'dial_code' => '+233'],
            ['code' => 'GR', 'name' => 'Greece', 'name_ar' => 'اليونان', 'dial_code' => '+30'],
            ['code' => 'GT', 'name' => 'Guatemala', 'name_ar' => 'غواتيمالا', 'dial_code' => '+502'],
            ['code' => 'GN', 'name' => 'Guinea', 'name_ar' => 'غينيا', 'dial_code' => '+224'],
            ['code' => 'HT', 'name' => 'Haiti', 'name_ar' => 'هايتي', 'dial_code' => '+509'],
            ['code' => 'HN', 'name' => 'Honduras', 'name_ar' => 'هندوراس', 'dial_code' => '+504'],
            ['code' => 'HU', 'name' => 'Hungary', 'name_ar' => 'المجر', 'dial_code' => '+36'],
            ['code' => 'IS', 'name' => 'Iceland', 'name_ar' => 'آيسلندا', 'dial_code' => '+354'],
            ['code' => 'ID', 'name' => 'Indonesia', 'name_ar' => 'إندونيسيا', 'dial_code' => '+62'],
            ['code' => 'IR', 'name' => 'Iran', 'name_ar' => 'إيران', 'dial_code' => '+98'],
            ['code' => 'IE', 'name' => 'Ireland', 'name_ar' => 'أيرلندا', 'dial_code' => '+353'],
            ['code' => 'IT', 'name' => 'Italy', 'name_ar' => 'إيطاليا', 'dial_code' => '+39'],
            ['code' => 'JM', 'name' => 'Jamaica', 'name_ar' => 'جامايكا', 'dial_code' => '+1'],
            ['code' => 'JP', 'name' => 'Japan', 'name_ar' => 'اليابان', 'dial_code' => '+81'],
            ['code' => 'KZ', 'name' => 'Kazakhstan', 'name_ar' => 'كازاخستان', 'dial_code' => '+7'],
            ['code' => 'KG', 'name' => 'Kyrgyzstan', 'name_ar' => 'قيرغيزستان', 'dial_code' => '+996'],
            ['code' => 'LV', 'name' => 'Latvia', 'name_ar' => 'لاتفيا', 'dial_code' => '+371'],
            ['code' => 'LS', 'name' => 'Lesotho', 'name_ar' => 'ليسوتو', 'dial_code' => '+266'],
            ['code' => 'LR', 'name' => 'Liberia', 'name_ar' => 'ليبيريا', 'dial_code' => '+231'],
            ['code' => 'LT', 'name' => 'Lithuania', 'name_ar' => 'ليتوانيا', 'dial_code' => '+370'],
            ['code' => 'LU', 'name' => 'Luxembourg', 'name_ar' => 'لوكسمبورغ', 'dial_code' => '+352'],
            ['code' => 'MG', 'name' => 'Madagascar', 'name_ar' => 'مدغشقر', 'dial_code' => '+261'],
            ['code' => 'MW', 'name' => 'Malawi', 'name_ar' => 'مالاوي', 'dial_code' => '+265'],
            ['code' => 'MY', 'name' => 'Malaysia', 'name_ar' => 'ماليزيا', 'dial_code' => '+60'],
            ['code' => 'MV', 'name' => 'Maldives', 'name_ar' => 'جزر المالديف', 'dial_code' => '+960'],
            ['code' => 'ML', 'name' => 'Mali', 'name_ar' => 'مالي', 'dial_code' => '+223'],
            ['code' => 'MT', 'name' => 'Malta', 'name_ar' => 'مالطا', 'dial_code' => '+356'],
            ['code' => 'MR', 'name' => 'Mauritania', 'name_ar' => 'موريتانيا', 'dial_code' => '+222'],
            ['code' => 'MU', 'name' => 'Mauritius', 'name_ar' => 'موريشيوس', 'dial_code' => '+230'],
            ['code' => 'MX', 'name' => 'Mexico', 'name_ar' => 'المكسيك', 'dial_code' => '+52'],
            ['code' => 'MD', 'name' => 'Moldova', 'name_ar' => 'مولدوفا', 'dial_code' => '+373'],
            ['code' => 'MN', 'name' => 'Mongolia', 'name_ar' => 'منغوليا', 'dial_code' => '+976'],
            ['code' => 'ME', 'name' => 'Montenegro', 'name_ar' => 'الجبل الأسود', 'dial_code' => '+382'],
            ['code' => 'MZ', 'name' => 'Mozambique', 'name_ar' => 'موزمبيق', 'dial_code' => '+258'],
            ['code' => 'MM', 'name' => 'Myanmar', 'name_ar' => 'ميانمار', 'dial_code' => '+95'],
            ['code' => 'NA', 'name' => 'Namibia', 'name_ar' => 'ناميبيا', 'dial_code' => '+264'],
            ['code' => 'NP', 'name' => 'Nepal', 'name_ar' => 'نيبال', 'dial_code' => '+977'],
            ['code' => 'NL', 'name' => 'Netherlands', 'name_ar' => 'هولندا', 'dial_code' => '+31'],
            ['code' => 'NZ', 'name' => 'New Zealand', 'name_ar' => 'نيوزيلندا', 'dial_code' => '+64'],
            ['code' => 'NI', 'name' => 'Nicaragua', 'name_ar' => 'نيكاراغوا', 'dial_code' => '+505'],
            ['code' => 'NE', 'name' => 'Niger', 'name_ar' => 'النيجر', 'dial_code' => '+227'],
            ['code' => 'KP', 'name' => 'North Korea', 'name_ar' => 'كوريا الشمالية', 'dial_code' => '+850'],
            ['code' => 'MK', 'name' => 'North Macedonia', 'name_ar' => 'مقدونيا الشمالية', 'dial_code' => '+389'],
            ['code' => 'NO', 'name' => 'Norway', 'name_ar' => 'النرويج', 'dial_code' => '+47'],
            ['code' => 'PA', 'name' => 'Panama', 'name_ar' => 'بنما', 'dial_code' => '+507'],
            ['code' => 'PY', 'name' => 'Paraguay', 'name_ar' => 'باراغواي', 'dial_code' => '+595'],
            ['code' => 'PE', 'name' => 'Peru', 'name_ar' => 'بيرو', 'dial_code' => '+51'],
            ['code' => 'PH', 'name' => 'Philippines', 'name_ar' => 'الفلبين', 'dial_code' => '+63'],
            ['code' => 'PL', 'name' => 'Poland', 'name_ar' => 'بولندا', 'dial_code' => '+48'],
            ['code' => 'PT', 'name' => 'Portugal', 'name_ar' => 'البرتغال', 'dial_code' => '+351'],
            ['code' => 'RO', 'name' => 'Romania', 'name_ar' => 'رومانيا', 'dial_code' => '+40'],
            ['code' => 'RU', 'name' => 'Russia', 'name_ar' => 'روسيا', 'dial_code' => '+7'],
            ['code' => 'RW', 'name' => 'Rwanda', 'name_ar' => 'رواندا', 'dial_code' => '+250'],
            ['code' => 'SN', 'name' => 'Senegal', 'name_ar' => 'السنغال', 'dial_code' => '+221'],
            ['code' => 'RS', 'name' => 'Serbia', 'name_ar' => 'صربيا', 'dial_code' => '+381'],
            ['code' => 'SL', 'name' => 'Sierra Leone', 'name_ar' => 'سيراليون', 'dial_code' => '+232'],
            ['code' => 'SG', 'name' => 'Singapore', 'name_ar' => 'سنغافورة', 'dial_code' => '+65'],
            ['code' => 'SK', 'name' => 'Slovakia', 'name_ar' => 'سلوفاكيا', 'dial_code' => '+421'],
            ['code' => 'SI', 'name' => 'Slovenia', 'name_ar' => 'سلوفينيا', 'dial_code' => '+386'],
            ['code' => 'SO', 'name' => 'Somalia', 'name_ar' => 'الصومال', 'dial_code' => '+252'],
            ['code' => 'KR', 'name' => 'South Korea', 'name_ar' => 'كوريا الجنوبية', 'dial_code' => '+82'],
            ['code' => 'SS', 'name' => 'South Sudan', 'name_ar' => 'جنوب السودان', 'dial_code' => '+211'],
            ['code' => 'ES', 'name' => 'Spain', 'name_ar' => 'إسبانيا', 'dial_code' => '+34'],
            ['code' => 'LK', 'name' => 'Sri Lanka', 'name_ar' => 'سريلانكا', 'dial_code' => '+94'],
            ['code' => 'SE', 'name' => 'Sweden', 'name_ar' => 'السويد', 'dial_code' => '+46'],
            ['code' => 'CH', 'name' => 'Switzerland', 'name_ar' => 'سويسرا', 'dial_code' => '+41'],
            ['code' => 'TW', 'name' => 'Taiwan', 'name_ar' => 'تايوان', 'dial_code' => '+886'],
            ['code' => 'TJ', 'name' => 'Tajikistan', 'name_ar' => 'طاجيكستان', 'dial_code' => '+992'],
            ['code' => 'TZ', 'name' => 'Tanzania', 'name_ar' => 'تنزانيا', 'dial_code' => '+255'],
            ['code' => 'TH', 'name' => 'Thailand', 'name_ar' => 'تايلاند', 'dial_code' => '+66'],
            ['code' => 'TG', 'name' => 'Togo', 'name_ar' => 'توغو', 'dial_code' => '+228'],
            ['code' => 'TT', 'name' => 'Trinidad and Tobago', 'name_ar' => 'ترينيداد وتوباغو', 'dial_code' => '+1'],
            ['code' => 'TM', 'name' => 'Turkmenistan', 'name_ar' => 'تركمانستان', 'dial_code' => '+993'],
            ['code' => 'UG', 'name' => 'Uganda', 'name_ar' => 'أوغندا', 'dial_code' => '+256'],
            ['code' => 'UA', 'name' => 'Ukraine', 'name_ar' => 'أوكرانيا', 'dial_code' => '+380'],
            ['code' => 'UY', 'name' => 'Uruguay', 'name_ar' => 'الأوروغواي', 'dial_code' => '+598'],
            ['code' => 'UZ', 'name' => 'Uzbekistan', 'name_ar' => 'أوزبكستان', 'dial_code' => '+998'],
            ['code' => 'VE', 'name' => 'Venezuela', 'name_ar' => 'فنزويلا', 'dial_code' => '+58'],
            ['code' => 'VN', 'name' => 'Vietnam', 'name_ar' => 'فيتنام', 'dial_code' => '+84'],
            ['code' => 'YE', 'name' => 'Yemen', 'name_ar' => 'اليمن', 'dial_code' => '+967'],
            ['code' => 'ZM', 'name' => 'Zambia', 'name_ar' => 'زامبيا', 'dial_code' => '+260'],
            ['code' => 'ZW', 'name' => 'Zimbabwe', 'name_ar' => 'زيمبابوي', 'dial_code' => '+263'],
            ['code' => 'OTHER', 'name' => 'Other', 'name_ar' => 'أخرى', 'dial_code' => '+'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_column(self::all(), 'name');
    }

    /**
     * Country name in the current language, from its stored English name.
     */
    public static function label(?string $name, ?string $locale = null): ?string
    {
        if (blank($name)) {
            return null;
        }

        $locale ??= app()->getLocale();

        foreach (self::all() as $country) {
            if ($country['name'] === $name) {
                return $locale === Locale::ARABIC ? $country['name_ar'] : $country['name'];
            }
        }

        return $name;
    }

    /**
     * @return list<array{code: string, name: string, label: string, dial_code: string}>
     */
    public static function options(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return array_map(
            fn (array $country): array => [
                'code' => $country['code'],
                'name' => $country['name'],
                'label' => $locale === Locale::ARABIC ? $country['name_ar'] : $country['name'],
                'dial_code' => $country['dial_code'],
            ],
            self::all(),
        );
    }
}
