<?php
/**
 * SearchHighlight Bugfix Tests
 *
 * @package searchhighlight
 * @subpackage test
 */

class SearchhighlightBugfixTest extends SearchhighlightTestCase
{
    private $request;
    private $get;
    private $friendlyUrls;

    public function setUp(): void
    {
        parent::setUp();

        $this->request = $_REQUEST;
        $this->get = $_GET;
        $this->friendlyUrls = $this->modx->getOption('friendly_urls');

        // Don't depend on the system settings of the installation
        $this->searchhighlight->options = array_merge($this->searchhighlight->options, [
            'disabledTags' => 'head,form,select',
            'highlightClasses' => 'highlight',
            'searchedRequestKey' => 'searched',
            'searchtypeRequestKey' => 'searchtype',
            'searchTerms' => '<!--search_terms-->',
            'sections' => false,
            'sectionsStart' => '<!-- SearchHighlightStart -->',
            'sectionsEnd' => '<!-- SearchHighlightEnd -->',
        ]);
        $this->modx->resource = $this->modx->newObject(class_exists('MODX\Revolution\modResource') ? 'MODX\Revolution\modResource' : 'modResource');
        $this->modx->resource->set('id', $this->modx->getOption('site_start'));
    }

    public function tearDown(): void
    {
        $_REQUEST = $this->request;
        $_GET = $this->get;
        $this->modx->setOption('friendly_urls', $this->friendlyUrls);

        parent::tearDown();
    }

    /**
     * Highlight the request like the plugin does
     */
    private function highlight($text, $request)
    {
        $_GET = $_REQUEST = $request;
        $terms = $this->searchhighlight->getTerms('tplTermHighlight');
        $text = $this->searchhighlight->highlightTerms($text, $terms);
        return $this->searchhighlight->showTerms($text, 'tplSearchTerms');
    }

    private function mark($term, $class = 'highlight')
    {
        return '<span class="' . $class . '">' . $term . '</span>';
    }

    public function testMultipleSpaces()
    {
        $this->assertSame(
            '<p>' . $this->mark('foo') . ' ' . $this->mark('bar') . '</p>',
            $this->highlight('<p>foo bar</p>', ['searched' => ' foo  bar '])
        );
    }

    public function testInvalidRequestValues()
    {
        foreach ([['searched' => "\xff"], ['searched' => ['a']], ['searched' => ' ']] as $request) {
            $this->assertSame('<p>a</p>', $this->highlight('<p>a</p>', $request));
        }
    }

    public function testInvalidUtf8InThePageKeepsThePage()
    {
        $source = "<p>a \xff</p>";
        $this->assertSame($source, $this->highlight($source, ['searched' => 'a']));
    }

    public function testProtectedParts()
    {
        $source = '<!DOCTYPE foo><!-- foo --><script>var foo = "<b>foo</b>";</script><style>.foo {}</style>' .
            '<textarea>foo</textarea><a title="a > foo">x</a>';
        $this->assertSame($source, $this->highlight($source, ['searched' => 'foo']));
    }

    public function testDisabledTagNamesDontMatchLongerNames()
    {
        $this->searchhighlight->options['disabledTags'] = 'a';
        $this->assertSame(
            '<abbr>' . $this->mark('foo') . '</abbr><a href="#">foo</a>',
            $this->highlight('<abbr>foo</abbr><a href="#">foo</a>', ['searched' => 'foo'])
        );
    }

    public function testHtmlEntities()
    {
        $this->assertSame(
            '<p>A &amp; B ' . $this->mark('amp') . '</p>',
            $this->highlight('<p>A &amp; B amp</p>', ['searched' => 'amp'])
        );
        $this->assertSame(
            '<p>' . $this->mark('Caf&eacute;') . '</p>',
            $this->highlight('<p>Caf&eacute;</p>', ['searched' => 'café'])
        );
    }

    public function testMarkupOfTheChunkIsKept()
    {
        $this->assertSame(
            '<p>' . $this->mark('High') . '</p>',
            $this->highlight('<p>High</p>', ['searched' => 'high'])
        );
        $this->assertSame(
            '<p>' . $this->mark('Class') . '</p>',
            $this->highlight('<p>Class</p>', ['searched' => 'class'])
        );
    }

    public function testPlaceholderCharacters()
    {
        $this->assertSame(
            '<p>' . $this->mark('foo') . '</p>',
            $this->highlight('<p>foo</p>', ['searched' => 'foo _ « »'])
        );
    }

    public function testLongerTermsWinAndKeepTheirClass()
    {
        $this->searchhighlight->options['highlightClasses'] = 'highlight one two';
        $this->assertSame(
            $this->mark('Templates', 'highlight two') . ' ' . $this->mark('Temp', 'highlight one'),
            $this->highlight('Templates Temp', ['searched' => 'temp templates'])
        );
    }

    public function testNumericAndExactPhraseTerms()
    {
        $this->assertSame(
            $this->mark('2026'),
            $this->highlight('2026', ['searched' => '2026'])
        );
        $this->assertSame(
            $this->mark('foo bar') . ' foo',
            $this->highlight('foo bar foo', ['searched' => 'foo bar', 'searchtype' => 'exactphrase'])
        );
    }

    public function testSectionMarkersAreNotHighlighted()
    {
        $this->searchhighlight->options['sections'] = true;
        $this->assertSame(
            '<p>Highlight</p><p>' . $this->mark('Highlight') . '</p>',
            $this->highlight('<p>Highlight</p><!-- SearchHighlightStart --><p>Highlight</p><!-- SearchHighlightEnd -->', ['searched' => 'highlight'])
        );
        $this->searchhighlight->options['sectionsStart'] = '[start]';
        $this->searchhighlight->options['sectionsEnd'] = '[end]';
        $this->assertSame(
            'start ' . $this->mark('start'),
            $this->highlight('start [start]start[end]', ['searched' => 'start'])
        );
    }

    public function testSearchTermsMarker()
    {
        $result = $this->highlight('<!--search_terms--><p>search</p>', ['searched' => 'search']);
        $this->assertStringContainsString('class="search_terms"', $result);
        $this->assertStringNotContainsString('<!--search_terms-->', $result);

        $this->searchhighlight->options['searchTerms'] = '[search_terms]';
        $result = $this->highlight('[search_terms]', ['searched' => 'search']);
        $this->assertStringContainsString('class="search_terms"', $result);
        $this->assertStringNotContainsString('[search_terms]', $result);
    }

    public function testRemoveLinkKeepsFurtherParameters()
    {
        foreach ([false, true] as $friendlyUrls) {
            $this->modx->setOption('friendly_urls', $friendlyUrls);
            $result = $this->highlight('<!--search_terms-->', ['id' => '1', 'searched' => 'foo', 'searchtype' => 'exactphrase', 'page' => '2']);
            $url = $this->modx->makeUrl($this->modx->resource->get('id'));
            $separator = (strpos($url, '?') === false) ? '?' : '&';

            $this->assertStringContainsString('href="' . $url . $separator . 'page=2"', $result);
        }
    }

    public function testMissingHighlightChunkKeepsTheText()
    {
        $_REQUEST = ['searched' => 'world'];
        $terms = $this->searchhighlight->getTerms('tplDoesNotExist');

        $this->assertSame('<p>Hello world</p>', $this->searchhighlight->highlightTerms('<p>Hello world</p>', $terms));
    }

    public function testAmpersandDoesNotSplitEntities()
    {
        $this->assertSame(
            '<p>A&nbsp;B ' . $this->mark('&amp;') . ' C ' . $this->mark('&#38;') . ' ' . $this->mark('&') . '</p>',
            $this->highlight('<p>A&nbsp;B &amp; C &#38; &</p>', ['searched' => '&'])
        );
        $this->assertSame(
            '<p>A&nbsp;B ' . $this->mark('A&n') . '</p>',
            $this->highlight('<p>A&nbsp;B A&n</p>', ['searched' => 'a&n'])
        );
    }

    /**
     * @dataProvider contentTypes
     */
    public function testPluginOnlyChangesHtmlResources($mimeType, $highlighted)
    {
        $contentType = $this->modx->newObject(class_exists('MODX\Revolution\modContentType') ? 'MODX\Revolution\modContentType' : 'modContentType');
        $contentType->set('mime_type', $mimeType);
        $this->modx->resource->addOne($contentType, 'ContentType');
        $this->modx->resource->_output = '{"title":"foo"}';
        $_GET = $_REQUEST = ['searched' => 'foo'];

        $scriptProperties = [];
        $plugin = new \TreehillStudio\SearchHighlight\Plugins\Events\OnWebPagePrerender($this->modx, $scriptProperties);
        $plugin->run();

        $this->assertSame($highlighted, $this->modx->resource->_output !== '{"title":"foo"}');
    }

    public function contentTypes()
    {
        return [
            ['text/html', true],
            ['application/xhtml+xml', true],
            ['application/json', false],
            ['text/xml', false],
        ];
    }

    /**
     * @dataProvider modxTags
     */
    public function testModxTagsAreNotExecuted($search, $type)
    {
        $result = $this->highlight('<!--search_terms--><p>Hello</p>', ['searched' => $search, 'searchtype' => $type]);

        $this->assertStringContainsString('++site_name', $result);
        $this->assertStringNotContainsString($this->modx->getOption('site_name'), $result);
        $this->assertStringNotContainsString('[[', $result);
    }

    public function modxTags()
    {
        // strip_tags() removes the html tags, that hide the MODX tag from the request sanitizing
        return [
            ['[<b>[++site_name]<b>]', ''],
            ['[<b>[++site_name]<b>]', 'exactphrase'],
            ['[[++site_name]]', ''],
        ];
    }

    public function testFoundModxTagsAreNotExecuted()
    {
        $this->assertSame(
            '<p>' . $this->mark('[[++site_name]]') . '</p>',
            $this->highlight('<p>[[++site_name]]</p>', ['searched' => '[<b>[++site_name]<b>]'])
        );
    }

    public function testTermsAreEscaped()
    {
        $result = $this->highlight('<!--search_terms-->', ['searched' => 'x" a="{b}', 'searchtype' => 'exactphrase']);

        $this->assertStringContainsString('x&quot; a=&quot;&#123;b&#125;', $result);
    }

    public function testNumericEntities()
    {
        foreach (['Caf&#233;', 'Caf&#0233;', 'Caf&#xE9;', 'CAF&#201;', 'Caf&eacute;', 'Café'] as $word) {
            $this->assertSame(
                '<p>' . $this->mark($word) . '</p>',
                $this->highlight('<p>' . $word . '</p>', ['searched' => 'café']),
                $word
            );
        }
        // Encoded and unencoded characters in one word
        $this->assertSame(
            $this->mark('&#xFC;bergr&ouml;ße'),
            $this->highlight('&#xFC;bergr&ouml;ße', ['searched' => 'übergröße'])
        );
        $this->assertSame(
            $this->mark('it&#x27;s'),
            $this->highlight('it&#x27;s', ['searched' => "it's"])
        );
    }

    public function testNumericEntitiesAreNotSplit()
    {
        $source = '<p>&#233; &#x2F;</p>';
        foreach (['233', 'x2F', '#'] as $search) {
            $this->assertSame($source, $this->highlight($source, ['searched' => $search]), $search);
        }
    }

    public function testDebugLogging()
    {
        $log = [];
        $target = $this->modx->setLogTarget(['target' => 'ARRAY', 'options' => ['var' => &$log]]);

        $this->highlight('<p>foo</p>', ['searched' => 'foo']);
        $this->assertCount(0, $log, 'Nothing is logged without the debug setting');

        $this->searchhighlight->options['debug'] = true;
        $this->highlight('<p>a</p>', []);
        $logWithoutSearch = count($log);
        $this->highlight('<!--search_terms--><p>foo foo</p>', ['searched' => "foo\nbar"]);
        $this->modx->setLogTarget($target);
        $messages = print_r($log, true);

        $this->assertSame(0, $logWithoutSearch, 'Nothing is logged without search terms');
        $this->assertStringContainsString('Search terms: ["foo","bar"]', $messages);
        $this->assertStringContainsString('Highlighted matches: 2', $messages);
        $this->assertStringContainsString('Replaced the search terms marker', $messages);
    }
}
