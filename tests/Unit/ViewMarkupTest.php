<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** An unclosed element lets Livewire's page update swallow the scripts that follow the component. */
class ViewMarkupTest extends TestCase
{
    public function test_every_component_view_closes_its_elements(): void
    {
        $root = dirname(__DIR__, 2) . '/resources/views/livewire';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $html = file_get_contents($file->getPathname());
            $this->assertSame(preg_match_all('/<div(?=[\s>])/', $html), substr_count($html, '</div>'), $file->getPathname());
        }
    }
}
