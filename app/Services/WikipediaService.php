<?php
namespace App\Services;

use App\Models\GameRelease;
use DOMElement;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class WikipediaService
{
    private EntityManagerInterface $em;
    private array $output = [];

    /*
     * The keys of this array correspond to the names of articles on Wikipedia (converted to lowercase).
     * The values of each item is an array containing:
     *   element 0: user-readable abbreviation of platform
     *   element 1: the name of a setter in the GameRelease class (or, if set to an array, multiple setters)
     *
     * Note: if element 1 is set to null, it will be ignored when adding platforms to the GameRelease object.
     */
    private const array PLATFORM_MAP = [
        '3ds' => ['3DS', 'n3ds'],
        '3dsvc' => ['3DS', 'n3ds'],
        'amazon fire' => ['Mobile', 'mobile'],
        'amazon fire tv' => ['Fire TV', 'mobile'],
        'ami' => ['Amiga', null],
        'android' => ['Mobile', 'mobile'],
        'android (operating system)' => ['Mobile', 'mobile'],
        'apple watch' => ['Mobile', 'mobile'],
        'arcade' => ['Arcade', null],
        'atari vcs (2021 console)' => ['Atari VCS (2021)', null],
        'atrvcs' => ['Atari VCS (2021)', null],
        'browser game' => ['PC', 'pc'],
        'dc' => ['DC', null],
        'dos' => ['DOS', 'pc'],
        'dreamcast' => ['DC', null],
        'droid' => ['Mobile', 'mobile'],
        'ds' => ['DS', null],
        'dsiware' => ['DSi', null],
        'fire os' => ['Mobile', 'mobile'],
        'gamestick' => ['GameStick', null],
        'gb' => ['GB', null],
        'gen' => ['SMD', null],
        'gba' => ['GBA', null],
        'gbc' => ['GBC', null],
        'game boy advance' => ['GBA', null],
        'gc' => ['GCN', null],
        'gcn' => ['GCN', null],
        'google stadia' => ['Stadia', null],
        'htc vive' => ['Vive', ['pc', 'vr']],
        'ios' => ['Mobile', 'mobile'],
        'ios (apple)' => ['Mobile', 'mobile'],
        'iphone os' => ['Mobile', 'mobile'],
        'ipod' => ['Mobile', 'mobile'],
        'jag' => ['Jaguar', null],
        'jaguar' => ['Jaguar', null],
        'java me' => ['Java ME', null],
        'lin' => ['Linux', 'pc'],
        'linux' => ['Linux', 'pc'],
        'luna' => ['Luna', null],
        'mac' => ['macOS', 'pc'],
        'macintosh' => ['macOS', 'pc'],
        'macos' => ['macOS', 'pc'],
        'mac os' => ['macOS', 'pc'],
        'mac os x' => ['macOS', 'pc'],
        'mega drive' => ['SMD', null],
        'meta quest 3' => ['Quest', 'vr'],
        'microsoft windows' => ['PC', 'pc'],
        'mobile' => ['Mobile', 'mobile'],
        'mobile game' => ['Mobile', 'mobile'],
        'n-gage' => ['N-Gage', null],
        'n64' => ['N64', null],
        'nds' => ['DS', null],
        'new nintendo 3ds' => ['3DS', 'n3ds'],
        'nes' => ['NES', null],
        'neo' => ['Neo Geo', null],
        'neocd' => ['Neo Geo', null],
        'ngp' => ['NGP', null],
        'nintendo 3ds' => ['3DS', 'n3ds'],
        'nintendo ds' => ['DS', null],
        'nintendo dsi' => ['DS', null],
        'nintendo dsiware' => ['DS', null],
        'nintendo eshop' => ['eShop', null],
        'nintendo gamecube' => ['GCN', null],
        'nintendo switch' => ['Switch', 'switch'],
        'nintendo switch 2' => ['Switch 2', 'switch2'],
        'nintendo wii' => ['Wii', 'wii'],
        'ns' => ['Switch', 'switch'],
        'ns2' => ['Switch 2', 'switch2'],
        'nvidia shield' => ['Mobile', null],
        'os x' => ['macOS', 'pc'],
        'osx' => ['macOS', 'pc'],
        'oculus rift' => ['Rift', ['pc', 'vr']],
        'ouya' => ['Ouya', null],
        'pc' => ['PC', 'pc'],
        'ps' => ['PSX', null],
        'ps1' => ['PSX', null],
        'ps2' => ['PS2', null],
        'ps3' => ['PS3', 'ps3'],
        'ps4' => ['PS4', 'ps4'],
        'personal computer' => ['PC', 'pc'],
        'pico4' => ['Pico 4', 'vr'],
        'playstation' => ['PSX', null],
        'playstation 2' => ['PS2', null],
        'playstation 3' => ['PS3', 'ps3'],
        'playstation 4' => ['PS4', 'ps4'],
        'playstation 5' => ['PS5', 'ps5'],
        'playstation network' => ['PSN', 'psn'],
        'playstation portable' => ['PSP', null],
        'playstation vr' => ['PSVR', ['ps4', 'vr']],
        'playstation vita' => ['Vita', 'vita'],
        'psn' => ['PSN', 'psn'],
        'psp' => ['PSP', null],
        'psv' => ['Vita', 'vita'],
        'ps5' => ['PS5', 'ps5'],
        'psvr' => ['PSVR', ['ps4', 'vr']],
        'psvr2' => ['PSVR2', ['ps5', 'vr']],
        'quest' => ['Quest', 'vr'],
        'psvita' => ['Vita', 'vita'],
        'quest 3s' => ['Quest', 'vr'],
        'r-zone' => ['R-Zone', null],
        'retail and steam' => ['PC', 'pc'],
        'sat' => ['Saturn', null],
        'saturn' => ['Saturn', null],
        'smart speaker' => ['Mobile', 'mobile'],
        'smd' => ['SMD', null],
        'snes' => ['SNES', null],
        'stadia' => ['Stadia', null],
        'steam' => ['PC', 'pc'],
        'super nintendo entertainment system' => ['SNES', null],
        'tvos' => ['Mobile', 'mobile'],
        'vive' => ['Vive', ['pc', 'vr']],
        'valve index' => ['Index', ['pc', 'vr']],
        'virtual console' => ['VC', null],
        'web' => ['PC', 'pc'],
        'wii' => ['Wii', 'wii'],
        'wiiu' => ['Wii U', 'wiiu'],
        'wiiware' => ['Wii', 'wiiware'],
        'wii u' => ['Wii U', 'wiiu'],
        'win' => ['PC', 'pc'],
        'win95' => ['PC', 'pc'],
        'windows' => ['PC', 'pc'],
        'windows 10' => ['PC', 'pc'],
        'windows phone' => ['Mobile', 'mobile'],
        'windows phones' => ['Mobile', 'mobile'],
        'ws' => ['WonderSwan', null],
        'x360' => ['360', 'x360'],
        'xb360' => ['360', 'x360'],
        'xbla' => ['360', 'xbla'],
        'xbox' => ['Xbox', null],
        'xbox (console)' => ['Xbox', null],
        'xbox 360' => ['360', 'x360'],
        'xbox live arcade' => ['360', 'xbla'],
        'xbox one' => ['XB1', 'xb1'],
        'xbo' => ['XB1', 'xb1'],
        'xbox series x and series s' => ['XSX', 'xsx'],
        'xsx/s' => ['XSX', 'xsx'],
        'xbx/s' => ['XSX', 'xsx'],
    ];

    public function normalisePlatforms(array $gamePlatforms, array $platformMap): array
    {
        $normalisedPlatforms = [];

        foreach ($gamePlatforms as $platform) {
            if (!array_key_exists($platform, $platformMap)) {
                $this->output[] = '<fg=yellow>Unknown platform (' . $platform . ')</>';
            } elseif ($platformMap[$platform] !== null) {
                if (is_array($platformMap[$platform])) {
                    $normalisedPlatforms = array_merge($normalisedPlatforms, $platformMap[$platform]);
                } else {
                    $normalisedPlatforms[] = $platformMap[$platform];
                }
            }
        }

        $normalisedPlatforms = array_unique($normalisedPlatforms);

        sort($normalisedPlatforms);
        return $normalisedPlatforms;
    }

    /**
     * Downloads and parses the list of games for the year from Wikipedia, and returns a list of the games with their
     * associated platforms.
     * @param int $year A year between 1995 and the present.
     * @return array Returns an array where the key is the title of the game, and the values are an array of platforms
     *               the game was released on in that year.
     *
     * @throws Exception Throws an Exception if an unsupported year is specified, or when Wikipedia returns an error.
     */
    public function getGames(int $year): array
    {
        if ($year < 1995) {
            throw new Exception('Years before 1995 are not supported.');
        }
        if ($year >= 1997 && $year <= 2001) {
            $this->output[] = '<bg=red>Warning:</> articles between 1997 and 2001 contain a small number of games with incorrect platform data (the release date for some platforms is outside of ' . $year . ')';
        }
        if ($year > (int)date('Y')) {
            throw new Exception('Future years are not supported.');
        }

        // In late 2026, Wikipedia moved the release tables out of "{year} in video games" and into separate
        // "List of video games released in {year}" articles. Use the list article where it exists, and fall back to
        // the original article for years that haven't been split out.
        $crawler = $this->fetchArticle("List_of_video_games_released_in_{$year}");
        $games = $crawler ? $this->parseReleaseListLayout($crawler) : [];

        if (empty($games)) {
            $crawler = $this->fetchArticle("{$year}_in_video_games");
            if (!$crawler) {
                throw new Exception("Wikipedia doesn't have an article for {$year}_in_video_games.");
            }
            $games = $this->parseYearArticle($crawler, $year);
        }

        if (empty($games)) {
            throw new Exception('Unable to parse the list of games for ' . $year . '. This may be due to formatting changes in the Wikipedia article.');
        }

        return $games;
    }

    /**
     * Fetches the parsed HTML of a Wikipedia article.
     * @return Crawler|null Returns null if the article doesn't exist.
     * @throws Exception Throws an Exception when Wikipedia returns any other error.
     */
    private function fetchArticle(string $page): ?Crawler
    {
        $result = Http::withUserAgent('Vidya Gaem Awards/1.0 (vidya@vidyagaemawards.com)')
            ->get('https://en.wikipedia.org/w/api.php', [
                'action' => 'parse',
                'page' => $page,
                'prop' => 'text',
                'format' => 'json',
                'redirects' => 1,
            ])
            ->throw()
            ->json();

        if (isset($result['error'])) {
            if ($result['error']['code'] === 'missingtitle') {
                return null;
            }
            throw new Exception('Wikipedia returned an error: ' . $result['error']['info']);
        }

        $html = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $result['parse']['text']['*'] . '</body></html>';

        return new Crawler($html);
    }

    /**
     * Parses the "List of video games released in {year}" articles (2017 onwards, split out from the
     * "{year} in video games" articles in late 2026). Each month has a table with the columns
     * Release date / Title / Platform(s) / Type(s) / Genre(s) / Developer(s) / Publisher(s) / Ref. Platforms are
     * plain-text abbreviations (WIN, PS5, NS2, XBX/S, ...), and cells make heavy use of rowspan and colspan.
     *
     * The table of games without a release date ("Approximate date" instead of "Release date") is skipped.
     * @return array
     */
    private function parseReleaseListLayout(Crawler $crawler): array
    {
        $games = [];

        foreach ($crawler->filter('.wikitable') as $table) {
            $rows = (new Crawler($table))->filter('tr');
            if ($rows->count() === 0) {
                continue;
            }

            $headers = array_map(
                fn (?DOMElement $cell) => $cell ? strtolower($this->getCellText($cell)) : '',
                $this->expandRow($rows->getNode(0), $unused)
            );

            $titleColumn = array_search('title', $headers, true);
            $platformColumn = array_search('platform(s)', $headers, true);
            if ($platformColumn === false) {
                $platformColumn = array_search('platform', $headers, true);
            }

            if ($titleColumn === false || $platformColumn === false || !in_array('release date', $headers, true)) {
                continue;
            }

            $rowspans = [];
            foreach ($rows as $index => $row) {
                $cells = $this->expandRow($row, $rowspans);
                if ($index === 0 || !isset($cells[$titleColumn], $cells[$platformColumn]) || $cells[$titleColumn]->tagName !== 'td') {
                    continue;
                }

                $title = $this->getCellText($cells[$titleColumn]);
                // Remove region markers, such as "Suika Game Planet (WW)" or "Some Game (JP/AS)"
                $title = trim(preg_replace('/\s*\((?:[A-Z]{2,3}(?:\s*\/\s*[A-Z]{2,3})*)?\)$/', '', $title));
                if ($title === '') {
                    continue;
                }

                foreach ($this->getPlatformsFromCell($cells[$platformColumn]) as $platform) {
                    $games[$title][] = $platform;
                }
                $games[$title] ??= [];
            }
        }

        return $games;
    }

    /**
     * Converts a table row into an array of cells indexed by column, taking rowspan and colspan into account.
     * @param array|null $rowspans Tracks cells from earlier rows that span into later rows. Pass the same variable
     *                             for every row in the table.
     * @return array<int, DOMElement>
     */
    private function expandRow(DOMElement $row, ?array &$rowspans): array
    {
        $rowspans ??= [];
        $result = [];
        $column = 0;

        $fillSpannedCells = function () use (&$rowspans, &$result, &$column) {
            while (isset($rowspans[$column])) {
                $result[$column] = $rowspans[$column]['cell'];
                if (--$rowspans[$column]['remaining'] === 0) {
                    unset($rowspans[$column]);
                }
                $column++;
            }
        };

        foreach ($row->childNodes as $cell) {
            if (!$cell instanceof DOMElement || !in_array($cell->tagName, ['td', 'th'], true)) {
                continue;
            }

            $fillSpannedCells();

            $colspan = max(1, (int)$cell->getAttribute('colspan'));
            $rowspan = max(1, (int)$cell->getAttribute('rowspan'));

            for ($i = 0; $i < $colspan; $i++) {
                $result[$column] = $cell;
                if ($rowspan > 1) {
                    $rowspans[$column] = ['cell' => $cell, 'remaining' => $rowspan - 1];
                }
                $column++;
            }
        }

        // Any spanned cells after the last cell in this row
        while (!empty($rowspans) && $column <= max(array_keys($rowspans))) {
            $fillSpannedCells();
            $column++;
        }

        return $result;
    }

    /**
     * Returns the text of a table cell, without citation markers, footnotes or inline stylesheets.
     */
    private function getCellText(DOMElement $cell): string
    {
        $text = '';
        foreach ($cell->childNodes as $child) {
            if ($child instanceof DOMElement && ($child->tagName === 'style' || $child->tagName === 'sup')) {
                continue;
            }
            $text .= $child instanceof DOMElement ? $this->getCellText($child) : $child->textContent;
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Extracts the platform abbreviations from a cell, e.g. "WIN, PS5, XBX/S". Cells can also contain a list of
     * regional releases (e.g. "WW: WIN" / "JP: NS"), in which case the platforms for every region are returned.
     * @return string[]
     */
    private function getPlatformsFromCell(DOMElement $cell): array
    {
        $items = $cell->getElementsByTagName('li');
        $chunks = [];
        if ($items->length > 0) {
            foreach ($items as $item) {
                $chunks[] = $this->getCellText($item);
            }
        } else {
            $chunks[] = $this->getCellText($cell);
        }

        $platforms = [];
        foreach ($chunks as $chunk) {
            // Remove region prefixes, such as "WW:" or "JP/AS:"
            $chunk = preg_replace('/^[A-Z]{2,3}(?:\s*\/\s*[A-Z]{2,3})*:\s*/', '', $chunk);
            // Remove notes such as "SNES (Classic)"
            $chunk = preg_replace('/\(.*?\)/', '', $chunk);
            // Abbreviations never contain spaces, so also split on spaces and full stops to handle typos such as
            // "NS PS4" and "PS5. XBX/S"
            foreach (preg_split('/[\s,;.]+/', $chunk) as $platform) {
                $platform = strtolower(trim($platform));
                if ($platform !== '') {
                    $platforms[] = $platform;
                }
            }
        }

        return $platforms;
    }

    /**
     * Parses the release tables in the original "{year} in video games" articles.
     */
    private function parseYearArticle(Crawler $crawler, int $year): array
    {
        if ($year <= 2006 || $year === 2008 || $year === 2011) {
            return $this->parseSingleTableLayout($crawler, $year);
        }

        return $this->parseMultipleTableLayout($crawler, $year);
    }

    /**
     * This function supports the table style used from 1997 to 2006 (plus 2011).
     * @param Crawler $crawler
     * @param int $year
     * @return array
     */
    private function parseSingleTableLayout(Crawler $crawler, int $year): array
    {
        if ($year <= 1996 || $year === 2008) {
            // 1995 and 1996 have tables with more detail, but all the information we need is in the first three columns
            $columns = 3;
        } elseif ($year <= 2000 || $year == 2002) {
            // These years add an 'Arcade' column at the end
            $columns = 7;
        } elseif ($year === 2011) {
            // For some reason 2011 has a different column set to every other year (Date / Title / PC / Consoles)
            $columns = 4;
        } else {
            $columns = 6;
        }

        $tables = $crawler->filter('.wikitable.sortable');

        // Some articles have more tables containing information we don't care about
        if ($year === 2008) {
            $expectedTableCount = 3;
        } elseif ($year === 1999 || $year === 2000) {
            $expectedTableCount = 2;
        } else {
            $expectedTableCount = 1;
        }

        if ($tables->count() > $expectedTableCount) {
            throw new RuntimeException('Unexpected table count: ' . $tables->count());
        }

        $games = [];

        $rows = $tables->first()->filter('tr');
        /** @var DOMElement $row */
        foreach ($rows as $row) {
            $cells = $row->getElementsByTagName('td');

            if ($cells->length === 0) {
                continue;
            }

            $gameCell = 1;
            $modifier = 0;
            if ($cells->length < $columns) {
                $modifier = -1;
            }

            $element = $cells->item($gameCell + $modifier)->firstChild;
            if ($element->hasChildNodes()) {
                $title = $element->firstChild->textContent;
            } else {
                $title = $element->textContent;
            }

            for ($i = 2 + $modifier; $i < $columns + $modifier; $i++) {
                $text = trim($cells->item($i)->textContent);

                if (empty($text) || $text === 'N/A') {
                    continue;
                }
                if ($i === 2 && $year >= 1997) {
                    $games[$title][] = 'pc';
                    continue;
                } elseif ($i === 6) {
                    $games[$title][] = 'arcade';
                    continue;
                }

                $text = str_replace(';', ',', $text);
                // TODO: detect whether there's a year in parentheses that doesn't match the current year
                $text = preg_replace('/\(.*?\)/', '', $text);
                // Removes citation markers
                $text = preg_replace('/\[\d+]/', '', $text);
                $platforms = explode(', ', $text);

                foreach ($platforms as $platform) {
                    $platform = strtolower(str_replace('_', ' ', trim($platform)));
                    $games[$title][] = $platform;
                }
            }
        }

        return $games;
    }

    /**
     * This function supports the table style used from 2007 onwards (except for 2011).
     * @param Crawler $crawler
     * @param int $year
     * @return array
     */
    private function parseMultipleTableLayout(Crawler $crawler, int $year): array
    {
        if ($year <= 2014) {
            // 2015 added a sources column
            $modifier = -1;
        } elseif ($year <= 2016) {
            $modifier = 0;
        } elseif ($year <= 2018) {
            $modifier = 1;
        } elseif ($year <= 2019) {
            // 2019 added a publisher column
            $modifier = 2;
        } else {
            // 2021 added a developer column (it just never ends)
            $modifier = 3;
        }

        $tables = $crawler->filter('.wikitable')->reduce(function (Crawler $node) use ($year) {
            $cells = $node->filter('th');
            if ($cells->count() === 0) {
                $cells = $node->filter('tr:first-child td');
            }

            // Thses years have a simpler three column layout
            if ($year === 2007 || $year === 2009 || $year === 2010) {
                $titleCell = 1;
            } else {
                $titleCell = 2;
            }

            if (count($cells) < 3 || trim($cells->getNode($titleCell)->textContent) !== 'Title') {
                return false;
            } else {
                return true;
            }
        });

        $rows = $tables->filter('tr');
        $rowspanEffect = false;

        $games = [];

        /** @var DOMElement $row */
        foreach ($rows as $row) {
            $cells = $row->getElementsByTagName('td');

            if ($cells->length < (3 + $modifier)) {
                continue;
            }

            $gameCell = $cells->length - (3 + $modifier);

            if (preg_match('/^\d\d?$/', $cells->item($gameCell)->textContent)) {
                $gameCell++;
            }

            if ($year == 2007 && !$cells->item($gameCell)->hasChildNodes()) {
                $gameCell++;
            }

            if ($rowspanEffect) {
                $title = $rowspanEffect;
                $gameCell--;
                $rowspanEffect = false;
            } else {
                $element = $cells->item($gameCell)->firstChild;
                if ($element->hasChildNodes()) {
                    $title = $element->firstChild->textContent;
                } else {
                    $title = $element->textContent;
                }

                if (empty(trim($title))) {
                    continue;
                }

                // Workaround due a game that takes up two rows in the 2010 table
                if ($cells->item($gameCell)->hasAttribute('rowspan')) {
                    $rowspanEffect = $title;
                } else {
                    $rowspanEffect = false;
                }
            }

            $platforms = iterator_to_array($cells->item($gameCell + 1)->getElementsByTagName('a'));
            $platforms = array_map(function (DOMElement $e) {
                return str_replace('/wiki/', '', $e->getAttribute('href'));
            }, $platforms);

            foreach ($platforms as $platform) {
                $platform = strtolower(str_replace('_', ' ', $platform));
                $games[$title][] = $platform;
            }
        }
        return $games;
    }

    public function addGamesToGameReleaseTable(array $games, bool $deleteExisting = true): void
    {
        if ($deleteExisting) {
            $gamesToRemove = GameRelease::query()
                ->where('source', 'wikipedia')
                ->get();

            foreach ($gamesToRemove as $gameRelease) {
                $gameRelease->forceDelete();
            }
        }

        $doNotImport = GameRelease::query()
            ->onlyTrashed()
            ->where('source', 'wikipedia')
            ->get()
            ->pluck('name');

        array_walk($games, function (&$value) {
            $value = $this->normalisePlatforms($value, $this->getGameReleasePlatformMap());
        });
        ksort($games);

        foreach ($games as $title => $platforms) {
            if ($doNotImport->contains($title)) {
                continue;
            }

            $gameRelease = new GameRelease();
            $gameRelease->list = 'video-games';
            $gameRelease->name = $title;
            $gameRelease->url = 'https://en.wikipedia.org/wiki/' . urlencode(str_replace(' ', '_', $title));
            $gameRelease->source = 'wikipedia';
            $gameRelease->platforms = $platforms;

            foreach ($platforms as $platform) {
                if (!isset(GameRelease::PLATFORMS[$platform])) {
                    Log::warning("Unknown platform for game $title: $platform");
                }
            }

            $gameRelease->save();
        }
    }

    /**
     * Gets an array of strings that's suitable for using in a call to $autocompleter->setStrings.
     * @param array $games
     * @return string[]
     */
    public function getStringListForAutocompleter(array $games): array
    {
        array_walk($games, function (&$value) {
            $value = $this->normalisePlatforms($value, $this->getUserReadablePlatformMap());
        });

        ksort($games);

        $strings = [];

        foreach ($games as $title => $platforms) {
            $strings[] = $title . ' (' . implode(', ', $platforms) . ')';
        }

        return $strings;
    }

    public function getOutput(): array
    {
        return $this->output;
    }

    private function getUserReadablePlatformMap(): array
    {
        $map = [];
        foreach (self::PLATFORM_MAP as $platform => $values) {
            $map[$platform] = $values[0];
        }
        return $map;
    }

    private function getGameReleasePlatformMap(): array
    {
        $map = [];
        foreach (self::PLATFORM_MAP as $platform => $values) {
            $map[$platform] = $values[1];
        }
        return $map;
    }
}
