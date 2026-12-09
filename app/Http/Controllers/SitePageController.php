<?php

namespace App\Http\Controllers;

use App\Enums\SiteSection;
use App\Models\SiteItem;
use App\Support\SitePresenter;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Standalone public pages that used to be sections of the home page.
 */
class SitePageController extends Controller
{
    /**
     * @var list<SiteSection>
     */
    private const PEOPLE_SECTIONS = [SiteSection::Leadership, SiteSection::AdvisoryBoard];

    public function about(): Response
    {
        return $this->page('Site/About', SitePresenter::about(app()->getLocale()));
    }

    public function webinars(): Response
    {
        return $this->page('Site/Webinars', SitePresenter::webinars(app()->getLocale()));
    }

    public function leadership(): Response
    {
        return $this->page('Site/Leadership', SitePresenter::leadership(app()->getLocale()));
    }

    /**
     * Profile page of one leadership or advisory board member.
     */
    public function person(SiteItem $person): Response
    {
        abort_unless($person->is_published && in_array($person->section, self::PEOPLE_SECTIONS, true), 404);

        return $this->page('Site/Person', SitePresenter::person($person, app()->getLocale()));
    }

    public function experience(): Response
    {
        return $this->page('Site/Experience', SitePresenter::experience(app()->getLocale()));
    }

    public function news(): Response
    {
        return $this->page('Site/News', SitePresenter::news(app()->getLocale()));
    }

    public function faq(): Response
    {
        return $this->page('Site/Faq', SitePresenter::faq(app()->getLocale()));
    }

    public function contact(): Response
    {
        return $this->page('Site/Contact', SitePresenter::contact(app()->getLocale()));
    }

    /**
     * @param  array<string, mixed>  $site
     */
    private function page(string $component, array $site): Response
    {
        return Inertia::render($component, [
            'site' => $site,
            'canLogin' => true,
            'canRegister' => true,
        ]);
    }
}
