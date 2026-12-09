<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\Program;
use App\Models\School;
use App\Support\CoursePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * @var list<string>
     */
    private const PRICE_SORTS = ['price_asc', 'price_desc'];

    /**
     * Public listing of published courses, filtered by school, specialty (program), type and a search term.
     */
    public function index(Request $request): Response
    {
        $locale = app()->getLocale();
        $type = CourseType::tryFrom($request->string('type')->toString());
        $search = trim($request->string('q')->toString());
        $minPrice = $this->priceFilter($request, 'min_price');
        $maxPrice = $this->priceFilter($request, 'max_price');
        $sort = in_array($request->string('sort')->toString(), self::PRICE_SORTS, true) ? $request->string('sort')->toString() : null;

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $program = $request->filled('program')
            ? Program::query()->published()->find($request->integer('program'))
            : null;

        $school = $program?->school
            ?? ($request->filled('school')
                ? School::query()->published()->where('slug', $request->string('school')->toString())->first()
                : null);

        $courses = Course::query()
            ->published()
            ->with(['instructor', 'program.school'])
            ->withCount('enrollments')
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            ->when($program, fn (Builder $query) => $query->where('program_id', $program->id))
            ->when(
                ! $program && $school,
                fn (Builder $query) => $query->whereHas('program', fn (Builder $programs) => $programs->where('school_id', $school->id)),
            )
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $matches) use ($search): void {
                $matches->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhereHas('instructor', fn (Builder $instructors) => $instructors->where('name', 'like', "%{$search}%"));
            }))
            ->when($minPrice !== null, fn (Builder $query) => $query->whereRaw('COALESCE(price_cents, 0) >= ?', [(int) round($minPrice * 100)]))
            ->when($maxPrice !== null, fn (Builder $query) => $query->whereRaw('COALESCE(price_cents, 0) <= ?', [(int) round($maxPrice * 100)]))
            ->when(
                $sort !== null,
                fn (Builder $query) => $query->orderByRaw('COALESCE(price_cents, 0) '.($sort === 'price_desc' ? 'desc' : 'asc')),
            )
            ->latest('published_at')
            ->get()
            ->map(fn (Course $course) => CoursePresenter::toArray($course))
            ->values()
            ->all();

        return Inertia::render('Public/CoursesIndex', [
            'courses' => $courses,
            'schools' => $this->schoolFilters($locale),
            'filters' => [
                'type' => $type?->value,
                'school' => $school?->slug,
                'program' => $program?->id,
                'q' => $search !== '' ? $search : null,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'sort' => $sort,
            ],
            'priceRange' => $this->priceRange(),
            'types' => collect(CourseType::cases())->map(fn (CourseType $case) => [
                'value' => $case->value,
                'label' => $case->label(),
            ])->values()->all(),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Published schools with the specialties (programs) that have published courses, and how many each has.
     *
     * @return list<array{slug: string, title: string|null, count: int, programs: list<array{id: int, title: string|null, count: int}>}>
     */
    /**
     * Read a non-negative price bound (in whole currency units) from the query string.
     */
    protected function priceFilter(Request $request, string $key): ?float
    {
        if (! $request->filled($key) || ! is_numeric($request->input($key))) {
            return null;
        }

        return max(0, round((float) $request->input($key), 2));
    }

    /**
     * Lowest and highest published course price, in whole currency units.
     *
     * @return array{min: float, max: float}
     */
    protected function priceRange(): array
    {
        $prices = Course::query()->published()->selectRaw('MIN(COALESCE(price_cents, 0)) as low, MAX(COALESCE(price_cents, 0)) as high')->first();

        return [
            'min' => (float) (($prices?->low ?? 0) / 100),
            'max' => (float) (($prices?->high ?? 0) / 100),
        ];
    }

    protected function schoolFilters(string $locale): array
    {
        $coursesPerProgram = Course::query()
            ->published()
            ->whereNotNull('program_id')
            ->selectRaw('program_id, count(*) as total')
            ->groupBy('program_id')
            ->pluck('total', 'program_id');

        return School::query()
            ->published()
            ->ordered()
            ->with(['programs' => fn ($query) => $query->published()])
            ->get()
            ->map(function (School $school) use ($coursesPerProgram, $locale): array {
                $programs = $school->programs
                    ->filter(fn (Program $program) => $coursesPerProgram->has($program->id))
                    ->map(fn (Program $program) => [
                        'id' => $program->id,
                        'title' => $program->localized('name', $locale),
                        'count' => (int) $coursesPerProgram->get($program->id),
                    ])
                    ->values();

                return [
                    'slug' => $school->slug,
                    'title' => $school->localized('name', $locale),
                    'count' => (int) $programs->sum('count'),
                    'programs' => $programs->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Public course detail for visitors (published courses only).
     */
    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        $course->load(['instructor', 'program.school']);

        return Inertia::render('Public/CourseShow', [
            'course' => CoursePresenter::toArray($course),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'catalogHref' => $request->user()?->isStudent()
                ? route('student.courses.show', $course->slug)
                : route('login'),
        ]);
    }
}
