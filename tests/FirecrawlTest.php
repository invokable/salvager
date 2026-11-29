<?php

declare(strict_types=1);

namespace Tests;

use Firecrawl\Client\FirecrawlClient;
use Firecrawl\Models\ScrapeOptions;
use Revolution\Salvager\Facades\Salvager;

class FirecrawlTest extends TestCase
{
    public function test_firecrawl()
    {
        $url = 'https://example.com/';

        Salvager::firecrawl(function (FirecrawlClient $firecrawl) use (&$url, &$markdown, &$html) {
            $doc = $firecrawl->scrape(
                $url,
                ScrapeOptions::with(
                    formats: ['markdown', 'rawHtml'],
                    waitFor: 5000,
                ),
            );

            $markdown = $doc->getMarkdown();
            $html = $doc->getRawHtml();
        });

        $this->assertStringContainsString('example', $markdown);
        $this->assertStringContainsString('<head>', $html);
    }
}
