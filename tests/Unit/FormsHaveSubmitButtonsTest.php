<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * AppButton renders type="button" by default, so a save button inside a <form> must say type="submit",
 * or clicking it does nothing (this broke creating and editing users, courses, schools and more).
 */
class FormsHaveSubmitButtonsTest extends TestCase
{
    public function test_every_form_can_be_submitted(): void
    {
        $problems = [];
        $root = dirname(__DIR__, 2).'/resources/js';

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if ($file->getExtension() !== 'vue') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            preg_match_all('/<form\b[^>]*>(.*?)<\/form>/s', $source, $forms);

            foreach ($forms[1] as $index => $body) {
                $hasSubmit = str_contains($body, 'type="submit"')
                    || str_contains($body, '<PrimaryButton')
                    || preg_match('/<button\b(?![^>]*type="button")[^>]*>/', $body) === 1;

                if (! $hasSubmit) {
                    $problems[] = str_replace($root, 'resources/js', $file->getPathname()).' (form #'.($index + 1).')';
                }
            }
        }

        $this->assertSame([], $problems, 'These forms have no submit button (AppButton needs type="submit").');
    }
}
