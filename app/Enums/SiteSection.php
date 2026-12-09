<?php

namespace App\Enums;

enum SiteSection: string
{
    case Leadership = 'leadership';
    case MissionPoints = 'mission_points';
    case CoreObjectives = 'core_objectives';
    case AdvisoryBoard = 'advisory_board';
    case CertificationPrograms = 'certification_programs';
    case ProgramWaves = 'program_waves';
    case TrainingPrograms = 'training_programs';
    case News = 'news';
    case Recognitions = 'recognitions';
    case Partners = 'partners';
    case Schools = 'schools';
    case Divisions = 'school_divisions';
    case ShortCourses = 'short_courses';
    case Webinars = 'webinars';
    case Faq = 'faq';

    public function label(): string
    {
        return match ($this) {
            self::Leadership => 'Founder & CEO messages',
            self::MissionPoints => 'Mission points',
            self::CoreObjectives => 'Core objectives',
            self::AdvisoryBoard => 'Advisory board',
            self::CertificationPrograms => 'Professional certification programs',
            self::ProgramWaves => 'Program waves (alumni photos & videos)',
            self::TrainingPrograms => 'Training & capacity building programs',
            self::News => 'Latest news (rolling bar)',
            self::Recognitions => 'International recognition',
            self::Partners => 'Success partners',
            self::Schools => 'Schools',
            self::Divisions => 'School divisions',
            self::ShortCourses => 'Short courses',
            self::Webinars => 'Experts free webinars',
            self::Faq => 'Frequently asked questions',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Leadership => 'Message, photo and video of the Founder and the CEO.',
            self::MissionPoints => 'The bullet points shown under "Mission".',
            self::CoreObjectives => 'Objectives with a picture beside each one.',
            self::AdvisoryBoard => 'Board members: name, affiliation and photo. Five to seven spots are shown.',
            self::CertificationPrograms => 'Diplomas with partner logo, flyer, link and alumni waves.',
            self::ProgramWaves => 'Waves of a certification program: photos, videos and alumni links.',
            self::TrainingPrograms => 'Workshops and training programs with flyer and reservation link.',
            self::News => 'Items shown in the rolling news bar under the hero.',
            self::Recognitions => 'International bodies with logo and website link.',
            self::Partners => 'Partner institutions with logo and website link.',
            self::Schools => 'The academy schools shown on the programs page.',
            self::Divisions => 'Divisions inside each school, with their diplomas.',
            self::ShortCourses => 'Focused short courses.',
            self::Webinars => 'Free expert webinars.',
            self::Faq => 'Questions and answers on the FAQ page, grouped by category.',
        };
    }

    /**
     * Retired sections moved to their own tables (schools and programs). Their old rows stay for
     * the divisions and waves that hang under them, but the website no longer reads their content.
     */
    public function isRetired(): bool
    {
        return match ($this) {
            self::Schools,
            self::CertificationPrograms,
            self::TrainingPrograms,
            self::ShortCourses => true,
            default => false,
        };
    }

    /**
     * Name of the public route that shows this section, or null when the website no longer reads it.
     */
    public function pageRoute(): ?string
    {
        return match ($this) {
            self::News => 'news',
            self::MissionPoints, self::CoreObjectives, self::Recognitions, self::Partners => 'about',
            self::Leadership, self::AdvisoryBoard => 'leadership',
            self::Webinars => 'webinars',
            self::Faq => 'faq',
            default => null,
        };
    }

    public function parent(): ?self
    {
        return match ($this) {
            self::ProgramWaves => self::CertificationPrograms,
            self::Divisions => self::Schools,
            default => null,
        };
    }

    /**
     * Form fields that apply to this section, keyed by field with the admin label.
     *
     * @return array<string, string>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Leadership => [
                'title' => 'Name',
                'subtitle' => 'Role',
                'body' => 'Message',
                'image' => 'Photo',
                'video' => 'Video link (YouTube / MP4)',
            ],
            self::MissionPoints => ['title' => 'Mission point'],
            self::CoreObjectives => [
                'title' => 'Objective title',
                'body' => 'Description',
                'image' => 'Picture',
            ],
            self::AdvisoryBoard => [
                'title' => 'Member name',
                'subtitle' => 'Affiliation',
                'image' => 'Photo',
                'link' => 'Profile link',
            ],
            self::CertificationPrograms => [
                'title' => 'Program title',
                'subtitle' => 'In collaboration with',
                'body' => 'Description',
                'image' => 'Flyer / logo',
                'link' => 'Program or reservation link',
                'video' => 'Video link',
            ],
            self::ProgramWaves => [
                'title' => 'Wave name',
                'body' => 'Notes',
                'image' => 'Photo',
                'link' => 'Alumni / album link',
                'video' => 'Video link',
            ],
            self::TrainingPrograms => [
                'title' => 'Program title',
                'body' => 'Description',
                'image' => 'Flyer',
                'link' => 'Reservation link',
            ],
            self::News => [
                'title' => 'Headline',
                'body' => 'Details',
                'image' => 'Photo',
                'link' => 'Link',
            ],
            self::Recognitions => [
                'title' => 'Short name (e.g. IFCC)',
                'subtitle' => 'Full name',
                'image' => 'Logo',
                'link' => 'Website',
            ],
            self::Partners => [
                'title' => 'Partner name',
                'subtitle' => 'Short description',
                'image' => 'Logo',
                'link' => 'Website',
            ],
            self::Schools => [
                'title' => 'School name',
                'body' => 'Short description',
                'image' => 'Picture',
            ],
            self::Divisions => [
                'title' => 'Division name',
                'subtitle' => 'Scientific director',
                'body' => 'Professional diplomas (one per line)',
                'link' => 'Division link',
            ],
            self::ShortCourses => [
                'title' => 'Course title',
                'body' => 'Description',
                'image' => 'Picture',
                'link' => 'Link',
            ],
            self::Webinars => [
                'title' => 'Webinar title',
                'subtitle' => 'Speaker',
                'body' => 'Description',
                'image' => 'Picture',
                'link' => 'Registration link',
            ],
            self::Faq => [
                'title' => 'Question',
                'subtitle' => 'Category (optional, groups questions together)',
                'body' => 'Answer',
            ],
        };
    }

    public function hasField(string $field): bool
    {
        return array_key_exists($field, $this->fields());
    }

    /**
     * @return list<array{value: string, label: string, description: string, parent: ?string}>
     */
    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $section) => [
            'value' => $section->value,
            'label' => $section->label(),
            'description' => $section->description(),
            'parent' => $section->parent()?->value,
        ])->all();
    }
}
