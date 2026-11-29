# Salvager

Tiny WebCrawler for Laravel using Playwright.

## Version 2

Version 2 has been reworked as a simple package that depends on Playwright. It only implements minimal functionality, since you can use [playwright-php/playwright](https://github.com/playwright-php/playwright) directly.

In addition, version 2.2 now supports the Vercel [agent-browser](https://github.com/vercel-labs/agent-browser).

Version 2.3 adds support for Firecrawl.

## Requirements
- PHP >= 8.3
- Laravel >= 12.x

## Installation

```shell
composer require revolution/salvager
```

### Playwright
Install Playwright browsers:
```shell
vendor/bin/playwright-install --browsers
```

Or install Playwright browsers with OS dependencies:
```shell
vendor/bin/playwright-install --with-deps
```

### Vercel agent-browser

#### Global installation and use Chromium binary
Install agent-browser and Chromium globally and run it as a Laravel Process.

> [!WARNING]
> This doesn't work with Vercel or Laravel Cloud. See below.

```shell
npm install -g agent-browser
agent-browser install

# Linux
agent-browser install --with-deps
```

```dotenv
# .env
SALVAGER_AGENT_BROWSER_PATH=/path/to/agent-browser
SALVAGER_AGENT_BROWSER_OPTIONS=
```

If you want to use custom Chromium binary `@sparticuz/chromium`, you can specify it in shell environment variables.

```dotenv
AGENT_BROWSER_EXECUTABLE_PATH=/tmp/chromium
```

```dotenv
# .env
SALVAGER_INSTALL_CHROMIUM="node ./scripts/install-chromium.js"
```

#### Local installation and use Cloud provider
You can also install agent-browser locally and use it with Cloud provider such as Browserbase or Browser Use.

This should work on Vercel and Laravel Cloud, which cannot install OS deps.

Install in your Laravel project. Requires agent-browser v0.7.6 or later.
```shell
npm install agent-browser
```

```dotenv
# .env
SALVAGER_AGENT_BROWSER_PATH="npx agent-browser"
SALVAGER_AGENT_BROWSER_OPTIONS=
```

Set it in the shell environment variables instead of .env.
```dotenv
AGENT_BROWSER_PROVIDER=browserbase
BROWSERBASE_PROJECT_ID="your-project-id"
BROWSERBASE_API_KEY="your-api-key"
```
```dotenv
AGENT_BROWSER_PROVIDER=browseruse
BROWSER_USE_API_KEY="your-api-key"
```

Vercel also requires AGENT_BROWSER_SOCKET_DIR.
```dotenv
AGENT_BROWSER_SOCKET_DIR=/tmp/
```

I have confirmed that it works with Vercel and Browserbase.

### Firecrawl

[Firecrawl](https://www.firecrawl.dev/referral?rid=J38MMEFB) can be used without installing agent-browser or Chromium. Create a free account and obtain an API key.

Publish `config/firecrawl.php` (Optional)

```shell
php artisan vendor:publish --provider="Firecrawl\Laravel\FirecrawlServiceProvider"
```

```dotenv
FIRECRAWL_API_KEY=fc-your-api-key
```

## Usage

### Playwright

The browser will be terminated when you exit `Salvager::browse()`, so please obtain any necessary data within the `Salvager::browse()` closure. The Page object cannot be used outside of `Salvager::browse()`.

```php
use Revolution\Salvager\Facades\Salvager;
use Playwright\Page\Page;

class SalvagerController
{
    public function __invoke()
    {
         Salvager::browse(function (Page $page) use (&$url, &$text) {
            $page->goto('https://example.com/');
            $page->screenshot(config('salvager.screenshots').'example.png');

            $url = $page->url();
            $text = $page->locator('p')->first()->innerText();
        });

        dump($url);
        dump($text);
    }
}
```

If you want more control, just launch the browser with `Salvager::launch()`.

```php
use Playwright\Browser\BrowserContextInterface;
use Revolution\Salvager\Facades\Salvager;

/* @var BrowserContextInterface $browser */
$browser = Salvager::launch();

$page = $browser->newPage();
$page->goto('https://example.com/');
// Do something...

// Don't forget to close the browser
$page->close();
$browser->close();
```

### Vercel agent-browser

```php
use Revolution\Salvager\AgentBrowser;
use Revolution\Salvager\Facades\Salvager;

Salvager::agent(function (AgentBrowser $agent) use (&$url, &$text, &$html) {
    $agent->userAgent('Chromium');
    $agent->open('https://example.com/');
    $agent->screenshot(config('salvager.screenshots').'agent-test.png');

    $url = $agent->url();
    $text = $agent->text('p:last-of-type', '--json');
    $html = $agent->html('html');

    // Run any agent-browser command
    $result = $agent->run(command: '', args: '', options: '');

    // If you are using a cloud provider, it is recommended not to close manually.
    // $agent->close();
});
```

### Firecrawl

Since Firecrawl simply makes API calls, it can also be used with Laravel Cloud.

```php
use Firecrawl\Client\FirecrawlClient;
use Firecrawl\Models\Document;
use Firecrawl\Models\ScrapeOptions;
use Revolution\Salvager\Facades\Salvager;

Salvager::firecrawl(function (FirecrawlClient $firecrawl) use (&$url, &$markdown, &$html) {
    $doc = $firecrawl->scrape(
                $url,
                ScrapeOptions::with(
                    formats: ['markdown', 'rawHtml'],
                    waitFor: 5000,
                )
            );

    $markdown = $doc->getMarkdown();
    $html = $doc->getRawHtml();
});
```

## LICENSE
MIT  
