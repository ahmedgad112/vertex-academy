<?php

namespace Database\Seeders;

use App\Actions\Site\ImportSchoolsAndPrograms;
use App\Enums\SiteSection;
use App\Models\SiteItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SiteContentSeeder extends Seeder
{
    /**
     * Seed the site sections from the academy website document.
     * A section that already has items is left untouched, so admin edits are never overwritten.
     */
    public function run(): void
    {
        $this->seedCoreObjectives();
        $this->seedMissionPoints();
        $this->seedLeadership();
        $this->seedCertificationPrograms();
        $this->seedTrainingPrograms();
        $this->seedNews();
        $this->seedRecognitions();
        $this->seedPartners();
        $this->seedSchools();
        $this->seedShortCourses();

        // Schools and programs live in their own tables; this copies the seeded rows into them.
        app(ImportSchoolsAndPrograms::class)->handle();
    }

    private function seedCoreObjectives(): void
    {
        $this->seedSection(SiteSection::CoreObjectives, [
            [
                'title_en' => 'Structured Learning Pathways',
                'title_ar' => 'بناء مسارات تعليمية متدرجة ومتكاملة',
                'body_en' => 'To deliver progressive learning pathways for professional growth and career advancement.',
                'body_ar' => 'تقديم مسارات تعليمية وتدريبية متدرجة تدعم النمو المهني والتطور الوظيفي.',
            ],
            [
                'title_en' => 'Practice-Based Learning',
                'title_ar' => 'تحويل المعرفة النظرية إلى ممارسة عملية',
                'body_en' => 'To integrate theoretical knowledge with practical, hands-on professional training.',
                'body_ar' => 'ربط المعرفة النظرية بالتطبيق العملي من خلال التدريب المهني التطبيقي.',
            ],
            [
                'title_en' => 'Expert-Led Mentorship & Shadowing',
                'title_ar' => 'نقل الخبرات من خلال التوجيه والتدريب التخصصي',
                'body_en' => 'To provide immersive, hands-on learning through mentorship and shadowing industry leaders.',
                'body_ar' => 'تقديم تجربة تعلم عملية متميزة عبر التوجيه المباشر ومرافقة الخبراء والرواد في المجال.',
            ],
            [
                'title_en' => 'Professional Competency & Excellence',
                'title_ar' => 'بناء الكفاءات المهنية وتحقيق التميز',
                'body_en' => 'To prepare learners by developing practical skills and measurable competencies through certified, competency-based programs.',
                'body_ar' => 'إعداد المتدربين عبر تنمية مهاراتهم العملية وكفاءاتهم القابلة للقياس من خلال برامج معتمدة مبنية على الجدارات.',
            ],
        ]);
    }

    private function seedMissionPoints(): void
    {
        $this->seedSection(SiteSection::MissionPoints, [
            [
                'title_en' => 'Empowering healthcare professionals through CPD, evidence-based education, and hands-on training.',
                'title_ar' => 'تمكين الكوادر الصحية من خلال التطوير المهني المستمر (CPD)، والتعليم القائم على الدليل، والتدريب العملي التطبيقي.',
            ],
            [
                'title_en' => 'Advancing lifelong learning, professional excellence, quality, and international accreditation.',
                'title_ar' => 'تعزيز التعلم مدى الحياة، والتميز المهني، والجودة، والسعي نحو الاعتماد وفق المعايير الدولية.',
            ],
            [
                'title_en' => 'Building the knowledge, competencies, and confidence to deliver accurate, safe, and trusted patient care.',
                'title_ar' => 'بناء المعرفة والكفاءات والثقة اللازمة لتقديم رعاية صحية دقيقة، آمنة، وموثوقة للمرضى.',
            ],
        ]);
    }

    private function seedLeadership(): void
    {
        $this->seedSection(SiteSection::Leadership, [
            [
                'title_en' => 'Prof. Dr. Rania Elsharkawy',
                'title_ar' => 'أ.د. رانيا الشرقاوي',
                'subtitle_en' => 'Founder & Chairman',
                'subtitle_ar' => 'المؤسس ورئيس مجلس الإدارة',
                'body_en' => "Welcome to our Academy, where scientific excellence meets practical expertise in healthcare.\nWe are committed to bridging the gap between academic knowledge, clinical practice, and practical skills through Continuing Medical Education (CME), Continuing Professional Development (CPD), and hands-on training.\nThrough quality, innovation, and international standards, we empower healthcare professionals to advance with confidence, competence, and excellence.\nTogether, we foster a culture of lifelong learning, professional excellence, and safer patient care.",
                'body_ar' => "مرحبًا بكم في أكاديميتنا، حيث يلتقي التميز العلمي بالخبرة العملية في الرعاية الصحية.\nنسعى إلى سد الفجوة بين المعرفة الأكاديمية والممارسة الإكلينيكية والمهارات العملية من خلال التعليم الطبي المستمر (CME)، والتطوير المهني المستمر (CPD)، والتدريب العملي Hands-on.\nومن خلال الجودة والابتكار والمعايير الدولية، نمكّن الكوادر الصحية من التطور بثقة وكفاءة واقتدار.\nمعًا، نرسّخ ثقافة التعلّم مدى الحياة، والتميز المهني، وتعزيز سلامة المرضى.",
            ],
            [
                'title_en' => 'Dr. Amira Badr',
                'title_ar' => 'د. أميرة بدر',
                'subtitle_en' => 'Chief Executive Officer',
                'subtitle_ar' => 'الرئيس التنفيذي',
                'body_en' => "Advancing healthcare begins with empowering the professionals who shape it.\nThrough lifelong learning, hands-on excellence, and continuous professional development, we transform knowledge into lasting impact.\nTogether, we build a future defined by competence, innovation, quality, and international excellence.",
                'body_ar' => "يبدأ الارتقاء بالرعاية الصحية بتمكين الكوادر المهنية التي تصنع مستقبلها.\nومن خلال التعلم مدى الحياة، والتميز في التدريب العملي، والتطوير المهني المستمر، نحوّل المعرفة إلى أثر مستدام.\nمعًا، نبني مستقبلًا يرتكز على الكفاءة، والابتكار، والجودة، والتميز وفق المعايير الدولية.",
            ],
        ]);
    }

    private function seedCertificationPrograms(): void
    {
        if ($this->sectionHasItems(SiteSection::CertificationPrograms)) {
            return;
        }

        $rows = [
            [
                'title_en' => 'Quality Management and Accreditation Diploma',
                'title_ar' => 'دبلومة إدارة الجودة والاعتماد',
                'subtitle_en' => 'In collaboration with the Arab Academy for Science, Technology and Maritime Transport',
                'subtitle_ar' => 'بالتعاون مع الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري',
                'body_en' => 'Laboratory quality management and accreditation diploma for doctors.',
                'body_ar' => 'دبلومة إدارة جودة المختبرات والاعتماد للأطباء.',
                'image' => 'aast-quality-diploma.png',
                'waves' => ['Wave 1' => 'الدفعة الأولى', 'Wave 2' => 'الدفعة الثانية', 'Wave 3' => 'الدفعة الثالثة'],
            ],
            [
                'title_en' => 'Laboratory Diploma for Quality and Blood Bank',
                'title_ar' => 'دبلومة المختبرات للجودة وبنك الدم',
                'subtitle_en' => 'In collaboration with Sadat Academy for Management Sciences — for technologists',
                'subtitle_ar' => 'بالتعاون مع أكاديمية السادات للعلوم الإدارية — للفنيين',
                'body_en' => 'Laboratory diploma for quality and blood bank for technologists.',
                'body_ar' => 'دبلومة المختبرات للجودة وبنك الدم للفنيين.',
                'image' => null,
                'waves' => ['Wave 1' => 'الدفعة الأولى'],
            ],
        ];

        foreach ($rows as $index => $row) {
            $program = SiteItem::create([
                'section' => SiteSection::CertificationPrograms,
                'title_en' => $row['title_en'],
                'title_ar' => $row['title_ar'],
                'subtitle_en' => $row['subtitle_en'],
                'subtitle_ar' => $row['subtitle_ar'],
                'body_en' => $row['body_en'],
                'body_ar' => $row['body_ar'],
                'image_path' => $row['image'] ? $this->copyImage($row['image']) : null,
                'sort_order' => $index + 1,
            ]);

            $order = 1;

            foreach ($row['waves'] as $en => $ar) {
                SiteItem::create([
                    'section' => SiteSection::ProgramWaves,
                    'parent_id' => $program->id,
                    'title_en' => $en,
                    'title_ar' => $ar,
                    'sort_order' => $order++,
                ]);
            }
        }
    }

    private function seedTrainingPrograms(): void
    {
        $this->seedSection(SiteSection::TrainingPrograms, [
            [
                'title_en' => 'Comprehensive ISO 15189:22 Accreditation Program',
                'title_ar' => 'البرنامج الشامل لتطبيق الاعتماد وفق ISO 15189:2022',
                'image' => 'training-b1.jpeg',
            ],
            [
                'title_en' => 'Hands-on Verification Workshop for Quantitative and Qualitative Analysis',
                'title_ar' => 'ورشة عمل تطبيقية للتحقق من الفحوصات الكمية والنوعية',
                'image' => 'training-b2.jpeg',
            ],
            [
                'title_en' => 'Measurement Uncertainty in Medical Laboratories',
                'title_ar' => 'عدم اليقين في القياس بالمختبرات الطبية',
                'image' => 'training-b3.jpeg',
            ],
            [
                'title_en' => 'External Quality Assessment Based on Accreditation Standards ISO 15189, CAP, GAHAR',
                'title_ar' => 'التقييم الخارجي للجودة وفق معايير الاعتماد ISO 15189 وCAP وGAHAR',
                'image' => 'training-b4.jpeg',
            ],
        ]);
    }

    private function seedNews(): void
    {
        $this->seedSection(SiteSection::News, [
            [
                'title_en' => 'Graduation of Wave 7 — November',
                'title_ar' => 'تخريج الدفعة السابعة — نوفمبر',
                'body_en' => 'Photos from the graduation ceremony of Wave 7.',
                'body_ar' => 'صور من حفل تخريج الدفعة السابعة.',
            ],
        ]);
    }

    private function seedRecognitions(): void
    {
        $this->seedSection(SiteSection::Recognitions, [
            [
                'title_en' => 'IFCC',
                'title_ar' => 'IFCC',
                'subtitle_en' => 'International Federation of Clinical Chemistry and Laboratory Medicine',
                'subtitle_ar' => 'الاتحاد الدولي للكيمياء السريرية والطب المخبري',
                'image' => 'ifcc.png',
                'link_url' => 'https://ifcc.org',
            ],
            [
                'title_en' => 'AFCC',
                'title_ar' => 'AFCC',
                'subtitle_en' => 'African Federation of Clinical Chemistry',
                'subtitle_ar' => 'الاتحاد الأفريقي للكيمياء السريرية',
                'image' => 'afcc.jpeg',
            ],
            [
                'title_en' => 'AFCB',
                'title_ar' => 'AFCB',
                'subtitle_en' => 'Arab Federation of Clinical Biology',
                'subtitle_ar' => 'الاتحاد العربي للبيولوجيا السريرية',
                'image' => 'afcb.jpeg',
            ],
        ]);
    }

    private function seedPartners(): void
    {
        $this->seedSection(SiteSection::Partners, [
            [
                'title_en' => 'National Training Institute (Princess Fatma Academy)',
                'title_ar' => 'أكاديمية الأميرة فاطمة',
                'image' => 'national-training-institute.jpeg',
            ],
            [
                'title_en' => 'Arab Institute for Continuing Professional Development',
                'title_ar' => 'المعهد العربي للتطوير المهني المستمر',
                'image' => 'arab-institute-cpd.jpeg',
            ],
            [
                'title_en' => 'AASTMT — Arab Academy for Science, Technology and Maritime Transport',
                'title_ar' => 'الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري',
                'image' => 'aastmt.jpeg',
                'link_url' => 'https://aast.edu',
            ],
            [
                'title_en' => 'Sadat Academy for Management Sciences',
                'title_ar' => 'أكاديمية السادات للعلوم الإدارية',
                'image' => 'sadat-academy.jpeg',
            ],
            [
                'title_en' => 'BUC — Badr University in Cairo',
                'title_ar' => 'جامعة بدر بالقاهرة',
                'image' => 'buc.jpeg',
                'link_url' => 'https://buc.edu.eg',
            ],
        ]);
    }

    private function seedSchools(): void
    {
        if ($this->sectionHasItems(SiteSection::Schools)) {
            return;
        }

        $schools = [
            [
                'slug' => 'laboratory-medicine',
                'title_en' => 'Laboratory Medicine',
                'title_ar' => 'طب المختبرات',
                'body_en' => 'Clinical diagnostics, microbiology, hematology, molecular biology, and laboratory excellence.',
                'body_ar' => 'التشخيص السريري والميكروبيولوجيا وأمراض الدم والبيولوجيا الجزيئية وتميّز المختبرات.',
            ],
            [
                'slug' => 'quality-patient-safety-accreditation',
                'title_en' => 'Quality Management, Patient Safety and Accreditation',
                'title_ar' => 'الجودة وسلامة المرضى والاعتماد',
                'body_en' => 'Systems that protect patients and elevate institutional standards across healthcare.',
                'body_ar' => 'أنظمة تحمي المرضى وترتقي بمعايير المؤسسات في الرعاية الصحية.',
            ],
            [
                'slug' => 'healthcare-informatics-digital-health',
                'title_en' => 'Healthcare Informatics and Digital Health',
                'title_ar' => 'معلوماتية الرعاية الصحية والصحة الرقمية',
                'body_en' => 'Data, digital workflows, and intelligent systems for modern care delivery.',
                'body_ar' => 'البيانات وسير العمل الرقمي والأنظمة الذكية لتقديم رعاية حديثة.',
            ],
            [
                'slug' => 'management-leadership-governance',
                'title_en' => 'Management, Leadership and Governance',
                'title_ar' => 'الإدارة والقيادة والحوكمة',
                'body_en' => 'Leadership craft for healthcare institutions navigating complexity and change.',
                'body_ar' => 'صنعة القيادة لمؤسسات الرعاية الصحية في بيئات معقّدة ومتغيّرة.',
            ],
        ];

        $created = [];

        foreach ($schools as $index => $school) {
            $created[$school['slug']] = SiteItem::create([
                'section' => SiteSection::Schools,
                'sort_order' => $index + 1,
                ...$school,
            ]);
        }

        $this->seedLaboratoryDivisions($created['laboratory-medicine']);
    }

    private function seedLaboratoryDivisions(SiteItem $school): void
    {
        $divisions = [
            [
                'title_en' => 'Laboratory Quality Management and Accreditation',
                'title_ar' => 'إدارة جودة المختبرات والاعتماد',
                'body_en' => "Quality management and accreditation diploma for clinical pathologists\nLaboratory quality management and blood banking for non-doctors",
                'body_ar' => "دبلومة إدارة الجودة والاعتماد لأخصائيي الباثولوجيا الإكلينيكية\nدبلومة إدارة جودة المختبرات وبنوك الدم لغير الأطباء",
            ],
            [
                'title_en' => 'Clinical & Diagnostic Microbiology',
                'title_ar' => 'الميكروبيولوجيا السريرية والتشخيصية',
                'body_en' => 'Professional Diploma in Clinical Microbiology & Microbiology Laboratory Quality',
                'body_ar' => 'دبلومة مهنية في الميكروبيولوجيا السريرية وجودة معامل الميكروبيولوجيا',
            ],
            [
                'title_en' => 'Medical Genetics and Bioinformatics',
                'title_ar' => 'الوراثة الطبية والمعلوماتية الحيوية',
                'body_en' => 'Professional Diploma in Genetics and Precision Medicine',
                'body_ar' => 'دبلومة مهنية في الوراثة والطب الدقيق',
            ],
            [
                'title_en' => 'Clinical Parasitology',
                'title_ar' => 'الطفيليات السريرية',
                'body_en' => null,
                'body_ar' => null,
            ],
            [
                'title_en' => 'Applied and Diagnostic Hematology and Coagulation',
                'title_ar' => 'أمراض الدم التطبيقية والتشخيصية والتجلط',
                'body_en' => 'Professional Diploma in Clinical Hematology',
                'body_ar' => 'دبلومة مهنية في أمراض الدم السريرية',
            ],
            [
                'title_en' => 'Blood Transfusion',
                'title_ar' => 'نقل الدم',
                'body_en' => 'Professional Diploma in Blood Transfusion',
                'body_ar' => 'دبلومة مهنية في نقل الدم',
            ],
            [
                'title_en' => 'Molecular Biology and Genomics',
                'title_ar' => 'البيولوجيا الجزيئية والجينوميات',
                'body_en' => null,
                'body_ar' => null,
            ],
        ];

        foreach ($divisions as $index => $division) {
            SiteItem::create([
                'section' => SiteSection::Divisions,
                'parent_id' => $school->id,
                'sort_order' => $index + 1,
                ...$division,
            ]);
        }
    }

    private function seedShortCourses(): void
    {
        $this->seedSection(SiteSection::ShortCourses, [
            ['title_en' => 'Flow Cytometry from Basic to Clinical Practice', 'title_ar' => 'التدفق الخلوي من الأساسيات إلى الممارسة السريرية'],
            ['title_en' => 'Facility Design and Standards', 'title_ar' => 'تصميم المنشآت ومعاييرها'],
            ['title_en' => 'Clinical Parasitology', 'title_ar' => 'الطفيليات السريرية'],
            ['title_en' => 'Computerized Assisted Semen Analysis', 'title_ar' => 'التحليل المحوسب للسائل المنوي'],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function seedSection(SiteSection $section, array $rows): void
    {
        if ($this->sectionHasItems($section)) {
            return;
        }

        foreach ($rows as $index => $row) {
            $image = $row['image'] ?? null;
            unset($row['image']);

            SiteItem::create([
                'section' => $section,
                'sort_order' => $index + 1,
                'image_path' => $image ? $this->copyImage($image) : null,
                ...$row,
            ]);
        }
    }

    private function sectionHasItems(SiteSection $section): bool
    {
        return SiteItem::query()->where('section', $section->value)->exists();
    }

    private function copyImage(string $fileName): string
    {
        $target = "site/{$fileName}";
        $disk = Storage::disk(SiteItem::UPLOAD_DISK);

        if (! $disk->exists($target)) {
            $disk->put($target, File::get(database_path("seeders/assets/site/{$fileName}")));
        }

        return $target;
    }
}
